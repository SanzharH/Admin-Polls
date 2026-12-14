<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'type' => QuestionType::Text,
            'text' => fake()->sentence(5),
            'is_required' => true,
            'position' => 1,
        ];
    }

    /**
     * Вопрос single с указанными вариантами.
     *
     * @param  list<string>  $options
     */
    public function single(array $options = ['Да', 'Нет']): static
    {
        return $this->state(fn () => ['type' => QuestionType::Single])
            ->withOptions($options);
    }

    /**
     * @param  list<string>  $options
     */
    public function multiple(array $options = ['A', 'B', 'C'], int $min = 1, ?int $max = null): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::Multiple,
            'min_choices' => $min,
            'max_choices' => $max ?? count($options),
        ])->withOptions($options);
    }

    public function scale(int $max = 5): static
    {
        return $this->state(fn () => ['type' => QuestionType::Scale, 'scale_max' => $max]);
    }

    public function text(): static
    {
        return $this->state(fn () => ['type' => QuestionType::Text]);
    }

    public function optional(): static
    {
        return $this->state(fn () => ['is_required' => false]);
    }

    /**
     * @param  list<string>  $options
     */
    private function withOptions(array $options): static
    {
        return $this->afterCreating(function (Question $question) use ($options): void {
            foreach (array_values($options) as $index => $text) {
                QuestionOption::factory()->for($question)->create([
                    'text' => $text,
                    'position' => $index + 1,
                ]);
            }
        });
    }
}
