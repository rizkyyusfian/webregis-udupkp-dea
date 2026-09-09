<?php

namespace Database\Factories;

use App\Models\Requirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Requirement> */
class RequirementFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->unique()->bothify('requirement-####-????');

        return [
            'kode' => $code,
            'versi' => 1,
            'nama' => fake()->sentence(3),
            'petunjuk' => fake()->sentence(),
            'ekstensi_diizinkan' => ['pdf'],
            'tipe_mime_diizinkan' => ['application/pdf'],
            'ukuran_maksimal_kb' => 2048,
            'aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'aktif' => false,
            'dinonaktifkan_pada' => now(),
        ]);
    }
}
