<?php

namespace Database\Factories;

use App\Enums\PollStatus;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => PollStatus::Draft,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PollStatus::Draft]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => PollStatus::Published]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => PollStatus::Closed]);
    }
}
