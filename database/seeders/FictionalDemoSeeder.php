<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Domain\Applications\Services\EligibilityFingerprint;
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
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class FictionalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $period = RegistrationPeriod::where('nama', 'Periode Demo Skripsi')->firstOrFail();
        $institution = Institution::where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $workUnit = WorkUnit::where('instansi_id', $institution->id)->firstOrFail();
        $educations = EducationLevel::whereIn('kode', ['slta', 's-1'])->get()->keyBy('kode');
        $rankGrades = RankGrade::whereIn('kode', ['ii-d', 'iii-d'])->get()->keyBy('kode');
        $echelon = Echelon::where('kode', 'IV.a')->firstOrFail();
        $categories = ExamCategory::whereIn('kode', ['ud-i', 'ud-ii', 'upkp'])->get()->keyBy('kode');
        $s1 = UpkpLevel::where('kode', 's-1')->firstOrFail();
        $admin = User::whereNotNull('username')->firstOrFail();
        $statuses = ApplicationStatus::cases();

        foreach ($statuses as $index => $status) {
            $number = $index + 1;
            $nip = '990000000000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $user = User::updateOrCreate(['nip' => $nip], ['name' => "Peserta Fiktif {$number}, S.E.", 'username' => null, 'password' => env('DEMO_PARTICIPANT_PASSWORD', 'DemoPeserta!123'), 'peran' => UserRole::Participant, 'aktif' => true, 'wajib_ganti_password' => false, 'password_diubah_pada' => now()]);
            $categoryCode = $index % 3 === 0 ? 'upkp' : ($index % 2 === 0 ? 'ud-ii' : 'ud-i');
            $education = $categoryCode === 'ud-i' ? $educations['slta'] : $educations['s-1'];
            $rankGrade = $categoryCode === 'ud-ii' ? $rankGrades['iii-d'] : $rankGrades['ii-d'];
            $holdsPosition = $categoryCode === 'ud-ii';
            $profile = $user->participantProfile()->updateOrCreate([], ['nama_lengkap' => "Peserta Fiktif {$number}", 'gelar' => 'S.E.', 'tempat_lahir' => 'Tempat Fiktif', 'tanggal_lahir' => '1990-01-01', 'pendidikan_terakhir' => $education->nama, 'jenjang_pendidikan_id' => $education->id, 'pangkat' => $rankGrade->nama, 'golongan' => $rankGrade->golongan, 'pangkat_golongan_id' => $rankGrade->id, 'nomor_sk_pangkat' => "SK-FIKTIF-{$number}", 'tanggal_sk_pangkat' => '2020-01-01', 'tmt_pangkat' => '2020-02-01', 'penandatangan_sk_pangkat' => 'Pejabat Fiktif', 'jabatan' => 'Analis Fiktif', 'menduduki_jabatan' => $holdsPosition, 'tmt_jabatan' => $holdsPosition ? '2021-01-01' : null, 'eselon' => $holdsPosition ? $echelon->kode : null, 'eselon_id' => $holdsPosition ? $echelon->id : null, 'jenis_asal' => 'sorong', 'instansi_id' => $institution->id, 'unit_kerja_id' => $workUnit->id, 'nama_instansi_luar' => null, 'nama_unit_kerja_luar' => null, 'nomor_whatsapp' => '080000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT), 'pegawai_baru_mutasi' => false]);
            $paperTitle = in_array($categoryCode, ['ud-ii', 'upkp'], true) ? 'Makalah fiktif untuk demonstrasi' : null;
            $registration = Registration::updateOrCreate(['peserta_id' => $user->id, 'periode_id' => $period->id], ['kategori_id' => $categories[$categoryCode]->id, 'jenjang_upkp_id' => $categoryCode === 'upkp' ? $s1->id : null, 'status' => $status, 'kode' => $status === ApplicationStatus::Draft ? null : sprintf('DEMO-2026-%04d', $number), 'urutan_kode' => $status === ApplicationStatus::Draft ? null : $number, 'data_draf' => $paperTitle ? ['paper_title' => $paperTitle] : [], 'pendidikan_sesuai_jabatan' => null, 'dikirim_pada' => $status === ApplicationStatus::Draft ? null : now()->subDays(8 - $number)]);
            $eligibility = app(EligibilityEvaluator::class)->evaluate($profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']), $categories[$categoryCode], $paperTitle, null, CarbonImmutable::now('Asia/Jayapura'));
            $registration->update(['hasil_kelayakan' => $eligibility->toArray(), 'kelayakan_diperiksa_pada' => $eligibility->evaluatedAt, 'sidik_kelayakan' => app(EligibilityFingerprint::class)->for($profile, $registration)]);

            if ($status !== ApplicationStatus::Draft) {
                $profile = $user->participantProfile()->with(['user', 'institution', 'workUnit'])->firstOrFail();
                $registration->submissions()->firstOrCreate(['urutan' => 1], [
                    'kunci_idempotensi' => hash('sha256', "demo-submission-{$number}"),
                    'snapshot_profil' => $profile->snapshot(),
                    'snapshot_pendaftaran' => [
                        'periode_id' => $period->id, 'period_name' => $period->nama,
                        'kategori_id' => $categories[$categoryCode]->id, 'category_code' => $categoryCode,
                        'category_name' => $categories[$categoryCode]->nama,
                        'jenjang_upkp_id' => $categoryCode === 'upkp' ? $s1->id : null,
                        'upkp_level_code' => $categoryCode === 'upkp' ? $s1->kode : null,
                        'upkp_level_name' => $categoryCode === 'upkp' ? $s1->nama : null,
                        'category_data' => $registration->data_draf, 'eligibility_snapshot' => $eligibility->toArray(), 'konfirmasi_peringatan_luar' => false,
                    ],
                    'snapshot_persyaratan' => [], 'versi_pernyataan' => 'demo-truth-v1',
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
}
