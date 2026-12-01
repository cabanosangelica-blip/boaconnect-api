<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResidentAnnouncementResource;
use App\Services\Announcement\AnnouncementService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResidentAnnouncementController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected AnnouncementService $service,
    ) {}

    /**
     * Display published announcements visible to the resident.
     */
    public function index(Request $request)
    {
        $paginator = $this->service->paginateForResident(
            $request->user(),
            max(1, min($request->integer('per_page', 15), 100)),
        );

        return $this->paginated(
            $paginator,
            ResidentAnnouncementResource::collection($paginator),
            'Announcements retrieved successfully.',
        );
    }

    /**
     * Display a published announcement.
     */
    public function show(Request $request, int $announcement)
    {
        $record = $this->service->findForResident(
            $request->user(),
            $announcement,
        );

        return $this->success(
            new ResidentAnnouncementResource($record),
            'Announcement retrieved successfully.',
        );
    }

    /**
     * Display the announcement image.
     */
    public function image(Request $request, int $announcement)
    {
        $record = $this->service->findForResident(
            $request->user(),
            $announcement,
        );

        abort_unless($record->image_path, 404);

        $disk = Storage::disk(config('filesystems.document_disk'));

        abort_unless($disk->exists($record->image_path), 404);

        return $disk->response(
            $record->image_path,
            $record->image_filename,
            [],
            'inline',
        );
    }

    /**
     * Download the announcement PDF attachment.
     */
    public function attachment(Request $request, int $announcement)
    {
        $record = $this->service->findForResident(
            $request->user(),
            $announcement,
        );

        abort_unless($record->attachment_path, 404);

        $disk = Storage::disk(config('filesystems.document_disk'));

        abort_unless($disk->exists($record->attachment_path), 404);

        return $disk->download(
            $record->attachment_path,
            $record->attachment_filename,
        );
    }
}
