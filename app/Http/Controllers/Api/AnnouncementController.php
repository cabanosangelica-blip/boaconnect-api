<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Http\Requests\Announcement\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Services\Announcement\AnnouncementService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected AnnouncementService $service,
    ) {}

    /**
     * Display a paginated listing of announcements.
     */
    public function index(Request $request)
    {
        $paginator = $this->service->paginate(
            $request->user(),
            $request->only([
                'search',
                'status',
                'barangay_id',
            ]),
            max(1, min($request->integer('per_page', 15), 100)),
        );

        return $this->paginated(
            $paginator,
            AnnouncementResource::collection($paginator),
            'Announcements retrieved successfully.',
        );
    }

    /**
     * Store a newly created announcement.
     */
    public function store(StoreAnnouncementRequest $request)
    {
        $announcement = $this->service->store(
            $request->user(),
            $request->validated(),
        );

        return $this->success(
            new AnnouncementResource($announcement),
            'Announcement created successfully.',
        );
    }

    /**
     * Display the specified announcement.
     */
    public function show(int $announcement)
    {
        $record = $this->service->findForAdmin(
            request()->user(),
            $announcement,
        );

        return $this->success(
            new AnnouncementResource($record),
        );
    }

    /**
     * Update the specified announcement.
     */
    public function update(
        UpdateAnnouncementRequest $request,
        int $announcement,
    ) {
        $record = $this->service->update(
            $request->user(),
            $announcement,
            $request->validated(),
        );

        return $this->success(
            new AnnouncementResource($record),
            'Announcement updated successfully.',
        );
    }

    /**
     * Publish the specified announcement.
     */
    public function publish(int $announcement)
    {
        $record = $this->service->publish(
            request()->user(),
            $announcement,
        );

        return $this->success(
            new AnnouncementResource($record),
            'Announcement published successfully.',
        );
    }

    /**
     * Archive the specified announcement.
     */
    public function archive(int $announcement)
    {
        $record = $this->service->archive(
            request()->user(),
            $announcement,
        );

        return $this->success(
            new AnnouncementResource($record),
            'Announcement archived successfully.',
        );
    }

    /**
     * Remove the specified announcement.
     */
    public function destroy(int $announcement)
    {
        $this->service->destroy(
            request()->user(),
            $announcement,
        );

        return $this->success(
            [],
            'Announcement deleted successfully.',
        );
    }

    public function image(int $announcement)
    {
        $record = $this->service->findForAdmin(
            request()->user(),
            $announcement
        );

        abort_unless($record->image_path, 404);

        $disk = Storage::disk(config('filesystems.document_disk'));

        abort_unless($disk->exists($record->image_path), 404);

        return $disk->response(
            $record->image_path,
            $record->image_filename,
            ['Content-Disposition' => 'inline']
        );
    }

    public function attachment(int $announcement)
    {
        $record = $this->service->findForAdmin(
            request()->user(),
            $announcement
        );

        abort_unless($record->attachment_path, 404);

        $disk = Storage::disk(config('filesystems.document_disk'));

        abort_unless($disk->exists($record->attachment_path), 404);

        return $disk->download(
            $record->attachment_path,
            $record->attachment_filename
        );
    }
}
