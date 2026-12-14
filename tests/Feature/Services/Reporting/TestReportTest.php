<?php

namespace Tests\Feature\Services\Reporting;

use App\Models\Defect;
use App\Models\Project;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\TestRunCase;
use App\Models\User;
use App\Services\Reporting\TestReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_run_summary_counts_each_result_status_in_canonical_order(): void
    {
        $run = TestRun::factory()->create();

        TestResult::factory()->passed()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);
        TestResult::factory()->failed()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);
        TestResult::factory()->skipped()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);
        TestRunCase::factory()->create(['test_run_id' => $run->id]);

        $summary = $this->report()->forRun($run, true)['summary'];

        $this->assertSame(4, $summary['total']);
        $this->assertSame(
            ['passed', 'failed', 'blocked', 'skipped', 'not_run'],
            array_column($summary['results'], 'key'),
        );
        $this->assertSame(
            ['passed' => 1, 'failed' => 1, 'blocked' => 0, 'skipped' => 1, 'not_run' => 1],
            array_column($summary['results'], 'count', 'key'),
        );
    }

    public function test_run_rows_expose_frozen_evidence_with_status_labels(): void
    {
        $run = TestRun::factory()->create();
        $recorder = User::factory()->create(['name' => 'Ada Lovelace']);

        $case = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 2,
            'title' => 'Refund flow',
            'severity' => 'critical',
            'steps' => [
                ['action' => 'Open the refund form', 'expected_result' => 'Form loads'],
                ['action' => 'Submit', 'expected_result' => null],
            ],
        ]);
        TestResult::factory()->passed()->create([
            'test_run_case_id' => $case->id,
            'notes' => 'Total matched',
            'recorded_by' => $recorder->id,
        ]);

        $unrecorded = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => 3,
            'title' => 'Never executed',
        ]);

        $rows = $this->report()->forRun($run, true)['rows'];

        $this->assertSame(2, $rows->firstWhere('title', 'Refund flow')['position']);
        $this->assertSame('critical', $rows->firstWhere('title', 'Refund flow')['severity']);
        $this->assertSame(TestResult::STATUS_PASSED, $rows->firstWhere('title', 'Refund flow')['status']);
        $this->assertSame('Passed', $rows->firstWhere('title', 'Refund flow')['status_label']);
        $this->assertSame('Total matched', $rows->firstWhere('title', 'Refund flow')['notes']);
        $this->assertSame('Ada Lovelace', $rows->firstWhere('title', 'Refund flow')['recorder']);
        $this->assertCount(2, $rows->firstWhere('title', 'Refund flow')['steps']);
        $this->assertSame('Not run', $rows->firstWhere('title', $unrecorded->title)['status_label']);
    }

    public function test_run_csv_row_carries_the_same_evidence_as_the_view_row(): void
    {
        $run = TestRun::factory()->create();

        $case = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'title' => 'Checkout total',
            'steps' => [
                ['action' => 'Open the cart', 'expected_result' => 'Cart loads'],
                ['action' => 'Add an item', 'expected_result' => null],
            ],
        ]);
        $result = TestResult::factory()->failed()->create([
            'test_run_case_id' => $case->id,
            'notes' => 'Off by a cent',
        ]);
        Defect::factory()->forResult($result)->open()->create([
            'project_id' => $run->project_id,
            'sequence' => 1,
            'title' => 'Rounding is wrong',
        ]);

        $report = $this->report();
        $row = $report->csvRowForRun($run->fresh(), $case->fresh(), true);

        $this->assertSame('TR-'.$run->sequence, $row[0]);
        $this->assertSame('Checkout total', $row[4]);
        $this->assertSame('1. Open the cart -> Cart loads; 2. Add an item', $row[6]);
        $this->assertSame('Failed', $row[7]);
        $this->assertSame('Off by a cent', $row[8]);
        $this->assertSame('DEF-1 Rounding is wrong', $row[11]);
    }

    public function test_run_csv_omits_the_defect_column_without_the_defect_ability(): void
    {
        $report = $this->report();

        $header = $report->csvHeaderForRun(false);

        $this->assertCount(11, $header);
        $this->assertNotContains('Defects', $header);
        $this->assertSame('Defects', $report->csvHeaderForRun(true)[11]);
    }

    public function test_project_summary_excludes_not_run_cases_from_the_pass_rate(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);

        TestResult::factory()->passed()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);
        TestResult::factory()->failed()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);
        TestResult::factory()->notRun()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $run->id])->id,
        ]);

        $summary = $this->report()->forProject($project, false)['summary'];

        $this->assertSame(1, $summary['runs']);
        $this->assertSame('50.0%', $summary['pass_rate']);
        $this->assertNull($summary['open_defects']);
        $this->assertSame(1, collect($summary['results'])->firstWhere('key', 'passed')['count']);
        $this->assertSame(1, collect($summary['results'])->firstWhere('key', 'not_run')['count']);
    }

    public function test_project_pass_rate_is_null_when_nothing_was_recorded(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);

        TestRunCase::factory()->create(['test_run_id' => $run->id]);

        $this->assertNull($this->report()->forProject($project, false)['summary']['pass_rate']);
    }

    public function test_project_summary_counts_open_and_in_progress_defects_only(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id]);
        $case = TestRunCase::factory()->create(['test_run_id' => $run->id]);
        $result = TestResult::factory()->failed()->create(['test_run_case_id' => $case->id]);

        Defect::factory()->forResult($result)->open()->create(['project_id' => $project->id, 'sequence' => 1]);
        Defect::factory()->forResult($result)->inProgress()->create(['project_id' => $project->id, 'sequence' => 2]);
        Defect::factory()->forResult($result)->resolved()->create(['project_id' => $project->id, 'sequence' => 3]);

        $this->assertSame(2, $this->report()->forProject($project, true)['summary']['open_defects']);
    }

    public function test_project_rows_stream_newest_first_with_per_status_counts(): void
    {
        $project = Project::factory()->create();
        $older = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $newer = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 2]);

        TestResult::factory()->passed()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $older->id])->id,
        ]);
        TestResult::factory()->blocked()->create([
            'test_run_case_id' => TestRunCase::factory()->create(['test_run_id' => $older->id])->id,
        ]);
        TestRunCase::factory()->create(['test_run_id' => $newer->id]);

        $rows = $this->report()->projectRowCursor($project, false)->all();

        $this->assertSame([2, 1], array_map(fn (array $row): int => $row['run']->sequence, $rows));
        $this->assertSame(1, $rows[1]['passed']);
        $this->assertSame(1, $rows[1]['blocked']);
        $this->assertSame(2, $rows[1]['recorded']);
        $this->assertSame('50.0%', $rows[1]['pass_rate']);
        $this->assertSame(1, $rows[0]['not_run']);
        $this->assertNull($rows[0]['pass_rate']);
        $this->assertNull($rows[0]['open_defects']);
    }

    public function test_project_csv_header_appends_the_defect_column_only_when_shown(): void
    {
        $report = $this->report();

        $this->assertCount(12, $report->csvHeaderForProject(false));
        $this->assertSame('Open defects', $report->csvHeaderForProject(true)[12]);
    }

    private function report(): TestReport
    {
        return $this->app->make(TestReport::class);
    }
}
