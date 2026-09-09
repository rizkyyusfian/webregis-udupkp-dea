<?php

namespace Database\Factories;

use App\Models\UpkpLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UpkpLevel> */
class UpkpLevelFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->unique()->randomElement(array_keys(UpkpLevel::DEFINITIONS));

        return [
            'kode' => $code,
            'nama' => UpkpLevel::DEFINITIONS[$code],
            'urutan' => array_search($code, array_keys(UpkpLevel::DEFINITIONS), true) + 1,
            'aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['aktif' => false, 'dinonaktifkan_pada' => now()]);
    }
}
