<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '10.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->admin()->create(['login' => 'admin', 'password' => Hash::make('toor')]);
    }

    public function test_guest_is_redirected_to_login_form_from_any_admin_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Вход в админ-панель');
    }

    public function test_admin_logs_in_with_correct_credentials_and_session_id_is_regenerated(): void
    {
        $this->startSession();
        $oldSessionId = session()->getId();

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs(User::where('login', 'admin')->first());
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['login' => 'Неверный логин или пароль.']);

        $this->assertGuest();
    }

    public function test_login_is_blocked_for_60_seconds_after_five_failed_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }

        // Даже верный пароль не пускает, пока действует блокировка; на форме — секунды до разблокировки.
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertSessionHasErrors('login')
            ->assertSessionHas('lockout_seconds', fn (int $seconds): bool => $seconds > 0 && $seconds <= 60);
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->from('/admin/login')
            ->followingRedirects()
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertSee('Повторите через')
            ->assertSee('id="lockout-seconds"', false);

        // Через 61 секунду блокировка снята.
        $this->travel(61)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_lockout_is_per_login_and_ip_pair(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }

        // С другого IP тот же логин входит.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_successful_login_resets_failed_attempts_counter(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor']);
        $this->post('/admin/logout');

        // После сброса снова доступно 5 попыток: 4 неудачные не блокируют вход.
        for ($i = 1; $i <= 4; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])
                ->assertSessionMissing('lockout_seconds');
        }

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])
            ->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_logout_works_only_via_post_and_invalidates_session(): void
    {
        $admin = User::where('login', 'admin')->first();

        $this->actingAs($admin)->get('/admin/logout')->assertMethodNotAllowed();
        $this->assertAuthenticated();

        $this->actingAs($admin)->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_system_account_cannot_log_in(): void
    {
        $system = new User(['name' => 'system', 'login' => 'system', 'password' => Hash::make('secret')]);
        $system->role = UserRole::System;
        $system->save();

        $this->post('/admin/login', ['login' => 'system', 'password' => 'secret'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_password_is_stored_only_as_hash(): void
    {
        $stored = User::where('login', 'admin')->value('password');

        $this->assertNotSame('toor', $stored);
        $this->assertTrue(Hash::check('toor', $stored));
    }
}
