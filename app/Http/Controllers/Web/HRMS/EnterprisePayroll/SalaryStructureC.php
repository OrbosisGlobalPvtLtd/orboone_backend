<?php

namespace App\Http\Controllers\Web\HRMS\EnterprisePayroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Models\HRMS\EnterprisePayroll\EnterpriseSalaryStructureHistoryM;
use App\Models\HRMS\EnterprisePayroll\EnterpriseSalaryStructureM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\EnterprisePayroll\EnterprisePayrollPolicyS;
use App\Services\HRMS\EnterprisePayroll\EnterpriseSalaryComponentRulesS;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryStructureC extends Controller
{
    use HrmsCrudPage;

    public function __construct(
        private EnterpriseSalaryComponentRulesS $componentRules,
        private EnterprisePayrollPolicyS $policyService
    ) {
    }

    public function index(Request $request)
    {
        $defaultPolicy = $this->policyService->getActivePolicy();
        $componentRulePreview = $this->componentRules->breakdown(10000, $defaultPolicy->id ? (int) $defaultPolicy->id : null)['percentages'];
        $query = $this->employeeJoinedQuery('enterprise_salary_structures');

        if ($request->filled('employee_id')) {
            $query->where('enterprise_salary_structures.employee_id', $request->input('employee_id'));
        }

        if ($request->filled('stage')) {
            $query->where('enterprise_salary_structures.stage', $request->input('stage'));
        }

        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $selectedStatus = $request->has('status')
            ? (string) $request->input('status', '')
            : 'active';

        if ($selectedStatus === 'exited') {
            $query->where(function ($q) use ($today) {
                $q->where('employees_new.is_active', 0)
                  ->orWhereIn('employees_new.employment_status', ['terminated', 'exit', 'resigned', 'relieved', 'inactive'])
                  ->orWhere(function ($rq) use ($today) {
                      $rq->whereNotNull('employees_new.relieving_date')
                         ->where('employees_new.relieving_date', '<=', $today);
                  });
            });
        } elseif ($selectedStatus === 'active') {
            $query->where('enterprise_salary_structures.status', 'active')
                ->where('employees_new.employment_status', 'active')
                ->where(function ($q) {
                    $q->whereNull('employees_new.is_active')->orWhere('employees_new.is_active', 1);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('employees_new.relieving_date')->orWhere('employees_new.relieving_date', '>', $today);
                });
        } elseif ($selectedStatus !== '' && $selectedStatus !== 'all') {
            $query->where('enterprise_salary_structures.status', $selectedStatus);
        }

        $rows = $query->orderByDesc('enterprise_salary_structures.effective_from')
            ->get();

        $allStatsBase = EnterpriseSalaryStructureM::query();
        $stats = [
            'active' => (clone $allStatsBase)->where('status', 'active')->count(),
            'inactive' => (clone $allStatsBase)->where('status', 'inactive')->count(),
            'permanent' => (clone $allStatsBase)->where('status', 'active')->where('stage', 'permanent')->count(),
            'monthly_ctc_sum' => (float) (clone $allStatsBase)->where('status', 'active')->sum('monthly_ctc'),
        ];

        $createEmployees = $this->employeeOptions();
        $filterEmployees = clone $createEmployees;
        $activeIds = $filterEmployees->pluck('id')->map(fn ($id) => (int) $id)->all();

        $exitedEmpRows = EnterpriseSalaryStructureM::query()
            ->join('employees_new as emp', 'emp.id', '=', 'enterprise_salary_structures.employee_id')
            ->leftJoin('users as u', 'u.id', '=', 'emp.user_id')
            ->where(function ($q) use ($today) {
                $q->where('emp.is_active', 0)
                  ->orWhereIn('emp.employment_status', ['terminated', 'exit', 'resigned', 'relieved', 'inactive'])
                  ->orWhere(function ($rq) use ($today) {
                      $rq->whereNotNull('emp.relieving_date')
                         ->where('emp.relieving_date', '<=', $today);
                  });
            })
            ->select('emp.id', DB::raw("CONCAT(COALESCE(u.name, emp.employee_code, 'N/A'), ' [Exited]') as display_name"))
            ->distinct()
            ->orderByRaw("COALESCE(u.name, emp.employee_code)")
            ->get();

        foreach ($exitedEmpRows as $exRow) {
            if (!in_array((int) $exRow->id, $activeIds, true)) {
                $filterEmployees->push((object) [
                    'id' => $exRow->id,
                    'display_name' => $exRow->display_name,
                ]);
                $activeIds[] = (int) $exRow->id;
            }
        }

        return view('hrms.enterprise-payroll.salary-structures.index', [
            'accesses' => $this->accesses(),
            'active' => 'enterprise_payroll',
            'rows' => $rows,
            'employees' => $createEmployees,
            'filterEmployees' => $filterEmployees,
            'selectedStatus' => $selectedStatus,
            'stats' => $stats,
            'canManage' => $this->userHasPermission('enterprise_salary_structure.manage'),
            'componentRulePreview' => $componentRulePreview,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            if (($data['status'] ?? 'active') === 'active') {
                $this->closePreviousActive((int) $data['employee_id'], $data['effective_from']);
            }

            $structure = EnterpriseSalaryStructureM::create($data + [
                'created_by_user_id' => $this->actorId(),
                'approved_by_user_id' => $this->actorId(),
                'approved_at' => Carbon::now('Asia/Kolkata'),
            ]);

            EnterpriseSalaryStructureHistoryM::create([
                'salary_structure_id' => $structure->id,
                'employee_id' => $structure->employee_id,
                'old_values' => null,
                'new_values' => $structure->toArray(),
                'revision_reason' => 'Enterprise salary structure created.',
                'changed_by_user_id' => $this->actorId(),
            ]);
        });

        return back()->with('success', 'Salary structure saved successfully.');
    }

    public function update(Request $request, int $salaryStructure)
    {
        $structure = EnterpriseSalaryStructureM::findOrFail($salaryStructure);
        $data = $this->validated($request);

        DB::transaction(function () use ($structure, $data) {
            $old = $structure->toArray();

            if (($data['status'] ?? 'active') === 'active') {
                $this->closePreviousActive((int) $data['employee_id'], $data['effective_from'], $structure->id);
            }

            $structure->update($data);

            EnterpriseSalaryStructureHistoryM::create([
                'salary_structure_id' => $structure->id,
                'employee_id' => $structure->employee_id,
                'old_values' => $old,
                'new_values' => $structure->fresh()->toArray(),
                'revision_reason' => $data['remarks'] ?? 'Enterprise salary structure revised.',
                'changed_by_user_id' => $this->actorId(),
            ]);
        });

        return back()->with('success', 'Salary structure updated successfully.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'annual_ctc' => ['required', 'numeric', 'min:0'],
            'monthly_ctc' => ['nullable', 'numeric', 'min:0'],
            'other_deduction_monthly' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
            'remarks' => ['nullable', 'string'],
        ]);

        $data['monthly_ctc'] = round((float) ($data['monthly_ctc'] ?: ((float) $data['annual_ctc'] / 12)), 2);
        $data['annual_ctc'] = round($data['monthly_ctc'] * 12, 2);
        $employee = EmployeeM::query()->findOrFail((int) $data['employee_id']);
        $policy = $this->policyService->getActivePolicy($employee->company_id ?? null);
        $components = $this->componentRules->breakdown(
            (float) $data['monthly_ctc'],
            $policy->id ? (int) $policy->id : null,
            $data['effective_from']
        );
        foreach (['basic', 'hra', 'special_allowance'] as $component) {
            $annualKey = "{$component}_annual";
            $monthlyKey = "{$component}_monthly";
            $data[$monthlyKey] = $components[$component];
            $data[$annualKey] = round($components[$component] * 12, 2);
        }

        $data['professional_tax_monthly'] = 0.0;
        $data['tds_annual'] = 0.0;
        $data['tds_monthly'] = 0.0;
        $data['component_rules_snapshot'] = $components['percentages'];
        $data['other_deduction_monthly'] = (float) ($data['other_deduction_monthly'] ?? 0);

        return $data;
    }

    private function closePreviousActive(int $employeeId, string $effectiveFrom, ?int $exceptId = null): void
    {
        $closeDate = Carbon::parse($effectiveFrom)->subDay()->toDateString();

        EnterpriseSalaryStructureM::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'active')
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->update([
                'status' => 'inactive',
                'effective_to' => $closeDate,
            ]);
    }
}
