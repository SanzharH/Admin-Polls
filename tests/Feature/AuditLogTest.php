<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ShortLink;
use App\Models\User;
use App\Support\AuditContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_update_delete_are_logged_with_only_changed_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->post('/admin/categories', ['title' => 'Наука']);
        $category = Category::sole();

        $created = AuditLog::where('action', 'created')->sole();
        $this->assertSame($admin->id, $created->user_id);
        $this->assertSame('10.1.2.3', $created->ip_address);
        $this->assertSame('Category', $created->entity_type);
        $this->assertSame($category->id, $created->entity_id);
        $this->assertSame('Наука', $created->new_values['title']);
        $this->assertNull($created->old_values);
        $this->assertArrayNotHasKey('created_at', $created->new_values);

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", ['title' => 'Наука и техника']);
        $updated = AuditLog::where('action', 'updated')->sole();
        $this->assertSame(['title' => 'Наука'], $updated->old_values);
        $this->assertSame(['title' => 'Наука и техника'], array_diff_key($updated->new_values, ['title_normalized' => 1]));

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}");
        $deleted = AuditLog::where('action', 'deleted')->sole();
        $this->assertSame('Наука и техника', $deleted->old_values['title']);
        $this->assertNull($deleted->new_values);
    }

    public function test_status_change_logs_only_status_and_soft_delete_logs_deleted_at(): void
    {
        $poll = Poll::factory()->draft()->create();
        Question::factory()->text()->for($poll)->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/polls/{$poll->id}/status", ['status' => 'published']);
        $log = AuditLog::where('entity_type', 'Poll')->where('action', 'updated')->sole();
        $this->assertSame(['status' => 'draft'], $log->old_values);
        $this->assertSame(['status' => 'published'], $log->new_values);

        $this->actingAs($admin)->delete("/admin/polls/{$poll->id}");
        $deleted = AuditLog::where('entity_type', 'Poll')->where('action', 'deleted')->sole();
        $this->assertNotNull($deleted->new_values['deleted_at']);
        $this->assertArrayNotHasKey('deleted_at', $deleted->old_values);
        $this->assertSame($poll->title, $deleted->old_values['title']);
    }

    public function test_copy_logs_every_created_entity(): void
    {
        $poll = Poll::factory()->published()->create();
        Question::factory()->single(['Да', 'Нет'])->for($poll)->create();

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/copy");

        $this->assertSame(
            ['Poll' => 1, 'Question' => 1, 'QuestionOption' => 2],
            AuditLog::where('action', 'created')->get()->countBy('entity_type')->sortKeys()->all(),
        );
    }

    public function test_excluding_response_is_logged_but_anonymous_submission_is_not(): void
    {
        $poll = Poll::factory()->published()->create(['starts_at' => null, 'ends_at' => null]);
        $question = Question::factory()->text()->for($poll)->create();
        $link = ShortLink::factory()->create(['poll_id' => $poll->id]);

        // Анонимное прохождение — не действие в админ-панели.
        $page = $this->withCookie('poll_visitor', fake()->uuid())->get('/'.$link->code)->getContent();
        preg_match('/name="form_token" value="([a-f0-9]{64})"/', $page, $token);
        $this->post('/'.$link->code, ['form_token' => $token[1], 'answers' => [$question->id => 'Текст']])->assertRedirect();
        $this->assertSame(0, AuditLog::count());

        $response = PollResponse::sole();
        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/responses/{$response->id}/exclude");

        $log = AuditLog::sole();
        $this->assertSame('PollResponse', $log->entity_type);
        $this->assertSame(['is_excluded' => false], $log->old_values);
        $this->assertSame(['is_excluded' => true], $log->new_values);
    }

    public function test_actions_without_actor_are_not_logged_and_system_actor_is_logged_without_ip(): void
    {
        $poll = Poll::factory()->published()->create();
        $this->assertSame(0, AuditLog::count());

        $system = User::factory()->system()->create();
        app(AuditContext::class)->actAs($system, function () use ($poll): void {
            $poll->forceFill(['status' => 'closed'])->save();
        });

        $log = AuditLog::sole();
        $this->assertSame($system->id, $log->user_id);
        $this->assertNull($log->ip_address);
        $this->assertSame(['status' => 'closed'], $log->new_values);
    }

    public function test_audit_page_filters_and_escapes_values(): void
    {
        // Создаётся до входа: без действующего лица фабрика в журнал не пишет.
        $poll = Poll::factory()->create();
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $this->actingAs($admin)->post('/admin/categories', ['title' => '<b>Жирная</b> категория']);
        $this->travel(2)->days();
        $this->actingAs($otherAdmin)->post('/admin/categories', ['title' => 'Вторая категория']);
        $this->actingAs($otherAdmin)->delete("/admin/polls/{$poll->id}");

        $analyst = $this->analyst();
        $page = fn (string $query) => $this->actingAs($analyst)->get('/admin/audit?'.$query)->assertOk()->viewData('logs');

        $this->assertSame(3, $page('')->total());
        $this->assertSame(1, $page("user={$admin->id}")->total());
        $this->assertSame(['Poll'], $page('entity=Poll')->pluck('entity_type')->all());
        $today = Carbon::now('Asia/Bishkek')->toDateString();
        $this->assertSame(2, $page("from={$today}&to={$today}")->total());

        $this->actingAs($analyst)->get('/admin/audit')
            ->assertSee('&lt;b&gt;Жирная&lt;/b&gt; категория', false)
            ->assertSee('Удаление')
            ->assertSee('Опрос №'.$poll->id);

        $this->actingAs($analyst)->get('/admin/audit?entity=User&to=2020-01-01&from=2021-01-01')->assertSessionHasErrors(['entity', 'to']);
    }

    public function test_audit_records_are_immutable(): void
    {
        $this->actingAs($this->admin())->post('/admin/categories', ['title' => 'Наука']);
        $log = AuditLog::sole();

        try {
            $log->forceFill(['action' => 'hacked'])->save();
            $this->fail('Запись журнала изменилась');
        } catch (LogicException) {
        }

        try {
            $log->delete();
            $this->fail('Запись журнала удалилась');
        } catch (LogicException) {
        }

        $this->assertSame('created', $log->fresh()->action);

        // В приложении нет маршрутов, изменяющих журнал.
        $auditRoutes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'audit'));
        $this->assertSame([['GET', 'HEAD']], $auditRoutes->map(fn ($route) => $route->methods())->values()->all());
    }

    public function test_guest_is_redirected_from_audit_page(): void
    {
        $this->get('/admin/audit')->assertRedirect('/admin/login');
    }
}
