<?php

namespace Tests\Feature\HRMS;

use App\Models\Core\RoleM;
use App\Models\Core\UserM;
use App\Models\HRMS\Attendance\AttendanceM as Attendance;
use App\Models\HRMS\Attendance\AttendancePolicyRuleM as AttendancePolicyRule;
use App\Models\HRMS\Attendance\AttendanceTimeM as AttendanceTime;
use App\Models\HRMS\Attendance\AttendanceTypeM as AttendanceType;
use App\Models\HRMS\Attendance\AttendanceViolationM;
use App\Models\HRMS\Employee\EmployeeM as Employee;
use App\Services\HRMS\Attendance\AttendancePunchOutClassifier;
use App\Services\HRMS\Attendance\AttendanceRuleResolverService;
use App\Services\HRMS\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendancePunchOutClassificationTest extends TestCase
{
    use DatabaseTransactions;

    private Employee $employee;
    private AttendanceTime $shift;
    private AttendancePolicyRule $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $role = RoleM::firstOrCreate(['slug' => 'employee'], ['name' => 'Employee']);
        $user = UserM::create([
            'name' => 'Punch Out Test Employee',
            'email' => 'punchout_test_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'system_role_id' => $role->id,
            'is_active' => 1,
            'is_web_access' => 1,
        ]);

        $this->policy = AttendancePolicyRule::create([
            'policy_name' => 'Punch Out Test Policy ' . uniqid(),
            'early_out_grace_minutes' => 60,
            'early_out_half_day_minutes' => 90,
            'absent_below_minutes' => 180,
            'half_day_min_minutes' => 240,
            'required_work_minutes' => 480,
            'combined_violation_limit' => 3,
            'is_active' => true,
        ]);

        $this->shift = AttendanceTime::create([
            'name' => '10 to 7 Shift ' . uniqid(),
            'code' => 'SHIFT_' . rand(1000, 9999),
            'shift_type' => 'fixed',
            'shift_start_time' => '10:00:00',
            'shift_end_time' => '19:00:00',
            'punch_allowed_from' => '09:00:00',
            'late_after_time' => '10:15:00',
            'half_day_after_time' => '13:00:00',
            'required_work_minutes' => 480,
            'half_day_min_minutes' => 240,
            'absent_below_minutes' => 180,
            'lunch_break_minutes' => 60,
            'break_minutes' => 60,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'user_id' => $user->id,
            'employee_code' => 'TEST-PO-' . rand(1000, 9999),
            'attendance_policy_rule_id' => $this->policy->id,
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Full Day, Early Logout, Half Day, and Absent boundary matrix.
     */
    public function test_fixed_shift_punch_out_boundaries_matrix(): void
    {
        $target = Carbon::parse('2026-10-22 19:00:00');

        // E = 0 -> Full Day (19:00)
        $r1900 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 19:00:00'), $target, $this->policy, 480);
        $this->assertEquals('present', $r1900['status']);
        $this->assertFalse($r1900['is_early_out']);
        $this->assertEquals(0, $r1900['early_out_minutes']);

        // E = 30 -> Full Day (18:30)
        $r1830 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 18:30:00'), $target, $this->policy, 450);
        $this->assertEquals('present', $r1830['status']);
        $this->assertFalse($r1830['is_early_out']);
        $this->assertEquals(0, $r1830['early_out_minutes']);

        // E = 60 -> Full Day boundary (18:00)
        $r1800 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 18:00:00'), $target, $this->policy, 420);
        $this->assertEquals('present', $r1800['status']);
        $this->assertFalse($r1800['is_early_out']);
        $this->assertEquals(0, $r1800['early_out_minutes']);

        // E = 61 -> Early Logout (17:59)
        $r1759 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 17:59:00'), $target, $this->policy, 419);
        $this->assertEquals('present', $r1759['status']);
        $this->assertTrue($r1759['is_early_out']);
        $this->assertEquals(61, $r1759['early_out_minutes']);

        // E = 90 -> Early Logout boundary (17:30)
        $r1730 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 17:30:00'), $target, $this->policy, 390);
        $this->assertEquals('present', $r1730['status']);
        $this->assertTrue($r1730['is_early_out']);
        $this->assertEquals(90, $r1730['early_out_minutes']);

        // E = 91 -> Half Day only (17:29)
        $r1729 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 17:29:00'), $target, $this->policy, 389);
        $this->assertEquals('half_day', $r1729['status']);
        $this->assertFalse($r1729['is_early_out']);
        $this->assertEquals(0, $r1729['early_out_minutes']);

        // E = 300, Net = 180 -> Half Day (14:00)
        $r1400 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 14:00:00'), $target, $this->policy, 180);
        $this->assertEquals('half_day', $r1400['status']);
        $this->assertFalse($r1400['is_early_out']);
        $this->assertEquals(0, $r1400['early_out_minutes']);

        // E = 301, Net = 179 -> Absent / LWP (13:59)
        $r1359 = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 13:59:00'), $target, $this->policy, 179);
        $this->assertEquals('lwp', $r1359['status']);
        $this->assertFalse($r1359['is_early_out']);
        $this->assertEquals(0, $r1359['early_out_minutes']);

        // A high net duration must not override the explicit before-2:00 PM cutoff.
        $r1359HighNet = AttendancePunchOutClassifier::classify(Carbon::parse('2026-10-22 13:59:00'), $target, $this->policy, 300);
        $this->assertEquals('lwp', $r1359HighNet['status']);
        $this->assertFalse($r1359HighNet['is_early_out']);
    }

    public function test_half_day_classification_cannot_also_be_early_logout(): void
    {
        $target = Carbon::parse('2026-10-22 19:00:00');
        $result = AttendancePunchOutClassifier::classify(
            Carbon::parse('2026-10-22 17:22:00'),
            $target,
            $this->policy,
            382
        );

        $this->assertSame('half_day', $result['status']);
        $this->assertTrue($result['is_half_day']);
        $this->assertFalse($result['is_early_out']);
        $this->assertSame(0, $result['early_out_minutes']);
        $this->assertSame('Early out exceeds half day limit', $result['reason']);
    }

    public function test_attendance_cutoff_boundaries_follow_configured_target_out(): void
    {
        $this->assertSame('present', $this->classifyAt('18:00:00', 420)['status']);
        $this->assertFalse($this->classifyAt('18:00:00', 420)['is_early_out']);

        $early = $this->classifyAt('17:59:00', 419);
        $this->assertSame('present', $early['status']);
        $this->assertTrue($early['is_early_out']);

        $half = $this->classifyAt('17:29:00', 389);
        $this->assertSame('half_day', $half['status']);
        $this->assertFalse($half['is_early_out']);

        $absent = $this->classifyAt('13:59:00', 179);
        $this->assertSame('lwp', $absent['status']);
        $this->assertFalse($absent['is_early_out']);
    }

    private function classifyAt(string $punchOut, int $netMinutes): array
    {
        return AttendancePunchOutClassifier::classify(
            Carbon::parse('2026-10-22 ' . $punchOut),
            Carbon::parse('2026-10-22 19:00:00'),
            $this->policy,
            $netMinutes
        );
    }

    /**
     * Test 2: Dynamic and flexible shift handles worked minutes without early out violations.
     */
    public function test_dynamic_and_flexible_shift_duration_rules(): void
    {
        $target = Carbon::parse('2026-10-22 19:00:00');
        $out = Carbon::parse('2026-10-22 16:00:00'); // 3 hours early

        // Completed 480 mins -> Present, no early out
        $full = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 480, ['is_flexible' => true]);
        $this->assertEquals('present', $full['status']);
        $this->assertFalse($full['is_early_out']);

        // Completed 200 mins (< 240 mins half-day threshold) -> Half Day
        $half = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 200, ['is_flexible' => true]);
        $this->assertEquals('half_day', $half['status']);
        $this->assertFalse($half['is_early_out']);

        // Completed 60 mins (< 120 mins absent threshold) -> LWP
        $absent = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 60, ['is_flexible' => true]);
        $this->assertEquals('lwp', $absent['status']);
        $this->assertFalse($absent['is_early_out']);
    }

    /**
     * Test 3: Approved half-day leave always marks half_day and never marks early logout.
     */
    public function test_approved_half_day_leave_prevents_early_logout(): void
    {
        $target = Carbon::parse('2026-10-22 19:00:00');
        $out = Carbon::parse('2026-10-22 17:30:00'); // Normally Early Logout (90m)

        $res = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 390, [
            'has_approved_half_day_leave' => true,
        ]);

        $this->assertEquals('half_day', $res['status']);
        $this->assertFalse($res['is_early_out']);
        $this->assertEquals(0, $res['early_out_minutes']);
    }

    public function test_attendance_recalculation_preserves_approved_half_day_leave_context(): void
    {
        $leaveId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $this->employee->id,
            'user_id' => $this->employee->user_id,
            'leave_type_id' => DB::table('leave_types')->insertGetId([
                'name' => 'Punch Out Test Leave',
                'code' => 'POT' . rand(100, 999),
                'is_paid' => true,
                'is_active' => true,
            ]),
            'start_date' => '2026-10-22',
            'end_date' => '2026-10-22',
            'requested_days' => 0.5,
            'deducted_days' => 0.5,
            'reason' => 'Approved half day regression',
            'is_half_day' => true,
            'half_day_type' => 'first_half',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $presentType = AttendanceType::firstOrCreate(['code' => 'present'], ['name' => 'Present']);
        $halfDayType = AttendanceType::firstOrCreate(['code' => 'half_day'], ['name' => 'Half Day']);
        $attendance = Attendance::create([
            'user_id' => $this->employee->user_id,
            'employee_id' => $this->employee->id,
            'attendance_time_id' => $this->shift->id,
            'attendance_type_id' => $presentType->id,
            'leave_request_id' => $leaveId,
            'attendance_date' => '2026-10-22',
            'punch_in_time' => '10:00:00',
            'punch_out_time' => '17:30:00',
            'target_punch_out_time' => '19:00:00',
            'attendance_status' => 'present',
        ]);

        app(AttendanceService::class)->calculateWorkingHours($attendance);
        $attendance->refresh();

        $this->assertSame('half_day', $attendance->attendance_status);
        $this->assertTrue((bool) $attendance->is_half_day);
        $this->assertFalse((bool) $attendance->is_lwp);
        $this->assertFalse((bool) $attendance->is_early_out);
        $this->assertSame(0, (int) $attendance->early_out_minutes);
        $this->assertSame($halfDayType->id, $attendance->attendance_type_id);
    }

    /**
     * Test 4: Parity across AttendancePunchOutClassifier, AttendanceRuleResolverService, and AttendanceService.
     */
    public function test_parity_across_normal_punch_regularization_and_admin_edit(): void
    {
        $resolver = app(AttendanceRuleResolverService::class);
        $service = app(AttendanceService::class);

        $out = Carbon::parse('2026-10-22 17:30:00');
        $target = Carbon::parse('2026-10-22 19:00:00');
        $in = Carbon::parse('2026-10-22 10:00:00');

        $rClassifier = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 390);
        $rResolver = $resolver->classifyPunchOut($out, $target, $in, $this->policy, false, false, '2026-10-22', 390);
        $rService = $service->classifyPunchOut($out, $target, $in, $this->policy, false, false, '2026-10-22', 390);

        $this->assertEquals($rClassifier['status'], $rResolver['status']);
        $this->assertEquals($rResolver['status'], $rService['status']);

        $this->assertEquals($rClassifier['is_early_out'], $rResolver['is_early_out']);
        $this->assertEquals($rResolver['is_early_out'], $rService['is_early_out']);

        $this->assertEquals($rClassifier['early_out_minutes'], $rResolver['early_out_minutes']);
        $this->assertEquals($rResolver['early_out_minutes'], $rService['early_out_minutes']);
    }

    /**
     * Test 5: Transitioning from Early Logout to Half Day deletes early_logout violation.
     */
    public function test_admin_edit_from_early_logout_to_half_day_deletes_violation(): void
    {
        $service = app(AttendanceService::class);

        $att = Attendance::create([
            'employee_id' => $this->employee->id,
            'attendance_date' => '2026-10-22',
            'attendance_time_id' => $this->shift->id,
            'punch_in_time' => '10:00:00',
            'punch_out_time' => '17:30:00', // Early Logout 90m
            'target_punch_out_time' => '19:00:00',
            'is_early_out' => true,
            'early_out_minutes' => 90,
            'attendance_status' => 'present',
        ]);

        AttendanceViolationM::create([
            'attendance_id' => $att->id,
            'employee_id' => $this->employee->id,
            'violation_date' => '2026-10-22',
            'type' => 'early_logout',
            'minutes' => 90,
            'status' => 'pending',
        ]);

        $this->assertTrue(AttendanceViolationM::where('attendance_id', $att->id)->where('type', 'early_logout')->exists());

        // Update punch-out to 17:20:00 (E = 100 > 90 -> Half Day)
        $att->punch_out_time = '17:20:00';
        $classif = AttendancePunchOutClassifier::classify(
            Carbon::parse('2026-10-22 17:20:00'),
            Carbon::parse('2026-10-22 19:00:00'),
            $this->policy,
            380
        );

        $att->is_early_out = $classif['is_early_out'];
        $att->early_out_minutes = $classif['early_out_minutes'];
        $att->is_half_day = $classif['is_half_day'];
        $att->attendance_status = $classif['status'];
        $att->save();

        $service->syncAttendanceViolations($att);

        // Assert violation was deleted
        $this->assertFalse(AttendanceViolationM::where('attendance_id', $att->id)->where('type', 'early_logout')->exists());
        $this->assertTrue($att->is_half_day);
        $this->assertFalse($att->is_early_out);
    }

    /**
     * Test 6: Shift table (attendance_times) has no rule columns.
     */
    public function test_attendance_times_table_has_no_rule_columns(): void
    {
        $cols = Schema::getColumnListing('attendance_times');
        $this->assertNotContains('early_out_grace_minutes', $cols);
        $this->assertNotContains('early_out_half_day_minutes', $cols);
        $this->assertNotContains('early_out_full_day_minutes', $cols);
        $this->assertNotContains('early_out_threshold_minutes', $cols);
        $this->assertNotContains('early_out_absent_minutes', $cols);
    }

    /**
     * Test 7: Policy values change dynamically without code change.
     */
    public function test_dynamic_policy_threshold_configuration(): void
    {
        $customPolicy = (object)[
            'early_out_grace_minutes' => 30, // Shorter grace
            'early_out_half_day_minutes' => 90,
            'absent_below_minutes' => 180,
        ];

        $target = Carbon::parse('2026-10-22 19:00:00');
        $out = Carbon::parse('2026-10-22 18:00:00'); // E = 60

        // With default grace (60): Full Day
        $defaultRes = AttendancePunchOutClassifier::classify($out, $target, $this->policy, 420);
        $this->assertEquals('present', $defaultRes['status']);
        $this->assertFalse($defaultRes['is_early_out']);

        // With custom grace (30): Early Logout (60m)
        $customRes = AttendancePunchOutClassifier::classify($out, $target, $customPolicy, 420);
        $this->assertEquals('present', $customRes['status']);
        $this->assertTrue($customRes['is_early_out']);
        $this->assertEquals(60, $customRes['early_out_minutes']);
    }

    /**
     * Test 8: Punch in after half day cutoff calculates half day target out
     * and persists Half Day status even with evening punch out.
     */
    public function test_late_punch_in_after_cutoff_calculates_half_day_target_and_persists_half_day(): void
    {
        $service = app(AttendanceService::class);
        $ruleResolver = app(AttendanceRuleResolverService::class);

        // Employee punches in at 14:22:00 (past 14:00 cutoff)
        $punchIn = Carbon::parse('2026-10-22 14:22:00');
        $target = $ruleResolver->targetPunchOut($punchIn, $this->shift, 'half_day');

        // 14:22 + 240 minutes work + 60 min lunch = 19:22:00
        $this->assertEquals('19:22:00', $target->format('H:i:s'));

        // Employee punches out at 22:39:00
        $halfDayType = AttendanceType::firstOrCreate(['code' => 'half_day'], ['name' => 'Half Day']);
        $att = Attendance::create([
            'employee_id' => $this->employee->id,
            'user_id' => $this->employee->user_id,
            'attendance_date' => '2026-10-22',
            'attendance_time_id' => $this->shift->id,
            'attendance_type_id' => $halfDayType->id,
            'punch_in_time' => '14:22:00',
            'punch_out_time' => '22:39:00',
            'target_punch_out_time' => '19:22:00',
            'attendance_status' => 'half_day',
            'is_half_day' => true,
            'work_mode' => 'wfh',
        ]);

        $service->calculateAttendanceStats($att);
        $att->refresh();

        // Must stay Half Day, NOT Present!
        $this->assertTrue((bool)$att->is_half_day);
        $this->assertEquals('half_day', $att->attendance_status);
        $this->assertEquals('19:22:00', $att->target_punch_out_time);

        // Payable resolver must resolve to 0.5 Day
        $payableResolver = app(\App\Services\HRMS\Attendance\AttendancePayableDayResolver::class);
        $payable = $payableResolver->resolve($att);
        $this->assertEquals(0.5, $payable['payable_day']);
    }
}

