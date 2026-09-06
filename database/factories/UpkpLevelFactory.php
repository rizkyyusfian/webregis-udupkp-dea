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
            'code' => $code,
            'name' => UpkpLevel::DEFINITIONS[$code],
            'sort_order' => array_search($code, array_keys(UpkpLevel::DEFINITIONS), true) + 1,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false, 'deactivated_at' => now()]);
    }
}
