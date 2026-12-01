<?php

namespace App\Notifications\DocumentRequest;

use App\Models\DocumentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentReleasedInApp extends Notification
{
    use Queueable;

    public function __construct(
        protected DocumentRequest $documentRequest,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $requestNo = $this->documentRequest->request_no;

        return [
            'title' => 'Document Released',
            'message' => "Your document request {$requestNo} has been released.",
            'category' => 'document_request',
            'event' => 'released',
            'action_url' => null,
            'reference' => [
                'type' => 'document_request',
                'id' => $this->documentRequest->id,
                'request_no' => $requestNo,
            ],
        ];
    }
}