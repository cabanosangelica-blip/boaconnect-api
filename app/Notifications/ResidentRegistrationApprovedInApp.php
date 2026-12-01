<?php

namespace App\Notifications;

use App\Models\Resident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResidentRegistrationApprovedInApp extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        protected Resident $resident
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
        $residentName = $this->resident->full_name;

        $household = $this->resident->household;

        $message = "Congratulations, {$residentName}! Your resident registration has been approved. You may now access the available resident services.";

        if ($this->resident->is_household_head && $household) {
            $message .= " Your assigned household number is {$household->household_no}.";
        }

        return [
            'title' => 'Resident Registration Approved',
            'message' => $message,
            'category' => 'resident_registration',
            'event' => 'approved',
            'action_url' => null,
            'reference' => [
                'type' => 'resident',
                'id' => $this->resident->id,
            ],
        ];
    }
}
