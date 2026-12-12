<?php

namespace App\Console\Commands;

use App\Services\Notifications\BookingReminderService;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:send-reminders {--hours=24 : Lead window in hours (e.g. 24 or 1)}';

    protected $description = 'Send upcoming Arctic Hero booking reminders to opted-in customers';

    public function handle(BookingReminderService $reminderService): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $count = $reminderService->dispatchUpcomingReminders($hours);

        $this->info("Dispatched {$count} upcoming booking reminder(s) for the {$hours}h window.");

        return self::SUCCESS;
    }
}
