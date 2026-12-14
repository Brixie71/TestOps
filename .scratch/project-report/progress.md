# Project report — progress ledger

Spec: `.scratch/project-report/spec.md`
Plan: `.scratch/project-report/plan.md`

## Task 1: Report page — complete

- `app/Http/Controllers/Projects/ProjectReportController.php` (`show`, `runsWithCounts`, `openDefectsByRun`, `runRow`, `passRate`, `summary`)
- `resources/views/projects/report.blade.php`
- `routes/web.php`: `projects.report`
- `resources/views/projects/show.blade.php`: "Report" link gated on `viewTestRuns`
- `tests/Feature/Projects/ProjectReportHttpTest.php`
- Red first: 10 tests failed with `Route [projects.report] not defined.`

Rulings:
- `runsWithCounts()` returns `HasMany`, not `Builder`: relation forwarding keeps the project scope. Declaring `Builder` fatals.
- The project-page link test uses members holding `projects.view`, not `$project->owner`: ownership alone does not grant `projects.view`.
- Added one test beyond the plan for the no-runs empty state (the plan's Review Focus required it).

## Task 2: CSV export — complete

- `ProjectReportController::export`, `routes/web.php` (`projects.report.export`), download button in the view, 3 tests.
- Ruling: defect counts are resolved once per export (`openDefectsByRun` over every run id) instead of one query per streamed row.

## Task 3: Docs and verification — complete

- `README.md` testing bullet, `.ai/rules/app.md` rule line.
- Pint passed.
- Full suite: 934 passed, 3,152 assertions.
- `graphify update .` → 3,296 nodes, "Code graph updated".

## Final review

Self-review (no reviewer dispatched for this plan): authorization gates on both actions, defect omission on page and CSV, empty-denominator handling, pagination, cross-run defect join scoped by run ids, CSV streams all runs, no N+1 in export. No Critical or Important findings.

Deferred minors:
- The runs table does not sort by `completed_at`; newest `sequence` is the approved order.
- No test pins the CSV timestamp rendering to the display timezone.

## Pending

- Commits await explicit user authorization.
- Test-case attachments is the next feature and needs approval for a migration plus a filesystem choice.
