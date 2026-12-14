<?php

namespace App\Http\Controllers\Projects;

use App\Actions\ManageTestCaseAttachmentAction;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestCase;
use App\Models\TestCaseAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            return $this->back($project, $testCase, error: 'Choose a file to upload.');
        }

        // PHP discards a file above upload_max_filesize before validation runs,
        // which surfaces as a generic "file failed to upload". Name the real
        // limit so the operator knows what to change.
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return $this->back($project, $testCase, error: sprintf(
                'That file is larger than this server accepts (%s). Upload a smaller file or raise PHP\'s upload_max_filesize.',
                ini_get('upload_max_filesize') ?: 'unknown',
            ));
        }

        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                'max:'.TestCaseAttachment::MAX_SIZE_KB,
                'mimes:'.implode(',', TestCaseAttachment::ALLOWED_EXTENSIONS),
            ],
        ]);

        if ($validator->fails()) {
            return $this->back($project, $testCase, error: (string) $validator->errors()->first('file'));
        }

        $this->attachments->upload($request->user(), $testCase, $file);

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

    private function back(
        Project $project,
        TestCase $testCase,
        ?string $status = null,
        ?string $error = null,
    ): RedirectResponse {
        $redirect = redirect()->route('projects.testing.index', [
            'project' => $project,
            'suite' => $testCase->test_suite_id,
        ]);

        if ($status !== null) {
            $redirect->with('status', $status);
        }

        if ($error !== null) {
            $redirect->with('error', $error);
        }

        return $redirect;
    }
}
