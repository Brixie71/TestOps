<?php

namespace Tests\Feature\Services\Authorization;

use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\ProjectAccess;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ALL_ABILITIES = [
        'view',
        'update',
        'delete',
        'manageMembers',
        'assignRoles',
        'manageOwnership',
        'viewTestCases',
        'manageTestCases',
        'viewTestRuns',
        'manageTestRuns',
        'viewDefects',
        'manageDefects',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();
    }

    public function test_super_admin_holds_every_project_ability(): void
    {
        $project = Project::factory()->create();
        $superAdmin = $this->userWithSystemRole('SUPER_ADMIN');

        $this->assertAbilities($superAdmin, $project, array_fill_keys(self::ALL_ABILITIES, true));
    }

    public function test_owner_holds_project_and_testing_abilities_but_not_membership_management(): void
    {
        $project = Project::factory()->create();

        $this->assertAbilities($project->owner, $project, [
            'view' => true,
            'update' => true,
            'delete' => true,
            'manageMembers' => false,
            'assignRoles' => false,
            'manageOwnership' => false,
            'viewTestCases' => true,
            'manageTestCases' => true,
            'viewTestRuns' => true,
            'manageTestRuns' => true,
            'viewDefects' => true,
            'manageDefects' => true,
        ]);
    }

    public function test_project_admin_member_holds_membership_and_testing_abilities_but_not_ownership(): void
    {
        $project = Project::factory()->create();
        $member = User::factory()->create();
        $this->joinProject($project, $member, 'PROJECT_ADMIN');

        $this->assertAbilities($member, $project, [
            'view' => true,
            'update' => true,
            'delete' => true,
            'manageMembers' => true,
            'assignRoles' => true,
            'manageOwnership' => false,
            'viewTestCases' => true,
            'manageTestCases' => true,
            'viewTestRuns' => true,
            'manageTestRuns' => true,
            'viewDefects' => true,
            'manageDefects' => true,
        ]);
    }

    public function test_member_with_a_custom_read_role_holds_only_that_ability(): void
    {
        $project = Project::factory()->create();
        $member = User::factory()->create();
        $role = $this->createProjectRole('RUN_VIEWER', ['test_runs.view']);
        $this->joinProjectWithRole($project, $member, $role);

        $expected = array_fill_keys(self::ALL_ABILITIES, false);
        $expected['viewTestRuns'] = true;

        $this->assertAbilities($member, $project, $expected);
    }

    public function test_system_admin_with_default_grants_holds_cross_project_read_and_membership_abilities(): void
    {
        $project = Project::factory()->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');

        $this->assertAbilities($systemAdmin, $project, [
            'view' => true,
            'update' => false,
            'delete' => false,
            'manageMembers' => true,
            'assignRoles' => true,
            'manageOwnership' => true,
            'viewTestCases' => true,
            'manageTestCases' => false,
            'viewTestRuns' => true,
            'manageTestRuns' => false,
            'viewDefects' => true,
            'manageDefects' => false,
        ]);
    }

    public function test_system_admin_needs_membership_and_a_system_grant_to_update_a_project(): void
    {
        $project = Project::factory()->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');
        $this->restrictSystemAdmin($systemAdmin);
        $this->joinProject($project, $systemAdmin, 'PROJECT_ADMIN');

        $this->assertFalse($this->access()->allows($systemAdmin, $project, 'update'));

        $this->grantSystemPermission($systemAdmin, 'projects.update');

        $this->assertTrue($this->access()->allows($systemAdmin, $project, 'update'));
    }

    public function test_system_admin_ownership_does_not_grant_view_without_a_grant(): void
    {
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');
        $project = Project::factory()->create(['owner_id' => $systemAdmin->id]);
        $this->restrictSystemAdmin($systemAdmin);

        $this->assertFalse($this->access()->allows($systemAdmin, $project, 'view'));
    }

    public function test_only_a_system_admin_holds_ownership_management(): void
    {
        $project = Project::factory()->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');
        $member = User::factory()->create();
        $this->joinProject($project, $member, 'PROJECT_ADMIN');

        $this->assertTrue($this->access()->allows($systemAdmin, $project, 'manageOwnership'));
        $this->assertFalse($this->access()->allows($member, $project, 'manageOwnership'));
        $this->assertFalse($this->access()->allows($project->owner, $project, 'manageOwnership'));
    }

    public function test_viewable_projects_matches_the_view_verdict(): void
    {
        $owned = Project::factory()->create();
        $member = User::factory()->create();
        $this->joinProject($owned, $member, 'PROJECT_ADMIN');
        Project::factory()->create();

        $ids = $this->access()->viewableProjects($member)->pluck('id')->all();

        $this->assertSame([$owned->id], $ids);
        $this->assertTrue($this->access()->allows($member, $owned, 'view'));
    }

    public function test_project_ids_for_matches_the_testing_verdict(): void
    {
        $visible = Project::factory()->create();
        $hidden = Project::factory()->create();
        $member = User::factory()->create();
        $role = $this->createProjectRole('RUN_VIEWER', ['test_runs.view']);
        $this->joinProjectWithRole($visible, $member, $role);

        $ids = $this->access()->projectIdsFor($member, 'test_runs.view')->pluck('id')->all();

        $this->assertSame([$visible->id], $ids);
        $this->assertTrue($this->access()->allows($member, $visible, 'viewTestRuns'));
        $this->assertFalse($this->access()->allows($member, $hidden, 'viewTestRuns'));
    }

    public function test_viewable_projects_returns_every_project_for_a_system_admin_with_management_grants(): void
    {
        Project::factory()->count(2)->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');

        $this->assertCount(2, $this->access()->viewableProjects($systemAdmin)->get());
    }

    public function test_a_user_without_membership_or_ownership_sees_no_projects(): void
    {
        Project::factory()->count(2)->create();
        $user = User::factory()->create();

        $this->assertCount(0, $this->access()->viewableProjects($user)->get());
    }

    public function test_project_ids_for_returns_every_project_for_a_system_admin_with_a_system_grant(): void
    {
        Project::factory()->count(2)->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');

        $this->assertCount(2, $this->access()->projectIdsFor($systemAdmin, 'test_runs.view')->get());
    }

    public function test_a_restricted_system_admin_needs_membership_with_the_project_role(): void
    {
        $memberProject = Project::factory()->create();
        $otherProject = Project::factory()->create();
        $systemAdmin = $this->userWithSystemRole('SYSTEM_ADMIN');
        $this->restrictSystemAdmin($systemAdmin);
        $this->joinProject($memberProject, $systemAdmin, 'PROJECT_ADMIN');

        $this->assertSame(
            [$memberProject->id],
            $this->access()->projectIdsFor($systemAdmin, 'test_runs.view')->pluck('id')->all(),
        );
        $this->assertTrue($this->access()->allows($systemAdmin, $memberProject, 'viewTestRuns'));
        $this->assertFalse($this->access()->allows($systemAdmin, $otherProject, 'viewTestRuns'));
    }

    public function test_an_unknown_ability_is_rejected(): void
    {
        $project = Project::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        $this->access()->allows($project->owner, $project, 'restore');
    }

    /**
     * @param  array<string, bool>  $expected
     */
    private function assertAbilities(User $user, Project $project, array $expected): void
    {
        foreach ($expected as $ability => $allowed) {
            $this->assertSame(
                $allowed,
                $this->access()->allows($user, $project, $ability),
                "Unexpected verdict for {$ability}.",
            );
        }
    }

    private function access(): ProjectAccess
    {
        return app(ProjectAccess::class);
    }

    private function userWithSystemRole(string $code): User
    {
        $role = Role::query()
            ->where('code', $code)
            ->where('scope', 'system')
            ->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function restrictSystemAdmin(User $user): void
    {
        $user->role->permissions()->detach();
    }

    private function grantSystemPermission(User $user, string $permissionCode): void
    {
        $permissionId = Permission::query()->where('code', $permissionCode)->value('id');

        $user->role->permissions()->syncWithoutDetaching([$permissionId]);
    }

    private function joinProject(Project $project, User $member, string $roleCode): void
    {
        $this->joinProjectWithRole($project, $member, $this->projectRole($roleCode));
    }

    private function joinProjectWithRole(Project $project, User $member, Role $role): void
    {
        $project->members()->attach($member->id, ['role_id' => $role->id]);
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

    /**
     * @param  array<int, string>  $permissionCodes
     */
    private function createProjectRole(string $code, array $permissionCodes): Role
    {
        $role = $this->projectRole($code);

        $role->permissions()->sync(
            Permission::query()->whereIn('code', $permissionCodes)->pluck('id')->all(),
        );

        return $role;
    }
}
