<?php

namespace App\Notifications;

use App\Models\Resident;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResidentRegistrationSubmittedInApp extends Notification
{
    use Queueable;

    public function __construct(
        protected Resident $resident
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New Resident Registration',
            'message' => "{$this->resident->full_name} has submitted a new resident registration and is awaiting verification.",
            'category' => 'resident_registration',
            'event' => 'submitted',
            'action_url' => '/resident-registrations',
            'reference' => [
                'type' => 'resident',
                'id' => $this->resident->id,
            ],
        ];
    }
}
