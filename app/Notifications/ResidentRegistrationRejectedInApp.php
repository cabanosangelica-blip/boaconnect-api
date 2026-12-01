<?php

namespace App\Notifications;

use App\Models\Resident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResidentRegistrationRejectedInApp extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        protected Resident $resident,
        protected string $rejectionReason
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Resident Registration Rejected',
            'message' => 'Your resident registration was not approved. Please review the reason provided.',
            'category' => 'resident_registration',
            'event' => 'rejected',
            'action_url' => null,
            'reference' => [
                'type' => 'resident',
                'id' => $this->resident->id,
            ],
            'rejection_reason' => $this->rejectionReason,
        ];
    }
}
