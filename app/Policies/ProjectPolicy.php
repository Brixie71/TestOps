<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;
use App\Services\Authorization\ProjectAccess;

/**
 * Per-project adapter over ProjectAccess: the policy answers Gate questions,
 * the rule table in ProjectAccess owns what each ability requires.
 */
class ProjectPolicy
{
    public function __construct(
        private readonly ProjectAccess $access,
        private readonly PermissionChecker $permissionChecker,
    ) {}

    /**
     * Super Admin has unrestricted project access.
     */
    public function before(User $user): ?bool
    {
        return $this->permissionChecker->isSuperAdmin($user) ? true : null;
    }

    public function view(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'view');
    }

    public function update(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'update');
    }

    /**
     * Project creation is a system-level act: no membership exists yet that
     * could carry a project-scoped permission. Only the Super Admin creates
     * projects (granted by the before() hook); everyone else is refused.
     */
    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'delete');
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'manageMembers');
    }

    public function assignRoles(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'assignRoles');
    }

    public function manageOwnership(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'manageOwnership');
    }

    public function viewTestCases(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'viewTestCases');
    }

    public function manageTestCases(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'manageTestCases');
    }

    public function viewTestRuns(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'viewTestRuns');
    }

    public function manageTestRuns(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'manageTestRuns');
    }

    public function viewDefects(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'viewDefects');
    }

    public function manageDefects(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'manageDefects');
    }
}
