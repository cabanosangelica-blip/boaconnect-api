<?php

namespace App\Services\Announcement;

use App\Models\Announcement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AnnouncementFileService
{
    public function uploadImage(
        Announcement $announcement,
        UploadedFile $file,
    ): array {
        return $this->upload(
            $announcement,
            $file,
            'images',
        );
    }

    public function uploadAttachment(
        Announcement $announcement,
        UploadedFile $file,
    ): array {
        return $this->upload(
            $announcement,
            $file,
            'attachments',
            'pdf',
        );
    }

    private function upload(
        Announcement $announcement,
        UploadedFile $file,
        string $directory,
        ?string $forcedExtension = null,
    ): array {
        $uuid = (string) Str::uuid();

        $extension = $forcedExtension
            ?? strtolower($file->getClientOriginalExtension());

        $filename = $file->getClientOriginalName();

        $path = sprintf(
            'announcements/%d/%s/%s.%s',
            $announcement->id,
            $directory,
            $uuid,
            $extension,
        );

        $disk = config('filesystems.document_disk');

        $stored = Storage::disk($disk)->putFileAs(
            dirname($path),
            $file,
            basename($path),
        );

        if (!$stored) {
            throw new RuntimeException('Unable to store announcement file.');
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
}
