<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Poll;
use App\Models\Question;
use App\Models\User;
use App\Services\PollStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * migrate:fresh --seed на пустой базе разворачивает рабочую систему с данными из media.
 */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeder_creates_accounts_with_hashed_passwords_from_task(): void
    {
        $admin = User::where('login', 'admin')->sole();
        $analyst = User::where('login', 'analyst')->sole();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserRole::Analyst, $analyst->role);
        $this->assertTrue(Hash::check('toor', $admin->password));
        $this->assertTrue(Hash::check('an@lyst-2026', $analyst->password));
        $this->assertNotSame('toor', $admin->password);
        $this->assertSame(1, User::where('role', UserRole::System)->count());

        $this->post('/admin/login', ['login' => 'analyst', 'password' => 'an@lyst-2026'])->assertRedirect('/admin');
    }

    public function test_seeder_loads_categories_polls_and_questions_from_media(): void
    {
        $categories = File::json(base_path('media/categories.json'));
        $polls = File::json(base_path('media/polls.json'));

        $this->assertEqualsCanonicalizing(array_column($categories, 'title'), Category::pluck('title')->all());
        $this->assertEqualsCanonicalizing(array_column($polls, 'title'), Poll::pluck('title')->all());
        $this->assertSame(
            array_sum(array_map(fn (array $poll): int => count($poll['questions']), $polls)),
            Question::count(),
        );
    }

    public function test_seeded_non_draft_polls_are_valid_and_reachable_by_short_link(): void
    {
        $statuses = app(PollStatusService::class);
        $polls = Poll::with('shortLinks')->where('status', '!=', PollStatus::Draft)->get();

        $this->assertNotEmpty($polls);
        foreach ($polls as $poll) {
            $this->assertSame([], $statuses->publicationProblems($poll), "Опрос «{$poll->title}» не проходит проверки публикации");
            $this->assertNotEmpty($poll->shortLinks, "У опроса «{$poll->title}» нет короткой ссылки");

            // Ссылка ведёт на опрос: форма (200) или «не проводится» (403), но не 404 и не 500.
            $status = $this->get('/'.$poll->shortLinks->first()->code)->status();
            $this->assertContains($status, [200, 403]);
        }
    }
}
