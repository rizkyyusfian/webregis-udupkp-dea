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
            ExamCategory::updateOrCreate(['code' => $code], ['name' => $name, 'sort_order' => array_search($code, array_keys(ExamCategory::DEFINITIONS), true) + 1, 'is_active' => true]);
        }
        foreach (UpkpLevel::DEFINITIONS as $code => $name) {
            UpkpLevel::updateOrCreate(['code' => $code], ['name' => $name, 'sort_order' => array_search($code, array_keys(UpkpLevel::DEFINITIONS), true) + 1, 'is_active' => true]);
        }
        $institution = Institution::updateOrCreate(['name' => 'Pemerintah Kabupaten Sorong'], ['is_active' => true]);
        foreach (require database_path('seeders/data/opds.php') as $name) {
            WorkUnit::updateOrCreate(['institution_id' => $institution->id, 'name' => $name], ['is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        }
        foreach (require database_path('seeders/data/rank_grades.php') as $index => $row) {
            RankGrade::updateOrCreate(['code' => $row['code']], [...$row, 'sort_order' => $index + 1, 'is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        }
        foreach (require database_path('seeders/data/echelons.php') as $index => $row) {
            Echelon::updateOrCreate(['code' => $row['code']], [...$row, 'sort_order' => $index + 1, 'is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        }
        foreach (require database_path('seeders/data/education_levels.php') as $index => $row) {
            EducationLevel::updateOrCreate(['code' => $row['code']], [...$row, 'sort_order' => $index + 1, 'is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        }
        $period = RegistrationPeriod::updateOrCreate(['name' => 'Periode Demo Skripsi'], ['opens_at' => now()->subDay(), 'closes_at' => now()->addMonths(3), 'is_active' => true]);
        app(RequirementProvisioner::class)->provision($period);
    }
}
