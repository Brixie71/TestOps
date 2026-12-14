# Project Test Report (cross-run) — Specification

Status: **Implemented** (2026-11-28)
Feature slug: `project-report`
Scope: read-only project-level report over all test runs, with a CSV export. Answers "is this project releasable?".

## 1. Objective

Give a lead one page per project that answers whether the project is releasable: how each run ended, what the overall pass rate is, and how many defects are still open. The evidence sheet answers "what happened in TR-4"; this page answers "how is the project doing across runs?".

## 2. Non-goals

- Charts, sparklines, trend lines, or any time-series visualization (the dashboard set the same boundary).
- Date-range or tester filters, saved views, or scheduled digests.
- Per-tester breakdown, case-coverage analysis, or flaky-test detection.
- PDF output; CSV only.
- A cross-project or portfolio report; this is one project.
- New permissions, new tables, migrations, or dependencies.
- Auditing reads, including the export.

## 3. Users and authorization

| Persona | Sees |
| --- | --- |
| Project owner / member with `test_runs.view` | The full report for that project |
| Same, without `defects.view` | The report with the open-defects card and column omitted, not zeroed |
| `SYSTEM_ADMIN` holding `test_runs.view` (seeded) | Read-only across projects |
| Member without `test_runs.view` | 403 |
| Guest | Redirected to login |

Rules:

- Both actions gate on `viewTestRuns` for the project.
- Defect data additionally requires `viewDefects`; omit, never zero (dashboard and evidence-sheet rule).
- The report is reached from a "Report" link on the project page, rendered only when the user holds `viewTestRuns`.

## 4. Definitions

- **Recorded outcome**: a run case whose result status is `passed`, `failed`, `blocked`, or `skipped`. `not_run` and cases with no result are not recorded outcomes.
- **Pass rate**: `passed / recorded outcomes` for the run (or the project, summed over all runs). An empty denominator renders `—`, never `0%`.
- **Open defects**: status `open` or `in_progress`, matching the dashboard.

## 5. Page content

Header: project name and code, title "Test report", link back to the project.

Summary cards (4):

| Card | Value | Requires |
| --- | --- | --- |
| Runs | Total runs in the project | `test_runs.view` |
| Pass rate | Project-wide pass rate across all recorded outcomes | `test_runs.view` |
| Latest run | `TR-#` plus its status, or an empty state when there are no runs | `test_runs.view` |
| Open defects | Count of `open` + `in_progress` defects | `viewDefects` |

Runs table, newest `sequence` first, 15 per page with query-string pagination:

`TR-#` · Name · Status · Started · Completed · Cases · Passed · Failed · Blocked · Skipped · Not run · Pass rate

- Status uses the existing badge colours from the run views.
- Timestamps render through `<x-local-time>`.
- Empty state when the project has no runs: "No test runs yet", with no table.

## 6. CSV export

- `GET projects/{project}/report/export`, streamed with `fputcsv` (same pattern as the run evidence sheet).
- One row per run, **all runs** regardless of the page being viewed.
- Columns: Run, Run name, Run status, Started, Completed, Cases, Passed, Failed, Blocked, Skipped, Not run, Pass rate, Open defects.
- The `Open defects` column is omitted entirely without `viewDefects`.
- Timestamps in `config('app.display_timezone')`, `Y-m-d H:i:s`, empty when null.
- Pass rate as a percentage string (`87.5%`) or empty when the denominator is zero.
- Filename `project-{code}-runs-{Ymd-His}.csv`.

## 7. Routes and controller

```php
Route::get('projects/{project}/report', [ProjectReportController::class, 'show'])
    ->name('projects.report');
Route::get('projects/{project}/report/export', [ProjectReportController::class, 'export'])
    ->name('projects.report.export');
```

New `App\Http\Controllers\Projects\ProjectReportController` — thin, same shape as `TestRunReportController`. No service class: one paginated query for the page and one streamed query for the CSV, sharing a private `runRow()` formatter and a private `passRate()` helper.

Per-run counts come from aggregate subqueries on `test_run_cases`/`test_results` (no per-run queries in a loop), so a project with many runs stays at a constant number of queries.

The status labels (`Passed`…`Not run`) are duplicated as a private constant in this controller rather than extracted into a shared class; two small copies do not justify a new abstraction.

## 8. Approaches considered

| Option | Trade-off | Outcome |
| --- | --- | --- |
| A. Project report page + CSV, paginated runs table, four cards | Reuses the evidence-sheet pattern; no schema change; scales with pagination | **Chosen** |
| B. Add the summary to the existing project page | The project page already carries membership and ownership management; mixing a report into it makes a long page and an ambiguous print artifact | Rejected |
| C. Dashboard-style cross-project view | Different audience and different authorization story; the user asked for per-project releasability | Rejected |

## 9. Verification

New `tests/Feature/Projects/ProjectReportHttpTest.php`:

- guest redirected; member without `test_runs.view` gets 403
- pass rate excludes `not_run` and unrecorded cases, and renders `—` when nothing is recorded
- open-defect count includes `open` and `in_progress`, excludes `resolved`/`closed`/`wont_fix`
- open-defects card absent without `viewDefects`
- latest run reflects the highest sequence
- pagination: 16 runs show 15 rows on page 1
- project page links to the report only for users holding `viewTestRuns`
- CSV: header, one row per run (not just the page), defect column presence/absence, filename

Then Pint, the full suite, docs (`README.md` testing bullets, `.ai/rules/app.md`), and the graph refresh.

## 10. Left to the builder

- Exact card markup (reuse the dashboard card styles if they fit).
- Whether the runs table shows a status badge or plain text.
- Test helper reuse from `TestRunReportHttpTest` (member/permission setup).
