<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Create a project and make the acting user its owner.
 *
 * Creation is a system-level act: no membership exists yet that could carry
 * a project-scoped permission. The creator becomes the permanent owner and a
 * PROJECT_ADMIN member, which satisfies the ownership invariant that an
 * owner is an active member holding the canonical project administrator role.
 */
class CreateProjectAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string, code: string, description?: string|null}  $attributes
     */
    public function execute(User $actor, array $attributes): Project
    {
        return DB::transaction(function () use ($actor, $attributes): Project {
            $project = new Project;

            $project->forceFill([
                'owner_id' => $actor->getKey(),
                'owner_assignment_type' => 'permanent',
                'name' => $attributes['name'],
                'code' => $attributes['code'],
                'description' => $attributes['description'] ?? null,
                'status' => 'active',
            ])->save();

            $adminRole = Role::query()
                ->where('code', 'PROJECT_ADMIN')
                ->where('scope', 'project')
                ->first();

            if ($adminRole !== null) {
                $project->members()->attach($actor->getKey(), [
                    'role_id' => $adminRole->getKey(),
                ]);
            }

            $this->auditLogger->log(
                $actor,
                null,
                'project.created',
                null,
                [
                    'project_id' => $project->getKey(),
                    'name' => $project->name,
                    'code' => $project->code,
                    'status' => $project->status,
                    'owner_id' => $project->owner_id,
                    'owner_assignment_type' => $project->owner_assignment_type,
                ],
            );

            return $project;
        });
    }
}
