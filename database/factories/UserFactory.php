<?php

namespace Database\Factories;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nip' => fake()->unique()->numerify('##################'),
            'username' => null,
            'password' => static::$password ??= Hash::make('password'),
            'peran' => UserRole::Participant,
            'aktif' => true,
            'wajib_ganti_password' => false,
            'password_diubah_pada' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function participant(): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => UserRole::Participant,
            'username' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'nip' => null,
            'username' => fake()->unique()->userName(),
            'peran' => UserRole::Admin,
        ]);
    }
}
