<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\Attendance\AttendanceDailyStatusLogM;
use App\Models\HRMS\Attendance\AttendanceM;
use App\Models\HRMS\Attendance\AttendanceTypeM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveRequestDateM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Attendance\AttendanceTimeM;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceSyncFromLeaveService
{
    /**
     * Sync approved leave request to attendance records.
     * Only syncs for past/current dates (<= today). Future dates will be synced on the actual leave date.
     */
    public function syncApprovedLeave(LeaveRequestM $leaveRequest, ?int $userId = null, bool $allowFuture = false): void
    {
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $allSynced = true;

        foreach ($leaveRequest->dates()->where('deduct_as_leave', true)->get() as $dateRow) {
            $leaveDateStr = Carbon::parse($dateRow->leave_date)->toDateString();
            
            // Do not insert future attendance records in advance unless explicitly allowed
            if (!$allowFuture && $leaveDateStr > $today) {
                $allSynced = false;
                continue;
            }

            $this->syncSingleLeaveDate($leaveRequest, $dateRow, $userId);
        }

        // Only mark attendance_synced = true when all dates have actually been synced into attendances
        $leaveRequest->forceFill(['attendance_synced' => $allSynced])->save();
    }

    /**
     * Sync all approved leaves for a specific date (e.g. today).
     * Includes automatic catch-up for any past approved leave dates where attendance was missed.
     */
    public function syncDailyApprovedLeaves(?string $date = null): int
    {
        $targetDate = $date ?: Carbon::now('Asia/Kolkata')->toDateString();

        return $this->syncMissingApprovedLeaves(null, $targetDate);
    }

    /**
     * Highly optimized catch-up sync for any approved leaves up to the given end date.
     * Uses SQL NOT EXISTS so that if all leaves are already synced, it completes in <1ms with zero server load.
     */
    public function syncMissingApprovedLeaves(?string $startDate = null, ?string $endDate = null): int
    {
        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $effectiveEnd = $endDate ? min($endDate, $today) : $today;
        $effectiveStart = $startDate ?: Carbon::parse($effectiveEnd)->subDays(60)->toDateString();

        $leaveDatesQuery = LeaveRequestDateM::where('deduct_as_leave', true)
            ->whereDate('leave_date', '>=', $effectiveStart)
            ->whereDate('leave_date', '<=', $effectiveEnd)
            ->whereHas('leaveRequest', function ($q) {
                $q->where('status', 'approved');
            })
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('attendances')
                    ->join('leave_requests', 'leave_requests.id', '=', 'leave_request_dates.leave_request_id')
                    ->whereColumn('attendances.employee_id', 'leave_requests.employee_id')
                    ->whereColumn('attendances.attendance_date', 'leave_request_dates.leave_date');
            })
            ->with(['leaveRequest.employee', 'leaveRequest.leaveType']);


        $leaveDates = $leaveDatesQuery->get();

        if ($leaveDates->isEmpty()) {
            return 0;
        }

        $count = 0;
        $affectedRequests = [];

        foreach ($leaveDates as $dateRow) {
            $leaveRequest = $dateRow->leaveRequest;
            if (!$leaveRequest || !$leaveRequest->employee_id) {
                continue;
            }

            $leaveDateStr = Carbon::parse($dateRow->leave_date)->toDateString();

            // Check if employee is eligible on the leave date
            if (!EmployeeM::activeEligible($leaveDateStr)->where('id', $leaveRequest->employee_id)->exists()) {
                continue;
            }

            $this->syncSingleLeaveDate($leaveRequest, $dateRow);
            $affectedRequests[$leaveRequest->id] = $leaveRequest;
            $count++;
        }

        // Recheck and update attendance_synced status for touched leave requests
        foreach ($affectedRequests as $req) {
            $hasUnsyncedRemaining = $req->dates()
                ->where('deduct_as_leave', true)
                ->whereDate('leave_date', '>', $today)
                ->exists();

            $req->forceFill(['attendance_synced' => !$hasUnsyncedRemaining])->save();
        }

        return $count;
    }

    /**
     * Helper to sync a single approved leave date to attendance table.
     */
    public function syncSingleLeaveDate(LeaveRequestM $leaveRequest, LeaveRequestDateM $dateRow, ?int $userId = null): void
    {
        $leaveTypeId = AttendanceTypeM::where('code', 'leave')->value('id');
        $halfDayTypeId = AttendanceTypeM::where('code', 'half_day')->value('id') ?: $leaveTypeId;
        $lwpTypeId = AttendanceTypeM::where('code', 'lwp')->value('id') ?: $leaveTypeId;

        $leaveDateStr = Carbon::parse($dateRow->leave_date)->toDateString();

        try {
            $attendance = AttendanceM::firstOrNew([
                'employee_id' => $leaveRequest->employee_id,
                'attendance_date' => $leaveDateStr,
            ]);

            if ($attendance->exists && ($attendance->payroll_processed || ($attendance->is_locked && ! in_array($attendance->attendance_status, ['punch_blocked', 'absent'], true)))) {
                return;
            }

            $oldStatus = $attendance->attendance_status;
            $paidDay = (float) ($dateRow->paid_day ?? 0);
            $lwpDay = (float) ($dateRow->lwp_day ?? 0);
            $dayValue = $paidDay + (float) ($dateRow->sick_day ?? 0) + (float) ($dateRow->comp_off_day ?? 0) + $lwpDay;
            $isHalfDay = ($dayValue > 0 && $dayValue < 1) || (bool) $leaveRequest->is_half_day;

            $isLwpHalfDay = false;
            $isFullDayLwp = ! $isHalfDay && $lwpDay >= 1
                && $paidDay <= 0
                && (float) ($dateRow->sick_day ?? 0) <= 0
                && (float) ($dateRow->comp_off_day ?? 0) <= 0;
            if ($isHalfDay) {
                if ($lwpDay > 0) {
                    $isLwpHalfDay = true;
                } elseif ($paidDay <= 0 && (float) ($dateRow->sick_day ?? 0) <= 0 && (float) ($dateRow->comp_off_day ?? 0) <= 0) {
                    $isLwpHalfDay = true;
                } else {
                    $year = Carbon::parse($dateRow->leave_date)->year;
                    $allocation = LeaveAllocationM::where('employee_id', $leaveRequest->employee_id)
                        ->where('year', $year)
                        ->first();
                    if ($allocation && (float) $allocation->paid_remaining <= 0 && (float) $allocation->sick_remaining <= 0 && (float) $allocation->comp_off_remaining <= 0) {
                        $isLwpHalfDay = true;
                    }
                }
            }

            $attendanceStatus = $isHalfDay ? 'half_day' : ($isFullDayLwp ? 'lwp' : 'leave');
            $attendanceTypeId = $isHalfDay ? $halfDayTypeId : ($isFullDayLwp ? $lwpTypeId : $leaveTypeId);

            $hasPunchedIn = !empty($attendance->punch_in_time);
            $hasPunchedOut = !empty($attendance->punch_out_time);

            $fillData = [
                'user_id' => $leaveRequest->user_id,
                'employee_id' => $leaveRequest->employee_id,
                'attendance_type_id' => $attendanceTypeId,
                'leave_request_id' => $leaveRequest->id,
                'attendance_date' => $leaveDateStr,
                'attendance_status' => $attendanceStatus,
                'is_lwp' => $isLwpHalfDay || $isFullDayLwp,
                'lwp_reason' => $isLwpHalfDay ? 'Half day leave applied but paid leave balance unavailable.' : ($isFullDayLwp ? 'Leave applied but paid leave balance unavailable.' : null),
                'is_half_day' => $isHalfDay,
                'half_day_reason' => $isHalfDay ? ($isLwpHalfDay ? 'Half day leave applied but paid leave balance unavailable.' : 'Approved half-day leave') : null,
                'remarks' => 'Approved Leave (' . ($leaveRequest->leaveType->name ?? 'Leave') . ')',
                'is_late' => false,
                'late_minutes' => 0,
                'is_early_out' => false,
                'early_out_minutes' => 0,
                'missed_punch' => false,
                'is_missed_punch' => false,
                'is_punch_blocked' => false,
                'is_blocked' => false,
            ];

            if (! $hasPunchedIn) {
                $fillData['attendance_source'] = 'leave_auto';
                $fillData['total_work_minutes'] = 0;
                $fillData['gross_work_minutes'] = 0;
            } else {
                if (empty($attendance->attendance_source) || $attendance->attendance_source === 'leave_reversed') {
                    $fillData['attendance_source'] = 'web';
                }

                // If already punched in, recalculate target_punch_out_time for the approved half-day leave
                $ruleResolver = app(AttendanceRuleResolverService::class);
                $employee = $leaveRequest->employee ?: EmployeeM::find($leaveRequest->employee_id);
                $shift = $employee 
                    ? $ruleResolver->resolveShiftPolicy($employee, $leaveDateStr, $attendance->attendance_time_id)
                    : ($attendance->attendanceTime ?: ($attendance->attendance_time_id ? AttendanceTimeM::find($attendance->attendance_time_id) : null));

                $in = Carbon::parse($leaveDateStr . ' ' . $ruleResolver->timeString($attendance->punch_in_time), AttendanceRuleResolverService::TIMEZONE);
                $targetOut = $ruleResolver->targetPunchOut($in, $shift, $attendanceStatus);
                $fillData['target_punch_out_time'] = $targetOut->format('H:i:s');
            }

            $attendance->fill($fillData);
            $attendance->save();

            if ($hasPunchedIn && $hasPunchedOut) {
                try {
                    app(AttendanceService::class)->calculateAttendanceStats($attendance);
                } catch (\Throwable $e) {
                    Log::warning('Could not recalculate attendance stats after leave sync: ' . $e->getMessage());
                }
            }

            AttendanceDailyStatusLogM::create([
                'employee_id' => $leaveRequest->employee_id,
                'attendance_id' => $attendance->id,
                'status_date' => $leaveDateStr,
                'old_status' => $oldStatus,
                'new_status' => $attendance->attendance_status,
                'source' => 'leave_auto',
                'remarks' => 'Synced from approved leave request #' . $leaveRequest->id,
                'created_by_user_id' => $userId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Leave attendance sync failed', [
                'leave_request_id' => $leaveRequest->id,
                'date' => $dateRow->leave_date,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function reverseLeaveSync(LeaveRequestM $leaveRequest, ?int $userId = null): void
    {
        $attendances = AttendanceM::where('leave_request_id', $leaveRequest->id)->get();

        foreach ($attendances as $attendance) {
            if ($attendance->payroll_processed) {
                throw new \RuntimeException('Payroll has already been processed for ' . Carbon::parse($attendance->attendance_date)->toDateString() . '. Please unlock payroll before voiding leave.');
            }

            $oldStatus = $attendance->attendance_status;
            $hasPunched = !empty($attendance->punch_in_time);
            $newStatus = $hasPunched ? 'present' : 'pending';
            $newSource = $hasPunched ? ($attendance->attendance_source === 'leave_auto' ? 'web' : $attendance->attendance_source) : 'leave_reversed';

            $attendance->leave_request_id = null;
            $attendance->attendance_type_id = null;
            $attendance->attendance_status = $newStatus;
            $attendance->attendance_source = $newSource;
            $attendance->is_locked = false;
            $attendance->is_lwp = false;
            $attendance->lwp_reason = null;
            $attendance->is_half_day = false;
            $attendance->half_day_reason = null;

            if ($hasPunched) {
                $ruleResolver = app(AttendanceRuleResolverService::class);
                $employee = $leaveRequest->employee ?: EmployeeM::find($leaveRequest->employee_id);
                $attDateStr = Carbon::parse($attendance->attendance_date)->toDateString();
                $shift = $attendance->attendanceTime 
                    ?: ($attendance->attendance_time_id ? AttendanceTimeM::find($attendance->attendance_time_id) : null)
                    ?: ($employee ? $ruleResolver->getPolicyForEmployee($employee, $attDateStr) : null);

                $in = Carbon::parse($attDateStr . ' ' . $ruleResolver->timeString($attendance->punch_in_time), AttendanceRuleResolverService::TIMEZONE);
                $attendance->target_punch_out_time = $ruleResolver->targetPunchOut($in, $shift, 'present')->format('H:i:s');
            }

            $attendance->save();

            if ($hasPunched && !empty($attendance->punch_out_time)) {
                try {
                    app(AttendanceService::class)->calculateAttendanceStats($attendance);
                } catch (\Throwable $e) {
                    Log::warning('Could not recalculate attendance stats after leave reversal: ' . $e->getMessage());
                }
            }

            AttendanceDailyStatusLogM::create([
                'employee_id' => $attendance->employee_id,
                'attendance_id' => $attendance->id,
                'status_date' => Carbon::parse($attendance->attendance_date)->toDateString(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'source' => 'leave_reversal',
                'remarks' => 'Leave sync reversed for request #' . $leaveRequest->id . ($hasPunched ? ' (Employee worked on this date)' : ''),
                'created_by_user_id' => $userId,
            ]);
        }

        $leaveRequest->forceFill(['attendance_synced' => false])->save();
    }
}
