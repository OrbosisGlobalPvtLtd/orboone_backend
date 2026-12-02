<?php

namespace App\Http\Controllers\Web\HRMS\EnterprisePayroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Models\HRMS\EnterprisePayroll\EnterpriseBonusIncentiveM;
use App\Services\HRMS\Notification\NotificationS;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BonusIncentiveC extends Controller
{
    use HrmsCrudPage;

    public function __construct(private NotificationS $notificationService)
    {
    }

    public function index(Request $request)
    {
        $query = $this->employeeJoinedQuery('enterprise_bonus_incentives');

        if ($request->filled('employee_id')) {
            $query->where('enterprise_bonus_incentives.employee_id', $request->input('employee_id'));
        }
        if ($request->filled('type')) {
            $query->where('enterprise_bonus_incentives.type', $request->input('type'));
        }
        $now = Carbon::now('Asia/Kolkata');
        $selectedMonth = $request->has('month')
            ? $request->input('month')
            : (string) $now->month;
        $selectedYear = $request->has('year')
            ? $request->input('year')
            : (string) $now->year;

        if ($selectedMonth !== null && $selectedMonth !== '') {
            $query->where('enterprise_bonus_incentives.month', (int) $selectedMonth);
        }
        if ($selectedYear !== null && $selectedYear !== '') {
            $query->where('enterprise_bonus_incentives.year', (int) $selectedYear);
        }

        $rows = $query->orderByDesc('enterprise_bonus_incentives.created_at')
            ->get();

        $employees = $this->employeeOptions();
        $filterEmployees = $this->mergeExitedEmployeesForTable(
            $employees,
            'enterprise_bonus_incentives',
            function ($q) use ($selectedMonth, $selectedYear) {
                if ($selectedMonth !== null && $selectedMonth !== '') {
                    $q->where('rec.month', (int) $selectedMonth);
                }
                if ($selectedYear !== null && $selectedYear !== '') {
                    $q->where('rec.year', (int) $selectedYear);
                }
            }
        );

        return view('hrms.enterprise-payroll.bonus-incentives.index', [
            'accesses' => $this->accesses(),
            'active' => 'enterprise_payroll',
            'rows' => $rows,
            'employees' => $employees,
            'filterEmployees' => $filterEmployees,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'canManage' => $this->userHasPermission('enterprise_bonus_incentive.manage'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'type' => ['required', 'in:bonus,incentive'],
            'title' => ['required', 'string', 'max:255'],
            'target_range' => ['nullable', 'string', 'max:80'],
            'target_amount' => ['nullable', 'numeric', 'min:0'],
            'achievement_amount' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:2020'],
            'status' => ['nullable', 'in:pending,approved'],
            'remarks' => ['nullable', 'string'],
        ]);

        $status = $request->input('status', 'approved');
        $approvedBy = null;
        $approvedAt = null;

        if ($status === 'approved') {
            $approvedBy = $this->actorId();
            $approvedAt = Carbon::now('Asia/Kolkata');
        }

        EnterpriseBonusIncentiveM::create(array_merge($data, [
            'status' => $status,
            'approved_by_user_id' => $approvedBy,
            'approved_at' => $approvedAt,
        ]));

        return back()->with('success', $status === 'approved' ? 'Bonus or incentive created and approved for payroll.' : 'Bonus or incentive entry saved as pending.');
    }

    public function update(Request $request, int $bonusIncentive)
    {
        $record = EnterpriseBonusIncentiveM::findOrFail($bonusIncentive);
        abort_if($record->status === 'paid', 403, 'Paid bonus/incentive cannot be edited.');
        $fields = $request->only(['title', 'target_range', 'target_amount', 'achievement_amount', 'amount', 'remarks']);
        if ($request->filled('status') && in_array($request->input('status'), ['pending', 'approved', 'rejected'])) {
            $fields['status'] = $request->input('status');
            if ($fields['status'] === 'approved') {
                $fields['approved_by_user_id'] = $this->actorId();
                $fields['approved_at'] = Carbon::now('Asia/Kolkata');
            }
        }
        $record->update($fields);

        return back()->with('success', 'Bonus or incentive updated.');
    }

    public function approve(EnterpriseBonusIncentiveM $bonusIncentive)
    {
        $bonusIncentive->update([
            'status' => 'approved',
            'approved_by_user_id' => $this->actorId(),
            'approved_at' => Carbon::now('Asia/Kolkata'),
        ]);

        $this->notificationService->notifyEmployee(
            ucfirst($bonusIncentive->type) . ' Approved',
            "Your {$bonusIncentive->type} amount has been approved.",
            'enterprise_bonus_approved',
            'enterprise-payroll.self.payslips',
            [],
            ['bonus_incentive_id' => $bonusIncentive->id],
            optional($bonusIncentive->employee->user)->id
        );

        return back()->with('success', 'Bonus or incentive approved.');
    }

    public function reject(EnterpriseBonusIncentiveM $bonusIncentive)
    {
        $bonusIncentive->update(['status' => 'rejected']);

        return back()->with('success', 'Bonus or incentive rejected.');
    }
}
