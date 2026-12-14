<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestRun;
use App\Models\TestRunCase;
use App\Services\Reporting\TestReport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read-only evidence sheet for one test run: the frozen snapshot, what each
 * case produced, who recorded it, and which defects it raised. Reads gate on
 * viewTestRuns; defect data additionally requires viewDefects and is omitted
 * (never zeroed) without it.
 */
class TestRunReportController extends Controller
{
    public function __construct(
        private readonly TestReport $report,
    ) {}

    public function show(Project $project, TestRun $testRun): View
    {
        Gate::authorize('viewTestRuns', $project);

        return view('projects.test-runs.report', [
            'project' => $project,
        ] + $this->report->forRun($testRun, Gate::allows('viewDefects', $project)));
    }

    /**
     * CSV export of the same content: one row per frozen case, streamed.
     */
    public function export(Project $project, TestRun $testRun): StreamedResponse
    {
        Gate::authorize('viewTestRuns', $project);

        $showDefects = Gate::allows('viewDefects', $project);

        $filename = 'run-'.$testRun->displayKey().'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($testRun, $showDefects): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, $this->report->csvHeaderForRun($showDefects));

            $testRun->cases()
                ->with(['result.recorder', 'result.defects'])
                ->lazy(200)
                ->each(function (TestRunCase $case) use ($output, $testRun, $showDefects): void {
                    fputcsv($output, $this->report->csvRowForRun($testRun, $case, $showDefects));
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
