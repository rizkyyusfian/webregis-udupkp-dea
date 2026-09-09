<?php

namespace Database\Factories;

use App\Models\ExamCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamCategory> */
class ExamCategoryFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->unique()->randomElement(array_keys(ExamCategory::DEFINITIONS));

        return [
            'kode' => $code,
            'nama' => ExamCategory::DEFINITIONS[$code],
            'urutan' => array_search($code, array_keys(ExamCategory::DEFINITIONS), true) + 1,
            'aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['aktif' => false, 'dinonaktifkan_pada' => now()]);
    }
}
