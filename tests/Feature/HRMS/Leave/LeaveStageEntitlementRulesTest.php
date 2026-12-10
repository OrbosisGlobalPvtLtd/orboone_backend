<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Employee\EmployeeEligibilityS;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeavePolicyCalculatorS;
use App\Services\HRMS\Leave\LeavePolicyService;
use App\Services\HRMS\Leave\LeaveUnitPolicy;
use App\Services\HRMS\Leave\MonthlyLeaveQuotaService;
use App\Services\HRMS\Leave\PaidLeaveSplitter;
use App\Services\HRMS\Leave\SandwichLeaveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LeaveStageEntitlementRulesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_stage_resolution_always_reuses_latest_row_for_current_stage(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $older = $this->allocation($employeeId, 2025, 'internship');
        $latest = $this->allocation($employeeId, 2026, 'internship');
        $employee = new EmployeeM(['id' => $employeeId, 'employee_stage' => 'internship']);

        $service = app(LeaveAllocationService::class);
        self::assertSame($latest->id, $service->getOrGenerate($employee, 2027)->id);

        self::assertSame($latest->id, $service->getOrGenerate($employee, 2026)->id);
        self::assertNotSame($older->id, $latest->id);
    }

    public function test_stage_recalculation_caps_entitlement_at_one_and_preserves_comp_off(): void
    {
        $service = new LeaveAllocationService(
            $this->createMock(LeavePolicyService::class),
            $this->createMock(EmployeeEligibilityS::class)
        );
        $policy = new LeavePolicyM([
            'annual_total_leaves' => 25, 'annual_paid_leaves' => 18, 'annual_sick_leaves' => 7,
            'monthly_leave_limit' => 2, 'probation_leave_limit' => 1, 'internship_leave_limit' => 1, 'request_unit' => '0.50',
        ]);
        $employee = new EmployeeM(['id' => 44, 'employee_stage' => 'probation', 'is_paid_intern' => 1]);
        $allocation = new LeaveAllocationM([
            'employee_id' => 44, 'year' => 2026, 'employment_stage' => 'probation',
            'paid_used' => '0.50', 'sick_used' => '0.25', 'lwp_used' => '0.50',
            'comp_off_allocated' => '2.00', 'comp_off_used' => '0.50',
        ]);
        $allocation->setRelation('employee', $employee);

        $service->recalculateAllocationFields($allocation, $policy, $employee);

        self::assertSame('1.00', (string) $allocation->paid_allocated);
        self::assertSame('0.50', (string) $allocation->paid_remaining);
        self::assertSame('0.00', (string) $allocation->sick_allocated);
        self::assertSame('1.50', (string) $allocation->comp_off_remaining);
        self::assertSame('2.00', (string) $allocation->total_remaining);
    }

    public function test_same_year_stage_transition_resets_only_entitlement_counters(): void
    {
        $employeeId = random_int(2_000_000_000, 8_000_000_000);
        $existing = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2026, 'employment_stage' => 'internship',
            'total_allocated' => '1.00', 'paid_allocated' => '1.00', 'sick_allocated' => '0.00',
            'paid_used' => '0.50', 'sick_used' => '0.25', 'lwp_used' => '0.50', 'total_used' => '1.75',
            'comp_off_allocated' => '2.00', 'comp_off_used' => '0.50', 'comp_off_remaining' => '1.50',
            'paid_remaining' => '0.50', 'sick_remaining' => '0.00', 'total_remaining' => '2.00', 'is_locked' => false,
        ]);
        $employee = new EmployeeM(['id' => $employeeId, 'employee_stage' => 'probation',
            'probation_start_date' => '2026-06-01', 'is_paid_intern' => 1,
            'employment_status' => 'active', 'is_active' => true]);
        $policy = new LeavePolicyM([
            'annual_total_leaves' => 25, 'annual_paid_leaves' => 18, 'annual_sick_leaves' => 7,
            'monthly_leave_limit' => 2, 'probation_leave_limit' => 1, 'internship_leave_limit' => 1, 'request_unit' => '0.50',
        ]);
        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn($policy);
        $eligibility = $this->createMock(EmployeeEligibilityS::class);
        $eligibility->method('canUseLeave')->willReturn(true);
        $service = new LeaveAllocationService($policyService, $eligibility);

        $updated = $service->generateForEmployee($employee, 2026, null, 'probation');

        self::assertSame($existing->id, $updated->id);
        self::assertSame('probation', $updated->employment_stage);
        self::assertSame('1.00', (string) $updated->paid_allocated);
        self::assertSame('0.00', (string) $updated->paid_used);
        self::assertSame('0.00', (string) $updated->sick_used);
        self::assertSame('0.00', (string) $updated->lwp_used);
        self::assertSame('0.50', (string) $updated->comp_off_used);
        self::assertSame('2.00', (string) $updated->comp_off_allocated);
    }

    public function test_unpaid_intern_cannot_request_after_whole_stage_entitlement_is_used(): void
    {
        $allocation = new LeaveAllocationM([
            'employee_id' => 91, 'year' => 2026, 'employment_stage' => 'internship',
            'paid_remaining' => '0.00', 'sick_remaining' => '0.00', 'lwp_used' => '1.00',
        ]);
        $employee = new EmployeeM(['id' => 91, 'employee_stage' => 'internship', 'is_paid_intern' => 0]);
        $policyService = $this->createMock(LeavePolicyService::class);
        $policyService->method('forEmployee')->willReturn(new LeavePolicyM(['max_leave_at_once' => null, 'request_unit' => '0.50']));
        $allocationService = $this->createMock(LeaveAllocationService::class);
        $allocationService->method('getOrGenerate')->willReturn($allocation);
        $allocationService->method('isUnpaidInternEmployee')->with($employee)->willReturn(true);
        $allocationService->expects(self::once())->method('assertStageRequestAllowed')
            ->with($employee, $allocation, '1.000000')
            ->willThrowException(ValidationException::withMessages(['leave_type_id' => 'Stage entitlement exhausted.']));
        $sandwich = $this->createMock(SandwichLeaveService::class);
        $sandwich->method('buildDates')->willReturn([[
            'leave_date' => '2026-11-10', 'day_name' => 'Tuesday', 'is_working_day' => true,
            'is_weekoff' => false, 'is_holiday' => false, 'is_sandwich_day' => false,
            'deduct_as_leave' => true, 'leave_type_code' => 'PL',
        ]]);
        $calculator = new LeavePolicyCalculatorS(
            $policyService, $allocationService, $sandwich,
            $this->createMock(LeaveBalanceService::class),
            new PaidLeaveSplitter(new LeaveUnitPolicy()), new LeaveUnitPolicy()
        );
        $type = new LeaveTypeM(['code' => 'PL', 'is_paid' => true, 'is_sick' => false, 'is_lwp' => false,
            'is_comp_off' => false, 'allow_half_day' => true, 'max_days_per_request' => null]);
        Carbon::setTestNow('2026-10-01 12:00:00');
        try {
            $this->expectException(ValidationException::class);
            $calculator->calculate($employee, $type, ['start_date' => '2026-11-10', 'end_date' => '2026-11-10']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unpaid_intern_excess_is_rejected_by_the_stage_rule_owner(): void
    {
        $service = new LeaveAllocationService(
            $this->createMock(LeavePolicyService::class),
            $this->createMock(EmployeeEligibilityS::class)
        );
        $employee = new EmployeeM(['id' => 92, 'employee_stage' => 'internship', 'is_paid_intern' => 0]);
        $allocation = new LeaveAllocationM(['employment_stage' => 'internship', 'lwp_used' => '0.50']);

        $this->expectException(ValidationException::class);
        $service->assertStageRequestAllowed($employee, $allocation, '1.000000');
    }

    private function allocation(int $employeeId, int $year, string $stage): LeaveAllocationM
    {
        return LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => $year, 'employment_stage' => $stage,
            'total_allocated' => '1.00', 'paid_allocated' => '1.00', 'sick_allocated' => '0.00',
            'paid_remaining' => '1.00', 'sick_remaining' => '0.00', 'total_remaining' => '1.00',
        ]);
    }
}
