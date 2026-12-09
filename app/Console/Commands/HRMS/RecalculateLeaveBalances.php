<?php

namespace App\Console\Commands\HRMS;

use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveMonthlyBalanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RecalculateLeaveBalances extends Command
{
    protected $signature = 'hrms:leave-recalculate-balances {--year=} {--employee_id=}';
    protected $description = 'Recalculate leave balances from approved leave requests.';

    public function handle(LeaveAllocationService $allocationService, LeaveMonthlyBalanceService $monthlyBalanceService): int
    {
        $now = Carbon::now('Asia/Kolkata');
        $year = (int) ($this->option('year') ?: $now->year);
        $throughMonth = $year < $now->year ? 12 : $now->month;
        $employees = EmployeeM::query()
            ->when($this->option('employee_id'), fn ($query) => $query->where('id', $this->option('employee_id')))
            ->when(! $this->option('employee_id'), function ($query) {
                $query->where('is_active', 1)
                    ->where('employment_status', 'active');
            })
            ->get();

        foreach ($employees as $employee) {
            $allocationService->recalculateForEmployee($employee, $year);
            try {
                $monthlyBalanceService->rebuildEmployeeThrough($employee, $year, $throughMonth);
            } catch (\Throwable $e) {
                Log::warning("Monthly balance rebuild failed for employee {$employee->id}: {$e->getMessage()}");
            }
        }

        $this->info("Recalculated leave balances for {$employees->count()} employee(s).");
        return self::SUCCESS;
    }
}
