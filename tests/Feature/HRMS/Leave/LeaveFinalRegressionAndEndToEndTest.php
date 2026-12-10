<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\Core\RoleM;
use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeProfileM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Leave\MonthlyLeaveAccrualService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LeaveFinalRegressionAndEndToEndTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_ledger_api_contract_matches_pre_stage3_builder_commit(): void
    {
        // Key contracts transcribed from LeaveApiC/MobileDashboardController at
        // 1fc03a3e6461994ad4701401810f3358a3e2aea9 (2026-10-09).
        Carbon::setTestNow('2026-06-15 12:00:00');
        try {
            [$user, $employeeId] = $this->makeEmployee('permanent');
            $allocation = LeaveAllocationM::query()->create([
                'employee_id' => $employeeId, 'year' => 2026, 'employment_stage' => 'permanent',
                'paid_allocated' => 6, 'paid_used' => 1, 'paid_remaining' => 5,
                'sick_allocated' => 3, 'sick_used' => 0, 'sick_remaining' => 3,
                'total_allocated' => 9, 'total_used' => 1, 'total_remaining' => 8,
                'uses_ledger' => false,
            ]);
            $leaveTypeId = DB::table('leave_types')->insertGetId([
                'name' => 'Contract PL', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1,
            ]);
            Sanctum::actingAs($user);

            $balance = $this->getJson('/api/v1/hrms/leave/balance')->assertOk()->json('data');
            $this->assertExactKeys($balance, [
                'employee_id', 'paid_allocated', 'paid_remaining', 'sick_allocated', 'sick_remaining',
                'comp_off_allocated', 'comp_off_remaining', 'total_allocated', 'monthly_limit',
                'current_month_used', 'carry_forward_available', 'available_this_month', 'leave_balance',
                'allocation', 'total_remaining', 'lwp_used', 'balances', 'leave_types',
            ]);
            self::assertIsInt($balance['employee_id']);
            foreach (['paid_allocated', 'paid_remaining', 'sick_allocated', 'sick_remaining', 'comp_off_allocated',
                'comp_off_remaining', 'total_allocated', 'monthly_limit', 'current_month_used',
                'carry_forward_available', 'available_this_month', 'total_remaining', 'lwp_used'] as $key) {
                self::assertIsNumeric($balance[$key], $key);
            }
            self::assertIsArray($balance['allocation']);
            self::assertIsArray($balance['leave_balance']);
            self::assertIsArray($balance['balances']);
            self::assertIsArray($balance['leave_types']);

            $dashboard = $this->getJson('/api/v1/hrms/leave/dashboard')->assertOk()->json('data');
            $this->assertExactKeys($dashboard, [
                'employee_id', 'leave_balance', 'balance', 'monthly_quota', 'leave_summary', 'upcoming_leaves',
                'recent_requests', 'policy', 'summary', 'balances', 'upcoming_holidays', 'team_on_leave', 'comp_offs',
            ]);
            self::assertIsInt($dashboard['employee_id']);
            foreach (['leave_balance', 'balance', 'monthly_quota', 'leave_summary', 'upcoming_leaves', 'recent_requests',
                'policy', 'summary', 'balances', 'upcoming_holidays', 'team_on_leave', 'comp_offs'] as $key) {
                self::assertIsArray($dashboard[$key], $key);
            }
            self::assertSame(['limit', 'used', 'carry_forward', 'available'], array_keys($dashboard['monthly_quota']));

            $mobile = $this->getJson('/api/v1/mobile/dashboard/bootstrap')->assertOk()->json('data');
            $this->assertExactKeys($mobile, [
                'user', 'employee', 'profile', 'completion_status', 'user_summary', 'employee_summary',
                'profile_summary', 'profile_gate_status', 'attendance_today', 'leave_summary', 'exit_status',
                'latest_announcements', 'unread_notification_count', 'violation_cycle', 'discipline_cycle',
                'missed_punch_cycle', 'violations', 'hours_this_month', 'total_work_hours',
            ]);
            self::assertIsArray($mobile['leave_summary']);
            $this->assertExactKeys($mobile['leave_summary'], ['summary', 'balances', 'monthly_quota']);
            self::assertIsInt($mobile['unread_notification_count']);
            self::assertSame(2026, (int) $allocation->year);
            self::assertSame($leaveTypeId, (int) DB::table('leave_types')->where('code', 'PL')->value('id'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unfiltered_hr_log_unions_ledger_and_legacy_rows_without_feature_flag(): void
    {
        [$user, $ledgerEmployeeId] = $this->makeEmployee('permanent');
        [, $legacyEmployeeId] = $this->makeEmployee('permanent');
        $ledgerAllocation = LeaveAllocationM::query()->create([
            'employee_id' => $ledgerEmployeeId, 'year' => 2026, 'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
        app(LeaveBalanceMovementService::class)->accrue($ledgerAllocation, LeaveBucket::PL, 2026, 6, '1.500000');
        DB::table('leave_balance_logs')->insert([
            'employee_id' => $legacyEmployeeId, 'action' => 'legacy_fixture_credit', 'credit' => '1.00', 'debit' => '0.00',
            'balance_before' => '0.00', 'balance_after' => '1.00', 'remarks' => 'legacy row fixture',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Sanctum::actingAs($user);

        $this->get('/leave-balance-logs')->assertOk()->assertSee('monthly_accrual')->assertSee('legacy_fixture_credit');
    }

    public function test_generated_accrual_apply_approve_cancel_reads_and_legacy_apply_contract(): void
    {
        Carbon::setTestNow('2026-07-01 12:00:00');
        try {
            [$ledgerUser, $ledgerEmployeeId] = $this->makeEmployee('permanent');
            DB::table('employees_new')->where('id', $ledgerEmployeeId)->update(['confirmation_date' => '2026-07-01']);
            $ledgerAllocation = app(LeaveAllocationService::class)->generateSingle($ledgerEmployeeId, 2026);
            $ledgerAllocation->refresh();
            self::assertTrue((bool) $ledgerAllocation->uses_ledger);

            app(MonthlyLeaveAccrualService::class)->catchUpEmployee($ledgerAllocation->employee, now('Asia/Kolkata'));
            self::assertSame('1.500000', LeaveBalanceTransactionM::query()->where('leave_allocation_id', $ledgerAllocation->id)
                ->where('bucket', 'PL')->where('transaction_type', 'monthly_accrual')->value('amount'));
            // Consume the remaining half PL from the monthly credit; SL's usable half is floor(0.583333*2)/2.
            app(LeaveBalanceMovementService::class)->debit($ledgerAllocation, LeaveBucket::PL, 999000001, 2026, 7, '0.500000', '2026-07-01');

            $typeId = DB::table('leave_types')->insertGetId([
                'name' => 'E2E Paid Leave', 'code' => 'E2EPL', 'is_paid' => 1, 'is_active' => 1,
                'allow_half_day' => 1, 'max_days_per_request' => 15,
            ]);
            Sanctum::actingAs($ledgerUser);
            $payload = [
                'leave_type_id' => $typeId, 'start_date' => '2026-07-06', 'end_date' => '2026-07-08',
                'is_half_day' => false, 'reason' => 'Three day ledger E2E',
            ];
            $preview = $this->postJson('/api/v1/hrms/leave/calculate', $payload)->assertOk()->json('data');
            self::assertSame(1.0, (float) $preview['pl_days']);
            self::assertSame(0.5, (float) $preview['sl_days']);
            self::assertSame(1.5, (float) $preview['lop_days']);
            $applied = $this->postJson('/api/v1/hrms/leave/apply', $payload)->assertCreated()->json('data');
            $requestId = (int) $applied['id'];
            $approved = $this->postJson('/api/v1/hrms/leave/approve/' . $requestId)->assertOk();
            self::assertSame(1.0, (float) DB::table('leave_requests')->where('id', $requestId)->value('paid_days'));
            self::assertSame(0.5, (float) DB::table('leave_requests')->where('id', $requestId)->value('sick_days'));
            self::assertSame(1.5, (float) DB::table('leave_requests')->where('id', $requestId)->value('lwp_days'));
            self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'leave_debit')->count());

            $this->postJson('/api/v1/hrms/leave/cancel/' . $requestId, ['reason' => 'E2E cancellation'])->assertOk();
            $this->postJson('/api/v1/hrms/leave/cancel/' . $requestId, ['reason' => 'Repeated cancellation'])->assertOk();
            self::assertSame(2, LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)->where('transaction_type', 'reversal')->count());
            $this->postJson('/api/v1/hrms/leave/apply', $payload + ['requested_days' => '0.25'])->assertUnprocessable();

            $beforeStamp = $ledgerAllocation->fresh()->updated_at?->toDateTimeString();
            $beforeTransactions = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $ledgerAllocation->id)->count();
            $this->get('/leave-balances')->assertOk();
            $this->getJson('/api/v1/hrms/leave/balance')->assertOk();
            $this->getJson('/api/v1/mobile/dashboard/bootstrap')->assertOk();
            self::assertSame($beforeStamp, $ledgerAllocation->fresh()->updated_at?->toDateTimeString());
            self::assertSame($beforeTransactions, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $ledgerAllocation->id)->count());

            // Non-ledger request stays on the committed legacy calculator path and keeps the monthly paid cap.
            [$legacyUser, $legacyEmployeeId] = $this->makeEmployee('permanent');
            $legacyAllocation = LeaveAllocationM::query()->create([
                'employee_id' => $legacyEmployeeId, 'year' => 2026, 'employment_stage' => 'permanent',
                'total_allocated' => 9, 'paid_allocated' => 6, 'paid_remaining' => 6,
                'sick_allocated' => 3, 'sick_remaining' => 3,
                'uses_ledger' => false,
            ]);
            app(LeaveAllocationService::class)->generateSingle($legacyEmployeeId, 2026);
            Sanctum::actingAs($legacyUser);
            $legacyPayload = $payload;
            $legacyPreview = $this->postJson('/api/v1/hrms/leave/calculate', $legacyPayload)->assertOk()->json('data');
            self::assertSame(3.0, (float) $legacyPreview['paid_days']);
            self::assertSame(0.0, (float) $legacyPreview['lwp_days']);
            $legacyApply = $this->postJson('/api/v1/hrms/leave/apply', $legacyPayload)->assertCreated()->json('data');
            $legacyId = (int) $legacyApply['id'];
            $this->postJson('/api/v1/hrms/leave/approve/' . $legacyId)->assertOk();
            self::assertSame(3.0, (float) DB::table('leave_requests')->where('id', $legacyId)->value('paid_days'));
            self::assertSame(0.0, (float) DB::table('leave_requests')->where('id', $legacyId)->value('lwp_days'));
            self::assertNotNull($legacyAllocation->fresh()->paid_remaining);
            self::assertTrue((bool) $legacyAllocation->fresh()->uses_ledger);
        } finally {
            Carbon::setTestNow();
        }
    }

    private function makeEmployee(string $stage): array
    {
        $role = RoleM::query()->firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'status' => 1]);
        $user = UserM::query()->create([
            'name' => 'Leave contract ' . uniqid(), 'email' => 'leave-contract-' . uniqid() . '@example.com',
            'password' => bcrypt('password'), 'system_role_id' => 7, 'is_active' => 1,
            'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $user->roles()->sync([$role->id]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $user->id, 'employee_code' => 'LFC-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => 'full_time', 'employee_stage' => $stage, 'work_mode' => 'wfo',
            'joining_date' => '2026-01-01', 'confirmation_date' => '2026-01-01',
            'confirmation_effective_date' => '2026-01-01', 'employment_status' => 'active', 'is_active' => 1,
        ]);
        EmployeeProfileM::query()->create([
            'employee_id' => $employeeId, 'profile_status' => 'approved', 'is_profile_completed' => true,
        ]);
        return [$user, $employeeId];
    }

    private function assertExactKeys(array $actual, array $expected): void
    {
        $actualKeys = array_keys($actual);
        sort($actualKeys);
        sort($expected);
        self::assertSame($expected, $actualKeys);
    }
}
