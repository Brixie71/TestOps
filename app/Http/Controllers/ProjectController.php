<?php

namespace App\Http\Controllers;

use App\Actions\CreateProjectAction;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\ProjectAccess;
use App\Services\Reporting\TestReport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * Projects module: the directory, the project details page, and project
 * create/edit/delete.
 *
 * Authorization and visibility are backend-enforced: the policy is the
 * boundary for every action, and the directory is scoped per role in
 * index(). The $can flags passed to the view gate UI affordances ONLY —
 * the mutation actions and controllers still enforce every request.
 */
class ProjectController extends Controller
{
    /**
     * Rows per page offered by the projects directory.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    /**
     * Columns the directory can sort by. Description and status are excluded.
     *
     * @var array<int, string>
     */
    private const SORT_COLUMNS = ['name', 'owner'];

    public function __construct(
        private readonly ProjectAccess $access,
        private readonly CreateProjectAction $createProject,
        private readonly AuditLogger $auditLogger,
        private readonly TestReport $runReport,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');

        $requestedSort = $request->query('sort');
        $sort = in_array($requestedSort, self::SORT_COLUMNS, true)
            ? $requestedSort
            : null;

        $requestedDirection = $request->query('direction');
        $direction = in_array($requestedDirection, ['asc', 'desc'], true)
            ? $requestedDirection
            : null;

        $requestedPerPage = (int) $request->query('per_page', self::PER_PAGE_OPTIONS[0]);
        $perPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true)
            ? $requestedPerPage
            : self::PER_PAGE_OPTIONS[0];

        $visibility = $this->access->viewableProjects($request->user());

        // The status filter offers only the statuses that exist in the visible
        // scope, so a value that matches no project can never be applied.
        $statusOptions = (clone $visibility)
            ->reorder()
            ->select('projects.status')
            ->distinct()
            ->orderBy('projects.status')
            ->pluck('status');

        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) && $statusOptions->contains($requestedStatus)
            ? $requestedStatus
            : null;

        if ($sort === 'owner' && $direction !== null) {
            $visibility->orderBy(
                User::withTrashed()
                    ->select('name')
                    ->whereColumn('users.id', 'projects.owner_id')
                    ->limit(1),
                $direction
            )->orderBy('projects.name');
        } elseif ($sort === 'name' && $direction !== null) {
            $visibility->orderBy('projects.name', $direction);
        } else {
            // Default directory order, restored when a column menu selects
            // "Default" (the direction is omitted).
            $visibility->orderBy('projects.name');
        }

        $projects = $visibility
            // Soft-deleted owners stay resolvable: the directory must render
            // the amber "Deactivated" chip, never "No Admin Assigned".
            ->with(['owner' => fn ($q) => $q->withTrashed()])
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(code) LIKE ?', [$term]);
                });
            })
            ->when(
                $status !== null,
                fn (Builder $query) => $query->where('projects.status', $status)
            )
            ->orderBy('projects.id')
            ->paginate($perPage)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'search' => $search,
            'status' => $status,
            'statusOptions' => $statusOptions,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        // Normalize the code before the uniqueness check so `pay` and `PAY`
        // cannot both be created.
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('projects', 'code')],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $project = $this->createProject->execute($request->user(), [
            'name' => trim($validated['name']),
            'code' => $validated['code'],
            'description' => $this->normalizeText($validated['description'] ?? null),
        ]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project created.');
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('projects', 'code')->ignore($project->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = [
            'name' => $project->name,
            'code' => $project->code,
            'description' => $project->description,
        ];

        $project->update([
            'name' => trim($validated['name']),
            'code' => $validated['code'],
            'description' => $this->normalizeText($validated['description'] ?? null),
        ]);

        $this->auditLogger->log(
            $request->user(),
            null,
            'project.updated',
            $before,
            [
                'project_id' => $project->getKey(),
                'name' => $project->name,
                'code' => $project->code,
                'description' => $project->description,
            ],
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project updated.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $before = [
            'project_id' => $project->getKey(),
            'name' => $project->name,
            'code' => $project->code,
            'description' => $project->description,
            'status' => $project->status,
            'owner_id' => $project->owner_id,
            'owner_assignment_type' => $project->owner_assignment_type,
        ];

        try {
            // The Project model refuses deletion while testing data exists.
            $project->delete();
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->auditLogger->log(
            $request->user(),
            null,
            'project.deleted',
            $before,
            null,
        );

        return redirect()
            ->route('projects.index')
            ->with('status', 'Project deleted.');
    }

    public function show(Request $request, Project $project): View
    {
        // Policy is the authorization boundary: unauthorized authenticated
        // users abort(403); guests never reach this.
        Gate::authorize('view', $project);

        $project->load(['owner' => fn ($q) => $q->withTrashed()]);

        // Active membership display: the SoftDeletes global scope on the
        // related User model already excludes soft-deleted members.
        $members = $project->members()
            ->orderBy('users.name')
            ->paginate(15)
            ->withQueryString();

        // Keyed by id: the member table resolves its project role through
        // $member->pivot->role_id (no projectRole accessor exists).
        $projectRoles = Role::query()
            ->where('scope', 'project')
            ->orderBy('name')
            ->get();

        // Eligible add-member candidates mirror ProjectMembershipRules:
        // active, non-soft-deleted accounts that are not already members.
        $eligibleUsers = User::query()
            ->where('account_status', 'active')
            ->whereNotIn('id', function (QueryBuilder $query) use ($project): void {
                $query->select('user_id')->from('project_user')->where('project_id', $project->getKey());
            })
            ->orderBy('name')
            ->get();

        // Eligible ownership candidates mirror assertEligibleOwner():
        // active members holding the canonical PROJECT_ADMIN project role.
        $adminRole = $projectRoles->firstWhere('code', 'PROJECT_ADMIN');

        $eligibleOwners = $adminRole === null
            ? collect()
            : $project->members()
                ->where('users.account_status', 'active')
                ->wherePivot('role_id', $adminRole->getKey())
                ->orderBy('users.name')
                ->get();

        $ownerActive = ($owner = $project->owner) !== null && ! $owner->trashed();

        $can = [
            // Adding a member always assigns a project role, so the view
            // affordance requires BOTH abilities (mirrors the action gate).
            'add_member' => Gate::allows('manageMembers', $project) && Gate::allows('assignRoles', $project),
            'change_member_role' => Gate::allows('assignRoles', $project),
            'remove_member' => Gate::allows('manageMembers', $project),
            'assign_owner' => Gate::allows('manageOwnership', $project) && $project->owner_id === null,
            'transfer_owner' => Gate::allows('manageOwnership', $project) && $project->owner_id !== null,
            'unassign_owner' => Gate::allows('manageOwnership', $project) && $project->owner_id !== null,
            'change_assignment_type' => Gate::allows('manageOwnership', $project) && $ownerActive,
            'toggle_auto_assignment' => Gate::allows('manageOwnership', $project),
            'view_testing' => Gate::allows('viewTestCases', $project),
        ];

        // The cross-run report renders inside this page for run viewers; the
        // defect column is omitted (never zeroed) without the defect ability.
        $report = Gate::allows('viewTestRuns', $project)
            ? $this->runReport->forProject($project, Gate::allows('viewDefects', $project))
            : null;

        return view('projects.show', [
            'project' => $project,
            'members' => $members,
            'projectRoles' => $projectRoles,
            'eligibleUsers' => $eligibleUsers,
            'eligibleOwners' => $eligibleOwners,
            'can' => $can,
            'report' => $report,
        ]);
    }

    private function normalizeText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
