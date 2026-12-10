<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LedgerAllocationDisplayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ledger_allocation_display_shows_earned_used_available_and_month_credit(): void
    {
        Carbon::setTestNow('2026-10-12 12:00:00');
        try {
            $employeeId = DB::table('employees_new')->insertGetId([
                'employee_code' => 'LAD-' . strtoupper(bin2hex(random_bytes(4))),
                'employment_type' => 'full_time',
                'employee_stage' => 'permanent',
                'work_mode' => 'wfo',
                'joining_date' => '2026-06-01',
                'confirmation_date' => '2026-06-01',
                'confirmation_effective_date' => '2026-06-01',
                'employment_status' => 'active',
                'is_active' => 1,
            ]);
            $allocation = LeaveAllocationM::query()->create([
                'employee_id' => $employeeId,
                'year' => 2026,
                'employment_stage' => 'permanent',
                'confirmation_date' => '2026-06-01',
                'allocation_from_date' => '2026-06-01',
                'allocation_to_date' => '2026-12-31',
                'uses_ledger' => true,
                'ledger_effective_from' => null,
            ]);

            $typeId = DB::table('leave_types')->insertGetId([
                'name' => 'Display fixture leave', 'code' => 'LAD-' . strtoupper(bin2hex(random_bytes(3))),
                'is_paid' => true, 'is_active' => true,
            ]);
            $requestId = DB::table('leave_requests')->insertGetId([
                'employee_id' => $employeeId,
                'leave_type_id' => $typeId,
                'start_date' => '2026-07-06',
                'end_date' => '2026-07-09',
                'requested_days' => 4,
                'status' => 'approved',
                'paid_days' => 3,
                'sick_days' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ([['2026-07-06', '1.00', '0.00'], ['2026-07-07', '1.00', '0.00'],
                ['2026-07-08', '1.00', '0.00'], ['2026-07-09', '0.00', '1.00']] as [$date, $pl, $sl]) {
                DB::table('leave_request_dates')->insert([
                    'leave_request_id' => $requestId,
                    'employee_id' => $employeeId,
                    'leave_date' => $date,
                    'paid_day' => $pl,
                    'sick_day' => $sl,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $movementService = app(LeaveBalanceMovementService::class);
            app(\App\Services\HRMS\Leave\MonthlyLeaveAccrualService::class)->catchUpEmployee(
                $allocation->employee, Carbon::now('Asia/Kolkata'), null
            );
            $movementService->debit($allocation, LeaveBucket::PL, 901001, 2026, 7, '3.000000', '2026-07-06');
            $movementService->debit($allocation, LeaveBucket::SL, 901001, 2026, 7, '1.000000', '2026-07-09');

            $summary = app(LeaveBalanceService::class)
                ->getAllocationDisplaySummaries(collect([$allocation->fresh()->load('employee')]), Carbon::now('Asia/Kolkata'))
                [$allocation->id];

            self::assertSame('7.500000', $summary['pl_accrued']);
            self::assertSame('2.916666', $summary['sl_accrued']);
            self::assertSame('10.416666', $summary['total_accrued']);
            self::assertSame('3.000000', $summary['pl_used']);
            self::assertSame('1.000000', $summary['sl_used']);
            self::assertSame('4.000000', $summary['total_paid_used']);
            self::assertSame('4.000000', $summary['total_used']);
            self::assertSame('4.500000', $summary['pl_available']);
            self::assertSame('1.916666', $summary['sl_available']);
            self::assertSame('6.416666', $summary['total_available']);
            self::assertSame('4.500000', $summary['pl_usable']);
            self::assertSame('1.500000', $summary['sl_usable']);
            self::assertSame('6.000000', $summary['total_usable']);
            self::assertSame('6.416666', $summary['total_paid_available']);
            self::assertSame('1.500000', $summary['pl_monthly']);
            self::assertSame('0.583333', $summary['sl_monthly']);
            self::assertSame('3.000000', $summary['pl_carry_forward']);
            self::assertSame('1.333333', $summary['sl_carry_forward']);
            self::assertSame('4.333333', $summary['total_carry_forward']);
            self::assertSame('Oct 2026', $summary['period_label']);

            $html = Blade::render(
                '@foreach ($allocations as $allocation) @include("hrms.leave.allocations.partials.allocation-row") @endforeach',
                [
                    'allocations' => collect([$allocation->fresh()->load(['employee.user', 'policy'])]),
                    'ledgerDisplaySummaries' => [$allocation->id => $summary],
                ]
            );
            self::assertStringNotContainsString('Annual policy entitlement', $html);
            self::assertStringContainsString('Annual policy: PL 18.00 | SL 7.00', $html);
            self::assertStringContainsString('Accrued to date: PL 7.50 | SL 2.92', $html);
            self::assertStringContainsString('14.58', $html);
            self::assertStringContainsString('PL: <span>10.50</span>', $html);
            self::assertStringContainsString('SL: <span>4.08</span>', $html);
            self::assertStringContainsString('>4.00</div>', $html);
            self::assertStringContainsString('>10.58</div>', $html);
            self::assertStringContainsString('PL left: <span>7.50</span>', $html);
            self::assertStringContainsString('SL left: <span>3.08</span>', $html);
            self::assertStringNotContainsString('Carry included:', $html);
            self::assertStringContainsString('Rem Paid: 6.42', $html);
            self::assertStringContainsString('PL: <span>4.50</span>', $html);
            self::assertStringContainsString('SL: <span>1.92</span>', $html);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_transactions_tab_renders_with_proper_table_and_filters(): void
    {
        $html = Blade::render(
            '@include("hrms.leave.allocations.partials.transaction-filter-bar", ["year" => 2026])'
        );
        self::assertStringContainsString('txFilterSearch', $html);
        self::assertStringContainsString('txFilterBucket', $html);
        self::assertStringContainsString('tab=transactions', $html);
    }
}
