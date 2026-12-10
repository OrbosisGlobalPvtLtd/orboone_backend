<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\MonthlyLeaveQuotaService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LeaveBalanceMovementServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_accrual_is_idempotent_and_snapshot_matches_ledger(): void
    {
        $allocation = $this->allocation();
        $service = app(LeaveBalanceMovementService::class);

        $first = $service->accrue($allocation, LeaveBucket::PL, 2026, 7, '1.500000');
        $again = $service->accrue($allocation, LeaveBucket::PL, 2026, 7, '1.500000');
        $allocation->refresh();

        self::assertSame($first->id, $again->id);
        self::assertSame('1.50', $allocation->paid_remaining);
        self::assertSame('1.50', $allocation->paid_allocated);
        self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_debit_and_reversal_are_atomic_and_reversal_is_idempotent(): void
    {
        $allocation = $this->allocation();
        $service = app(LeaveBalanceMovementService::class);
        $service->accrue($allocation, LeaveBucket::PL, 2026, 8, '1.500000');
        $debit = $service->debit($allocation, LeaveBucket::PL, 55, 2026, 8, '0.500000', '2026-08-12');

        $reversal = $service->reverse((int) $debit->id);
        $again = $service->reverse((int) $debit->id);
        $allocation->refresh();

        self::assertSame($reversal->id, $again->id);
        self::assertSame('1.50', $allocation->paid_remaining);
        self::assertSame('0.00', $allocation->paid_used);
        self::assertSame(3, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_backdated_debit_recalculates_chronological_running_balances(): void
    {
        $allocation = $this->allocation();
        $service = app(LeaveBalanceMovementService::class);
        $service->accrue($allocation, LeaveBucket::PL, 2026, 8, '1.500000');
        $service->accrue($allocation, LeaveBucket::PL, 2026, 9, '1.500000');
        $octAccrual = $service->accrue($allocation, LeaveBucket::PL, 2026, 10, '1.500000');

        self::assertSame('4.500000', (string) $octAccrual->balance_after);

        // Now post a backdated debit on September 25
        $debit = $service->debit($allocation, LeaveBucket::PL, 55, 2026, 9, '0.500000', '2026-09-25');

        // Check that chronological order has correct running balances:
        // Sep 25 debit balance_after should be 2.50 (3.00 - 0.50)
        // Oct 01 accrual balance_after should be updated to 4.00 (2.50 + 1.50)
        $debit->refresh();
        $octAccrual->refresh();

        self::assertSame('2.500000', (string) $debit->balance_after);
        self::assertSame('4.000000', (string) $octAccrual->balance_after);
    }

    public function test_debit_cannot_make_balance_negative(): void
    {
        $allocation = $this->allocation();
        $service = app(LeaveBalanceMovementService::class);

        $this->expectException(DomainException::class);
        $service->debit($allocation, LeaveBucket::PL, 56, 2026, 8, '0.500000', '2026-08-12');
    }

    public function test_lapse_is_idempotent_and_sets_snapshot_to_zero(): void
    {
        $allocation = $this->allocation();
        $service = app(LeaveBalanceMovementService::class);
        $service->accrue($allocation, LeaveBucket::SL, 2025, 12, '7.000000');

        $first = $service->lapse($allocation, LeaveBucket::SL, 2025, '2025-12-31');
        $again = $service->lapse($allocation, LeaveBucket::SL, 2025, '2025-12-31');
        $allocation->refresh();

        self::assertSame($first->id, $again->id);
        self::assertSame('0.00', $allocation->sick_remaining);
        self::assertSame('0.00', $allocation->sick_allocated);
        self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_ledger_mode_requires_row_opt_in_and_permanent_stage(): void
    {
        $allocation = $this->allocation();
        self::assertTrue($allocation->isLedgerBacked());
        $allocation->employment_stage = 'probation';
        self::assertFalse($allocation->isLedgerBacked());
    }

    public function test_ledger_balance_read_is_side_effect_free_and_does_not_generate_missing_row(): void
    {
        $allocation = $this->allocation();
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 7, '1.500000');
        $previousYearRow = $this->allocation(2025);
        $employee = \App\Models\HRMS\Employee\EmployeeM::query()->findOrFail($allocation->employee_id);
        DB::flushQueryLog();
        DB::enableQueryLog();

        app(LeaveBalanceService::class)->getCentralBalance($employee);
        $missingEmployee = \App\Models\HRMS\Employee\EmployeeM::query()->findOrFail($previousYearRow->employee_id);
        app(LeaveBalanceService::class)->getCentralBalance($missingEmployee);

        $writes = collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/^\s*(insert|update|delete)\b/i', $query['query']) === 1);
        self::assertCount(0, $writes, json_encode($writes->pluck('query')->all()));
        self::assertSame(0, LeaveAllocationM::query()->where('employee_id', $missingEmployee->id)->where('year', 2026)->count());
        DB::disableQueryLog();
    }

    public function test_legacy_recalculation_and_quota_writers_leave_opted_snapshot_untouched(): void
    {
        $allocation = $this->allocation();
        $snapshotBefore = $allocation->only([
            'paid_allocated', 'paid_used', 'paid_remaining',
            'sick_allocated', 'sick_used', 'sick_remaining',
            'total_allocated', 'total_used', 'total_remaining',
        ]);
        $ledgerCountBefore = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count();
        $employee = \App\Models\HRMS\Employee\EmployeeM::query()->findOrFail($allocation->employee_id);
        $allocationService = app(LeaveAllocationService::class);
        $quotaService = app(MonthlyLeaveQuotaService::class);

        $allocationService->recalculateForEmployee($employee, 2026);
        $allocationService->recalculateAllocationFields($allocation);
        $nextYear = $allocationService->getOrGenerate($employee, 2027);
        $quotaService->recordMonthlyLeaveUsage($allocation, 0.5);
        $quotaService->refundMonthlyLeaveUsage($allocation, 0.5);
        $quotaService->resetYearEndQuota(2026);

        $allocation->refresh();
        self::assertSame($snapshotBefore, $allocation->only(array_keys($snapshotBefore)));
        self::assertSame($ledgerCountBefore, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
        self::assertFalse($nextYear->exists);
        self::assertTrue($nextYear->isLedgerBacked());
        self::assertSame(0, LeaveAllocationM::query()->where('employee_id', $allocation->employee_id)->where('year', 2027)->count());
        try {
            $allocationService->updateAllocation((int) $allocation->id, []);
            self::fail('Expected the legacy manual update to be blocked for a ledger-backed row.');
        } catch (DomainException) {
            self::assertTrue(true);
        }
    }

    private function allocation(int $year = 2026): LeaveAllocationM
    {
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000),
            'employee_code' => 'LBM-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'work_mode' => 'wfo',
            'joining_date' => '2026-01-01',
            'confirmation_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => 1,
        ]);
        return LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'year' => $year,
            'employment_stage' => 'permanent',
            'uses_ledger' => true,
            'paid_allocated' => '0.00', 'sick_allocated' => '0.00',
            'paid_used' => '0.00', 'sick_used' => '0.00',
            'paid_remaining' => '0.00', 'sick_remaining' => '0.00',
            'total_allocated' => '0.00', 'total_used' => '0.00', 'total_remaining' => '0.00',
        ]);
    }
}
