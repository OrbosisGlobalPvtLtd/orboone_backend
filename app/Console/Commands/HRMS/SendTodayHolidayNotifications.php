<?php

namespace App\Console\Commands\HRMS;

use App\Models\HRMS\Leave\HolidayM;
use App\Services\HRMS\Notification\NotificationS;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendTodayHolidayNotifications extends Command
{
    protected $signature = 'hrms:send-today-holiday-notifications {date?}';
    protected $description = 'Send notifications to active employees and HR/Admins for today\'s holidays.';

    public function handle(NotificationS $notificationService): int
    {
        $dateStr = $this->argument('date') ?: Carbon::now('Asia/Kolkata')->toDateString();

        $holidays = HolidayM::whereDate('holiday_date', $dateStr)
            ->where('is_active', true)
            ->where('is_working_day_override', false)
            ->get();

        if ($holidays->isEmpty()) {
            $this->info("No active holidays found for {$dateStr}.");
            return self::SUCCESS;
        }

        $totalSent = 0;
        foreach ($holidays as $holiday) {
            $sent = $notificationService->notifyTodayHoliday($holiday);
            $totalSent += $sent;
            $this->info("Sent {$sent} notification(s) for holiday: {$holiday->title} ({$dateStr}).");
        }

        $this->info("Total holiday notifications dispatched: {$totalSent}.");
        return self::SUCCESS;
    }
}

