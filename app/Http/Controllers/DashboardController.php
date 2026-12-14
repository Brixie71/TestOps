<?php

namespace App\Http\Controllers;

use App\Models\Defect;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\User;
use App\Services\Authorization\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Read-only landing dashboard: scoped KPI cards and short lists.
 *
 * Every query is constrained through ProjectAccess - the same source as
 * the projects directory — so no widget can expose a project the user cannot
 * see. Ability-based widgets are omitted, not zeroed, when the user's
 * permissions cover no project.
 */
class DashboardController extends Controller
{
    /**
     * Number of days the recorded-results metric covers.
     */
    private const RESULTS_WINDOW_DAYS = 7;

    /**
     * Rows shown in each dashboard list.
     */
    private const LIST_LIMIT = 5;

    private const PROJECT_LIMIT = 8;

    /**
     * Rows shown when a chart drill-down filters a list.
     */
    private const DRILLDOWN_LIMIT = 100;

    public function __construct(
        private readonly ProjectAccess $access,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        // Deep-link filters behind the charts. Unknown values are ignored so a
        // hand-edited URL never widens a scope or breaks the page.
        $day = $this->filteredDay($request->query('day'));
        $status = $this->filteredResultStatus($request->query('status'));
        $severity = $this->filteredSeverity($request->query('severity'));

        $totals = $this->totals($user);

        $metrics = [
            [
                'label' => 'Projects',
                'value' => $totals['projects'],
                'description' => 'Projects you can access',
            ],
        ];

        if ($totals['run_projects'] > 0) {
            $metrics[] = [
                'label' => 'Open runs',
                'value' => $totals['open_runs'],
                'description' => 'Runs in progress',
            ];
            $metrics[] = [
                'label' => 'Results (7 days)',
                'value' => $totals['results'],
                'description' => 'Outcomes recorded this week',
            ];
        }

        if ($totals['defect_projects'] > 0) {
            $metrics[] = [
                'label' => 'Open defects',
                'value' => $totals['open_defects'],
                'description' => 'Open or in progress',
            ];
        }

        // Charts reuse the same scopes as the totals: an ability-based chart is
        // omitted, not zeroed, when the user's permissions cover no project.
        $resultsTrend = $totals['run_projects'] > 0 ? $this->resultsTrend($user) : [];
        $defectsBySeverity = $totals['defect_projects'] > 0 ? $this->defectsBySeverity($user) : [];

        $projects = $this->projects($user);
        $projectIds = $projects->pluck('id')->all();

        return view('dashboard.index', [
            'metrics' => $metrics,
            'projects' => $projects,
            'openRuns' => $this->openRuns($user),
            'openDefects' => $this->openDefects($user, $severity),
            'resultsTrend' => $resultsTrend,
            'defectsBySeverity' => $defectsBySeverity,
            'selectedDay' => $day,
            'selectedStatus' => $status,
            'selectedSeverity' => $severity,
            'dayResults' => $day === null ? collect() : $this->dayResults($user, $day, $status),
            'dashboardUrl' => route('dashboard'),
            'showRuns' => $totals['run_projects'] > 0,
            'showDefects' => $totals['defect_projects'] > 0,
            // Per-row testing columns are omitted for projects outside the
            // matching ability, so a visible project never shows counts the
            // user is not allowed to see.
            'runScopedProjectIds' => $projectIds === []
                ? []
                : $this->access->projectIdsFor($user, 'test_runs.view')
                    ->whereIn('id', $projectIds)
                    ->pluck('id')
                    ->all(),
            'defectScopedProjectIds' => $projectIds === []
                ? []
                : $this->access->projectIdsFor($user, 'defects.view')
                    ->whereIn('id', $projectIds)
                    ->pluck('id')
                    ->all(),
        ]);
    }

    /**
     * Every dashboard total in one round trip, so the page's query count stays
     * fixed regardless of how many projects the user can see.
     *
     * @return array{projects: int, run_projects: int, open_runs: int, results: int, defect_projects: int, open_defects: int}
     */
    private function totals(User $user): array
    {
        $runScope = fn (): Builder => $this->access->projectIdsFor($user, 'test_runs.view');
        $defectScope = fn (): Builder => $this->access->projectIdsFor($user, 'defects.view');

        $row = Project::query()
            ->selectSub(
                $this->access->viewableProjects($user)->selectRaw('count(*)')->toBase(),
                'projects_total',
            )
            ->selectSub($this->countProjects($runScope()), 'run_projects_total')
            ->selectSub(
                TestRun::query()
                    ->selectRaw('count(*)')
                    ->whereIn('project_id', $runScope())
                    ->where('status', TestRun::STATUS_OPEN)
                    ->toBase(),
                'open_runs_total',
            )
            ->selectSub(
                TestResult::query()
                    ->selectRaw('count(*)')
                    ->where('recorded_at', '>=', now()->subDays(self::RESULTS_WINDOW_DAYS))
                    ->whereHas('runCase.run', fn (Builder $run) => $run
                        ->whereIn('project_id', $runScope()))
                    ->toBase(),
                'results_total',
            )
            ->selectSub($this->countProjects($defectScope()), 'defect_projects_total')
            ->selectSub(
                Defect::query()
                    ->selectRaw('count(*)')
                    ->whereIn('project_id', $defectScope())
                    ->whereIn('status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS])
                    ->toBase(),
                'open_defects_total',
            )
            ->limit(1)
            ->first();

        // No projects at all means the driving row is absent; every total is 0.
        if ($row === null) {
            return [
                'projects' => 0,
                'run_projects' => 0,
                'open_runs' => 0,
                'results' => 0,
                'defect_projects' => 0,
                'open_defects' => 0,
            ];
        }

        return [
            'projects' => (int) $row->projects_total,
            'run_projects' => (int) $row->run_projects_total,
            'open_runs' => (int) $row->open_runs_total,
            'results' => (int) $row->results_total,
            'defect_projects' => (int) $row->defect_projects_total,
            'open_defects' => (int) $row->open_defects_total,
        ];
    }

    /**
     * Recorded outcomes per day for the rolling seven-day window, scoped to the
     * run ability. Days without results stay in the series as zeroes so the
     * chart always shows a continuous week.
     *
     * @return list<array{date: string, label: string, passed: int, failed: int, blocked: int, skipped: int}>
     */
    private function resultsTrend(User $user): array
    {
        $start = now()->subDays(self::RESULTS_WINDOW_DAYS - 1)->startOfDay();
        $statuses = [
            TestResult::STATUS_PASSED,
            TestResult::STATUS_FAILED,
            TestResult::STATUS_BLOCKED,
            TestResult::STATUS_SKIPPED,
        ];

        $counts = TestResult::query()
            ->selectRaw('DATE(recorded_at) as day, status, COUNT(*) as total')
            ->where('recorded_at', '>=', $start)
            ->whereIn('status', $statuses)
            ->whereHas('runCase.run', fn (Builder $run) => $run
                ->whereIn('project_id', $this->access->projectIdsFor($user, 'test_runs.view')))
            ->groupByRaw('DATE(recorded_at), status')
            ->get()
            ->groupBy('day');

        $trend = [];

        for ($offset = 0; $offset < self::RESULTS_WINDOW_DAYS; $offset++) {
            $day = $start->copy()->addDays($offset);
            $countsForDay = $counts->get($day->toDateString(), collect())->pluck('total', 'status');

            $trend[] = [
                'date' => $day->toDateString(),
                'label' => $day->format('M j'),
                'passed' => (int) ($countsForDay[TestResult::STATUS_PASSED] ?? 0),
                'failed' => (int) ($countsForDay[TestResult::STATUS_FAILED] ?? 0),
                'blocked' => (int) ($countsForDay[TestResult::STATUS_BLOCKED] ?? 0),
                'skipped' => (int) ($countsForDay[TestResult::STATUS_SKIPPED] ?? 0),
            ];
        }

        return $trend;
    }

    /**
     * Unresolved defects grouped by severity, scoped to the defect ability.
     * Every severity stays in the series so the bars keep a stable order.
     *
     * @return list<array{severity: string, label: string, count: int}>
     */
    private function defectsBySeverity(User $user): array
    {
        $counts = Defect::query()
            ->selectRaw('severity, COUNT(*) as total')
            ->whereIn('project_id', $this->access->projectIdsFor($user, 'defects.view'))
            ->whereIn('status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS])
            ->groupBy('severity')
            ->get()
            ->pluck('total', 'severity');

        $rows = [];

        foreach ([
            Defect::SEVERITY_BLOCKER,
            Defect::SEVERITY_CRITICAL,
            Defect::SEVERITY_MAJOR,
            Defect::SEVERITY_MINOR,
            Defect::SEVERITY_TRIVIAL,
        ] as $severity) {
            $rows[] = [
                'severity' => $severity,
                'label' => ucfirst($severity),
                'count' => (int) ($counts[$severity] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Count the projects matched by a scoped project-id builder as a scalar
     * subselect. The project-id builder already selects a column, so it cannot
     * be reused with selectRaw directly.
     *
     * @param  Builder<Project>  $projectIds
     */
    private function countProjects(Builder $projectIds): \Illuminate\Database\Query\Builder
    {
        return Project::query()
            ->selectRaw('count(*)')
            ->whereIn('projects.id', $projectIds)
            ->toBase();
    }

    /**
     * @return Collection<int, Project>
     */
    private function projects(User $user): Collection
    {
        return $this->access->viewableProjects($user)
            ->select('projects.*')
            ->withCount([
                'testRuns as open_runs_count' => fn (Builder $query) => $query
                    ->where('status', TestRun::STATUS_OPEN),
                'defects as unresolved_defects_count' => fn (Builder $query) => $query
                    ->whereIn('status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS]),
            ])
            ->orderByDesc('unresolved_defects_count')
            ->orderBy('name')
            ->limit(self::PROJECT_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, TestRun>
     */
    private function openRuns(User $user): Collection
    {
        return TestRun::query()
            ->select([
                'test_runs.id',
                'test_runs.project_id',
                'test_runs.name',
                'test_runs.sequence',
                'test_runs.started_at',
                'test_runs.created_by',
                'projects.name as project_name',
                'users.name as author_name',
            ])
            ->join('projects', 'projects.id', '=', 'test_runs.project_id')
            ->leftJoin('users', 'users.id', '=', 'test_runs.created_by')
            ->whereIn('test_runs.project_id', $this->access->projectIdsFor($user, 'test_runs.view'))
            ->where('test_runs.status', TestRun::STATUS_OPEN)
            ->orderByDesc('test_runs.started_at')
            ->orderByDesc('test_runs.id')
            ->withCount([
                'cases as cases_count',
                'cases as recorded_count' => fn (Builder $query) => $query->whereHas('result'),
            ])
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, Defect>
     */
    private function openDefects(User $user, ?string $severity = null): Collection
    {
        return Defect::query()
            ->select(['defects.*', 'projects.name as project_name'])
            ->join('projects', 'projects.id', '=', 'defects.project_id')
            ->whereIn('defects.project_id', $this->access->projectIdsFor($user, 'defects.view'))
            ->whereIn('defects.status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS])
            ->when($severity !== null, fn (Builder $query) => $query->where('defects.severity', $severity))
            ->orderByRaw(
                "case defects.severity
                    when 'blocker' then 0
                    when 'critical' then 1
                    when 'major' then 2
                    when 'minor' then 3
                    else 4
                end"
            )
            ->orderByDesc('defects.created_at')
            ->limit($severity === null ? self::LIST_LIMIT : self::DRILLDOWN_LIMIT)
            ->get();
    }

    /**
     * The concrete results behind one day of the results chart, scoped to the
     * run ability like the chart itself.
     *
     * @return Collection<int, TestResult>
     */
    private function dayResults(User $user, string $day, ?string $status): Collection
    {
        return TestResult::query()
            ->with(['runCase.testCase', 'runCase.run.project'])
            ->whereDate('recorded_at', $day)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->whereHas('runCase.run', fn (Builder $run) => $run
                ->whereIn('project_id', $this->access->projectIdsFor($user, 'test_runs.view')))
            ->orderByDesc('recorded_at')
            ->limit(self::DRILLDOWN_LIMIT)
            ->get();
    }

    /**
     * A dashboard query parameter is only accepted when it is a real calendar
     * date in Y-m-d form.
     */
    private function filteredDay(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $day !== false && $day->format('Y-m-d') === $value ? $value : null;
    }

    private function filteredResultStatus(mixed $value): ?string
    {
        return is_string($value) && in_array($value, TestResult::STATUSES, true) ? $value : null;
    }

    private function filteredSeverity(mixed $value): ?string
    {
        return is_string($value) && in_array($value, Defect::SEVERITIES, true) ? $value : null;
    }
}
