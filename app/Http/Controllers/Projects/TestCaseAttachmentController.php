<?php

namespace App\Http\Controllers\Projects;

use App\Actions\ManageTestCaseAttachmentAction;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestCase;
use App\Models\TestCaseAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private attachments on an authored test case. Uploads and removals are the
 * manageTestCases ability; downloads are the read ability. Files are served
 * through this controller only, never from a public URL.
 */
class TestCaseAttachmentController extends Controller
{
    public function __construct(
        private readonly ManageTestCaseAttachmentAction $attachments,
    ) {}

    public function store(Request $request, Project $project, TestCase $testCase): RedirectResponse
    {
        Gate::authorize('manageTestCases', $project);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.TestCaseAttachment::MAX_SIZE_KB,
                'mimes:'.implode(',', TestCaseAttachment::ALLOWED_EXTENSIONS),
            ],
        ]);

        $this->attachments->upload($request->user(), $testCase, $validated['file']);

        return $this->back($project, $testCase, 'Attachment uploaded.');
    }

    public function download(Project $project, TestCase $testCase, TestCaseAttachment $attachment): StreamedResponse
    {
        Gate::authorize('viewTestCases', $project);

        $disk = Storage::disk(TestCaseAttachment::DISK);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, Project $project, TestCase $testCase, TestCaseAttachment $attachment): RedirectResponse
    {
        Gate::authorize('manageTestCases', $project);

        $this->attachments->delete($request->user(), $attachment);

        return $this->back($project, $testCase, 'Attachment removed.');
    }

    private function back(Project $project, TestCase $testCase, string $status): RedirectResponse
    {
        return redirect()
            ->route('projects.testing.index', [
                'project' => $project,
                'suite' => $testCase->test_suite_id,
            ])
            ->with('status', $status);
    }
}
