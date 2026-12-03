<?php

namespace App\Services\ReportSubmission;

use App\Models\ReportSubmission;
use App\Models\ReportSubmissionVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ReportSubmissionFileService
{
    public function upload(
        ReportSubmission $submission,
        int $versionNumber,
        UploadedFile $file,
    ): array {
        $uuid = (string) Str::uuid();

        $filename = $file->getClientOriginalName();

        $path = sprintf(
            'report-submissions/%d/version-%d/%s.pdf',
            $submission->id,
            $versionNumber,
            $uuid,
        );

        $disk = config('filesystems.document_disk');

        $stored = Storage::disk($disk)->putFileAs(
            dirname($path),
            $file,
            basename($path),
        );

        if (!$stored) {
            throw new RuntimeException(
                'Unable to store report submission file.'
            );
        }

        return [
            'path' => $path,
            'filename' => $filename,
        ];
    }

    public function delete(?string $path): void
    {
        if (!$path) {
            return;
        }

        Storage::disk(config('filesystems.document_disk'))
            ->delete($path);
    }

    public function exists(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        return Storage::disk(config('filesystems.document_disk'))
            ->exists($path);
    }

    public function deleteVersion(
        ReportSubmissionVersion $version,
    ): void {
        $this->delete($version->file_path);
    }
}
