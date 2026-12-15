<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ResponseListTest extends TestCase
{
    use RefreshDatabase;

    private Poll $poll;

    private ShortLink $link;

    private Question $single;

    private Question $multiple;

    private Question $text;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poll = Poll::factory()->published()->create();
        $this->single = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create(['position' => 1, 'text' => 'Нравится?']);
        $this->multiple = Question::factory()->multiple(['ORM', 'Тесты', 'Миграции'], 1, 3)->for($this->poll)->create(['position' => 2, 'text' => 'Темы']);
        $this->text = Question::factory()->text()->optional()->for($this->poll)->create(['position' => 3, 'text' => 'Отзыв']);
        $this->link = ShortLink::factory()->create(['poll_id' => $this->poll->id, 'title' => 'Основная', 'code' => 'abcdef123456']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $answers
     */
    private function response(array $attributes = [], array $answers = [], ?ShortLink $link = null): PollResponse
    {
        $response = PollResponse::factory()->forLink($link ?? $this->link)->create($attributes);

        foreach ($answers as $answer) {
            $row = new ResponseAnswer;
            $row->forceFill($answer + ['poll_response_id' => $response->id, 'question_option_id' => null, 'option_text' => null,
                'scale_value' => null, 'text_value' => null])->save();
        }

        return $response;
    }

    private function fullResponse(array $attributes = []): PollResponse
    {
        return $this->response($attributes, [
            ['question_id' => $this->single->id, 'question_text' => 'Нравится? (старый текст)', 'question_option_id' => $this->single->options[0]->id, 'option_text' => 'Да'],
            ['question_id' => $this->multiple->id, 'question_text' => 'Темы', 'question_option_id' => $this->multiple->options[0]->id, 'option_text' => 'ORM'],
            ['question_id' => $this->multiple->id, 'question_text' => 'Темы', 'question_option_id' => $this->multiple->options[2]->id, 'option_text' => 'Миграции'],
            ['question_id' => $this->text->id, 'question_text' => 'Отзыв', 'text_value' => '=HYPERLINK("http://evil")'],
        ]);
    }

    public function test_list_shows_response_details_with_snapshot_texts(): void
    {
        $this->fullResponse([
            'ip_address' => '10.0.0.7',
            'user_agent' => 'Mozilla/5.0 Test',
            'duration_seconds' => 125,
            'is_suspicious' => true,
            'submitted_at' => Carbon::parse('2026-12-10 06:30:15', 'UTC'),
        ]);

        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/responses")
            ->assertOk()
            ->assertSee('10.0.0.7')
            ->assertSee('Mozilla/5.0 Test')
            ->assertSee('Основная')
            ->assertSee('abcdef123456')
            ->assertSee('10.12.2026 12:30:15')
            ->assertSee('02:05')
            ->assertSee('подозрительно быстро')
            ->assertSee('Нравится? (старый текст)')
            ->assertSeeInOrder(['ORM', 'Миграции'])
            ->assertDontSee('Исключить');
    }

    public function test_list_is_paginated_by_20(): void
    {
        PollResponse::factory()->count(21)->forLink($this->link)->create();

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses")
            ->assertOk()
            ->assertSee('Найдено: 21 ответ')
            ->assertSee('page=2', false);

        $this->assertSame(1, substr_count(
            $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses?page=2")->getContent(),
            'class="card response-card'
        ));
    }

    public function test_filters_by_link_suspicious_and_dates_in_bishkek_time(): void
    {
        $other = ShortLink::factory()->create(['poll_id' => $this->poll->id, 'title' => 'Вторая']);
        // 2026-12-10 18:30 UTC — это уже 11 декабря по Бишкеку (UTC+6).
        $late = $this->response(['submitted_at' => Carbon::parse('2026-12-10 18:30', 'UTC')]);
        $early = $this->response(['submitted_at' => Carbon::parse('2026-12-10 17:30', 'UTC'), 'is_suspicious' => true]);
        $viaOther = $this->response(['submitted_at' => Carbon::parse('2026-12-11 05:00', 'UTC')], [], $other);
        $other->delete();

        $ids = fn (string $query) => collect(
            $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses?{$query}")->assertOk()->viewData('responses')->items()
        )->pluck('id')->sort()->values()->all();

        $this->assertSame([$late->id, $viaOther->id], $ids('from=2026-12-11&to=2026-12-11'));
        $this->assertSame([$early->id], $ids('to=2026-12-10'));
        $this->assertSame([$early->id], $ids('suspicious=1'));
        $this->assertSame([$viaOther->id], $ids("link={$other->id}"));

        // Удалённая ссылка доступна в фильтре и отмечена.
        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses")->assertSee('Вторая ('.$other->code.') — удалена');
    }

    public function test_link_of_another_poll_and_wrong_dates_are_rejected(): void
    {
        $foreign = ShortLink::factory()->create();

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses?link={$foreign->id}&from=2026-12-11&to=2026-12-10")
            ->assertSessionHasErrors(['link', 'to']);
    }

    public function test_admin_excludes_and_restores_response(): void
    {
        $response = $this->response();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/polls/{$this->poll->id}/responses/{$response->id}/exclude")->assertSessionHas('success');
        $this->assertTrue($response->fresh()->is_excluded);
        $this->actingAs($admin)->get("/admin/polls/{$this->poll->id}/responses")->assertSee('исключён из статистики')->assertSee('Вернуть в статистику');

        $this->actingAs($admin)->post("/admin/polls/{$this->poll->id}/responses/{$response->id}/include");
        $this->assertFalse($response->fresh()->is_excluded);
    }

    public function test_analyst_cannot_exclude_and_foreign_response_is_not_found(): void
    {
        $response = $this->response();
        $foreign = PollResponse::factory()->create();

        $this->actingAs($this->analyst())->post("/admin/polls/{$this->poll->id}/responses/{$response->id}/exclude")->assertForbidden();
        $this->actingAs($this->admin())->post("/admin/polls/{$this->poll->id}/responses/{$foreign->id}/exclude")->assertNotFound();

        $this->assertFalse($response->fresh()->is_excluded);
        $this->assertFalse($foreign->fresh()->is_excluded);
    }

    public function test_responses_of_deleted_poll_remain_viewable(): void
    {
        $this->fullResponse();
        $this->poll->delete();

        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/responses")->assertOk()->assertSee('abcdef123456');
        $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/responses/export")->assertOk();
    }

    public function test_csv_export_format(): void
    {
        $response = $this->fullResponse([
            'submitted_at' => Carbon::parse('2026-12-10 06:30:15', 'UTC'),
            'duration_seconds' => 65,
            'ip_address' => '10.0.0.7',
            'user_agent' => 'UA; "quoted"',
        ]);
        $this->response(['is_excluded' => true]); // без ответов: пропущенные вопросы — пустые ячейки

        $http = $this->actingAs($this->analyst())->get("/admin/polls/{$this->poll->id}/responses/export");
        $http->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=poll-'.$this->poll->id.'-responses-', $http->headers->get('content-disposition'));

        $csv = $http->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $lines = array_map(fn ($line) => str_getcsv($line, ';', '"', ''), explode("\n", trim(substr($csv, 3))));
        $this->assertCount(3, $lines);
        $this->assertSame(['№', 'Дата и время (Asia/Bishkek)', 'Ссылка', 'Код ссылки', 'IP', 'User-Agent', 'Длительность (мм:сс)',
            'Подозрительно', 'Исключён', '1. Нравится?', '2. Темы', '3. Отзыв'], $lines[0]);

        $row = collect($lines)->firstWhere(0, (string) $response->id);
        $this->assertSame(['10.12.2026 12:30:15', 'Основная', 'abcdef123456', '10.0.0.7', 'UA; "quoted"', '01:05', 'нет', 'нет'], array_slice($row, 1, 8));
        $this->assertSame(['Да', 'ORM | Миграции', '\'=HYPERLINK("http://evil")'], array_slice($row, 9));

        $excluded = collect($lines)->first(fn ($line) => $line[0] !== (string) $response->id && $line[0] !== '№');
        $this->assertSame(['да', '', '', ''], array_slice($excluded, 8));
    }

    public function test_csv_export_respects_filters(): void
    {
        $this->response(['is_suspicious' => true]);
        $this->response(['is_suspicious' => false]);

        $csv = $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses/export?suspicious=1")->streamedContent();

        $this->assertCount(2, explode("\n", trim($csv)));
    }

    public function test_fake_responses_command_creates_valid_data(): void
    {
        $this->artisan('polls:fake-responses', ['poll' => $this->poll->id, 'count' => 120])
            ->expectsOutputToContain('Создано прохождений: 120')
            ->assertSuccessful();

        $this->assertSame(120, PollResponse::where('poll_id', $this->poll->id)->count());
        $this->assertSame(120, ResponseAnswer::where('question_id', $this->single->id)->count());
        // Количество вариантов в «нескольких» — в пределах min..max, все варианты — свои.
        $counts = ResponseAnswer::where('question_id', $this->multiple->id)->groupBy('poll_response_id')->selectRaw('count(*) c')->pluck('c');
        $this->assertTrue($counts->every(fn ($c) => $c >= 1 && $c <= 3));
        $this->assertSame(0, ResponseAnswer::where('question_id', $this->multiple->id)->whereNotIn('question_option_id', $this->multiple->options->pluck('id'))->count());

        $this->artisan('polls:fake-responses', ['poll' => 999999, 'count' => 1])->assertFailed();
        $this->artisan('polls:fake-responses', ['poll' => $this->poll->id, 'count' => 'abc'])->assertFailed();
    }

    public function test_free_text_answers_are_escaped_in_admin_panel(): void
    {
        $this->response([], [
            ['question_id' => $this->text->id, 'question_text' => 'Отзыв', 'text_value' => '<script>alert("xss")</script>'],
        ]);

        $this->actingAs($this->admin())->get("/admin/polls/{$this->poll->id}/responses")
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }
}
