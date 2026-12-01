<?php

namespace App\Notifications;

use App\Models\ResidentContactUpdateRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResidentContactUpdateRequestSubmittedInApp extends Notification
{
    use Queueable;

    public function __construct(
        protected ResidentContactUpdateRequest $contactRequest
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $resident = $this->contactRequest->resident;

        $residentName = $resident->full_name;

        $contactType = $this->contactRequest->contact_type === 'email'
            ? 'email address'
            : 'mobile number';

        return [
            'title' => 'New Contact Information Correction Request',
            'message' => "{$residentName} has submitted a request to update their {$contactType}. Please review the request.",
            'category' => 'resident_contact_update',
            'event' => 'submitted',
            'action_url' => '/resident-contact-update-requests',
            'reference' => [
                'type' => 'resident_contact_update_request',
                'id' => $this->contactRequest->id,
            ],
        ];
    }
}
