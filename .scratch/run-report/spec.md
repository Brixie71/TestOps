# Run Evidence Sheet — Specification

Status: **Draft** — awaiting approval (2026-11-27)
Feature slug: `run-report`
Scope: read-only evidence sheet for one test run, plus a CSV export of the same content.

## 1. Objective

Give a QA lead one page per test run they can hand over as evidence: what was executed (the frozen snapshot), what each case produced, who recorded it and when, and which defects it raised. The CSV carries the same content for anyone who needs it in a spreadsheet.

One run at a time. The page answers "what happened in TR-4?" — not "how is this project trending?"

## 2. Non-goals

- Cross-run or cross-project reporting, pass-rate trends, or history charts.
- PDF output, scheduled email delivery, or report snapshots stored in the database.
- Editing anything from the report; it has no forms.
- Bulk export of every run in a project.
- New permissions, new tables, migrations, or dependencies.
- Auditing reads. Today only writes are audited; the export is a read.

## 3. Users and authorization

| Persona | Sees |
| --- | --- |
| Project owner / member with `test_runs.view` | The report for that project's runs |
| Same, without `defects.view` | The report with the defect column and defect lines omitted, not zeroed |
| `SYSTEM_ADMIN` holding `test_runs.view` (seeded) | Read-only across projects, as on the run page |
| Member without `test_runs.view` | 403 |
| Guest | Redirected to login |

Rules:

- Both actions gate on `viewTestRuns` for the project, server-side.
- Defect data additionally requires `viewDefects`; the dashboard already follows this "omit, never zero" rule.
- Routes use `->scopeBindings()` so a run from another project is a 404, matching the existing run routes.

## 4. What the sheet contains

Header: `TR-#`, run name, status, started and completed timestamps, author, case count.

Summary line: counts by result status (`passed`, `failed`, `blocked`, `skipped`, `not_run`). A frozen case with no recorded result counts as **Not run**.

Per frozen case, in `position` order:

- position, frozen title, frozen severity
- every frozen step: action, and expected result when present
- result status, notes, recorder name, `recorded_at`
- linked defects (only with `viewDefects`): `DEF-#`, title, status, severity

Defects reach a run through `test_result_id`; the sheet reads them via `TestResult::defects()`.

## 5. CSV export

- `GET projects/{project}/test-runs/{testRun}/report/export`, `response()->streamDownload()` with `fputcsv`, chunked like `AuditLogController::export`.
- One row per frozen case: Run key, Run name, Run status, Position, Case title, Severity, Steps, Result, Notes, Recorded by, Recorded at, Defects.
- Steps render as numbered `action -> expected` text in one cell.
- Defects render as `DEF-7 Charge shows raw SQL error` joined by `; `. The column is omitted entirely without `viewDefects`.
- Timestamps use `config('app.display_timezone')` with a UTC fallback, matching the audit-log export.
- Filename: `run-TR-4-20261127-1530.csv`.
- Content type `text/csv`.

## 6. Routes and controller

```php
Route::get('projects/{project}/test-runs/{testRun}/report', [TestRunReportController::class, 'show'])
    ->scopeBindings()
    ->name('projects.test-runs.report');
Route::get('projects/{project}/test-runs/{testRun}/report/export', [TestRunReportController::class, 'export'])
    ->scopeBindings()
    ->name('projects.test-runs.report.export');
```

New `App\Http\Controllers\Projects\TestRunReportController` — thin, like `TestRunController`. No service class: one run is eager-loaded, and the per-case rows are built by private methods shared by the page and the CSV.

The run page (`projects.test-runs.show`) gets a "Run report" link in its header; the report links back to the run.

## 7. View

`resources/views/projects/test-runs/report.blade.php`, matching the run page's layout, spacing, and status/severity badge conventions. Navigation and the download button carry `print:hidden` so a browser print produces the record only. Empty states: run with no cases, case with no result, case with no defects.

## 8. Approaches considered

| Option | Trade-off | Outcome |
| --- | --- | --- |
| A. Add summary and CSV to the run page | Smallest diff, but the evidence sheet would print the Complete/Abort buttons and a result form per case — workbench and record in one page | Rejected |
| B. Dedicated read-only report page + CSV | One controller, two routes, one view; workbench keeps its forms; mirrors the audit-log page/CSV pairing | **Chosen** |
| C. `?print=1` on the run page hiding the forms | Conditional-template logic across three run states for a page that remains the workbench | Rejected |

## 9. Verification

New `tests/Feature/Projects/TestRunReportTest.php`:

- guest redirected; member without `test_runs.view` gets 403
- run from another project is 404
- summary counts include a frozen case with no result as Not run
- defects appear with `viewDefects`, and the column and lines are absent without it
- page renders frozen steps and has no forms
- CSV: content type, filename, header row, one row per case, defect column presence/absence

Then Pint, the full suite (routing and policy surface is shared), and docs updates: `README.md` testing bullet and `.ai/rules/app.md` testing-domain rules.

No migration, no new permission, no new dependency.

## 10. Left to the builder

- Exact markup of the summary (card row versus a single inline line).
- Whether to reuse the badge style arrays from `show.blade.php` as-is or extract them into a shared component.
- Test helper reuse from the existing run tests.
