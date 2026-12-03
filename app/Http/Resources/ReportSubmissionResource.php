<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportSubmissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'barangay_id' => $this->barangay_id,
            'barangay' => $this->whenLoaded('barangay', function () {
                return $this->barangay ? [
                    'id' => $this->barangay->id,
                    'barangay' => $this->barangay->barangay,
                ] : null;
            }),

            'report_type_id' => $this->report_type_id,
            'report_type' => $this->whenLoaded('reportType', function () {
                return $this->reportType?->report_type;
            }),

            'title' => $this->title,
            'reporting_period' => $this->reporting_period,
            'remarks' => $this->remarks,
            'status' => $this->status,

            'submitted_by' => $this->submitted_by,
            'submitter' => $this->whenLoaded('submitter', function () {
                return $this->submitter ? [
                    'id' => $this->submitter->id,
                    'name' => $this->submitter->name,
                ] : null;
            }),

            'latest_version' => $this->whenLoaded(
                'latestVersion',
                function () {
                    return $this->latestVersion
                        ? $this->versionData($this->latestVersion)
                        : null;
                }
            ),

            'versions' => $this->whenLoaded('versions', function () {
                return $this->versions
                    ->sortBy('version_number')
                    ->values()
                    ->map(fn ($version) => $this->versionData($version));
            }),

            'reviews' => $this->whenLoaded('reviews', function () {
                return $this->reviews
                    ->sortByDesc('created_at')
                    ->values()
                    ->map(fn ($review) => [
                        'id' => $review->id,
                        'version_id' => $review->report_submission_version_id,
                        'version_number' => $review->version?->version_number,
                        'action' => $review->action,
                        'remarks' => $review->remarks,
                        'reviewed_by' => $review->reviewed_by,
                        'reviewer' => $review->reviewer ? [
                            'id' => $review->reviewer->id,
                            'name' => $review->reviewer->name,
                        ] : null,
                        'created_at' => $review->created_at?->toISOString(),
                        'created_at_label' => $review->created_at?->format('M j, Y h:i a') ?? '-',
                    ]);
            }),

            'created_at' => $this->created_at?->toISOString(),
            'created_at_label' => $this->created_at?->format('M j, Y h:i a') ?? '-',
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    protected function versionData($version): array
    {
        return [
            'id' => $version->id,
            'version_number' => $version->version_number,
            'filename' => $version->file_filename,
            'file_url' => route(
                'report-submissions.versions.file',
                [
                    'submission' => $this->id,
                    'version' => $version->id,
                ]
            ),
            'uploaded_by' => $version->uploaded_by,
            'uploader' => $version->uploader ? [
                'id' => $version->uploader->id,
                'name' => $version->uploader->name,
            ] : null,
            'created_at' => $version->created_at?->toISOString(),
            'created_at_label' => $version->created_at?->format('M j, Y h:i a') ?? '-',
        ];
    }
}
