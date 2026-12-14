<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Тестовые маршруты с тем же набором middleware, что и у админ-панели.
        Route::middleware(['web', 'auth', 'staff', 'analyst.readonly'])->group(function (): void {
            Route::get('/admin/__probe', fn () => 'read');
            Route::match(['post', 'put', 'patch', 'delete'], '/admin/__probe', fn () => 'write');
        });
    }

    public function test_analyst_gets_403_on_every_mutating_http_method(): void
    {
        $analyst = $this->analyst();

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->actingAs($analyst)->{$method}('/admin/__probe')->assertForbidden();
        }

        $this->actingAs($analyst)->get('/admin/__probe')->assertOk()->assertSee('read');
    }

    public function test_admin_can_use_mutating_http_methods(): void
    {
        $admin = $this->admin();

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->actingAs($admin)->{$method}('/admin/__probe')->assertOk()->assertSee('write');
        }
    }

    public function test_analyst_can_log_out(): void
    {
        $this->actingAs($this->analyst())->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_system_account_has_no_access_to_admin_panel(): void
    {
        $system = User::factory()->create();
        $system->role = UserRole::System;
        $system->save();

        $this->actingAs($system)->get('/admin')->assertForbidden();
    }

    public function test_analyst_policies_allow_only_viewing(): void
    {
        $analyst = $this->analyst();
        $poll = Poll::factory()->published()->create();

        $allowed = Gate::forUser($analyst);

        $this->assertTrue($allowed->allows('viewAny', Poll::class));
        $this->assertTrue($allowed->allows('view', $poll));
        $this->assertTrue($allowed->allows('viewResponses', $poll));
        $this->assertTrue($allowed->allows('exportResponses', $poll));
        $this->assertTrue($allowed->allows('viewStats', $poll));
        $this->assertTrue($allowed->allows('viewAny', AuditLog::class));

        $this->assertFalse($allowed->allows('create', Poll::class));
        $this->assertFalse($allowed->allows('update', $poll));
        $this->assertFalse($allowed->allows('delete', $poll));
        $this->assertFalse($allowed->allows('copy', $poll));
        $this->assertFalse($allowed->allows('changeStatus', $poll));
        $this->assertFalse($allowed->allows('viewAny', Category::class));
        $this->assertFalse($allowed->allows('create', Category::class));
        $this->assertFalse($allowed->allows('viewAny', ShortLink::class));
        $this->assertFalse($allowed->allows('create', [ShortLink::class, $poll]));
        $this->assertFalse($allowed->allows('toggleExcluded', new PollResponse));
        $this->assertFalse($allowed->allows('viewAny', ApiToken::class));
        $this->assertFalse($allowed->allows('create', ApiToken::class));
    }

    public function test_admin_policies_allow_management_but_not_editing_deleted_polls_or_audit(): void
    {
        $admin = $this->admin();
        $poll = Poll::factory()->create();

        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('create', Poll::class));
        $this->assertTrue($gate->allows('update', $poll));
        $this->assertTrue($gate->allows('delete', $poll));
        $this->assertTrue($gate->allows('create', Category::class));
        $this->assertTrue($gate->allows('create', [ShortLink::class, $poll]));
        $this->assertTrue($gate->allows('toggleExcluded', new PollResponse));
        $this->assertTrue($gate->allows('create', ApiToken::class));

        $poll->delete();
        $this->assertFalse($gate->allows('update', $poll));
        $this->assertFalse($gate->allows('create', [ShortLink::class, $poll]));

        $this->assertFalse($gate->allows('update', new AuditLog));
        $this->assertFalse($gate->allows('delete', new AuditLog));
    }
}
