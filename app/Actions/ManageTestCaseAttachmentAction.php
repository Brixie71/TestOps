<?php

namespace App\Actions;

use App\Models\TestCase;
use App\Models\TestCaseAttachment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Upload and remove test-case attachments as one audited operation.
 *
 * Files are stored on the private `local` disk under a generated path. The
 * stored file is removed when the row insert or update fails, so a database
 * failure never leaves an unreferenced file behind.
 */
class ManageTestCaseAttachmentAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function upload(User $actor, TestCase $case, UploadedFile $file): TestCaseAttachment
    {
        $path = $file->store('test-case-attachments/'.$case->getKey(), TestCaseAttachment::DISK);

        if (! is_string($path)) {
            throw new RuntimeException('The attachment could not be stored. Try the upload again.');
        }

        try {
            return DB::transaction(function () use ($actor, $case, $file, $path): TestCaseAttachment {
                $attachment = $case->attachments()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => (string) $file->getClientMimeType(),
                    'size' => (int) $file->getSize(),
                    'uploaded_by' => $actor->getKey(),
                ]);

                $this->auditLogger->log(
                    $actor,
                    null,
                    'test_case.attachment_added',
                    null,
                    $this->snapshot($case, $attachment),
                );

                return $attachment;
            });
        } catch (Throwable $exception) {
            Storage::disk(TestCaseAttachment::DISK)->delete($path);

            throw $exception;
        }
    }

    public function delete(User $actor, TestCaseAttachment $attachment): void
    {
        DB::transaction(function () use ($actor, $attachment): void {
            $case = $attachment->testCase;
            $before = $this->snapshot($case, $attachment);

            $attachment->delete();

            $this->auditLogger->log(
                $actor,
                null,
                'test_case.attachment_removed',
                $before,
                null,
            );
        });

        $this->deleteStoredFiles([$attachment->path]);
    }

    /**
     * Remove stored files after their rows are gone (case deletion cascades).
     *
     * @param  list<string>  $paths
     */
    public function deleteStoredFiles(array $paths): void
    {
        $disk = Storage::disk(TestCaseAttachment::DISK);

        foreach ($paths as $path) {
            $disk->delete($path);
        }
    }

    /**
     * Auditable business snapshot: names and sizes only, never file content.
     *
     * @return array<string, mixed>
     */
    private function snapshot(TestCase $case, TestCaseAttachment $attachment): array
    {
        return [
            'project_id' => $case->project_id,
            'test_case_id' => $case->getKey(),
            'sequence' => $case->sequence,
            'attachment_id' => $attachment->getKey(),
            'original_name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
        ];
    }
}
