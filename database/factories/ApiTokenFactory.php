<?php

namespace Database\Factories;

use App\Models\ApiToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiToken>
 */
class ApiTokenFactory extends Factory
{
    /**
     * Хеш случайного значения; чтобы знать открытый токен в тесте — state plain().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'token_hash' => ApiToken::hash(bin2hex(random_bytes(32))),
            'created_by' => null,
            'last_used_at' => null,
            'revoked_at' => null,
        ];
    }

    public function plain(string $plain): static
    {
        return $this->state(fn () => ['token_hash' => ApiToken::hash($plain)]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['revoked_at' => now()->subHour()]);
    }
}
