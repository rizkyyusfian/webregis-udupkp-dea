<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\DocumentUpload;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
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

        Storage::disk('private')->assertExists($document->jalur);
        self::assertStringNotContainsString($owner->nip, $document->jalur);
        self::assertStringNotContainsString('Peserta', $document->jalur);
        self::assertMatchesRegularExpression('/^documents\/[0-9a-f-]{36}\.pdf$/', $document->jalur);
        self::assertSame('application/pdf', $document->tipe_mime);
        self::assertSame(1, $document->versi);
        self::assertTrue($document->terbaru);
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

        self::assertSame(2, $new->versi);
        self::assertFalse($old->fresh()->terbaru);
        self::assertTrue($new->terbaru);
        Storage::disk('private')->assertExists($old->jalur);
        Storage::disk('private')->assertExists($new->jalur);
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
        foreach ([$owner, $admin] as $allowed) {
            $response = $this->actingAs($allowed)->get(route('documents.preview', $document))->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
            self::assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
            self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->actingAs($other)->get(route('documents.preview', $document))->assertForbidden();
    }

    public function test_participant_upload_endpoint_stores_own_document_and_admin_cannot_use_it(): void
    {
        $participant = User::factory()->participant()->create();
        $admin = User::factory()->admin()->create();
        $applicability = $this->applicability();
        $profile = ParticipantProfile::factory()->for($participant, 'user')->create();
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $applicability->periode_id,
            'kategori_id' => ExamCategory::factory()->create(['kode' => 'ud-i'])->id,
            'hasil_kelayakan' => ['eligible' => true],
            'kelayakan_diperiksa_pada' => now(),
        ]);
        $registration->update([
            'sidik_kelayakan' => app(EligibilityFingerprint::class)->for($profile, $registration),
        ]);

        $this->actingAs($participant)
            ->post(route('participant.documents.store', $applicability), [
                'document' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect(route('participant.pendaftaran.create').'#upload-row-'.$applicability->id)
            ->assertSessionHas('status');

        $document = DocumentUpload::firstOrFail();
        self::assertSame($participant->id, $document->pemilik_id);
        Storage::disk('private')->assertExists($document->jalur);

        $this->actingAs($participant)->postJson(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('versi-baru.pdf', 10, 'application/pdf'),
        ])->assertOk()->assertJsonPath('document.name', 'versi-baru.pdf')->assertJsonPath('document.version', 2)
            ->assertJsonPath('document.preview_url', route('documents.preview', DocumentUpload::where('terbaru', true)->firstOrFail()));
        self::assertFalse($document->fresh()->terbaru);
        self::assertSame(2, DocumentUpload::count());
        $this->postJson(route('participant.documents.store', $applicability), [])->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->postJson(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('tidak-sesuai.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->post(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('tidak-sesuai.txt', 10, 'text/plain'),
        ])->assertRedirect(route('participant.pendaftaran.create').'#upload-row-'.$applicability->id)
            ->assertSessionHas('upload_error_requirement', $applicability->id)->assertSessionHasErrors('document');
        $profile->update(['jabatan' => 'Jabatan berbeda']);
        $this->postJson(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('stale.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('document');
        self::assertSame(2, DocumentUpload::count());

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
        $this->get(route('documents.preview', $document))->assertRedirect(route('participant.login'));
        $this->post(route('participant.documents.store', $applicability), [
            'document' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('participant.login'));
    }

    public function test_preview_supports_images_and_rejects_unsafe_mime_or_missing_files(): void
    {
        $owner = User::factory()->participant()->create();
        $requirement = Requirement::factory()->create([
            'ekstensi_diizinkan' => ['png'], 'tipe_mime_diizinkan' => ['image/png'],
        ]);
        $document = app(PrivateUploadService::class)->store($owner, PeriodRequirement::factory()->for($requirement)->create(), UploadedFile::fake()->image('gambar.png'));
        $this->actingAs($owner)->get(route('documents.preview', $document))->assertOk()->assertHeader('Content-Type', 'image/png');
        $document->update(['tipe_mime' => 'text/html']);
        $this->get(route('documents.preview', $document))->assertStatus(415);
        $document->update(['tipe_mime' => 'image/png']);
        Storage::disk('private')->delete($document->jalur);
        $this->get(route('documents.preview', $document))->assertNotFound();
    }

    public function test_legacy_document_rules_accept_pddikti_pdf_and_enforce_two_mb_limit(): void
    {
        $owner = User::factory()->participant()->create();
        $legacy = Requirement::factory()->create([
            'kode' => 'pddikti', 'ekstensi_diizinkan' => ['jpg', 'jpeg', 'png'],
            'tipe_mime_diizinkan' => ['image/jpeg', 'image/png'], 'ukuran_maksimal_kb' => 5120,
        ]);
        $applicability = PeriodRequirement::factory()->for($legacy)->create();
        $service = app(PrivateUploadService::class);
        $document = $service->store($owner, $applicability, UploadedFile::fake()->create('pddikti.pdf', 2048, 'application/pdf'));
        self::assertSame('application/pdf', $document->tipe_mime);
        self::assertSame(2048, $legacy->maxUploadSizeKb());

        foreach ([$applicability, $this->applicability(maxSizeKb: 5120)] as $item) {
            try {
                $service->store($owner, $item, UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf'));
                self::fail('Berkas di atas 2 MB harus ditolak, termasuk persyaratan lama.');
            } catch (ValidationException $exception) {
                self::assertContains('Ukuran berkas tidak boleh melebihi 2048 KB.', $exception->errors()['document']);
            }
        }
        self::assertSame(1, DocumentUpload::query()->count());
    }

    public function test_photo_upload_is_center_cropped_and_metadata_matches_processed_file(): void
    {
        $owner = User::factory()->participant()->create();
        $definition = Requirement::factory()->create([
            'kode' => 'pas-foto', 'ekstensi_diizinkan' => ['jpg', 'jpeg', 'png'],
            'tipe_mime_diizinkan' => ['image/jpeg', 'image/png'],
        ]);
        $applicability = PeriodRequirement::factory()->for($definition)->create();
        $service = app(PrivateUploadService::class);

        foreach ([['jpg', 800, 600], ['png', 600, 600], ['png', 354, 472]] as [$extension, $width, $height]) {
            $document = $service->store($owner, $applicability, UploadedFile::fake()->image('foto.'.$extension, $width, $height));
            $contents = Storage::disk('private')->get($document->jalur);
            self::assertSame([354, 472], array_slice(getimagesizefromstring($contents), 0, 2));
            self::assertSame(354, $document->lebar);
            self::assertSame(472, $document->tinggi);
            self::assertSame(strlen($contents), $document->ukuran_bita);
            self::assertSame(hash('sha256', $contents), $document->hash_sha256);
            self::assertLessThanOrEqual(2 * 1024 * 1024, strlen($contents));
            self::assertSame($extension === 'jpg' ? 'image/jpeg' : 'image/png', getimagesizefromstring($contents)['mime']);
            $this->actingAs($owner)->get(route('documents.preview', $document))->assertOk();
        }
        self::assertSame(3, DocumentUpload::query()->count());
        self::assertSame(1, DocumentUpload::query()->where('terbaru', true)->count());
    }

    private function applicability(int $maxSizeKb = 2048): PeriodRequirement
    {
        $requirement = Requirement::factory()->create([
            'ekstensi_diizinkan' => ['pdf'],
            'tipe_mime_diizinkan' => ['application/pdf'],
            'ukuran_maksimal_kb' => $maxSizeKb,
        ]);

        return PeriodRequirement::factory()->for($requirement)->create();
    }
}
