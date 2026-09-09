<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkUnit> */
class WorkUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'instansi_id' => Institution::factory(),
            'nama' => fake()->unique()->bothify('Unit Kerja ????-####'),
            'aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['aktif' => false, 'dinonaktifkan_pada' => now()]);
    }
}
