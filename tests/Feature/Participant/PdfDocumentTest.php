<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\SubmissionPdfData;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\RegistrationSubmission;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $participant->participantProfile->update(['nama_lengkap' => 'Nama Profil Setelah Pengiriman']);

        $response = $this->actingAs($participant)->get(route('participant.pendaftaran.biodata', $registration));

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
        self::assertSame(['Ijazah', 'Transkrip Nilai', 'Rekomendasi Belajar', 'PDDIKTI', 'Makalah'], $upkpData['upkp_documents']->pluck('nama')->all());

        foreach ([[$udOne, $udOneData], [$udTwo, $udTwoData], [$upkp, $upkpData]] as [$registration, $data]) {
            $html = view($data['view'], $data)->render();
            self::assertStringNotContainsString($registration->kode, $html);
            self::assertStringContainsString($data['profile']['nip'], $html);
        }
    }

    public function test_biodata_uses_uploaded_snapshot_photo_and_current_document_codes_with_formal_heading(): void
    {
        Storage::fake('private');
        [$registration, $participant, , $submission] = $this->scenario(ApplicationStatus::Submitted, 'upkp', 'S-2');
        $requirement = Requirement::factory()->create([
            'kode' => 'pas-foto', 'ekstensi_diizinkan' => ['png'], 'tipe_mime_diizinkan' => ['image/png'],
        ]);
        $periodRequirement = PeriodRequirement::factory()->for($requirement)->create();
        $service = app(PrivateUploadService::class);
        $photo = $service->store($participant, $periodRequirement, UploadedFile::fake()->image('foto.png', 600, 600));
        $codes = ['diploma' => 'ijazah', 'transcript' => 'transkrip', 'study_recommendation' => 'izin-belajar', 'paper' => 'makalah'];
        $snapshot = collect($submission->snapshot_persyaratan)->map(fn ($item) => [...$item, 'kode' => $codes[$item['kode']] ?? $item['kode']])->all();
        $snapshot[] = ['kode' => 'pas-foto', 'nama' => 'Pas foto', 'unggahan_dokumen_id' => $photo->id, 'document_version' => 1];
        $submission = $submission->replicate();
        $submission->fill(['urutan' => 2, 'kunci_idempotensi' => hash('sha256', fake()->uuid()), 'snapshot_persyaratan' => $snapshot])->save();
        $service->store($participant, $periodRequirement, UploadedFile::fake()->image('foto-baru.png', 800, 600));

        $data = app(SubmissionPdfData::class)->biodata($registration, $submission);
        self::assertSame('data:image/png;base64,'.base64_encode(Storage::disk('private')->get($photo->jalur)), $data['photo_data_uri']);
        self::assertSame(['ijazah', 'transkrip', 'izin-belajar', 'pddikti', 'makalah'], $data['upkp_documents']->pluck('kode')->all());
        self::assertSame('makalah', $data['paper_document']['kode']);
        $html = view($data['view'], $data)->render();
        self::assertStringContainsString('<h1>BIODATA PESERTA UPKP S2</h1>', $html);
        self::assertStringContainsString($data['photo_data_uri'], $html);
        self::assertStringContainsString('Judul Makalah Fiktif', $html);
        self::assertStringNotContainsString('data berasal dari snapshot', $html);
        self::assertStringNotContainsString('BADAN KEPEGAWAIAN DAN PENGEMBANGAN', $html);
        self::assertStringNotContainsString('Sistem Registrasi UD-UPKP Kabupaten Sorong - Halaman', $html);
        $this->actingAs($participant)->get(route('participant.pendaftaran.biodata', $registration))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_registration_proof_is_available_only_after_verified_and_contains_verification_metadata(): void
    {
        [$pending, $pendingParticipant] = $this->scenario(ApplicationStatus::Submitted);
        $this->actingAs($pendingParticipant)->get(route('participant.pendaftaran.proof', $pending))->assertNotFound();

        [$verified, $participant, $admin, $submission] = $this->scenario(ApplicationStatus::Verified);
        Storage::fake('private');
        $requirement = Requirement::factory()->create([
            'kode' => 'pas-foto', 'ekstensi_diizinkan' => ['png'], 'tipe_mime_diizinkan' => ['image/png'],
        ]);
        $periodRequirement = PeriodRequirement::factory()->for($requirement)->create();
        $photo = app(PrivateUploadService::class)->store($participant, $periodRequirement, UploadedFile::fake()->image('foto.png', 600, 600));
        $submission = $submission->replicate();
        $submission->fill([
            'urutan' => 2,
            'kunci_idempotensi' => hash('sha256', fake()->uuid()),
            'snapshot_persyaratan' => [
                ['kode' => 'pas-foto', 'unggahan_dokumen_id' => $photo->id],
            ],
        ])->save();
        $response = $this->actingAs($participant)->get(route('participant.pendaftaran.proof', $verified));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', $response->getContent());

        $data = app(SubmissionPdfData::class)->proof($verified, $submission);
        self::assertSame($verified->kode, $data['registration_code']);
        self::assertSame($admin->name, $data['verifier_name']);
        self::assertSame('Terverifikasi', $data['status']);
        $html = view('pdf.registration-proof', $data)->render();
        self::assertStringContainsString('class="page-footer">Dokumen ini dibuat secara otomatis oleh sistem.', $html);
        self::assertStringContainsString('data:image/png;base64,'.base64_encode(Storage::disk('private')->get($photo->jalur)), $html);
        self::assertStringContainsString('<strong>Terverifikasi</strong>', $html);
        self::assertStringNotContainsString('Tanda tangan', $html);
        self::assertStringContainsString($data['nip'], $html);
        self::assertStringNotContainsString('QR', $html);
    }

    public function test_other_participant_cannot_download_biodata_or_proof(): void
    {
        [$registration, $participant] = $this->scenario(ApplicationStatus::Verified);
        $stranger = User::factory()->participant()->create();

        $this->actingAs($stranger)->get(route('participant.pendaftaran.biodata', $registration))->assertForbidden();
        $this->actingAs($stranger)->get(route('participant.pendaftaran.proof', $registration))->assertForbidden();
        $this->actingAs($participant)->get(route('participant.pendaftaran.biodata', $registration))->assertOk();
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
        $period = RegistrationPeriod::factory()->create(['nama' => 'Periode 2026']);
        $categoryName = match ($categoryCode) {
            'ud-i' => 'Ujian Dinas Tingkat I',
            'ud-ii' => 'Ujian Dinas Tingkat II',
            default => 'Ujian Penyesuaian Kenaikan Pangkat',
        };
        $category = ExamCategory::query()->firstOrCreate(
            ['kode' => $categoryCode],
            ['nama' => $categoryName, 'urutan' => 99, 'aktif' => true],
        );
        $level = $levelName ? UpkpLevel::query()->firstOrCreate(
            ['kode' => strtolower($levelName)],
            ['nama' => $levelName, 'urutan' => 99, 'aktif' => true],
        ) : null;
        $registrationCode = strtoupper(str_replace('-', '', $categoryCode)).'-2026-'.fake()->unique()->numerify('####');
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id,
            'kategori_id' => $category->id,
            'jenjang_upkp_id' => $level?->id,
            'status' => $status,
            'kode' => $registrationCode,
            'urutan_kode' => 1,
            'dikirim_pada' => now()->subDay(),
        ]);
        $submission = $registration->submissions()->create([
            'urutan' => 1,
            'kunci_idempotensi' => hash('sha256', fake()->uuid()),
            'snapshot_profil' => [
                'nip' => $participant->nip,
                'nama_lengkap' => 'Peserta Snapshot',
                'gelar' => 'S.E.',
                'tempat_lahir' => 'Sorong',
                'tanggal_lahir' => '1990-01-01',
                'pendidikan_terakhir' => 'S-1 Administrasi Publik',
                'pangkat' => 'Penata Muda',
                'golongan' => 'III/a',
                'nomor_sk_pangkat' => 'SK-001/2020',
                'tanggal_sk_pangkat' => '2020-12-01',
                'tmt_pangkat' => '2021-01-01',
                'penandatangan_sk_pangkat' => 'Bupati Sorong',
                'jabatan' => 'Analis SDM Aparatur',
                'menduduki_jabatan' => true,
                'tmt_jabatan' => '2022-01-01',
                'eselon' => 'IV/a',
                'jenis_asal' => 'outside',
                'institution_name' => 'Pemerintah Kabupaten Fakfak',
                'work_unit_name' => 'Badan Kepegawaian Daerah',
                'nomor_whatsapp' => '6281234567890',
                'pegawai_baru_mutasi' => false,
            ],
            'snapshot_pendaftaran' => [
                'kode' => $registration->kode,
                'period_name' => $period->nama,
                'category_code' => $categoryCode,
                'category_name' => $category->nama,
                'upkp_level_code' => $level?->kode,
                'upkp_level_name' => $level?->nama,
                'category_data' => ['paper_title' => 'Judul Makalah Fiktif'],
            ],
            'snapshot_persyaratan' => collect([
                ['kode' => 'diploma', 'nama' => 'Ijazah'],
                ['kode' => 'transcript', 'nama' => 'Transkrip Nilai'],
                ['kode' => 'study_recommendation', 'nama' => 'Rekomendasi Belajar'],
                ['kode' => 'pddikti', 'nama' => 'PDDIKTI'],
                ['kode' => 'paper', 'nama' => 'Makalah'],
            ])->map(fn (array $item, int $index): array => [...$item, 'unggahan_dokumen_id' => $index + 1, 'document_version' => 1])->all(),
            'versi_pernyataan' => 'truth-v1',
            'pernyataan_disetujui_pada' => now()->subDay(),
            'dikirim_pada' => now()->subDay(),
            'dikirim_oleh' => $participant->id,
        ]);

        if ($status === ApplicationStatus::Verified) {
            $registration->statusHistories()->create([
                'status_asal' => ApplicationStatus::Submitted,
                'status_tujuan' => ApplicationStatus::Verified,
                'pelaku_id' => $admin->id,
                'diubah_pada' => now(),
            ]);
        }

        return [$registration, $participant, $admin, $submission];
    }
}
