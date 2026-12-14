# Dashboard — Specification

Status: **Implemented** — slices 1–4 complete and committed 2026-11-26.
Feature slug: `dashboard`
Scope: v1 functional dashboard that replaces the current placeholder at `/dashboard`.

## 1. Objective

Give every active signed-in user a single page that answers three questions in one screen:

1. What projects can I act on?
2. What testing work is currently in motion?
3. What defects need attention?

The dashboard is a read-only summary. It links into the existing Projects, Test Runs, and Defects pages; it does not introduce new write operations.

## 2. Non-goals for v1

- Charts, trend lines, burndown, velocity, or any time-series visualization.
- A cross-project audit-log or notification feed. `audit_logs` has no `project_id`, and its payloads are not a reliable authorization boundary.
- Customizable widgets, drag-and-drop layouts, saved filters, or per-user preferences.
- Exports, scheduled email digests, or real-time updates.
- A separate system-wide admin overview distinct from the Super Admin's own view.
- New API routes or JSON endpoints.

## 3. Prerequisite gate

`.ai/guides/INITIAL-SETUP-FINALIZATION.md` §11–12 must be completed before implementation:

- Review `routes/web.php` and `bootstrap/app.php` for route readiness.
- Sync the root `README.md` with what actually ships. It currently describes dashboard/profile/settings as placeholders and lists user management and testing as unimplemented.

## 4. Users and authorization

The dashboard is personal: every user sees only data their existing abilities allow. Authorization is enforced server-side; hiding a widget is presentation, never the boundary.

| Persona | Project visibility | Testing widgets |
| --- | --- | --- |
| `SUPER_ADMIN` | All projects | All projects |
| `SYSTEM_ADMIN` holding `projects.manage-members` or `projects.manage-ownership` | All projects | Only projects where the corresponding `*.view` system grant exists (seeded: all testing views) |
| `SYSTEM_ADMIN` without those grants | Member projects, and only when `projects.view` is held | Member projects where the project role or system grant allows the view |
| Project owner | Owned projects | Owned projects |
| Member with a project role | Projects whose role grants `projects.view` | Projects whose role grants the matching `test_cases.view` / `test_runs.view` / `defects.view` |
| Member without `projects.view` | None | None |

Rules:

- Every query is constrained by project IDs derived from the same rules as `ProjectPolicy` and `ProjectController@index`. No query is filtered in Blade or JavaScript.
- A user with no visible projects sees the dashboard shell, a projects empty state, and no testing widgets.
- A user who can see a project but not its testing data sees the project card with testing columns omitted, not zeroed.

## 5. Widgets

### 5.1 KPI cards (top row, four cards)

| Card | Value | Ability required |
| --- | --- | --- |
| Projects | Count of visible projects | `projects.view` (or Super Admin / qualifying System Admin) |
| Open runs | Runs with status `open` in visible projects | `test_runs.view` |
| Results (7 days) | Results with `recorded_at` in the last 7 days | `test_runs.view` |
| Open defects | Defects with status `open` or `in_progress` | `defects.view` |

A card whose ability covers zero projects is omitted rather than shown as `0`. The Projects card is always shown.

### 5.2 Your projects

- Up to 8 visible projects.
- Order: unresolved defect count descending, then project name ascending.
- Each row: project name, code, role badge (`Owner` or `Member`), open run count, unresolved defect count, link to `projects.show`.
- Testing counts are omitted for projects where the user lacks the matching view ability.
- Empty state: "No projects yet" with a link to the Projects directory.

### 5.3 Runs in progress

- Up to 5 runs with status `open`, newest `started_at` first, across projects where `test_runs.view` is held.
- Each row: run key (`TR-#`), name, project name, author name, started time (`<x-local-time>`), progress as recorded results / total frozen cases, link to the run.
- Empty state: "No runs in progress."
- Hidden entirely when the user has no project with `test_runs.view`.

### 5.4 Open defects

- Up to 5 defects with status `open` or `in_progress`, across projects where `defects.view` is held.
- Order: severity rank (blocker → critical → major → minor → trivial), then newest `created_at`.
- Each row: defect key (`DEF-#`), title, project name, severity badge, status badge, created time, link to the project defects page.
- Empty state: "No open defects."
- Hidden entirely when the user has no project with `defects.view`.

## 6. Data sources

| Widget | Tables |
| --- | --- |
| Projects | `projects`, `project_user` |
| Open runs | `test_runs` |
| Results (7 days) | `test_results` → `test_run_cases` → `test_runs.project_id` |
| Open defects | `defects` |
| Runs in progress | `test_runs`, `test_run_cases`, `test_results`, `users` |
| Open defects list | `defects`, `projects` |

No new tables, columns, or models. No audit-log reads in v1.

## 7. Authorization implementation

The visibility rules currently live inside `ProjectController@index` and are duplicated per ability in `ProjectPolicy`. The dashboard must not become a third copy.

Proposed prerequisite slice:

1. Extract a `ProjectVisibility` service with:
   - `viewableProjectIds(User $user): Builder` — mirrors `ProjectController@index` / `ProjectPolicy::view`.
   - `projectIdsFor(User $user, string $permissionCode): Builder` — mirrors each policy ability (`test_cases.view`, `test_runs.view`, `defects.view`).
2. Refactor `ProjectController@index` to use `viewableProjectIds`.
3. Add feature tests that compare service output with `Gate::allows` per project for every persona.

Widgets then use these builders as `whereIn('project_id', ...)` subqueries. The service is the only place that knows the role rules.

## 8. Route and controller

- Replace `Route::view('dashboard', 'dashboard.index')` with `Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard')`.
- Keep the route inside `auth` + `active.account`.
- `DashboardController@index` stays thin: authorize nothing globally, compose the visibility sets, run the aggregate/list queries, return `dashboard.index`.
- No request input in v1.

## 9. Presentation

- Reuse the existing card, badge, empty-state, and `<x-local-time>` patterns.
- Layout: KPI row 4-up on large screens, 2-up on medium, 1-up on small; lists in a 2-column grid below.
- Light and dark variants for every badge and card.
- Add `Dashboard` as the first sidebar item in `resources/views/components/sidebar.blade.php`, above `Projects`.
- No new JavaScript.

## 10. Performance

- Target: at most 10 database queries for the whole page, independent of project count.
- Aggregate with `count()` / grouped `selectRaw`; never load all rows to count in PHP.
- Eager-load only what each list renders (project names, author names).
- Cap each list at its documented limit; no pagination in v1.

## 11. Acceptance criteria

- `/dashboard` renders a real dashboard for every active authenticated user.
- A `PROJECT_VIEWER` sees the Projects card and their project rows, but no run or defect widgets.
- A member with only `test_runs.view` sees open runs/results, but no defect widget.
- A `SYSTEM_ADMIN` without management grants sees only member projects.
- A `SYSTEM_ADMIN` with a management grant sees all projects, read-only.
- `SUPER_ADMIN` sees all projects and all widgets.
- Counts match the underlying scoped queries; no cross-project leakage in lists or totals.
- Users with no projects see the empty state and no testing widgets.
- Guests are redirected to login; inactive accounts keep the existing middleware behavior.
- Light/dark and mobile layouts render without horizontal scrolling.

## 12. Test plan

Feature tests under `tests/Feature/Dashboard/`:

1. Guest redirect and active-account middleware.
2. Role matrix: Super Admin, System Admin with and without management grants, owner, PROJECT_ADMIN member, PROJECT_VIEWER member, custom role holding only `test_runs.view`.
3. KPI counts with mixed data across two projects, including a project the user cannot see.
4. List limits and ordering (defect severity rank, run recency).
5. Empty states for no projects and no testing abilities.
6. Visibility service parity with `Gate::allows` for every persona.

No browser tests; no JavaScript tests.

## 13. Delivery slices

1. **Visibility extraction** — `ProjectVisibility` service, `ProjectController` refactor, parity tests.
2. **KPI cards** — controller aggregates and the top row.
3. **Lists and navigation** — projects, runs, defects lists; sidebar entry; empty states.
4. **Docs and verification** — README sync, rules update, full suite.

Each slice is committed only after Pint, focused tests, and the full suite pass.

## 14. Open decisions (approval needed)

1. **Results window**: 7 days is proposed. Alternative: current calendar month.
2. **Unresolved defects**: `open` + `in_progress` is proposed. `resolved` is excluded until verified closed.
3. **Project viewer counts**: project-only counts stay visible; testing columns are omitted. Confirm that a member without testing permissions may still see project names and codes.
4. **Activity feed**: excluded from v1. Confirm that is acceptable.
5. **Admin overview**: Super Admin sees the same personal dashboard over all projects, not a separate operational console.
