<?php

namespace Tests\Feature\Projects;

use App\Models\Defect;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\TestResult;
use App\Models\TestRun;
use App\Models\TestRunCase;
use App\Models\User;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The project runs report renders inside projects.show for run viewers; the
 * CSV export streams the same rows. Both gate on viewTestRuns, and the defect
 * data additionally requires viewDefects.
 */
class ProjectReportHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $project = Project::factory()->create();

        $this->get(route('projects.show', $project))
            ->assertRedirect(route('login'));
    }

    public function test_member_without_the_run_view_permission_sees_the_project_without_the_report(): void
    {
        $project = Project::factory()->create();

        $response = $this->actingAs($this->memberWith($project, ['projects.view']))
            ->get(route('projects.show', $project));

        $response->assertOk();

        $this->assertNull($response->viewData('report'));
        $response->assertDontSee(route('projects.report.export', $project), false);
    }

    public function test_pass_rate_excludes_not_run_and_unrecorded_cases(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);

        $this->caseWithResult($run, 1, TestResult::STATUS_PASSED);
        $this->caseWithResult($run, 2, TestResult::STATUS_FAILED);
        $this->caseWithResult($run, 3, TestResult::STATUS_NOT_RUN);
        $this->caseWithoutResult($run, 4);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.show', $project));

        $response->assertOk()->assertSeeText('50.0%');

        $row = $response->viewData('report')['rows']->first();

        $this->assertSame(4, $row['cases']);
        $this->assertSame(2, $row['recorded']);
        $this->assertSame('50.0%', $row['pass_rate']);
    }

    public function test_pass_rate_renders_an_empty_marker_when_nothing_is_recorded(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $this->caseWithoutResult($run, 1);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.show', $project));

        $response->assertOk()->assertSeeText('—');

        $this->assertNull($response->viewData('report')['summary']['pass_rate']);
        $this->assertNull($response->viewData('report')['rows']->first()['pass_rate']);
    }

    public function test_project_without_runs_shows_the_empty_state(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSeeText('No test runs yet')
            ->assertSeeText('—');
    }

    public function test_latest_run_card_shows_the_highest_sequence(): void
    {
        $project = Project::factory()->create();
        TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1, 'name' => 'Older run']);
        TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 2, 'name' => 'Newest run']);

        $this->actingAs($project->owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSeeText('Latest run')
            ->assertSeeText('TR-2');
    }

    public function test_summary_exposes_the_result_breakdown_for_the_chart(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);

        $this->caseWithResult($run, 1, TestResult::STATUS_PASSED);
        $this->caseWithResult($run, 2, TestResult::STATUS_PASSED);
        $this->caseWithResult($run, 3, TestResult::STATUS_FAILED);
        $this->caseWithoutResult($run, 4);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSeeText('Results by outcome')
            ->assertSee('data-chart="project-results"', false);

        $results = collect($response->viewData('report')['summary']['results'])
            ->pluck('count', 'key')
            ->all();

        $this->assertSame(2, $results[TestResult::STATUS_PASSED]);
        $this->assertSame(1, $results[TestResult::STATUS_FAILED]);
        $this->assertSame(0, $results[TestResult::STATUS_BLOCKED]);
        $this->assertSame(0, $results[TestResult::STATUS_NOT_RUN]);
    }

    public function test_runs_table_paginates_at_fifteen(): void
    {
        $project = Project::factory()->create();

        foreach (range(1, 16) as $sequence) {
            TestRun::factory()->create(['project_id' => $project->id, 'sequence' => $sequence]);
        }

        $response = $this->actingAs($project->owner)
            ->get(route('projects.show', $project));

        $response->assertOk();

        $this->assertCount(15, $response->viewData('report')['rows']);
        $this->assertSame(16, $response->viewData('report')['runs']->total());
    }

    public function test_open_defects_count_only_open_and_in_progress(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $result = $this->caseWithResult($run, 1, TestResult::STATUS_FAILED);

        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);
        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 2,
            'status' => Defect::STATUS_IN_PROGRESS,
        ]);
        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 3,
            'status' => Defect::STATUS_RESOLVED,
        ]);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.show', $project));

        $response->assertOk()->assertSeeText('Open defects');

        $this->assertSame(2, $response->viewData('report')['summary']['open_defects']);
        $this->assertSame(2, $response->viewData('report')['rows']->first()['open_defects']);
    }

    public function test_open_defects_card_is_hidden_without_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $result = $this->caseWithResult($run, 1, TestResult::STATUS_FAILED);

        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);

        $response = $this->actingAs($this->memberWith($project, ['projects.view', 'test_runs.view']))
            ->get(route('projects.show', $project));

        $response->assertOk()->assertDontSeeText('Open defects');

        $this->assertNull($response->viewData('report')['summary']['open_defects']);
        $this->assertNull($response->viewData('report')['rows']->first()['open_defects']);
    }

    public function test_project_page_renders_the_runs_report_only_for_run_viewers(): void
    {
        $project = Project::factory()->create();
        $exportUrl = route('projects.report.export', $project);

        $this->actingAs($this->memberWith($project, ['projects.view', 'test_runs.view']))
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($exportUrl, false)
            ->assertSeeText('Test runs');

        $this->actingAs($this->memberWith($project, ['projects.view']))
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee($exportUrl, false)
            ->assertDontSeeText('Test runs');
    }

    public function test_csv_export_streams_every_run(): void
    {
        $project = Project::factory()->create(['code' => 'PRJ-9001']);

        $first = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1, 'name' => 'Smoke']);
        $this->caseWithResult($first, 1, TestResult::STATUS_PASSED);
        $this->caseWithResult($first, 2, TestResult::STATUS_FAILED);

        $second = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 2, 'name' => 'Regression']);
        $result = $this->caseWithResult($second, 1, TestResult::STATUS_PASSED);

        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);

        $response = $this->actingAs($project->owner)
            ->get(route('projects.report.export', $project));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString(
            'project-PRJ-9001-runs-',
            (string) $response->headers->get('content-disposition'),
        );

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame(
            ['Run', 'Run name', 'Run status', 'Started', 'Completed', 'Cases', 'Passed', 'Failed', 'Blocked', 'Skipped', 'Not run', 'Pass rate', 'Open defects'],
            $rows[0],
        );
        $this->assertCount(3, $rows);
        $this->assertSame('TR-2', $rows[1][0]);
        $this->assertSame('100.0%', $rows[1][11]);
        $this->assertSame('1', $rows[1][12]);
        $this->assertSame('TR-1', $rows[2][0]);
        $this->assertSame('50.0%', $rows[2][11]);
        $this->assertSame('0', $rows[2][12]);
    }

    public function test_csv_export_omits_the_defect_column_without_the_defect_view_permission(): void
    {
        $project = Project::factory()->create();
        $run = TestRun::factory()->create(['project_id' => $project->id, 'sequence' => 1]);
        $result = $this->caseWithResult($run, 1, TestResult::STATUS_FAILED);

        Defect::factory()->forResult($result)->create([
            'project_id' => $project->id,
            'sequence' => 1,
            'status' => Defect::STATUS_OPEN,
        ]);

        $response = $this->actingAs($this->memberWith($project, ['test_runs.view']))
            ->get(route('projects.report.export', $project));

        $response->assertOk();

        $rows = array_map(
            'str_getcsv',
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );

        $this->assertSame('Pass rate', $rows[0][11]);
        $this->assertCount(12, $rows[0]);
    }

    public function test_csv_export_requires_the_run_view_permission(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.report.export', $project))
            ->assertForbidden();
    }

    private function caseWithResult(TestRun $run, int $position, string $status): TestResult
    {
        $runCase = TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => $position,
        ]);

        return TestResult::factory()->create([
            'test_run_case_id' => $runCase->id,
            'status' => $status,
        ]);
    }

    private function caseWithoutResult(TestRun $run, int $position): TestRunCase
    {
        return TestRunCase::factory()->create([
            'test_run_id' => $run->id,
            'position' => $position,
        ]);
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function memberWith(Project $project, array $permissionCodes): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'PROJECT_REPORT_'.md5(implode('|', $permissionCodes)), 'scope' => 'project'],
            [
                'name' => 'Project report test role',
                'description' => 'Test helper project role.',
            ],
        );

        $role->permissions()->sync(
            Permission::query()->whereIn('code', $permissionCodes)->pluck('id')->all(),
        );

        $member = User::factory()->create();

        $project->members()->attach($member->id, ['role_id' => $role->id]);

        return $member;
    }
}
