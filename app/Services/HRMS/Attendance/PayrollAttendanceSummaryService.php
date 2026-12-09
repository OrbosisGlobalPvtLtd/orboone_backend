<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\Attendance\AttendanceM;
use App\Models\HRMS\Attendance\MonthlyAttendanceSummaryM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\Attendance\AttendanceSyncFromLeaveService;
use App\Services\HRMS\Employee\EmployeeEligibilityS;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PayrollAttendanceSummaryService
{
    private ?bool $hasLeaveMonthlyBalancesTable = null;
    private array $holidayDaysCache = [];

    public function __construct(
        private AttendancePayableDayResolver $payableDayResolver,
        private EmployeeEligibilityS $eligibilityService,
        private AttendanceSyncFromLeaveService $leaveSyncService
    ) {
    }

    public function generate(int $month, int $year, ?int $employeeId = null): int
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();
        Cache::remember("att_leave_sync_{$startOfMonth}_{$endOfMonth}", 60, function () use ($startOfMonth, $endOfMonth) {
            $this->leaveSyncService->syncMissingApprovedLeaves($startOfMonth, $endOfMonth);
            return true;
        });

        $employees = EmployeeM::query()
            ->with(['user', 'profile'])
            ->when($employeeId, fn ($query) => $query->where('id', $employeeId))
            ->where(function ($query) {
                $query->where('employment_status', 'active')->orWhereNull('employment_status');
            })
            ->get();

        $eligibleEmployees = $employees->filter(
            fn ($emp) => $this->eligibilityService->canUsePayroll($emp, $month, $year)
        )->values();

        if ($eligibleEmployees->isEmpty()) {
            return 0;
        }

        $eligibleIds = $eligibleEmployees->pluck('id')->all();

        // Batch preload existing monthly summaries and attendance rows to eliminate N+1 queries
        $existingSummaries = MonthlyAttendanceSummaryM::query()
            ->where('month', $month)
            ->where('year', $year)
            ->whereIn('employee_id', $eligibleIds)
            ->get()
            ->keyBy('employee_id');

        $allAttendances = AttendanceM::with('attendanceType')
            ->whereIn('employee_id', $eligibleIds)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get();

        $this->payableDayResolver->preloadForPeriod($eligibleIds, $startOfMonth, $endOfMonth, $allAttendances);
        $attendancesByEmployee = $allAttendances->groupBy('employee_id');

        $count = 0;
        foreach ($eligibleEmployees as $employee) {
            $summary = $existingSummaries->get($employee->id);
            $empAttendances = $attendancesByEmployee->get($employee->id, collect());
            $this->generateForEmployee($employee, $month, $year, $summary, $empAttendances);
            $count++;
        }

        return $count;
    }

    public function generateForEmployee(
        EmployeeM $employee,
        int $month,
        int $year,
        ?MonthlyAttendanceSummaryM $preloadedSummary = null,
        ?Collection $preloadedAttendances = null
    ): MonthlyAttendanceSummaryM {
        $summary = $preloadedSummary ?: MonthlyAttendanceSummaryM::firstOrNew([
            'employee_id' => $employee->id,
            'month' => $month,
            'year' => $year,
        ]);

        if ($summary->exists && $summary->is_locked) {
            return $summary;
        }

        if ($this->hasLeaveMonthlyBalancesTable === null) {
            $this->hasLeaveMonthlyBalancesTable = Schema::hasTable('leave_monthly_balances');
        }

        $leaveBalanceService = app(\App\Services\HRMS\Leave\LeaveMonthlyBalanceService::class);
        if ($this->hasLeaveMonthlyBalancesTable) {
            $leaveBalanceService->rebuildEmployeeThrough($employee, $year, $month);
        }

        if ($preloadedAttendances !== null) {
            $attendances = $preloadedAttendances;
        } else {
            $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
            $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();
            $attendances = AttendanceM::with('attendanceType')
                ->where('employee_id', $employee->id)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->get();
        }

        $leaveRows = $leaveBalanceService->leaveTotalsForEmployeeMonth($employee, $year, $month);

        $present = 0;
        $holidayFromAtt = 0.0;
        $weekOff = 0;
        $absent = 0;
        $halfDays = 0;
        $lwp = (float) ($leaveRows['lwp_days'] ?? 0);

        foreach ($attendances as $attendance) {
            $compOffType = $this->payableDayResolver->compOffWorkedDayType($attendance);
            $code = strtolower((string) optional($attendance->attendanceType)->code);

            if ($compOffType !== null) {
                if ($compOffType === 'holiday') {
                    $holidayFromAtt += 1.0;
                } else {
                    $weekOff += 1;
                }
            } else {
                if ($code === 'present') {
                    $present++;
                } elseif ($code === 'holiday') {
                    $holidayFromAtt += 1.0;
                } elseif ($code === 'week_off') {
                    $weekOff++;
                } elseif ($code === 'absent') {
                    if (! $attendance->is_lwp) {
                        $absent++;
                    }
                }

                if ($attendance->is_half_day) {
                    if (!empty($attendance->leave_request_id)) {
                        $present += 0.5;
                    } else {
                        $halfDays++;
                    }
                }
                if ($attendance->is_lwp && empty($attendance->leave_request_id)) {
                    $lwp += 1.0;
                }
            }
        }

        $tableHolidays = $this->activeHolidayDays($employee, $month, $year);
        $finalHolidays = max($holidayFromAtt, $tableHolidays);
        $missingHolidayDays = max(0.0, $finalHolidays - $holidayFromAtt);

        $attendancePayableDays = $attendances->filter(function (AttendanceM $attendance) {
            $code = strtolower((string) optional($attendance->attendanceType)->code);
            $status = strtolower((string) ($attendance->attendance_status ?? ''));
            if ($attendance->is_half_day || in_array('half_day', [$code, $status], true)) {
                return true;
            }
            return !in_array($code, ['leave'], true) && !in_array($status, ['leave'], true) && empty($attendance->leave_request_id);
        })->sum(function (AttendanceM $attendance) {
            return (float) $this->payableDayResolver->resolve($attendance)['payable_day'];
        });
        $summary->fill([
            'present_days' => $present,
            'paid_leave_days' => (float) ($leaveRows['paid_leave_days'] ?? 0),
            'sick_leave_days' => (float) ($leaveRows['sick_leave_days'] ?? 0),
            'comp_off_days' => (float) ($leaveRows['comp_off_days'] ?? 0),
            'holiday_days' => $finalHolidays,
            'week_off_days' => $weekOff,
            'half_days' => $halfDays,
            'lwp_days' => $lwp,
            'absent_days' => $absent,
            'late_count' => $attendances->where('is_late', true)->count(),
            'early_out_count' => $attendances->where('is_early_out', true)->count(),
            'missed_punch_count' => $attendances->filter(fn ($a) => (bool) ($a->is_missed_punch || $a->missed_punch || $a->attendance_status === 'missed_punch'))->count(),
            'total_work_minutes' => $attendances->sum('total_work_minutes'),
            'payable_days' => max(0, round(
                $attendancePayableDays
                + $missingHolidayDays
                + (float) ($leaveRows['paid_leave_days'] ?? 0)
                + (float) ($leaveRows['sick_leave_days'] ?? 0)
                + (float) ($leaveRows['comp_off_days'] ?? 0),
                2
            )),
        ]);
        $summary->save();

        return $summary;
    }

    private function activeHolidayDays(EmployeeM $employee, int $month, int $year): float
    {
        $cacheKey = "{$year}-{$month}";
        if (array_key_exists($cacheKey, $this->holidayDaysCache)) {
            return $this->holidayDaysCache[$cacheKey];
        }

        if (! Schema::hasTable('holidays')) {
            return $this->holidayDaysCache[$cacheKey] = 0.0;
        }

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();

        $query = DB::table('holidays')
            ->whereBetween('holiday_date', [$startOfMonth, $endOfMonth]);

        if (Schema::hasColumn('holidays', 'is_active')) {
            $query->where('is_active', 1);
        }

        return $this->holidayDaysCache[$cacheKey] = (float) $query->count();
    }

    public function lock(int $month, int $year, int $userId, ?int $employeeId = null): int
    {
        $lockedAt = Carbon::now('Asia/Kolkata');
        $query = MonthlyAttendanceSummaryM::where('month', $month)
            ->where('year', $year)
            ->when($employeeId, fn ($query) => $query->where('employee_id', $employeeId));
        $count = $query->update([
                'is_locked' => true,
                'locked_by_user_id' => $userId,
                'locked_at' => $lockedAt,
            ]);

        if (Schema::hasTable('leave_monthly_balances')) {
            DB::table('leave_monthly_balances')->where('month', $month)->where('year', $year)
                ->when($employeeId, fn ($monthly) => $monthly->where('employee_id', $employeeId))
                ->update(['is_locked' => true, 'locked_at' => $lockedAt, 'locked_by_user_id' => $userId, 'updated_at' => now()]);
        }

        return $count;
    }

    public function unlock(int $month, int $year, ?int $employeeId = null): int
    {
        $query = MonthlyAttendanceSummaryM::where('month', $month)->where('year', $year);
        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($query->where('is_locked', true)->doesntExist()) {
            throw ValidationException::withMessages(['summary' => 'No locked summary found for the selected period.']);
        }

        $count = $query->update([
            'is_locked' => false,
            'locked_by_user_id' => null,
            'locked_at' => null,
        ]);

        if (Schema::hasTable('leave_monthly_balances')) {
            DB::table('leave_monthly_balances')->where('month', $month)->where('year', $year)
                ->when($employeeId, fn ($monthly) => $monthly->where('employee_id', $employeeId))
                ->update(['is_locked' => false, 'locked_at' => null, 'locked_by_user_id' => null, 'updated_at' => now()]);
        }

        return $count;
    }
}
