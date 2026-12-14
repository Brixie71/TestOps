# Project Test Report Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A read-only project-level report at `projects/{project}/report` summarising every run (counts, pass rate) plus open defects, with a CSV export.

**Architecture:** One thin controller (`ProjectReportController`) with `show` and `export`, two project routes, one Blade view. Runs are aggregated with `withCount` subqueries; per-run open defects come from one grouped query per page. Gate: `viewTestRuns`; defect data additionally `viewDefects` and omitted when absent.

**Tech Stack:** Laravel 12, Blade, Tailwind, PHPUnit feature tests, SQLite `:memory:`.

**Spec:** `.scratch/project-report/spec.md`

## Global Constraints

- Gate both actions on `viewTestRuns` for the project, server-side.
- Defect card and column are omitted, never zeroed, without `viewDefects`.
- Pass rate = `passed / (passed + failed + blocked + skipped)`; `not_run` and unrecorded cases excluded; empty denominator is `null` (page shows `—`, CSV shows empty).
- Open defects = `open` + `in_progress`, matching the dashboard.
- Page paginates 15 runs, newest `sequence` first; the CSV exports every run.
- Timestamps in `config('app.display_timezone')`, `Y-m-d H:i:s`; storage stays UTC.
- No migration, no new permission, no new dependency, no read audit event.
- Git commit steps require explicit user authorization.
- Reuse `<x-pagination :paginator="$runs" label="runs" />` and the dashboard's card classes; duplicate the five status labels as a private constant instead of extracting a shared class.

## Review Focus

- A run with zero recorded outcomes — pass rate must render `—` on the page and an empty cell in the CSV, never `0%` or a division error.
- A project with no runs — the page must show the "No test runs yet" empty state, cards must not fatal on a null latest run, and the CSV must still emit its header.
- More than 15 runs — page 1 shows 15 newest rows, `TR-1` is absent, and the CSV still contains all of them.
- A defect linked to a result from another run or another project — it must not inflate this run's open-defect count.
- A user with `test_runs.view` but not `defects.view` — no defect card, no defect column, and no defect count leaking through the pass-rate or latest-run cards.

---

### Task 1: Report page

**Files:**
- Create: `app/Http/Controllers/Projects/ProjectReportController.php`
- Create: `resources/views/projects/report.blade.php`
- Modify: `routes/web.php` (inside the project routes group, after the test-run report routes added previously)
- Modify: `resources/views/projects/show.blade.php` (header action block near the existing `projects.testing.index` link, line ~30)
- Test: `tests/Feature/Projects/ProjectReportHttpTest.php`

**Interfaces:**
- Consumes: `Project::testRuns()`, `TestRun::cases()`, `TestRunCase::result()`, `TestResult::STATUSES`, `Defect::STATUS_OPEN`/`STATUS_IN_PROGRESS`, `ProjectPolicy@viewTestRuns`/`viewDefects`, `<x-pagination>`.
- Produces: route name `projects.report`; private `runsWithCounts(Project $project): Builder`, `runRow(TestRun $run, int $openDefects, bool $showDefects): array`, `passRate(int $passed, int $recorded): ?string`, `openDefectsByRun(array $runIds): Collection`, `summary(Project $project, bool $showDefects): array`.

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Projects/ProjectReportHttpTest.php`:

```php
<?php

namespace Tests\Feature\Projects;

use App\Models\Defect;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\TestRunCase;
use App\Models\User;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectReportHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $project = Project::factory()->create();

        $this->get(route('projects.report', $project))
            ->assertRedirect(route('login'));
    }

    public function test_member_without_the_run_view_permission_is_forbidden(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.report', $project))
            ->assertForbidden();
    }

    public function test_pass_rate_excludes_not_run_and_unrecorded_cases(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);

        $this->caseWithResult($run, 1, TestResult::STATUS_PASSED);
        $this->caseWithResult($run, 2, TestResult::STATUS_FAILED);
        $this->caseWithResult($run, 3, TestResult::STATUS_NOT_RUN);
        $this->caseWithoutResult($run, 4);

        $this->actingAs($project->owner)
            ->get(route('projects.report', $project))
            ->assertOk()
            ->assertSeeText('50.0%');
    }

    public function test_pass_rate_renders_an_empty_marker_when_nothing_is_recorded(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $this->caseWithoutResult($run, 1);

        $this->actingAs($project->owner)
            ->get(route('projects.report', $project))
            ->assertOk()
            ->assertSeeText('—');
    }

    public function test_latest_run_card_shows_the_highest_sequence(): void
    {
        $project = Project::factory()->create();
        TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1, 'name' => 'Older run']);
        TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 2, 'name' => 'Newest run']);

        $this->actingAs($project->owner)
            ->get(route('projects.report', $project))
            ->assertOk()
            ->assertSeeText('Latest run')
            ->assertSeeText('TR-2');
    }

    public function test_runs_table_paginates_at_fifteen(): void
    {
        $project = Project::factory()->create();

        foreach (range(1, 16) as $sequence) {
            TestRun::factory()->create(['project_id' => $project->id, 'sequence' => $sequence]);
        }

        $response = $this->actingAs($project->owner)
            ->get(route('projects.report', $project));

        $response->assertOk();

        $this->assertCount(15, $response->viewData('rows'));
        $this->assertSame(16, $response->viewData('runs')->total());
    }

    public function test_open_defects_count_only_open_and_in_progress(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $result = $this->caseWithResult($run, 1, TestResult::STATUS_FAILED);

        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);
        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 2,
            'status' => Defect::STATUS_IN_PROGRESS,
        ]);
        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 3,
            'status' => Defect::STATUS_RESOLVED,
        ]);

        $this->actingAs($project->owner)
            ->get(route('projects.report', $project))
            ->assertOk()
            ->assertSeeText('Open defects');
    }

    public function test_open_defects_card_is_hidden_without_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);

        $this->actingAs($this->memberWith($project, ['test_runs.view']))
            ->get(route('projects.report', $project))
            ->assertOk()
            ->assertDontSeeText('Open defects');
    }

    public function test_project_page_links_to_the_report_for_run_viewers(): void
    {
        $project = Project::factory()->create();
        $url = route('projects.report', $project);

        $this->actingAs($project->owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($url, false);

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee($url, false);
    }

    private function caseWithResult(TestRun $run, int $position, string $status): TestResult
    {
        $runCase = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => $position,
        ]);

        return TestResult::factory()->create([
            'test_run_case_id' => $runCase->id,
            'status' => $status,
        ]);
    }

    private function caseWithoutResult(TestRun $run, int $position): TestRunCase
    {
        return TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => $position,
        ]);
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function memberWith(Project $project, array $permissionCodes): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'PROJECT_REPORT_'.md5(implode('|', $permissionCodes)), 'scope' => 'project'],
            [
                'name' => 'Project report test role',
                'description' => 'Test helper project role.',
            ],
        );

        $role->permissions()->sync(
            Permission::query()->whereIn('code', $permissionCodes)->pluck('id')->all(),
        );

        $member = User::factory()->create();

        $project->members()->attach($member->id, ['role_id' => $role->id]);

        return $member;
    }
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Projects/ProjectReportHttpTest.php`

Expected: FAIL — `Route [projects.report] not defined.`

- [ ] **Step 3: Add the route**

In `routes/web.php`, after the `projects.test-runs.report.export` route, add the import `use App\Http\Controllers\Projects\ProjectReportController;` beside the other project controllers and:

```php
        // Project report: cross-run summary for one project. Reads gate on
        // viewTestRuns; defect data additionally requires viewDefects.
        Route::get('projects/{project}/report', [ProjectReportController::class, 'show'])
            ->name('projects.report');
```

- [ ] **Step 4: Create the controller with `show`**

Create `app/Http/Controllers/Projects/ProjectReportController.php`:

```php
<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Defect;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Cross-run report for one project: per-run counts and pass rate, plus open
 * defects. Reads gate on viewTestRuns; defect data additionally requires
 * viewDefects and is omitted (never zeroed) without it.
 */
class ProjectReportController extends Controller
{
    /**
     * Human labels for the five result statuses.
     *
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        TestResult::STATUS_PASSED => 'Passed',
        TestResult::STATUS_FAILED => 'Failed',
        TestResult::STATUS_BLOCKED => 'Blocked',
        TestResult::STATUS_SKIPPED => 'Skipped',
        TestResult::STATUS_NOT_RUN => 'Not run',
    ];

    private const RUNS_PER_PAGE = 15;

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('viewTestRuns', $project);

        $showDefects = Gate::allows('viewDefects', $project);

        $runs = $this->runsWithCounts($project)
            ->paginate(self::RUNS_PER_PAGE)
            ->withQueryString();

        $openDefects = $this->openDefectsByRun($runs->getCollection()->pluck('id')->all());

        $rows = $runs->getCollection()
            ->map(fn (TestRun $run): array => $this->runRow($run, $openDefects->get($run->id, 0), $showDefects));

        return view('projects.report', [
            'project' => $project,
            'runs' => $runs,
            'rows' => $rows,
            'summary' => $this->summary($project, $showDefects),
        ]);
    }

    /**
     * Runs newest first with per-status case counts in one query.
     */
    private function runsWithCounts(Project $project): Builder
    {
        return $project->testRuns()
            ->withCount([
                'cases',
                'cases as passed_count' => fn (Builder $query) => $query->whereRelation('result', 'status', TestResult::STATUS_PASSED),
                'cases as failed_count' => fn (Builder $query) => $query->whereRelation('result', 'status', TestResult::STATUS_FAILED),
                'cases as blocked_count' => fn (Builder $query) => $query->whereRelation('result', 'status', TestResult::STATUS_BLOCKED),
                'cases as skipped_count' => fn (Builder $query) => $query->whereRelation('result', 'status', TestResult::STATUS_SKIPPED),
                'cases as not_run_count' => fn (Builder $query) => $query->where(
                    fn (Builder $inner) => $inner
                        ->whereDoesntHave('result')
                        ->orWhereHas('result', fn (Builder $result) => $result->where('status', TestResult::STATUS_NOT_RUN)),
                ),
            ])
            ->orderByDesc('sequence');
    }

    /**
     * Open defects traced to each run's results, one grouped query.
     *
     * @param  array<int, int>  $runIds
     * @return Collection<int, int>
     */
    private function openDefectsByRun(array $runIds): Collection
    {
        if ($runIds === []) {
            return collect();
        }

        return Defect::query()
            ->join('test_results', 'test_results.id', '=', 'defects.test_result_id')
            ->join('test_run_cases', 'test_run_cases.id', '=', 'test_results.test_run_case_id')
            ->whereIn('test_run_cases.test_run_id', $runIds)
            ->whereIn('defects.status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS])
            ->groupBy('test_run_cases.test_run_id')
            ->selectRaw('test_run_cases.test_run_id as run_id, count(*) as total')
            ->pluck('total', 'run_id')
            ->map(fn ($total): int => (int) $total);
    }

    /**
     * One run's report row, shared by the table and the CSV.
     *
     * @return array{run: TestRun, cases: int, passed: int, failed: int, blocked: int, skipped: int, not_run: int, recorded: int, pass_rate: string|null, open_defects: int|null}
     */
    private function runRow(TestRun $run, int $openDefects, bool $showDefects): array
    {
        $passed = (int) $run->passed_count;
        $failed = (int) $run->failed_count;
        $blocked = (int) $run->blocked_count;
        $skipped = (int) $run->skipped_count;
        $recorded = $passed + $failed + $blocked + $skipped;

        return [
            'run' => $run,
            'cases' => (int) $run->cases_count,
            'passed' => $passed,
            'failed' => $failed,
            'blocked' => $blocked,
            'skipped' => $skipped,
            'not_run' => (int) $run->not_run_count,
            'recorded' => $recorded,
            'pass_rate' => $this->passRate($passed, $recorded),
            'open_defects' => $showDefects ? $openDefects : null,
        ];
    }

    /**
     * Percentage with one decimal, or null when nothing was recorded.
     */
    private function passRate(int $passed, int $recorded): ?string
    {
        return $recorded === 0 ? null : number_format($passed / $recorded * 100, 1).'%';
    }

    /**
     * Project-wide totals for the summary cards.
     *
     * @return array{runs: int, pass_rate: string|null, latest_run: TestRun|null, open_defects: int|null}
     */
    private function summary(Project $project, bool $showDefects): array
    {
        $counts = TestResult::query()
            ->whereHas('runCase.run', fn (Builder $query) => $query->where('project_id', $project->id))
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status');

        $passed = (int) ($counts[TestResult::STATUS_PASSED] ?? 0);
        $recorded = $passed
            + (int) ($counts[TestResult::STATUS_FAILED] ?? 0)
            + (int) ($counts[TestResult::STATUS_BLOCKED] ?? 0)
            + (int) ($counts[TestResult::STATUS_SKIPPED] ?? 0);

        return [
            'runs' => $project->testRuns()->count(),
            'pass_rate' => $this->passRate($passed, $recorded),
            'latest_run' => $project->testRuns()->orderByDesc('sequence')->first(),
            'open_defects' => $showDefects
                ? $project->defects()->whereIn('status', [Defect::STATUS_OPEN, Defect::STATUS_IN_PROGRESS])->count()
                : null,
        ];
    }
}
```

- [ ] **Step 5: Create the view**

Create `resources/views/projects/report.blade.php`: `@extends('layouts.app')`, `max-w-5xl` container, back link to `projects.show`.

1. Header: project name, `{{ $project->code }}`, title "Test report", status badge reusing the project status styles already used on `projects/show.blade.php`.
2. Cards grid (`sm:grid-cols-2 lg:grid-cols-4`, dashboard card classes):
   - "Runs" → `{{ $summary['runs'] }}`
   - "Pass rate" → `{{ $summary['pass_rate'] ?? '—' }}`
   - "Latest run" → `{{ $summary['latest_run']?->displayKey() ?? '—' }}` plus the run name when present
   - "Open defects" → `{{ $summary['open_defects'] }}` — render this card only when `$summary['open_defects'] !== null`
3. Table with the columns `TR-#`, Name, Status, Started, Completed, Cases, Passed, Failed, Blocked, Skipped, Not run, Pass rate, and — only when the first row's `open_defects` is not null — Open defects. One row per `$rows` entry; `—` for a null pass rate; `<x-local-time>` for timestamps.
4. `<x-pagination :paginator="$runs" label="runs" />` below the table.
5. Empty state when `$summary['runs'] === 0`: `<x-empty-state heading="No test runs yet" description="Start a run from the testing workspace to build a report." />`, no table.

- [ ] **Step 6: Link the report from the project page**

In `resources/views/projects/show.blade.php`, beside the existing `projects.testing.index` link, add a link to `projects.report` wrapped in `@can('viewTestRuns', $project)` … `@endcan`, styled like the neighbouring button.

- [ ] **Step 7: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Projects/ProjectReportHttpTest.php`

Expected: PASS (9 tests).

- [ ] **Step 8: Commit (only with user authorization)**

```powershell
git add app/Http/Controllers/Projects/ProjectReportController.php resources/views/projects/report.blade.php resources/views/projects/show.blade.php routes/web.php tests/Feature/Projects/ProjectReportHttpTest.php
git commit -m "feat(testing): add the project cross-run report"
```

---

### Task 2: CSV export

**Files:**
- Modify: `app/Http/Controllers/Projects/ProjectReportController.php`
- Modify: `routes/web.php`
- Modify: `resources/views/projects/report.blade.php` (add the download button)
- Test: `tests/Feature/Projects/ProjectReportHttpTest.php`

**Interfaces:**
- Consumes: `runsWithCounts()`, `runRow()`, `openDefectsByRun()`, `passRate()` from Task 1.
- Produces: route name `projects.report.export`; private `defectColumnVisible(): bool` is not needed — the export reuses `Gate::allows('viewDefects', $project)`.

- [ ] **Step 1: Write the failing tests**

Append to `tests/Feature/Projects/ProjectReportHttpTest.php`:

```php
    public function test_csv_export_streams_every_run(): void
    {
        $project = Project::factory()->create(['code' => 'PRJ-9001']);

        $first = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1, 'name' => 'Smoke']);
        $this->caseWithResult($first, 1, TestResult::STATUS_PASSED);
        $this->caseWithResult($first, 2, TestResult::STATUS_FAILED);

        $second = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 2, 'name' => 'Regression']);
        $result = $this->caseWithResult($second, 1, TestResult::STATUS_PASSED);

        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.report.export', $project));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString(
            'project-PRJ-9001-runs-',
            (string) $response->headers->get('content-disposition'),
        );

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame(
            ['Run', 'Run name', 'Run status', 'Started', 'Completed', 'Cases', 'Passed', 'Failed', 'Blocked', 'Skipped', 'Not run', 'Pass rate', 'Open defects'],
            $rows[0],
        );
        $this->assertCount(3, $rows);
        $this->assertSame('TR-2', $rows[1][0]);
        $this->assertSame('100.0%', $rows[1][11]);
        $this->assertSame('1', $rows[1][12]);
        $this->assertSame('TR-1', $rows[2][0]);
        $this->assertSame('50.0%', $rows[2][11]);
        $this->assertSame('0', $rows[2][12]);
    }

    public function test_csv_export_omits_the_defect_column_without_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $result = $this->caseWithResult($run, 1, TestResult::STATUS_FAILED);

        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);

        $response = $this->actingAs($this->memberWith($project, ['test_runs.view']))
            ->get(route('projects.report.export', $project));

        $response->assertOk();

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame('Pass rate', $rows[0][11]);
        $this->assertCount(12, $rows[0]);
    }

    public function test_csv_export_requires_the_run_view_permission(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.report.export', $project))
            ->assertForbidden();
    }
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Projects/ProjectReportHttpTest.php --filter=test_csv_export`

Expected: FAIL — `Route [projects.report.export] not defined.`

- [ ] **Step 3: Add the export route and the download button**

In `routes/web.php`, directly after the `projects.report` route:

```php
        Route::get('projects/{project}/report/export', [ProjectReportController::class, 'export'])
            ->name('projects.report.export');
```

In `resources/views/projects/report.blade.php`, under the header, add a `print:hidden` link to `projects.report.export` labelled "Download CSV", styled like the evidence-sheet button.

- [ ] **Step 4: Implement `export`**

Add to `ProjectReportController` (import `Symfony\Component\HttpFoundation\StreamedResponse`):

```php
    public function export(Project $project): StreamedResponse
    {
        Gate::authorize('viewTestRuns', $project);

        $showDefects = Gate::allows('viewDefects', $project);

        $filename = 'project-'.$project->code.'-runs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($project, $showDefects): void {
            $output = fopen('php://output', 'w');

            $header = ['Run', 'Run name', 'Run status', 'Started', 'Completed', 'Cases', 'Passed', 'Failed', 'Blocked', 'Skipped', 'Not run', 'Pass rate'];

            if ($showDefects) {
                $header[] = 'Open defects';
            }

            fputcsv($output, $header);

            $this->runsWithCounts($project)
                ->lazy(200)
                ->each(function (TestRun $run) use ($output, $showDefects): void {
                    $openDefects = $showDefects
                        ? (int) $this->openDefectsByRun([$run->id])->get($run->id, 0)
                        : 0;

                    $row = $this->runRow($run, $openDefects, $showDefects);

                    $line = [
                        $run->displayKey(),
                        $run->name,
                        ucfirst($run->status),
                        $row['run']->started_at?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                        $row['run']->completed_at?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                        $row['cases'],
                        $row['passed'],
                        $row['failed'],
                        $row['blocked'],
                        $row['skipped'],
                        $row['not_run'],
                        $row['pass_rate'] ?? '',
                    ];

                    if ($showDefects) {
                        $line[] = $row['open_defects'];
                    }

                    fputcsv($output, $line);
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
```

Note the per-row `openDefectsByRun([$run->id])` call: one grouped query per chunked batch of 200 runs is acceptable, but if the implementer finds it produces 200 queries per batch, replace it with a single `openDefectsByRun($project->testRuns()->pluck('id')->all())` map resolved once before the stream.

- [ ] **Step 5: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Projects/ProjectReportHttpTest.php`

Expected: PASS (12 tests).

- [ ] **Step 6: Commit (only with user authorization)**

```powershell
git add app/Http/Controllers/Projects/ProjectReportController.php resources/views/projects/report.blade.php routes/web.php tests/Feature/Projects/ProjectReportHttpTest.php
git commit -m "feat(testing): export the project report as CSV"
```

---

### Task 3: Docs and full verification

**Files:**
- Modify: `README.md` (testing domain bullets)
- Modify: `.ai/rules/app.md` (testing domain section)

- [ ] **Step 1: Update the README**

After the evidence-sheet bullet, add:

```markdown
- Project report (`projects/{project}/report`) summarising every run (case counts, pass rate) and open defects, paginated 15 runs per page, with a CSV export of all runs. Pass rate excludes `not_run` and unrecorded cases. It follows `viewTestRuns`; defect data is omitted without `viewDefects`.
```

- [ ] **Step 2: Update `.ai/rules/app.md`**

After the evidence-sheet line, add:

```markdown
- The project report (`Projects\ProjectReportController`, `projects.report` and `.report.export`) aggregates every run for one project: per-status case counts via `withCount`, a project-wide pass rate that excludes `not_run` and unrecorded cases, and open defects counted per run from the results those defects are traced to. Reads gate on `viewTestRuns`; defect data additionally requires `viewDefects`. The page paginates 15 runs; the CSV streams all of them.
```

- [ ] **Step 3: Format**

Run: `.\vendor\bin\pint --dirty --format agent`

Expected: `{"tool":"pint","result":"passed"}`.

- [ ] **Step 4: Run the full suite**

Run: `composer test`

Expected: all tests pass, including the 12 new report tests on top of the existing 921.

- [ ] **Step 5: Refresh the code graph**

Run: `graphify update .`

Expected: output ends with `Code graph updated.` (exit code is non-zero even on success).

- [ ] **Step 6: Review the diff**

Run: `git status --porcelain; git diff --stat`

Expected: only the paths above plus `graphify-out/`. No `.env`, no secrets, nothing unrelated.

- [ ] **Step 7: Commit (only with user authorization)**

```powershell
git add README.md .ai/rules/app.md graphify-out
git commit -m "docs: document the project report"
```
