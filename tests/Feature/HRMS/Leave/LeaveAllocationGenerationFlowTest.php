<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Enums\LeaveBucket;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class LeaveAllocationGenerationFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-12 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_generate_single_catches_up_missing_months_for_ledger_backed_permanent_employee(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-08-01', true);

        $result = app(LeaveAllocationService::class)->generateSingle($employee->id, 2026);

        self::assertSame($allocation->id, $result->id);
        self::assertSame('4.50', $result->fresh()->paid_remaining);
        self::assertSame('1.75', $result->fresh()->sick_remaining);
        self::assertSame(6, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'monthly_accrual')->count());
    }

    public function test_generate_single_enrolls_a_legacy_permanent_employee_and_catches_up(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-06-01', false);

        $result = app(LeaveAllocationService::class)->generateSingle($employee->id, 2026);
        self::assertSame($allocation->id, $result->id);
        self::assertTrue((bool) $allocation->fresh()->uses_ledger);
        self::assertSame('7.50', $allocation->fresh()->paid_remaining);
        self::assertSame('2.92', $allocation->fresh()->sick_remaining);
        self::assertSame(10, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->where('transaction_type', 'monthly_accrual')->count());
    }

    public function test_generate_single_uses_the_selected_future_year_without_pre_crediting(): void
    {
        [$employee] = $this->permanentEmployee('2026-06-01', false);

        $allocation = app(LeaveAllocationService::class)->generateSingle($employee->id, 2027);

        self::assertSame(2027, (int) $allocation->year);
        self::assertTrue($allocation->isLedgerBacked());
        self::assertSame('0.00', $allocation->paid_remaining);
        self::assertSame('0.00', $allocation->sick_remaining);
        self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_opening_balance_backfill_debits_only_approved_dates_after_cutover(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-06-01', true);
        $allocation->forceFill(['ledger_effective_from' => '2026-10-12'])->save();
        $movement = app(LeaveBalanceMovementService::class);
        $movement->opening($allocation, LeaveBucket::PL, 2026, '4.500000', '2026-10-12', 'Approved opening net of prior usage');
        $movement->opening($allocation, LeaveBucket::SL, 2026, '1.916666', '2026-10-12', 'Approved opening net of prior usage');

        $historicalRequest = $this->approvedRequestWithDate($employee->id, '2026-10-10', '1.000000');
        $postCutoverRequest = $this->approvedRequestWithDate($employee->id, '2026-10-15', '0.500000');
        app(LeaveAllocationService::class)->generateSingle($employee->id, 2026);

        self::assertSame(0, LeaveBalanceTransactionM::query()->where('leave_request_id', $historicalRequest)->count());
        self::assertSame(1, LeaveBalanceTransactionM::query()->where('leave_request_id', $postCutoverRequest)
            ->where('transaction_type', 'leave_debit')->where('bucket', 'PL')->count());
        self::assertSame('4.00', $allocation->fresh()->paid_remaining);
        self::assertSame('0.50', $allocation->fresh()->paid_used);
    }

    public function test_generate_yearly_catches_up_and_enrolls_permanent_rows(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-08-01', true);
        [$legacyEmployee, $legacyAllocation] = $this->permanentEmployee('2026-06-01', false);

        $summary = app(LeaveAllocationService::class)->generateYearly(2026);

        self::assertSame(6, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'monthly_accrual')->count());
        self::assertTrue((bool) $legacyAllocation->fresh()->uses_ledger);
        self::assertSame(10, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $legacyAllocation->id)->where('transaction_type', 'monthly_accrual')->count());
        self::assertGreaterThanOrEqual(1, $summary['accrual_entries_posted']);
        self::assertArrayHasKey('legacy_permanent_not_enrolled', $summary);
    }

    public function test_monthly_passbook_starts_from_confirmation_month_and_january_in_subsequent_year(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-06-01', true);

        app(LeaveAllocationService::class)->generateSingle($employee->id, 2026);

        // In 2026, employee became permanent on 2026-06-01, so passbook rows exist only from month 6 to 10
        $months2026 = DB::table('leave_monthly_balances')
            ->where('employee_id', $employee->id)
            ->where('year', 2026)
            ->orderBy('month')
            ->pluck('month')->all();
        self::assertSame([6, 7, 8, 9, 10], $months2026);

        // In 2027, employee is already permanent, so passbook starts from January (month 1)
        LeaveAllocationM::query()->create([
            'employee_id' => $employee->id,
            'year' => 2027,
            'policy_id' => $allocation->policy_id,
            'employment_stage' => 'permanent',
            'confirmation_date' => '2026-06-01',
            'allocation_from_date' => '2027-01-01',
            'allocation_to_date' => '2027-12-31',
            'uses_ledger' => true,
        ]);
        app(\App\Services\HRMS\Leave\LeaveMonthlyBalanceService::class)->rebuildEmployeeThrough($employee, 2027, 3);
        $months2027 = DB::table('leave_monthly_balances')
            ->where('employee_id', $employee->id)
            ->where('year', 2027)
            ->orderBy('month')
            ->pluck('month')->all();
        self::assertSame([1, 2, 3], $months2027);
    }

    public function test_editing_a_ledger_allocation_writes_audited_adjustments(): void
    {
        [$employee, $allocation] = $this->permanentEmployee('2026-06-01', true);
        $movement = app(LeaveBalanceMovementService::class);
        $movement->opening($allocation, LeaveBucket::PL, 2026, '6.000000', '2026-06-01', 'Approved opening');
        $movement->opening($allocation, LeaveBucket::SL, 2026, '3.000000', '2026-06-01', 'Approved opening');

        $updated = app(LeaveAllocationService::class)->updateAllocation($allocation->id, [
            'paid_remaining' => '5.5',
            'sick_remaining' => '2.5',
            'adjustment_reason' => 'HR approved balance correction',
        ], 77);

        self::assertSame('5.50', $updated->paid_remaining);
        self::assertSame('2.50', $updated->sick_remaining);
        self::assertSame(2, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'adjustment')->count());
        self::assertSame(4, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)->count());
    }

    public function test_direct_permanent_profile_approval_automatically_allocates_ledger_leaves(): void
    {
        Mail::fake();
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Profile Approval Policy ' . $suffix,
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'is_active' => true,
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Direct Permanent User',
            'email' => "user_{$suffix}@example.com",
            'password' => bcrypt('secret'),
        ]);

        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin User',
            'email' => "admin_{$suffix}@example.com",
            'password' => bcrypt('secret'),
        ]);
        Auth::loginUsingId($adminId);

        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $userId,
            'employee_code' => 'DIR-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'work_mode' => 'wfo',
            'joining_date' => '2026-08-01',
            'confirmation_date' => '2026-08-01',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);

        DB::table('employee_profiles')->insert([
            'employee_id' => $employeeId,
            'profile_status' => 'pending',
            'is_profile_completed' => 0,
        ]);

        app(\App\Http\Controllers\Web\HRMS\Employee\EmployeeC::class)->approveProfile($employeeId);

        $allocation = LeaveAllocationM::query()
            ->where('employee_id', $employeeId)
            ->where('year', 2026)
            ->first();

        self::assertNotNull($allocation);
        self::assertTrue((bool) $allocation->uses_ledger);
        self::assertSame('permanent', $allocation->employment_stage);
        self::assertSame('4.50', $allocation->paid_remaining);
        self::assertSame('1.75', $allocation->sick_remaining);

        // August, September, October = 3 months * 2 buckets = 6 accruals
        self::assertSame(6, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'monthly_accrual')
            ->count());

        $passbookMonths = DB::table('leave_monthly_balances')
            ->where('employee_id', $employeeId)
            ->where('year', 2026)
            ->orderBy('month')
            ->pluck('month')
            ->all();
        self::assertSame([8, 9, 10], $passbookMonths);
    }

    public function test_direct_permanent_profile_approval_falls_back_to_joining_date_when_confirmation_date_null(): void
    {
        Mail::fake();
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Fallback Date Policy ' . $suffix,
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'is_active' => true,
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Direct Permanent No Conf Date',
            'email' => "user_fb_{$suffix}@example.com",
            'password' => bcrypt('secret'),
        ]);

        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin User FB',
            'email' => "admin_fb_{$suffix}@example.com",
            'password' => bcrypt('secret'),
        ]);
        Auth::loginUsingId($adminId);

        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $userId,
            'employee_code' => 'DIRFB-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'work_mode' => 'wfo',
            'joining_date' => '2026-07-01',
            'confirmation_date' => null,
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);

        DB::table('employee_profiles')->insert([
            'employee_id' => $employeeId,
            'profile_status' => 'pending',
            'is_profile_completed' => 0,
        ]);

        app(\App\Http\Controllers\Web\HRMS\Employee\EmployeeC::class)->approveProfile($employeeId);

        $allocation = LeaveAllocationM::query()
            ->where('employee_id', $employeeId)
            ->where('year', 2026)
            ->first();

        self::assertNotNull($allocation);
        self::assertTrue((bool) $allocation->uses_ledger);
        self::assertSame('permanent', $allocation->employment_stage);
        self::assertSame('2026-07-01', Carbon::parse((string) $allocation->confirmation_date)->toDateString());
        self::assertSame('6.00', $allocation->paid_remaining);
        self::assertSame('2.33', $allocation->sick_remaining);

        // July, August, September, October = 4 months * 2 buckets = 8 accruals
        self::assertSame(8, LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('transaction_type', 'monthly_accrual')
            ->count());
    }

    public function test_pending_or_rejected_profile_cannot_receive_leave_allocation(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Unapproved Profile ' . $suffix,
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'is_active' => true,
        ]);

        foreach (['pending', 'rejected'] as $idx => $profileStatus) {
            $employeeId = DB::table('employees_new')->insertGetId([
                'user_id' => random_int(2_000_000_000, 8_000_000_000),
                'employee_code' => 'UP-' . $idx . '-' . $suffix,
                'employment_type' => 'full_time',
                'employee_stage' => 'probation',
                'is_permanent' => 0,
                'work_mode' => 'wfo',
                'joining_date' => '2026-10-01',
                'employment_status' => 'active',
                'is_active' => 1,
                'leave_policy_id' => $policy->id,
            ]);
            DB::table('employee_profiles')->insert([
                'employee_id' => $employeeId,
                'profile_status' => $profileStatus,
            ]);

            $employee = EmployeeM::with('profile')->findOrFail($employeeId);
            $generated = app(LeaveAllocationService::class)->generateForEmployee($employee, 2026);
            self::assertFalse($generated->exists);

            try {
                app(LeaveAllocationService::class)->generateSingle($employeeId, 2026);
                self::fail("Expected DomainException for {$profileStatus} profile.");
            } catch (DomainException $e) {
                self::assertStringContainsString('profile is not approved', $e->getMessage());
            }
        }
    }

    public function test_probation_and_internship_carry_forward_and_end_date_rules(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Stage Carry ' . $suffix,
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'monthly_leave_limit' => 2,
            'probation_leave_limit' => 1,
            'internship_leave_limit' => 1,
            'unpaid_intern_leave_limit' => 1,
            'is_active' => true,
        ]);
        $service = app(LeaveAllocationService::class);

        // 1. Intern whose internship ended in 2026 must NOT get a 2027 row
        $endedInternId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000),
            'employee_code' => 'EI-' . $suffix,
            'employment_type' => 'internship',
            'employee_stage' => 'internship',
            'is_permanent' => 0,
            'is_paid_intern' => 1,
            'work_mode' => 'wfo',
            'internship_start_date' => '2026-09-01',
            'internship_end_date' => '2026-11-30',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);
        DB::table('employee_profiles')->insert(['employee_id' => $endedInternId, 'profile_status' => 'approved']);
        $ended2027 = $service->generateForEmployee(EmployeeM::with('profile')->findOrFail($endedInternId), 2027);
        self::assertFalse($ended2027->exists);

        // 2. Probation continuing into 2027 where 2026 leave was USED -> 2027 gets 0.00
        $usedProbId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000),
            'employee_code' => 'UPR-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'probation',
            'is_permanent' => 0,
            'work_mode' => 'wfo',
            'joining_date' => '2026-11-01',
            'probation_start_date' => '2026-11-01',
            'probation_end_date' => '2027-02-28',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);
        DB::table('employee_profiles')->insert(['employee_id' => $usedProbId, 'profile_status' => 'approved']);
        $usedProbEmp = EmployeeM::with('profile')->findOrFail($usedProbId);
        $used2026 = $service->generateForEmployee($usedProbEmp, 2026);
        $used2026->forceFill(['paid_used' => '1.00', 'paid_remaining' => '0.00', 'total_used' => '1.00', 'total_remaining' => '0.00'])->save();

        $used2027 = $service->generateForEmployee($usedProbEmp, 2027);
        self::assertTrue($used2027->exists);
        self::assertSame('0.00', (string) $used2027->paid_allocated);
        self::assertSame('0.00', (string) $used2027->paid_remaining);
        // Recalculating must keep 0.00 rather than resetting to policy limit 1.00
        $service->recalculateAllocationFields($used2027, $policy, $usedProbEmp);
        self::assertSame('0.00', number_format((float) $used2027->paid_allocated, 2));
        self::assertSame('0.00', number_format((float) $used2027->paid_remaining, 2));

        // 3. Probation continuing into 2027 where 2026 leave was UNUSED -> 2027 carries 1.00 & 2026 is locked
        $unusedProbId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000),
            'employee_code' => 'UNPR-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'probation',
            'is_permanent' => 0,
            'work_mode' => 'wfo',
            'joining_date' => '2026-11-01',
            'probation_start_date' => '2026-11-01',
            'probation_end_date' => '2027-02-28',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);
        DB::table('employee_profiles')->insert(['employee_id' => $unusedProbId, 'profile_status' => 'approved']);
        $unusedProbEmp = EmployeeM::with('profile')->findOrFail($unusedProbId);
        $unused2026 = $service->generateForEmployee($unusedProbEmp, 2026);
        self::assertSame('1.00', (string) $unused2026->paid_remaining);

        $unused2027 = $service->generateForEmployee($unusedProbEmp, 2027);
        self::assertTrue($unused2027->exists);
        self::assertSame('1.00', (string) $unused2027->paid_allocated);
        self::assertSame('1.00', (string) $unused2027->paid_remaining);
        self::assertTrue((bool) $unused2026->fresh()->is_locked);

        // Idempotent second run preserves carried-forward 2027 state
        $unused2027Again = $service->generateForEmployee($unusedProbEmp, 2027);
        self::assertSame($unused2027->id, $unused2027Again->id);
        self::assertSame('1.00', (string) $unused2027Again->paid_remaining);
    }

    /** @return array{EmployeeM, LeaveAllocationM} */
    private function permanentEmployee(string $confirmedOn, bool $ledgerBacked): array
    {
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Generation Flow ' . $suffix,
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'is_active' => true,
        ]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => random_int(2_000_000_000, 8_000_000_000),
            'employee_code' => 'LGF-' . $suffix,
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'work_mode' => 'wfo',
            'joining_date' => $confirmedOn,
            'confirmation_date' => $confirmedOn,
            'confirmation_effective_date' => $confirmedOn,
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
        ]);
        DB::table('employee_profiles')->insert(['employee_id' => $employeeId, 'profile_status' => 'approved']);
        $employee = EmployeeM::query()->findOrFail($employeeId);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'year' => 2026,
            'policy_id' => $policy->id,
            'employment_stage' => 'permanent',
            'confirmation_date' => $confirmedOn,
            'allocation_from_date' => $confirmedOn,
            'allocation_to_date' => '2026-12-31',
            'uses_ledger' => $ledgerBacked,
            'paid_allocated' => '0.00',
            'sick_allocated' => '0.00',
            'total_allocated' => '0.00',
            'paid_remaining' => '0.00',
            'sick_remaining' => '0.00',
            'total_remaining' => '0.00',
        ]);

        return [$employee, $allocation];
    }

    private function approvedRequestWithDate(int $employeeId, string $date, string $paidDay): int
    {
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId, 'leave_type_id' => 1, 'start_date' => $date, 'end_date' => $date,
            'status' => 'approved', 'requested_days' => $paidDay, 'paid_days' => $paidDay,
        ]);
        DB::table('leave_request_dates')->insert([
            'leave_request_id' => $requestId, 'employee_id' => $employeeId, 'leave_date' => $date,
            'paid_day' => $paidDay, 'sick_day' => '0.000000',
        ]);

        return $requestId;
    }
}
