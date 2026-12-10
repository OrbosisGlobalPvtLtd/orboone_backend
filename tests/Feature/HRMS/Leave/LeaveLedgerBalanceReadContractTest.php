<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Employee\EmployeeProfileM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\Core\UserM;
use App\Models\Core\RoleM;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeaveCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use Carbon\Carbon;

final class LeaveLedgerBalanceReadContractTest extends TestCase
{
    use DatabaseTransactions;

    public function test_paid_and_sick_leave_type_resolves_to_sick_bucket_and_ledger_read_does_not_write(): void
    {
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0,
            'employee_code' => 'LBRC-' . strtoupper(bin2hex(random_bytes(5))),
            'employment_type' => 'full_time',
            'employee_stage' => 'permanent',
            'work_mode' => 'wfo',
            'employment_status' => 'active',
            'is_active' => 1,
        ]);
        $employee = EmployeeM::query()->findOrFail($employeeId);
        $typeId = DB::table('leave_types')->insertGetId([
            'name' => 'Paid Sick Leave', 'code' => 'SL', 'is_paid' => 1, 'is_sick' => 1, 'is_active' => 1,
        ]);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId,
            'year' => (int) now('Asia/Kolkata')->year,
            'employment_stage' => 'permanent',
            'uses_ledger' => true,
        ]);
        $movement = app(LeaveBalanceMovementService::class);
        $movement->accrue($allocation, LeaveBucket::PL, $allocation->year, 1, '1.500000');
        $movement->accrue($allocation, LeaveBucket::SL, $allocation->year, 1, '0.500000');
        $beforeUpdatedAt = $allocation->fresh()->updated_at?->toDateTimeString();
        $beforeCount = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count();

        $service = app(LeaveBalanceService::class);
        $central = $service->getCentralBalance($employee);
        $ledger = $service->getLedgerApiBalances($employee);
        $types = $service->getTypeWiseBalances($employee);
        $sick = collect($types)->firstWhere('leave_type_id', $typeId);

        self::assertSame(0.5, (float) $sick['available']);
        self::assertSame(1.5, (float) $ledger['available_pl']);
        self::assertSame(0.5, (float) $ledger['available_sl']);
        self::assertSame($beforeUpdatedAt, $allocation->fresh()->updated_at?->toDateTimeString());
        self::assertSame($beforeCount, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());

        $history = $service->getBalanceHistory($employee);
        self::assertNotEmpty($history['history']);
        self::assertSame('SL', $history['history'][0]['bucket']);
        self::assertSame('monthly_accrual', $history['history'][0]['type']);
        self::assertSame('0.500000', $history['history'][0]['amount']);
    }

    public function test_unauthorized_api_approval_does_not_write_manager_metadata(): void
    {
        $user = UserM::create([
            'name' => 'Leave Unauthorized ' . uniqid(),
            'email' => 'leave-unauth-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'),
            'system_role_id' => 7,
            'is_active' => 1,
            'is_app_access' => 1,
            'is_web_access' => 1,
        ]);
        $managerId = DB::table('employees_new')->insertGetId([
            'user_id' => 0, 'employee_code' => 'LBM-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0, 'employee_code' => 'LBE-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
            'reporting_manager_employee_id' => $managerId,
        ]);
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1]);
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId, 'leave_type_id' => $typeId,
            'start_date' => '2026-10-20', 'end_date' => '2026-10-20', 'status' => 'pending',
            'reporting_manager_employee_id' => null, 'manager_approved_by' => null, 'manager_approved_at' => null,
        ]);
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/hrms/leave/approve/' . $requestId)->assertForbidden();
        $request = DB::table('leave_requests')->where('id', $requestId)->first();
        self::assertNull($request->reporting_manager_employee_id);
        self::assertNull($request->manager_approved_by);
        self::assertNull($request->manager_approved_at);
    }

    public function test_non_ledger_balance_history_keeps_the_legacy_log_source(): void
    {
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0, 'employee_code' => 'LBL-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        DB::table('leave_balance_logs')->insert([
            'employee_id' => $employeeId, 'action' => 'legacy_credit', 'credit' => '1.00', 'debit' => '0.00',
            'balance_before' => '0.00', 'balance_after' => '1.00', 'remarks' => 'legacy fixture',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $history = app(LeaveBalanceService::class)->getBalanceHistory(EmployeeM::query()->findOrFail($employeeId));
        self::assertSame('legacy_credit', $history['history'][0]['action']);
        self::assertSame('legacy fixture', $history['history'][0]['remarks']);
        self::assertArrayNotHasKey('bucket', $history['history'][0]);
    }

    public function test_api_and_mobile_ledger_balance_reads_do_not_write_in_regular_or_transition_month(): void
    {
        $user = UserM::create([
            'name' => 'Ledger Read ' . uniqid(), 'email' => 'ledger-read-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'system_role_id' => 7, 'is_active' => 1, 'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $superRole = RoleM::query()->firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'status' => 1]);
        $user->roles()->sync([$superRole->id]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $user->id, 'employee_code' => 'LBR-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        EmployeeProfileM::query()->create(['employee_id' => $employeeId, 'profile_status' => 'approved', 'is_profile_completed' => true]);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2026, 'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
        $leaveTypeId = DB::table('leave_types')->insertGetId([
            'name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1,
        ]);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 1, '1.500000');
        Sanctum::actingAs($user);
        foreach (['2026-06-15 12:00:00', '2026-11-15 12:00:00'] as $time) {
            Carbon::setTestNow($time);
            $stamp = $allocation->fresh()->updated_at?->toDateTimeString();
            $count = LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count();
            $this->getJson('/api/v1/hrms/leave/balance')->assertOk()->assertJsonStructure(['data' => [
                'employee_id', 'paid_remaining', 'sick_remaining', 'balances', 'leave_types',
                'available_pl', 'available_sl', 'usable_pl', 'usable_sl', 'accrued_pl', 'accrued_sl', 'used_pl', 'used_sl',
            ]]);
            $this->getJson('/api/v1/hrms/leave/dashboard')->assertOk()->assertJsonStructure(['data' => [
                'leave_balance', 'balance', 'monthly_quota', 'leave_summary', 'upcoming_leaves', 'recent_requests', 'policy',
                'summary', 'balances', 'available_pl', 'available_sl', 'usable_pl', 'usable_sl', 'accrued_pl', 'accrued_sl', 'used_pl', 'used_sl',
            ]]);
            $this->getJson('/api/v1/hrms/leave/types')->assertOk()->assertJsonPath('data.0.is_paid', true);
            $this->postJson('/api/v1/hrms/leave/calculate', [
                'leave_type_id' => $leaveTypeId, 'start_date' => '2026-11-19', 'end_date' => '2026-11-19',
            ])->assertOk()->assertJsonStructure(['data' => ['paid_days', 'sick_days', 'lwp_days', 'pl_days', 'sl_days', 'lop_days']]);
            $this->getJson('/api/v1/mobile/dashboard/bootstrap')->assertOk()->assertJsonStructure(['data' => [
                'leave_summary' => ['summary', 'balances', 'available_pl', 'available_sl', 'usable_pl', 'usable_sl', 'accrued_pl', 'accrued_sl', 'used_pl', 'used_sl'],
            ]]);
            $this->get('/leave-balances')->assertOk();
            $this->get('/leave-balance-logs?employee_id=' . $employeeId)->assertOk()->assertSee('monthly_accrual');
            self::assertSame($stamp, $allocation->fresh()->updated_at?->toDateTimeString());
            self::assertSame($count, LeaveBalanceTransactionM::query()->where('leave_allocation_id', $allocation->id)->count());
        }
        Carbon::setTestNow();
    }

    public function test_preview_matches_api_and_web_submit_and_both_entry_points_reject_invalid_units(): void
    {
        Carbon::setTestNow('2026-11-10 12:00:00');
        $user = UserM::create([
            'name' => 'Leave Apply ' . uniqid(), 'email' => 'leave-apply-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'system_role_id' => 7, 'is_active' => 1, 'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $superRole = RoleM::query()->firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'status' => 1]);
        $user->roles()->sync([$superRole->id]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $user->id, 'employee_code' => 'LBA-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        EmployeeProfileM::query()->create(['employee_id' => $employeeId, 'profile_status' => 'approved', 'is_profile_completed' => true]);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2026, 'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1]);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 1, '1.500000');
        Sanctum::actingAs($user);
        $payload = ['leave_type_id' => $typeId, 'start_date' => '2026-11-19', 'end_date' => '2026-11-19',
            'is_half_day' => false, 'reason' => 'Fixture leave request'];
        $preview = $this->postJson('/leave-requests/preview', $payload)->assertOk()->json('data');
        self::assertArrayHasKey('pl_days', $preview);
        self::assertArrayHasKey('sl_days', $preview);
        self::assertArrayHasKey('lop_days', $preview);

        $api = $this->postJson('/api/v1/hrms/leave/apply', $payload)->assertCreated();
        $apiId = (int) $api->json('data.id');
        $web = $this->post('/leave-requests', $payload)->assertRedirect();
        $saved = DB::table('leave_requests')->whereIn('id', [$apiId])->first();
        $webSaved = DB::table('leave_requests')->where('employee_id', $employeeId)->orderByDesc('id')->first();
        self::assertSame((float) $preview['pl_days'], (float) $saved->paid_days);
        self::assertSame((float) $preview['sl_days'], (float) $saved->sick_days);
        self::assertSame((float) $preview['lop_days'], (float) $saved->lwp_days);
        self::assertSame((float) $saved->paid_days, (float) $webSaved->paid_days);
        self::assertSame((float) $saved->sick_days, (float) $webSaved->sick_days);
        self::assertSame((float) $saved->lwp_days, (float) $webSaved->lwp_days);

        foreach (['0.25', '1.25'] as $invalid) {
            $invalidPayload = $payload + ['requested_days' => $invalid];
            $this->postJson('/api/v1/hrms/leave/apply', $invalidPayload)->assertUnprocessable();
            $this->post('/leave-requests', $invalidPayload)->assertSessionHasErrors('requested_days');
        }
        Carbon::setTestNow();
    }

    public function test_web_create_rolls_back_request_and_dates_and_removes_attachment_when_date_insert_fails(): void
    {
        $user = UserM::create([
            'name' => 'Leave Rollback ' . uniqid(), 'email' => 'leave-rollback-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'system_role_id' => 7, 'is_active' => 1, 'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $superRole = RoleM::query()->firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'status' => 1]);
        $user->roles()->sync([$superRole->id]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => $user->id, 'employee_code' => 'LBT-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1]);
        $beforeRequests = DB::table('leave_requests')->where('employee_id', $employeeId)->count();
        $beforeDates = DB::table('leave_request_dates')->where('employee_id', $employeeId)->count();
        Storage::fake('private');
        $this->mock(LeaveCalculationService::class)->shouldReceive('calculate')->once()->andReturn([
            'requested_days' => 1, 'deducted_days' => 1, 'is_half_day' => false, 'half_day_type' => null,
            'sandwich_applied' => false, 'paid_days' => 1, 'sick_days' => 0, 'comp_off_days' => 0, 'lwp_days' => 0,
            'dates' => [['leave_date' => '2026-10-20', 'not_a_real_column' => 'force insert failure']],
        ]);
        $this->actingAs($user)->post('/leave-requests', [
            'leave_type_id' => $typeId, 'start_date' => '2026-10-20', 'end_date' => '2026-10-20',
            'reason' => 'Rollback fixture', 'attachment' => UploadedFile::fake()->create('proof.pdf', 1, 'application/pdf'),
        ])->assertRedirect();
        self::assertSame($beforeRequests, DB::table('leave_requests')->where('employee_id', $employeeId)->count());
        self::assertSame($beforeDates, DB::table('leave_request_dates')->where('employee_id', $employeeId)->count());
        self::assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_api_approval_posts_ledger_debit_for_ledger_backed_request(): void
    {
        Carbon::setTestNow('2026-11-10 12:00:00');
        $user = UserM::create([
            'name' => 'Leave Approver ' . uniqid(), 'email' => 'leave-approver-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'system_role_id' => 7, 'is_active' => 1, 'is_app_access' => 1, 'is_web_access' => 1,
        ]);
        $superRole = RoleM::query()->firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'status' => 1]);
        $user->roles()->sync([$superRole->id]);
        $employeeId = DB::table('employees_new')->insertGetId([
            'user_id' => 0, 'employee_code' => 'LBA-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_type' => 'full_time', 'employee_stage' => 'permanent', 'work_mode' => 'wfo',
            'employment_status' => 'active', 'is_active' => 1,
        ]);
        $typeId = DB::table('leave_types')->insertGetId(['name' => 'Paid Leave', 'code' => 'PL', 'is_paid' => 1, 'is_active' => 1]);
        $allocation = LeaveAllocationM::query()->create([
            'employee_id' => $employeeId, 'year' => 2026, 'employment_stage' => 'permanent', 'uses_ledger' => true,
        ]);
        app(LeaveBalanceMovementService::class)->accrue($allocation, LeaveBucket::PL, 2026, 1, '1.500000');
        $requestId = DB::table('leave_requests')->insertGetId([
            'employee_id' => $employeeId, 'leave_type_id' => $typeId, 'start_date' => '2026-11-19',
            'end_date' => '2026-11-19', 'requested_days' => 1, 'deducted_days' => 1, 'status' => 'pending',
            'is_half_day' => 0, 'reason' => 'Approval fixture',
        ]);
        Sanctum::actingAs($user);
        $approvalResponse = $this->postJson('/api/v1/hrms/leave/approve/' . $requestId);
        self::assertSame(200, $approvalResponse->status(), $approvalResponse->getContent());
        $debits = LeaveBalanceTransactionM::query()->where('leave_request_id', $requestId)
            ->where('transaction_type', 'leave_debit')->get();
        self::assertCount(1, $debits);
        self::assertSame('PL', $debits->first()->bucket);
        self::assertSame('-1.000000', $debits->first()->amount);
        self::assertSame('0.50', $allocation->fresh()->paid_remaining);
        Carbon::setTestNow();
    }
}

