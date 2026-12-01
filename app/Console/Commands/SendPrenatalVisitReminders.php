<?php

namespace App\Console\Commands;

use App\Constants\Roles;
use App\Models\PrenatalRecord;
use App\Models\User;
use App\Notifications\PrenatalVisitReminder;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendPrenatalVisitReminders extends Command
{
    protected $signature = 'prenatal:send-visit-reminders';

    protected $description = 'Send automatic prenatal visit reminders';

    private const VISIT_SCHEDULE = [
        1 => 12,
        2 => 20,
        3 => 26,
        4 => 30,
        5 => 34,
        6 => 36,
        7 => 38,
        8 => 40,
    ];

    public function handle(): int
    {
        $today = now('Asia/Manila')->toDateString();

        $records = PrenatalRecord::query()
            ->with(['resident.user'])
            ->whereNotNull('lmp')
            ->where(function ($query) {
                $query->whereNull('pregnancy_outcome')
                    ->orWhere('pregnancy_outcome', '');
            })
            ->get();

        $sent = 0;

        foreach ($records as $record) {
            foreach (self::VISIT_SCHEDULE as $visitNumber => $weeks) {
                // Do not remind for a completed scheduled visit.
                if ($record->visits()
                    ->where('visit_number', $visitNumber)
                    ->exists()) {
                    continue;
                }

                $scheduledDate = Carbon::parse($record->lmp)
                    ->addWeeks($weeks)
                    ->toDateString();

                $reminderType = match ($today) {
                    Carbon::parse($scheduledDate)->subDays(3)->toDateString()
                        => 'three_days_before',

                    $scheduledDate
                        => 'due_today',

                    Carbon::parse($scheduledDate)->addDay()->toDateString()
                        => 'overdue',

                    default => null,
                };

                if (!$reminderType) {
                    continue;
                }

                if ($this->sendReminder(
                    $record,
                    $visitNumber,
                    $reminderType,
                    $scheduledDate
                )) {
                    $sent++;
                }
            }
        }

        $this->info("Processed prenatal reminders. {$sent} reminder(s) sent.");

        return self::SUCCESS;
    }

    private function sendReminder(
        PrenatalRecord $record,
        int $visitNumber,
        string $reminderType,
        string $scheduledDate
    ): bool {
        $residentUser = $record->resident->user;

        $recipients = collect();

        if (
            in_array($reminderType, ['three_days_before', 'due_today'], true)
            && $residentUser
            && $residentUser->is_active
        ) {
            $recipients->push($residentUser);
        }

        if (
            in_array($reminderType, ['three_days_before', 'overdue'], true)
        ) {
            $bhwUsers = User::query()
                ->where('barangay_id', $record->barangay_id)
                ->where('is_active', true)
                ->whereHas('roles', function ($query) {
                    $query->where('name', Roles::BHW_BNS);
                })
                ->get();

            $recipients = $recipients->merge($bhwUsers);
        }

        $recipients = $recipients->unique('id');

        if ($recipients->isEmpty()) {
            return false;
        }

        return DB::transaction(function () use (
            $record,
            $visitNumber,
            $reminderType,
            $scheduledDate,
            $recipients
        ) {
            // Claim this reminder. The unique index prevents duplicates.
            $inserted = DB::table('prenatal_visit_reminders')
                ->insertOrIgnore([
                    'prenatal_record_id' => $record->id,
                    'visit_number' => $visitNumber,
                    'reminder_type' => $reminderType,
                    'scheduled_date' => $scheduledDate,
                    'sent_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            if (!$inserted) {
                return false;
            }

            $notification = new PrenatalVisitReminder(
                $record,
                $visitNumber,
                $reminderType,
                $scheduledDate
            );

            foreach ($recipients as $recipient) {
                $recipient->notify($notification);
            }

            DB::table('prenatal_visit_reminders')
                ->where('prenatal_record_id', $record->id)
                ->where('visit_number', $visitNumber)
                ->where('reminder_type', $reminderType)
                ->update([
                    'sent_at' => now(),
                    'updated_at' => now(),
                ]);

            return true;
        });
    }
}
