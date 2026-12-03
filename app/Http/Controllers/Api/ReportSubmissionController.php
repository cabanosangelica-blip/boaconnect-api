<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportSubmission\ReviewReportSubmissionRequest;
use App\Http\Requests\ReportSubmission\ResubmitReportSubmissionRequest;
use App\Http\Requests\ReportSubmission\StoreReportSubmissionRequest;
use App\Http\Requests\ReportSubmission\UpdateReportSubmissionRequest;
use App\Http\Resources\ReportSubmissionResource;
use App\Constants\Roles;
use App\Models\User;
use App\Models\ReportSubmission;
use App\Notifications\ReportSubmissionInApp;
use App\Services\ReportSubmission\ReportSubmissionService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReportSubmissionController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ReportSubmissionService $service,
    ) {}

    /**
     * Display a paginated listing of report submissions.
     */
    public function index(Request $request)
    {
        $paginator = $this->service->paginate(
            $request->user(),
            $request->only([
                'search',
                'status',
                'report_type_id',
                'barangay_id',
            ]),
            max(1, min($request->integer('per_page', 15), 100)),
        );

        return $this->paginated(
            $paginator,
            ReportSubmissionResource::collection($paginator),
            'Report submissions retrieved successfully.',
        );
    }

    /**
     * Store a newly submitted report.
     */
    public function store(StoreReportSubmissionRequest $request)
    {
        $data = $request->validated();

        $file = $data['file'];
        unset($data['file']);

        $submission = $this->service->store(
            $request->user(),
            $data,
            $file,
        );

        $this->notifyMunicipalReviewers($submission, 'submitted');

        return $this->success(
            new ReportSubmissionResource($submission),
            'Report submitted successfully.',
        );
    }

    /**
     * Display the specified report submission.
     */
    public function show(int $submission)
    {
        $record = $this->service->findForUser(
            request()->user(),
            $submission,
        );

        return $this->success(
            new ReportSubmissionResource($record),
        );
    }

    /**
     * Update the details of a submitted report.
     */
    public function update(
        UpdateReportSubmissionRequest $request,
        int $submission,
    ) {
        $record = $this->service->findForUser(
            $request->user(),
            $submission,
        );

        $data = $request->validated();

        $file = $data['file'] ?? null;
        unset($data['file']);

        $record = $this->service->update(
            $request->user(),
            $record,
            $data,
            $file,
        );

        return $this->success(
            new ReportSubmissionResource($record),
            'Report submission updated successfully.',
        );
    }

    /**
     * Delete a submitted report.
     */
    public function destroy(
        Request $request,
        int $submission,
    ) {
        $record = $this->service->findForUser(
            $request->user(),
            $submission,
        );

        $this->service->delete(
            $request->user(),
            $record,
        );

        return $this->success(
            null,
            'Report submission deleted successfully.',
        );
    }

    /**
     * Upload a corrected version of a returned report.
     */
    public function resubmit(
        ResubmitReportSubmissionRequest $request,
        int $submission,
    ) {
        $record = $this->service->findForUser(
            $request->user(),
            $submission,
        );

        $data = $request->validated();

        $record = $this->service->resubmit(
            $request->user(),
            $record,
            $data['file'],
            $data['remarks'] ?? null,
        );

        $this->notifyMunicipalReviewers($record, 'resubmitted');

        return $this->success(
            new ReportSubmissionResource($record),
            'Corrected report submitted successfully.',
        );
    }

    /**
     * Move a submitted report under review.
     */
    public function startReview(int $submission)
    {
        $record = $this->service->findForUser(
            request()->user(),
            $submission,
        );

        $record = $this->service->startReview(
            request()->user(),
            $record,
        );

        $this->notifyLatestVersionUploader(
            $record,
            'under_review',
        );

        return $this->success(
            new ReportSubmissionResource($record),
            'Report moved under review successfully.',
        );
    }

    /**
     * Accept or return a report submission.
     */
    public function review(
        ReviewReportSubmissionRequest $request,
        int $submission,
    ) {
        $record = $this->service->findForUser(
            $request->user(),
            $submission,
        );

        $data = $request->validated();

        $record = $this->service->review(
            $request->user(),
            $record,
            $data['action'],
            $data['remarks'] ?? null,
        );

        $this->notifyLatestVersionUploader(
            $record,
            $data['action'],
            $data['remarks'] ?? null,
        );

        return $this->success(
            new ReportSubmissionResource($record),
            $data['action'] === 'accepted'
                ? 'Report accepted successfully.'
                : 'Report returned for revision successfully.',
        );
    }

    /**
     * Display a specific PDF version.
     */
    public function file(int $submission, int $version)
    {
        $record = $this->service->findForUser(
            request()->user(),
            $submission,
        );

        $fileVersion = $record->versions()
            ->findOrFail($version);

        $disk = Storage::disk(config('filesystems.document_disk'));

        abort_unless($disk->exists($fileVersion->file_path), 404);

        return $disk->response(
            $fileVersion->file_path,
            $fileVersion->file_filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline',
            ],
        );
    }

    private function notifyMunicipalReviewers(
        ReportSubmission $submission,
        string $event,
    ): void {
        try {
            $submission->loadMissing('barangay');

            $recipients = User::query()
                ->role([
                    Roles::SUPER_ADMIN,
                    Roles::ADMINISTRATOR,
                ])
                ->get();

            Notification::send(
                $recipients,
                new ReportSubmissionInApp($submission, $event),
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function notifyLatestVersionUploader(
        ReportSubmission $submission,
        string $event,
        ?string $remarks = null,
    ): void {
        try {
            $submission->loadMissing([
                'latestVersion.uploader',
                'submitter',
                'barangay',
            ]);

            $recipient = $submission->latestVersion?->uploader
                ?? $submission->submitter;

            $recipient?->notify(
                new ReportSubmissionInApp(
                    $submission,
                    $event,
                    $remarks,
                )
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
