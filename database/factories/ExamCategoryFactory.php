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
            'code' => $code,
            'name' => ExamCategory::DEFINITIONS[$code],
            'sort_order' => array_search($code, array_keys(ExamCategory::DEFINITIONS), true) + 1,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false, 'deactivated_at' => now()]);
    }
}
