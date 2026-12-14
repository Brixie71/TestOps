<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Project mutation feature tests: creating, editing, and deleting a project.
 * Every request is authorized through the project policy; the browser form
 * is only the transport, never the boundary.
 */
class ProjectManagementHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();
    }

    // ------------------------------------------------------------------
    // Create
    // ------------------------------------------------------------------

    public function test_super_admin_can_open_the_create_project_form(): void
    {
        $this->actingAs($this->createSuperAdmin())
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('New project');
    }

    public function test_guests_are_redirected_to_login_from_the_create_project_form(): void
    {
        $this->get(route('projects.create'))
            ->assertRedirect(route('login'));
    }

    public function test_users_without_the_create_ability_cannot_open_the_create_project_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('projects.create'))
            ->assertForbidden();
    }

    public function test_super_admin_sees_the_new_project_action_in_the_directory(): void
    {
        $this->actingAs($this->createSuperAdmin())
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee(route('projects.create'), false);
    }

    public function test_super_admin_creates_a_project_and_becomes_its_owner(): void
    {
        $actor = $this->createSuperAdmin();

        $response = $this->actingAs($actor)->post(route('projects.store'), [
            'name' => 'Payments',
            'code' => 'pay',
            'description' => 'Billing flows.',
        ]);

        $project = Project::query()->where('code', 'PAY')->firstOrFail();

        $response
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Project created.');

        $this->assertSame('Payments', $project->name);
        $this->assertSame('Billing flows.', $project->description);
        $this->assertSame('active', $project->status);
        $this->assertSame($actor->id, $project->owner_id);
        $this->assertSame('permanent', $project->owner_assignment_type);

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $actor->id,
            'role_id' => $this->projectRole('PROJECT_ADMIN')->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project.created',
            'actor_user_id' => $actor->id,
        ]);
    }

    public function test_project_creation_rejects_a_duplicate_code(): void
    {
        Project::factory()->create(['code' => 'PAY']);

        $this->actingAs($this->createSuperAdmin())
            ->post(route('projects.store'), [
                'name' => 'Other',
                'code' => 'pay',
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Project::query()->where('code', 'PAY')->count());
    }

    public function test_project_creation_requires_a_name_and_code(): void
    {
        $this->actingAs($this->createSuperAdmin())
            ->post(route('projects.store'), [])
            ->assertSessionHasErrors(['name', 'code']);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_users_without_the_create_ability_cannot_create_projects(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projects.store'), [
                'name' => 'Unauthorized',
                'code' => 'NOPE',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 0);
    }

    // ------------------------------------------------------------------
    // Edit / update
    // ------------------------------------------------------------------

    public function test_super_admin_can_open_the_edit_project_form(): void
    {
        $project = Project::factory()->create(['name' => 'Payments']);

        $this->actingAs($this->createSuperAdmin())
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee('Edit project');
    }

    public function test_users_without_the_update_ability_cannot_open_the_edit_project_form(): void
    {
        $project = Project::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('projects.edit', $project))
            ->assertForbidden();
    }

    public function test_super_admin_updates_a_project(): void
    {
        $actor = $this->createSuperAdmin();
        $project = Project::factory()->create([
            'name' => 'Old name',
            'code' => 'OLD',
            'description' => 'Old description.',
        ]);

        $this->actingAs($actor)
            ->patch(route('projects.update', $project), [
                'name' => 'New name',
                'code' => 'new',
                'description' => 'New description.',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Project updated.');

        $project->refresh();

        $this->assertSame('New name', $project->name);
        $this->assertSame('NEW', $project->code);
        $this->assertSame('New description.', $project->description);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project.updated',
            'actor_user_id' => $actor->id,
        ]);
    }

    public function test_project_update_keeps_its_own_code_and_rejects_another_projects_code(): void
    {
        $project = Project::factory()->create(['code' => 'PAY']);
        $other = Project::factory()->create(['code' => 'SHOP']);

        $this->actingAs($this->createSuperAdmin())
            ->patch(route('projects.update', $project), [
                'name' => $project->name,
                'code' => 'pay',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->createSuperAdmin())
            ->patch(route('projects.update', $other), [
                'name' => $other->name,
                'code' => 'PAY',
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_users_without_the_update_ability_cannot_update_projects(): void
    {
        $project = Project::factory()->create(['name' => 'Untouched']);

        $this->actingAs(User::factory()->create())
            ->patch(route('projects.update', $project), [
                'name' => 'Hijacked',
                'code' => 'HACK',
            ])
            ->assertForbidden();

        $this->assertSame('Untouched', $project->fresh()->name);
    }

    // ------------------------------------------------------------------
    // Delete
    // ------------------------------------------------------------------

    public function test_super_admin_deletes_a_project_without_testing_data(): void
    {
        $actor = $this->createSuperAdmin();
        $project = Project::factory()->create();

        $this->actingAs($actor)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Project deleted.');

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'project.deleted',
            'actor_user_id' => $actor->id,
        ]);
    }

    public function test_project_deletion_is_blocked_while_testing_data_exists(): void
    {
        $project = Project::factory()->create();
        $project->testSuites()->create(['name' => 'Checkout']);

        $this->actingAs($this->createSuperAdmin())
            ->delete(route('projects.destroy', $project))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_users_without_the_delete_ability_cannot_delete_projects(): void
    {
        $project = Project::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    // ------------------------------------------------------------------
    // Helpers (same conventions as ProjectReadHttpTest)
    // ------------------------------------------------------------------

    private function createSuperAdmin(): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'SUPER_ADMIN', 'scope' => 'system'],
            ['name' => 'Super Admin'],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function projectRole(string $code): Role
    {
        return Role::query()->firstOrCreate(
            ['code' => $code, 'scope' => 'project'],
            [
                'name' => ucwords(str_replace(['.', '_'], ' ', $code)),
                'description' => 'Test helper project role.',
            ],
        );
    }
}
