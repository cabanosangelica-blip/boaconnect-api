<?php

namespace App\Notifications\DocumentRequest;

use App\Models\DocumentRequest;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentRequestApprovedInApp extends Notification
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

        $awaitingPayment = $this->documentRequest->isAwaitingPayment();

        return [
            'title' => $awaitingPayment
                ? 'Document Request Approved'
                : 'Awaiting Chairperson\'s Signature',

            'message' => $awaitingPayment
                ? "Your document request {$requestNo} has been approved. Please proceed with payment."
                : "Your document request {$requestNo} has been approved and is awaiting the Chairperson's signature.",

            'category' => 'document_request',

            'event' => $awaitingPayment
                ? 'approved_awaiting_payment'
                : 'approved_awaiting_signature',

            'action_url' => null,

            'reference' => [
                'type' => 'document_request',
                'id' => $this->documentRequest->id,
                'request_no' => $requestNo,
            ],
        ];
    }
}
