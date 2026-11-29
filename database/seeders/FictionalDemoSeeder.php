<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\RequirementResolver;
use App\Domain\Documents\Services\PrivateUploadService;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use App\Models\WorkUnit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class FictionalDemoSeeder extends Seeder
{
    public function run(RequirementResolver $resolver, PrivateUploadService $uploads): void
    {
        $period = RegistrationPeriod::where('nama', 'Periode Demo Skripsi')->firstOrFail();
        $institution = Institution::where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $workUnit = WorkUnit::where('instansi_id', $institution->id)->firstOrFail();
        $educations = EducationLevel::whereIn('kode', ['slta', 's-1'])->get()->keyBy('kode');
        $rankGrades = RankGrade::whereIn('kode', ['ii-d', 'iii-d'])->get()->keyBy('kode');
        $echelon = Echelon::where('kode', 'IV.a')->firstOrFail();
        $categories = ExamCategory::whereIn('kode', ['ud-i', 'ud-ii', 'upkp'])->get()->keyBy('kode');
        $s2 = UpkpLevel::where('kode', 's-2')->firstOrFail();
        $admin = User::where('username', (string) env('ADMIN_INITIAL_USERNAME', 'admin_bkdd'))->firstOrFail();
        $password = (string) env('DEMO_PARTICIPANT_PASSWORD', '');
        if ($password === '' && ! app()->environment('testing')) {
            throw new RuntimeException('DEMO_PARTICIPANT_PASSWORD wajib diisi sebelum menjalankan seeder demo.');
        }

        // Keep the demo NIPs and exam categories stable across seed runs.
        $participants = [
            ['Nany Naomy', null, 'upkp', ApplicationStatus::Draft],
            ['Erna Panjaitan', null, 'ud-i', ApplicationStatus::Submitted],
            ['Fredy Hendrik Leiwakabessy', 'ST', 'ud-ii', ApplicationStatus::RevisionRequired],
            ['Krisince Siwele', 'S.M', 'upkp', ApplicationStatus::Resubmitted],
            ['Sapar Wahyono', 'S.IP', 'ud-ii', ApplicationStatus::Verified],
            ['Yosafat Yadanfle', null, 'ud-i', ApplicationStatus::Ineligible],
        ];

        foreach ($participants as $index => [$name, $degree, $categoryCode, $status]) {
            $number = $index + 1;
            $nip = sprintf('990000000000000%03d', $number);
            $user = User::updateOrCreate(['nip' => $nip], [
                'name' => $degree ? "{$name}, {$degree}" : $name,
                'username' => null,
                'password' => $password !== '' ? $password : 'TestingDemo!12345',
                'peran' => UserRole::Participant,
                'aktif' => true,
                'wajib_ganti_password' => false,
                'password_diubah_pada' => now(),
            ]);
            if ($user->privasi_disetujui_pada === null) {
                $user->update(['versi_privasi_disetujui' => '1.0', 'privasi_disetujui_pada' => now()]);
            }
            $education = $categoryCode === 'ud-i' ? $educations['slta'] : $educations['s-1'];
            $rankGrade = $categoryCode === 'ud-ii' ? $rankGrades['iii-d'] : $rankGrades['ii-d'];
            $holdsPosition = $categoryCode === 'ud-ii';
            $profile = $user->participantProfile()->updateOrCreate([], ['nama_lengkap' => $name, 'gelar' => $degree, 'tempat_lahir' => 'Tempat Fiktif', 'tanggal_lahir' => '1990-01-01', 'pendidikan_terakhir' => $education->nama, 'jenjang_pendidikan_id' => $education->id, 'pangkat' => $rankGrade->nama, 'golongan' => $rankGrade->golongan, 'pangkat_golongan_id' => $rankGrade->id, 'nomor_sk_pangkat' => "SK-FIKTIF-{$number}", 'tanggal_sk_pangkat' => '2020-01-01', 'tmt_pangkat' => '2020-02-01', 'penandatangan_sk_pangkat' => 'Pejabat Fiktif', 'jabatan' => 'Analis Fiktif', 'menduduki_jabatan' => $holdsPosition, 'tmt_jabatan' => $holdsPosition ? '2021-01-01' : null, 'eselon' => $holdsPosition ? $echelon->kode : null, 'eselon_id' => $holdsPosition ? $echelon->id : null, 'jenis_asal' => 'sorong', 'instansi_id' => $institution->id, 'unit_kerja_id' => $workUnit->id, 'nama_instansi_luar' => null, 'nama_unit_kerja_luar' => null, 'nomor_whatsapp' => '080000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT), 'pegawai_baru_mutasi' => false]);
            $paperTitle = in_array($categoryCode, ['ud-ii', 'upkp'], true) ? 'Makalah fiktif untuk demonstrasi' : null;
            $registration = Registration::updateOrCreate(['peserta_id' => $user->id, 'periode_id' => $period->id], ['kategori_id' => $categories[$categoryCode]->id, 'jenjang_upkp_id' => $categoryCode === 'upkp' ? $s2->id : null, 'status' => $status, 'kode' => $status === ApplicationStatus::Draft ? null : sprintf('DEMO-2026-%04d', $number), 'urutan_kode' => $status === ApplicationStatus::Draft ? null : $number, 'data_draf' => $paperTitle ? ['paper_title' => $paperTitle] : [], 'pendidikan_sesuai_jabatan' => null, 'dikirim_pada' => $status === ApplicationStatus::Draft ? null : now()->subDays(8 - $number)]);
            $eligibility = app(EligibilityEvaluator::class)->evaluate($profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']), $categories[$categoryCode], $paperTitle, null, CarbonImmutable::now('Asia/Jayapura'));
            $registration->update(['hasil_kelayakan' => $eligibility->toArray(), 'kelayakan_diperiksa_pada' => $eligibility->evaluatedAt, 'sidik_kelayakan' => app(EligibilityFingerprint::class)->for($profile, $registration)]);

            if ($status !== ApplicationStatus::Draft) {
                $profile = $user->participantProfile()->with(['user', 'institution', 'workUnit'])->firstOrFail();
                $registration->submissions()->firstOrCreate(['urutan' => 1], fn () => [
                    'kunci_idempotensi' => hash('sha256', "demo-submission-{$number}"),
                    'snapshot_profil' => $profile->snapshot(),
                    'snapshot_pendaftaran' => [
                        'periode_id' => $period->id, 'period_name' => $period->nama,
                        'kategori_id' => $categories[$categoryCode]->id, 'category_code' => $categoryCode,
                        'category_name' => $categories[$categoryCode]->nama,
                        'jenjang_upkp_id' => $categoryCode === 'upkp' ? $s2->id : null,
                        'upkp_level_code' => $categoryCode === 'upkp' ? $s2->kode : null,
                        'upkp_level_name' => $categoryCode === 'upkp' ? $s2->nama : null,
                        'category_data' => $registration->data_draf, 'eligibility_snapshot' => $eligibility->toArray(), 'konfirmasi_peringatan_luar' => false,
                    ],
                    'snapshot_persyaratan' => $this->demoDocuments($registration, $user, $resolver, $uploads),
                    'versi_pernyataan' => 'truth-v1',
                    'pernyataan_disetujui_pada' => $registration->dikirim_pada, 'dikirim_pada' => $registration->dikirim_pada,
                    'dikirim_oleh' => $user->id,
                ]);
                $registration->statusHistories()->firstOrCreate(['status_tujuan' => $status->value], [
                    'status_asal' => ApplicationStatus::Draft, 'pelaku_id' => $status === ApplicationStatus::Submitted ? $user->id : $admin->id,
                    'alasan' => in_array($status, [ApplicationStatus::RevisionRequired, ApplicationStatus::Ineligible, ApplicationStatus::Cancelled], true) ? 'Keterangan fiktif untuk demonstrasi.' : null,
                    'diubah_pada' => $registration->dikirim_pada,
                ]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function demoDocuments(Registration $registration, User $user, RequirementResolver $resolver, PrivateUploadService $uploads): array
    {
        return $resolver->forApplication($registration)->map(function ($rule) use ($user, $uploads): array {
            if ($rule->kode === 'biodata') {
                return $rule->snapshot(null);
            }

            $document = $user->documentUploads()->latest()->where('persyaratan_periode_id', $rule->id)->first();
            if ($document) {
                return $rule->snapshot($document);
            }

            $path = tempnam(sys_get_temp_dir(), 'udupkp-demo-');
            try {
                if ($rule->kode === 'pas-foto') {
                    $image = imagecreatetruecolor(354, 472);
                    imagefill($image, 0, 0, imagecolorallocate($image, 168, 35, 42));
                    imagestring($image, 5, 120, 226, 'FOTO DUMMY', imagecolorallocate($image, 255, 255, 255));
                    imagepng($image, $path);
                    $file = new UploadedFile($path, 'pas-foto-dummy.png', 'image/png', null, true);
                } else {
                    file_put_contents($path, Pdf::loadHTML('<h1>Dokumen dummy</h1><p>Contoh fiktif untuk pengujian UD-UPKP.</p>')->output());
                    $file = new UploadedFile($path, $rule->kode.'-dummy.pdf', 'application/pdf', null, true);
                }

                return $rule->snapshot($uploads->store($user, $rule, $file));
            } finally {
                unlink($path);
            }
        })->values()->all();
    }
}
