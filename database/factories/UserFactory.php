<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'login' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Admin,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function analyst(): static
    {
        return $this->state(fn () => ['role' => UserRole::Analyst]);
    }

    /**
     * Служебный пользователь для фоновых действий (автозакрытие опросов).
     */
    public function system(): static
    {
        return $this->state(fn () => ['login' => 'system', 'role' => UserRole::System]);
    }
}
