<?php

namespace Tests\Feature\Projects;

use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\TestCase as TestCaseModel;
use App\Models\TestCaseAttachment;
use App\Models\TestSuite;
use App\Models\User;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestCaseAttachmentHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();

        Storage::fake(TestCaseAttachment::DISK);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        [$project, $case] = $this->projectWithCase();

        $this->post(route('projects.test-cases.attachments.store', [$project, $case]), [
            'file' => $this->fakePng(),
        ])->assertRedirect(route('login'));
    }

    public function test_upload_requires_the_manage_cases_permission(): void
    {
        [$project, $case] = $this->projectWithCase();

        $this->actingAs($this->memberWith($project, ['test_cases.view']))
            ->post(route('projects.test-cases.attachments.store', [$project, $case]), [
                'file' => $this->fakePng(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('test_case_attachments', 0);
    }

    public function test_download_requires_the_view_cases_permission(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $this->actingAs($this->memberWith($project, []))
            ->get(route('projects.test-cases.attachments.download', [$project, $case, $attachment]))
            ->assertForbidden();
    }

    public function test_upload_stores_the_file_and_audits(): void
    {
        [$project, $case] = $this->projectWithCase();

        $this->actingAs($project->owner)
            ->post(route('projects.test-cases.attachments.store', [$project, $case]), [
                'file' => $this->fakePng(),
            ])
            ->assertRedirect(route('projects.testing.index', [
                'project' => $project,
                'suite' => $case->test_suite_id,
            ]));

        $attachment = TestCaseAttachment::query()->firstOrFail();

        $this->assertSame('screenshot.png', $attachment->original_name);
        $this->assertSame($case->id, $attachment->test_case_id);
        $this->assertSame($project->owner->id, $attachment->uploaded_by);
        $this->assertSame('image/png', $attachment->mime_type);
        Storage::disk(TestCaseAttachment::DISK)->assertExists($attachment->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'test_case.attachment_added']);
    }

    public function test_upload_rejects_files_over_the_size_limit(): void
    {
        [$project, $case] = $this->projectWithCase();

        $file = $this->fakePng('huge.png')->size(TestCaseAttachment::MAX_SIZE_KB + 1);

        $this->actingAs($project->owner)
            ->post(route('projects.test-cases.attachments.store', [$project, $case]), ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('test_case_attachments', 0);
        $this->assertSame([], Storage::disk(TestCaseAttachment::DISK)->allFiles());
    }

    public function test_upload_rejects_a_disallowed_file_type(): void
    {
        [$project, $case] = $this->projectWithCase();

        $this->actingAs($project->owner)
            ->post(route('projects.test-cases.attachments.store', [$project, $case]), [
                'file' => UploadedFile::fake()->create('payload.exe', 10),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('test_case_attachments', 0);
        $this->assertSame([], Storage::disk(TestCaseAttachment::DISK)->allFiles());
    }

    public function test_download_returns_the_stored_file(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $response = $this->actingAs($this->memberWith($project, ['test_cases.view']))
            ->get(route('projects.test-cases.attachments.download', [$project, $case, $attachment]));

        $response->assertOk()->assertDownload('screenshot.png');

        $this->assertSame(
            Storage::disk(TestCaseAttachment::DISK)->get($attachment->path),
            $response->streamedContent(),
        );
    }

    public function test_attachment_from_another_case_is_not_found(): void
    {
        [, , $attachment] = $this->projectWithAttachment();

        [$otherProject, $otherCase] = $this->projectWithCase();

        $this->actingAs($otherProject->owner)
            ->get(route('projects.test-cases.attachments.download', [$otherProject, $otherCase, $attachment]))
            ->assertNotFound();
    }

    public function test_delete_removes_the_row_and_the_file(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $this->actingAs($project->owner)
            ->delete(route('projects.test-cases.attachments.destroy', [$project, $case, $attachment]))
            ->assertRedirect();

        $this->assertDatabaseMissing('test_case_attachments', ['id' => $attachment->id]);
        Storage::disk(TestCaseAttachment::DISK)->assertMissing($attachment->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'test_case.attachment_removed']);
    }

    public function test_delete_requires_the_manage_cases_permission(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $this->actingAs($this->memberWith($project, ['test_cases.view']))
            ->delete(route('projects.test-cases.attachments.destroy', [$project, $case, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseHas('test_case_attachments', ['id' => $attachment->id]);
    }

    public function test_deleting_a_case_removes_its_attachment_files(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $this->actingAs($project->owner)
            ->delete(route('projects.test-cases.destroy', [$project, $case]))
            ->assertRedirect();

        $this->assertDatabaseMissing('test_case_attachments', ['id' => $attachment->id]);
        Storage::disk(TestCaseAttachment::DISK)->assertMissing($attachment->path);
    }

    public function test_case_card_lists_attachments_and_hides_upload_from_readers(): void
    {
        [$project, $case, $attachment] = $this->projectWithAttachment();

        $this->actingAs($project->owner)
            ->get(route('projects.testing.index', ['project' => $project, 'suite' => $case->test_suite_id]))
            ->assertOk()
            ->assertSeeText('screenshot.png')
            ->assertSee(route('projects.test-cases.attachments.download', [$project, $case, $attachment]), false)
            ->assertSee('name="file"', false);

        $this->actingAs($this->memberWith($project, ['test_cases.view']))
            ->get(route('projects.testing.index', ['project' => $project, 'suite' => $case->test_suite_id]))
            ->assertOk()
            ->assertSeeText('screenshot.png')
            ->assertDontSee('name="file"', false);
    }

    /**
     * @return array{0: Project, 1: TestCaseModel}
     */
    private function projectWithCase(): array
    {
        $project = Project::factory()->create();
        $suite = TestSuite::factory()->create(['project_id' => $project->id]);
        $case = TestCaseModel::factory()->create([
            'project_id' => $project->id,
            'test_suite_id' => $suite->id,
        ]);

        return [$project, $case];
    }

    /**
     * @return array{0: Project, 1: TestCaseModel, 2: TestCaseAttachment}
     */
    private function projectWithAttachment(): array
    {
        [$project, $case] = $this->projectWithCase();

        $this->actingAs($project->owner)
            ->post(route('projects.test-cases.attachments.store', [$project, $case]), [
                'file' => $this->fakePng(),
            ])
            ->assertRedirect();

        return [$project, $case, TestCaseAttachment::query()->latest('id')->firstOrFail()];
    }

    /**
     * A real 1x1 PNG so content-based MIME detection works without GD.
     */
    private function fakePng(string $name = 'screenshot.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
        );
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function memberWith(Project $project, array $permissionCodes): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'CASE_ATTACHMENT_'.md5(implode('|', $permissionCodes)), 'scope' => 'project'],
            [
                'name' => 'Case attachment test role',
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
