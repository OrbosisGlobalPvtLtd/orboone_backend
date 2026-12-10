<?php

declare(strict_types=1);

namespace Tests\Feature\HRMS\Leave;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeavePolicyM;
use App\Services\HRMS\Leave\LeavePolicyService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LeavePolicyFallbackResolutionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_active_default_applies_to_probation_and_permanent_for_every_month_of_2026(): void
    {
        $service = app(LeavePolicyService::class);
        $default = $service->activeDefault();

        foreach (['probation', 'permanent'] as $stage) {
            $employee = $this->employee(null, $stage);
            for ($month = 1; $month <= 12; $month++) {
                $resolved = $service->forEmployee($employee, Carbon::create(2026, $month, 1, 0, 0, 0, 'Asia/Kolkata'));
                self::assertNotNull($resolved, "No policy for {$stage}, month {$month}.");
                self::assertSame((int) $default->id, (int) $resolved->id);
            }
        }
    }

    public function test_override_precedes_employee_policy_and_employee_policy_precedes_default(): void
    {
        $base = $this->policy('Employee policy');
        $override = $this->policy('Override policy');
        $employee = $this->employee((int) $base->id);
        DB::table('leave_policy_employee_overrides')->insert([
            'employee_id' => $employee->id,
            'leave_policy_id' => $override->id,
            'effective_from' => '2026-03-01',
            'effective_to' => null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $service = app(LeavePolicyService::class);

        self::assertSame((int) $base->id, (int) $service->forEmployee($employee, Carbon::parse('2026-02-28'))->id);
        self::assertSame((int) $override->id, (int) $service->forEmployee($employee, Carbon::parse('2026-03-01'))->id);

        $unassigned = $this->employee(null);
        self::assertSame((int) $service->activeDefault()->id, (int) $service->forEmployee($unassigned, Carbon::parse('2026-03-01'))->id);
    }

    public function test_inactive_employee_policy_is_skipped_in_favor_of_active_default(): void
    {
        $inactive = $this->policy('Inactive employee policy', false);
        $employee = $this->employee((int) $inactive->id);
        $service = app(LeavePolicyService::class);

        self::assertSame((int) $service->activeDefault()->id, (int) $service->forEmployee($employee, Carbon::parse('2026-01-01'))->id);
    }

    public function test_future_override_does_not_replace_an_earlier_employee_policy(): void
    {
        $base = $this->policy('Earlier policy');
        $future = $this->policy('Future policy');
        $employee = $this->employee((int) $base->id);
        DB::table('leave_policy_employee_overrides')->insert([
            'employee_id' => $employee->id,
            'leave_policy_id' => $future->id,
            'effective_from' => '2026-04-01',
            'effective_to' => null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $service = app(LeavePolicyService::class);

        self::assertSame((int) $base->id, (int) $service->forEmployee($employee, Carbon::parse('2026-03-01'))->id);
        self::assertNull($service->lastResolutionAnomaly());
    }

    public function test_only_active_policy_is_used_before_future_override_date_with_anomaly(): void
    {
        LeavePolicyM::query()->where('is_active', true)->update(['is_active' => false]);
        $onlyPolicy = $this->policy('Only active policy');
        $employee = $this->employee(null);
        DB::table('leave_policy_employee_overrides')->insert([
            'employee_id' => $employee->id,
            'leave_policy_id' => $onlyPolicy->id,
            'effective_from' => '2026-04-01',
            'effective_to' => null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $service = new LeavePolicyService();

        self::assertSame((int) $onlyPolicy->id, (int) $service->forEmployee($employee, Carbon::parse('2026-03-01'))->id);
        self::assertSame('policy_effective_after_period', $service->lastResolutionAnomaly());
    }

    public function test_no_active_policy_returns_null_with_a_clear_reason(): void
    {
        LeavePolicyM::query()->where('is_active', true)->update(['is_active' => false]);
        $this->policy('Inactive fixture policy', false);
        $employee = $this->employee(null);
        $service = new LeavePolicyService();

        self::assertNull($service->forEmployee($employee, Carbon::parse('2026-01-01')));
        self::assertSame('Employee #' . $employee->id . ' has no active leave policy for 2026-01-01.', $service->lastResolutionReason());
    }

    private function employee(?int $policyId, string $stage = 'permanent'): EmployeeM
    {
        $employee = new EmployeeM();
        $employee->id = random_int(1_000_000_000, 8_000_000_000);
        $employee->leave_policy_id = $policyId;
        $employee->employee_stage = $stage;
        return $employee;
    }

    private function policy(string $name, bool $active = true): LeavePolicyM
    {
        return LeavePolicyM::query()->create([
            'policy_name' => $name,
            'annual_total_leaves' => '25.00',
            'annual_paid_leaves' => '18.00',
            'annual_sick_leaves' => '7.00',
            'is_active' => $active,
        ]);
    }
}
