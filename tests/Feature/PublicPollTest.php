<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\LinkVisit;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PublicPollTest extends TestCase
{
    use RefreshDatabase;

    private Poll $poll;

    private ShortLink $link;

    private Question $single;

    private Question $multiple;

    private Question $scale;

    private Question $text;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poll = Poll::factory()->published()->create(['starts_at' => null, 'ends_at' => null]);
        $this->single = Question::factory()->single(['Да', 'Нет'])->for($this->poll)->create(['position' => 1]);
        $this->multiple = Question::factory()->multiple(['ORM', 'Тесты', 'Миграции'], 1, 2)->for($this->poll)->create(['position' => 2]);
        $this->scale = Question::factory()->scale(5)->for($this->poll)->create(['position' => 3]);
        $this->text = Question::factory()->text()->optional()->for($this->poll)->create(['position' => 4]);
        $this->link = ShortLink::factory()->create(['poll_id' => $this->poll->id]);

        $this->asVisitor();
    }

    private function asVisitor(?string $visitorId = null): string
    {
        $visitorId ??= (string) Str::uuid();
        $this->withCookie('poll_visitor', $visitorId);

        return $visitorId;
    }

    private function url(?ShortLink $link = null): string
    {
        return '/'.($link ?? $this->link)->code;
    }

    /**
     * Открывает форму и возвращает выданный одноразовый токен.
     */
    private function openForm(): string
    {
        $content = $this->get($this->url())->assertOk()->getContent();
        preg_match('/name="form_token" value="([a-f0-9]{64})"/', $content, $match);
        $this->assertNotEmpty($match, 'На странице нет токена формы');

        return $match[1];
    }

    /**
     * @return array<int, mixed>
     */
    private function validAnswers(): array
    {
        return [
            $this->single->id => (string) $this->single->options[0]->id,
            $this->multiple->id => [(string) $this->multiple->options[0]->id, (string) $this->multiple->options[2]->id],
            $this->scale->id => '4',
            $this->text->id => '  Всё понравилось  ',
        ];
    }

    /**
     * @param  array<int, mixed>|null  $answers
     */
    private function submit(string $token, ?array $answers = null): TestResponse
    {
        return $this->from($this->url())->post($this->url(), [
            'form_token' => $token,
            'answers' => $answers ?? $this->validAnswers(),
        ]);
    }

    public function test_unknown_or_malformed_code_returns_404(): void
    {
        $this->get('/0123456789ab')->assertNotFound();
        $this->get('/'.strtoupper($this->link->code))->assertNotFound();
        $this->get('/short')->assertNotFound();
        $this->post('/0123456789ab', [])->assertNotFound();
    }

    public function test_draft_poll_returns_404(): void
    {
        $this->poll->status = PollStatus::Draft;
        $this->poll->save();

        $this->get($this->url())->assertNotFound()->assertSee('Страница не найдена');
    }

    public function test_deleted_link_or_poll_returns_410(): void
    {
        $other = ShortLink::factory()->create(['poll_id' => $this->poll->id]);
        $other->delete();
        $this->get($this->url($other))->assertStatus(410)->assertSee('Опрос больше не доступен');

        $this->poll->delete();
        $this->get($this->url())->assertStatus(410)->assertSee('Опрос больше не доступен');
    }

    public function test_inactive_or_expired_link_returns_403(): void
    {
        $inactive = ShortLink::factory()->inactive()->create(['poll_id' => $this->poll->id]);
        $expired = ShortLink::factory()->create(['poll_id' => $this->poll->id, 'expires_at' => now()->subMinute()]);

        $this->get($this->url($inactive))->assertForbidden()->assertSee('Ссылка недействительна');
        $this->get($this->url($expired))->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_closed_or_out_of_period_poll_returns_403(): void
    {
        $this->poll->forceFill(['starts_at' => '2027-03-01 04:00:00'])->save();
        $this->get($this->url())->assertForbidden()
            ->assertSee('Опрос не проводится')
            ->assertSee('Опрос начнётся 01.03.2027 10:00 (Asia/Bishkek).');

        $this->poll->forceFill(['starts_at' => now()->subDays(2), 'ends_at' => now()->subMinute()])->save();
        $this->get($this->url())->assertForbidden()->assertSee('Опрос не проводится');

        $this->poll->forceFill(['ends_at' => null, 'status' => 'closed'])->save();
        $this->get($this->url())->assertForbidden()->assertSee('Опрос не проводится');
    }

    public function test_exhausted_limit_returns_403(): void
    {
        $this->link->forceFill(['max_responses' => 1])->save();
        PollResponse::factory()->forLink($this->link)->create();

        $this->get($this->url())->assertForbidden()->assertSee('Лимит прохождений исчерпан');
    }

    public function test_checks_are_applied_in_specified_order(): void
    {
        // Деактивированная ссылка на закрытый опрос с исчерпанным лимитом — «ссылка недействительна».
        $link = ShortLink::factory()->inactive()->create(['poll_id' => $this->poll->id, 'max_responses' => 1]);
        PollResponse::factory()->forLink($link)->create();
        $this->poll->forceFill(['status' => 'closed'])->save();
        $this->get($this->url($link))->assertForbidden()->assertSee('Ссылка недействительна');

        // Удалённая ссылка на черновик — 404 раньше 410.
        $this->poll->forceFill(['status' => 'draft'])->save();
        $link->delete();
        $this->get($this->url($link))->assertNotFound();

        // Закрытый опрос раньше лимита.
        $this->poll->forceFill(['status' => 'closed'])->save();
        $limited = ShortLink::factory()->create(['poll_id' => $this->poll->id, 'max_responses' => 1]);
        PollResponse::factory()->forLink($limited)->create();
        $this->get($this->url($limited))->assertForbidden()->assertSee('Опрос не проводится');
    }

    public function test_form_shows_questions_required_marks_and_counts_visit_once_per_30_minutes(): void
    {
        $this->get($this->url())->assertOk()
            ->assertSee($this->poll->title)
            ->assertSee($this->poll->category->title)
            ->assertSee('Завершить опрос')
            ->assertSee($this->multiple->text)
            ->assertSee('<span class="required" title="Обязательный вопрос">*</span>', false)
            ->assertSee('Выберите от 1 до 2')
            ->assertSee('name="form_token"', false);

        $this->get($this->url())->assertOk();
        $this->travel(29)->minutes();
        $this->get($this->url())->assertOk();
        $this->assertSame(1, LinkVisit::where('short_link_id', $this->link->id)->count());

        $this->travel(2)->minutes();
        $this->get($this->url())->assertOk();
        $this->assertSame(2, LinkVisit::where('short_link_id', $this->link->id)->count());

        $this->asVisitor();
        $this->get($this->url())->assertOk();
        $this->assertSame(3, LinkVisit::where('short_link_id', $this->link->id)->count());
    }

    public function test_successful_submission_saves_answers_and_follows_prg(): void
    {
        $visitorId = $this->asVisitor();
        $token = $this->openForm();
        $this->travel(30)->seconds();

        $this->withHeader('User-Agent', 'TestBrowser/1.0')
            ->submit($token)
            ->assertRedirect($this->url());

        $response = PollResponse::sole();
        $this->assertSame($this->link->id, $response->short_link_id);
        $this->assertSame($visitorId, $response->visitor_id);
        $this->assertSame('TestBrowser/1.0', $response->user_agent);
        $this->assertSame('127.0.0.1', $response->ip_address);
        $this->assertSame(30, $response->duration_seconds);
        $this->assertFalse($response->is_suspicious);

        $answers = ResponseAnswer::where('poll_response_id', $response->id)->orderBy('id')->get();
        $this->assertCount(5, $answers);
        $this->assertSame(['Да', 'ORM', 'Миграции'], $answers->whereNotNull('option_text')->pluck('option_text')->values()->all());
        $this->assertSame(4, $answers->firstWhere('question_id', $this->scale->id)->scale_value);
        $this->assertSame('Всё понравилось', $answers->firstWhere('question_id', $this->text->id)->text_value);
        $this->assertSame($this->multiple->text, $answers->firstWhere('question_id', $this->multiple->id)->question_text);

        // После редиректа — благодарность, при обновлении — «уже прошли».
        $this->get($this->url())->assertOk()->assertSee('Спасибо за прохождение опроса');
        $this->get($this->url())->assertOk()->assertSee('Вы уже прошли этот опрос')->assertDontSee('name="form_token"', false);
    }

    public function test_answer_texts_are_snapshots(): void
    {
        $this->submit($this->openForm())->assertRedirect();

        $this->single->update(['text' => 'Новый текст вопроса']);
        $this->single->options[0]->update(['text' => 'Конечно']);

        $answer = ResponseAnswer::where('question_id', $this->single->id)->sole();
        $this->assertNotSame('Новый текст вопроса', $answer->question_text);
        $this->assertSame('Да', $answer->option_text);
    }

    public function test_too_fast_submission_is_marked_suspicious(): void
    {
        // Время заморожено на целой секунде: иначе выдача формы и отправка, разделённые
        // реальными миллисекундами работы теста, иногда дают 8 с вместо 7 (issued_at хранится без долей секунды).
        $this->freezeSecond();
        $token = $this->openForm();
        $this->travel(7)->seconds(); // порог: 2 с × 4 вопроса = 8 с

        $this->submit($token)->assertRedirect();

        $this->assertTrue(PollResponse::sole()->is_suspicious);
        $this->assertSame(7, PollResponse::sole()->duration_seconds);
    }

    public function test_option_of_another_question_or_poll_is_rejected_without_500(): void
    {
        $foreignOption = Question::factory()->single(['Чужой', 'Вариант'])->create()->options[0];
        $answers = $this->validAnswers();
        $answers[$this->single->id] = (string) $this->multiple->options[0]->id;
        $answers[$this->multiple->id] = [(string) $foreignOption->id];

        $this->submit($this->openForm(), $answers)
            ->assertRedirect($this->url())
            ->assertSessionHasErrors(["answers.{$this->single->id}", "answers.{$this->multiple->id}"]);

        $this->assertSame(0, PollResponse::count());
    }

    public function test_malformed_values_are_validation_errors(): void
    {
        $answers = [
            $this->single->id => ['1', '2'],
            $this->multiple->id => 'not-an-array',
            $this->scale->id => '6',
            $this->text->id => str_repeat('я', 501),
        ];

        $this->submit($this->openForm(), $answers)->assertSessionHasErrors([
            "answers.{$this->single->id}",
            "answers.{$this->multiple->id}",
            "answers.{$this->scale->id}",
            "answers.{$this->text->id}",
        ]);

        $this->post($this->url(), ['form_token' => ['x'], 'answers' => 'garbage'])->assertSessionHasErrors("answers.{$this->single->id}");
        $this->assertSame(0, PollResponse::count());
    }

    public function test_required_and_choice_count_rules(): void
    {
        $answers = $this->validAnswers();
        unset($answers[$this->single->id]);
        $answers[$this->multiple->id] = array_map('strval', $this->multiple->options->pluck('id')->all());

        $this->submit($this->openForm(), $answers)
            ->assertSessionHasErrors([
                "answers.{$this->single->id}" => 'Ответьте на этот вопрос.',
                "answers.{$this->multiple->id}" => 'Выберите от 1 до 2 вариантов.',
            ]);

        // Необязательный вопрос можно пропустить: строки ответа на него нет.
        $answers = $this->validAnswers();
        $answers[$this->text->id] = '   ';
        $this->submit($this->openForm(), $answers)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, ResponseAnswer::where('question_id', $this->text->id)->count());
    }

    public function test_form_token_is_single_use_and_bound_to_browser(): void
    {
        $visitorId = $this->asVisitor();
        $token = $this->openForm();

        // Чужой браузер с перехваченным токеном.
        $this->asVisitor();
        $this->submit($token)->assertSessionHasErrors('form');
        $this->assertSame(0, PollResponse::count());

        // Владелец токена отправляет дважды: вторая отправка — «уже прошли».
        $this->asVisitor($visitorId);
        $this->submit($token)->assertRedirect();
        $this->submit($token)->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->assertSame(1, PollResponse::count());

        // Неизвестный токен.
        $this->asVisitor();
        $this->submit(str_repeat('a', 64))->assertSessionHasErrors('form');
    }

    public function test_limit_is_rechecked_on_submit(): void
    {
        $this->link->forceFill(['max_responses' => 1])->save();
        $token = $this->openForm();

        // Пока участник заполнял форму, последнее место занял другой.
        PollResponse::factory()->forLink($this->link)->create();

        $this->submit($token)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
        $this->assertSame(1, PollResponse::count());
    }

    public function test_limit_allows_exactly_max_responses(): void
    {
        $this->link->forceFill(['max_responses' => 2])->save();

        // Два разных браузера (новая cookie и новая сессия) проходят опрос, третьему — отказ.
        foreach (range(1, 2) as $attempt) {
            $this->flushSession();
            $this->asVisitor();
            $this->submit($this->openForm())->assertRedirect()->assertSessionHasNoErrors();
        }

        $this->flushSession();
        $this->asVisitor();
        $this->get($this->url())->assertForbidden()->assertSee('Лимит прохождений исчерпан');

        $this->assertSame(2, $this->link->responses()->count());
    }

    public function test_link_deactivated_while_filling_form_rejects_submission(): void
    {
        $token = $this->openForm();
        $this->link->forceFill(['is_active' => false])->save();

        $this->submit($token)->assertForbidden()->assertSee('Ссылка недействительна');
        $this->assertSame(0, PollResponse::count());
    }

    public function test_submissions_are_rate_limited_per_ip(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post($this->url(), ['form_token' => 'x', 'answers' => []])->assertRedirect();
        }

        $this->post($this->url(), ['form_token' => 'x', 'answers' => []])->assertStatus(429)->assertSee('Слишком много отправок');
    }

    public function test_limit_check_locks_short_link_row_inside_transaction(): void
    {
        $this->link->forceFill(['max_responses' => 1])->save();
        $token = $this->openForm();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->submit($token)->assertRedirect();
        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        // SELECT ... FOR UPDATE по строке ссылки: вторая параллельная отправка ждёт
        // окончания транзакции первой и затем видит исчерпанный лимит.
        $locks = array_filter($queries, fn (string $sql): bool => str_contains($sql, '`short_links`') && str_ends_with(trim($sql), 'for update'));
        $this->assertNotEmpty($locks, 'Нет блокировки строки ссылки при отправке');
        $this->assertSame(1, $this->link->responses()->count());
    }

    public function test_same_browser_passes_once_per_link_but_may_use_another_link(): void
    {
        $visitor = $this->asVisitor();
        $this->submit($this->openForm())->assertRedirect();

        $this->flushSession();
        $this->asVisitor($visitor);
        $this->get($this->url())->assertOk()->assertSee('Вы уже прошли этот опрос');

        // Запрет действует «по одной ссылке» (п. 5 ТЗ): по другой ссылке опроса тот же браузер может пройти.
        $other = ShortLink::factory()->create(['poll_id' => $this->poll->id]);
        $this->get($this->url($other))->assertOk()->assertSee('name="form_token"', false);
    }

    public function test_poll_content_is_escaped_on_public_page(): void
    {
        $this->poll->update(['title' => '<script>alert("title")</script>', 'description' => '<img src=x onerror=alert(1)>']);
        $this->single->options[0]->update(['text' => '<b>жирный</b>']);

        $this->get($this->url())
            ->assertOk()
            ->assertDontSee('<script>alert("title")</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<b>жирный</b>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('&lt;b&gt;жирный&lt;/b&gt;', false);
    }
}
