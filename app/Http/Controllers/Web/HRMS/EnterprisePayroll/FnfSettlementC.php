<?php

namespace App\Http\Controllers\Web\HRMS\EnterprisePayroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Models\HRMS\EnterprisePayroll\EnterpriseFnfSettlementM;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\HRMS\Employee\EmployeeM;
use App\Services\HRMS\Notification\NotificationS;

class FnfSettlementC extends Controller
{
    use HrmsCrudPage;

    public function index(Request $request)
    {
        $query = $this->employeeJoinedQuery('enterprise_fnf_settlements');

        if ($request->filled('employee_id')) {
            $query->where('enterprise_fnf_settlements.employee_id', $request->input('employee_id'));
        }

        if ($request->filled('status')) {
            $query->where('enterprise_fnf_settlements.status', $request->input('status'));
        }

        $now = Carbon::now('Asia/Kolkata');
        $selectedMonth = $request->has('month')
            ? $request->input('month')
            : (string) $now->month;
        $selectedYear = $request->has('year')
            ? $request->input('year')
            : (string) $now->year;

        if ($selectedMonth !== null && $selectedMonth !== '') {
            $query->where('enterprise_fnf_settlements.settlement_month', (int) $selectedMonth);
        }

        if ($selectedYear !== null && $selectedYear !== '') {
            $query->where('enterprise_fnf_settlements.settlement_year', (int) $selectedYear);
        }

        $rows = $query->orderByDesc('enterprise_fnf_settlements.created_at')
            ->get();

        return view('hrms.enterprise-payroll.fnf.index', [
            'accesses' => $this->accesses(),
            'active' => 'enterprise_payroll',
            'rows' => $rows,
            'employees' => $this->employeeOptions(false),
            'filterEmployees' => $this->mergeExitedEmployeesForTable(
                $this->employeeOptions(),
                'enterprise_fnf_settlements',
                function ($q) use ($selectedMonth, $selectedYear) {
                    if ($selectedMonth !== null && $selectedMonth !== '') {
                        $q->where('rec.settlement_month', (int) $selectedMonth);
                    }
                    if ($selectedYear !== null && $selectedYear !== '') {
                        $q->where('rec.settlement_year', (int) $selectedYear);
                    }
                }
            ),
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'canManage' => $this->userHasPermission('enterprise_fnf.manage'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'exit_process_id' => ['nullable', 'integer'],
            'settlement_month' => ['required', 'integer', 'between:1,12'],
            'settlement_year' => ['required', 'integer', 'min:2020'],
            'pending_salary' => ['nullable', 'numeric', 'min:0'],
            'leave_encashment' => ['nullable', 'numeric', 'min:0'],
            'reimbursement_amount' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ]);

        $data['pending_salary'] = (float) ($data['pending_salary'] ?? 0);
        $data['leave_encashment'] = (float) ($data['leave_encashment'] ?? 0);
        $data['reimbursement_amount'] = (float) ($data['reimbursement_amount'] ?? 0);
        $data['deductions'] = (float) ($data['deductions'] ?? 0);
        $data['final_payable'] = $data['pending_salary'] + $data['leave_encashment'] + $data['reimbursement_amount'] - $data['deductions'];
        $data['status'] = 'draft';

        EnterpriseFnfSettlementM::create($data);

        return back()->with('success', 'FNF settlement saved.');
    }

    public function approve(EnterpriseFnfSettlementM $settlement)
    {
        abort_if($settlement->status === 'locked', 403, 'Locked FNF cannot be edited.');
        $settlement->update([
            'status' => 'approved',
            'approved_by_user_id' => $this->actorId(),
            'approved_at' => Carbon::now('Asia/Kolkata'),
        ]);

        $employee = EmployeeM::with('user')->find($settlement->employee_id);
        if ($employee && $employee->user_id) {
            app(NotificationS::class)->notifyEmployee(
                'Full & Final Settlement Approved',
                'Your Full & Final Settlement has been approved and completed by HR.',
                'fnf_completed',
                null,
                [],
                [
                    'employee_id' => $employee->id,
                    'settlement_id' => $settlement->id,
                    'final_payable' => $settlement->final_payable,
                ],
                (int) $employee->user_id
            );
        }

        return back()->with('success', 'FNF settlement approved.');
    }
}
