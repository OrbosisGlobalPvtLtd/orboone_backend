<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Attendance\AttendanceTypeM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Services\HRMS\Attendance\AttendanceSyncFromLeaveService;
use App\Services\HRMS\EnterprisePayroll\EnterpriseAttendanceLeaveResolverS;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LeaveAttendancePayrollSplitVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approved_pl_sl_and_full_and_half_day_lop_are_counted_once_for_payroll(): void
    {
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0,
            'employee_code' => 'LAPV-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'work_mode' => 'wfo',
            'employment_status' => 'active',
            'is_active' => 1,
        ]);
        $employee = EmployeeM::query()->findOrFail($employeeId);
        $leaveTypeId = DB::table('leave_types')->insertGetId([
            'name' => 'Verification Leave', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1,
        ]);

        $this->approvedDate($employeeId, $leaveTypeId, '2026-06-20', '0.500000', '0.500000', '0.000000', false);
        $fullLop = $this->approvedDate($employeeId, $leaveTypeId, '2026-06-21', '0.000000', '0.000000', '1.000000', false);
        $halfLop = $this->approvedDate($employeeId, $leaveTypeId, '2026-06-22', '0.000000', '0.000000', '0.500000', true);

        AttendanceTypeM::query()->firstOrCreate(['code' => 'leave'], ['name' => 'Leave', 'is_active' => 1]);
        AttendanceTypeM::query()->firstOrCreate(['code' => 'half_day'], ['name' => 'Half Day', 'is_active' => 1]);
        $lwpType = AttendanceTypeM::query()->firstOrCreate(['code' => 'lwp'], ['name' => 'LWP', 'is_active' => 1]);

        $sync = app(AttendanceSyncFromLeaveService::class);
        $sync->syncSingleLeaveDate($fullLop, $fullLop->dates()->first());
        $sync->syncSingleLeaveDate($halfLop, $halfLop->dates()->first());

        self::assertSame('lwp', DB::table('attendances')->where('leave_request_id', $fullLop->id)->value('attendance_status'));
        self::assertSame('half_day', DB::table('attendances')->where('leave_request_id', $halfLop->id)->value('attendance_status'));
        self::assertSame(1, (int) DB::table('attendances')->where('leave_request_id', $halfLop->id)->value('is_half_day'));

        $summary = app(EnterpriseAttendanceLeaveResolverS::class)->resolve($employee, 6, 2026);
        self::assertSame(0.5, (float) $summary['paid_leave_days']);
        self::assertSame(0.5, (float) $summary['sick_leave_days']);
        self::assertSame(1.5, (float) $summary['lwp_days']);
        self::assertSame(1.5, (float) $summary['unpaid_days']);
        self::assertSame($lwpType->id, (int) DB::table('attendances')->where('leave_request_id', $fullLop->id)->value('attendance_type_id'));
    }

    private function approvedDate(int $employeeId, int $leaveTypeId, string $date, string $pl, string $sl, string $lop, bool $halfDay): LeaveRequestM
    {
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId,
            'user_id' => 0,
            'leave_type_id' => $leaveTypeId,
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'approved',
            'is_half_day' => $halfDay,
            'paid_days' => $pl,
            'sick_days' => $sl,
            'lwp_days' => $lop,
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $requestId,
            'employee_id' => $employeeId,
            'leave_date' => $date,
            'deduct_as_leave' => 1,
            'paid_day' => $pl,
            'sick_day' => $sl,
            'lwp_day' => $lop,
            'comp_off_day' => 0,
        ]);
        return LeaveRequestM::query()->findOrFail($requestId);
    }
}
