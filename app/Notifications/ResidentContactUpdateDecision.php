<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResidentContactUpdateDecision extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $contactType,
        protected string $requestedContact,
        protected bool $approved,
        protected ?string $rejectionReason = null
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $contactLabel = $this->contactType === 'email'
            ? 'email address'
            : 'mobile number';

        $mail = (new MailMessage)
            ->subject(
                'BOAConnect - Contact Correction Request ' .
                ($this->approved ? 'Approved' : 'Rejected')
            )
            ->greeting('Hello!');

        if ($this->approved) {
            return $mail
                ->line('Good news! Your BOAConnect contact correction request has been approved by your Barangay Secretary.')
                ->line("Your corrected {$contactLabel} is:")
                ->line($this->requestedContact)
                ->line('You may now continue with your BOAConnect resident registration using this contact information.')
                ->line('Thank you for using BOAConnect.')
                ->salutation('BOAConnect Team');
        }

        return $mail
            ->line('Your BOAConnect contact correction request has been reviewed and rejected by your Barangay Secretary.')
            ->line("Requested {$contactLabel}: {$this->requestedContact}")
            ->line('Reason for rejection:')
            ->line($this->rejectionReason ?? 'No reason provided.')
            ->line('If you believe this decision needs clarification, please contact your Barangay Office.')
            ->salutation('BOAConnect Team');
    }
}
