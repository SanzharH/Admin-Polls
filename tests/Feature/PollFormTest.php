<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Enums\QuestionType;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PollFormTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();
    }

    /**
     * @param  array<int|string, array<string, mixed>>|null  $questions
     * @return array<string, mixed>
     */
    private function payload(?array $questions = null, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Опрос о курсе',
            'description' => 'Описание опроса',
            'category_id' => $this->category->id,
            'starts_at' => '',
            'ends_at' => '',
            'questions' => $questions ?? [
                ['type' => 'single', 'text' => 'Как вам курс?', 'is_required' => '1',
                    'options' => [['text' => 'Хорошо'], ['text' => 'Плохо']]],
                ['type' => 'multiple', 'text' => 'Какие темы полезны?', 'is_required' => '1', 'min_choices' => 1, 'max_choices' => 2,
                    'options' => [['text' => 'ORM'], ['text' => 'Тесты'], ['text' => 'Миграции']]],
                ['type' => 'scale', 'text' => 'Оцените курс', 'is_required' => '0', 'scale_max' => 10],
                ['type' => 'text', 'text' => 'Ваши пожелания', 'is_required' => '0'],
            ],
        ], $overrides);
    }

    public function test_admin_creates_draft_poll_with_all_question_types(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/polls', $this->payload());

        $poll = Poll::firstOrFail();
        $response->assertRedirect("/admin/polls/{$poll->id}")->assertSessionHas('success');

        $this->assertSame(PollStatus::Draft, $poll->status);
        $questions = $poll->questions()->with('options')->get();
        $this->assertSame(['single', 'multiple', 'scale', 'text'], $questions->map(fn ($q) => $q->type->value)->all());
        $this->assertSame([1, 2, 3, 4], $questions->pluck('position')->all());
        $this->assertSame(['Хорошо', 'Плохо'], $questions[0]->options->pluck('text')->all());
        $this->assertSame([1, 2], [$questions[1]->min_choices, $questions[1]->max_choices]);
        $this->assertSame(10, $questions[2]->scale_max);
        $this->assertFalse($questions[3]->is_required);
    }

    public function test_status_from_request_is_ignored_and_poll_is_always_created_as_draft(): void
    {
        $this->actingAs($this->admin())->post('/admin/polls', $this->payload(null, ['status' => 'published', 'created_by' => 999]));

        $poll = Poll::firstOrFail();
        $this->assertSame(PollStatus::Draft, $poll->status);
        $this->assertNotSame(999, $poll->created_by);
    }

    public function test_period_is_entered_in_bishkek_time_and_stored_in_utc(): void
    {
        $this->actingAs($this->admin())->post('/admin/polls', $this->payload(null, [
            'starts_at' => '2027-03-01T10:00',
            'ends_at' => '2027-03-02T10:00',
        ]));

        $poll = Poll::firstOrFail();
        $this->assertSame('2027-03-01 04:00:00', $poll->starts_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_validation_errors_are_attached_to_specific_question_and_option_and_input_is_kept(): void
    {
        $questions = [
            ['type' => 'single', 'text' => 'Ок', 'is_required' => '1', 'options' => [['text' => 'Да']]],
            ['type' => 'single', 'text' => 'Нормальный вопрос', 'is_required' => '1', 'options' => [['text' => 'Да'], ['text' => ' да ']]],
            ['type' => 'multiple', 'text' => 'Множественный вопрос', 'is_required' => '1', 'min_choices' => 3, 'max_choices' => 2,
                'options' => [['text' => 'A'], ['text' => 'B']]],
            ['type' => 'scale', 'text' => 'Шкала вопрос', 'is_required' => '1', 'scale_max' => 7],
        ];

        $this->actingAs($this->admin())
            ->from('/admin/polls/create')
            ->post('/admin/polls', $this->payload($questions, ['starts_at' => '2027-03-02T10:00', 'ends_at' => '2027-03-01T10:00']))
            ->assertRedirect('/admin/polls/create')
            ->assertSessionHasErrors([
                'questions.0.text',
                'questions.0.options',
                'questions.1.options.1.text',
                'questions.2.min_choices',
                'questions.3.scale_max',
                'ends_at',
            ])
            ->assertSessionHasInput('questions.1.options.1.text', 'да');

        $this->assertSame(0, Poll::count());

        // Форма после ошибки снова показывает все динамически добавленные вопросы и ошибки у полей.
        $this->actingAs($this->admin())
            ->from('/admin/polls/create')
            ->followingRedirects()
            ->post('/admin/polls', $this->payload($questions))
            ->assertSee('Множественный вопрос')
            ->assertSee('name="questions[3][scale_max]"', false)
            ->assertSee('Такой вариант уже есть в этом вопросе.')
            ->assertSee('Шкала может быть только до 5 или до 10.');
    }

    public function test_poll_without_questions_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/polls', $this->payload([]))
            ->assertSessionHasErrors('questions');

        $this->assertSame(0, Poll::count());
    }

    public function test_poll_creation_is_rolled_back_entirely_when_any_step_fails(): void
    {
        // Сбой на третьем варианте ответа — уже после создания опроса и вопросов.
        $created = 0;
        QuestionOption::creating(function () use (&$created): void {
            if (++$created === 3) {
                throw new RuntimeException('Сбой при сохранении варианта');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin())->post('/admin/polls', $this->payload());
            $this->fail('Ожидалось исключение');
        } catch (RuntimeException $exception) {
            $this->assertSame('Сбой при сохранении варианта', $exception->getMessage());
        }

        $this->assertSame(0, Poll::withTrashed()->count());
        $this->assertSame(0, Question::count());
        $this->assertSame(0, QuestionOption::count());
    }

    public function test_draft_allows_adding_removing_and_retyping_questions(): void
    {
        $poll = Poll::factory()->draft()->for($this->category)->create();
        $keep = Question::factory()->single(['Да', 'Нет'])->for($poll)->create(['position' => 1]);
        $remove = Question::factory()->text()->for($poll)->create(['position' => 2]);

        $this->actingAs($this->admin())->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $keep->id, 'type' => 'scale', 'text' => 'Теперь шкала', 'is_required' => '1', 'scale_max' => 5],
            ['type' => 'text', 'text' => 'Новый вопрос', 'is_required' => '0'],
        ]))->assertSessionHasNoErrors();

        $this->assertModelMissing($remove);
        $this->assertSame(QuestionType::Scale, $keep->fresh()->type);
        $this->assertSame(0, $keep->options()->count());
        $this->assertSame(['Теперь шкала', 'Новый вопрос'], $poll->questions()->pluck('text')->all());
    }

    public function test_draft_allows_swapping_option_texts(): void
    {
        $poll = Poll::factory()->draft()->for($this->category)->create();
        $question = Question::factory()->single(['Да', 'Нет'])->for($poll)->create();
        [$yes, $no] = $question->options->all();

        $this->actingAs($this->admin())->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $question->id, 'type' => 'single', 'text' => $question->text, 'is_required' => '1',
                'options' => [['id' => $yes->id, 'text' => 'Нет'], ['id' => $no->id, 'text' => 'Да']]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Нет', $yes->fresh()->text);
        $this->assertSame('Да', $no->fresh()->text);
    }

    public function test_cannot_add_question_to_published_poll_by_direct_request(): void
    {
        $poll = Poll::factory()->published()->for($this->category)->create();
        $question = Question::factory()->single(['Да', 'Нет'])->for($poll)->create();
        $options = $question->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all();

        $this->actingAs($this->admin())->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $question->id, 'type' => 'single', 'text' => $question->text, 'is_required' => '1', 'options' => $options],
            ['type' => 'text', 'text' => 'Подложенный вопрос', 'is_required' => '0'],
        ]))->assertSessionHasErrors('questions.1.text');

        $this->assertSame(1, $poll->questions()->count());
    }

    public function test_published_poll_without_answers_rejects_structure_changes_but_allows_texts_and_order(): void
    {
        $poll = Poll::factory()->published()->for($this->category)->create();
        $first = Question::factory()->single(['Да', 'Нет'])->for($poll)->create(['position' => 1]);
        $second = Question::factory()->scale(5)->for($poll)->create(['position' => 2]);
        $options = fn (string $suffix = '') => $first->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text.$suffix])->all();
        $admin = $this->admin();

        // Смена типа, обязательности, N шкалы, удаление варианта — отклоняются.
        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $first->id, 'type' => 'multiple', 'text' => $first->text, 'is_required' => '0', 'min_choices' => 1, 'max_choices' => 2,
                'options' => [$options()[0]]],
            ['id' => $second->id, 'type' => 'scale', 'text' => $second->text, 'is_required' => '1', 'scale_max' => 10],
        ]))->assertSessionHasErrors(['questions.0.type', 'questions.1.scale_max']);

        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $first->id, 'type' => 'single', 'text' => $first->text, 'is_required' => '0', 'options' => [$options()[0]]],
            ['id' => $second->id, 'type' => 'scale', 'text' => $second->text, 'is_required' => '1', 'scale_max' => 5],
        ]))->assertSessionHasErrors(['questions.0.is_required', 'questions.0.options']);

        $this->assertSame(QuestionType::Single, $first->fresh()->type);
        $this->assertSame(2, $first->options()->count());

        // Тексты и порядок вопросов менять можно.
        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $second->id, 'type' => 'scale', 'text' => 'Шкала первая', 'is_required' => '1', 'scale_max' => 5],
            ['id' => $first->id, 'type' => 'single', 'text' => 'Новый текст', 'is_required' => '1', 'options' => $options(' (испр.)')],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['Шкала первая', 'Новый текст'], $poll->questions()->pluck('text')->all());
        $this->assertSame(['Да (испр.)', 'Нет (испр.)'], $first->options()->pluck('text')->all());
    }

    public function test_poll_with_answers_allows_only_texts_title_description_and_period(): void
    {
        $poll = Poll::factory()->published()->for($this->category)->create();
        $first = Question::factory()->text()->for($poll)->create(['position' => 1]);
        $second = Question::factory()->text()->for($poll)->create(['position' => 2]);
        PollResponse::factory()->forLink(ShortLink::factory()->create(['poll_id' => $poll->id]))->create();
        $otherCategory = Category::factory()->create();
        $admin = $this->admin();

        $questions = [
            ['id' => $first->id, 'type' => 'text', 'text' => $first->text, 'is_required' => '1'],
            ['id' => $second->id, 'type' => 'text', 'text' => $second->text, 'is_required' => '1'],
        ];

        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload($questions, ['category_id' => $otherCategory->id]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload(array_reverse($questions)))
            ->assertSessionHasErrors('questions');

        $questions[0]['text'] = 'Исправленный текст';
        $this->actingAs($admin)->put("/admin/polls/{$poll->id}", $this->payload($questions, ['title' => 'Новый заголовок']))
            ->assertSessionHasNoErrors();

        $poll->refresh();
        $this->assertSame('Новый заголовок', $poll->title);
        $this->assertSame($this->category->id, $poll->category_id);
        $this->assertSame('Исправленный текст', $first->fresh()->text);
    }

    public function test_question_or_option_from_another_poll_is_rejected(): void
    {
        $poll = Poll::factory()->draft()->for($this->category)->create();
        $own = Question::factory()->single(['Да', 'Нет'])->for($poll)->create();
        $foreign = Question::factory()->single(['A', 'B'])->create();

        $this->actingAs($this->admin())->put("/admin/polls/{$poll->id}", $this->payload([
            ['id' => $foreign->id, 'type' => 'text', 'text' => 'Чужой вопрос', 'is_required' => '1'],
            ['id' => $own->id, 'type' => 'single', 'text' => $own->text, 'is_required' => '1',
                'options' => [['id' => $foreign->options[0]->id, 'text' => 'Чужой'], ['text' => 'Свой']]],
        ]))->assertSessionHasErrors(['questions.0.text', 'questions.1.options.0.text']);

        $this->assertSame('A', $foreign->options()->first()->text);
        $this->assertSame($foreign->poll_id, $foreign->fresh()->poll_id);
    }
}
