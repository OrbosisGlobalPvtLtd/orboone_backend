<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\CompOffM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MobileLeaveApiSplitTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_mobile_calculate_endpoint_returns_dynamic_split_order_and_cascades_comp_off(): void
    {
        Carbon::setTestNow('2026-10-01 10:00:00');
        [$user, $employee, $policy, $allocation] = $this->setupEmployeeWithUser('MOBILECALC');

        // Accrue 1 PL, 1 SL in October
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 10, '1.000000', null, (int) $policy->id);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::SL, 2026, 10, '1.000000', null, (int) $policy->id);

        // Add 1 Comp-off lot valid till end of Oct
        CompOffM::query()->create([
            'employee_id' => $employee->id,
            'worked_date' => '2026-10-05',
            'earned_days' => '1.00',
            'expiry_date' => '2026-10-31',
            'status' => 'earned',
        ]);

        $plType = LeaveTypeM::query()->create([
            'name' => 'Paid Leave', 'code' => 'PL-MOB', 'is_paid' => 1, 'is_sick' => 0, 'is_lwp' => 0, 'is_comp_off' => 0, 'is_active' => 1,
        ]);
        $slType = LeaveTypeM::query()->create([
            'name' => 'Sick Leave', 'code' => 'SL-MOB', 'is_paid' => 0, 'is_sick' => 1, 'is_lwp' => 0, 'is_comp_off' => 0, 'is_active' => 1,
            'requires_attachment' => 1, 'medical_certificate_after_days' => 2,
        ]);
        $coType = LeaveTypeM::query()->create([
            'name' => 'Comp-Off', 'code' => 'CO-MOB', 'is_paid' => 0, 'is_sick' => 0, 'is_lwp' => 0, 'is_comp_off' => 1, 'is_active' => 1,
        ]);
        $lwpType = LeaveTypeM::query()->create([
            'name' => 'Leave Without Pay', 'code' => 'LWP-MOB', 'is_paid' => 0, 'is_sick' => 0, 'is_lwp' => 1, 'is_comp_off' => 0, 'is_active' => 1,
        ]);

        Sanctum::actingAs($user);

        // 1. PL Request for 4 working days (e.g. 2026-10-05 to 2026-10-08).
        // Balance available: PL 1.00, SL 1.00, Comp-off 1.00, remaining 1.00 -> LWP.
        // Expected order: PL 1.00 + SL 1.00 + Comp-Off 1.00 + LWP 1.00
        $resPL = $this->postJson('/api/v1/hrms/leave/calculate', [
            'leave_type_id' => $plType->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-08',
            'is_half_day' => false,
        ])->assertOk();

        $dataPL = $resPL->json('data');
        self::assertSame('PL 1.00 + SL 1.00 + Comp-Off 1.00 + LWP 1.00', $dataPL['split_summary']);
        self::assertSame('PL 1.00 + SL 1.00 + Comp-Off 1.00 + LWP 1.00', $dataPL['ledger_split_summary']);
        self::assertSame('1.000000', (string) $dataPL['comp_off_days']);
        self::assertSame('1.000000', (string) $dataPL['lwp_days']);

        // 2. SL Request for 4 working days:
        // Expected order: SL 1.00 + PL 1.00 + Comp-Off 1.00 + LWP 1.00
        // Also verifies bypass_attachment_validation allows calculation preview without 422!
        $resSL = $this->postJson('/api/v1/hrms/leave/calculate', [
            'leave_type_id' => $slType->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-08',
            'is_half_day' => false,
        ])->assertOk();

        $dataSL = $resSL->json('data');
        self::assertSame('SL 1.00 + PL 1.00 + Comp-Off 1.00 + LWP 1.00', $dataSL['split_summary']);
        self::assertSame('SL 1.00 + PL 1.00 + Comp-Off 1.00 + LWP 1.00', $dataSL['ledger_split_summary']);
        self::assertTrue($dataSL['is_sick']);

        // 3. Comp-Off Request for 4 working days:
        // Expected order: Comp-Off 1.00 + PL 1.00 + SL 1.00 + LWP 1.00
        $resCO = $this->postJson('/api/v1/hrms/leave/calculate', [
            'leave_type_id' => $coType->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-08',
            'is_half_day' => false,
        ])->assertOk();

        $dataCO = $resCO->json('data');
        self::assertSame('Comp-Off 1.00 + PL 1.00 + SL 1.00 + LWP 1.00', $dataCO['split_summary']);
        self::assertTrue($dataCO['is_comp_off']);

        // 4. LWP Request for 4 working days:
        // Expected order: LWP 4.00
        $resLWP = $this->postJson('/api/v1/hrms/leave/calculate', [
            'leave_type_id' => $lwpType->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-08',
            'is_half_day' => false,
        ])->assertOk();

        $dataLWP = $resLWP->json('data');
        self::assertSame('LWP 4.00', $dataLWP['split_summary']);
        self::assertTrue($dataLWP['is_lwp']);
    }

    public function test_mobile_apply_history_and_show_endpoints_contain_split_summary(): void
    {
        Carbon::setTestNow('2026-10-01 10:00:00');
        [$user, $employee, $policy, $allocation] = $this->setupEmployeeWithUser('MOBAPPLY');

        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 10, '1.000000', null, (int) $policy->id);

        $plType = LeaveTypeM::query()->create([
            'name' => 'Paid Leave', 'code' => 'PL-MOB-APP', 'is_paid' => 1, 'is_sick' => 0, 'is_lwp' => 0, 'is_comp_off' => 0, 'is_active' => 1,
        ]);

        Sanctum::actingAs($user);

        // Apply via mobile API
        $resApply = $this->postJson('/api/v1/hrms/leave/apply', [
            'leave_type_id' => $plType->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-06',
            'is_half_day' => false,
            'reason' => 'Testing mobile API split connection',
        ])->assertStatus(201);

        $appliedData = $resApply->json('data');
        $requestId = $appliedData['id'];
        self::assertNotNull($requestId);
        self::assertArrayHasKey('breakdown', $appliedData);
        self::assertSame('PL 1.00 + SL 0.00 + Comp-Off 0.00 + LWP 1.00', $appliedData['breakdown']['split_summary']);

        // Check show endpoint
        $resShow = $this->getJson('/api/v1/hrms/leave/' . $requestId)->assertOk();
        $showData = $resShow->json('data');
        self::assertSame('PL 1.00 + SL 0.00 + Comp-Off 0.00 + LWP 1.00', $showData['split_summary']);
        self::assertSame('PL 1.00 + SL 0.00 + Comp-Off 0.00 + LWP 1.00', $showData['ledger_split_summary']);

        // Check history endpoint
        $resHistory = $this->getJson('/api/v1/hrms/leave/history')->assertOk();
        $historyItems = $resHistory->json('data.data');
        self::assertNotEmpty($historyItems);
        $firstItem = collect($historyItems)->firstWhere('id', $requestId);
        self::assertNotNull($firstItem);
        self::assertSame('PL 1.00 + SL 0.00 + Comp-Off 0.00 + LWP 1.00', $firstItem['split_summary']);
        self::assertSame('PL 1.00 + SL 0.00 + Comp-Off 0.00 + LWP 1.00', $firstItem['ledger_split_summary']);
    }

    /** @return array{UserM, EmployeeM, LeavePolicyM, LeaveAllocationM} */
    private function setupEmployeeWithUser(string $tag): array
    {
        $policy = LeavePolicyM::query()->create([
            'policy_name' => 'Mobile Policy ' . $tag,
            'annual_total_leaves' => '25.00',
            'annual_paid_leaves' => '18.00',
            'annual_sick_leaves' => '7.00',
            'probation_leave_limit' => '1.00',
            'internship_leave_limit' => '1.00',
            'unpaid_intern_leave_limit' => '1.00',
            'request_unit' => '0.50',
            'max_leave_at_once' => '15.00',
            'leave_lapse_month' => 12,
            'leave_lapse_day' => 31,
            'lapse_grace_days' => 10,
            'is_active' => 1,
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Mobile Test User ' . $tag,
            'email' => 'mob_' . strtolower($tag) . '_' . bin2hex(random_bytes(3)) . '@example.com',
            'password' => bcrypt('password'),
            'system_role_id' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = UserM::query()->findOrFail($userId);

        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $userId,
            'employee_code' => 'EMP-' . strtoupper($tag) . '-' . strtoupper(bin2hex(random_bytes(3))),
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'is_permanent' => 1,
            'is_paid_intern' => 1,
            'work_mode' => 'wfo',
            'employment_status' => 'active',
            'is_active' => 1,
            'leave_policy_id' => $policy->id,
            'joining_date' => '2026-01-01',
            'confirmation_date' => '2026-01-01',
        ]);
        $employee = EmployeeM::query()->findOrFail($employeeId);

        DB::table('employee_profiles')->insert([
            'employee_id' => $employeeId,
            'profile_status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'policy_id' => $policy->id,
            'year' => 2026,
            'employment_stage' => 'permanent',
            'uses_ledger' => 1,
            'confirmation_date' => '2026-01-01',
            'allocation_from_date' => '2026-01-01',
            'allocation_to_date' => '2026-12-31',
        ]);

        return [$user, $employee, $policy, $allocation];
    }
}
