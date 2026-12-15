<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiStatsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'a3f1c0de5b7e9d2468ac13579bdf02468ace13579bdf02468ace13579bdf0246';

    private Poll $poll;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poll = Poll::factory()->published()->create(['title' => 'Оценка курса']);
    }

    /**
     * @return array<string, string>
     */
    private function bearer(string $token = self::TOKEN): array
    {
        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function answer(PollResponse $response, Question $question, array $values): void
    {
        $row = new ResponseAnswer;
        $row->forceFill([
            'poll_response_id' => $response->id,
            'question_id' => $question->id,
            'question_text' => $question->text,
        ] + $values)->save();
    }

    public function test_request_without_token_gets_401(): void
    {
        $this->getJson("/api/polls/{$this->poll->id}/stats")
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertExactJson(['message' => 'Требуется действующий API-токен.']);

        // Токен проверяется раньше поиска опроса: без токена нельзя узнать, существует ли опрос.
        $this->getJson('/api/polls/999999/stats')->assertUnauthorized();
    }

    public function test_unknown_and_revoked_tokens_get_401(): void
    {
        ApiToken::factory()->plain(self::TOKEN)->revoked()->create();

        $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer('wrong-token'))->assertUnauthorized();
        $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer())->assertUnauthorized();
    }

    public function test_missing_or_deleted_poll_gets_404(): void
    {
        ApiToken::factory()->plain(self::TOKEN)->create();
        $deleted = Poll::factory()->published()->create();
        $deleted->delete();

        $this->getJson('/api/polls/999999/stats', $this->bearer())->assertNotFound()->assertExactJson(['message' => 'Опрос не найден.']);
        $this->getJson("/api/polls/{$deleted->id}/stats", $this->bearer())->assertNotFound();
    }

    public function test_stats_have_fixed_json_structure(): void
    {
        $token = ApiToken::factory()->plain(self::TOKEN)->create();
        $single = Question::factory()->single(['Да', 'Нет', 'Не знаю'])->for($this->poll)->create(['position' => 1, 'text' => 'Понравился курс?']);
        $scale = Question::factory()->scale(5)->for($this->poll)->create(['position' => 2]);
        $text = Question::factory()->text()->optional()->for($this->poll)->create(['position' => 3]);
        $link = ShortLink::factory()->create(['poll_id' => $this->poll->id]);

        foreach ([[0, 5], [1, 4], [2, 4]] as $i => [$optionIndex, $scaleValue]) {
            $response = PollResponse::factory()->forLink($link)->create(['submitted_at' => now()->subMinutes(10 - $i)]);
            $option = $single->options[$optionIndex];
            $this->answer($response, $single, ['question_option_id' => $option->id, 'option_text' => $option->text]);
            $this->answer($response, $scale, ['scale_value' => $scaleValue]);
            $this->answer($response, $text, ['text_value' => "Отзыв {$i}"]);
        }
        PollResponse::factory()->forLink($link)->create(['is_excluded' => true]);

        $response = $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer())->assertOk();

        $response->assertExactJson([
            'poll' => ['id' => $this->poll->id, 'title' => 'Оценка курса', 'status' => 'published', 'responses_count' => 3],
            'questions' => [
                [
                    'id' => $single->id, 'type' => 'single', 'text' => 'Понравился курс?', 'answered' => 3,
                    'options' => [
                        ['id' => $single->options[0]->id, 'text' => 'Да', 'count' => 1, 'percent' => 34],
                        ['id' => $single->options[1]->id, 'text' => 'Нет', 'count' => 1, 'percent' => 33],
                        ['id' => $single->options[2]->id, 'text' => 'Не знаю', 'count' => 1, 'percent' => 33],
                    ],
                ],
                [
                    'id' => $scale->id, 'type' => 'scale', 'text' => $scale->text, 'answered' => 3,
                    'average' => 4.33, 'median' => 4,
                    'distribution' => ['1' => 0, '2' => 0, '3' => 0, '4' => 2, '5' => 1],
                ],
                [
                    'id' => $text->id, 'type' => 'text', 'text' => $text->text, 'answered' => 3,
                    'latest' => ['Отзыв 2', 'Отзыв 1', 'Отзыв 0'],
                ],
            ],
        ]);

        // distribution — JSON-объект, а не массив; кириллица без \u-экранирования.
        $this->assertStringContainsString('"distribution":{"1":0', $response->getContent());
        $this->assertStringContainsString('"title":"Оценка курса"', $response->getContent());
        $this->assertNotNull($token->fresh()->last_used_at);
    }

    public function test_rate_limit_is_60_requests_per_minute_per_token(): void
    {
        ApiToken::factory()->plain(self::TOKEN)->create();
        $other = str_repeat('b', 64);
        ApiToken::factory()->plain($other)->create();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer())->assertOk();
        }

        $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer())
            ->assertStatus(429)
            ->assertExactJson(['message' => 'Слишком много запросов. Повторите через минуту.']);

        // Лимит считается отдельно для каждого токена.
        $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer($other))->assertOk();

        $this->travel(61)->seconds();
        $this->getJson("/api/polls/{$this->poll->id}/stats", $this->bearer())->assertOk();
    }
}
