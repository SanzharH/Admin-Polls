<?php

namespace Tests\Feature;

use App\Enums\ShortLinkState;
use App\Models\LinkVisit;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Support\ShortCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Генератор, выдающий коды из заданной очереди — для проверки коллизий.
     *
     * @param  list<string>  $codes
     */
    private function fakeCodes(array $codes): void
    {
        $this->app->instance(ShortCodeGenerator::class, new class($codes) extends ShortCodeGenerator
        {
            /**
             * @param  list<string>  $codes
             */
            public function __construct(private array $codes) {}

            public function generate(): string
            {
                return array_shift($this->codes) ?? 'ffffffffffff';
            }
        });
    }

    private function addVisits(ShortLink $link, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $link->visits()->create(['visitor_id' => fake()->uuid(), 'ip_address' => '127.0.0.1', 'visited_at' => now()]);
        }
    }

    public function test_generated_code_matches_variant_format(): void
    {
        $generator = new ShortCodeGenerator;
        $codes = collect(range(1, 50))->map(fn () => $generator->generate());

        $codes->each(fn (string $code) => $this->assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $code));
        $this->assertCount(50, $codes->unique());
    }

    public function test_admin_creates_link_and_sees_full_url_once(): void
    {
        $poll = Poll::factory()->published()->create();
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post("/admin/polls/{$poll->id}/links", [
            'title' => '  Рассылка ИС-21  ',
            'max_responses' => 30,
            'expires_at' => now('Asia/Bishkek')->addDay()->format('Y-m-d\TH:i'),
        ]);

        $link = ShortLink::firstOrFail();
        $response->assertRedirect("/admin/polls/{$poll->id}/links")->assertSessionHas('created_link_url', url('/'.$link->code));
        $this->assertSame('Рассылка ИС-21', $link->title);
        $this->assertSame(30, $link->max_responses);
        $this->assertSame($admin->id, $link->created_by);
        $this->assertTrue($link->is_active);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $link->code);

        // Первый показ — с блоком новой ссылки, после обновления блока нет.
        $this->get("/admin/polls/{$poll->id}/links")->assertSee('id="created-link"', false);
        $this->get("/admin/polls/{$poll->id}/links")->assertDontSee('id="created-link"', false)->assertSee($link->url());
    }

    public function test_link_validation(): void
    {
        $poll = Poll::factory()->published()->create();

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/links", [
            'title' => str_repeat('я', 65),
            'max_responses' => 0,
            'expires_at' => now('Asia/Bishkek')->subMinute()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['title', 'max_responses', 'expires_at']);

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/links", ['title' => ''])
            ->assertSessionHasErrors('title');

        $this->assertSame(0, ShortLink::count());
    }

    public function test_code_collision_is_retried(): void
    {
        $poll = Poll::factory()->published()->create();
        ShortLink::factory()->create(['code' => 'aaaaaaaaaaaa']);
        $this->fakeCodes(['aaaaaaaaaaaa', 'aaaaaaaaaaaa', 'bbbbbbbbbbbb']);

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/links", ['title' => 'Ссылка'])
            ->assertSessionHas('created_link_url');

        $this->assertSame('bbbbbbbbbbbb', $poll->shortLinks()->value('code'));
    }

    public function test_creation_fails_gracefully_after_five_collisions(): void
    {
        $poll = Poll::factory()->published()->create();
        ShortLink::factory()->create(['code' => 'aaaaaaaaaaaa']);
        $this->fakeCodes(array_fill(0, 5, 'aaaaaaaaaaaa'));

        $this->actingAs($this->admin())
            ->from("/admin/polls/{$poll->id}/links")
            ->post("/admin/polls/{$poll->id}/links", ['title' => 'Ссылка'])
            ->assertRedirect("/admin/polls/{$poll->id}/links")
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'за 5 попыток'))
            ->assertSessionHasInput('title', 'Ссылка');

        $this->assertSame(0, $poll->shortLinks()->count());
    }

    public function test_code_of_deleted_link_is_not_reused(): void
    {
        $poll = Poll::factory()->published()->create();
        ShortLink::factory()->create(['code' => 'aaaaaaaaaaaa'])->delete();
        $this->fakeCodes(['aaaaaaaaaaaa', 'cccccccccccc']);

        $this->actingAs($this->admin())->post("/admin/polls/{$poll->id}/links", ['title' => 'Ссылка']);

        $this->assertSame('cccccccccccc', $poll->shortLinks()->value('code'));
    }

    public function test_list_shows_counters_conversion_remaining_and_states(): void
    {
        $poll = Poll::factory()->published()->create();
        $limited = ShortLink::factory()->create(['poll_id' => $poll->id, 'title' => 'С лимитом', 'max_responses' => 5]);
        $this->addVisits($limited, 3);
        PollResponse::factory()->count(2)->forLink($limited)->create();
        $full = ShortLink::factory()->create(['poll_id' => $poll->id, 'title' => 'Исчерпана', 'max_responses' => 1]);
        PollResponse::factory()->forLink($full)->create();
        ShortLink::factory()->create(['poll_id' => $poll->id, 'title' => 'Без переходов']);
        ShortLink::factory()->create(['poll_id' => $poll->id, 'title' => 'Удалённая'])->delete();

        $response = $this->actingAs($this->admin())->get("/admin/polls/{$poll->id}/links")->assertOk();

        $response->assertSeeInOrder(['С лимитом', '3', '2', '66,7 %', '3'])
            ->assertSee('лимит исчерпан')
            ->assertSee('без лимита')
            ->assertSee('—')
            ->assertDontSee('Удалённая');
    }

    public function test_state_priority(): void
    {
        $link = ShortLink::factory()->make(['max_responses' => null, 'expires_at' => now()->subHour(), 'is_active' => false]);
        $link->responses_count = 0;
        $this->assertSame(ShortLinkState::Inactive, $link->state());

        $link->is_active = true;
        $this->assertSame(ShortLinkState::Expired, $link->state());

        $link->expires_at = now()->addHour();
        $link->max_responses = 1;
        $link->responses_count = 1;
        $this->assertSame(ShortLinkState::LimitReached, $link->state());
        $this->assertSame(0, $link->remainingResponses());

        $link->max_responses = 3;
        $this->assertSame(ShortLinkState::Active, $link->state());
        $this->assertSame(2, $link->remainingResponses());
    }

    public function test_link_can_be_deactivated_and_activated(): void
    {
        $link = ShortLink::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/polls/{$link->poll_id}/links/{$link->id}/deactivate")->assertSessionHas('success');
        $this->assertFalse($link->fresh()->is_active);

        $this->actingAs($admin)->post("/admin/polls/{$link->poll_id}/links/{$link->id}/activate")->assertSessionHas('success');
        $this->assertTrue($link->fresh()->is_active);
    }

    public function test_deleting_link_is_soft_and_keeps_responses_and_visits(): void
    {
        $link = ShortLink::factory()->create();
        $this->addVisits($link, 2);
        $response = PollResponse::factory()->forLink($link)->create();

        $this->actingAs($this->admin())->delete("/admin/polls/{$link->poll_id}/links/{$link->id}")->assertSessionHas('success');

        $this->assertSoftDeleted($link);
        $this->assertModelExists($response);
        $this->assertSame(2, LinkVisit::where('short_link_id', $link->id)->count());
        $this->assertSame($link->code, $response->fresh()->shortLink->code);
    }

    public function test_link_of_another_poll_is_not_found(): void
    {
        $link = ShortLink::factory()->create();
        $otherPoll = Poll::factory()->published()->create();

        $this->actingAs($this->admin())->post("/admin/polls/{$otherPoll->id}/links/{$link->id}/deactivate")->assertNotFound();
        $this->assertTrue($link->fresh()->is_active);
    }

    public function test_analyst_has_no_access_to_links_page(): void
    {
        $link = ShortLink::factory()->create();

        $this->actingAs($this->analyst())->get("/admin/polls/{$link->poll_id}/links")->assertForbidden();
        $this->actingAs($this->analyst())->post("/admin/polls/{$link->poll_id}/links", ['title' => 'x'])->assertForbidden();
        $this->assertSame(1, ShortLink::count());
    }
}
