<?php

namespace Database\Factories;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PeriodRequirement> */
class PeriodRequirementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'periode_id' => RegistrationPeriod::factory(),
            'kategori_id' => null,
            'jenjang_upkp_id' => null,
            'kode' => fake()->unique()->bothify('requirement-####-????'),
            'versi' => 1,
            'nama' => fake()->sentence(3),
            'petunjuk' => fake()->sentence(),
            'ekstensi_diizinkan' => ['pdf'],
            'tipe_mime_diizinkan' => ['application/pdf'],
            'ukuran_maksimal_kb' => 2048,
            'kondisi' => RequirementCondition::Always,
            'wajib' => true,
            'urutan' => fake()->numberBetween(1, 100),
            'aktif' => true,
        ];
    }
}
