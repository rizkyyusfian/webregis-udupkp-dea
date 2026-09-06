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
            'period_id' => RegistrationPeriod::factory(),
            'category_id' => null,
            'upkp_level_id' => null,
            'requirement_id' => Requirement::factory(),
            'condition' => RequirementCondition::Always,
            'is_required' => true,
            'sort_order' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
