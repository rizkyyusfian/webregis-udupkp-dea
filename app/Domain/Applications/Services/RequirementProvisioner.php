<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\ExamCategory;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;

final class RequirementProvisioner
{
    /** @var array<string, array{name: string, extensions: list<string>, mimes: list<string>, max_kb: int, instructions: string}> */
    private const DEFINITIONS = [
        'sk-pangkat' => ['name' => 'SK kenaikan pangkat terakhir', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Unggah satu dokumen PDF yang jelas dan lengkap.'],
        'sk-jabatan' => ['name' => 'SK jabatan struktural', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Unggah SK jabatan terbaru.'],
        'pas-foto' => ['name' => 'Pas foto terbaru', 'extensions' => ['jpg', 'jpeg', 'png'], 'mimes' => ['image/jpeg', 'image/png'], 'max_kb' => 2048, 'instructions' => 'Gunakan latar merah dan pakaian khaki.'],
        'sk-mutasi' => ['name' => 'SK pindah atau mutasi', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Wajib bagi pegawai yang baru mutasi.'],
        'ijazah' => ['name' => 'Ijazah terakhir', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Unggah ijazah yang digunakan untuk UPKP.'],
        'transkrip' => ['name' => 'Transkrip nilai', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Unggah transkrip untuk ijazah terakhir.'],
        'izin-belajar' => ['name' => 'Rekomendasi atau surat izin belajar', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Unggah rekomendasi atau surat izin belajar dari Bupati Sorong.'],
        'pddikti' => ['name' => 'Screenshot profil PDDIKTI', 'extensions' => ['jpg', 'jpeg', 'png'], 'mimes' => ['image/jpeg', 'image/png'], 'max_kb' => 2048, 'instructions' => 'Unggah screenshot profil pada website PDDIKTI.'],
        'makalah' => ['name' => 'Makalah', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Judul pada makalah harus sama dengan judul pada formulir.'],
        'anjab' => ['name' => 'Dokumen Analisis Jabatan (ANJAB)', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Wajib bagi peserta dari instansi luar.'],
        'abk' => ['name' => 'Dokumen Analisis Beban Kerja (ABK)', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Wajib bagi peserta dari instansi luar.'],
        'rpjmd' => ['name' => 'RPJMD instansi asal', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Wajib bagi peserta dari instansi luar.'],
        'biodata' => ['name' => 'Biodata peserta', 'extensions' => ['pdf'], 'mimes' => ['application/pdf'], 'max_kb' => 5120, 'instructions' => 'Dibuat otomatis saat pengajuan dikirim.'],
    ];

    public function provision(RegistrationPeriod $period): void
    {
        $requirements = collect(self::DEFINITIONS)->mapWithKeys(function (array $definition, string $code): array {
            $requirement = Requirement::updateOrCreate(['code' => $code, 'version' => 1], [
                'name' => $definition['name'],
                'instructions' => $definition['instructions'],
                'accepted_extensions' => $definition['extensions'],
                'accepted_mime_types' => $definition['mimes'],
                'max_size_kb' => $definition['max_kb'],
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by' => null,
            ]);

            return [$code => $requirement];
        });

        $categories = ExamCategory::query()->whereIn('code', ['ud-i', 'ud-ii', 'upkp'])->get()->keyBy('code');
        $levels = UpkpLevel::query()->get()->keyBy('code');
        $rows = [];
        $add = function (string $code, ?string $category, ?string $level, RequirementCondition $condition) use (&$rows, $requirements, $categories, $levels): void {
            $rows[] = [
                'requirement_id' => $requirements[$code]->id,
                'category_id' => $category ? $categories[$category]->id : null,
                'upkp_level_id' => $level ? $levels[$level]->id : null,
                'condition' => $condition,
            ];
        };

        foreach (['sk-pangkat', 'pas-foto', 'biodata'] as $code) $add($code, null, null, RequirementCondition::Always);
        $add('sk-mutasi', null, null, RequirementCondition::NewlyTransferred);
        foreach (['anjab', 'abk', 'rpjmd'] as $code) $add($code, null, null, RequirementCondition::OutsideInstitution);
        $add('sk-jabatan', 'ud-i', null, RequirementCondition::HoldsPosition);
        foreach (['sk-jabatan', 'makalah'] as $code) $add($code, 'ud-ii', null, RequirementCondition::Always);
        foreach (['ijazah', 'transkrip', 'izin-belajar'] as $code) $add($code, 'upkp', null, RequirementCondition::Always);
        $add('sk-jabatan', 'upkp', null, RequirementCondition::HoldsPosition);
        foreach (['d-iii', 'd-iv', 's-1', 's-2', 's-3'] as $level) $add('pddikti', 'upkp', $level, RequirementCondition::Always);
        foreach (['d-iv', 's-1', 's-2', 's-3'] as $level) $add('makalah', 'upkp', $level, RequirementCondition::Always);

        PeriodRequirement::query()->where('period_id', $period->id)->update(['is_active' => false]);
        foreach ($rows as $index => $row) {
            PeriodRequirement::updateOrCreate([
                'period_id' => $period->id,
                'category_id' => $row['category_id'],
                'upkp_level_id' => $row['upkp_level_id'],
                'requirement_id' => $row['requirement_id'],
            ], [
                'condition' => $row['condition'],
                'is_required' => true,
                'sort_order' => $index + 1,
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by' => null,
            ]);
        }
    }
}
