<?php

namespace Database\Seeders;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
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
        foreach (['BKDD Kabupaten Sorong', 'Sekretariat Daerah Kabupaten Sorong', 'Dinas Pendidikan dan Kebudayaan'] as $name) {
            WorkUnit::updateOrCreate(['institution_id' => $institution->id, 'name' => $name], ['is_active' => true]);
        }
        $period = RegistrationPeriod::updateOrCreate(['name' => 'Periode Demo Skripsi'], ['opens_at' => now()->subDay(), 'closes_at' => now()->addMonths(3), 'is_active' => true]);
        $requirements = [
            'pas-foto' => ['Pas foto terbaru 3:4', ['jpg', 'jpeg', 'png'], ['image/jpeg', 'image/png']],
            'sk-pangkat' => ['SK pangkat terakhir', ['pdf'], ['application/pdf']],
            'ijazah' => ['Ijazah terakhir', ['pdf'], ['application/pdf']],
        ];
        foreach ($requirements as $code => [$name, $extensions, $mimes]) {
            $requirement = Requirement::updateOrCreate(['code' => $code, 'version' => 1], ['name' => $name, 'instructions' => 'Gunakan berkas yang jelas dan sah.', 'accepted_extensions' => $extensions, 'accepted_mime_types' => $mimes, 'max_size_kb' => 2048, 'is_active' => true]);
            PeriodRequirement::updateOrCreate(['period_id' => $period->id, 'category_id' => null, 'upkp_level_id' => null, 'requirement_id' => $requirement->id], ['condition' => RequirementCondition::Always, 'is_required' => true, 'sort_order' => array_search($code, array_keys($requirements), true) + 1, 'is_active' => true]);
        }
    }
}
