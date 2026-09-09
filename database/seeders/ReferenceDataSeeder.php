<?php

namespace Database\Seeders;

use App\Domain\Applications\Services\RequirementProvisioner;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\WorkUnit;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ExamCategory::DEFINITIONS as $code => $name) {
            ExamCategory::updateOrCreate(['kode' => $code], ['nama' => $name, 'urutan' => array_search($code, array_keys(ExamCategory::DEFINITIONS), true) + 1, 'aktif' => true]);
        }
        foreach (UpkpLevel::DEFINITIONS as $code => $name) {
            UpkpLevel::updateOrCreate(['kode' => $code], ['nama' => $name, 'urutan' => array_search($code, array_keys(UpkpLevel::DEFINITIONS), true) + 1, 'aktif' => true]);
        }
        $institution = Institution::updateOrCreate(['nama' => 'Pemerintah Kabupaten Sorong'], ['aktif' => true]);
        foreach (require database_path('seeders/data/opds.php') as $name) {
            WorkUnit::updateOrCreate(['instansi_id' => $institution->id, 'nama' => $name], ['aktif' => true, 'dinonaktifkan_pada' => null, 'dinonaktifkan_oleh' => null]);
        }
        foreach (require database_path('seeders/data/pangkat_golongan.php') as $index => $row) {
            RankGrade::updateOrCreate(['kode' => $row['kode']], [...$row, 'urutan' => $index + 1, 'aktif' => true, 'dinonaktifkan_pada' => null, 'dinonaktifkan_oleh' => null]);
        }
        foreach (require database_path('seeders/data/eselon.php') as $index => $row) {
            Echelon::updateOrCreate(['kode' => $row['kode']], [...$row, 'urutan' => $index + 1, 'aktif' => true, 'dinonaktifkan_pada' => null, 'dinonaktifkan_oleh' => null]);
        }
        foreach (require database_path('seeders/data/jenjang_pendidikan.php') as $index => $row) {
            EducationLevel::updateOrCreate(['kode' => $row['kode']], [...$row, 'urutan' => $index + 1, 'aktif' => true, 'dinonaktifkan_pada' => null, 'dinonaktifkan_oleh' => null]);
        }
        $period = RegistrationPeriod::updateOrCreate(['nama' => 'Periode Demo Skripsi'], ['dibuka_pada' => now()->subDay(), 'ditutup_pada' => now()->addMonths(3), 'aktif' => true]);
        app(RequirementProvisioner::class)->provision($period);
    }
}
