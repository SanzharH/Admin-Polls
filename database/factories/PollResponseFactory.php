<?php

namespace Database\Factories;

use App\Models\FormToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Прохождение опроса. Короткая ссылка и одноразовый токен формы
 * создаются автоматически для опроса прохождения.
 *
 * @extends Factory<PollResponse>
 */
class PollResponseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $submittedAt = now()->subMinutes(fake()->numberBetween(1, 600));
        $duration = fake()->numberBetween(20, 600);

        return [
            'poll_id' => Poll::factory()->published(),
            'short_link_id' => fn (array $attributes) => ShortLink::factory()->create(['poll_id' => $attributes['poll_id']])->id,
            'form_token_id' => fn (array $attributes) => $this->createFormToken($attributes['short_link_id'], $submittedAt->copy()->subSeconds($duration))->id,
            'visitor_id' => (string) Str::uuid(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'started_at' => $submittedAt->copy()->subSeconds($duration),
            'submitted_at' => $submittedAt,
            'duration_seconds' => $duration,
            'is_suspicious' => false,
            'is_excluded' => false,
        ];
    }

    public function forLink(ShortLink $link): static
    {
        return $this->state(fn () => ['poll_id' => $link->poll_id, 'short_link_id' => $link->id]);
    }

    private function createFormToken(int $shortLinkId, \DateTimeInterface $issuedAt): FormToken
    {
        $token = new FormToken([
            'token' => bin2hex(random_bytes(32)),
            'visitor_id' => (string) Str::uuid(),
            'issued_at' => $issuedAt,
        ]);
        $token->short_link_id = $shortLinkId;
        $token->used_at = now();
        $token->save();

        return $token;
    }
}
