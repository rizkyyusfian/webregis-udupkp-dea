<?php

namespace Database\Factories;

use App\Models\RegistrationPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RegistrationPeriod> */
class RegistrationPeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Periode '.fake()->unique()->year(),
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addMonth(),
            'is_active' => false,
        ];
    }
}
