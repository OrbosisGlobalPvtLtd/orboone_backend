<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeavePolicyCalculatorS;
use App\Services\HRMS\Leave\LeavePolicyService;
use App\Services\HRMS\Leave\LeaveValidationService;
use App\Services\HRMS\Leave\MonthlyLeaveQuotaService;
use App\Services\HRMS\Leave\PaidLeaveSplitter;
use App\Services\HRMS\Leave\SandwichLeaveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LeaveLedgerRequestValidationAndSplitTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_api_and_web_shared_validation_rejects_forged_quarter_days(): void
    {
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1]);
        $policy = LeavePolicyM::query()->where('is_active', true)->first();
        $employeeId = DB::table('employees_new')->insertGetId([
            'employee_code' => 'LRV-' . strtoupper(bin2hex(random_bytes(4))), 'employment_type' => 'full_time',
            'employee_stage' => 'permanent', 'work_mode' => 'wfo', 'joining_date' => '2026-01-01',
            'confirmation_date' => '2026-01-01', 'employment_status' => 'active', 'is_active' => 1,
            'leave_policy_id' => $policy?->id,
        ]);
        foreach (['0.25', '1.25'] as $amount) {
            $payload = [
                'employee_id' => $employeeId,
                'leave_type_id' => $typeId, 'start_date' => '2026-11-01', 'end_date' => '2026-11-01',
                'reason' => 'Test', 'requested_days' => $amount,
            ];
            try {
                LeaveValidationService::validate($payload); self::fail('API validation accepted ' . $amount);
            } catch (ValidationException) { self::assertTrue(true); }
            $validator = Validator::make($payload, LeaveValidationService::rules($payload), LeaveValidationService::messages());
            self::assertTrue($validator->fails(), 'Web FormRequest rules accepted ' . $amount);
        }
    }

    public function test_ledger_split_is_per_date_and_uses_each_calendar_year_balance(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $december = $this->allocation($employeeId, 2026);
        $january = $this->allocation($employeeId, 2027);
        $policy = new LeavePolicyM(['max_leave_at_once' => null, 'request_unit' => '0.50', 'nov_dec_half_usage_enabled' => true,
            'leave_lapse_month' => 12, 'leave_lapse_day' => 31, 'lapse_grace_days' => 10]);
        $type = new LeaveTypeM(['code' => 'PL', 'is_paid' => true, 'is_sick' => false, 'is_lwp' => false, 'is_comp_off' => false, 'allow_half_day' => true]);
        $employee = new EmployeeM(['id' => $employeeId]);

        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn($policy);
        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($december);
        $sandwich = $this->createMock(SandwichLeaveService::class);
        $sandwich->method('buildDates')->willReturn([
            $this->dateRow('2026-12-31'), $this->dateRow('2027-01-01'),
        ]);
        $balance = $this->createMock(LeaveBalanceService::class);
        $balance->method('getLedgerSnapshot')->willReturnCallback(function (LeaveAllocationM $allocation) use ($december, $january): array {
            $pl = $allocation->id === $december->id ? '1.000000' : '2.000000';
            $sl = $allocation->id === $december->id ? '0.000000' : '3.000000';
            return ['PL' => ['available' => $pl, 'used' => '0.000000'], 'SL' => ['available' => $sl, 'used' => '0.000000']];
        });
        $calculator = new LeavePolicyCalculatorS($policyService, $allocationService, $sandwich, $balance,
            new PaidLeaveSplitter(new \App\Services\HRMS\Leave\LeaveUnitPolicy()), new \App\Services\HRMS\Leave\LeaveUnitPolicy());

        Carbon::setTestNow('2027-01-05 12:00:00');
        try {
            $result = $calculator->calculate($employee, $type, ['start_date' => '2026-12-31', 'end_date' => '2027-01-01']);
            self::assertSame('2.000000', $result['paid_days']);
            self::assertSame('0.000000', $result['sick_days']);
            self::assertSame('0.000000', $result['lwp_days']);
            self::assertSame('1.000000', $result['dates'][0]['paid_day']);
            self::assertSame('1.000000', $result['dates'][1]['paid_day']);

            Carbon::setTestNow('2027-01-11 12:00:00');
            $late = $calculator->calculate($employee, $type, ['start_date' => '2026-12-31', 'end_date' => '2027-01-01']);
            self::assertSame('1.000000', $late['paid_days']);
            self::assertSame('1.000000', $late['lwp_days']);
            self::assertSame('1.000000', $late['dates'][0]['lwp_day']);
            self::assertSame('1.000000', $late['dates'][1]['paid_day']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_permanent_request_remains_blocked_until_ledger_enrollment(): void
    {
        $policy = new LeavePolicyM(['max_leave_at_once' => null]);
        $type = new LeaveTypeM(['code' => 'PL', 'is_paid' => true, 'is_sick' => false, 'is_lwp' => false, 'is_comp_off' => false, 'allow_half_day' => true]);
        $employee = new EmployeeM(['id' => random_int(2_000_000_000, 8_000_000_000)]);
        $allocation = new LeaveAllocationM(['employee_id' => $employee->id, 'year' => 2025, 'employment_stage' => 'permanent',
            'paid_remaining' => '1.50', 'sick_remaining' => '3.00', 'comp_off_remaining' => '0.00', 'total_remaining' => '4.50']);
        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn($policy);
        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($allocation);
        $sandwich = $this->createMock(SandwichLeaveService::class);
        $sandwich->method('buildDates')->willReturn([$this->dateRow('2025-10-20')]);
        $balance = $this->createMock(LeaveBalanceService::class);
        $calculator = new LeavePolicyCalculatorS($policyService, $allocationService, $sandwich, $balance,
            new PaidLeaveSplitter(new \App\Services\HRMS\Leave\LeaveUnitPolicy()), new \App\Services\HRMS\Leave\LeaveUnitPolicy());

        try {
            $calculator->calculate($employee, $type, ['start_date' => '2025-10-20', 'end_date' => '2025-10-20']);
            self::fail('The retired permanent leave flow must not process a request.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            self::assertStringContainsString('not enabled for the new leave model', $exception->errors()['allocation'][0]);
        }
    }

    public function test_ledger_split_enforces_november_and_december_50_percent_cap_when_balance_exceeds_threshold(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $allocation = $this->allocation($employeeId, 2026);
        $policy = new LeavePolicyM([
            'max_leave_at_once' => null,
            'request_unit' => '0.50',
            'nov_dec_half_usage_enabled' => true,
            'nov_dec_threshold_balance' => '10.00',
            'nov_dec_usage_percentage' => '50.00',
            'leave_lapse_month' => 12,
            'leave_lapse_day' => 31,
            'lapse_grace_days' => 10,
        ]);
        $type = new LeaveTypeM(['code' => 'PL', 'is_paid' => true, 'is_sick' => false, 'is_lwp' => false, 'is_comp_off' => false, 'allow_half_day' => true]);
        $employee = new EmployeeM(['id' => $employeeId]);

        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn($policy);
        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($allocation);
        $sandwich = $this->createMock(SandwichLeaveService::class);
        $dates = [
            $this->dateRow('2026-11-10'),
            $this->dateRow('2026-11-11'),
            $this->dateRow('2026-11-12'),
            $this->dateRow('2026-11-13'),
            $this->dateRow('2026-11-14'),
            $this->dateRow('2026-11-15'),
            $this->dateRow('2026-11-16'),
            $this->dateRow('2026-11-17'),
        ];
        $sandwich->method('buildDates')->willReturn($dates);
        $balance = $this->createMock(LeaveBalanceService::class);
        $balance->method('getLedgerSnapshot')->willReturnCallback(function (LeaveAllocationM $alloc): array {
            return [
                'PL' => ['available' => '10.000000', 'used' => '0.000000'],
                'SL' => ['available' => '2.000000', 'used' => '0.000000'],
            ];
        });

        $calculator = new LeavePolicyCalculatorS(
            $policyService,
            $allocationService,
            $sandwich,
            $balance,
            new PaidLeaveSplitter(new \App\Services\HRMS\Leave\LeaveUnitPolicy()),
            new \App\Services\HRMS\Leave\LeaveUnitPolicy()
        );

        $result = $calculator->calculate($employee, $type, [
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-17',
            'is_half_day' => false,
            'emergency_leave' => true,
            'bypass_notice_period' => true,
            'bypass_duplicate_validation' => true,
        ]);

        self::assertSame('8.000000', $result['deducted_days']);
        self::assertSame('6.000000', $result['paid_days']);
        self::assertSame('2.000000', $result['lwp_days']);
        self::assertNotNull($result['nov_dec_rule']);
        self::assertTrue($result['nov_dec_rule']['active']);
        self::assertEquals(12.0, $result['nov_dec_rule']['total_remaining']);
        self::assertEquals(6.0, $result['nov_dec_rule']['allowed_limit']);
        self::assertEquals(6.0, $result['nov_dec_rule']['lapsed_leaves']);
        self::assertStringContainsString('Converted to LWP: Exceeded 50% November & December leave utilization cap', $result['dates'][6]['remarks']);
        self::assertStringContainsString('Converted to LWP: Exceeded 50% November & December leave utilization cap', $result['dates'][7]['remarks']);
    }

    private function allocation(int $employeeId, int $year): LeaveAllocationM
    {
        return LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => $year, 'employment_stage' => 'permanent', 'uses_ledger' => true,
            'paid_remaining' => '0.00', 'sick_remaining' => '0.00', 'total_remaining' => '0.00',
        ]);
    }

    private function dateRow(string $date): array
    {
        return ['leave_date' => $date, 'day_name' => 'Thursday', 'is_working_day' => true, 'is_weekoff' => false,
            'is_holiday' => false, 'is_sandwich_day' => false, 'deduct_as_leave' => true, 'leave_type_code' => 'PL'];
    }
}
