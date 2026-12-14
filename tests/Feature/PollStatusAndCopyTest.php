<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PollStatusAndCopyTest extends TestCase
{
    use RefreshDatabase;

    private function changeStatus(Poll $poll, string $status): TestResponse
    {
        return $this->actingAs($this->admin())
            ->from("/admin/polls/{$poll->id}")
            ->post("/admin/polls/{$poll->id}/status", ['status' => $status]);
    }

    public function test_draft_with_valid_questions_can_be_published_and_then_closed(): void
    {
        $poll = Poll::factory()->draft()->create(['auto_publish' => true]);
        Question::factory()->single(['Да', 'Нет'])->for($poll)->create();

        $this->changeStatus($poll, 'published')->assertSessionHas('success');
        $this->assertSame(PollStatus::Published, $poll->fresh()->status);
        $this->assertFalse($poll->fresh()->auto_publish);

        $this->changeStatus($poll, 'closed')->assertSessionHas('success');
        $this->assertSame(PollStatus::Closed, $poll->fresh()->status);
    }

    public function test_poll_without_questions_cannot_be_published(): void
    {
        $poll = Poll::factory()->draft()->create();

        $this->changeStatus($poll, 'published')
            ->assertSessionHas('error', 'Опрос нельзя опубликовать: в опросе нет ни одного вопроса.');

        $this->assertSame(PollStatus::Draft, $poll->fresh()->status);
    }

    public function test_poll_with_invalid_question_cannot_be_published(): void
    {
        $poll = Poll::factory()->draft()->create();
        Question::factory()->text()->for($poll)->create(['position' => 1]);
        $broken = Question::factory()->single(['Единственный'])->for($poll)->create(['position' => 2]);

        $this->changeStatus($poll, 'published')
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'вопрос 2 — нужно от 2 до 6 вариантов ответа'));

        $this->assertSame(PollStatus::Draft, $poll->fresh()->status);
        $this->actingAs($this->admin())->get("/admin/polls/{$poll->id}")->assertSee('Опрос пока нельзя опубликовать');
        $this->assertSame(1, $broken->options()->count());
    }

    public function test_closed_poll_can_be_republished_only_if_period_has_not_ended(): void
    {
        $open = Poll::factory()->closed()->create(['ends_at' => now()->addDay()]);
        Question::factory()->text()->for($open)->create();
        $unlimited = Poll::factory()->closed()->create(['ends_at' => null]);
        Question::factory()->text()->for($unlimited)->create();
        $expired = Poll::factory()->closed()->create(['starts_at' => now()->subDays(3), 'ends_at' => now()->subMinute()]);
        Question::factory()->text()->for($expired)->create();

        $this->changeStatus($open, 'published')->assertSessionHas('success');
        $this->changeStatus($unlimited, 'published')->assertSessionHas('success');
        $this->changeStatus($expired, 'published')
            ->assertSessionHas('error', 'Закрытый опрос нельзя опубликовать снова: дата окончания уже наступила.');

        $this->assertSame(PollStatus::Published, $open->fresh()->status);
        $this->assertSame(PollStatus::Published, $unlimited->fresh()->status);
        $this->assertSame(PollStatus::Closed, $expired->fresh()->status);
    }

    public function test_forbidden_transitions_are_rejected(): void
    {
        $draft = Poll::factory()->draft()->create();
        $published = Poll::factory()->published()->create();

        $this->changeStatus($draft, 'closed')->assertSessionHas('error', 'Закрыть можно только опубликованный опрос.');
        $this->changeStatus($published, 'draft')->assertSessionHas('error', 'Вернуть опрос в черновик нельзя.');
        $this->changeStatus($published, 'archived')->assertSessionHasErrors('status');

        $this->assertSame(PollStatus::Draft, $draft->fresh()->status);
        $this->assertSame(PollStatus::Published, $published->fresh()->status);
    }

    public function test_analyst_cannot_change_status_or_copy(): void
    {
        $poll = Poll::factory()->draft()->create();
        Question::factory()->text()->for($poll)->create();

        $this->actingAs($this->analyst())->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertForbidden();
        $this->actingAs($this->analyst())->post("/admin/polls/{$poll->id}/copy")->assertForbidden();

        $this->assertSame(PollStatus::Draft, $poll->fresh()->status);
        $this->assertSame(1, Poll::count());
    }

    public function test_copy_creates_draft_with_questions_and_options_but_without_links_and_responses(): void
    {
        $source = Poll::factory()->published()->create(['title' => 'Опрос', 'auto_publish' => false]);
        Question::factory()->single(['Да', 'Нет'])->for($source)->create(['position' => 1]);
        Question::factory()->multiple(['A', 'B', 'C'], 1, 2)->for($source)->create(['position' => 2]);
        Question::factory()->scale(10)->for($source)->create(['position' => 3]);
        $link = ShortLink::factory()->create(['poll_id' => $source->id]);
        PollResponse::factory()->forLink($link)->create();
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post("/admin/polls/{$source->id}/copy");

        $copy = Poll::latest('id')->firstOrFail();
        $response->assertRedirect("/admin/polls/{$copy->id}");
        $this->assertSame('Опрос (копия)', $copy->title);
        $this->assertSame(PollStatus::Draft, $copy->status);
        $this->assertSame($admin->id, $copy->created_by);
        $this->assertSame(0, $copy->shortLinks()->count());
        $this->assertSame(0, $copy->responses()->count());

        $copyQuestions = $copy->questions()->with('options')->get();
        $this->assertSame(['single', 'multiple', 'scale'], $copyQuestions->map(fn ($q) => $q->type->value)->all());
        $this->assertSame(['A', 'B', 'C'], $copyQuestions[1]->options->pluck('text')->all());
        $this->assertSame([1, 2, 10], [$copyQuestions[1]->min_choices, $copyQuestions[1]->max_choices, $copyQuestions[2]->scale_max]);

        // Исходный опрос не изменился, новые записи — отдельные.
        $this->assertSame(5, QuestionOption::whereIn('question_id', $source->questions()->pluck('id'))->count());
        $this->assertSame(PollStatus::Published, $source->fresh()->status);
    }

    public function test_copy_titles_are_numbered_including_deleted_polls(): void
    {
        $source = Poll::factory()->create(['title' => 'Опрос_50%']);
        Poll::factory()->create(['title' => 'Опрос_50% (копия)'])->delete();
        Poll::factory()->create(['title' => 'ОпросX50% (копия 2)']);
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/polls/{$source->id}/copy");
        $this->actingAs($admin)->post("/admin/polls/{$source->id}/copy");

        $this->assertDatabaseHas('polls', ['title' => 'Опрос_50% (копия 2)']);
        $this->assertDatabaseHas('polls', ['title' => 'Опрос_50% (копия 3)']);
    }

    public function test_deleted_poll_cannot_be_copied_or_published(): void
    {
        $poll = Poll::factory()->draft()->create();
        Question::factory()->text()->for($poll)->create();
        $poll->delete();

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/copy")->assertNotFound();
        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertNotFound();
        $this->assertSame(1, Poll::withTrashed()->count());
    }
}
