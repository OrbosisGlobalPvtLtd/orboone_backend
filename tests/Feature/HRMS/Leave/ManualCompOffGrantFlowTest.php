<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Attendance\HolidayWorkRequestM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\CompOffM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceLogM;
use App\Models\HRMS\Leave\LeaveCompOffTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ManualCompOffGrantFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_manual_grant_creates_one_immutable_lot_and_updates_passbook_and_allocation(): void
    {
        Carbon::setTestNow('2026-10-17 10:00:00');
        [$employee, $policy, $allocation] = $this->employeeAndAllocation('MANUALGRANT', true);
        $allocation->forceFill([
            'paid_allocated' => '4.00', 'paid_used' => '1.00', 'paid_remaining' => '3.00',
            'sick_allocated' => '2.00', 'sick_used' => '0.50', 'sick_remaining' => '1.50',
            'total_allocated' => '6.00', 'total_used' => '1.50', 'total_remaining' => '4.50',
        ])->save();

        $service = app(CompOffService::class);
        $grantUuid = (string) Str::uuid();
        $lot = $service->grantManualCompOff(
            $employee,
            '1.00',
            Carbon::parse('2026-10-17', 'Asia/Kolkata'),
            'Approved extra weekend support',
            700101,
            $grantUuid
        );

        self::assertSame('1.00', (string) $lot->earned_days);
        self::assertSame('2026-10-31', $lot->expiry_date->toDateString());
        self::assertSame('earned', $lot->status);
        self::assertSame(700101, (int) $lot->approved_by_user_id);
        self::assertStringContainsString('Approved extra weekend support', (string) $lot->remarks);
        self::assertSame(0, LeaveCompOffTransactionM::query()->where('comp_off_id', $lot->id)->count(), 'The lot is the credit source; no second positive ledger credit is written.');

        $snapshot = $allocation->fresh();
        self::assertSame('1.00', (string) $snapshot->comp_off_allocated);
        self::assertSame('1.00', (string) $snapshot->comp_off_remaining);
        self::assertSame('0.00', (string) $snapshot->comp_off_used);
        self::assertSame('3.00', (string) $snapshot->paid_remaining);
        self::assertSame('1.50', (string) $snapshot->sick_remaining);
        self::assertSame('1.00', (string) $snapshot->paid_used);
        self::assertSame('0.50', (string) $snapshot->sick_used);

        $passbook = DB::table('leave_monthly_balances')->where('employee_id', $employee->id)
            ->where('year', 2026)->where('month', 10)->first();
        self::assertNotNull($passbook);
        self::assertSame('1.000000', (string) $passbook->comp_off_earned);
        self::assertSame('1.000000', (string) $passbook->comp_off_closing);

        $again = $service->grantManualCompOff(
            $employee,
            '1.00',
            Carbon::parse('2026-10-17', 'Asia/Kolkata'),
            'Approved extra weekend support',
            700101,
            $grantUuid
        );
        self::assertSame((int) $lot->id, (int) $again->id);
        self::assertSame(1, CompOffM::query()->where('employee_id', $employee->id)->count());
        self::assertSame(1, LeaveBalanceLogM::query()->where('action', 'comp_off_manual_grant')->where('employee_id', $employee->id)->count());
        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_remaining);
    }

    public function test_ledger_usage_and_reversal_update_comp_off_only_and_preserve_pl_sl_snapshots(): void
    {
        Carbon::setTestNow('2026-10-17 10:00:00');
        [$employee, $policy, $allocation] = $this->employeeAndAllocation('MANUALDEBIT', true);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 10, '2.000000', null, (int) $policy->id);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::SL, 2026, 10, '1.000000', null, (int) $policy->id);

        $lot = app(CompOffService::class)->grantManualCompOff(
            $employee,
            '1.00',
            Carbon::parse('2026-10-17', 'Asia/Kolkata'),
            'Manual grant test',
            700102,
            (string) Str::uuid()
        );
        $paidBefore = (string) $allocation->fresh()->paid_remaining;
        $sickBefore = (string) $allocation->fresh()->sick_remaining;

        $service = app(CompOffService::class);
        $service->postLedgerUsage($employee, 987654, [
            '2026-10-17' => ['slices' => [['comp_off_id' => (int) $lot->id, 'amount' => '0.500000']]],
        ], [], 700102);

        $afterDebit = $allocation->fresh();
        self::assertSame('1.00', (string) $lot->fresh()->earned_days);
        self::assertSame('0.50', (string) $afterDebit->comp_off_used);
        self::assertSame('0.50', (string) $afterDebit->comp_off_remaining);
        self::assertSame($paidBefore, (string) $afterDebit->paid_remaining);
        self::assertSame($sickBefore, (string) $afterDebit->sick_remaining);

        self::assertTrue($service->reverseLedgerUsageForRequest($employee, 987654, 700102, 'Test cancellation'));
        $afterReverse = $allocation->fresh();
        self::assertSame('0.00', (string) $afterReverse->comp_off_used);
        self::assertSame('1.00', (string) $afterReverse->comp_off_remaining);
        self::assertSame($paidBefore, (string) $afterReverse->paid_remaining);
        self::assertSame($sickBefore, (string) $afterReverse->sick_remaining);
        self::assertSame(1, LeaveCompOffTransactionM::query()->where('leave_request_id', 987654)->where('transaction_type', 'reversal')->count());
    }

    public function test_allocation_edit_routes_comp_off_increase_through_manual_grant_service(): void
    {
        Carbon::setTestNow('2026-10-17 10:00:00');
        [$employee, , $allocation] = $this->employeeAndAllocation('EDITGRANT', false);
        $beforePaid = (string) $allocation->paid_allocated;
        $beforeSick = (string) $allocation->sick_allocated;
        $uuid = (string) Str::uuid();

        app(LeaveAllocationService::class)->updateAllocation((int) $allocation->id, [
            'comp_off_allocated' => '1.00',
            'comp_off_reason' => 'Approved HR correction',
            'adjustment_uuid' => $uuid,
        ], 700103);

        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_allocated);
        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_remaining);
        self::assertSame($beforePaid, (string) $allocation->fresh()->paid_allocated);
        self::assertSame($beforeSick, (string) $allocation->fresh()->sick_allocated);
        self::assertSame(1, CompOffM::query()->where('employee_id', $employee->id)->count());

        try {
            app(LeaveAllocationService::class)->updateAllocation((int) $allocation->id, [
                'comp_off_used' => '0.50',
                'allocation_reason' => 'Attempt to manually change Comp-Off usage',
            ], 700103);
            self::fail('Comp-Off usage must stay derived from approved leave movements.');
        } catch (\DomainException $exception) {
            self::assertStringContainsString('maintained by approved leave requests', $exception->getMessage());
        }
        self::assertSame('0.00', (string) $allocation->fresh()->comp_off_used);

        app(LeaveAllocationService::class)->updateAllocation((int) $allocation->id, [
            'comp_off_allocated' => '0.50',
            'comp_off_reason' => 'Remove an unused duplicate credit',
            'adjustment_uuid' => (string) Str::uuid(),
        ], 700103);

        $replacement = CompOffM::query()->where('employee_id', $employee->id)->where('status', 'earned')->firstOrFail();
        self::assertSame('1.00', (string) CompOffM::query()->where('employee_id', $employee->id)->where('status', 'cancelled')->firstOrFail()->earned_days);
        self::assertSame('0.50', (string) $replacement->earned_days);
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_allocated);
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_remaining);
        self::assertSame($beforePaid, (string) $allocation->fresh()->paid_allocated);
        self::assertSame($beforeSick, (string) $allocation->fresh()->sick_allocated);

        try {
            app(CompOffService::class)->postLedgerUsage($employee, 987656, [
                '2026-10-17' => ['slices' => [['comp_off_id' => (int) $replacement->id, 'amount' => '0.500000']]],
            ], [], 700103);
            app(LeaveAllocationService::class)->updateAllocation((int) $allocation->id, [
                'comp_off_allocated' => '0.00',
                'comp_off_reason' => 'Attempt to reduce an already used credit',
                'adjustment_uuid' => (string) Str::uuid(),
            ], 700103);
            self::fail('A used Comp-Off lot must not be reduced.');
        } catch (\DomainException $exception) {
            self::assertStringContainsString('available balance', $exception->getMessage());
        }
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_allocated);
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_used);
        self::assertSame('0.00', (string) $allocation->fresh()->comp_off_remaining);
    }

    public function test_holiday_work_cancellation_does_not_remove_a_manual_credit_on_the_same_date(): void
    {
        Carbon::setTestNow('2026-10-17 10:00:00');
        [$employee, , $allocation] = $this->employeeAndAllocation('SAMECREDITDATE', true);
        $manualLot = app(CompOffService::class)->grantManualCompOff(
            $employee,
            '1.00',
            Carbon::parse('2026-10-17', 'Asia/Kolkata'),
            'Manual credit unrelated to holiday work',
            700104,
            (string) Str::uuid()
        );
        $holidayRequest = HolidayWorkRequestM::query()->create([
            'employee_id' => $employee->id,
            'worked_date' => '2026-10-17',
            'work_type' => 'holiday_work',
            'status' => 'rejected',
            'comp_off_generated' => false,
        ]);

        app(CompOffService::class)->reverseRequest($holidayRequest);

        self::assertTrue(CompOffM::query()->whereKey($manualLot->id)->exists());
        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_allocated);
        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_remaining);
    }

    public function test_legacy_stage_approval_records_comp_off_usage_without_mutating_the_credit_lot(): void
    {
        Carbon::setTestNow('2026-10-17 10:00:00');
        [$employee, , $allocation] = $this->employeeAndAllocation('LEGACYUSAGE', false);
        $employee->forceFill(['employee_stage' => 'probation', 'is_permanent' => 0])->save();
        $allocation->forceFill(['employment_stage' => 'probation'])->save();
        $lot = app(CompOffService::class)->grantManualCompOff(
            $employee,
            '1.00',
            Carbon::parse('2026-10-17', 'Asia/Kolkata'),
            'Manual grant for legacy-stage test',
            700105,
            (string) Str::uuid()
        );
        $leaveTypeId = DB::table('leave_types')->insertGetId([
            'name' => 'Comp-Off leave ' . strtoupper(bin2hex(random_bytes(3))),
            'code' => 'CO-' . strtoupper(bin2hex(random_bytes(3))),
            'is_paid' => 1,
        ]);
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employee->id,
            'user_id' => null,
            'leave_type_id' => $leaveTypeId,
            'start_date' => '2026-10-17',
            'end_date' => '2026-10-17',
            'status' => 'pending',
            'comp_off_days' => '0.50',
        ]);
        $dateId = DB::table('leave_request_dates')->insertGetId([
            'leave_request_id' => $requestId,
            'employee_id' => $employee->id,
            'leave_date' => '2026-10-17',
            'deduct_as_leave' => 1,
            'paid_day' => '0.00',
            'sick_day' => '0.00',
            'comp_off_day' => '0.50',
            'lwp_day' => '0.00',
        ]);

        app(LeaveAllocationService::class)->adjustLegacyAllocation(
            $allocation,
            ['comp_off_used' => '0.500000'],
            700105,
            'leave_approved',
            'Approved leave request #' . $requestId,
            $requestId
        );
        app(CompOffService::class)->consume($employee, '0.50', $requestId, 700105);

        self::assertSame('1.00', (string) $lot->fresh()->earned_days);
        self::assertSame(1, LeaveCompOffTransactionM::query()->where('leave_request_date_id', $dateId)->where('transaction_type', 'debit')->count());
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_used);
        self::assertSame('0.50', (string) $allocation->fresh()->comp_off_remaining);

        app(LeaveAllocationService::class)->adjustLegacyAllocation(
            $allocation->fresh(),
            ['comp_off_used' => '-0.500000'],
            700105,
            'leave_cancelled_reversal',
            'Cancelled leave request #' . $requestId,
            $requestId
        );
        app(CompOffService::class)->refund($employee, '0.50', $requestId, 700105);

        self::assertSame('1.00', (string) $lot->fresh()->earned_days);
        self::assertSame(1, LeaveCompOffTransactionM::query()->where('leave_request_date_id', $dateId)->where('transaction_type', 'reversal')->count());
        self::assertSame('0.00', (string) $allocation->fresh()->comp_off_used);
        self::assertSame('1.00', (string) $allocation->fresh()->comp_off_remaining);
    }

    /** @return array{EmployeeM, LeavePolicyM, LeaveAllocationM} */
    private function employeeAndAllocation(string $suffix, bool $ledgerBacked): array
    {
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Manual Comp-Off policy ' . $suffix,
            'annual_total_leaves' => '25.00',
            'annual_paid_leaves' => '18.00',
            'annual_sick_leaves' => '7.00',
            'probation_leave_limit' => '1.00',
            'internship_leave_limit' => '1.00',
            'unpaid_intern_leave_limit' => '1.00',
            'request_unit' => '0.50',
            'max_leave_at_once' => '15.00',
            'leave_lapse_month' => 12,
            'leave_lapse_day' => 31,
            'lapse_grace_days' => 10,
            'is_active' => 1,
        ]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0,
            'employee_code' => 'CO-' . $suffix . '-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'is_paid_intern' => 1,
            'work_mode' => 'wfo',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
            'joining_date' => '2026-01-01',
            'confirmation_date' => '2026-01-01',
        ]);
        $employee = EmployeeM::query()->findOrFail($employeeId);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'policy_id' => $policy->id,
            'year' => 2026,
            'employment_stage' => 'permanent',
            'paid_allocated' => '0.00',
            'sick_allocated' => '0.00',
            'total_allocated' => '0.00',
            'paid_used' => '0.00',
            'sick_used' => '0.00',
            'comp_off_allocated' => '0.00',
            'comp_off_used' => '0.00',
            'comp_off_remaining' => '0.00',
            'paid_remaining' => '0.00',
            'sick_remaining' => '0.00',
            'total_used' => '0.00',
            'total_remaining' => '0.00',
            'lwp_used' => '0.00',
            'uses_ledger' => $ledgerBacked,
            'ledger_effective_from' => $ledgerBacked ? '2026-01-01' : null,
            'allocation_from_date' => '2026-01-01',
            'allocation_to_date' => '2026-12-31',
        ]);

        return [$employee, $policy, $allocation];
    }
}
