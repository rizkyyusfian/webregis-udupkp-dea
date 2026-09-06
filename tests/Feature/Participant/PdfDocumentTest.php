<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\SubmissionPdfData;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\RegistrationSubmission;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PdfDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_biodata_is_an_authorized_pdf_and_uses_the_immutable_snapshot(): void
    {
        [$registration, $participant, , $submission] = $this->scenario(ApplicationStatus::Submitted);
        $participant->participantProfile->update(['full_name' => 'Nama Profil Setelah Pengiriman']);

        $response = $this->actingAs($participant)->get(route('participant.registrations.biodata', $registration));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', $response->getContent());
        $data = app(SubmissionPdfData::class)->biodata($registration, $submission);
        self::assertSame('Peserta Snapshot, S.E.', $data['display_name']);
        self::assertSame(18, strlen($data['profile']['nip']));
        self::assertArrayNotHasKey('registration_code', $data);
    }

    public function test_biodata_variants_include_category_specific_information_without_registration_code(): void
    {
        [$udOne, , , $udOneSubmission] = $this->scenario(ApplicationStatus::Submitted, 'ud-i');
        [$udTwo, , , $udTwoSubmission] = $this->scenario(ApplicationStatus::Submitted, 'ud-ii');
        [$upkp, , , $upkpSubmission] = $this->scenario(ApplicationStatus::Submitted, 'upkp', 'S-1');
        $service = app(SubmissionPdfData::class);

        $udOneData = $service->biodata($udOne, $udOneSubmission);
        $udTwoData = $service->biodata($udTwo, $udTwoSubmission);
        $upkpData = $service->biodata($upkp, $upkpSubmission);

        self::assertSame('pdf.biodata-ud1', $udOneData['view']);
        self::assertSame('pdf.biodata-ud2', $udTwoData['view']);
        self::assertSame('Judul Makalah Fiktif', $udTwoData['paper_title']);
        self::assertSame('pdf.biodata-upkp', $upkpData['view']);
        self::assertSame('S-1', $upkpData['level']);
        self::assertSame(['Ijazah', 'Transkrip Nilai', 'Rekomendasi Belajar', 'PDDIKTI', 'Makalah'], $upkpData['upkp_documents']->pluck('name')->all());

        foreach ([[$udOne, $udOneData], [$udTwo, $udTwoData], [$upkp, $upkpData]] as [$registration, $data]) {
            $html = view($data['view'], $data)->render();
            self::assertStringNotContainsString($registration->code, $html);
            self::assertStringContainsString($data['profile']['nip'], $html);
        }
    }

    public function test_registration_proof_is_available_only_after_verified_and_contains_verification_metadata(): void
    {
        [$pending, $pendingParticipant] = $this->scenario(ApplicationStatus::Submitted);
        $this->actingAs($pendingParticipant)->get(route('participant.registrations.proof', $pending))->assertNotFound();

        [$verified, $participant, $admin, $submission] = $this->scenario(ApplicationStatus::Verified);
        $response = $this->actingAs($participant)->get(route('participant.registrations.proof', $verified));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', $response->getContent());

        $data = app(SubmissionPdfData::class)->proof($verified, $submission);
        self::assertSame($verified->code, $data['registration_code']);
        self::assertSame($admin->name, $data['verifier_name']);
        self::assertSame('Terverifikasi', $data['status']);
        $html = view('pdf.registration-proof', $data)->render();
        self::assertStringContainsString('Dokumen ini dibuat secara otomatis oleh sistem.', $html);
        self::assertStringContainsString($data['nip'], $html);
        self::assertStringNotContainsString('QR', $html);
    }

    public function test_other_participant_cannot_download_biodata_or_proof(): void
    {
        [$registration, $participant] = $this->scenario(ApplicationStatus::Verified);
        $stranger = User::factory()->participant()->create();

        $this->actingAs($stranger)->get(route('participant.registrations.biodata', $registration))->assertForbidden();
        $this->actingAs($stranger)->get(route('participant.registrations.proof', $registration))->assertForbidden();
        $this->actingAs($participant)->get(route('participant.registrations.biodata', $registration))->assertOk();
    }

    /** @return array{Registration, User, User, RegistrationSubmission} */
    private function scenario(ApplicationStatus $status, string $categoryCode = 'ud-i', ?string $levelName = null): array
    {
        $participant = User::factory()->participant()->create([
            'nip' => fake()->unique()->numerify('1#################'),
            'name' => 'Nama Profil Awal',
        ]);
        ParticipantProfile::factory()->for($participant, 'user')->create();
        $admin = User::factory()->admin()->create(['name' => 'Administrator BKDD']);
        $period = RegistrationPeriod::factory()->create(['name' => 'Periode 2026']);
        $categoryName = match ($categoryCode) {
            'ud-i' => 'Ujian Dinas Tingkat I',
            'ud-ii' => 'Ujian Dinas Tingkat II',
            default => 'Ujian Penyesuaian Kenaikan Pangkat',
        };
        $category = ExamCategory::query()->firstOrCreate(
            ['code' => $categoryCode],
            ['name' => $categoryName, 'sort_order' => 99, 'is_active' => true],
        );
        $level = $levelName ? UpkpLevel::query()->firstOrCreate(
            ['code' => strtolower($levelName)],
            ['name' => $levelName, 'sort_order' => 99, 'is_active' => true],
        ) : null;
        $registrationCode = strtoupper(str_replace('-', '', $categoryCode)).'-2026-'.fake()->unique()->numerify('####');
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'upkp_level_id' => $level?->id,
            'status' => $status,
            'code' => $registrationCode,
            'code_sequence' => 1,
            'submitted_at' => now()->subDay(),
        ]);
        $submission = $registration->submissions()->create([
            'sequence' => 1,
            'idempotency_key' => hash('sha256', fake()->uuid()),
            'profile_snapshot' => [
                'nip' => $participant->nip,
                'full_name' => 'Peserta Snapshot',
                'title' => 'S.E.',
                'birth_place' => 'Sorong',
                'birth_date' => '1990-01-01',
                'last_education' => 'S-1 Administrasi Publik',
                'rank' => 'Penata Muda',
                'grade' => 'III/a',
                'rank_decree_number' => 'SK-001/2020',
                'rank_decree_date' => '2020-12-01',
                'rank_tmt' => '2021-01-01',
                'rank_decree_signatory' => 'Bupati Sorong',
                'position' => 'Analis SDM Aparatur',
                'holds_position' => true,
                'position_tmt' => '2022-01-01',
                'echelon' => 'IV/a',
                'origin_type' => 'outside',
                'institution_name' => 'Pemerintah Kabupaten Fakfak',
                'work_unit_name' => 'Badan Kepegawaian Daerah',
                'whatsapp' => '6281234567890',
                'is_newly_transferred' => false,
            ],
            'application_snapshot' => [
                'code' => $registration->code,
                'period_name' => $period->name,
                'category_code' => $categoryCode,
                'category_name' => $category->name,
                'upkp_level_code' => $level?->code,
                'upkp_level_name' => $level?->name,
                'category_data' => ['paper_title' => 'Judul Makalah Fiktif'],
            ],
            'requirement_snapshot' => collect([
                ['code' => 'diploma', 'name' => 'Ijazah'],
                ['code' => 'transcript', 'name' => 'Transkrip Nilai'],
                ['code' => 'study_recommendation', 'name' => 'Rekomendasi Belajar'],
                ['code' => 'pddikti', 'name' => 'PDDIKTI'],
                ['code' => 'paper', 'name' => 'Makalah'],
            ])->map(fn (array $item, int $index): array => [...$item, 'document_upload_id' => $index + 1, 'document_version' => 1])->all(),
            'declaration_version' => 'truth-v1',
            'declaration_accepted_at' => now()->subDay(),
            'submitted_at' => now()->subDay(),
            'submitted_by' => $participant->id,
        ]);

        if ($status === ApplicationStatus::Verified) {
            $registration->statusHistories()->create([
                'from_status' => ApplicationStatus::UnderReview,
                'to_status' => ApplicationStatus::Verified,
                'actor_id' => $admin->id,
                'changed_at' => now(),
            ]);
        }

        return [$registration, $participant, $admin, $submission];
    }
}
