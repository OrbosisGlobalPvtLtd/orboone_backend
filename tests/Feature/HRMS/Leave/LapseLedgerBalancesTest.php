<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeavePolicyM;
use Illuminate\Support\Facades\DB;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class LapseLedgerBalancesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_lapse_waits_through_grace_date_then_is_idempotent(): void
    {
        $allocation = $this->allocation(2025);
        $movement = app(LeaveBalanceMovementService::class);
        $movement->accrue($allocation, LeaveBucket::PL, 2025, 12, '1.500000');

        Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2026-01-10']);
        self::assertDatabaseHas('leave_balance_transactions', [
            'leave_allocation_id' => $allocation->id,
            'transaction_type' => 'monthly_accrual',
        ]);
        self::assertDatabaseMissing('leave_balance_transactions', [
            'leave_allocation_id' => $allocation->id,
            'transaction_type' => 'lapse',
        ]);

        Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2026-01-11']);
        Artisan::call('hrms:leave-lapse-ledger', ['--date' => '2026-01-11']);
        self::assertSame(2, \App\Models\HRMS\Leave\LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)->where('transaction_type', 'lapse')->count());
        $allocation->refresh();
        self::assertSame('0.00', $allocation->paid_remaining);
    }

    public function test_legacy_lapse_command_skips_ledger_backed_allocation(): void
    {
        $allocation = $this->allocation(2026);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 7, '1.500000');

        Artisan::call('hrms:leave-lapse-year-end', ['--year' => 2026]);
        $allocation->refresh();

        self::assertSame('1.50', $allocation->paid_remaining);
        self::assertSame('1.50', $allocation->paid_allocated);
    }

    private function allocation(int $year): LeaveAllocationM
    {
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Lapse fixture ' . bin2hex(random_bytes(4)),
            'annual_total_leaves' => 25, 'annual_paid_leaves' => 18, 'annual_sick_leaves' => 7,
            'leave_lapse_month' => 12, 'leave_lapse_day' => 31, 'lapse_grace_days' => 10,
            'carry_forward_enabled' => false, 'is_active' => true,
        ]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'employee_code' => 'LLB-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent',
            'joining_date' => ($year - 1) . '-01-01', 'confirmation_date' => ($year - 1) . '-01-01',
            'employment_status' => 'active', 'is_active' => 1, 'leave_policy_id' => $policy->id,
        ]);
        return LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => $year, 'policy_id' => $policy->id,
            'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
    }
}
