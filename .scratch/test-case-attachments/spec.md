# Test-case attachments — Specification

Status: **Implemented** (2026-11-28)
Feature slug: `test-case-attachments`

## 1. Objective

Let a case author attach evidence (screenshots, PDFs, text) to a test case and let anyone who can read the case download it. Files are private: every read goes through an authorized controller.

## 2. Non-goals

- Attachments on runs, results, or defects; only authored cases.
- Image previews, thumbnails, inline rendering, or drag-and-drop upload.
- Versioning, replacement, bulk upload, or virus scanning.
- Public URLs, S3, or any new dependency.
- Attachments on frozen run snapshots; runs stay immutable.

## 3. Decisions (approved)

| Decision | Value |
| --- | --- |
| Disk | `local` (private, `storage/app/private`); never the `public` disk |
| Max size | 10 MB per file |
| Allowed types | `jpg`, `jpeg`, `png`, `gif`, `webp`, `pdf`, `txt`, `csv` |
| Upload | `manageTestCases` |
| Download | `viewTestCases` |
| Delete | `manageTestCases` |
| File naming | Generated path `test-case-attachments/{test_case_id}/{random}.{ext}`; the client filename is stored only as `original_name` |
| Delivery | `Content-Disposition: attachment`; never inline |
| Audit | `test_case.attachment_added` / `test_case.attachment_removed` with name, mime, size — never file bytes |

## 4. Data

Table `test_case_attachments`:

| Column | Definition | Notes |
| --- | --- | --- |
| `id` | `$table->id()` | |
| `test_case_id` | `foreignId(...)->constrained()->cascadeOnDelete()` | Deleting a case deletes its rows |
| `original_name` | `string()` | Escaped in the UI; never used as a path |
| `path` | `string()` | Relative to the `local` disk root |
| `mime_type` | `string(127)` | Client-reported MIME, informational |
| `size` | `unsignedBigInteger()` | Bytes |
| `uploaded_by` | `foreignId(...)->nullable()->constrained('users')->nullOnDelete()` | Survives account deletion |
| `created_at` / `updated_at` | `timestamps()` | |

Index on `test_case_id` comes with the foreign key.

## 5. Behavior

- Upload validates size and type, stores the file under a generated path, inserts the row, and audits. A failed insert deletes the stored file.
- Download streams the stored file with the original name; a missing file on disk is a 404.
- Delete removes the row, then the file, and audits. If the file is already gone the row still goes.
- Case deletion purges every attachment file before the rows cascade, so no orphan files remain.
- Project deletion is already refused while any case exists, so attachments inherit that retention rule.

## 6. UI

Inside each case card on `projects/{project}/testing`:

- An "Attachments" block listing name (download link), size, uploader, and upload time.
- When `manageTestCases`: a file input with an "Upload" button, and a "Remove" button per file.
- The block is omitted entirely when the case has no attachments and the viewer cannot upload.

## 7. Routes

```php
Route::post('projects/{project}/test-cases/{testCase}/attachments', [TestCaseAttachmentController::class, 'store'])
    ->scopeBindings()->name('projects.test-cases.attachments.store');
Route::get('projects/{project}/test-cases/{testCase}/attachments/{attachment}', [TestCaseAttachmentController::class, 'download'])
    ->scopeBindings()->name('projects.test-cases.attachments.download');
Route::delete('projects/{project}/test-cases/{testCase}/attachments/{attachment}', [TestCaseAttachmentController::class, 'destroy'])
    ->scopeBindings()->name('projects.test-cases.attachments.destroy');
```

`{attachment}` resolves through `TestCase::attachments()`, so a file from another case or project is a 404.

## 8. Verification

New `tests/Feature/Projects/TestCaseAttachmentHttpTest.php` using `Storage::fake('local')`:

- guest redirected; reader without `manageTestCases` cannot upload (403); reader without `viewTestCases` cannot download (403)
- upload stores the file on the `local` disk, creates the row, and audits
- oversized and disallowed types are rejected (422) and leave no row or file
- download returns the stored bytes with the original filename
- attachment from another case/project is a 404
- delete removes the row and the file, and is refused without `manageTestCases`
- case deletion removes its attachment files

Then Pint, the full suite, docs, and the graph refresh.
