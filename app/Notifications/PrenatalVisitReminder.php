<?php

namespace App\Notifications;

use App\Models\PrenatalRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PrenatalVisitReminder extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        protected PrenatalRecord $prenatalRecord,
        protected int $visitNumber,
        protected string $reminderType,
        protected string $scheduledDate,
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    public function toDatabase(object $notifiable): array
    {
        $residentName = $this->prenatalRecord->resident->full_name;

        $date = \Carbon\Carbon::parse($this->scheduledDate)
            ->format('F j, Y');

        $message = match ($this->reminderType) {
            'three_days_before' =>
                "Reminder: {$residentName} has prenatal visit {$this->visitNumber} scheduled in three days, on {$date}.",

            'due_today' =>
                "Your prenatal visit {$this->visitNumber} is scheduled today, {$date}. Please visit your Barangay Health Center.",

            'overdue' =>
                "Prenatal visit {$this->visitNumber} for {$residentName} was scheduled for {$date} and has not yet been recorded. Please follow up.",

            default =>
                "Prenatal visit {$this->visitNumber} reminder for {$residentName}.",
        };

        return [
            'title' => match ($this->reminderType) {
                'three_days_before' => 'Upcoming Prenatal Visit',
                'due_today' => 'Prenatal Visit Due Today',
                'overdue' => 'Overdue Prenatal Visit',
                default => 'Prenatal Visit Reminder',
            },
            'message' => $message,
            'category' => 'prenatal_monitoring',
            'event' => $this->reminderType,
            'action_url' => null,
            'reference' => [
                'type' => 'prenatal_record',
                'id' => $this->prenatalRecord->id,
                'visit_number' => $this->visitNumber,
                'scheduled_date' => $this->scheduledDate,
            ],
        ];
    }
}
