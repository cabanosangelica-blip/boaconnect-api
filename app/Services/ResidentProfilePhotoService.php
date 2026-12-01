<?php

namespace App\Services;

use App\Models\Resident;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ResidentProfilePhotoService
{
    public function upload(
        Resident $resident,
        UploadedFile $file,
    ): Resident {
        $uuid = (string) Str::uuid();

        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        $path = sprintf(
            'resident-profile-photos/%d/%s.%s',
            $resident->id,
            $uuid,
            $extension,
        );

        $disk = config('filesystems.document_disk');

        $storedPath = Storage::disk($disk)->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );

        if (!$storedPath) {
            throw new RuntimeException(
                'Unable to store the profile photo.'
            );
        }

        try {
            $oldPhoto = DB::transaction(function () use (
                $resident,
                $path,
            ) {
                $lockedResident = Resident::query()
                    ->lockForUpdate()
                    ->findOrFail($resident->id);

                $oldPhoto = $lockedResident->profile_photo_path;

                $lockedResident->update([
                    'profile_photo_path' => $path,
                ]);

                return $oldPhoto;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }

        // Delete the previous photo only after the database commits.
        if ($oldPhoto && $oldPhoto !== $path) {
            Storage::disk($disk)->delete($oldPhoto);
        }

        return $resident->refresh();
    }

    public function delete(Resident $resident): void
    {
        $disk = config('filesystems.document_disk');

        $oldPhoto = DB::transaction(function () use ($resident) {
            $lockedResident = Resident::query()
                ->lockForUpdate()
                ->findOrFail($resident->id);

            $oldPhoto = $lockedResident->profile_photo_path;

            $lockedResident->update([
                'profile_photo_path' => null,
            ]);

            return $oldPhoto;
        });

        if ($oldPhoto) {
            Storage::disk($disk)->delete($oldPhoto);
        }
    }

    public function exists(Resident $resident): bool
    {
        if (!$resident->profile_photo_path) {
            return false;
        }

        return Storage::disk(
            config('filesystems.document_disk')
        )->exists($resident->profile_photo_path);
    }
}
