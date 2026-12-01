<?php

namespace App\Notifications\DocumentRequest;

use App\Models\DocumentRequest;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentPaymentReceivedInApp extends Notification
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
            'title' => 'Payment Received',

            'message' => "Payment for document request {$requestNo} has been received.",

            'category' => 'document_request',

            'event' => 'payment_received',

            'action_url' => null,

            'reference' => [
                'type' => 'document_request',
                'id' => $this->documentRequest->id,
                'request_no' => $requestNo,
            ],
        ];
    }
}
