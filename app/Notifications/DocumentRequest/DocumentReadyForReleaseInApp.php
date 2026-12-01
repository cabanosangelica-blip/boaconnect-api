<?php

namespace App\Notifications\DocumentRequest;

use App\Models\DocumentRequest;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentReadyForReleaseInApp extends Notification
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

        return [
            'title' => 'Document Ready for Release',

            'message' => "Your document request {$requestNo} has been signed and is ready for release.",

            'category' => 'document_request',

            'event' => 'ready_for_release',

            'action_url' => null,

            'reference' => [
                'type' => 'document_request',
                'id' => $this->documentRequest->id,
                'request_no' => $requestNo,
            ],
        ];
    }
}
