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
            'nama' => 'Periode '.fake()->unique()->year(),
            'dibuka_pada' => now()->subDay(),
            'ditutup_pada' => now()->addMonth(),
            'aktif' => false,
        ];
    }
}
