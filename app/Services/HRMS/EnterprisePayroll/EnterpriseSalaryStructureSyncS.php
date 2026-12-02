<?php

namespace App\Services\HRMS\EnterprisePayroll;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EnterpriseSalaryStructureSyncS
{
    /**
     * Safely sync salary from employee onboarding/lifecycle.
     *
     * @param object $employee The employee object or database record
     * @param string|null $reason The reason for salary sync
     */
    public function syncFromEmployee($employee, ?string $reason = null, bool $throwOnFailure = false): void
    {
        if (!isset($employee->id) || !isset($employee->actual_salary)) {
            return;
        }

        DB::beginTransaction();

        try {
            $effectiveDate = $employee->salary_effective_from
                ?? $employee->joining_date
                ?? $employee->internship_start_date
                ?? now('Asia/Kolkata')->toDateString();

            $effectiveDate = Carbon::parse($effectiveDate, 'Asia/Kolkata')->toDateString();

            $monthlyCtc = round((float) ($employee->actual_salary ?? 0), 2);
            $annualCtc = round($monthlyCtc * 12, 2);

            // Fetch active structure
            $activeStructure = DB::table('enterprise_salary_structures')
                ->where('employee_id', $employee->id)
                ->where('status', 'active')
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();

            $stage = $employee->employee_stage ?? 'probation';
            $source = 'onboarding_sync';
            $revisionReason = $reason ?? 'Auto-synced from employee profile/lifecycle';

            if ($activeStructure) {

                if (
                    Carbon::parse($activeStructure->effective_from, 'Asia/Kolkata')->toDateString() === $effectiveDate
                    && (float) $activeStructure->monthly_ctc === $monthlyCtc
                    && $activeStructure->stage === $stage
                    && $activeStructure->source === $source
                ) {
                    DB::rollBack();
                    return;
                }


                if (Carbon::parse($activeStructure->effective_from, 'Asia/Kolkata')->toDateString() === $effectiveDate) {
                    $breakdown = $this->calculateBreakdown($monthlyCtc, $effectiveDate, $employee->company_id ?? null);

                    DB::table('enterprise_salary_structures')
                        ->where('id', $activeStructure->id)
                        ->update([
                            'annual_ctc' => $annualCtc,
                            'monthly_ctc' => $monthlyCtc,
                            'basic_monthly' => $breakdown['basic'],
                            'basic_annual' => round($breakdown['basic'] * 12, 2),
                            'hra_monthly' => $breakdown['hra'],
                            'hra_annual' => round($breakdown['hra'] * 12, 2),
                            'special_allowance_monthly' => $breakdown['special_allowance'],
                            'special_allowance_annual' => round($breakdown['special_allowance'] * 12, 2),
                            'component_rules_snapshot' => $breakdown['component_rules_snapshot'] ?? null,
                            'professional_tax_monthly' => $breakdown['professional_tax'],
                            'stage' => $stage,
                            'source' => $source,
                            'revision_reason' => $revisionReason,
                            'updated_at' => now(),
                        ]);

                    DB::table('enterprise_salary_structure_histories')->insert([
                        'salary_structure_id' => $activeStructure->id,
                        'employee_id' => $employee->id,
                        'old_values' => json_encode($activeStructure),
                        'new_values' => json_encode(['monthly_ctc' => $monthlyCtc, 'effective_from' => $effectiveDate, 'stage' => $stage]),
                        'revision_reason' => 'Same-date correction: ' . $revisionReason,
                        'changed_by_user_id' => Auth::id() ?? 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::commit();
                    return;
                }
            }

            // Calculate breakdowns
            $breakdown = $this->calculateBreakdown($monthlyCtc, $effectiveDate, $employee->company_id ?? null);

            // Close old active structure
            if ($activeStructure) {
                $previousEffectiveTo = Carbon::parse($effectiveDate, 'Asia/Kolkata')->subDay()->toDateString();

                DB::table('enterprise_salary_structures')
                    ->where('id', $activeStructure->id)
                    ->update([
                        'effective_to' => $previousEffectiveTo,
                        'status' => 'inactive',
                        'updated_at' => now(),
                    ]);
            }

            $newStructureId = DB::table('enterprise_salary_structures')->insertGetId([
                'employee_id' => $employee->id,
                'effective_from' => $effectiveDate,
                'effective_to' => null,
                'annual_ctc' => $annualCtc,
                'monthly_ctc' => $monthlyCtc,

                'basic_monthly' => $breakdown['basic'],
                'basic_annual' => round($breakdown['basic'] * 12, 2),

                'hra_monthly' => $breakdown['hra'],
                'hra_annual' => round($breakdown['hra'] * 12, 2),

                'special_allowance_monthly' => $breakdown['special_allowance'],
                'special_allowance_annual' => round($breakdown['special_allowance'] * 12, 2),
                'component_rules_snapshot' => $breakdown['component_rules_snapshot'] ?? null,

                'professional_tax_monthly' => $breakdown['professional_tax'],

                'tds_monthly' => $breakdown['tds'],
                'tds_annual' => round($breakdown['tds'] * 12, 2),

                'other_deduction_monthly' => 0,

                'status' => 'active',
                'source' => $source,
                'stage' => $stage,
                'sync_reference_type' => 'employee_onboarding',
                'sync_reference_id' => $employee->id,
                'revision_reason' => $revisionReason,

                'created_by_user_id' => Auth::id() ?? 1,
                'approved_by_user_id' => Auth::id() ?? 1,
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create audit log
            DB::table('enterprise_salary_structure_histories')->insert([
                'salary_structure_id' => $newStructureId,
                'employee_id' => $employee->id,
                'old_values' => $activeStructure ? json_encode($activeStructure) : null,
                'new_values' => json_encode(['monthly_ctc' => $monthlyCtc, 'effective_from' => $effectiveDate]),
                'revision_reason' => $revisionReason,
                'changed_by_user_id' => Auth::id() ?? 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Enterprise payroll salary sync failed: ' . $e->getMessage(), [
                'employee_id' => $employee->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            if ($throwOnFailure) {
                throw $e;
            }

        }
    }

    /**
     * Calculate basic breakdown logic.
     */
    private function calculateBreakdown(float $monthlyCtc, ?string $effectiveDate = null, ?int $companyId = null): array
    {
        if ($monthlyCtc <= 0) {
            return [
                'basic' => 0,
                'hra' => 0,
                'special_allowance' => 0,
                'component_rules_snapshot' => null,
                'professional_tax' => 0,
                'tds' => 0,
            ];
        }

        $policyId = app(EnterprisePayrollPolicyS::class)->getActivePolicy($companyId)->id;
        $components = app(EnterpriseSalaryComponentRulesS::class)->breakdown($monthlyCtc, $policyId, $effectiveDate);

        return [
            'basic' => $components['basic'],
            'hra' => $components['hra'],
            'special_allowance' => $components['special_allowance'],
            'component_rules_snapshot' => json_encode($components['percentages']),
            'professional_tax' => 0.0,
            'tds' => 0,
        ];
    }
}
