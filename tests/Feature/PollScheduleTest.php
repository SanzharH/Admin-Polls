<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\AuditLog;
use App\Models\Poll;
use App\Models\Question;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $system;

    protected function setUp(): void
    {
        parent::setUp();

        $this->system = User::factory()->system()->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function draftWithQuestion(array $attributes): Poll
    {
        $poll = Poll::factory()->draft()->create($attributes);
        Question::factory()->single(['Да', 'Нет'])->for($poll)->create();

        return $poll;
    }

    public function test_expired_published_polls_are_closed_by_system_user(): void
    {
        $expired = Poll::factory()->published()->create(['starts_at' => now()->subDays(3), 'ends_at' => now()->subMinute()]);
        $running = Poll::factory()->published()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->addHour()]);
        $endless = Poll::factory()->published()->create(['starts_at' => null, 'ends_at' => null]);
        $deleted = Poll::factory()->published()->create(['ends_at' => now()->subMinute()]);
        $deleted->delete();

        $this->artisan('polls:process-schedule')
            ->expectsOutput("Закрыто опросов: 1 (№ {$expired->id})")
            ->expectsOutput('Опубликовано опросов: 0')
            ->assertSuccessful();

        $this->assertSame(PollStatus::Closed, $expired->fresh()->status);
        $this->assertSame(PollStatus::Published, $running->fresh()->status);
        $this->assertSame(PollStatus::Published, $endless->fresh()->status);
        $this->assertSame(PollStatus::Published, Poll::withTrashed()->find($deleted->id)->status);

        $log = AuditLog::sole();
        $this->assertSame($this->system->id, $log->user_id);
        $this->assertSame('Poll', $log->entity_type);
        $this->assertSame($expired->id, $log->entity_id);
        $this->assertSame(['status' => 'published'], $log->old_values);
        $this->assertSame(['status' => 'closed'], $log->new_values);
        $this->assertNull($log->ip_address);
    }

    public function test_draft_with_auto_publish_is_published_when_start_time_comes(): void
    {
        $due = $this->draftWithQuestion(['auto_publish' => true, 'starts_at' => now()->subMinute(), 'ends_at' => now()->addDay()]);
        $future = $this->draftWithQuestion(['auto_publish' => true, 'starts_at' => now()->addHour()]);
        $manual = $this->draftWithQuestion(['auto_publish' => false, 'starts_at' => now()->subMinute()]);

        $this->artisan('polls:process-schedule')
            ->expectsOutput("Опубликовано опросов: 1 (№ {$due->id})")
            ->assertSuccessful();

        $due->refresh();
        $this->assertSame(PollStatus::Published, $due->status);
        $this->assertFalse($due->auto_publish);
        $this->assertSame(PollStatus::Draft, $future->fresh()->status);
        $this->assertSame(PollStatus::Draft, $manual->fresh()->status);

        $log = AuditLog::sole();
        $this->assertSame($this->system->id, $log->user_id);
        $this->assertSame(['status' => 'published', 'auto_publish' => false], $log->new_values);

        // Когда наступит время второго — опубликуется и он.
        $this->travel(2)->hours();
        $this->artisan('polls:process-schedule')->assertSuccessful();
        $this->assertSame(PollStatus::Published, $future->fresh()->status);
    }

    public function test_invalid_or_already_finished_drafts_are_not_published(): void
    {
        $empty = Poll::factory()->draft()->create(['auto_publish' => true, 'starts_at' => now()->subMinute()]);
        $finished = $this->draftWithQuestion(['auto_publish' => true, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);

        $this->artisan('polls:process-schedule')
            ->expectsOutput('Опубликовано опросов: 0')
            ->expectsOutput("Опрос №{$empty->id} не опубликован автоматически: Опрос нельзя опубликовать: в опросе нет ни одного вопроса.")
            ->expectsOutput("Опрос №{$finished->id} не опубликован автоматически: период проведения уже завершён")
            ->assertSuccessful();

        $this->assertSame(PollStatus::Draft, $empty->fresh()->status);
        $this->assertSame(PollStatus::Draft, $finished->fresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_repeated_run_changes_nothing(): void
    {
        Poll::factory()->published()->create(['ends_at' => now()->subMinute()]);
        $this->draftWithQuestion(['auto_publish' => true, 'starts_at' => now()->subMinute()]);

        $this->artisan('polls:process-schedule')->assertSuccessful();
        $this->artisan('polls:process-schedule')
            ->expectsOutput('Закрыто опросов: 0')
            ->expectsOutput('Опубликовано опросов: 0')
            ->assertSuccessful();

        $this->assertSame(2, AuditLog::count());
    }

    public function test_published_then_expired_poll_is_closed_on_later_run(): void
    {
        $poll = $this->draftWithQuestion(['auto_publish' => true, 'starts_at' => now()->subMinute(), 'ends_at' => now()->addMinutes(30)]);

        $this->artisan('polls:process-schedule')->assertSuccessful();
        $this->travel(31)->minutes();
        $this->artisan('polls:process-schedule')->assertSuccessful();

        $this->assertSame(PollStatus::Closed, $poll->fresh()->status);
        $this->assertSame(['updated', 'updated'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_command_fails_without_system_user(): void
    {
        $this->system->delete();

        $this->artisan('polls:process-schedule')->assertFailed();
    }

    public function test_command_is_scheduled_every_minute_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'polls:process-schedule'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
