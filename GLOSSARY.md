# Glossary

## Project access

The verdict on whether one user holds one project ability on one project, and
the same rule set expressed as project query constraints. The abilities are
`view`, `update`, `delete`, `manageMembers`, `assignRoles`, `manageOwnership`,
`viewTestCases`, `manageTestCases`, `viewTestRuns`, `manageTestRuns`,
`viewDefects`, and `manageDefects`.

Owned by `App\Services\Authorization\ProjectAccess`. `App\Policies\ProjectPolicy`
is the per-project adapter that Gate calls; the projects directory and every
dashboard widget use the query adapter. No other module re-encodes these rules.
