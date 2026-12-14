<?php

namespace App\Services\Authorization;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Single source of truth for project access: the per-project verdict for each
 * project ability, and those same rules expressed as query constraints for
 * project lists.
 *
 * ProjectPolicy is the per-project adapter used by Gate. The projects directory
 * and every dashboard widget resolve their scope through the query adapter.
 * Both ask this module, so the role rules exist in exactly one place.
 */
class ProjectAccess
{
    /**
     * Ability rules.
     *
     * Modes:
     *  - `membership`: owner, or a member whose project role grants `role`.
     *    SYSTEM_ADMIN instead needs membership plus the `role` system grant.
     *  - `view`: cross-project system grants, else the `membership` rule.
     *  - `role-or-system`: the `system` grant (or `role` when no separate
     *    system code exists), or a member whose project role grants `role`.
     *    Ownership never qualifies.
     *  - `system-only`: the `role` system grant only; no project-scoped role
     *    can ever hold ownership-management authority.
     *  - `owner-role-or-system`: owner, project role grant, or `role` system
     *    grant. SYSTEM_ADMIN skips ownership and needs the grant.
     *  - `owner-or-role`: owner or project role grant. SYSTEM_ADMIN is
     *    read-only for the testing domain (approved B7) and never qualifies.
     *
     * @var array<string, array{mode: string, role: string, system?: string}>
     */
    private const RULES = [
        'view' => ['mode' => 'view', 'role' => 'projects.view'],
        'update' => ['mode' => 'membership', 'role' => 'projects.update'],
        'delete' => ['mode' => 'membership', 'role' => 'projects.delete'],
        'manageMembers' => ['mode' => 'role-or-system', 'role' => 'projects.manage-members'],
        'assignRoles' => [
            'mode' => 'role-or-system',
            'role' => 'projects.assign-roles',
            'system' => 'projects.manage-members',
        ],
        'manageOwnership' => ['mode' => 'system-only', 'role' => 'projects.manage-ownership'],
        'viewTestCases' => ['mode' => 'owner-role-or-system', 'role' => 'test_cases.view'],
        'manageTestCases' => ['mode' => 'owner-or-role', 'role' => 'test_cases.manage'],
        'viewTestRuns' => ['mode' => 'owner-role-or-system', 'role' => 'test_runs.view'],
        'manageTestRuns' => ['mode' => 'owner-or-role', 'role' => 'test_runs.manage'],
        'viewDefects' => ['mode' => 'owner-role-or-system', 'role' => 'defects.view'],
        'manageDefects' => ['mode' => 'owner-or-role', 'role' => 'defects.manage'],
    ];

    public function __construct(
        private readonly PermissionChecker $permissionChecker,
    ) {}

    /**
     * Whether the user holds the ability on one project.
     *
     * @throws InvalidArgumentException when the ability is not in the rule table
     */
    public function allows(User $user, Project $project, string $ability): bool
    {
        $rule = self::RULES[$ability] ?? throw new InvalidArgumentException(
            "Unknown project ability [{$ability}]."
        );

        if ($this->permissionChecker->isSuperAdmin($user)) {
            return true;
        }

        return match ($rule['mode']) {
            'view' => $this->canView($user, $project, $rule['role']),
            'membership' => $this->canPerform($user, $project, $rule['role']),
            'role-or-system' => $this->hasSystemGrant($user, $rule['system'] ?? $rule['role'])
                || $this->projectRoleGrants($user, $project, $rule['role']),
            'system-only' => $this->hasSystemGrant($user, $rule['role']),
            'owner-role-or-system' => $this->isSystemAdmin($user)
                ? $this->hasSystemGrant($user, $rule['role'])
                    || $this->projectRoleGrants($user, $project, $rule['role'])
                : $this->isOwner($user, $project)
                    || $this->projectRoleGrants($user, $project, $rule['role']),
            'owner-or-role' => ! $this->isSystemAdmin($user)
                && ($this->isOwner($user, $project)
                    || $this->projectRoleGrants($user, $project, $rule['role'])),
        };
    }

    /**
     * Projects the user may see, mirroring the `view` verdict.
     *
     * SUPER_ADMIN sees every project. A SYSTEM_ADMIN holding either
     * cross-project management permission (projects.manage-members or
     * projects.manage-ownership) sees every project. A SYSTEM_ADMIN without
     * those grants needs active membership plus the system-scope
     * projects.view permission; ownership alone never qualifies. Everyone
     * else sees owned projects or projects whose project-scoped role grants
     * projects.view.
     *
     * @return Builder<Project>
     */
    public function viewableProjects(User $user): Builder
    {
        $query = Project::query();

        if ($this->permissionChecker->isSuperAdmin($user)) {
            return $query;
        }

        if ($this->isSystemAdmin($user)) {
            if ($this->hasCrossProjectVisibility($user)) {
                return $query;
            }

            if (! $this->permissionChecker->allows($user, 'projects.view')) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('members', fn (Builder $members) => $members
                ->whereKey($user->getKey()));
        }

        return $query->where(function (Builder $query) use ($user): void {
            $query
                ->where('owner_id', $user->getKey())
                ->orWhereHas('members', fn (Builder $members) => $members
                    ->whereKey($user->getKey())
                    ->whereIn('project_user.role_id', $this->projectRoleIdsGranting('projects.view')));
        });
    }

    /**
     * IDs of projects where the user holds the given project-scoped ability.
     *
     * Mirrors the read abilities (viewTestCases, viewTestRuns, viewDefects),
     * which share the `owner-role-or-system` rule.
     *
     * @return Builder<Project>
     */
    public function projectIdsFor(User $user, string $permissionCode): Builder
    {
        $query = Project::query()->select('projects.id');

        if ($this->permissionChecker->isSuperAdmin($user)) {
            return $query;
        }

        if ($this->isSystemAdmin($user)) {
            // A system-scope grant covers every project; the project role
            // path still requires membership without a system grant.
            if ($this->permissionChecker->allows($user, $permissionCode)) {
                return $query;
            }

            return $query->whereHas('members', fn (Builder $members) => $members
                ->whereKey($user->getKey())
                ->whereIn('project_user.role_id', $this->projectRoleIdsGranting($permissionCode)));
        }

        return $query->where(function (Builder $query) use ($user, $permissionCode): void {
            $query
                ->where('owner_id', $user->getKey())
                ->orWhereHas('members', fn (Builder $members) => $members
                    ->whereKey($user->getKey())
                    ->whereIn('project_user.role_id', $this->projectRoleIdsGranting($permissionCode)));
        });
    }

    /**
     * The view verdict: a SYSTEM_ADMIN with a cross-project management grant
     * sees any project; otherwise this is the membership rule.
     */
    private function canView(User $user, Project $project, string $permissionCode): bool
    {
        if ($this->isSystemAdmin($user) && $this->hasCrossProjectVisibility($user)) {
            return true;
        }

        return $this->canPerform($user, $project, $permissionCode);
    }

    /**
     * Evaluate ownership, SYSTEM_ADMIN restrictions, and membership grants.
     */
    private function canPerform(User $user, Project $project, string $permissionCode): bool
    {
        // SYSTEM_ADMIN must have both the system permission and membership.
        // Ownership does not bypass these requirements.
        if ($this->isSystemAdmin($user)) {
            return $this->hasProjectAccess($user, $project, $permissionCode);
        }

        // Ordinary project owners can manage their own projects.
        if ($this->isOwner($user, $project)) {
            return true;
        }

        return $this->hasProjectAccess($user, $project, $permissionCode);
    }

    /**
     * Check project membership and the appropriate permission source.
     */
    private function hasProjectAccess(User $user, Project $project, string $permissionCode): bool
    {
        $membership = $this->membershipOf($user, $project);

        if ($membership === null) {
            return false;
        }

        if ($this->isSystemAdmin($user)) {
            return $this->permissionChecker->allows($user, $permissionCode);
        }

        return $this->roleGrants($membership, $permissionCode);
    }

    /**
     * Project-scoped grant: the acting user must be a project member whose
     * project-scoped role holds the permission.
     */
    private function projectRoleGrants(User $user, Project $project, string $permissionCode): bool
    {
        return $this->roleGrants($this->membershipOf($user, $project), $permissionCode);
    }

    private function roleGrants(?User $membership, string $permissionCode): bool
    {
        if ($membership === null) {
            return false;
        }

        $projectRole = Role::query()
            ->whereKey($membership->pivot->role_id)
            ->where('scope', 'project')
            ->first();

        return $projectRole !== null
            && $projectRole->permissions()
                ->where('code', $permissionCode)
                ->exists();
    }

    private function membershipOf(User $user, Project $project): ?User
    {
        return $project->members()
            ->whereKey($user->getKey())
            ->first();
    }

    /**
     * Cross-project directory visibility: a SYSTEM_ADMIN holding either
     * existing cross-project management permission.
     */
    private function hasCrossProjectVisibility(User $user): bool
    {
        return $this->hasSystemGrant($user, 'projects.manage-members')
            || $this->hasSystemGrant($user, 'projects.manage-ownership');
    }

    /**
     * System administrators hold the permission through their system-scope
     * role, independent of any project membership.
     */
    private function hasSystemGrant(User $user, string $permissionCode): bool
    {
        return $this->isSystemAdmin($user)
            && $this->permissionChecker->allows($user, $permissionCode);
    }

    /**
     * True only for a system-scope role with the SYSTEM_ADMIN code: the
     * scope/code pair is the boundary, so a project-scoped role can never
     * reach a system-level branch.
     */
    private function isSystemAdmin(User $user): bool
    {
        $role = $user->role;

        return $role !== null
            && $role->scope === 'system'
            && $role->code === 'SYSTEM_ADMIN';
    }

    private function isOwner(User $user, Project $project): bool
    {
        return (int) $project->owner_id === (int) $user->id;
    }

    /**
     * Project-scoped roles that grant the requested permission code.
     *
     * @return Builder<Role>
     */
    private function projectRoleIdsGranting(string $permissionCode): Builder
    {
        return Role::query()
            ->where('scope', 'project')
            ->whereHas('permissions', fn (Builder $permissions) => $permissions
                ->where('code', $permissionCode))
            ->select('id');
    }
}
