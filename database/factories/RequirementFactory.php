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
            'code' => $code,
            'version' => 1,
            'name' => fake()->sentence(3),
            'instructions' => fake()->sentence(),
            'accepted_extensions' => ['pdf'],
            'accepted_mime_types' => ['application/pdf'],
            'max_size_kb' => 2048,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
            'deactivated_at' => now(),
        ]);
    }
}
