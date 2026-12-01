<?php

namespace App\Notifications\DocumentRequest;

use App\Models\DocumentRequest;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentRequestRejectedInApp extends Notification
{
    use Queueable;

    public function __construct(
        protected DocumentRequest $documentRequest,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $requestNo = $this->documentRequest->request_no;
        $remarks = $this->documentRequest->remarks;

        return [
            'title' => 'Document Request Rejected',

            'message' => "Your document request {$requestNo} has been rejected.",

            'category' => 'document_request',

            'event' => 'rejected',

            'action_url' => null,

            'reference' => [
                'type' => 'document_request',
                'id' => $this->documentRequest->id,
                'request_no' => $requestNo,
            ],

            'rejection_reason' => $remarks,
        ];
    }
}
