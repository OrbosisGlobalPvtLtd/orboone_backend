<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Attendance\AttendanceSyncFromLeaveService;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Leave\LeaveApprovalService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveCalculationService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use DomainException;
use Tests\TestCase;

final class LeaveLedgerApprovalReversalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approval_debits_and_repeated_cancel_reverses_once_and_reapproval_is_blocked(): void
    {
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0, 'employee_code' => 'LAR-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        $employee = EmployeeM::query()->findOrFail($employeeId);
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1]);
        $type = LeaveTypeM::query()->findOrFail($typeId);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2025, 'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2025, 12, '0.500000');
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId, 'user_id' => null, 'leave_type_id' => $typeId,
            'start_date' => '2025-12-20', 'end_date' => '2025-12-20', 'status' => 'pending',
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $requestId, 'employee_id' => $employeeId, 'leave_date' => '2025-12-20',
            'deduct_as_leave' => 1, 'paid_day' => 0, 'sick_day' => 0, 'lwp_day' => 0,
        ]);
        $request = LeaveRequestM::query()->findOrFail($requestId);
        $secondRequestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId, 'user_id' => null, 'leave_type_id' => $typeId,
            'start_date' => '2025-12-21', 'end_date' => '2025-12-21', 'status' => 'pending',
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $secondRequestId, 'employee_id' => $employeeId, 'leave_date' => '2025-12-21',
            'deduct_as_leave' => 1, 'paid_day' => 0, 'sick_day' => 0, 'lwp_day' => 0,
        ]);

        $date = ['leave_date' => '2025-12-20', 'day_name' => 'Saturday', 'is_working_day' => true,
            'is_weekoff' => false, 'is_holiday' => false, 'is_sandwich_day' => false, 'deduct_as_leave' => true,
            'paid_day' => '0.500000', 'sick_day' => '0.000000', 'comp_off_day' => 0, 'lwp_day' => '0.000000'];
        $calculation = $this->createMock(LeaveCalculationService::class);
        $calculation->method('calculate')->willReturnCallback(function ($employee, $leaveType, array $payload, ?LeaveRequestM $existing) use ($allocation, $date): array {
            $date['leave_date'] = Carbon::parse($existing?->start_date ?? $payload['start_date'])->toDateString();
            return ['allocation' => $allocation, 'dates' => [$date], 'requested_days' => 0.5, 'deducted_days' => 0.5,
                'paid_days' => 0.5, 'sick_days' => 0.0, 'comp_off_days' => 0.0, 'lwp_days' => 0.0, 'sandwich_applied' => false];
        });
        $allocations = $this->createMock(LeaveAllocationService::class);
        $allocations->method('getOrGenerate')->willReturn($allocation);
        $attendance = $this->createMock(AttendanceSyncFromLeaveService::class);
        $compoff = $this->createMock(CompOffService::class);
        $service = new LeaveApprovalService($calculation, $allocations, $attendance, $compoff,
            app(LeaveBalanceMovementService::class), app(\App\Services\HRMS\Leave\LeaveBalanceService::class));

        Carbon::setTestNow('2026-01-05 12:00:00');
        $service->approve($request, 99);
        self::assertSame($typeId, (int) $request->fresh()->leave_type_id);
        self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'leave_debit')->count());
        self::assertSame('0.00', $allocation->fresh()->paid_remaining);
        try {
            $service->approve(LeaveRequestM::query()->findOrFail($secondRequestId), 100);
            self::fail('A competing approval overspent the available balance.');
        } catch (DomainException) {
            self::assertSame('pending', LeaveRequestM::query()->findOrFail($secondRequestId)->status);
        }
        $service->reject(LeaveRequestM::query()->findOrFail($secondRequestId), 101, 'not approved');
        self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_request_id', $secondRequestId)->count());
        $service->cancel($request->fresh(), 99, 'test cancellation');
        $service->cancel($request->fresh(), 99, 'repeat cancellation');
        self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'reversal')->count());
        self::assertSame('0.50', $allocation->fresh()->paid_remaining);

        try {
            $service->approve($request->fresh(), 99);
            self::fail('A reversed leave request was approved again.');
        } catch (ValidationException) {
            self::assertSame('cancelled', $request->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }
}
