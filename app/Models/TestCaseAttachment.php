<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded file attached to an authored test case.
 *
 * Files live on the private `local` disk under a generated path; the client
 * filename is display data only and never becomes a path. Reads always go
 * through an authorized controller, never a public URL.
 */
#[Fillable([
    'original_name',
    'path',
    'mime_type',
    'size',
    'uploaded_by',
])]
class TestCaseAttachment extends Model
{
    public const DISK = 'local';

    /**
     * Upload cap in kilobytes (10 MB).
     */
    public const MAX_SIZE_KB = 10240;

    /**
     * Allowed upload extensions. Validation checks the file contents, not the
     * submitted filename.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'csv'];

    /**
     * Get the case the file belongs to.
     */
    public function testCase(): BelongsTo
    {
        return $this->belongsTo(TestCase::class);
    }

    /**
     * Get the account that uploaded the file, including soft-deleted accounts.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    /**
     * Human-readable size for the case card.
     */
    public function displaySize(): string
    {
        $bytes = (int) $this->size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
