<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeavePolicyM;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LapseYearEndLeavesStageRulesTest extends TestCase
{
    use DatabaseTransactions;

    private int $year = 2042;

    public function test_flag_off_lapses_permanent_probation_and_internship_as_before(): void
    {
        config(['leave.stage_entitlement_rules_enabled' => false]);
        $allocations = $this->makeAllocations(['permanent', 'probation', 'internship']);

        Artisan::call('hrms:leave-lapse-year-end', ['--year' => $this->year]);

        foreach ($allocations as $allocation) {
            $fresh = $allocation->fresh();
            $this->assertSame('0.00', $fresh->paid_remaining);
            $this->assertSame('0.00', $fresh->sick_remaining);
            $this->assertSame('0.00', $fresh->total_remaining);
            $this->assertSame('1.00', $fresh->paid_allocated);
            $this->assertSame('0.50', $fresh->sick_allocated);
        }
    }

    public function test_flag_on_lapses_permanent_and_preserves_stage_allocations(): void
    {
        config(['leave.stage_entitlement_rules_enabled' => true]);
        $allocations = $this->makeAllocations(['permanent', 'probation', 'internship']);
        $before = collect($allocations)->mapWithKeys(fn (LeaveAllocationM $row) => [
            $row->id => $this->snapshot($row),
        ]);

        Artisan::call('hrms:leave-lapse-year-end', ['--year' => $this->year]);

        $this->assertSame('0.00', $allocations[0]->fresh()->total_remaining);
        foreach (array_slice($allocations, 1) as $allocation) {
            $this->assertSame($before[$allocation->id], $this->snapshot($allocation->fresh()));
        }
    }

    public function test_repeating_lapse_command_does_not_change_result_or_duplicate_log(): void
    {
        config(['leave.stage_entitlement_rules_enabled' => true]);
        $allocations = $this->makeAllocations(['permanent', 'probation']);

        Artisan::call('hrms:leave-lapse-year-end', ['--year' => $this->year]);
        $afterFirstRun = $this->snapshot($allocations[0]->fresh());
        $logCount = $allocations[0]->logs()->count();

        Artisan::call('hrms:leave-lapse-year-end', ['--year' => $this->year]);

        $this->assertSame($afterFirstRun, $this->snapshot($allocations[0]->fresh()));
        $this->assertSame($logCount, $allocations[0]->logs()->count());
        $this->assertSame('3.50', $allocations[1]->fresh()->total_remaining);
    }

    /** @param list<string> $stages
     * @return list<LeaveAllocationM>
     */
    private function makeAllocations(array $stages): array
    {
        $policy = LeavePolicyM::create([
            'policy_name' => 'Lapse stage rules test ' . uniqid('', true),
            'annual_total_leaves' => 25,
            'annual_paid_leaves' => 18,
            'annual_sick_leaves' => 7,
            'probation_leave_limit' => 1,
            'internship_leave_limit' => 1,
            'is_active' => true,
        ]);

        $allocations = [];
        foreach ($stages as $stage) {
            $employeeId = random_int(900_000_000, 999_999_999);
            $allocations[] = LeaveAllocationM::create([
                'employee_id' => $employeeId,
                'year' => $this->year,
                'policy_id' => $policy->id,
                'employment_stage' => $stage,
                'total_allocated' => 5,
                'paid_allocated' => 4,
                'sick_allocated' => 1,
                'comp_off_allocated' => 0,
                'total_used' => 1.5,
                'paid_used' => 1,
                'sick_used' => 0.5,
                'comp_off_used' => 0,
                'total_remaining' => 3.5,
                'paid_remaining' => 3,
                'sick_remaining' => 0.5,
                'comp_off_remaining' => 0,
                'is_locked' => false,
            ]);
        }

        return $allocations;
    }

    /** @return array<string, mixed> */
    private function snapshot(LeaveAllocationM $allocation): array
    {
        return [
            'paid_allocated' => $allocation->paid_allocated,
            'sick_allocated' => $allocation->sick_allocated,
            'paid_used' => $allocation->paid_used,
            'sick_used' => $allocation->sick_used,
            'paid_remaining' => $allocation->paid_remaining,
            'sick_remaining' => $allocation->sick_remaining,
            'total_remaining' => $allocation->total_remaining,
            'updated_at' => $allocation->updated_at?->format('Y-m-d H:i:s.u'),
        ];
    }
}
