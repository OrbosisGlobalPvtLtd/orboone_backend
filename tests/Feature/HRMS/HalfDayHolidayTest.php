<?php

namespace Tests\Feature\HRMS;

use App\Models\Core\UserM;
use App\Models\HRMS\Attendance\AttendanceM;
use App\Models\HRMS\Attendance\AttendanceTimeM;
use App\Models\HRMS\Attendance\AttendanceTypeM;
use App\Models\HRMS\Attendance\AttendanceViolationM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Employee\EmployeeProfileM;
use App\Models\HRMS\EnterprisePayroll\EnterprisePayrollRunM;
use App\Models\HRMS\Leave\HolidayM;
use App\Services\HRMS\Attendance\AttendanceService;
use App\Services\HRMS\Attendance\HolidayAttendanceSyncService;
use App\Services\HRMS\Leave\WeekoffHolidayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HalfDayHolidayTest extends TestCase
{
    use DatabaseTransactions;

    private function seedTypesAndShift(): AttendanceTimeM
    {
        foreach (['present', 'half_day', 'lwp', 'absent', 'holiday', 'week_off', 'punch_blocked'] as $code) {
            AttendanceTypeM::firstOrCreate(
                ['code' => $code],
                ['name' => ucfirst(str_replace('_', ' ', $code)), 'is_active' => 1]
            );
        }

        return AttendanceTimeM::create([
            'name' => 'Half Day Holiday Test Shift',
            'shift_start_time' => '09:30:00',
            'normal_login_from' => '09:30:00',
            'shift_end_time' => '18:30:00',
            'required_work_minutes' => 540,
            'half_day_min_minutes' => 240,
            'absent_below_minutes' => 120,
            'late_grace_minutes' => 15,
            'early_out_grace_minutes' => 30,
            'early_out_half_day_minutes' => 90,
            'block_after_time' => '12:00:00',
            'is_active' => 1,
        ]);
    }

    private function createEmployee(AttendanceTimeM $shift): EmployeeM
    {
        $user = UserM::create([
            'name' => 'HalfDay Test Emp',
            'email' => 'halfday.' . uniqid() . '@example.com',
            'password' => bcrypt('secret123'),
            'is_active' => 1,
            'is_app_access' => 1,
            'is_web_access' => 1,
        ]);

        $employee = EmployeeM::create([
            'user_id' => $user->id,
            'employee_code' => 'HD-' . random_int(1000, 9999),
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'work_mode' => 'wfh',
            'is_active' => 1,
        ]);

        EmployeeProfileM::create([
            'employee_id' => $employee->id,
            'profile_status' => 'approved',
            'is_profile_completed' => true,
        ]);

        return $employee;
    }

    public function test_second_half_off_marks_present_without_early_out_violation_after_half_shift(): void
    {
        $shift = $this->seedTypesAndShift();
        $employee = $this->createEmployee($shift);
        $date = '2024-02-09';

        HolidayM::create([
            'title' => 'Company Half Day Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'second_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        $dayInfo = app(WeekoffHolidayService::class)->dayInfo($date);
        $this->assertTrue($dayInfo['is_working_day']);
        $this->assertFalse($dayInfo['is_holiday']);
        $this->assertTrue($dayInfo['is_half_day_holiday']);
        $this->assertSame('second_half_off', $dayInfo['holiday_day_mode']);

        $attendance = AttendanceM::create([
            'employee_id' => $employee->id,
            'user_id' => $employee->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'punch_in_time' => '09:30:00',
            'punch_out_time' => '14:30:00',
            'work_mode' => 'wfh',
            'attendance_status' => 'present',
        ]);

        $updated = app(AttendanceService::class)->calculateWorkingHours($attendance);

        $this->assertSame('present', $updated->attendance_status);
        $this->assertFalse((bool) $updated->is_half_day);
        $this->assertFalse((bool) $updated->is_early_out);
        $this->assertSame(0, (int) $updated->early_out_minutes);
        $this->assertSame(0, AttendanceViolationM::where('attendance_id', $updated->id)->where('status', 'pending')->count());
    }

    public function test_first_half_off_allows_afternoon_punch_in_without_late_or_blocked_violation(): void
    {
        $shift = $this->seedTypesAndShift();
        $employee = $this->createEmployee($shift);
        $date = '2026-11-27';

        HolidayM::create([
            'title' => 'Morning Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'first_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        Carbon::setTestNow(Carbon::parse($date . ' 14:00:00', 'Asia/Kolkata'));
        try {
            $res = app(AttendanceService::class)->processPunchIn($employee->user_id, 'wfh', null, ['enforce_employee_rules' => true]);
            $this->assertTrue($res['status'] === true);
            $attendance = $res['data'];
            $this->assertFalse((bool) $attendance->is_late);
            $this->assertSame(0, (int) $attendance->late_minutes);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_auto_sync_recalculates_half_day_and_violations_when_half_day_holiday_added_later(): void
    {
        $shift = $this->seedTypesAndShift();
        $employee = $this->createEmployee($shift);
        $date = '2024-02-10';

        // Initially no holiday existed: employee worked 09:30 -> 14:52 (322 mins), marked half_day + early_out violation
        $attendance = AttendanceM::create([
            'employee_id' => $employee->id,
            'user_id' => $employee->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'punch_in_time' => '09:30:00',
            'punch_out_time' => '14:52:00',
            'work_mode' => 'wfh',
            'attendance_status' => 'half_day',
            'is_half_day' => true,
            'is_early_out' => true,
            'early_out_minutes' => 85,
        ]);

        AttendanceViolationM::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance->id,
            'violation_date' => $date,
            'cycle_month' => '2024-02',
            'type' => 'early_logout',
            'status' => 'pending',
            'minutes' => 85,
            'policy_action' => 'early_logout',
        ]);

        // Admin later adds Second Half Off holiday for 2026-11-03
        HolidayM::create([
            'title' => 'Diwali Celebration',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'second_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        $res = app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($date);
        $attendance->refresh();

        $this->assertFalse($res['skipped_future']);
        $this->assertFalse($res['skipped_payroll_locked']);
        $this->assertSame(1, $res['updated']);
        $this->assertSame('present', $attendance->attendance_status);
        $this->assertFalse((bool) $attendance->is_half_day);
        $this->assertFalse((bool) $attendance->is_early_out);
        $this->assertSame(0, (int) $attendance->early_out_minutes);
        $this->assertSame(0, AttendanceViolationM::where('attendance_id', $attendance->id)->count());
    }

    public function test_auto_sync_converts_system_auto_absent_to_holiday_and_reverts_on_delete_while_protecting_manual_edits(): void
    {
        $shift = $this->seedTypesAndShift();
        $autoEmp = $this->createEmployee($shift);
        $manualEmp = $this->createEmployee($shift);
        $date = '2024-02-11';

        $autoAtt = AttendanceM::create([
            'employee_id' => $autoEmp->id,
            'user_id' => $autoEmp->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'attendance_status' => 'absent',
            'attendance_source' => 'system_auto',
            'is_lwp' => true,
            'lwp_reason' => 'Absent (Never punched in)',
        ]);

        $manualAtt = AttendanceM::create([
            'employee_id' => $manualEmp->id,
            'user_id' => $manualEmp->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'attendance_status' => 'present',
            'attendance_source' => 'admin_override',
            'is_lwp' => false,
        ]);

        $holiday = HolidayM::create([
            'title' => 'Full Day Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'full_day',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        $sync = app(HolidayAttendanceSyncService::class);
        $resAdd = $sync->syncDateIfPastOrToday($date);
        $autoAtt->refresh();
        $manualAtt->refresh();

        $this->assertSame(1, $resAdd['updated']);
        $this->assertSame(1, $resAdd['skipped_protected']);
        $this->assertSame('holiday', $autoAtt->attendance_status);
        $this->assertSame('auto_holiday', $autoAtt->attendance_source);
        $this->assertFalse((bool) $autoAtt->is_lwp);
        $this->assertSame('present', $manualAtt->attendance_status);
        $this->assertSame('admin_override', $manualAtt->attendance_source);

        // Delete holiday -> auto_holiday reverts back to absent/LWP
        $holiday->delete();
        $resDel = $sync->syncDateIfPastOrToday($date);
        $autoAtt->refresh();

        $this->assertSame(1, $resDel['updated']);
        $this->assertSame('absent', $autoAtt->attendance_status);
        $this->assertSame('system_auto', $autoAtt->attendance_source);
        $this->assertTrue((bool) $autoAtt->is_lwp);
    }

    public function test_auto_sync_skips_when_payroll_run_is_locked(): void
    {
        $shift = $this->seedTypesAndShift();
        $employee = $this->createEmployee($shift);
        $date = '2026-10-15';

        $attendance = AttendanceM::create([
            'employee_id' => $employee->id,
            'user_id' => $employee->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'attendance_status' => 'absent',
            'attendance_source' => 'system_auto',
            'is_lwp' => true,
        ]);

        EnterprisePayrollRunM::updateOrCreate(
            ['month' => 10, 'year' => 2026],
            ['status' => 'locked']
        );

        HolidayM::create([
            'title' => 'Locked Month Holiday',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'full_day',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        $res = app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($date);
        $attendance->refresh();

        $this->assertTrue($res['skipped_payroll_locked']);
        $this->assertSame(0, $res['updated']);
        $this->assertSame('absent', $attendance->attendance_status);
        $this->assertTrue((bool) $attendance->is_lwp);
    }

    public function test_auto_sync_unblocks_punch_blocked_attendance_when_first_half_off_added_today(): void
    {
        $shift = $this->seedTypesAndShift();
        $employee = $this->createEmployee($shift);
        $date = '2024-02-12';

        $attendance = AttendanceM::create([
            'employee_id' => $employee->id,
            'user_id' => $employee->user_id,
            'attendance_date' => $date,
            'attendance_time_id' => $shift->id,
            'attendance_status' => 'punch_blocked',
            'is_blocked' => true,
            'is_punch_blocked' => true,
        ]);

        AttendanceViolationM::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance->id,
            'violation_date' => $date,
            'cycle_month' => '2024-02',
            'type' => 'blocked_punch',
            'status' => 'pending',
            'minutes' => 0,
            'policy_action' => 'blocked',
        ]);

        HolidayM::create([
            'title' => 'First Half Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'first_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        $res = app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($date);
        $attendance->refresh();

        $this->assertSame(1, $res['updated']);
        $this->assertSame('unlocked', $attendance->attendance_status);
        $this->assertFalse((bool) $attendance->is_blocked);
        $this->assertFalse((bool) $attendance->is_punch_blocked);
        $this->assertSame(0, AttendanceViolationM::where('attendance_id', $attendance->id)->where('type', 'blocked_punch')->count());
    }

    public function test_first_half_off_afternoon_punch_in_is_present_not_half_day_even_after_half_day_after_time(): void
    {
        $shift = $this->seedTypesAndShift();
        $shift->update(['half_day_after_time' => '13:30:00']);
        $employee = $this->createEmployee($shift);
        $date = '2024-02-13';

        HolidayM::create([
            'title' => 'First Half Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'first_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        Carbon::setTestNow(Carbon::parse($date . ' 14:11:00', 'Asia/Kolkata'));
        try {
            $resIn = app(AttendanceService::class)->processPunchIn($employee->user_id, 'wfh', null, ['enforce_employee_rules' => true]);
            $this->assertTrue($resIn['status'] === true);
            $att = $resIn['data'];
            $this->assertSame('present', $att->attendance_status);
            $this->assertFalse((bool) $att->is_half_day);
            $this->assertFalse((bool) $att->is_late);

            Carbon::setTestNow(Carbon::parse($date . ' 19:15:00', 'Asia/Kolkata'));
            $resOut = app(AttendanceService::class)->processPunchOut($employee->user_id, 'wfh', null);
            $this->assertTrue($resOut['status'] === true);
            $attOut = $resOut['data'];
            $this->assertSame('present', $attOut->attendance_status);
            $this->assertFalse((bool) $attOut->is_half_day);
            $this->assertFalse((bool) $attOut->is_early_out);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_auto_sync_reverts_open_punch_in_to_half_day_when_first_half_off_holiday_is_deleted(): void
    {
        $shift = $this->seedTypesAndShift();
        $shift->update(['half_day_after_time' => '13:30:00']);
        $employee = $this->createEmployee($shift);
        $date = '2024-02-14';

        $holiday = HolidayM::create([
            'title' => 'First Half Off',
            'holiday_date' => $date,
            'holiday_type' => 'company',
            'day_mode' => 'first_half_off',
            'is_working_day_override' => false,
            'is_active' => true,
        ]);

        Carbon::setTestNow(Carbon::parse($date . ' 14:11:00', 'Asia/Kolkata'));
        try {
            $resIn = app(AttendanceService::class)->processPunchIn($employee->user_id, 'wfh', null, ['enforce_employee_rules' => true]);
            $att = $resIn['data'];
            $this->assertSame('present', $att->attendance_status);
            $this->assertFalse((bool) $att->is_half_day);

            // Delete holiday mid-day -> open punch-in at 14:11 must revert to half_day
            $holiday->delete();
            app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($date);
            $att->refresh();

            $this->assertSame('half_day', $att->attendance_status);
            $this->assertTrue((bool) $att->is_half_day);
        } finally {
            Carbon::setTestNow();
        }
    }
}

