<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Institution> */
class InstitutionFactory extends Factory
{
    public function definition(): array
    {
        return ['nama' => fake()->unique()->company(), 'aktif' => true];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['aktif' => false, 'dinonaktifkan_pada' => now()]);
    }
}
