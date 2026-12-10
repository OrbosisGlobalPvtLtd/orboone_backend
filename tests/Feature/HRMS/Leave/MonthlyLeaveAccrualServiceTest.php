<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\MonthlyLeaveAccrualService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MonthlyLeaveAccrualServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_august_permanent_confirmation_catches_up_august_through_october(): void
    {
        $allocation = $this->allocation('2026-08-18');
        $employee = new EmployeeM(['id' => $allocation->employee_id, 'employee_stage' => 'permanent', 'confirmation_date' => '2026-08-18']);

        $result = app(MonthlyLeaveAccrualService::class)->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 10, 1));
        $allocation->refresh();

        self::assertSame(6, $result['posted']);
        self::assertSame('4.50', $allocation->paid_remaining);
        self::assertSame('1.75', $allocation->sick_remaining);
        self::assertSame(6, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_cutover_opening_skips_through_october_and_posts_november(): void
    {
        $allocation = $this->allocation('2026-07-03', '2026-10-15');
        $movement = app(LeaveBalanceMovementService::class);
        $movement->opening($allocation, \App\Enums\LeaveBucket::PL, 2026, '4.500000', '2026-10-15', 'Approved opening');
        $movement->opening($allocation, \App\Enums\LeaveBucket::SL, 2026, '1.750000', '2026-10-15', 'Approved opening');
        $service = app(MonthlyLeaveAccrualService::class);
        $employee = new EmployeeM(['id' => $allocation->employee_id, 'employee_stage' => 'permanent', 'confirmation_date' => '2026-07-03']);

        $service->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 10, 1));
        self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());

        $service->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 11, 1));
        $months = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'monthly_accrual')->pluck('period_month')->all();
        self::assertSame([11, 11], $months);
        $allocation->refresh();
        self::assertSame('6.00', $allocation->paid_remaining);
    }

    public function test_rerun_and_out_of_order_catch_up_do_not_duplicate_credit(): void
    {
        $allocation = $this->allocation('2026-07-01');
        $employee = new EmployeeM(['id' => $allocation->employee_id, 'employee_stage' => 'permanent', 'confirmation_date' => '2026-07-01']);
        $service = app(MonthlyLeaveAccrualService::class);

        $service->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 10, 1));
        $service->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 8, 1));
        $service->catchUpEmployee($employee, now('Asia/Kolkata')->setDate(2026, 10, 1));

        self::assertSame(8, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
        $allocation->refresh();
        self::assertSame('6.00', $allocation->paid_remaining);
        self::assertSame('2.33', $allocation->sick_remaining);
    }

    public function test_active_ledger_employee_accrual_does_not_depend_on_profile_approval(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policyId = DB::table('leave_policies')->where('is_active', 1)->value('id');
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000), 'employee_code' => 'MLA-' . $suffix,
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'is_permanent' => 1,
            'work_mode' => 'wfo', 'joining_date' => '2026-06-01', 'confirmation_date' => '2026-06-01',
            'employment_status' => 'active', 'is_active' => 1, 'leave_policy_id' => $policyId,
        ]);
        DB::table('employee_profiles')->insert(['employee_id' => $employeeId, 'profile_status' => 'pending']);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2026, 'policy_id' => $policyId,
            'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);

        $result = app(MonthlyLeaveAccrualService::class)->accrueMonthlyLeaves(
            now('Asia/Kolkata')->setDate(2026, 10, 1), null, true
        );

        self::assertGreaterThanOrEqual(1, $result['processed_count']);
        self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count(), 'Dry-run accrual must not write ledger rows.');
    }

    private function allocation(string $confirmed, ?string $effectiveFrom = null): LeaveAllocationM
    {
        return LeaveAllocationM::query()->create([
            'employee_id' => random_int(2_000_000_000, 8_000_000_000), 'year' => 2026,
            'employment_stage' => 'permanent', 'confirmation_date' => $confirmed,
            'allocation_from_date' => $confirmed, 'uses_ledger' => true,
            'ledger_effective_from' => $effectiveFrom,
        ]);
    }
}
