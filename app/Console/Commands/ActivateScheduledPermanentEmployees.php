<?php

namespace App\Console\Commands;

use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\Employee\EmployeeLifecycleService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ActivateScheduledPermanentEmployees extends Command
{
    protected $signature = 'hrms:activate-scheduled-permanent';
    protected $description = 'Automatically activates scheduled permanent employees on their confirmation effective date';

    public function handle(): int
    {
        $today = Carbon::today('Asia/Kolkata');
        $this->info('Starting scheduled permanent activations for: ' . $today->toDateString());

        $candidates = DB::table('employees_new')
            ->where('employees_new.employee_stage', 'probation')
            ->where('employees_new.employment_status', 'active')
            ->where(function ($q) use ($today) {
                $q->where(function ($scheduled) use ($today) {
                    $scheduled->where('employees_new.probation_status', 'scheduled_permanent')
                        ->whereNotNull('employees_new.confirmation_effective_date')
                        ->where('employees_new.confirmation_effective_date', '<=', $today->toDateString());
                })->orWhere(function ($expired) use ($today) {
                    $expired->where(function ($status) {
                        $status->whereNotIn('employees_new.probation_status', ['completed', 'confirmed', 'extended', 'scheduled_permanent'])
                            ->orWhereNull('employees_new.probation_status');
                    })
                        ->whereNotNull('employees_new.probation_end_date')
                        ->where('employees_new.probation_end_date', '<', $today->toDateString());
                });
            });

        if (Schema::hasColumn('employees_new', 'is_active')) {
            $candidates->where('employees_new.is_active', 1);
        }

        if (Schema::hasTable('employee_profiles')) {
            $candidates->join('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
                ->where('employee_profiles.is_profile_completed', 1)
                ->where('employee_profiles.profile_status', 'approved');
        }

        $successCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $lifecycle = app(EmployeeLifecycleService::class);
        $candidates->select(['employees_new.id', 'employees_new.probation_status', 'employees_new.confirmation_effective_date'])
            ->chunkById(250, function ($batch) use ($lifecycle, &$successCount, &$skippedCount, &$failedCount) {
                foreach ($batch as $candidate) {
                    try {
                        $source = $candidate->probation_status === 'scheduled_permanent' ? 'scheduled' : 'auto_expiry';
                        $result = $lifecycle->activatePermanent(
                            new EmployeeM(['id' => (int) $candidate->id]),
                            (string) ($candidate->confirmation_effective_date ?? ''),
                            $source
                        );
                        if ($result['status'] === 'activated') $successCount++;
                        else $skippedCount++;
                    } catch (\Throwable $e) {
                        $failedCount++;
                        Log::error("Scheduled permanent activation failed for employee ID {$candidate->id}: " . $e->getMessage(), ['exception' => $e]);
                    }
                }
            }, 'employees_new.id', 'id');

        $this->info("Permanent activation complete. Activated: {$successCount}, Skipped: {$skippedCount}, Failed: {$failedCount}");
        return $failedCount > 0 ? self::FAILURE : self::SUCCESS;
    }
}
