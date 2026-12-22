<?php

namespace App\Console\Commands;

use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\Employee\EmployeeLifecycleService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ActivateScheduledProbationEmployees extends Command
{
    protected $signature = 'hrms:activate-scheduled-probation';
    protected $description = 'Automatically activates scheduled probation employees when their probation start date is reached';

    public function handle(): int
    {
        $today = Carbon::today('Asia/Kolkata');
        $this->info('Starting scheduled probation activations for: ' . $today->toDateString());

        $candidates = DB::table('employees_new')
            ->where('employees_new.internship_status', 'scheduled_probation')
            ->whereNotNull('employees_new.probation_start_date')
            ->where('employees_new.probation_start_date', '<=', $today->toDateString())
            ->where('employees_new.employment_status', 'active')
            ->where('employees_new.is_active', 1);

        if (Schema::hasTable('employee_profiles')) {
            $candidates->join('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
                ->where('employee_profiles.is_profile_completed', 1)
                ->where('employee_profiles.profile_status', 'approved');
        }

        $successCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $lifecycle = app(EmployeeLifecycleService::class);

        $candidates->select(['employees_new.id', 'employees_new.internship_status', 'employees_new.probation_start_date'])
            ->chunkById(250, function ($batch) use ($lifecycle, &$successCount, &$skippedCount, &$failedCount) {
                foreach ($batch as $candidate) {
                    try {
                        $result = $lifecycle->activateProbation(
                            new EmployeeM(['id' => (int) $candidate->id]),
                            (string) ($candidate->probation_start_date ?? ''),
                            'scheduled'
                        );
                        if (($result['status'] ?? '') === 'activated') {
                            $successCount++;
                        } else {
                            $skippedCount++;
                        }
                    } catch (\Throwable $e) {
                        $failedCount++;
                        Log::error("Scheduled probation activation failed for employee ID {$candidate->id}: " . $e->getMessage(), ['exception' => $e]);
                    }
                }
            }, 'employees_new.id', 'id');

        $this->info("Probation activation complete. Activated: {$successCount}, Skipped: {$skippedCount}, Failed: {$failedCount}");
        return $failedCount > 0 ? self::FAILURE : self::SUCCESS;
    }
}
