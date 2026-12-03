<?php

namespace App\Notifications;

use App\Models\ReportSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportSubmissionInApp extends Notification
{
    use Queueable;

    public function __construct(
        protected ReportSubmission $submission,
        protected string $event,
        protected ?string $remarks = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $title = $this->submission->title;
        $barangay = $this->submission->barangay?->barangay ?? 'A barangay';

        $notificationTitle = match ($this->event) {
            'submitted' => 'New Report Submission',
            'resubmitted' => 'Corrected Report Resubmitted',
            'under_review' => 'Report Under Review',
            'accepted' => 'Report Submission Accepted',
            'returned' => 'Report Returned for Revision',
            default => 'Report Submission Update',
        };

        $message = match ($this->event) {
            'submitted' =>
                "{$barangay} submitted a new report: {$title}.",

            'resubmitted' =>
                "{$barangay} resubmitted a corrected version of {$title}.",

            'under_review' =>
                "Your report submission \"{$title}\" is now under review by the LGU.",

            'accepted' =>
                "Your report submission \"{$title}\" has been accepted by the LGU.",

            'returned' =>
                "Your report submission \"{$title}\" was returned for revision by the LGU.",

            default =>
                "There is an update to your report submission: {$title}.",
        };

        if ($this->event === 'returned' && $this->remarks) {
            $message .= " Remarks: {$this->remarks}";
        }

        return [
            'title' => $notificationTitle,
            'message' => $message,
            'category' => 'report_submission',
            'event' => $this->event,
            'action_url' => "/report-submissions/{$this->submission->id}",
            'reference' => [
                'type' => 'report_submission',
                'id' => $this->submission->id,
            ],
            'remarks' => $this->remarks,
        ];
    }
}
