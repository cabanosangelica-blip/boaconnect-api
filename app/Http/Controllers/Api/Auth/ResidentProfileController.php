<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resident\UpdateResidentProfileRequest;
use App\Http\Resources\Resident\ResidentResource;
use App\Services\ResidentService;
use App\Services\ResidentProfilePhotoService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResidentProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ResidentService $service,
        protected ResidentProfilePhotoService $photoService,
    ) {}

    public function update(UpdateResidentProfileRequest $request)
    {
        $resident = $request->user()->resident;

        if (!$resident) {
            return $this->error(
                'Resident record not found.',
                [],
                404
            );
        }

        $resident = $this->service->updateOwnProfile(
            $resident,
            $request->validated()
        );

        return $this->success(
            new ResidentResource($resident),
            'Profile information updated successfully.'
        );
    }

    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'photo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $resident = $request->user()->resident;

        if (!$resident) {
            return $this->error(
                'Resident record not found.',
                [],
                404
            );
        }

        $resident->refresh();

        $resident = $this->photoService->upload(
            $resident,
            $request->file('photo')
        );

        return $this->success(
            new ResidentResource($resident),
            'Profile photo updated successfully.'
        );
    }

    public function showPhoto(Request $request)
    {
        $resident = $request->user()->resident;

        if (!$resident) {
            return $this->error(
                'Resident record not found.',
                [],
                404
            );
        }

        if (!$this->photoService->exists($resident)) {
            return $this->error(
                'Profile photo not found.',
                [],
                404
            );
        }

        return Storage::disk(
            config('filesystems.document_disk')
        )->response(
            $resident->profile_photo_path,
            null,
            [
                'Cache-Control' => 'private, no-store',
            ],
            'inline'
        );
    }
}
