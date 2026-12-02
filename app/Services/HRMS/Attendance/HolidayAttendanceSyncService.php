<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\Attendance\AttendanceM;
use App\Models\HRMS\Attendance\AttendanceViolationM;
use App\Models\HRMS\Attendance\MonthlyAttendanceSummaryM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\EnterprisePayroll\EnterprisePayrollRunM;
use App\Services\HRMS\Leave\WeekoffHolidayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Re-syncs attendance and violation records for a date whenever a holiday is
 * created, updated, or deleted, reusing the existing AttendanceService pipeline
 * without duplicating attendance calculation rules.
 */
class HolidayAttendanceSyncService
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly AttendanceRuleResolverService $ruleResolver,
        private readonly WeekoffHolidayService $weekoffHolidayService
    ) {
    }

    /**
     * Sync all eligible attendance records for a date if it is today or in the past.
     *
     * @return array{skipped_future:bool,skipped_payroll_locked:bool,updated:int,skipped_protected:int,date:string}
     */
    public function syncDateIfPastOrToday(string $date): array
    {
        $timezone = $this->attendanceService->attendanceTimezone();
        $targetDate = Carbon::parse($date, $timezone)->toDateString();
        $today = Carbon::now($timezone)->toDateString();

        if ($targetDate > $today) {
            return [
                'skipped_future' => true,
                'skipped_payroll_locked' => false,
                'updated' => 0,
                'skipped_protected' => 0,
                'date' => $targetDate,
            ];
        }

        if ($this->isPayrollLockedForDate($targetDate)) {
            return [
                'skipped_future' => false,
                'skipped_payroll_locked' => true,
                'updated' => 0,
                'skipped_protected' => 0,
                'date' => $targetDate,
            ];
        }

        $dayInfo = $this->weekoffHolidayService->dayInfo($targetDate);
        $attendances = AttendanceM::whereDate('attendance_date', $targetDate)->get();

        $updated = 0;
        $skippedProtected = 0;
        $affectedEmployeeIds = [];

        foreach ($attendances as $attendance) {
            if ($this->isProtectedAttendance($attendance, $targetDate)) {
                $skippedProtected++;
                continue;
            }

            if ($this->syncSingleAttendance($attendance, $targetDate, $dayInfo)) {
                $updated++;
                if ($attendance->employee_id) {
                    $affectedEmployeeIds[] = (int) $attendance->employee_id;
                }
            }
        }

        foreach (array_unique($affectedEmployeeIds) as $employeeId) {
            $this->attendanceService->rebuildEmployeeViolationCycles($employeeId, $targetDate);
        }

        $isFirstHalfOff = ! empty($dayInfo['is_half_day_holiday'])
            && ($dayInfo['holiday_day_mode'] ?? null) === 'first_half_off';
        if ((! empty($dayInfo['is_holiday']) || $isFirstHalfOff) && Schema::hasTable('attendance_violations')) {
            $blockedViolations = AttendanceViolationM::whereDate('violation_date', $targetDate)
                ->where('type', 'blocked_punch')
                ->get();

            $blockedEmpIds = $blockedViolations->pluck('employee_id')->filter()->unique()->all();
            if ($blockedViolations->isNotEmpty()) {
                AttendanceViolationM::whereDate('violation_date', $targetDate)
                    ->where('type', 'blocked_punch')
                    ->delete();

                foreach ($blockedEmpIds as $empId) {
                    $this->attendanceService->rebuildEmployeeViolationCycles((int) $empId, $targetDate);
                }
            }
        }

        return [
            'skipped_future' => false,
            'skipped_payroll_locked' => false,
            'updated' => $updated,
            'skipped_protected' => $skippedProtected,
            'date' => $targetDate,
        ];
    }

    private function syncSingleAttendance(AttendanceM $attendance, string $date, array $dayInfo): bool
    {
        $hasPunchIn = ! empty($attendance->punch_in_time);
        $hasPunchOut = ! empty($attendance->punch_out_time);

        // Full-day holiday
        if (! empty($dayInfo['is_holiday'])) {
            return $this->applyFullDayHoliday($attendance, $hasPunchIn);
        }

        // Half-day holiday or normal working day
        if ($hasPunchIn && $hasPunchOut) {
            $this->attendanceService->calculateWorkingHours($attendance);
            $this->attendanceService->syncAttendanceViolations($attendance->fresh());
            return true;
        }

        // Open punch-in (e.g., today before punch-out)
        if ($hasPunchIn) {
            return $this->syncOpenPunchIn($attendance, $date, $dayInfo);
        }

        // No punch-in: unblock punch_blocked rows if first_half_off was added
        $isFirstHalfOff = ! empty($dayInfo['is_half_day_holiday'])
            && ($dayInfo['holiday_day_mode'] ?? null) === 'first_half_off';
        if ($isFirstHalfOff && ($attendance->is_blocked || $attendance->is_punch_blocked || $attendance->attendance_status === 'punch_blocked')) {
            $attendance->update([
                'attendance_status' => 'unlocked',
                'is_blocked' => false,
                'is_punch_blocked' => false,
                'is_locked' => false,
            ]);
            if (Schema::hasTable('attendance_violations')) {
                AttendanceViolationM::where('attendance_id', $attendance->id)
                    ->where('type', 'blocked_punch')
                    ->delete();
            }
            return true;
        }

        // No punch-in: revert auto_holiday rows if the date became a working day / half-day off
        if ($attendance->attendance_source === 'auto_holiday') {
            $absentTypeId = $this->attendanceService->attendanceType('absent')?->id;
            $attendance->update([
                'attendance_type_id' => $absentTypeId ?: $attendance->attendance_type_id,
                'attendance_status' => 'absent',
                'attendance_source' => 'system_auto',
                'is_lwp' => true,
                'lwp_reason' => 'Absent (Never punched in)',
                'is_half_day' => false,
                'half_day_reason' => null,
                'remarks' => 'Auto marked absent after holiday removal/override.',
            ]);
            return true;
        }

        return false;
    }

    private function applyFullDayHoliday(AttendanceM $attendance, bool $hasPunchIn): bool
    {
        $holidayTypeId = $this->attendanceService->attendanceType('holiday')?->id;
        $presentTypeId = $this->attendanceService->attendanceType('present')?->id;

        if ($hasPunchIn) {
            $attendance->update([
                'attendance_type_id' => $presentTypeId ?: $attendance->attendance_type_id,
                'attendance_status' => 'present',
                'is_half_day' => false,
                'half_day_reason' => null,
                'is_lwp' => false,
                'lwp_reason' => null,
                'is_late' => false,
                'late_minutes' => 0,
                'is_early_out' => false,
                'early_out_minutes' => 0,
                'violation_count' => 0,
                'is_blocked' => false,
                'is_punch_blocked' => false,
                'is_locked' => false,
                'missed_punch' => false,
                'is_missed_punch' => false,
                'missed_punch_reason' => null,
            ]);
        } else {
            $attendance->update([
                'attendance_type_id' => $holidayTypeId ?: $attendance->attendance_type_id,
                'attendance_status' => 'holiday',
                'attendance_source' => 'auto_holiday',
                'is_half_day' => false,
                'half_day_reason' => null,
                'is_lwp' => false,
                'lwp_reason' => null,
                'is_late' => false,
                'late_minutes' => 0,
                'is_early_out' => false,
                'early_out_minutes' => 0,
                'violation_count' => 0,
                'is_blocked' => false,
                'is_punch_blocked' => false,
                'is_locked' => false,
                'missed_punch' => false,
                'is_missed_punch' => false,
                'missed_punch_reason' => null,
            ]);
        }

        if (Schema::hasTable('attendance_violations')) {
            AttendanceViolationM::where('attendance_id', $attendance->id)->delete();
        }

        return true;
    }

    private function syncOpenPunchIn(AttendanceM $attendance, string $date, array $dayInfo): bool
    {
        $this->attendanceService->recalculateOpenPunchIn($attendance);
        return true;
    }

    private function isProtectedAttendance(AttendanceM $attendance, string $date): bool
    {
        $source = strtolower((string) ($attendance->attendance_source ?? ''));
        if (in_array($source, ['admin_override', 'regularization', 'leave', 'leave_auto'], true)) {
            return true;
        }

        $lwpReason = (string) ($attendance->lwp_reason ?? '');
        if ($lwpReason !== '' && (str_contains($lwpReason, 'Manual') || str_contains($lwpReason, 'Admin'))) {
            return true;
        }

        $employee = $attendance->employee_id ? EmployeeM::find($attendance->employee_id) : null;
        if ($employee && $this->ruleResolver->getApprovedLeaveOnDate($employee, $date)) {
            return true;
        }

        return false;
    }

    private function isPayrollLockedForDate(string $date): bool
    {
        $carbon = Carbon::parse($date);
        $month = (int) $carbon->month;
        $year = (int) $carbon->year;

        if (class_exists(EnterprisePayrollRunM::class) && Schema::hasTable('enterprise_payroll_runs')) {
            $lockedRun = EnterprisePayrollRunM::where('month', $month)
                ->where('year', $year)
                ->whereIn('status', ['approved', 'locked', 'paid'])
                ->exists();

            if ($lockedRun) {
                return true;
            }
        }

        if (class_exists(MonthlyAttendanceSummaryM::class) && Schema::hasTable('monthly_attendance_summaries')) {
            return MonthlyAttendanceSummaryM::where('month', $month)
                ->where('year', $year)
                ->where('is_locked', true)
                ->exists();
        }

        return false;
    }
}

