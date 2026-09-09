<?php

namespace Database\Factories;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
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
            'persyaratan_id' => Requirement::factory(),
            'kondisi' => RequirementCondition::Always,
            'wajib' => true,
            'urutan' => fake()->numberBetween(1, 100),
            'aktif' => true,
        ];
    }
}
