# Run Evidence Sheet Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A read-only per-run evidence sheet at `projects/{project}/test-runs/{testRun}/report`, plus a CSV export of the same content.

**Architecture:** One thin controller (`TestRunReportController`) with `show` and `export`, two scoped routes under the existing run path, one read-only Blade view. Both actions gate on `viewTestRuns`; defect data is additionally gated on `viewDefects` and omitted, never zeroed, when absent. The CSV is streamed with `fputcsv`, one row per frozen case.

**Tech Stack:** Laravel 12, Blade, Tailwind utility classes, PHPUnit feature tests, SQLite `:memory:` test database.

**Spec:** `.scratch/run-report/spec.md`

## Global Constraints

- Route model binding uses `->scopeBindings()`; a run from another project must be a 404.
- Authorization is server-side in the controller (`Gate::authorize`), never in Blade.
- No migration, no new permission, no new dependency.
- Status labels: `Passed`, `Failed`, `Blocked`, `Skipped`, `Not run`. A frozen case with no recorded result counts as `Not run`.
- Timestamps render in `config('app.display_timezone')`, same as `<x-local-time>`; storage stays UTC.
- The report page must contain no forms and no write controls.
- CSV export is not audited: reads are not audited in this project; only writes are.
- Tests use existing factories (`TestRunFactory`, `TestRunCaseFactory`, `TestResultFactory`, `DefectFactory`) and the seeders already used by `ProjectTestRunHttpTest`.
- Git commands in this plan (commit steps) require explicit user authorization; run them only when the user authorizes.

## Review Focus

- A frozen case with `steps` = `[]` or `null` — the page must say so and the CSV cell must stay empty, not fatal.
- A run where nothing was recorded — summary must read `N cases` with no status counts, and the page must still render.
- Notes containing a comma, a double quote, or a line break — CSV must stay parseable (this is `fputcsv`'s job; the test pins it with a quoted note).
- A step whose `expected_result` is `null` — CSV text must be `action` only, page must omit the `Expected:` line.
- A member holding `test_runs.view` but not `defects.view` — defect keys and titles must be absent from both page and CSV, and the CSV column must disappear rather than render empty.

---

### Task 1: Report page

**Files:**
- Create: `app/Http/Controllers/Projects/TestRunReportController.php`
- Create: `resources/views/projects/test-runs/report.blade.php`
- Modify: `routes/web.php` (insert after the results route, currently line 170)
- Modify: `resources/views/projects/test-runs/show.blade.php` (header block, after the status badge around line 61)
- Test: `tests/Feature/Projects/TestRunReportHttpTest.php`

**Interfaces:**
- Consumes: `ProjectPolicy@viewTestRuns`, `ProjectPolicy@viewDefects`, `TestRun::cases()` (ordered by `position`), `TestRunCase::result()`, `TestResult::defects()`, `Defect::displayKey()`.
- Produces: route names `projects.test-runs.report`; private `caseRow(TestRunCase $case, bool $showDefects): array` and `summary(Collection $rows): array` used again by Task 2.

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Projects/TestRunReportHttpTest.php`:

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

class TestRunReportHttpTest extends TestCase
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
        $run = TestRun::factory()->create(['project_id' => $project->id]);

        $this->get(route('projects.test-runs.report', [$project, $run]))
            ->assertRedirect(route('login'));
    }

    public function test_member_without_the_run_view_permission_is_forbidden(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);
        $member = $this->memberWith($project, []);

        $this->actingAs($member)
            ->get(route('projects.test-runs.report', [$project, $run]))
            ->assertForbidden();
    }

    public function test_run_from_another_project_is_not_found(): void
    {
        $project = Project::factory()->create();
        $foreignRun = TestRun::factory()->create();

        $this->actingAs($project->owner)
            ->get(route('projects.test-runs.report', [$project, $foreignRun]))
            ->assertNotFound();
    }

    public function test_report_shows_frozen_cases_steps_results_and_summary(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create([
            'project_id' => $project->id,
            'sequence' => 1,
            'name' => 'Release 1 regression',
        ]);

        $passedCase = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 1,
            'title' => 'Checkout total',
            'severity' => 'critical',
            'steps' => [
                ['action' => 'Open the cart', 'expected_result' => 'Cart loads'],
                ['action' => 'Add an item', 'expected_result' => null],
            ],
        ]);

        TestResult::factory()->create([
            'test_run_case_id' => $passedCase->id,
            'status' => TestResult::STATUS_PASSED,
            'notes' => 'Total matched',
        ]);

        TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 2,
            'title' => 'Refund flow',
            'steps' => [],
        ]);

        $this->actingAs($project->owner)
            ->get(route('projects.test-runs.report', [$project, $run]))
            ->assertOk()
            ->assertSeeText('TR-1')
            ->assertSeeText('Release 1 regression')
            ->assertSeeText('Checkout total')
            ->assertSeeText('Open the cart')
            ->assertSeeText('Cart loads')
            ->assertSeeText('Add an item')
            ->assertSeeText('Total matched')
            ->assertSeeText('2 cases')
            ->assertSeeText('1 passed')
            ->assertSeeText('1 not run')
            ->assertDontSee('Complete run')
            ->assertDontSee('Save result');
    }

    public function test_run_page_links_to_the_report(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);

        $this->actingAs($project->owner)
            ->get(route('projects.test-runs.show', [$project, $run]))
            ->assertOk()
            ->assertSee(route('projects.test-runs.report', [$project, $run]), false);
    }

    public function test_defects_are_listed_only_with_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $runCase = TestRunCase::factory()->create(['test_run_id' => $run->id, 'position' => 1]);
        $result = TestResult::factory()->failed()->create(['test_run_case_id' => $runCase->id]);

        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 7,
            'title' => 'Charge shows raw SQL error',
        ]);

        $this->actingAs($this->memberWith($project, ['test_runs.view']))
            ->get(route('projects.test-runs.report', [$project, $run]))
            ->assertOk()
            ->assertDontSeeText('DEF-7')
            ->assertDontSeeText('Charge shows raw SQL error');

        $this->actingAs($this->memberWith($project, ['test_runs.view', 'defects.view']))
            ->get(route('projects.test-runs.report', [$project, $run]))
            ->assertOk()
            ->assertSeeText('DEF-7')
            ->assertSeeText('Charge shows raw SQL error');
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function memberWith(Project $project, array $permissionCodes): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'REPORT_'.md5(implode('|', $permissionCodes)), 'scope' => 'project'],
            [
                'name' => 'Report test role',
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

Run: `php artisan test --compact tests/Feature/Projects/TestRunReportHttpTest.php`

Expected: FAIL — `Route [projects.test-runs.report] not defined.`

- [ ] **Step 3: Add the routes**

In `routes/web.php`, directly after the `projects.test-runs.results.store` route (line 170) and before the defects block, add:

```php
        // Run report: a read-only evidence sheet for one run. Reads reuse
        // viewTestRuns; defect data additionally requires viewDefects and is
        // omitted when absent.
        Route::get('projects/{project}/test-runs/{testRun}/report', [TestRunReportController::class, 'show'])
            ->scopeBindings()
            ->name('projects.test-runs.report');
```

Add the import next to the other controller imports: `use App\Http\Controllers\Projects\TestRunReportController;`

- [ ] **Step 4: Create the controller with `show` only**

Create `app/Http/Controllers/Projects/TestRunReportController.php`:

```php
<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\TestRunCase;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only evidence sheet for one test run: the frozen snapshot, what each
 * case produced, who recorded it, and which defects it raised. Reads gate on
 * viewTestRuns; defect data additionally requires viewDefects and is omitted
 * (never zeroed) without it.
 */
class TestRunReportController extends Controller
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

    public function show(Project $project, TestRun $testRun): View
    {
        Gate::authorize('viewTestRuns', $project);

        $showDefects = Gate::allows('viewDefects', $project);

        $run = $testRun->load(['author', 'cases.result.recorder', 'cases.result.defects']);

        $rows = $run->cases->map(fn (TestRunCase $case): array => $this->caseRow($case, $showDefects));

        return view('projects.test-runs.report', [
            'project' => $project,
            'run' => $run,
            'rows' => $rows,
            'summary' => $this->summary($rows),
        ]);
    }

    /**
     * One row per frozen case, shaped for both the view and the CSV.
     *
     * @return array{position: int, title: string, severity: string, status: string, status_label: string, notes: string|null, recorder: string|null, recorded_at: Carbon|null, steps: array<int, array{action: string, expected_result: string|null}>, defects: Collection<int, \App\Models\Defect>}
     */
    private function caseRow(TestRunCase $case, bool $showDefects): array
    {
        $result = $case->result;

        return [
            'position' => (int) $case->position,
            'title' => (string) $case->title,
            'severity' => (string) $case->severity,
            'status' => $result?->status ?? TestResult::STATUS_NOT_RUN,
            'status_label' => self::STATUS_LABELS[$result?->status ?? TestResult::STATUS_NOT_RUN],
            'notes' => $result?->notes,
            'recorder' => $result?->recorder?->name,
            'recorded_at' => $result?->recorded_at,
            'steps' => $case->steps ?? [],
            'defects' => $showDefects && $result
                ? $result->defects->sortBy('sequence')->values()
                : collect(),
        ];
    }

    /**
     * Case total plus a count per result status, in the canonical order.
     *
     * @param  Collection<int, array{status: string}>  $rows
     * @return array{total: int, statuses: list<array{label: string, count: int}>}
     */
    private function summary(Collection $rows): array
    {
        $counts = array_fill_keys(array_keys(self::STATUS_LABELS), 0);

        foreach ($rows as $row) {
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
        }

        return [
            'total' => $rows->count(),
            'statuses' => collect(self::STATUS_LABELS)
                ->map(fn (string $label, string $status): array => [
                    'label' => $label,
                    'count' => $counts[$status],
                ])
                ->values()
                ->all(),
        ];
    }
}
```

- [ ] **Step 5: Create the view**

Create `resources/views/projects/test-runs/report.blade.php`. Match `show.blade.php` conventions: `@extends('layouts.app')`, `max-w-5xl` container, the same `$statusStyles` / `$severityStyles` / `$resultStyles` arrays copied from that view, `<x-local-time>` for timestamps, and `<x-empty-state heading="No cases in this run" />` when `$run->cases` is empty.

Structure, in order:

1. Back link to `projects.test-runs.show` with `class="... print:hidden"`.
2. Header: `{{ $run->displayKey() }}`, run name, status badge, started/completed times with author.
3. Summary line: `{{ $summary['total'] }} cases` followed by each non-zero `$summary['statuses']` entry as `{{ $entry['count'].' '.strtolower($entry['label']) }}`, joined with `&middot;`. Exact text must contain `2 cases`, `1 passed`, `1 not run` for the test.
4. Per case `@foreach ($rows as $row)`: position, title, severity badge, steps (`@forelse ($row['steps'] as $step)`; show `Expected: {{ $step['expected_result'] }}` only when non-empty; empty state text "No steps were recorded for this case."), status badge with `$row['status_label']`, notes, `<x-local-time :at="$row['recorded_at']" />`, recorder, and — only when `$row['defects']->isNotEmpty()` — a list of `{{ $defect->displayKey() }}` plus title, status, and severity.

No forms, no write controls, and no download link yet — the export route and its button arrive in Task 2.

- [ ] **Step 6: Link the report from the run page**

In `resources/views/projects/test-runs/show.blade.php`, inside the header's right-hand block (the `shrink-0` status badge, line 59), wrap the badge and a new link in a `flex` container and add:

```blade
<a
    href="{{ route('projects.test-runs.report', [$project, $run]) }}"
    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
>
    Run report
</a>
```

- [ ] **Step 7: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Projects/TestRunReportHttpTest.php`

Expected: PASS (6 tests).

- [ ] **Step 8: Commit (only with user authorization)**

```powershell
git add app/Http/Controllers/Projects/TestRunReportController.php resources/views/projects/test-runs/report.blade.php resources/views/projects/test-runs/show.blade.php routes/web.php tests/Feature/Projects/TestRunReportHttpTest.php
git commit -m "feat(testing): add the per-run evidence sheet"
```

---

### Task 2: CSV export

**Files:**
- Modify: `app/Http/Controllers/Projects/TestRunReportController.php`
- Modify: `routes/web.php`
- Modify: `resources/views/projects/test-runs/report.blade.php` (add the download button)
- Test: `tests/Feature/Projects/TestRunReportHttpTest.php`

**Interfaces:**
- Consumes: `caseRow(TestRunCase $case, bool $showDefects): array` and `summary(Collection $rows): array` from Task 1; route name `projects.test-runs.report` for the download link.
- Produces: route name `projects.test-runs.report.export`; private `stepsText(array $steps): string` and `defectsText(Collection $defects): string`.

- [ ] **Step 1: Write the failing tests**

Append to `tests/Feature/Projects/TestRunReportHttpTest.php`:

```php
    public function test_csv_export_streams_one_row_per_frozen_case(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create([
            'project_id' => $project->id,
            'sequence' => 4,
            'name' => 'Release 4',
        ]);

        $case = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 1,
            'title' => 'Cart total, with tax',
            'severity' => 'major',
            'steps' => [
                ['action' => 'Open the cart', 'expected_result' => 'Cart loads'],
                ['action' => 'Add an item', 'expected_result' => null],
            ],
        ]);

        TestResult::factory()->failed()->create([
            'test_run_case_id' => $case->id,
            'notes' => 'Showed "0.00", not 12.50',
        ]);

        TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 2,
            'title' => 'Refund flow',
            'steps' => [],
        ]);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.test-runs.report.export', [$project, $run]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv');
        $this->assertStringContainsString(
            'run-TR-4-',
            (string) $response->headers->get('content-disposition'),
        );

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame(
            ['Run', 'Run name', 'Run status', 'Position', 'Case title', 'Severity', 'Steps', 'Result', 'Notes', 'Recorded by', 'Recorded at', 'Defects'],
            $rows[0],
        );
        $this->assertCount(3, $rows, 'Header plus one row per frozen case.');
        $this->assertSame('TR-4', $rows[1][0]);
        $this->assertSame('1. Open the cart -> Cart loads; 2. Add an item', $rows[1][6]);
        $this->assertSame('Failed', $rows[1][7]);
        $this->assertSame('Showed "0.00", not 12.50', $rows[1][8]);
        $this->assertSame('Not run', $rows[2][7]);
        $this->assertSame('', $rows[2][6]);
    }

    public function test_csv_export_omits_the_defect_column_without_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $runCase = TestRunCase::factory()->create(['test_run_id' => $run->id, 'position' => 1]);
        $result = TestResult::factory()->failed()->create(['test_run_case_id' => $runCase->id]);

        Defect::factory()->create([
            'project_id' => $project->id,
            'test_result_id' => $result->id,
            'sequence' => 1,
            'title' => 'Charge shows raw SQL error',
        ]);

        $response = $this->actingAs($this->memberWith($project, ['test_runs.view']))
            ->get(route('projects.test-runs.report.export', [$project, $run]));

        $response->assertOk();

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame('Recorded at', $rows[0][10]);
        $this->assertCount(11, $rows[0]);
        $this->assertStringNotContainsString('DEF-1', $response->streamedContent());
        $this->assertStringNotContainsString('Charge shows raw SQL error', $response->streamedContent());
    }

    public function test_csv_export_requires_the_run_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.test-runs.report.export', [$project, $run]))
            ->assertForbidden();
    }
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Projects/TestRunReportHttpTest.php --filter=test_csv_export`

Expected: FAIL — the export route has no controller action (500 or missing method).

- [ ] **Step 3: Add the export route and the download button**

In `routes/web.php`, directly after the `projects.test-runs.report` route added in Task 1:

```php
        // CSV export of the report: same content, one row per frozen case.
        Route::get('projects/{project}/test-runs/{testRun}/report/export', [TestRunReportController::class, 'export'])
            ->scopeBindings()
            ->name('projects.test-runs.report.export');
```

In `resources/views/projects/test-runs/report.blade.php`, under the summary line, add:

```blade
<a
    href="{{ route('projects.test-runs.report.export', [$project, $run]) }}"
    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 print:hidden"
>
    Download CSV
</a>
```

- [ ] **Step 4: Implement `export` and its two formatters**

Add to `TestRunReportController` (imports: `App\Models\Defect`, `Symfony\Component\HttpFoundation\StreamedResponse`):

```php
    public function export(Project $project, TestRun $testRun): StreamedResponse
    {
        Gate::authorize('viewTestRuns', $project);

        $showDefects = Gate::allows('viewDefects', $project);

        $filename = 'run-'.$testRun->displayKey().'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($testRun, $showDefects): void {
            $output = fopen('php://output', 'w');

            $header = ['Run', 'Run name', 'Run status', 'Position', 'Case title', 'Severity', 'Steps', 'Result', 'Notes', 'Recorded by', 'Recorded at'];

            if ($showDefects) {
                $header[] = 'Defects';
            }

            fputcsv($output, $header);

            $testRun->cases()
                ->with(['result.recorder', 'result.defects'])
                ->lazy(200)
                ->each(function (TestRunCase $case) use ($output, $testRun, $showDefects): void {
                    $row = $this->caseRow($case, $showDefects);

                    $line = [
                        $testRun->displayKey(),
                        $testRun->name,
                        ucfirst($testRun->status),
                        $row['position'],
                        $row['title'],
                        ucfirst($row['severity']),
                        $this->stepsText($row['steps']),
                        $row['status_label'],
                        $row['notes'] ?? '',
                        $row['recorder'] ?? '',
                        $row['recorded_at']?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                    ];

                    if ($showDefects) {
                        $line[] = $this->defectsText($row['defects']);
                    }

                    fputcsv($output, $line);
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Steps as one numbered cell: "1. action -> expected; 2. action".
     *
     * @param  array<int, array{action: string, expected_result: string|null}>  $steps
     */
    private function stepsText(array $steps): string
    {
        return collect($steps)
            ->map(function (array $step, int $index): string {
                $text = ($index + 1).'. '.(string) ($step['action'] ?? '');

                return empty($step['expected_result']) ? $text : $text.' -> '.$step['expected_result'];
            })
            ->implode('; ');
    }

    /**
     * Defects as "DEF-7 title; DEF-9 title".
     *
     * @param  Collection<int, Defect>  $defects
     */
    private function defectsText(Collection $defects): string
    {
        return $defects
            ->map(fn (Defect $defect): string => $defect->displayKey().' '.$defect->title)
            ->implode('; ');
    }
```

- [ ] **Step 5: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Projects/TestRunReportHttpTest.php`

Expected: PASS (9 tests).

- [ ] **Step 6: Commit (only with user authorization)**

```powershell
git add app/Http/Controllers/Projects/TestRunReportController.php resources/views/projects/test-runs/report.blade.php routes/web.php tests/Feature/Projects/TestRunReportHttpTest.php
git commit -m "feat(testing): export the run evidence sheet as CSV"
```

---

### Task 3: Docs and full verification

**Files:**
- Modify: `README.md` (testing domain bullets, lines 75-81)
- Modify: `.ai/rules/app.md` (testing domain section)

**Interfaces:**
- Consumes: the shipped routes from Tasks 1 and 2.
- Produces: no code.

- [ ] **Step 1: Update the README testing bullets**

After the defects bullet in the "Testing domain" list, add:

```markdown
- Per-run evidence sheet (`projects/{project}/test-runs/{run}/report`) showing the frozen steps, each case's result and notes, and the defects traced to it, with a CSV export of the same rows. It is read-only and follows `viewTestRuns`; defect data is omitted without `viewDefects`.
```

- [ ] **Step 2: Update `.ai/rules/app.md`**

In the testing-domain section, next to the run rules, add one line:

```markdown
- The run evidence sheet (`TestRunReportController`) is read-only: frozen steps, per-case results and notes, and defects traced through `test_result_id`. It gates on `viewTestRuns` and hides defect data without `viewDefects`; its CSV export streams one row per frozen case. Do not add write controls or an audit event for reads there.
```

- [ ] **Step 3: Format**

Run: `.\vendor\bin\pint --dirty --format agent`

Expected: `{"tool":"pint","result":"passed"}` (or the same no-violations output).

- [ ] **Step 4: Run the full suite**

Run: `composer test`

Expected: all tests pass, including the 9 new report tests and the pre-existing 912.

- [ ] **Step 5: Refresh the code graph**

Run: `graphify update .`

Expected: output ends with `Code graph updated.` (the command exits non-zero even on success — read the message, not the exit code).

- [ ] **Step 6: Review the diff**

Run: `git status --porcelain; git diff --stat`

Expected: only the five code/test/doc paths above plus `graphify-out/` changes. No `.env`, no secrets, no unrelated files.

- [ ] **Step 7: Commit (only with user authorization)**

```powershell
git add README.md .ai/rules/app.md graphify-out
git commit -m "docs: document the run evidence sheet"
```
