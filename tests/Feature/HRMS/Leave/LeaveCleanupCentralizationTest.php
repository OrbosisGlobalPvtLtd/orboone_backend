<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Attendance\HolidayWorkRequestM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeavePolicyService;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Attendance\AttendanceRuleResolverService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LeaveCleanupCentralizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_batch_policy_resolution_matches_single_resolution_without_writes(): void
    {
        $base = $this->policy('Cleanup base policy');
        $override = $this->policy('Cleanup override policy');
        $first = $this->employee((int) $base->id);
        $second = $this->employee(null);
        DB::table('leave_policy_employee_overrides')->insert([
            'employee_id' => $second->id,
            'leave_policy_id' => $override->id,
            'effective_from' => '2026-07-01',
            'effective_to' => null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(LeavePolicyService::class);
        $date = Carbon::parse('2026-08-01', 'Asia/Kolkata');
        $beforeCount = LeaveAllocationM::query()->whereIn('employee_id', [$first->id, $second->id])->count();
        $batch = $service->forEmployees([$first, $second], $date);

        self::assertSame((int) $base->id, (int) $batch->get($first->id)?->id);
        self::assertSame((int) $override->id, (int) $batch->get($second->id)?->id);
        self::assertSame((int) $service->forEmployee($first, $date)?->id, (int) $batch->get($first->id)?->id);
        self::assertSame((int) $service->forEmployee($second, $date)?->id, (int) $batch->get($second->id)?->id);
        self::assertSame($beforeCount, LeaveAllocationM::query()->whereIn('employee_id', [$first->id, $second->id])->count());
    }

    public function test_legacy_balance_adjustment_is_locked_logged_and_rejects_negative_counters(): void
    {
        $employee = $this->employee((int) $this->policy('Legacy adjustment policy')->id);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employee->id,
            'year' => 2026,
            'employment_stage' => 'probation',
            'paid_allocated' => '1.00',
            'paid_used' => '0.50',
            'paid_remaining' => '0.50',
            'total_allocated' => '1.00',
            'total_used' => '0.50',
            'total_remaining' => '0.50',
        ]);

        $updated = app(LeaveAllocationService::class)->adjustLegacyAllocation(
            $allocation,
            ['paid_used' => '0.500000'],
            900001,
            'leave_approval',
            'Approved request fixture',
            900002
        );
        $log = DB::table('leave_balance_logs')->where('leave_allocation_id', $allocation->id)->first();

        self::assertSame('1.00', $updated->paid_used);
        self::assertSame('0.00', $updated->paid_remaining);
        self::assertSame('leave_approval', $log->action);
        self::assertSame('0.50', $log->debit);
        self::assertSame('0.50', $log->balance_before);
        self::assertSame('0.00', $log->balance_after);
        self::assertSame('Approved request fixture', $log->remarks);
        self::assertSame(900001, (int) $log->created_by_user_id);
        self::assertSame(900002, (int) $log->leave_request_id);

        try {
            app(LeaveAllocationService::class)->adjustLegacyAllocation(
                $allocation,
                ['paid_used' => '-2.000000'],
                900001,
                'manual_adjustment',
                'Must be rejected'
            );
            self::fail('A counter change that makes usage negative must be rejected.');
        } catch (DomainException $exception) {
            self::assertSame('paid_used cannot be reduced below zero.', $exception->getMessage());
        }

        self::assertSame('1.00', $allocation->fresh()->paid_used);
        self::assertSame(1, DB::table('leave_balance_logs')->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_approved_lwp_backfill_reclassifies_idempotently_and_preserves_existing_ledger_rows(): void
    {
        Carbon::setTestNow('2026-10-31 12:00:00');
        $policy = $this->policy('Backfill policy');
        $employee = $this->employee((int) $policy->id, 'permanent', [
            'confirmation_date' => '2026-01-01',
            'joining_date' => '2025-01-01',
            'is_permanent' => 1,
        ]);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employee->id,
            'year' => 2026,
            'employment_stage' => 'permanent',
            'policy_id' => $policy->id,
            'uses_ledger' => true,
            'ledger_effective_from' => null,
            'confirmation_date' => '2026-01-01',
            'allocation_from_date' => '2026-01-01',
            'allocation_to_date' => '2026-12-31',
        ]);
        $leaveTypeId = DB::table('leave_types')->insertGetId([
            'name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1, 'is_sick' => 0,
            'is_comp_off' => 0, 'is_lwp' => 0, 'is_active' => 1,
        ]);
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveTypeId,
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-15',
            'requested_days' => '1.00',
            'deducted_days' => '1.00',
            'paid_days' => '0.00',
            'sick_days' => '0.00',
            'lwp_days' => '1.00',
            'status' => 'approved',
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $requestId,
            'employee_id' => $employee->id,
            'leave_date' => '2026-10-15',
            'is_working_day' => 1,
            'is_weekoff' => 0,
            'is_holiday' => 0,
            'is_sandwich_day' => 0,
            'deduct_as_leave' => 1,
            'paid_day' => '0.00',
            'sick_day' => '0.00',
            'comp_off_day' => '0.00',
            'lwp_day' => '1.00',
        ]);

        $service = app(LeaveAllocationService::class);
        $service->enrollEmployee($employee, Carbon::now('Asia/Kolkata'));
        $request = LeaveRequestM::query()->findOrFail($requestId);
        $date = DB::table('leave_request_dates')->where('leave_request_id', $requestId)->first();
        $debit = LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)
            ->where('transaction_type', 'leave_debit')->where('bucket', LeaveBucket::PL->value)->firstOrFail();
        $firstLedger = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)
            ->orderBy('id')->get(['id', 'amount', 'transaction_type', 'idempotency_key'])->toArray();

        self::assertSame('1.00', $request->paid_days);
        self::assertSame('0.00', $request->lwp_days);
        self::assertSame('1.00', (string) $date->paid_day);
        self::assertSame('0.00', (string) $date->lwp_day);
        self::assertSame('-1.000000', (string) $debit->amount);

        $service->enrollEmployee($employee, Carbon::now('Asia/Kolkata'));
        $secondLedger = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)
            ->orderBy('id')->get(['id', 'amount', 'transaction_type', 'idempotency_key'])->toArray();
        self::assertSame($firstLedger, $secondLedger);
        self::assertSame('0.00', LeaveRequestM::query()->findOrFail($requestId)->lwp_days);

        $sickTypeId = DB::table('leave_types')->insertGetId([
            'name' => 'Sick Leave', 'code' => 'SL', 'is_paid' => 1, 'is_sick' => 1,
            'is_comp_off' => 0, 'is_lwp' => 0, 'is_active' => 1,
        ]);
        foreach ([$sickTypeId, $leaveTypeId, $sickTypeId] as $nextTypeId) {
            DB::table('leave_requests')->where('id', $requestId)->update(['leave_type_id' => $nextTypeId]);
            $service->enrollEmployee($employee, Carbon::now('Asia/Kolkata'));
        }

        $requestMovements = LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)->get();
        $netPlMovement = $requestMovements->where('bucket', 'PL')->reduce(
            static fn (string $sum, LeaveBalanceTransactionM $row): string => bcadd($sum, (string) $row->amount, 6),
            '0.000000'
        );
        $netSlMovement = $requestMovements->where('bucket', 'SL')->reduce(
            static fn (string $sum, LeaveBalanceTransactionM $row): string => bcadd($sum, (string) $row->amount, 6),
            '0.000000'
        );
        self::assertSame('0.000000', $netPlMovement);
        self::assertSame('-1.000000', $netSlMovement);
        self::assertSame($firstLedger, LeaveBalanceTransactionM::query()->whereIn('id', collect($firstLedger)->pluck('id'))
            ->orderBy('id')->get(['id', 'amount', 'transaction_type', 'idempotency_key'])->toArray());

        $beforeStableRerun = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)
            ->orderBy('id')->get(['id', 'amount', 'transaction_type', 'idempotency_key'])->toArray();
        $service->enrollEmployee($employee, Carbon::now('Asia/Kolkata'));
        self::assertSame($beforeStableRerun, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)
            ->orderBy('id')->get(['id', 'amount', 'transaction_type', 'idempotency_key'])->toArray());
    }

    public function test_read_allocation_fallback_does_not_create_a_stage_row(): void
    {
        $employee = $this->employee((int) $this->policy('Read fallback policy')->id, 'probation');

        $allocation = app(LeaveBalanceService::class)->allocationForRead($employee, Carbon::parse('2026-10-01'));

        self::assertFalse($allocation->exists);
        self::assertSame('probation', $allocation->employment_stage);
        self::assertSame(0, LeaveAllocationM::query()->where('employee_id', $employee->id)->count());
    }

    public function test_comp_off_earning_routes_legacy_snapshot_change_through_audited_allocation_writer(): void
    {
        $policy = $this->policy('Comp-off audit policy');
        $employee = $this->employee((int) $policy->id, 'probation');
        $attendanceId = DB::table('attendances')->insertGetId([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-10-10',
            'punch_in_time' => '2026-10-10 09:00:00',
            'punch_out_time' => '2026-10-10 18:00:00',
            'attendance_status' => 'present',
            'total_work_minutes' => 480,
            'is_half_day' => 0,
            'is_lwp' => 0,
            'is_blocked' => 0,
            'is_punch_blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $requestId = DB::table('holiday_work_requests')->insertGetId([
            'employee_id' => $employee->id,
            'attendance_id' => $attendanceId,
            'worked_date' => '2026-10-10',
            'work_type' => 'holiday_work',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $resolver = \Mockery::mock(AttendanceRuleResolverService::class);
        $resolver->shouldReceive('getPolicyForEmployee')->once()->andReturn((object) [
            'required_work_minutes' => 480,
            'half_day_min_minutes' => 240,
        ]);
        $this->app->instance(AttendanceRuleResolverService::class, $resolver);

        $compOff = app(CompOffService::class)->reconcileRequest(
            HolidayWorkRequestM::query()->findOrFail($requestId),
            900003
        );
        $allocation = LeaveAllocationM::query()->where('employee_id', $employee->id)->firstOrFail();
        $log = DB::table('leave_balance_logs')->where('leave_allocation_id', $allocation->id)
            ->where('action', 'comp_off_earned')->first();

        self::assertNotNull($compOff);
        self::assertSame('1.00', $allocation->comp_off_allocated);
        self::assertSame('1.00', $allocation->comp_off_remaining);
        self::assertSame('comp_off_earned', $log->action);
        self::assertSame('1.00', $log->balance_before);
        self::assertSame('2.00', $log->balance_after);
        self::assertSame(900003, (int) $log->created_by_user_id);
    }

    private function employee(?int $policyId, string $stage = 'permanent', array $attributes = []): EmployeeM
    {
        $employeeId = DB::table('employees_new')->insertGetId(array_merge([
            'user_id' => 0,
            'employee_code' => 'LCC-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => $stage === 'permanent' ? 'full_time' : $stage,
            'employee_stage' => $stage,
            'is_permanent' => $stage === 'permanent' ? 1 : 0,
            'is_paid_intern' => 1,
            'work_mode' => 'wfo',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policyId,
            'joining_date' => '2026-01-01',
            'confirmation_date' => $stage === 'permanent' ? '2026-01-01' : null,
        ], $attributes));

        return EmployeeM::query()->findOrFail($employeeId);
    }

    private function policy(string $name): LeavePolicyM
    {
        return LeavePolicyM::query()->create([
            'policy_name' => $name,
            'annual_total_leaves' => '25.00',
            'annual_paid_leaves' => '18.00',
            'annual_sick_leaves' => '7.00',
            'probation_leave_limit' => '1.00',
            'internship_leave_limit' => '1.00',
            'unpaid_intern_leave_limit' => '1.00',
            'request_unit' => '0.50',
            'leave_lapse_month' => 12,
            'leave_lapse_day' => 31,
            'lapse_grace_days' => 10,
            'is_active' => 1,
        ]);
    }
}
