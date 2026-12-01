<?php

namespace App\Services\DocumentLogo;

use App\Models\DocumentLogo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentLogoFileService
{
    protected function disk(): string
    {
        return config('filesystems.document_disk');
    }

    public function upload(
        UploadedFile $file,
        string $position,
        ?int $barangayId = null,
    ): array {
        $uuid = (string) Str::uuid();

        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        $scope = $barangayId
            ? "barangays/{$barangayId}"
            : 'municipality';

        $path = sprintf(
            'document-logos/%s/%s/%s.%s',
            $position,
            $scope,
            $uuid,
            $extension,
        );

        $stored = Storage::disk($this->disk())->putFileAs(
            dirname($path),
            $file,
            basename($path),
        );

        if (! $stored) {
            throw new \RuntimeException(
                'Unable to upload the document logo.'
            );
        }

        return [
            'path' => $path,
            'filename' => $file->getClientOriginalName(),
        ];
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk($this->disk())->delete($path);
    }

    public function exists(DocumentLogo $logo): bool
    {
        return Storage::disk($this->disk())
            ->exists($logo->file_path);
    }

    public function response(DocumentLogo $logo)
    {
        $disk = Storage::disk($this->disk());

        abort_unless(
            $disk->exists($logo->file_path),
            404,
            'Document logo file not found.'
        );

        return $disk->response(
            $logo->file_path,
            $logo->file_name,
            [
                'Content-Disposition' => 'inline',
            ]
        );
    }
}
