<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeavePolicyCalculatorS;
use App\Services\HRMS\Leave\LeavePolicyService;
use App\Services\HRMS\Leave\LeaveUnitPolicy;
use App\Services\HRMS\Leave\PaidLeaveSplitter;
use App\Services\HRMS\Leave\SandwichLeaveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AllLeaveCasesComprehensiveTest extends TestCase
{
    use DatabaseTransactions;

    private LeavePolicyM $policy;
    private LeaveTypeM $plType;
    private LeaveTypeM $slType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new LeavePolicyM([
            'max_leave_at_once' => null,
            'request_unit' => '0.50',
            'nov_dec_half_usage_enabled' => true,
            'nov_dec_threshold_balance' => '10.00',
            'nov_dec_usage_percentage' => '50.00',
            'leave_lapse_month' => 12,
            'leave_lapse_day' => 31,
            'lapse_grace_days' => 10,
        ]);

        $this->plType = new LeaveTypeM(['code' => 'PL', 'is_paid' => true, 'is_sick' => false, 'is_lwp' => false, 'is_comp_off' => false, 'allow_half_day' => true]);
        $this->slType = new LeaveTypeM(['code' => 'SL', 'is_paid' => true, 'is_sick' => true, 'is_lwp' => false, 'is_comp_off' => false, 'allow_half_day' => true]);
    }

    /**
     * CASE 1: Normal Month (March) - Standard PL leave with sufficient balance
     */
    public function test_case_1_normal_month_sufficient_pl_balance(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '10.000000',
            slAvail: '5.000000',
            dates: ['2026-03-02', '2026-03-03', '2026-03-04'] // 3 days
        );

        $result = $calc->calculate($employee, $this->plType, ['start_date' => '2026-03-02', 'end_date' => '2026-03-04']);

        self::assertSame('3.000000', $result['deducted_days']);
        self::assertSame('3.000000', $result['paid_days']);
        self::assertSame('0.000000', $result['sick_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertNull($result['nov_dec_rule']); // Nov/Dec rule MUST be null for March
    }

    /**
     * CASE 2: Normal Month (March) - Insufficient PL spills over to SL
     */
    public function test_case_2_normal_month_insufficient_pl_spills_to_sl(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '1.000000',
            slAvail: '4.000000',
            dates: ['2026-03-02', '2026-03-03', '2026-03-04'] // 3 days
        );

        $result = $calc->calculate($employee, $this->plType, ['start_date' => '2026-03-02', 'end_date' => '2026-03-04']);

        self::assertSame('3.000000', $result['deducted_days']);
        self::assertSame('1.000000', $result['paid_days']);
        self::assertSame('2.000000', $result['sick_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertNull($result['nov_dec_rule']);
    }

    /**
     * CASE 3: Normal Month (March) - Insufficient PL & SL spills over to LWP
     */
    public function test_case_3_normal_month_insufficient_balance_spills_to_lwp(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '1.000000',
            slAvail: '1.000000',
            dates: ['2026-03-02', '2026-03-03', '2026-03-04'] // 3 days
        );

        $result = $calc->calculate($employee, $this->plType, ['start_date' => '2026-03-02', 'end_date' => '2026-03-04']);

        self::assertSame('3.000000', $result['deducted_days']);
        self::assertSame('1.000000', $result['paid_days']);
        self::assertSame('1.000000', $result['sick_days']);
        self::assertSame('1.000000', $result['lwp_days']);
    }

    /**
     * CASE 4: November Leave when Balance <= 10.0 (Threshold not exceeded)
     * Rule MUST be inactive, 100% of leaves available without 50% cap
     */
    public function test_case_4_november_leave_when_balance_less_or_equal_to_10(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '6.000000',
            slAvail: '2.000000', // Total = 8.0 (<= 10.0 threshold)
            dates: ['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06'] // 5 days
        );

        $result = $calc->calculate($employee, $this->plType, ['start_date' => '2026-11-02', 'end_date' => '2026-11-06']);

        self::assertSame('5.000000', $result['deducted_days']);
        self::assertSame('5.000000', $result['paid_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        // Nov Dec rule inactive because total balance <= 10.0
        self::assertFalse($result['nov_dec_rule']['active'] ?? false);
    }

    /**
     * CASE 5: November Leave when Balance > 10.0 (e.g. 17.0) and request is within 50% cap (8.5)
     */
    public function test_case_5_november_leave_within_50_percent_cap(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '12.000000',
            slAvail: '5.000000', // Total = 17.0 (> 10.0), 50% Cap = 8.5
            dates: ['2026-11-02', '2026-11-03', '2026-11-04'] // 3 days (<= 8.5)
        );

        $result = $calc->calculate($employee, $this->plType, ['start_date' => '2026-11-02', 'end_date' => '2026-11-04']);

        self::assertSame('3.000000', $result['deducted_days']);
        self::assertSame('3.000000', $result['paid_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertTrue($result['nov_dec_rule']['active']);
        self::assertEquals(17.0, $result['nov_dec_rule']['total_remaining']);
        self::assertEquals(8.5, $result['nov_dec_rule']['allowed_limit']);
        self::assertFalse($result['nov_dec_rule']['cap_exceeded'] ?? false); // Cap NOT exceeded
    }

    /**
     * CASE 6: November Leave when Balance > 10.0 (17.0) and request exceeds 50% cap (e.g. 12 days applied)
     */
    public function test_case_6_november_leave_exceeding_50_percent_cap(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $dates = [];
        for ($d = 1; $d <= 12; $d++) {
            $dates[] = sprintf('2026-11-%02d', $d);
        }

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '12.000000',
            slAvail: '5.000000', // Total = 17.0, 50% Cap = 8.5
            dates: $dates // 12 days
        );

        $result = $calc->calculate($employee, $this->plType, [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-12',
            'bypass_notice_period' => true,
            'bypass_duplicate_validation' => true,
        ]);

        self::assertSame('12.000000', $result['deducted_days']);
        self::assertSame('8.500000', $result['paid_days']); // Capped at 8.50
        self::assertSame('3.500000', $result['lwp_days']);  // 12.0 - 8.5 = 3.50
        self::assertTrue($result['nov_dec_rule']['active']);
        self::assertTrue($result['nov_dec_rule']['cap_exceeded']);
        self::assertEquals(8.5, $result['nov_dec_rule']['request_nov_dec_paid']);
        self::assertEquals(3.5, $result['nov_dec_rule']['request_nov_dec_lwp']);
    }

    /**
     * CASE 7: Cumulative Nov & Dec requests (Aishwarya Ovhal real scenario)
     * Jan-Oct used: 8.0 days.
     * Annual Entitlement: 25.0 days.
     * Entering Nov Balance: 17.0 days. 50% Cap: 8.5 days.
     * Req 1: 3.0 days approved in Nov (Leaves 5.5 days cap).
     * Req 2: 18.0 days applied (13 to 30 Nov) -> Must get 5.5 paid + 12.5 LWP.
     */
    public function test_case_7_cumulative_nov_dec_requests_ledger_backed(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        // Seed transactions in ledger:
        // Jan-Oct debits: -5.0 PL, -3.0 SL = -8.0 Total
        DB::table('leave_balance_transactions')->insert([
            'leave_allocation_id' => $allocation->id,
            'effective_date' => '2026-08-20 00:00:00',
            'bucket' => 'PL',
            'transaction_type' => 'leave_debit',
            'amount' => '-5.000000',
            'idempotency_key' => bin2hex(random_bytes(16)),
            'created_at' => now(),
        ]);
        DB::table('leave_balance_transactions')->insert([
            'leave_allocation_id' => $allocation->id,
            'effective_date' => '2026-10-15 00:00:00',
            'bucket' => 'SL',
            'transaction_type' => 'leave_debit',
            'amount' => '-3.000000',
            'idempotency_key' => bin2hex(random_bytes(16)),
            'created_at' => now(),
        ]);

        // Nov already used: -3.0 PL on 2026-11-10
        DB::table('leave_balance_transactions')->insert([
            'leave_allocation_id' => $allocation->id,
            'effective_date' => '2026-11-10 00:00:00',
            'bucket' => 'PL',
            'transaction_type' => 'leave_debit',
            'amount' => '-3.000000',
            'idempotency_key' => bin2hex(random_bytes(16)),
            'created_at' => now(),
        ]);

        // Now test 18 days in Nov (13 to 30 Nov)
        $dates = [];
        for ($d = 13; $d <= 30; $d++) {
            $dates[] = sprintf('2026-11-%02d', $d);
        }

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '10.000000',
            slAvail: '4.000000',
            dates: $dates,
            annualEntitlement: '25.000000'
        );

        $result = $calc->calculate($employee, $this->plType, [
            'start_date' => '2026-11-13',
            'end_date' => '2026-11-30',
            'bypass_notice_period' => true,
            'bypass_duplicate_validation' => true,
        ]);

        self::assertSame('18.000000', $result['deducted_days']);
        self::assertSame('5.500000', $result['paid_days']); // Exactly 5.50 days
        self::assertSame('0.000000', $result['sick_days']);
        self::assertSame('12.500000', $result['lwp_days']); // Exactly 12.50 days LWP
        self::assertTrue($result['nov_dec_rule']['active']);
        self::assertEquals(17.0, $result['nov_dec_rule']['total_remaining']);
        self::assertEquals(8.5, $result['nov_dec_rule']['allowed_limit']);
        self::assertEquals(3.0, $result['nov_dec_rule']['already_used']);
        self::assertEquals('5.500000', $result['nov_dec_rule']['allowed_remaining']);
        self::assertTrue($result['nov_dec_rule']['cap_exceeded']);
    }

    /**
     * CASE 8: Cross-Month Range (October 28 to November 6)
     * 4 days in October + 6 days in November.
     * October days must be 100% paid from general balance without cap.
     */
    public function test_case_8_cross_month_october_into_november(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $dates = [
            '2026-10-28', '2026-10-29', '2026-10-30', '2026-10-31', // 4 Oct days
            '2026-11-01', '2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06' // 6 Nov days
        ];

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '14.000000',
            slAvail: '6.000000', // Total = 20.0 entering Oct
            dates: $dates,
            annualEntitlement: '20.000000'
        );

        $result = $calc->calculate($employee, $this->plType, [
            'start_date' => '2026-10-28',
            'end_date' => '2026-11-06',
            'bypass_notice_period' => true,
            'bypass_duplicate_validation' => true,
        ]);

        self::assertSame('10.000000', $result['deducted_days']);
        // Oct 4 days are paid. Balance entering Nov = 20 - 4 = 16 days.
        // 50% cap for Nov = 8.0 days.
        // 6 Nov days <= 8.0 cap, so all 6 Nov days are paid!
        self::assertSame('10.000000', $result['paid_days']);
        self::assertSame('0.000000', $result['lwp_days']);
        self::assertEquals(4.0, $result['nov_dec_rule']['request_other_months_paid']);
        self::assertEquals(6.0, $result['nov_dec_rule']['request_nov_dec_paid']);
        self::assertFalse($result['nov_dec_rule']['cap_exceeded']);
    }

    /**
     * CASE 9: Half-Day Leave in November
     */
    public function test_case_9_half_day_leave_in_november(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->createAllocation($employeeId, 2026);
        $employee = new EmployeeM(['id' => $employeeId]);

        $calc = $this->buildCalculator(
            $allocation,
            plAvail: '10.000000',
            slAvail: '4.000000', // Total = 14.0 (> 10.0)
            dates: ['2026-11-05'],
            isHalfDay: true
        );

        $result = $calc->calculate($employee, $this->plType, [
            'start_date' => '2026-11-05',
            'end_date' => '2026-11-05',
            'is_half_day' => true,
            'bypass_notice_period' => true,
            'bypass_duplicate_validation' => true,
        ]);

        self::assertSame('0.500000', $result['deducted_days']);
        self::assertSame('0.500000', $result['paid_days']);
        self::assertSame('0.000000', $result['lwp_days']);
    }

    private function createAllocation(int $employeeId, int $year): LeaveAllocationM
    {
        return LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'year' => $year,
            'employment_stage' => 'permanent',
            'uses_ledger' => true,
            'paid_remaining' => '0.00',
            'sick_remaining' => '0.00',
            'total_remaining' => '0.00',
        ]);
    }

    private function buildCalculator(
        LeaveAllocationM $allocation,
        string $plAvail,
        string $slAvail,
        array $dates,
        ?string $annualEntitlement = null,
        bool $isHalfDay = false
    ): LeavePolicyCalculatorS {
        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn($this->policy);

        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($allocation);
        if ($annualEntitlement !== null) {
            $entObj = new \App\Services\HRMS\Leave\LeaveEntitlementResult(
                stage: 'permanent',
                totalAllocated: (float) $annualEntitlement,
                paidAllocated: 18.0,
                sickAllocated: 7.0,
                monthlyQuota: 2.083333
            );
            $allocationService->method('calculateEntitlement')->willReturn($entObj);
        }

        $sandwich = $this->createMock(SandwichLeaveService::class);
        $dateRows = array_map(fn($d) => [
            'leave_date' => $d,
            'day_name' => Carbon::parse($d)->format('l'),
            'is_working_day' => true,
            'is_weekoff' => false,
            'is_holiday' => false,
            'is_sandwich_day' => false,
            'deduct_as_leave' => true,
            'leave_type_code' => 'PL',
        ], $dates);
        $sandwich->method('buildDates')->willReturn($dateRows);

        $balance = $this->createMock(LeaveBalanceService::class);
        $balance->method('getLedgerSnapshot')->willReturnCallback(function () use ($plAvail, $slAvail): array {
            return [
                'PL' => ['available' => $plAvail, 'used' => '0.000000'],
                'SL' => ['available' => $slAvail, 'used' => '0.000000'],
            ];
        });

        return new LeavePolicyCalculatorS(
            $policyService,
            $allocationService,
            $sandwich,
            $balance,
            new PaidLeaveSplitter(new LeaveUnitPolicy()),
            new LeaveUnitPolicy()
        );
    }
}
