<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\Reporting\TestReport;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export of the project runs report. The report itself renders inside the
 * project page; this controller only streams the export. Gated on
 * viewTestRuns; the defect column additionally requires viewDefects.
 */
class ProjectReportController extends Controller
{
    public function __construct(
        private readonly TestReport $report,
    ) {}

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

            fputcsv($output, $this->report->csvHeaderForProject($showDefects));

            foreach ($this->report->projectRowCursor($project, $showDefects) as $row) {
                fputcsv($output, $this->report->csvRowForProject($row, $showDefects));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
