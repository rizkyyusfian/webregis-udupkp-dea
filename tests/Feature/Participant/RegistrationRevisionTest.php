<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Enums\VerificationResult;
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

    public function test_only_flagged_fields_can_be_changed_and_notes_are_visible(): void
    {
        [$participant, $registration, , $profile] = $this->scenario();

        $this->actingAs($participant)->get(route('participant.revisions.edit', $registration))
            ->assertOk()->assertSee('Jabatan perlu diperbarui.')->assertSee('Tempat lahir');
        $this->actingAs($participant)->patch(route('participant.revisions.update', $registration), [
            'position' => 'Analis SDM Aparatur',
            'birth_place' => 'Nilai yang tidak boleh berubah',
        ])->assertSessionHasErrors('birth_place');
        self::assertSame($profile->position, $profile->fresh()->position);
        self::assertSame('Sorong', $profile->fresh()->birth_place);

        $this->actingAs($participant)->patch(route('participant.revisions.update', $registration), [
            'position' => 'Analis SDM Aparatur',
        ])->assertRedirect();
        self::assertSame('Analis SDM Aparatur', $profile->fresh()->position);
    }

    public function test_flagged_document_replacement_increments_version_and_keeps_old_file(): void
    {
        [$participant, $registration, $oldDocument] = $this->scenario();

        $this->actingAs($participant)->post(route('participant.revisions.document', [$registration, 'rank_decree']), [
            'document' => UploadedFile::fake()->create('pengganti.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $newDocument = $participant->documentUploads()->latest('version')->firstOrFail();
        self::assertSame(2, $newDocument->version);
        self::assertFalse($oldDocument->fresh()->is_latest);
        Storage::disk('private')->assertExists($oldDocument->path);
        Storage::disk('private')->assertExists($newDocument->path);
    }

    public function test_correction_creates_new_submission_and_admin_can_start_re_review(): void
    {
        [$participant, $registration] = $this->scenario();
        $admin = User::factory()->admin()->create();
        $this->actingAs($participant)->patch(route('participant.revisions.update', $registration), ['position' => 'Analis SDM Aparatur']);
        $this->actingAs($participant)->post(route('participant.revisions.document', [$registration, 'rank_decree']), [
            'document' => UploadedFile::fake()->create('pengganti.pdf', 20, 'application/pdf'),
        ]);

        $this->actingAs($participant)->post(route('participant.revisions.submit', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::Resubmitted, $registration->fresh()->status);
        self::assertSame(2, $registration->submissions()->count());
        self::assertSame(2, $registration->submissions()->oldest('sequence')->firstOrFail()->verificationItems()->count());
        self::assertSame(2, data_get($registration->submissions()->latest('sequence')->firstOrFail()->requirement_snapshot, '0.document_version'));

        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::UnderReview, $registration->fresh()->status);
    }

    public function test_closed_period_blocks_resubmission_and_other_participant_is_forbidden(): void
    {
        [$participant, $registration] = $this->scenario();
        $other = User::factory()->participant()->create();
        $this->actingAs($other)->get(route('participant.revisions.edit', $registration))->assertForbidden();
        $registration->period->update(['closes_at' => now()->subMinute()]);
        $this->actingAs($participant)->post(route('participant.revisions.submit', $registration))->assertSessionHasErrors('period');
        self::assertSame(ApplicationStatus::RevisionRequired, $registration->fresh()->status);
    }

    /** @return array{User, Registration, DocumentUpload, ParticipantProfile} */
    private function scenario(): array
    {
        $participant = User::factory()->participant()->create();
        $profile = ParticipantProfile::factory()->for($participant, 'user')->create(['position' => 'Analis Kepegawaian']);
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);
        $requirement = Requirement::factory()->create([
            'code' => 'rank_decree', 'accepted_extensions' => ['pdf'],
            'accepted_mime_types' => ['application/pdf'], 'max_size_kb' => 2048,
        ]);
        $applicability = PeriodRequirement::factory()->for($requirement)->create(['period_id' => $period->id]);
        $oldDocument = app(PrivateUploadService::class)->store($participant, $applicability, UploadedFile::fake()->create('lama.pdf', 10, 'application/pdf'));
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id, 'category_id' => $category->id,
            'status' => ApplicationStatus::RevisionRequired, 'code' => 'UD1-2026-0001', 'code_sequence' => 1,
        ]);
        $submission = $registration->submissions()->create([
            'sequence' => 1, 'idempotency_key' => hash('sha256', fake()->uuid()),
            'profile_snapshot' => $profile->snapshot(),
            'application_snapshot' => ['code' => $registration->code, 'category_name' => $category->name, 'category_data' => []],
            'requirement_snapshot' => [[
                'period_requirement_id' => $applicability->id, 'code' => 'rank_decree', 'name' => 'SK Pangkat',
                'requirement_version' => 1, 'is_required' => true, 'condition' => 'always',
                'accepted_extensions' => ['pdf'], 'accepted_mime_types' => ['application/pdf'], 'max_size_kb' => 2048,
                'document_upload_id' => $oldDocument->id, 'document_version' => 1, 'document_checksum' => $oldDocument->checksum_sha256,
            ]],
            'declaration_version' => 'truth-v1', 'declaration_accepted_at' => now(), 'submitted_at' => now(), 'submitted_by' => $participant->id,
        ]);
        $submission->verificationItems()->create([
            'requirement_snapshot_key' => 'profile:position', 'document_upload_id' => null,
            'result' => VerificationResult::RevisionRequired, 'note' => 'Jabatan perlu diperbarui.',
            'administrator_id' => User::factory()->admin()->create()->id, 'verified_at' => now(),
        ]);
        $submission->verificationItems()->create([
            'requirement_snapshot_key' => 'rank_decree', 'document_upload_id' => $oldDocument->id,
            'result' => VerificationResult::RevisionRequired, 'note' => 'Unggah SK yang lebih jelas.',
            'administrator_id' => User::factory()->admin()->create()->id, 'verified_at' => now(),
        ]);

        return [$participant, $registration, $oldDocument, $profile];
    }
}
