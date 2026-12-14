<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Services\PollStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PollStatsTest extends TestCase
{
    use RefreshDatabase;

    private Poll $poll;

    private ShortLink $link;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poll = Poll::factory()->published()->create();
        $this->link = ShortLink::factory()->create(['poll_id' => $this->poll->id]);
    }

    /**
     * Прохождение с ответами: [Question, значение] — вариант, массив вариантов, число шкалы или текст.
     *
     * @param  list<array{0: Question, 1: mixed}>  $answers
     * @param  array<string, mixed>  $attributes
     */
    private function respond(array $answers, array $attributes = [], ?ShortLink $link = null): PollResponse
    {
        $response = PollResponse::factory()->forLink($link ?? $this->link)->create($attributes);

        foreach ($answers as [$question, $value]) {
            $values = is_array($value) ? $value : [$value];
            foreach ($values as $item) {
                $row = new ResponseAnswer;
                $row->forceFill([
                    'poll_response_id' => $response->id,
                    'question_id' => $question->id,
                    'question_text' => $question->text,
                    'question_option_id' => $item instanceof QuestionOption ? $item->id : null,
                    'option_text' => $item instanceof QuestionOption ? $item->text : null,
                    'scale_value' => is_int($item) ? $item : null,
                    'text_value' => is_string($item) ? $item : null,
                ])->save();
            }
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function questionStats(Question $question, array $filters = []): array
    {
        $stats = app(PollStatsService::class)->forPoll($this->poll, $filters + ['link' => null, 'from' => null, 'to' => null]);

        return collect($stats['questions'])->firstWhere('id', $question->id);
    }

    public function test_largest_remainder_three_equal_options_give_34_33_33(): void
    {
        $question = Question::factory()->single(['A', 'B', 'C'])->for($this->poll)->create();
        foreach ($question->options as $option) {
            $this->respond([[$question, $option]]);
        }

        $this->assertSame([34, 33, 33], array_column($this->questionStats($question)['options'], 'percent'));
        $this->assertSame([1, 1, 1], array_column($this->questionStats($question)['options'], 'count'));
    }

    public function test_largest_remainder_matches_example_from_task_and_sums_to_100(): void
    {
        $this->assertSame([26, 53, 13, 8], PollStatsService::largestRemainder([10, 20, 5, 3], 38));
        // Равные остатки — преимущество у варианта с меньшим порядковым номером.
        $this->assertSame([17, 17, 17, 17, 16, 16], PollStatsService::largestRemainder([1, 1, 1, 1, 1, 1], 6));
        $this->assertSame([0, 0], PollStatsService::largestRemainder([0, 0], 0));

        foreach ([[7, 0, 0], [1, 2], [3, 3, 1], [5, 5, 5, 5, 5, 6]] as $counts) {
            $this->assertSame(100, array_sum(PollStatsService::largestRemainder($counts, array_sum($counts))));
        }
    }

    public function test_page_shows_single_stats_with_correct_plural_forms(): void
    {
        $question = Question::factory()->single(['Первый', 'Второй', 'Третий', 'Четвёртый'])->for($this->poll)->create();
        [$first, $second, $third, $fourth] = $question->options->all();
        foreach ([[$first, 1], [$second, 3], [$third, 21], [$fourth, 0]] as [$option, $times]) {
            for ($i = 0; $i < $times; $i++) {
                $this->respond([[$question, $option]]);
            }
        }

        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/stats")
            ->assertOk()
            ->assertSee('ответили 25')
            ->assertSee('Первый – 1 ответ (4 %)')
            ->assertSee('Второй – 3 ответа (12 %)')
            ->assertSee('Третий – 21 ответ (84 %)')
            ->assertSee('Четвёртый – 0 ответов (0 %)');
    }

    public function test_excluded_responses_are_not_counted(): void
    {
        $question = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create();
        $this->respond([[$question, $question->options[0]]]);
        $this->respond([[$question, $question->options[1]]], ['is_excluded' => true]);

        $stats = app(PollStatsService::class)->forPoll($this->poll, ['link' => null, 'from' => null, 'to' => null]);

        $this->assertSame(1, $stats['responses_count']);
        $this->assertSame([1, 0], array_column($stats['questions'][0]['options'], 'count'));
        $this->assertSame([100, 0], array_column($stats['questions'][0]['options'], 'percent'));
    }

    public function test_multiple_percent_is_of_respondents_and_noted_on_page(): void
    {
        $question = Question::factory()->multiple(['ORM', 'Тесты', 'Миграции'], 1, 3)->for($this->poll)->create();
        [$orm, $tests, $migrations] = $question->options->all();
        $this->respond([[$question, [$orm, $tests]]]);
        $this->respond([[$question, [$orm]]]);
        $this->respond([[$question, [$orm, $tests, $migrations]]]);
        $this->respond([[$question, [$tests]]]);

        $stats = $this->questionStats($question);
        $this->assertSame(4, $stats['answered']);
        $this->assertSame([3, 3, 1], array_column($stats['options'], 'count'));
        $this->assertSame([75, 75, 25], array_column($stats['options'], 'percent'));

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/stats")
            ->assertSee('сумма может превышать 100 %');
    }

    public function test_scale_distribution_average_and_median(): void
    {
        $odd = Question::factory()->scale(5)->for($this->poll)->create(['position' => 1]);
        $even = Question::factory()->scale(10)->for($this->poll)->create(['position' => 2]);
        foreach ([[1, 1], [2, 2], [2, 3], [5, 4]] as [$oddValue, $evenValue]) {
            $this->respond([[$odd, $oddValue], [$even, $evenValue]]);
        }
        $this->respond([[$odd, 4]]);

        $oddStats = $this->questionStats($odd);
        $this->assertSame(['1' => 1, '2' => 2, '3' => 0, '4' => 1, '5' => 1], $oddStats['distribution']);
        $this->assertSame(2.8, $oddStats['average']);
        $this->assertSame(2, $oddStats['median']);

        $evenStats = $this->questionStats($even);
        $this->assertSame(2.5, $evenStats['average']);
        $this->assertSame(2.5, $evenStats['median']);
        $this->assertCount(10, $evenStats['distribution']);

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/stats")
            ->assertSee('Среднее: <strong>2,80</strong>', false)
            ->assertSee('медиана: <strong>2,5</strong>', false);
    }

    public function test_text_count_last_ten_answers_and_skips_for_optional(): void
    {
        $required = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create(['position' => 1]);
        $text = Question::factory()->text()->optional()->for($this->poll)->create(['position' => 2]);

        for ($i = 1; $i <= 12; $i++) {
            $this->respond([[$required, $required->options[0]], [$text, "Отзыв {$i}"]], ['submitted_at' => now()->subMinutes(100 - $i)]);
        }
        $this->respond([[$required, $required->options[0]], [$text, '<script>alert(1)</script>']], ['submitted_at' => now()]);
        $this->respond([[$required, $required->options[1]]]); // пропуск необязательного вопроса

        $stats = $this->questionStats($text);
        $this->assertSame(13, $stats['answered']);
        $this->assertSame(1, $stats['skipped']);
        $this->assertCount(10, $stats['latest']);
        $this->assertSame('<script>alert(1)</script>', $stats['latest'][0]['text']);
        $this->assertSame('Отзыв 12', $stats['latest'][1]['text']);
        $this->assertSame('Отзыв 4', $stats['latest'][9]['text']);
        $this->assertNull($this->questionStats($required)['skipped']);

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/stats")
            ->assertSee('пропусков: 1')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Отзыв 3');
    }

    public function test_filters_by_link_and_period_in_bishkek_time(): void
    {
        $question = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create();
        $other = ShortLink::factory()->create(['poll_id' => $this->poll->id]);
        $this->respond([[$question, $question->options[0]]], ['submitted_at' => Carbon::parse('2026-12-10 18:30', 'UTC')]); // 11.12 по Бишкеку
        $this->respond([[$question, $question->options[1]]], ['submitted_at' => Carbon::parse('2026-12-10 17:30', 'UTC')], $other);

        $this->assertSame([1, 0], array_column($this->questionStats($question, ['from' => '2026-12-11'])['options'], 'count'));
        $this->assertSame([0, 1], array_column($this->questionStats($question, ['link' => $other->id])['options'], 'count'));

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/stats?link={$other->id}")
            ->assertOk()->assertSee('Всего прохождений: 1');
    }

    public function test_stats_show_current_texts_while_answers_keep_snapshot(): void
    {
        $question = Question::factory()->single(['Старый', 'Другой'])->for($this->poll)->create();
        $this->respond([[$question, $question->options[0]]]);
        $question->options[0]->update(['text' => 'Новый']);

        $this->assertSame('Новый', $this->questionStats($question)['options'][0]['text']);
        $this->assertSame('Старый', ResponseAnswer::sole()->option_text);
    }

    public function test_query_count_does_not_depend_on_questions_and_responses(): void
    {
        $countQueries = function (Poll $poll): int {
            $admin = $this->admin();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($admin)->get("/admin/polls/{$poll->id}/stats")->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        $small = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create();
        $this->respond([[$small, $small->options[0]]]);
        $smallCount = $countQueries($this->poll);

        $this->poll = Poll::factory()->published()->create();
        $this->link = ShortLink::factory()->create(['poll_id' => $this->poll->id]);
        $questions = collect(range(1, 20))->map(fn (int $i) => match ($i % 4) {
            0 => Question::factory()->single(['A', 'B', 'C'])->for($this->poll)->create(['position' => $i]),
            1 => Question::factory()->multiple(['A', 'B', 'C'], 1, 2)->for($this->poll)->create(['position' => $i]),
            2 => Question::factory()->scale(10)->for($this->poll)->create(['position' => $i]),
            3 => Question::factory()->text()->for($this->poll)->create(['position' => $i]),
        });
        for ($r = 0; $r < 15; $r++) {
            $this->respond($questions->map(fn (Question $q) => [$q, match ($q->type->value) {
                'single' => $q->options[$r % 3],
                'multiple' => [$q->options[0], $q->options[1]],
                'scale' => $r % 10 + 1,
                'text' => "Ответ {$r}",
            }])->all());
        }

        $this->assertSame($smallCount, $countQueries($this->poll));
    }

    public function test_stats_of_deleted_poll_are_viewable_and_filters_validated(): void
    {
        $foreign = ShortLink::factory()->create();
        $this->poll->delete();

        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/stats")->assertOk()->assertSee('Всего прохождений: 0');
        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/stats?link={$foreign->id}")->assertSessionHasErrors('link');
    }
}
