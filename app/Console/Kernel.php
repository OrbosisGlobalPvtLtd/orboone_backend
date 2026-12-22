<?php

namespace App\Console;

use App\Console\Commands\AccrueMonthlyLeaveCommand;
use App\Console\Commands\AttendanceBackfillShiftAssignments;
use App\Console\Commands\AttendanceLeave;
use App\Console\Commands\DispatchPermanentActivationNotifications;
use App\Console\Commands\ActivateScheduledProbationEmployees;
use App\Console\Commands\ActivateScheduledPermanentEmployees;
use App\Console\Commands\HRMS\AutoBlockMissedPunchIns;
use App\Console\Commands\HRMS\AutoCloseBlockedAttendance;
use App\Console\Commands\HRMS\ExpireCompOffs;
use App\Console\Commands\HRMS\ProcessHolidayWorkCompOffs;
use App\Console\Commands\HRMS\GenerateLeaveAllocations;
use App\Console\Commands\HRMS\GenerateMonthlyAttendanceSummary;
use App\Console\Commands\HRMS\LapseYearEndLeaves;
use App\Console\Commands\HRMS\LapseLedgerBalances;
use App\Console\Commands\HRMS\ProcessMissedPunches as HRMSProcessMissedPunches;
use App\Console\Commands\HRMS\RepairAttendanceStatus;
use App\Console\Commands\HRMS\RecalculateLeaveBalances;
use App\Console\Commands\HRMS\AutoExpirePendingLeavesCommand;
use App\Console\Commands\HRMS\SendTodayHolidayNotifications;
use App\Console\Commands\LeadManagement\DispatchLeadFollowUpReminders;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        AccrueMonthlyLeaveCommand::class,
        AttendanceLeave::class,
        AutoBlockMissedPunchIns::class,
        AutoCloseBlockedAttendance::class,
        HRMSProcessMissedPunches::class,
        RepairAttendanceStatus::class,
        GenerateLeaveAllocations::class,
        ExpireCompOffs::class,
        ProcessHolidayWorkCompOffs::class,
        LapseYearEndLeaves::class,
        LapseLedgerBalances::class,
        RecalculateLeaveBalances::class,
        GenerateMonthlyAttendanceSummary::class,
        DispatchPermanentActivationNotifications::class,
        AttendanceBackfillShiftAssignments::class,
        ActivateScheduledProbationEmployees::class,
        ActivateScheduledPermanentEmployees::class,
        AutoExpirePendingLeavesCommand::class,
        SendTodayHolidayNotifications::class,
        DispatchLeadFollowUpReminders::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $dbAvailable = fn () => $this->isDatabaseAvailable();

        $schedule->command('attendance:leave')->dailyAt('08:30')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('attendance:mark-holidays')->dailyAt('08:00')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:send-today-holiday-notifications')->dailyAt('08:00')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('attendance:mark-weekoffs')->dailyAt('08:05')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:auto-block-missed-punchins')->everyFiveMinutes()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('attendance:process-late-marks')->dailyAt('11:30')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('attendance:process-working-hours')->hourly()->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('attendance:process-half-days')->dailyAt('21:30')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:process-missed-punches')->everyFiveMinutes()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('attendance:process-lwp')->dailyAt('23:55')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:auto-close-blocked-attendance')->everyFiveMinutes()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:accrue-monthly-leave')
            ->monthlyOn(1, '00:01')
            ->timezone('Asia/Kolkata')
            ->withoutOverlapping()
            ->when($dbAvailable);
        $schedule->command('hrms:leave-generate-allocations')->yearlyOn(1, 1, '00:05')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:comp-offs-expire')->dailyAt('00:20')->timezone('Asia/Kolkata')->when($dbAvailable);
        $schedule->command('hrms:expire-pending-leaves')->dailyAt('00:25')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:process-holiday-work-comp-offs')->everyFiveMinutes()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:leave-recalculate-balances')->dailyAt('00:40')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('notifications:cleanup')->dailyAt('02:30')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('lead-management:dispatch-follow-up-reminders')->everyFiveMinutes()->timezone(config('app.timezone', 'Asia/Kolkata'))->withoutOverlapping()->when($dbAvailable);
        $schedule->command('queue:work --queue=default --stop-when-empty --tries=3 --timeout=90')
            ->everyMinute()
            ->timezone('Asia/Kolkata')
            ->withoutOverlapping()
            ->when($dbAvailable);
        $schedule->command('hrms:lifecycle-reminders')->dailyAt('09:00')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:activate-scheduled-probation')->dailyAt('00:08')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:activate-scheduled-permanent')->hourly()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:dispatch-permanent-activation-notifications')->everyFiveMinutes()->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:leave-lapse-ledger')->dailyAt('00:15')->timezone('Asia/Kolkata')->withoutOverlapping()->when($dbAvailable);
        $schedule->command('hrms:attendance-monthly-summary')->monthlyOn(1, '01:00')->timezone('Asia/Kolkata')->when($dbAvailable);
    }

    private ?bool $dbAvailableCache = null;

    private function isDatabaseAvailable(): bool
    {
        if ($this->dbAvailableCache !== null) {
            return $this->dbAvailableCache;
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                DB::connection()->getPdo();
                return $this->dbAvailableCache = true;
            } catch (\Throwable $e) {
                if ($attempt === 0) {
                    DB::purge();
                    usleep(500000);
                } else {
                    Log::warning('Scheduled tasks skipped: MySQL connection temporarily unavailable.', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $this->dbAvailableCache = false;
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
