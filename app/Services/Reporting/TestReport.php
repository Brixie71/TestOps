<?php

namespace App\Services\Reporting;

use App\Models\Defect;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\TestRunCase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Read model for the testing reports: one run's frozen evidence sheet and a
 * project's cross-run summary. Shared by both pages and both CSV exports, so
 * the status labels, the "recorded" definition, the pass rate and the CSV
 * column order exist in one place.
 */
class TestReport
{
    /**
     * Human labels for the five result statuses, in canonical order.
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

    public const RUNS_PER_PAGE = 15;

    // ---- One run -------------------------------------------------------

    /**
     * The frozen snapshot plus one row per case and the run's result summary.
     *
     * @return array{run: TestRun, rows: Collection<int, array{position: int, title: string, severity: string, status: string, status_label: string, notes: string|null, recorder: string|null, recorded_at: Carbon|null, steps: array<int, array{action: string, expected_result: string|null}>, defects: Collection<int, Defect>}>, summary: array{total: int, results: list<array{key: string, label: string, count: int}>}}
     */
    public function forRun(TestRun $run, bool $showDefects): array
    {
        $run->loadMissing(['author', 'cases.result.recorder', 'cases.result.defects']);

        $rows = $run->cases->map(fn (TestRunCase $case): array => $this->caseRow($case, $showDefects));

        return [
            'run' => $run,
            'rows' => $rows,
            'summary' => $this->caseSummary($rows),
        ];
    }

    /**
     * CSV column order for the run evidence sheet.
     *
     * @return list<string>
     */
    public function csvHeaderForRun(bool $showDefects): array
    {
        $header = ['Run', 'Run name', 'Run status', 'Position', 'Case title', 'Severity', 'Steps', 'Result', 'Notes', 'Recorded by', 'Recorded at'];

        if ($showDefects) {
            $header[] = 'Defects';
        }

        return $header;
    }

    /**
     * One CSV line for a frozen case.
     *
     * @return list<string|int>
     */
    public function csvRowForRun(TestRun $run, TestRunCase $case, bool $showDefects): array
    {
        $row = $this->caseRow($case, $showDefects);

        $line = [
            $run->displayKey(),
            $run->name,
            ucfirst($run->status),
            $row['position'],
            $row['title'],
            ucfirst($row['severity']),
            $this->stepsText($row['steps']),
            $row['status_label'],
            $row['notes'] ?? '',
            $row['recorder'] ?? '',
            $this->csvDateTime($row['recorded_at']),
        ];

        if ($showDefects) {
            $line[] = $this->defectsText($row['defects']);
        }

        return $line;
    }

    // ---- One project ---------------------------------------------------

    /**
     * Paginated runs plus their report rows and the project summary.
     *
     * @return array{runs: LengthAwarePaginator, rows: Collection<int, array{run: TestRun, cases: int, passed: int, failed: int, blocked: int, skipped: int, not_run: int, recorded: int, pass_rate: string|null, open_defects: int|null}>, summary: array{runs: int, pass_rate: string|null, latest_run: TestRun|null, open_defects: int|null, results: list<array{key: string, label: string, count: int}>}}
     */
    public function forProject(Project $project, bool $showDefects, string $pageName = 'runs_page'): array
    {
        $runs = $this->runsWithCounts($project)
            ->paginate(self::RUNS_PER_PAGE, ['*'], $pageName)
            ->withQueryString();

        $openDefects = $this->openDefectsByRun($runs->getCollection()->pluck('id')->all());

        $rows = $runs->getCollection()
            ->map(fn (TestRun $run): array => $this->runRow($run, $openDefects->get($run->id, 0), $showDefects));

        return [
            'runs' => $runs,
            'rows' => $rows,
            'summary' => $this->projectSummary($project, $showDefects),
        ];
    }

    /**
     * Every run as a report row, streamed newest first for the CSV export so
     * the export never loads the whole history into memory.
     *
     * @return LazyCollection<int, array{run: TestRun, cases: int, passed: int, failed: int, blocked: int, skipped: int, not_run: int, recorded: int, pass_rate: string|null, open_defects: int|null}>
     */
    public function projectRowCursor(Project $project, bool $showDefects): LazyCollection
    {
        $openDefects = $showDefects
            ? $this->openDefectsByRun($project->testRuns()->pluck('id')->all())
            : collect();

        return $this->runsWithCounts($project)
            ->lazy(200)
            ->map(fn (TestRun $run): array => $this->runRow($run, $openDefects->get($run->id, 0), $showDefects));
    }

    /**
     * CSV column order for the project runs report.
     *
     * @return list<string>
     */
    public function csvHeaderForProject(bool $showDefects): array
    {
        $header = ['Run', 'Run name', 'Run status', 'Started', 'Completed', 'Cases', 'Passed', 'Failed', 'Blocked', 'Skipped', 'Not run', 'Pass rate'];

        if ($showDefects) {
            $header[] = 'Open defects';
        }

        return $header;
    }

    /**
     * One CSV line for a project report row.
     *
     * @param  array{run: TestRun, cases: int, passed: int, failed: int, blocked: int, skipped: int, not_run: int, recorded: int, pass_rate: string|null, open_defects: int|null}  $row
     * @return list<string|int>
     */
    public function csvRowForProject(array $row, bool $showDefects): array
    {
        $run = $row['run'];

        $line = [
            $run->displayKey(),
            $run->name,
            ucfirst($run->status),
            $this->csvDateTime($run->started_at),
            $this->csvDateTime($run->completed_at),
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

        return $line;
    }

    // ---- Internals -----------------------------------------------------

    /**
     * One frozen case shaped for both the view and the CSV.
     *
     * @return array{position: int, title: string, severity: string, status: string, status_label: string, notes: string|null, recorder: string|null, recorded_at: Carbon|null, steps: array<int, array{action: string, expected_result: string|null}>, defects: Collection<int, Defect>}
     */
    private function caseRow(TestRunCase $case, bool $showDefects): array
    {
        $result = $case->result;
        $status = $result?->status ?? TestResult::STATUS_NOT_RUN;

        return [
            'position' => (int) $case->position,
            'title' => (string) $case->title,
            'severity' => (string) $case->severity,
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status],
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

    /**
     * Case total plus a count per result status, in canonical order.
     *
     * @param  Collection<int, array{status: string}>  $rows
     * @return array{total: int, results: list<array{key: string, label: string, count: int}>}
     */
    private function caseSummary(Collection $rows): array
    {
        $counts = array_fill_keys(array_keys(self::STATUS_LABELS), 0);

        foreach ($rows as $row) {
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
        }

        return [
            'total' => $rows->count(),
            'results' => $this->results($counts),
        ];
    }

    /**
     * Runs newest first with per-status case counts in one query.
     */
    private function runsWithCounts(Project $project): HasMany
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
     * Project-wide totals for the summary cards and the results chart.
     *
     * @return array{runs: int, pass_rate: string|null, latest_run: TestRun|null, open_defects: int|null, results: list<array{key: string, label: string, count: int}>}
     */
    private function projectSummary(Project $project, bool $showDefects): array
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
            'results' => $this->results($counts->all()),
        ];
    }

    /**
     * Canonical per-status breakdown, keyed by status code for display.
     *
     * @param  array<string, int|string>  $counts
     * @return list<array{key: string, label: string, count: int}>
     */
    private function results(array $counts): array
    {
        return collect(self::STATUS_LABELS)
            ->map(fn (string $label, string $status): array => [
                'key' => $status,
                'label' => $label,
                'count' => (int) ($counts[$status] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Percentage with one decimal, or null when nothing was recorded.
     */
    private function passRate(int $passed, int $recorded): ?string
    {
        return $recorded === 0 ? null : number_format($passed / $recorded * 100, 1).'%';
    }

    /**
     * Timestamp in the display timezone, or an empty cell.
     */
    private function csvDateTime(?Carbon $at): string
    {
        return $at?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d h:i:s A') ?? '';
    }
}
