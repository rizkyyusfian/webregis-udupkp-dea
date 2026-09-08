<?php

namespace Tests\Feature\Participant;

use App\Domain\Documents\Services\PrivateUploadService;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\DocumentUpload;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\ExamCategory;
use App\Models\Requirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PrivateUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
        Storage::fake('private');
    }

    public function test_upload_uses_random_private_name_without_identity_and_records_metadata(): void
    {
        $owner = User::factory()->participant()->create(['nip' => '199001012020011001', 'name' => 'Peserta Rahasia']);
        $applicability = $this->applicability();

        $document = app(PrivateUploadService::class)->store(
            $owner,
            $applicability,
            UploadedFile::fake()->create('SK Pangkat.pdf', 100, 'application/pdf'),
        );

        Storage::disk('private')->assertExists($document->path);
        self::assertStringNotContainsString($owner->nip, $document->path);
        self::assertStringNotContainsString('Peserta', $document->path);
        self::assertMatchesRegularExpression('/^documents\/[0-9a-f-]{36}\.pdf$/', $document->path);
        self::assertSame('application/pdf', $document->mime_type);
        self::assertSame(1, $document->version);
        self::assertTrue($document->is_latest);
    }

    public function test_server_detected_mime_and_configured_size_are_enforced(): void
    {
        $owner = User::factory()->participant()->create();
        $applicability = $this->applicability(maxSizeKb: 50);
        $disguisedPath = tempnam(sys_get_temp_dir(), 'webregis-upload-test-');
        file_put_contents($disguisedPath, 'bukan berkas PDF');

        try {
            app(PrivateUploadService::class)->store(
                $owner,
                $applicability,
                new UploadedFile(
                    $disguisedPath,
                    'dokumen.pdf',
                    'application/pdf',
                    UPLOAD_ERR_OK,
                    true,
                ),
            );
            self::fail('Unggahan dengan MIME palsu seharusnya ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('document', $exception->errors());
        } finally {
            @unlink($disguisedPath);
        }

        $this->expectException(ValidationException::class);
        app(PrivateUploadService::class)->store(
            $owner,
            $applicability,
            UploadedFile::fake()->create('dokumen.pdf', 51, 'application/pdf'),
        );
    }

    public function test_new_upload_increments_version_and_keeps_old_file(): void
    {
        $owner = User::factory()->participant()->create();
        $applicability = $this->applicability();
        $service = app(PrivateUploadService::class);
        $old = $service->store($owner, $applicability, UploadedFile::fake()->create('lama.pdf', 10, 'application/pdf'));
        $new = $service->store($owner, $applicability, UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf'));

        self::assertSame(2, $new->version);
        self::assertFalse($old->fresh()->is_latest);
        self::assertTrue($new->is_latest);
        Storage::disk('private')->assertExists($old->path);
        Storage::disk('private')->assertExists($new->path);
    }

    public function test_failed_persistence_cleans_temporary_and_final_files(): void
    {
        $owner = User::factory()->participant()->create();
        $applicability = $this->applicability();
        $applicability->delete();

        try {
            app(PrivateUploadService::class)->store(
                $owner,
                $applicability,
                UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            );
            self::fail('Penyimpanan dengan penerapan yang hilang seharusnya gagal.');
        } catch (\Throwable) {
            self::assertSame([], Storage::disk('private')->allFiles());
        }
    }

    public function test_owner_and_admin_can_download_but_other_participant_cannot(): void
    {
        $owner = User::factory()->participant()->create();
        $other = User::factory()->participant()->create();
        $admin = User::factory()->admin()->create();
        $document = app(PrivateUploadService::class)->store(
            $owner,
            $this->applicability(),
            UploadedFile::fake()->create('SK Pangkat.pdf', 10, 'application/pdf'),
        );

        $this->actingAs($owner)->get(route('documents.show', $document))->assertOk();
        $this->actingAs($admin)->get(route('documents.show', $document))->assertOk();
        $this->actingAs($other)->get(route('documents.show', $document))->assertForbidden();
    }

    public function test_participant_upload_endpoint_stores_own_document_and_admin_cannot_use_it(): void
    {
        $participant = User::factory()->participant()->create();
        $admin = User::factory()->admin()->create();
        $applicability = $this->applicability();
        $profile = \App\Models\ParticipantProfile::factory()->for($participant, 'user')->create();
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $applicability->period_id,
            'category_id' => ExamCategory::factory()->create(['code' => 'ud-i'])->id,
            'eligibility_result' => ['eligible' => true],
            'eligibility_checked_at' => now(),
        ]);
        $registration->update([
            'eligibility_fingerprint' => app(EligibilityFingerprint::class)->for($profile, $registration),
        ]);

        $this->actingAs($participant)
            ->post(route('participant.documents.store', $applicability), [
                'document' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $document = DocumentUpload::firstOrFail();
        self::assertSame($participant->id, $document->owner_id);
        Storage::disk('private')->assertExists($document->path);

        $this->actingAs($admin)
            ->post(route('participant.documents.store', $applicability), [
                'document' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_download_or_upload_private_document(): void
    {
        $owner = User::factory()->participant()->create();
        $applicability = $this->applicability();
        $document = app(PrivateUploadService::class)->store(
            $owner,
            $applicability,
            UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        );

        $this->get(route('documents.show', $document))->assertRedirect(route('participant.login'));
        $this->post(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('participant.login'));
    }

    private function applicability(int $maxSizeKb = 2048): PeriodRequirement
    {
        $requirement = Requirement::factory()->create([
            'accepted_extensions' => ['pdf'],
            'accepted_mime_types' => ['application/pdf'],
            'max_size_kb' => $maxSizeKb,
        ]);

        return PeriodRequirement::factory()->for($requirement)->create();
    }
}
