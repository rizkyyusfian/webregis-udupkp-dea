<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\SubmissionService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\Consent;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RegistrationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_eligibility_check_creates_one_record_and_ignores_paper_title_for_ud_i(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $payload = $this->eligibilityPayload($profile, $period, $category);

        $this->actingAs($participant)->post(route('participant.pendaftaran.check'), [
            ...$payload,
            'category_data' => ['paper_title' => 'Makalah yang tidak diperlukan'],
        ])->assertRedirect(route('participant.pendaftaran.create').'#kelayakan');
        $this->actingAs($participant)->post(route('participant.pendaftaran.check'), $payload)->assertSessionHasNoErrors();

        self::assertSame(1, Registration::count());
        $registration = Registration::firstOrFail();
        self::assertSame(ApplicationStatus::Draft, $registration->status);
        self::assertSame([], $registration->data_draf);
        self::assertTrue((bool) data_get($registration->hasil_kelayakan, 'eligible'));
        $currentProfile = $participant->participantProfile()->firstOrFail();
        self::assertSame($payload['jabatan'], $currentProfile->jabatan);
        self::assertSame($registration->sidik_kelayakan, app(EligibilityFingerprint::class)->for($currentProfile, $registration));
        $this->actingAs($participant)->get(route('participant.pendaftaran.create'))->assertSee('4. Unggah dokumen');
    }

    public function test_registration_form_submits_jabatan_and_combines_rank_with_grade(): void
    {
        [$participant] = $this->context();

        $this->actingAs($participant)->get(route('participant.pendaftaran.create'))
            ->assertOk()
            ->assertSee('name="jabatan"', false)
            ->assertDontSee('name="position"', false)
            ->assertSee('Pangkat dan golongan')
            ->assertSee('Cari pangkat dan golongan')
            ->assertDontSee('id="grade-display"', false);
    }

    public function test_upkp_level_is_derived_from_education(): void
    {
        [$participant, $period, , $profile] = $this->context();
        $upkp = ExamCategory::factory()->create(['kode' => 'upkp']);
        $level = UpkpLevel::factory()->create(['kode' => 's-2']);
        $education = EducationLevel::create(['kode' => 's-1', 'nama' => 'S-1', 'urutan' => 6]);
        $profile->update([
            'jenjang_pendidikan_id' => $education->id,
            'menduduki_jabatan' => false,
            'tmt_jabatan' => null,
            'eselon_id' => null,
        ]);

        $this->actingAs($participant)->get(route('participant.pendaftaran.create'))
            ->assertOk()
            ->assertSee('data-upkp-label="UPKP S-2"', false)
            ->assertSee('data-upkp-level="s-2"', false);

        $this->actingAs($participant)->post(route('participant.pendaftaran.check'), [
            ...$this->eligibilityPayload($profile->fresh(), $period, $upkp),
            'category_data' => ['paper_title' => 'Makalah UPKP'],
        ])->assertSessionHasNoErrors();

        self::assertSame($level->id, Registration::firstOrFail()->jenjang_upkp_id);
        self::assertSame('s-2', data_get(Registration::firstOrFail()->hasil_kelayakan, 'upkp_level_code'));

        $registration = Registration::firstOrFail();
        $legacyFingerprint = $registration->sidik_kelayakan;
        $education->update(['kode' => 'd-iv', 'nama' => 'D-IV']);
        self::assertNotSame($legacyFingerprint, app(EligibilityFingerprint::class)->for($profile->fresh(), $registration));
        $this->get(route('participant.pendaftaran.create'))->assertOk()
            ->assertSee('data-upkp-label="UPKP S-2"', false)
            ->assertDontSee('id="registration-documents"', false);
        $this->post(route('participant.pendaftaran.check'), [
            ...$this->eligibilityPayload($profile->fresh(), $period, $upkp),
            'category_data' => ['paper_title' => 'Makalah UPKP D-IV'],
        ])->assertSessionHasNoErrors();
        self::assertSame($level->id, Registration::firstOrFail()->jenjang_upkp_id);
        self::assertSame('s-2', data_get(Registration::firstOrFail()->hasil_kelayakan, 'upkp_level_code'));
    }

    public function test_database_rejects_a_second_active_registration_for_same_participant_and_period(): void
    {
        [$participant, $period, $category] = $this->context();
        Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);

        $this->expectException(QueryException::class);
        Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);
    }

    public function test_closed_period_blocks_submission(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);
        $this->markEligible($registration, $profile);
        $period->update(['ditutup_pada' => now()->subMinute()]);

        $this->expectException(ValidationException::class);
        app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
    }

    public function test_required_document_must_have_a_latest_upload(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);
        $this->markEligible($registration, $profile);
        PeriodRequirement::factory()->create([
            'periode_id' => $period->id,
            'persyaratan_id' => Requirement::factory()->create()->id,
            'wajib' => true,
        ]);

        try {
            app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
            self::fail('Pengajuan tanpa dokumen wajib seharusnya ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('documents', $exception->errors());
        }
    }

    public function test_outside_participant_no_longer_needs_separate_warning_confirmation(): void
    {
        [$participant, $period, $category, $profile] = $this->context(outside: true);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id,
            'kategori_id' => $category->id,
            'konfirmasi_peringatan_luar' => false,
        ]);
        $this->markEligible($registration, $profile);

        self::assertNotNull(app(SubmissionService::class)->submit($registration, $participant, 'truth-v1'));
    }

    public function test_submission_records_immutable_snapshots_consent_and_is_idempotent(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);
        $this->markEligible($registration, $profile);
        $service = app(SubmissionService::class);
        $originalName = $profile->nama_lengkap;

        $first = $service->submit($registration, $participant, 'truth-v1', 'request-token-1');
        $profile->update(['nama_lengkap' => 'Nama Setelah Pengiriman']);
        $second = $service->submit($registration->fresh(), $participant, 'truth-v1', 'request-token-1');

        self::assertTrue($first->is($second));
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);
        self::assertSame($originalName, $first->snapshot_profil['nama_lengkap']);
        self::assertTrue((bool) data_get($first->snapshot_pendaftaran, 'eligibility_snapshot.eligible'));
        self::assertSame('truth-v1', $first->versi_pernyataan);
        self::assertSame(1, Consent::where('jenis', 'truth_declaration')->count());
        self::assertSame(1, $registration->submissions()->count());
        self::assertSame(1, $registration->statusHistories()->count());
        self::assertMatchesRegularExpression('/^UD1-\d{4}-0001$/', $registration->fresh()->kode);
    }

    public function test_wizard_and_submit_routes_enforce_owner_and_declaration(): void
    {
        [$participant, $period, $category] = $this->context();
        $other = User::factory()->participant()->create();
        $registration = Registration::factory()->for($participant, 'participant')->create(['periode_id' => $period->id, 'kategori_id' => $category->id]);

        $this->actingAs($participant)->get(route('participant.pendaftaran.create'))->assertOk()->assertSee('Registrasi UD-UPKP');
        $this->actingAs($other)->get(route('participant.pendaftaran.show', $registration))->assertForbidden();
        $this->actingAs($participant)->post(route('participant.pendaftaran.submit', $registration), [
            'versi_pernyataan' => 'truth-v1',
            'request_token' => 'request-token-123456',
        ])->assertSessionHasErrors('declaration_accepted');
    }

    /** @return array{User, RegistrationPeriod, ExamCategory, ParticipantProfile} */
    private function context(bool $outside = false): array
    {
        $participant = User::factory()->participant()->create();
        $education = EducationLevel::create(['kode' => 'slta', 'nama' => 'SLTA', 'urutan' => 2]);
        $rank = RankGrade::create(['kode' => 'ii-d', 'nama' => 'Pengatur Tingkat I', 'golongan' => 'II/d', 'urutan' => 8]);
        $echelon = Echelon::create(['kode' => 'IV.a', 'golongan_minimum' => 'III/b', 'golongan_maksimum' => 'III/d', 'urutan' => 1]);
        $factory = ParticipantProfile::factory()->for($participant, 'user');
        $profile = ($outside ? $factory->outside() : $factory)->create([
            'jenjang_pendidikan_id' => $education->id,
            'pangkat_golongan_id' => $rank->id,
            'tmt_pangkat' => now()->subYears(3),
            'eselon_id' => $echelon->id,
        ]);
        $period = RegistrationPeriod::factory()->create(['aktif' => true]);
        $category = ExamCategory::factory()->create(['kode' => 'ud-i']);

        return [$participant, $period, $category, $profile];
    }

    private function markEligible(Registration $registration, ParticipantProfile $profile): void
    {
        $registration->load('category');
        $result = app(EligibilityEvaluator::class)->evaluate(
            $profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']),
            $registration->category,
            data_get($registration->data_draf, 'paper_title'),
            $registration->pendidikan_sesuai_jabatan,
            CarbonImmutable::now('Asia/Jayapura'),
        );
        $registration->update([
            'hasil_kelayakan' => $result->toArray(),
            'kelayakan_diperiksa_pada' => $result->evaluatedAt,
            'sidik_kelayakan' => app(EligibilityFingerprint::class)->for($profile->fresh(), $registration),
        ]);
    }

    private function eligibilityPayload(ParticipantProfile $profile, RegistrationPeriod $period, ExamCategory $category): array
    {
        return [
            'periode_id' => $period->id,
            'kategori_id' => $category->id,
            'nama_lengkap' => $profile->nama_lengkap,
            'gelar' => $profile->gelar,
            'tempat_lahir' => $profile->tempat_lahir,
            'tanggal_lahir' => $profile->tanggal_lahir->format('Y-m-d'),
            'jenjang_pendidikan_id' => $profile->jenjang_pendidikan_id,
            'pangkat_golongan_id' => $profile->pangkat_golongan_id,
            'nomor_sk_pangkat' => $profile->nomor_sk_pangkat,
            'tanggal_sk_pangkat' => $profile->tanggal_sk_pangkat->format('Y-m-d'),
            'tmt_pangkat' => $profile->tmt_pangkat->format('Y-m-d'),
            'penandatangan_sk_pangkat' => $profile->penandatangan_sk_pangkat,
            'jabatan' => $profile->jabatan,
            'menduduki_jabatan' => $profile->menduduki_jabatan ? '1' : '0',
            'tmt_jabatan' => $profile->tmt_jabatan?->format('Y-m-d'),
            'eselon_id' => $profile->eselon_id,
            'jenis_asal' => $profile->jenis_asal,
            'instansi_id' => $profile->instansi_id,
            'unit_kerja_id' => $profile->unit_kerja_id,
            'nama_instansi_luar' => $profile->nama_instansi_luar,
            'nama_unit_kerja_luar' => $profile->nama_unit_kerja_luar,
            'nomor_whatsapp' => $profile->nomor_whatsapp,
            'pegawai_baru_mutasi' => $profile->pegawai_baru_mutasi ? '1' : '0',
        ];
    }
}
