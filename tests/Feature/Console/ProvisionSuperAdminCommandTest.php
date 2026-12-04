<?php

namespace Tests\Feature\Console;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProvisionSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ng-Passw0rd!';

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
    }

    public function test_provisions_the_first_super_admin(): void
    {
        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Root Admin')
            ->expectsQuestion('Email address', 'root@example.com')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsOutputToContain('Super Admin provisioned: root@example.com')
            ->assertSuccessful();

        $user = User::query()->where('email', 'root@example.com')->firstOrFail();
        $superAdminRole = Role::query()
            ->where('code', 'SUPER_ADMIN')
            ->where('scope', 'system')
            ->firstOrFail();

        $this->assertSame('Root Admin', $user->name);
        $this->assertSame($superAdminRole->id, $user->role_id);
        $this->assertSame('active', $user->account_status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->password_reset_required);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'super_admin.provisioned',
            'actor_user_id' => null,
            'target_user_id' => $user->id,
        ]);
    }

    public function test_refuses_when_a_super_admin_already_exists(): void
    {
        $superAdminRole = Role::query()
            ->where('code', 'SUPER_ADMIN')
            ->where('scope', 'system')
            ->firstOrFail();

        $existing = User::factory()->create(['role_id' => $superAdminRole->id]);

        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Second Root')
            ->expectsQuestion('Email address', 'second@example.com')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsOutputToContain('A Super Admin account already exists')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('role_id', $superAdminRole->id)->count());
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'super_admin.provisioned']);
        $this->assertNotNull($existing->fresh());
    }

    public function test_refuses_an_email_that_already_exists(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Root Admin')
            ->expectsQuestion('Email address', 'taken@example.com')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsOutputToContain('An account with that email already exists')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'taken@example.com')->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'super_admin.provisioned']);
    }

    public function test_rejects_a_password_that_violates_the_policy(): void
    {
        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Root Admin')
            ->expectsQuestion('Email address', 'root@example.com')
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->expectsOutputToContain('at least 12 characters')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'root@example.com']);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'super_admin.provisioned']);
    }

    public function test_rejects_a_mismatched_password_confirmation(): void
    {
        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Root Admin')
            ->expectsQuestion('Email address', 'root@example.com')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', 'Different-Passw0rd!')
            ->expectsOutputToContain('The password confirmation does not match.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'root@example.com']);
    }

    public function test_fails_when_the_canonical_super_admin_role_is_missing(): void
    {
        Role::query()
            ->where('code', 'SUPER_ADMIN')
            ->where('scope', 'system')
            ->delete();

        $this->artisan('super-admin:provision')
            ->expectsQuestion('Full name', 'Root Admin')
            ->expectsQuestion('Email address', 'root@example.com')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsOutputToContain('Run RoleSeeder')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'root@example.com']);
    }

    public function test_requires_name_when_running_non_interactively(): void
    {
        $this->artisan('super-admin:provision', [
            '--no-interaction' => true,
            '--email' => 'root@example.com',
            '--password-stdin' => true,
        ])
            ->expectsOutputToContain('The --name option is required')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'root@example.com']);
    }
}
