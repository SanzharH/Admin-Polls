<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PollListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_is_paginated_by_10(): void
    {
        Poll::factory()->count(12)->create();

        $response = $this->actingAs($this->admin())->get('/admin/polls');

        $response->assertOk();
        $this->assertCount(10, $response->viewData('polls'));
        $this->assertSame(12, $response->viewData('polls')->total());

        $this->actingAs($this->admin())->get('/admin/polls?page=2')->assertOk();
        $this->assertCount(2, $this->actingAs($this->admin())->get('/admin/polls?page=2')->viewData('polls'));
    }

    public function test_filters_by_category_status_and_search(): void
    {
        $sport = Category::factory()->create();
        $food = Category::factory()->create();
        $match = Poll::factory()->published()->for($sport)->create(['title' => 'Спорт в университете']);
        Poll::factory()->draft()->for($sport)->create(['title' => 'Спорт в общежитии']);
        Poll::factory()->published()->for($food)->create(['title' => 'Спорт и питание']);
        Poll::factory()->published()->for($sport)->create(['title' => 'Секции']);

        $polls = $this->actingAs($this->admin())
            ->get("/admin/polls?category={$sport->id}&status=published&search=".urlencode('спорт'))
            ->assertOk()
            ->viewData('polls');

        $this->assertSame([$match->id], $polls->pluck('id')->all());
    }

    public function test_search_treats_percent_sign_literally(): void
    {
        Poll::factory()->create(['title' => 'Скидка 100% студентам']);
        Poll::factory()->create(['title' => 'Обычный опрос']);

        $polls = $this->actingAs($this->admin())->get('/admin/polls?search=%25')->viewData('polls');

        $this->assertSame(['Скидка 100% студентам'], $polls->pluck('title')->all());
    }

    public function test_sorts_by_responses_count_and_created_at(): void
    {
        $few = Poll::factory()->published()->create(['created_at' => now()->subDays(3)]);
        $many = Poll::factory()->published()->create(['created_at' => now()->subDays(2)]);
        $none = Poll::factory()->published()->create(['created_at' => now()->subDay()]);
        $linkFew = ShortLink::factory()->create(['poll_id' => $few->id]);
        $linkMany = ShortLink::factory()->create(['poll_id' => $many->id]);
        PollResponse::factory()->forLink($linkFew)->create();
        PollResponse::factory()->count(3)->forLink($linkMany)->create();

        $admin = $this->admin();

        $byResponses = $this->actingAs($admin)->get('/admin/polls?sort=responses_count&direction=desc')->viewData('polls');
        $this->assertSame([$many->id, $few->id, $none->id], $byResponses->pluck('id')->all());
        $this->assertSame([3, 1, 0], $byResponses->pluck('responses_count')->all());

        $byDateAsc = $this->actingAs($admin)->get('/admin/polls?sort=created_at&direction=asc')->viewData('polls');
        $this->assertSame([$few->id, $many->id, $none->id], $byDateAsc->pluck('id')->all());

        // По умолчанию — новые сверху.
        $default = $this->actingAs($admin)->get('/admin/polls')->viewData('polls');
        $this->assertSame([$none->id, $many->id, $few->id], $default->pluck('id')->all());
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/polls?sort=password')
            ->assertSessionHasErrors('sort');
    }

    public function test_pagination_links_keep_filters_in_url(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->count(11)->published()->for($category)->create(['title' => 'Опрос о питании']);

        $url = "/admin/polls?category={$category->id}&status=published&search=".urlencode('питании').'&sort=created_at&direction=asc';
        $response = $this->actingAs($this->admin())->get($url);

        $nextPage = $response->viewData('polls')->nextPageUrl();
        $this->assertStringContainsString("category={$category->id}", $nextPage);
        $this->assertStringContainsString('status=published', $nextPage);
        $this->assertStringContainsString('search=', $nextPage);
        $this->assertStringContainsString('direction=asc', $nextPage);
        $this->assertStringContainsString('page=2', $nextPage);

        $this->assertCount(1, $this->actingAs($this->admin())->get($nextPage)->viewData('polls'));
    }

    public function test_list_has_no_n_plus_one(): void
    {
        Poll::factory()->count(2)->create();
        DB::enableQueryLog();
        $this->actingAs($this->admin())->get('/admin/polls')->assertOk();
        $queriesForTwo = count(DB::getQueryLog());

        Poll::factory()->count(8)->create();
        DB::flushQueryLog();
        $this->actingAs($this->admin())->get('/admin/polls')->assertOk();

        $this->assertSame($queriesForTwo, count(DB::getQueryLog()));
    }

    public function test_admin_soft_deletes_poll_and_sees_it_on_deleted_page(): void
    {
        $poll = Poll::factory()->published()->create(['title' => 'Удаляемый опрос']);
        Question::factory()->single()->for($poll)->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete("/admin/polls/{$poll->id}")
            ->assertRedirect('/admin/polls')
            ->assertSessionHas('success', 'Опрос «Удаляемый опрос» удалён.');

        $this->assertSoftDeleted($poll);
        $this->assertSame(0, $this->actingAs($admin)->get('/admin/polls')->viewData('polls')->total());

        $deleted = $this->actingAs($admin)->get('/admin/polls/deleted')->assertOk()->viewData('polls');
        $this->assertSame([$poll->id], $deleted->pluck('id')->all());

        // Удалённый опрос открывается только на просмотр, повторно удалить его нельзя.
        $this->actingAs($admin)->get("/admin/polls/{$poll->id}")
            ->assertOk()
            ->assertSee('Доступен только просмотр');
        $this->actingAs($admin)->delete("/admin/polls/{$poll->id}")->assertNotFound();
    }

    public function test_analyst_can_view_list_and_poll_but_cannot_delete(): void
    {
        $poll = Poll::factory()->published()->create();
        $analyst = $this->analyst();

        $this->actingAs($analyst)->get('/admin/polls')->assertOk()->assertDontSee('Удалить</button>', false);
        $this->actingAs($analyst)->get("/admin/polls/{$poll->id}")->assertOk()->assertSee($poll->title);
        $this->actingAs($analyst)->delete("/admin/polls/{$poll->id}")->assertForbidden();

        $this->assertNotSoftDeleted($poll);
    }

    public function test_status_badge_uses_russian_labels(): void
    {
        Poll::factory()->closed()->create();

        $this->actingAs($this->admin())->get('/admin/polls?status='.PollStatus::Closed->value)->assertSee('Закрыт');
    }
}
