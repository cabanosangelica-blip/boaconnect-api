<?php

namespace App\Services\ReportSubmission;

use App\Models\ReportSubmission;
use App\Models\ReportSubmissionReview;
use App\Models\ReportSubmissionVersion;
use App\Models\User;
use App\Constants\Permissions;
use App\Constants\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReportSubmissionService
{
    public function __construct(
        protected ReportSubmissionFileService $fileService,
    ) {}

    public function paginate(
        User $user,
        array $filters = [],
        int $perPage = 15,
    ): LengthAwarePaginator {
        $this->assertCanView($user);

        $query = ReportSubmission::query()
            ->with([
                'barangay',
                'reportType',
                'submitter',
                'latestVersion.uploader',
            ]);

        $this->applyBarangayScope($query, $user);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('reportType', function ($typeQuery) use ($search) {
                        $typeQuery->where(
                            'report_type',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['report_type_id'])) {
            $query->where(
                'report_type_id',
                $filters['report_type_id']
            );
        }

        if (
            $this->isGlobalManager($user)
            && !empty($filters['barangay_id'])
        ) {
            $query->where(
                'barangay_id',
                $filters['barangay_id']
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    public function findForUser(
        User $user,
        int $submissionId,
    ): ReportSubmission {
        $this->assertCanView($user);

        $query = ReportSubmission::query()
            ->with([
                'barangay',
                'reportType',
                'submitter',
                'versions.uploader',
                'versions.reviews.reviewer',
                'reviews.reviewer',
                'reviews.version',
                'latestVersion.uploader',
            ]);

        $this->applyBarangayScope($query, $user);

        $submission = $query->find($submissionId);

        if (!$submission) {
            throw ValidationException::withMessages([
                'submission' => 'Report submission not found.',
            ]);
        }

        return $submission;
    }

    public function store(
        User $user,
        array $data,
        UploadedFile $file,
    ): ReportSubmission {
        $this->assertCanCreate($user);

        $barangayId = $this->getAssignedBarangayId($user);

        $uploadedPath = null;

        try {
            $submission = DB::transaction(function () use (
                $user,
                $data,
                $file,
                $barangayId,
                &$uploadedPath,
            ) {
                $submission = ReportSubmission::create([
                    'barangay_id' => $barangayId,
                    'report_type_id' => $data['report_type_id'],
                    'title' => $data['title'],
                    'reporting_period' => $data['reporting_period'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                    'status' => 'submitted',
                    'submitted_by' => $user->id,
                ]);

                $uploaded = $this->fileService->upload(
                    $submission,
                    1,
                    $file,
                );

                $uploadedPath = $uploaded['path'];

                $submission->versions()->create([
                    'version_number' => 1,
                    'file_path' => $uploaded['path'],
                    'file_filename' => $uploaded['filename'],
                    'uploaded_by' => $user->id,
                ]);

                return $submission->load([
                    'barangay',
                    'reportType',
                    'submitter',
                    'latestVersion.uploader',
                ]);
            });

            return $submission;
        } catch (Throwable $exception) {
            if ($uploadedPath) {
                $this->fileService->delete($uploadedPath);
            }

            throw $exception;
        }
    }

    public function update(
        User $user,
        ReportSubmission $submission,
        array $data,
        ?UploadedFile $file = null,
    ): ReportSubmission {
        $this->assertCanManageSubmission($user);
        $this->assertBarangayAccess($user, $submission);

        $uploadedPath = null;

        try {
            $updatedSubmission = DB::transaction(function () use (
                $user,
                $submission,
                $data,
                $file,
                &$uploadedPath,
            ) {
                $submission = ReportSubmission::query()
                    ->lockForUpdate()
                    ->findOrFail($submission->id);

                $this->assertSubmissionIsEditable($submission);

                $submission->update([
                    'report_type_id' => $data['report_type_id'],
                    'title' => $data['title'],
                    'reporting_period' => $data['reporting_period'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                ]);

                // Upload a replacement PDF as a new version when provided.
                if ($file) {
                    $versionNumber = (int) $submission->versions()
                        ->max('version_number') + 1;

                    $uploaded = $this->fileService->upload(
                        $submission,
                        $versionNumber,
                        $file,
                    );

                    $uploadedPath = $uploaded['path'];

                    $submission->versions()->create([
                        'version_number' => $versionNumber,
                        'file_path' => $uploaded['path'],
                        'file_filename' => $uploaded['filename'],
                        'uploaded_by' => $user->id,
                    ]);
                }

                return $submission->load([
                    'barangay',
                    'reportType',
                    'submitter',
                    'versions.uploader',
                    'latestVersion.uploader',
                    'reviews.reviewer',
                ]);
            });

            return $updatedSubmission;

        } catch (Throwable $exception) {
            if ($uploadedPath) {
                $this->fileService->delete($uploadedPath);
            }

            throw $exception;
        }
    }

    public function delete(
        User $user,
        ReportSubmission $submission,
    ): void {
        $this->assertCanManageSubmission($user);
        $this->assertBarangayAccess($user, $submission);

        DB::transaction(function () use ($submission) {
            $submission = ReportSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            $this->assertSubmissionIsEditable($submission);

            // Soft delete; retain PDF files and submission history.
            $submission->delete();
        });
    }

    /**
     * Only barangay users who can create submissions may edit or delete.
     * LGU reviewers are not permitted to manage submitted records.
     */
    protected function assertCanManageSubmission(User $user): void
    {
        if ($user->can(Permissions::REPORT_SUBMISSION_REVIEW)) {
            throw new AuthorizationException(
                'LGU reviewers cannot edit or delete report submissions.'
            );
        }

        $this->assertCanCreate($user);
    }

    /**
     * Only submissions that have not entered LGU review can be edited or deleted.
     */
    protected function assertSubmissionIsEditable(
        ReportSubmission $submission,
    ): void {
        if ($submission->status !== 'submitted') {
            throw ValidationException::withMessages([
                'submission' => 'Only submitted reports can be edited or deleted.',
            ]);
        }
    }

    public function resubmit(
        User $user,
        ReportSubmission $submission,
        UploadedFile $file,
        ?string $remarks = null,
    ): ReportSubmission {
        if ($user->can(Permissions::REPORT_SUBMISSION_REVIEW)) {
            throw new AuthorizationException(
                'LGU reviewers cannot upload corrected report versions.'
            );
        }

        $this->assertCanCreate($user);
        $this->assertBarangayAccess($user, $submission);

        $uploadedPath = null;

        try {
            $updatedSubmission = DB::transaction(function () use (
                $user,
                $submission,
                $file,
                $remarks,
                &$uploadedPath,
            ) {
                $submission = ReportSubmission::query()
                    ->lockForUpdate()
                    ->findOrFail($submission->id);

                if ($submission->status !== 'returned') {
                    throw ValidationException::withMessages([
                        'submission' => 'Only returned reports can be resubmitted.',
                    ]);
                }

                $versionNumber = (int) $submission->versions()
                    ->max('version_number') + 1;

                $uploaded = $this->fileService->upload(
                    $submission,
                    $versionNumber,
                    $file,
                );

                $uploadedPath = $uploaded['path'];

                $submission->versions()->create([
                    'version_number' => $versionNumber,
                    'file_path' => $uploaded['path'],
                    'file_filename' => $uploaded['filename'],
                    'uploaded_by' => $user->id,
                ]);

                $submission->update([
                    'status' => 'submitted',
                    'remarks' => $remarks,
                ]);

                return $submission->load([
                    'barangay',
                    'reportType',
                    'submitter',
                    'versions.uploader',
                    'latestVersion.uploader',
                    'reviews.reviewer',
                ]);
            });

            return $updatedSubmission;
        } catch (Throwable $exception) {
            if ($uploadedPath) {
                $this->fileService->delete($uploadedPath);
            }

            throw $exception;
        }
    }

    public function startReview(
        User $user,
        ReportSubmission $submission,
    ): ReportSubmission {
        $this->assertCanReview($user);

        return DB::transaction(function () use ($submission) {
            $submission = ReportSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            if ($submission->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'submission' => 'Only submitted reports can be moved under review.',
                ]);
            }

            $submission->update([
                'status' => 'under_review',
            ]);

            return $submission->load([
                'barangay',
                'reportType',
                'latestVersion',
            ]);
        });
    }

    public function review(
        User $user,
        ReportSubmission $submission,
        string $action,
        ?string $remarks = null,
    ): ReportSubmission {
        $this->assertCanReview($user);

        if (!in_array($action, ['accepted', 'returned'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Invalid review action.',
            ]);
        }

        if ($action === 'returned' && blank($remarks)) {
            throw ValidationException::withMessages([
                'remarks' => 'Remarks are required when returning a report.',
            ]);
        }

        return DB::transaction(function () use (
            $user,
            $submission,
            $action,
            $remarks,
        ) {
            $submission = ReportSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            if ($submission->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'submission' => 'Only reports under review can receive a review decision.',
                ]);
            }

            $version = $submission->latestVersion;

            if (!$version) {
                throw ValidationException::withMessages([
                    'submission' => 'The report has no uploaded PDF version.',
                ]);
            }

            ReportSubmissionReview::create([
                'report_submission_id' => $submission->id,
                'report_submission_version_id' => $version->id,
                'reviewed_by' => $user->id,
                'action' => $action,
                'remarks' => $remarks,
            ]);

            $submission->update([
                'status' => $action,
            ]);

            return $submission->load([
                'barangay',
                'reportType',
                'submitter',
                'versions.uploader',
                'latestVersion',
                'reviews.reviewer',
            ]);
        });
    }

    protected function applyBarangayScope($query, User $user): void
    {
        if ($this->isGlobalManager($user)) {
            return;
        }

        $query->where(
            'barangay_id',
            $this->getAssignedBarangayId($user)
        );
    }

    protected function assertBarangayAccess(
        User $user,
        ReportSubmission $submission,
    ): void {
        if (
            !$this->isGlobalManager($user)
            && $submission->barangay_id !== $this->getAssignedBarangayId($user)
        ) {
            throw ValidationException::withMessages([
                'submission' => 'You are not authorized to access this report submission.',
            ]);
        }
    }

    protected function getAssignedBarangayId(User $user): int
    {
        $barangayId = $user->resident?->barangay_id
            ?? $user->barangay_id;

        if (!$barangayId) {
            throw ValidationException::withMessages([
                'barangay' => 'Your account is not assigned to a barangay.',
            ]);
        }

        return (int) $barangayId;
    }

    protected function isGlobalManager(User $user): bool
    {
        return $user->hasAnyRole([
            Roles::SUPER_ADMIN,
            Roles::ADMINISTRATOR,
        ]);
    }

    protected function assertCanView(User $user): void
    {
        if (!$user->can(Permissions::REPORT_SUBMISSION_VIEW)) {
            abort(403, 'You are not authorized to view report submissions.');
        }
    }

    protected function assertCanCreate(User $user): void
    {
        if (!$user->can(Permissions::REPORT_SUBMISSION_CREATE)) {
            abort(403, 'You are not authorized to submit reports.');
        }
    }

    protected function assertCanReview(User $user): void
    {
        if (!$user->can(Permissions::REPORT_SUBMISSION_REVIEW)) {
            abort(403, 'You are not authorized to review report submissions.');
        }
    }
}
