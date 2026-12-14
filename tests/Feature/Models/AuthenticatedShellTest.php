<?php

namespace Tests\Feature\Models;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_load_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_the_sidebar_links_to_dashboard_and_projects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/projects')
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('href="'.route('projects.index').'"', false);
    }

    public function test_the_shell_shows_only_the_signed_in_users_recent_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        UserNotification::factory()->for($user)->create([
            'title' => 'Project activity: Apollo',
        ]);

        UserNotification::factory()->for($other)->create([
            'title' => 'Security alert',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="notification-menu-trigger"', false)
            ->assertSee('Project activity: Apollo')
            ->assertDontSee('Security alert');
    }

    public function test_logout_destroys_the_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');

        // A logged-out user cannot revisit /dashboard.
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_active_users_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'active@example.com',
            'password' => 'password',
            'account_status' => 'active',
        ]);

        $this->post('/login', [
            'email' => 'active@example.com',
            'password' => 'password',
        ])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invited_users_cannot_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'invited@example.com',
            'password' => 'password',
            'account_status' => 'invited',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'invited@example.com',
                'password' => 'password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_successful_login_is_recorded_in_the_audit_log(): void
    {
        $user = User::factory()->create([
            'email' => 'audited-login@example.com',
            'password' => 'password',
            'account_status' => 'active',
        ]);

        $this->post('/login', [
            'email' => 'audited-login@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $event = AuditLog::query()->where('action', 'auth.login')->sole();

        $this->assertSame($user->id, $event->actor_user_id);
        $this->assertSame($user->email, $event->actor_email);
        $this->assertSame($user->id, $event->target_user_id);
    }

    public function test_a_failed_login_is_not_recorded_as_a_login_event(): void
    {
        User::factory()->create([
            'email' => 'wrong-password@example.com',
            'password' => 'password',
            'account_status' => 'active',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'wrong-password@example.com',
                'password' => 'not-the-password',
            ])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);
    }

    public function test_logout_is_recorded_in_the_audit_log(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $event = AuditLog::query()->where('action', 'auth.logout')->sole();

        $this->assertSame($user->id, $event->actor_user_id);
        $this->assertSame($user->email, $event->actor_email);
        $this->assertSame($user->id, $event->target_user_id);
    }
}
