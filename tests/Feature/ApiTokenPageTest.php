<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Poll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_token_shown_once_and_only_hash_is_stored(): void
    {
        $admin = $this->admin();

        $page = $this->actingAs($admin)->followingRedirects()
            ->post('/admin/api-tokens', ['name' => '  Дашборд деканата  '])
            ->assertOk()
            ->assertSee('Токен создан')
            ->getContent();

        preg_match('/value="([a-f0-9]{64})" id="created-token"/', $page, $match);
        $plain = $match[1];

        $token = ApiToken::sole();
        $this->assertSame('Дашборд деканата', $token->name);
        $this->assertSame($admin->id, $token->created_by);
        $this->assertSame(hash('sha256', $plain), $token->token_hash);
        $this->assertDatabaseMissing('api_tokens', ['token_hash' => $plain]);

        // Открытое значение не попадает в журнал и больше не показывается.
        $this->assertStringNotContainsString($plain, AuditLog::sole()->toJson());
        $this->assertStringNotContainsString($token->token_hash, AuditLog::sole()->toJson());
        $this->actingAs($admin)->get('/admin/api-tokens')->assertOk()->assertSee('Дашборд деканата')->assertDontSee($plain);

        $poll = Poll::factory()->published()->create();
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => 'Bearer '.$plain])->assertOk();
    }

    public function test_revoked_token_stops_working_immediately(): void
    {
        $plain = str_repeat('c', 64);
        $token = ApiToken::factory()->plain($plain)->create();
        $poll = Poll::factory()->published()->create();
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => 'Bearer '.$plain])->assertOk();

        $this->actingAs($this->admin())->post("/admin/api-tokens/{$token->id}/revoke")
            ->assertRedirect()->assertSessionHas('success');

        $this->assertNotNull($token->fresh()->revoked_at);
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => 'Bearer '.$plain])->assertUnauthorized();
        $this->assertSame(['revoked_at'], array_keys(AuditLog::where('action', 'updated')->sole()->new_values));
    }

    public function test_token_name_is_validated(): void
    {
        $this->actingAs($this->admin())->post('/admin/api-tokens', ['name' => '   '])->assertSessionHasErrors('name');
        $this->actingAs($this->admin())->post('/admin/api-tokens', ['name' => str_repeat('я', 65)])->assertSessionHasErrors('name');
        $this->assertSame(0, ApiToken::count());
    }

    public function test_analyst_has_no_access_to_tokens_page(): void
    {
        $analyst = $this->analyst();

        $this->actingAs($analyst)->get('/admin/api-tokens')->assertForbidden();
        $this->actingAs($analyst)->get('/admin')->assertDontSee('API-токены');
        $this->actingAs($this->admin())->get('/admin')->assertSee('API-токены');
    }
}
