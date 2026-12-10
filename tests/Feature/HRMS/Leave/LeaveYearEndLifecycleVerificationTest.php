<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\Core\RoleM;
use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Attendance\AttendanceSyncFromLeaveService;
use App\Services\HRMS\Employee\EmployeeLifecycleService;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveApprovalService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeaveCalculationService;
use App\Services\HRMS\Leave\MonthlyLeaveAccrualService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LeaveYearEndLifecycleVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        LeavePolicyM::query()->update(['is_active' => false]);
        LeavePolicyM::query()->create([
            'policy_name' => 'Verification Leave Policy', 'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18, 'annual_sick_leaves' => 7, 'monthly_leave_limit' => 2,
            'max_leave_at_once' => 15, 'carry_forward_enabled' => false, 'sandwich_enabled' => false,
            'weekoff_included_in_sandwich' => false, 'holiday_included_in_sandwich' => false,
            'probation_leave_limit' => 1, 'internship_leave_limit' => 1,
            'medical_certificate_after_days' => 2, 'rounding_method' => 'nearest', 'is_active' => true,
        ]);
    }

    public function test_december_approval_grace_lapse_and_january_year_row_are_consistent(): void
    {
        $employee = $this->employee('permanent', '2026-07-01');
        $old = LeaveAllocationM::query()->create([
            'employee_id' => $employee->id, 'year' => 2026, 'employment_stage' => 'permanent',
            'confirmation_date' => '2026-07-01', 'allocation_from_date' => '2026-07-01', 'uses_ledger' => true,
        ]);
        $legacyEmployee = $this->employee('permanent', '2026-01-01');
        $legacy = LeaveAllocationM::query()->create([
            'employee_id' => $legacyEmployee->id, 'year' => 2026, 'employment_stage' => 'permanent',
            'paid_allocated' => 4, 'paid_used' => 1, 'paid_remaining' => 3, 'total_allocated' => 4,
            'total_used' => 1, 'total_remaining' => 3, 'is_locked' => true, 'uses_ledger' => false,
        ]);
        $legacySnapshot = $legacy->only(['paid_allocated', 'paid_used', 'paid_remaining', 'total_allocated', 'total_used', 'total_remaining']);

        Carbon::setTestNow('2026-12-31 12:00:00');
        try {
            $accrual = app(MonthlyLeaveAccrualService::class);
            $accrual->catchUpEmployee($employee, now('Asia/Kolkata'));
            self::assertDatabaseHas('leave_balance_transactions', [
                'leave_allocation_id' => $old->id, 'bucket' => 'PL', 'transaction_type' => 'monthly_accrual', 'period_month' => 12,
            ]);
            self::assertDatabaseHas('leave_balance_transactions', [
                'leave_allocation_id' => $old->id, 'bucket' => 'SL', 'transaction_type' => 'monthly_accrual', 'period_month' => 12,
            ]);

            Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2026-12-31']);
            self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $old->id)->where('transaction_type', 'lapse')->count());

            $leaveType = LeaveTypeM::query()->firstOrCreate(['code' => 'PL'], [
                'name' => 'Paid Leave', 'is_paid' => true, 'is_active' => true, 'allow_half_day' => true,
            ]);
            $leaveType->forceFill(['allow_half_day' => true])->save();
            $request = $this->pendingRequest($employee, $leaveType, '2026-12-20');
            Carbon::setTestNow('2027-01-05 12:00:00');
            $this->approvalService($old)->approve($request, $employee->user_id);
            self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_request_id', $request->id)
                ->where('period_year', 2026)->where('transaction_type', 'leave_debit')->count());

            Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2027-01-10']);
            self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $old->id)->where('transaction_type', 'lapse')->count());
            Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2027-01-11']);
            Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2027-01-11']);
            self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $old->id)->where('transaction_type', 'lapse')->count());
            self::assertEqualsCanonicalizing(['PL', 'SL'], LeaveBalanceTransactionM::query()
                ->where('leave_allocation_id', $old->id)->where('transaction_type', 'lapse')->pluck('bucket')->all());

            Carbon::setTestNow('2027-01-11 12:00:00');
            $lateRequest = $this->pendingRequest($employee, $leaveType, '2026-12-21');
            $lateCalculation = app(LeaveCalculationService::class)->calculate($employee, $leaveType, [
                'start_date' => '2026-12-21', 'end_date' => '2026-12-21', 'is_half_day' => true,
                'bypass_notice_period' => true,
            ], $lateRequest);
            self::assertSame('0.500000', $lateCalculation['lwp_days']);
            $this->approvalService($old)->approve($lateRequest, $employee->user_id);
            self::assertSame('0.50', $lateRequest->fresh()->lwp_days);
            self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_request_id', $lateRequest->id)
                ->where('transaction_type', 'leave_debit')->count());

            Carbon::setTestNow('2027-01-01 00:10:00');
            Artisan::call('hrms:leave-generate-allocations', ['--year' => 2027, '--employee_id' => $employee->id]);
            $new = LeaveAllocationM::query()->where('employee_id', $employee->id)->where('year', 2027)->firstOrFail();
            self::assertTrue($new->isLedgerBacked(), 'A new-year permanent row must stay on the ledger path.');
            self::assertSame('1.50', $new->paid_remaining, 'Generate Single on 1 January posts January PL immediately.');
            self::assertSame('0.58', $new->sick_remaining, 'Generate Single on 1 January posts January SL immediately.');

            Carbon::setTestNow('2027-01-11 12:00:00');
            $accrual->catchUpEmployee($employee->fresh(), now('Asia/Kolkata'));
            $accrual->catchUpEmployee($employee->fresh(), now('Asia/Kolkata'));
            self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $new->id)
                ->where('transaction_type', 'monthly_accrual')->where('period_month', 1)->where('bucket', 'PL')->count());
            self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $new->id)
                ->where('transaction_type', 'monthly_accrual')->where('period_month', 1)->where('bucket', 'SL')->count());

            Artisan::call('hrms:leave-lapse-year-end', ['--year' => 2026]);
            Artisan::call('hrms:leave-generate-allocations', ['--year' => 2027, '--employee_id' => $legacyEmployee->id]);
            Artisan::call('hrms:leave-recalculate-balances', ['--year' => 2026, '--employee_id' => $legacyEmployee->id]);
            Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2027-01-11']);
            self::assertSame($legacySnapshot, $legacy->fresh()->only(array_keys($legacySnapshot)));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_activation_opts_new_permanent_row_and_is_idempotent_without_feature_flag(): void
    {
        Carbon::setTestNow('2026-10-12 12:00:00');
        try {
            $employee = $this->employee('probation', '2026-01-01');
            $employee->forceFill(['probation_status' => 'ongoing', 'probation_end_date' => '2026-08-13'])->save();
            LeaveAllocationM::query()->create([
                'employee_id' => $employee->id, 'year' => 2026, 'employment_stage' => 'probation',
                'total_allocated' => 1, 'paid_allocated' => 1, 'paid_used' => 0.5, 'paid_remaining' => 0.5,
            ]);

            $lifecycle = app(EmployeeLifecycleService::class);
            self::assertSame('activated', $lifecycle->activatePermanent($employee, '2026-08-14')['status']);
            $permanent = LeaveAllocationM::query()->where('employee_id', $employee->id)->where('year', 2026)->firstOrFail();
            self::assertTrue((bool) $permanent->uses_ledger);
            self::assertSame('0.00', $permanent->paid_used, 'Probation use must not transfer into permanent PL usage.');
            self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)
                ->where('bucket', 'PL')->where('period_month', 8)->where('transaction_type', 'monthly_accrual')->count());
            self::assertSame('1.500000', LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)
                ->where('bucket', 'PL')->where('period_month', 8)->where('transaction_type', 'monthly_accrual')->value('amount'));
            self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)
                ->where('bucket', 'SL')->where('period_month', 8)->where('transaction_type', 'monthly_accrual')->count());
            self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)
                ->where('transaction_type', 'opening_balance')->count());
            $transactionCount = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)->count();
            self::assertSame('skipped', $lifecycle->activatePermanent($employee->fresh(), '2026-08-14')['status']);
            self::assertSame($transactionCount, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $permanent->id)->count());

            $newEmployee = $this->employee('probation', '2026-01-01');
            $newEmployee->forceFill(['probation_status' => 'ongoing', 'probation_end_date' => '2026-08-13'])->save();
            app(EmployeeLifecycleService::class)->activatePermanent($newEmployee, '2026-08-14');
            $newPermanent = LeaveAllocationM::query()->where('employee_id', $newEmployee->id)->where('year', 2026)->firstOrFail();
            self::assertTrue((bool) $newPermanent->uses_ledger);
            self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $newPermanent->id)
                ->where('transaction_type', 'monthly_accrual')->where('period_month', 8)->count());
            self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $newPermanent->id)
                ->where('transaction_type', 'opening_balance')->count());

            $existing = $this->employee('permanent', '2026-01-01');
            $existingAllocation = LeaveAllocationM::query()->create([
                'employee_id' => $existing->id, 'year' => 2026, 'employment_stage' => 'permanent', 'uses_ledger' => false,
            ]);
            app(MonthlyLeaveAccrualService::class)->catchUpEmployee($existing, now('Asia/Kolkata'));
            self::assertFalse((bool) $existingAllocation->fresh()->uses_ledger, 'Existing rows must remain opted out absent approved import.');
        } finally {
            Carbon::setTestNow();
        }
    }

    private function approvalService(LeaveAllocationM $allocation): LeaveApprovalService
    {
        $calculation = $this->createMock(LeaveCalculationService::class);
        $calculation->method('calculate')->willReturnCallback(static function ($employee, $type, array $payload) use ($allocation): array {
            $isLate = Carbon::now('Asia/Kolkata')->toDateString() > '2027-01-10';
            $pl = $isLate ? '0.000000' : '0.500000';
            $lop = $isLate ? '0.500000' : '0.000000';
            return [
                'allocation' => $allocation,
                'dates' => [[
                    'leave_date' => $payload['start_date'], 'day_name' => 'Sunday', 'is_working_day' => true,
                    'is_weekoff' => false, 'is_holiday' => false, 'is_sandwich_day' => false, 'deduct_as_leave' => true,
                    'paid_day' => $pl, 'sick_day' => '0.000000', 'comp_off_day' => '0.000000', 'lwp_day' => $lop,
                ]],
                'requested_days' => 0.5, 'deducted_days' => 0.5, 'paid_days' => $isLate ? 0.0 : 0.5, 'sick_days' => 0.0,
                'comp_off_days' => 0.0, 'lwp_days' => $isLate ? 0.5 : 0.0, 'sandwich_applied' => false,
            ];
        });
        return new LeaveApprovalService(
            $calculation,
            $this->createMock(LeaveAllocationService::class),
            $this->createMock(AttendanceSyncFromLeaveService::class),
            $this->createMock(CompOffService::class),
            app(LeaveBalanceMovementService::class),
            app(LeaveBalanceService::class),
        );
    }

    private function pendingRequest(EmployeeM $employee, LeaveTypeM $type, string $date): LeaveRequestM
    {
        $id = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employee->id, 'user_id' => $employee->user_id, 'leave_type_id' => $type->id,
            'start_date' => $date, 'end_date' => $date, 'status' => 'pending', 'requested_days' => 0.5,
            'deducted_days' => 0.5, 'is_half_day' => true,
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $id, 'employee_id' => $employee->id, 'leave_date' => $date,
            'deduct_as_leave' => 1, 'paid_day' => 0, 'sick_day' => 0, 'lwp_day' => 0, 'comp_off_day' => 0,
        ]);
        return LeaveRequestM::query()->findOrFail($id);
    }

    private function employee(string $stage, string $date): EmployeeM
    {
        $role = RoleM::query()->firstOrCreate(['slug' => 'employee'], ['name' => 'Employee', 'id' => 7]);
        $user = UserM::query()->create([
            'name' => 'Leave verify ' . uniqid(), 'email' => 'leave-verify-' . uniqid() . '@example.com',
            'password' => bcrypt('password'), 'system_role_id' => $role->id,
            'is_active' => 1, 'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $user->roles()->sync([$role->id]);
        $id = DB::table('employees_new')->insertGetId([
            'user_id' => $user->id, 'employee_code' => 'LV-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => 'full_time', 'employee_stage' => $stage, 'work_mode' => 'wfo',
            'joining_date' => $date, 'confirmation_date' => $date, 'confirmation_effective_date' => $date,
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        DB::table('employee_profiles')->insert([
            'employee_id' => $id, 'profile_status' => 'approved', 'is_profile_completed' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return EmployeeM::query()->findOrFail($id);
    }
}
