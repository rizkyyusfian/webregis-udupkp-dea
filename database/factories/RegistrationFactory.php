<?php

namespace Database\Factories;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Registration> */
class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'participant_id' => User::factory()->participant(),
            'period_id' => RegistrationPeriod::factory(),
            'category_id' => ExamCategory::factory(),
            'upkp_level_id' => null,
            'status' => ApplicationStatus::Draft,
            'draft_data' => [],
            'outside_warning_confirmed' => false,
        ];
    }
}
