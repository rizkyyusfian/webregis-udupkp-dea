<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\DocumentUpload;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class RegistrationRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
        Storage::fake('private');
    }

    public function test_general_note_is_visible_and_participant_can_change_relevant_profile_fields(): void
    {
        [$participant, $registration, , $profile] = $this->scenario();

        $this->actingAs($participant)->get(route('participant.revisions.edit', $registration))
            ->assertOk()->assertSee('Perbarui jabatan atau dokumen yang tidak sesuai.')->assertSee('Tempat lahir');
        $this->actingAs($participant)->patch(route('participant.revisions.update', $registration), [
            'jabatan' => 'Analis SDM Aparatur',
            'tempat_lahir' => 'Aimas',
        ])->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('Analis SDM Aparatur', $profile->fresh()->jabatan);
        self::assertSame('Aimas', $profile->fresh()->tempat_lahir);
    }

    public function test_flagged_document_replacement_increments_version_and_keeps_old_file(): void
    {
        [$participant, $registration, $oldDocument] = $this->scenario();

        $this->actingAs($participant)->post(route('participant.revisions.document', [$registration, 'rank_decree']), [
            'document' => UploadedFile::fake()->create('pengganti.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('participant.revisions.edit', $registration).'#revision-upload-rank_decree');

        $newDocument = $participant->documentUploads()->latest('versi')->firstOrFail();
        self::assertSame(2, $newDocument->versi);
        self::assertFalse($oldDocument->fresh()->terbaru);
        Storage::disk('private')->assertExists($oldDocument->jalur);
        Storage::disk('private')->assertExists($newDocument->jalur);
    }

    public function test_revision_upload_returns_json_and_native_errors_return_to_the_document(): void
    {
        [$participant, $registration] = $this->scenario();
        $url = route('participant.revisions.document', [$registration, 'rank_decree']);
        $this->actingAs($participant)->post($url, [])
            ->assertRedirect(route('participant.revisions.edit', $registration).'#revision-upload-rank_decree')
            ->assertSessionHasErrors('document')->assertSessionHas('upload_error_snapshot', 'rank_decree');
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->postJson($url, ['document' => UploadedFile::fake()->create('salah.txt', 10, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors('document');
        self::assertSame(1, DocumentUpload::count());
        $this->postJson($url, ['document' => UploadedFile::fake()->create('pengganti.pdf', 10, 'application/pdf')])
            ->assertOk()->assertJsonPath('document.name', 'pengganti.pdf')->assertJsonPath('document.version', 2);
        $latest = DocumentUpload::where('terbaru', true)->firstOrFail();
        $this->get(route('participant.revisions.edit', $registration))->assertOk()
            ->assertSee(route('documents.preview', $latest))->assertSee('Sudah diunggah')->assertSee('pengganti.pdf');
    }

    public function test_correction_creates_new_submission_and_admin_can_verify_directly(): void
    {
        [$participant, $registration] = $this->scenario();
        $admin = User::factory()->admin()->create();
        $this->actingAs($participant)->patch(route('participant.revisions.update', $registration), ['jabatan' => 'Analis SDM Aparatur']);
        $this->actingAs($participant)->post(route('participant.revisions.document', [$registration, 'rank_decree']), [
            'document' => UploadedFile::fake()->create('pengganti.pdf', 20, 'application/pdf'),
        ]);

        $this->actingAs($participant)->post(route('participant.revisions.submit', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::Resubmitted, $registration->fresh()->status);
        self::assertSame(2, $registration->submissions()->count());
        self::assertSame(2, data_get($registration->submissions()->latest('urutan')->firstOrFail()->snapshot_persyaratan, '0.document_version'));

        $this->actingAs($admin)->post(route('admin.applications.verify', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::Verified, $registration->fresh()->status);
    }

    public function test_resubmission_requires_at_least_one_actual_change(): void
    {
        [$participant, $registration] = $this->scenario();

        $this->actingAs($participant)->post(route('participant.revisions.submit', $registration))
            ->assertSessionHasErrors('revision');
        self::assertSame(ApplicationStatus::RevisionRequired, $registration->fresh()->status);
    }

    public function test_closed_period_blocks_resubmission_and_other_participant_is_forbidden(): void
    {
        [$participant, $registration] = $this->scenario();
        $other = User::factory()->participant()->create();
        $this->actingAs($other)->get(route('participant.revisions.edit', $registration))->assertForbidden();
        $registration->period->update(['ditutup_pada' => now()->subMinute()]);
        $this->actingAs($participant)->post(route('participant.revisions.submit', $registration))->assertSessionHasErrors('period');
        self::assertSame(ApplicationStatus::RevisionRequired, $registration->fresh()->status);
    }

    /** @return array{User, Registration, DocumentUpload, ParticipantProfile} */
    private function scenario(): array
    {
        $participant = User::factory()->participant()->create();
        $profile = ParticipantProfile::factory()->for($participant, 'user')->create(['jabatan' => 'Analis Kepegawaian']);
        $period = RegistrationPeriod::factory()->create(['aktif' => true]);
        $category = ExamCategory::factory()->create(['kode' => 'ud-i']);
        $requirement = Requirement::factory()->create([
            'kode' => 'rank_decree', 'ekstensi_diizinkan' => ['pdf'],
            'tipe_mime_diizinkan' => ['application/pdf'], 'ukuran_maksimal_kb' => 2048,
        ]);
        $applicability = PeriodRequirement::factory()->for($requirement)->create(['periode_id' => $period->id]);
        $oldDocument = app(PrivateUploadService::class)->store($participant, $applicability, UploadedFile::fake()->create('lama.pdf', 10, 'application/pdf'));
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id, 'kategori_id' => $category->id,
            'status' => ApplicationStatus::RevisionRequired, 'kode' => 'UD1-2026-0001', 'urutan_kode' => 1,
        ]);
        $submission = $registration->submissions()->create([
            'urutan' => 1, 'kunci_idempotensi' => hash('sha256', fake()->uuid()),
            'snapshot_profil' => $profile->snapshot(),
            'snapshot_pendaftaran' => ['kode' => $registration->kode, 'category_name' => $category->nama, 'category_data' => []],
            'snapshot_persyaratan' => [[
                'persyaratan_periode_id' => $applicability->id, 'kode' => 'rank_decree', 'nama' => 'SK Pangkat',
                'requirement_version' => 1, 'wajib' => true, 'kondisi' => 'always',
                'ekstensi_diizinkan' => ['pdf'], 'tipe_mime_diizinkan' => ['application/pdf'], 'ukuran_maksimal_kb' => 2048,
                'unggahan_dokumen_id' => $oldDocument->id, 'document_version' => 1, 'document_checksum' => $oldDocument->hash_sha256,
            ]],
            'versi_pernyataan' => 'truth-v1', 'pernyataan_disetujui_pada' => now(), 'dikirim_pada' => now(), 'dikirim_oleh' => $participant->id,
        ]);
        $registration->statusHistories()->create([
            'status_asal' => ApplicationStatus::Submitted,
            'status_tujuan' => ApplicationStatus::RevisionRequired,
            'pelaku_id' => User::factory()->admin()->create()->id,
            'alasan' => 'Perbarui jabatan atau dokumen yang tidak sesuai.',
            'diubah_pada' => now(),
        ]);

        return [$participant, $registration, $oldDocument, $profile];
    }
}
