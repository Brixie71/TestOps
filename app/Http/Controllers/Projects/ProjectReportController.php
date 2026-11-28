<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Defect;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function show(Project $project): View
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
     * CSV export of the same content: one row per run, all runs.
     */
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

            // Resolve the per-run defect counts once: one grouped query for
            // every run, instead of one query per row while streaming.
            $openDefects = $showDefects
                ? $this->openDefectsByRun($project->testRuns()->pluck('id')->all())
                : collect();

            $this->runsWithCounts($project)
                ->lazy(200)
                ->each(function (TestRun $run) use ($output, $openDefects, $showDefects): void {
                    $row = $this->runRow($run, $openDefects->get($run->id, 0), $showDefects);

                    $line = [
                        $run->displayKey(),
                        $run->name,
                        ucfirst($run->status),
                        $run->started_at?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                        $run->completed_at?->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') ?? '',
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
