<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\CompOffM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveCompOffTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeaveCalculationService;
use App\Services\HRMS\Leave\LeavePolicyCalculatorS;
use App\Services\HRMS\Leave\LeavePolicyService;
use App\Services\HRMS\Leave\LeaveUnitPolicy;
use App\Services\HRMS\Leave\PaidLeaveSplitter;
use App\Services\HRMS\Leave\SandwichLeaveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CompOffWaterfallLedgerTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_comp_off_request_uses_only_earned_unexpired_lots_then_pl_before_sl(): void
    {
        Carbon::setTestNow('2026-10-01 12:00:00');
        [$employee, $policy, $allocation] = $this->employeeAndAllocation('WATERFALL');
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 10, '0.500000', null, (int) $policy->id);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::SL, 2026, 10, '0.500000', null, (int) $policy->id);

        $firstLot = $this->credit($employee, '2026-10-10', '0.25', '2026-10-31');
        $secondLot = $this->credit($employee, '2026-10-11', '0.25', '2026-10-31');
        $this->credit($employee, '2026-10-09', '1.00', '2026-10-14');
        $this->credit($employee, '2026-10-16', '1.00', '2026-10-31');

        $compOffType = $this->leaveType('Comp-Off', 'COMP-OFF', true);
        $calculator = $this->calculator($employee, $allocation);
        $result = $calculator->calculate($employee, $compOffType, [
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-15',
        ]);

        self::assertSame('0.500000', $result['comp_off_days']);
        self::assertSame('0.500000', $result['paid_days']);
        self::assertSame('0.000000', $result['sick_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertSame('0.500000', (string) $result['dates'][0]['comp_off_day']);
        self::assertSame('0.500000', (string) $result['dates'][0]['paid_day']);
        self::assertSame([
            (int) $firstLot->id,
            (int) $secondLot->id,
        ], array_column($result['_comp_off_usage_allocations']['2026-10-15']['slices'], 'comp_off_id'));
    }

    public function test_paid_leave_falls_back_to_valid_comp_off_before_lwp(): void
    {
        Carbon::setTestNow('2026-10-01 12:00:00');
        [$employee, , $allocation] = $this->employeeAndAllocation('COFALLBACK');
        $lot = $this->credit($employee, '2026-10-10', '1.00', '2026-10-31');
        $calculator = $this->calculator($employee, $allocation);

        $result = $calculator->calculate($employee, $this->leaveType('Paid Leave', 'PL-CO-FB', false), [
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-15',
        ]);

        self::assertSame('1.000000', $result['comp_off_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertSame('1.000000', (string) $result['dates'][0]['comp_off_day']);
        self::assertSame('0.000000', (string) $result['dates'][0]['lwp_day']);
        self::assertSame([
            (int) $lot->id,
        ], array_column($result['_comp_off_usage_allocations']['2026-10-15']['slices'], 'comp_off_id'));
    }

    public function test_paid_leave_shortfall_does_not_use_expired_comp_off(): void
    {
        Carbon::setTestNow('2026-10-01 12:00:00');
        [$employee, , $allocation] = $this->employeeAndAllocation('EXPIREDCO');
        // Expired on 2026-10-14, leave is on 2026-10-15
        $this->credit($employee, '2026-10-05', '1.00', '2026-10-14');
        $calculator = $this->calculator($employee, $allocation);

        $result = $calculator->calculate($employee, $this->leaveType('Paid Leave', 'PL-EXP-CO', false), [
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-15',
        ]);

        self::assertSame('0.000000', $result['comp_off_days']);
        self::assertSame('1.000000', $result['lwp_days']);
    }

    public function test_comp_off_lot_expires_at_its_date_boundary_and_future_reversals_do_not_rewrite_history(): void
    {
        Carbon::setTestNow('2026-10-20 12:00:00');
        [$employee] = $this->employeeAndAllocation('DATEBOUNDARY');
        $lot = $this->credit($employee, '2026-10-10', '1.00', '2026-10-31');
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->leaveType('Comp-Off', 'COMP-BOUNDARY', true)->id,
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-20',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $debit = LeaveCompOffTransactionM::query()->create([
            'comp_off_id' => $lot->id,
            'employee_id' => $employee->id,
            'leave_request_id' => $requestId,
            'transaction_type' => 'debit',
            'effective_date' => '2026-10-20',
            'amount' => '-0.500000',
            'idempotency_key' => 'comp-off-debit:' . $requestId . ':2026-10-20:' . $lot->id,
        ]);
        $service = app(CompOffService::class);
        $octoberPlan = $service->planLedgerUsageForDates($employee, [[
            'leave_date' => '2026-10-25', 'deduct_as_leave' => true,
        ]], '1.000000');
        self::assertSame('0.500000', $octoberPlan['2026-10-25']['amount']);

        $boundaryPlan = $service->planLedgerUsageForDates($employee, [
            ['leave_date' => '2026-10-31', 'deduct_as_leave' => true],
            ['leave_date' => '2026-11-01', 'deduct_as_leave' => true],
        ], '0.500000');
        self::assertSame('0.500000', $boundaryPlan['2026-10-31']['amount']);
        self::assertSame('0.000000', $boundaryPlan['2026-11-01']['amount']);

        Carbon::setTestNow('2026-11-02 12:00:00');
        LeaveCompOffTransactionM::query()->create([
            'comp_off_id' => $lot->id,
            'employee_id' => $employee->id,
            'leave_request_id' => $requestId,
            'transaction_type' => 'reversal',
            'effective_date' => '2026-11-02',
            'amount' => '0.500000',
            'reverses_transaction_id' => $debit->id,
            'idempotency_key' => 'comp-off-reversal:' . $debit->id,
        ]);
        self::assertSame('0.500000', $service->availableLedgerBalanceForDate($employee, Carbon::parse('2026-10-25', 'Asia/Kolkata')));
        self::assertSame('0.000000', $service->availableLedgerBalanceForDate($employee, Carbon::parse('2026-11-02', 'Asia/Kolkata')));
    }

    public function test_approval_recalculation_can_request_comp_off_credit_locks(): void
    {
        $employee = new EmployeeM(['id' => 900001]);
        $type = new LeaveTypeM(['id' => 900002]);
        $request = new LeaveRequestM(['id' => 900003]);
        $payload = ['start_date' => '2026-10-15', 'end_date' => '2026-10-15'];
        $calculator = $this->createMock(LeavePolicyCalculatorS::class);
        $calculator->expects(self::once())
            ->method('calculate')
            ->with($employee, $type, $payload, $request, true)
            ->willReturn(['test' => 'result']);

        $service = new LeaveCalculationService($calculator);
        self::assertSame(['test' => 'result'], $service->calculate($employee, $type, $payload, $request, true));
    }

    public function test_partial_lot_usage_keeps_original_credit_and_cancellation_reverses_once(): void
    {
        Carbon::setTestNow('2026-10-20 12:00:00');
        [$employee] = $this->employeeAndAllocation('REVERSAL');
        $lot = $this->credit($employee, '2026-10-10', '1.00', '2026-10-31');
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->leaveType('Comp-Off', 'COMP-REVERSAL', true)->id,
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-20',
            'status' => 'approved',
            'comp_off_days' => '0.50',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $dateId = DB::table('leave_request_dates')->insertGetId([
            'leave_request_id' => $requestId,
            'employee_id' => $employee->id,
            'leave_date' => '2026-10-20',
            'deduct_as_leave' => 1,
            'comp_off_day' => '0.50',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $service = app(CompOffService::class);
        $plan = $service->planLedgerUsageForDates($employee, [[
            'leave_date' => '2026-10-20',
            'deduct_as_leave' => true,
        ]], '0.500000');

        $service->postLedgerUsage($employee, $requestId, $plan, ['2026-10-20' => $dateId], 700001);
        self::assertSame('1.00', $lot->fresh()->earned_days);
        self::assertSame('earned', $lot->fresh()->status);
        self::assertSame('-0.500000', (string) LeaveCompOffTransactionM::query()->where('leave_request_id', $requestId)->firstOrFail()->amount);
        app(\App\Services\HRMS\Leave\LeaveMonthlyBalanceService::class)->rebuildEmployeeThrough($employee, 2026, 10);
        $passbook = DB::table('leave_monthly_balances')->where('employee_id', $employee->id)
            ->where('year', 2026)->where('month', 10)->first();
        self::assertSame('1.000000', (string) $passbook->comp_off_earned);
        self::assertSame('0.500000', (string) $passbook->comp_off_used);
        self::assertSame('0.500000', (string) $passbook->comp_off_closing);

        Carbon::setTestNow('2026-11-02 12:00:00');
        self::assertTrue($service->reverseLedgerUsageForRequest($employee, $requestId, 700001, 'Test cancellation'));
        self::assertTrue($service->reverseLedgerUsageForRequest($employee, $requestId, 700001, 'Repeated cancellation'));
        self::assertSame(1, LeaveCompOffTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'reversal')->count());
        self::assertSame('0.500000', (string) LeaveCompOffTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'reversal')->firstOrFail()->amount);
        self::assertSame('1.00', $lot->fresh()->earned_days);
        self::assertSame('expired', $lot->fresh()->status);
        $this->assertSame('0.000000', $service->availableLedgerBalanceForDate($employee, Carbon::parse('2026-11-02', 'Asia/Kolkata')));
        DB::table('leave_requests')->where('id', $requestId)->update(['status' => 'cancelled']);
        app(\App\Services\HRMS\Leave\LeaveMonthlyBalanceService::class)->rebuildEmployeeThrough($employee, 2026, 10);
        $passbook = DB::table('leave_monthly_balances')->where('employee_id', $employee->id)
            ->where('year', 2026)->where('month', 10)->first();
        self::assertSame('0.000000', (string) $passbook->comp_off_used);
        self::assertSame('1.000000', (string) $passbook->comp_off_lapsed);
        self::assertSame('0.000000', (string) $passbook->comp_off_closing);
    }

    private function calculator(EmployeeM $employee, LeaveAllocationM $allocation): LeavePolicyCalculatorS
    {
        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($allocation);
        $allocationService->method('assertStageRequestAllowed');

        $sandwich = $this->createMock(SandwichLeaveService::class);
        $sandwich->method('buildDates')->willReturnCallback(static function (EmployeeM $employee, Carbon $start, Carbon $end): array {
            return [[
                'leave_date' => $start->toDateString(),
                'day_name' => $start->format('l'),
                'is_working_day' => true,
                'is_weekoff' => false,
                'is_holiday' => false,
                'is_sandwich_day' => false,
                'deduct_as_leave' => true,
                'leave_type_code' => 'COMP-OFF',
            ]];
        });

        $unitPolicy = app(LeaveUnitPolicy::class);
        return new LeavePolicyCalculatorS(
            app(LeavePolicyService::class),
            $allocationService,
            $sandwich,
            app(LeaveBalanceService::class),
            new PaidLeaveSplitter($unitPolicy),
            $unitPolicy,
            app(CompOffService::class)
        );
    }

    /** @return array{EmployeeM, LeavePolicyM, LeaveAllocationM} */
    private function employeeAndAllocation(string $code): array
    {
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Comp-Off test policy ' . $code,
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
            'employee_code' => 'CO-' . $code . '-' . strtoupper(bin2hex(random_bytes(4))),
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
            'uses_ledger' => 1,
            'confirmation_date' => '2026-01-01',
            'allocation_from_date' => '2026-01-01',
            'allocation_to_date' => '2026-12-31',
        ]);

        return [$employee, $policy, $allocation];
    }

    private function credit(EmployeeM $employee, string $workedDate, string $days, ?string $expiryDate): CompOffM
    {
        return CompOffM::query()->create([
            'employee_id' => $employee->id,
            'worked_date' => $workedDate,
            'earned_days' => $days,
            'expiry_date' => $expiryDate,
            'status' => 'earned',
        ]);
    }

    private function leaveType(string $name, string $code, bool $isCompOff): LeaveTypeM
    {
        return LeaveTypeM::query()->create([
            'name' => $name,
            'code' => $code,
            'is_paid' => $isCompOff ? 0 : 1,
            'is_sick' => 0,
            'is_lwp' => 0,
            'is_comp_off' => $isCompOff,
            'is_active' => 1,
            'allow_half_day' => 1,
        ]);
    }
}
