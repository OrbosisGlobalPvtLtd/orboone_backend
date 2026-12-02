<?php

namespace App\Http\Controllers\Web\HRMS\EnterprisePayroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Models\HRMS\EnterprisePayroll\EnterpriseReimbursementM;
use App\Services\HRMS\Notification\NotificationS;
use App\Services\HRMS\Storage\HrmsStoragePathS;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReimbursementC extends Controller
{
    use HrmsCrudPage;

    public function __construct(
        private NotificationS $notificationService,
        private HrmsStoragePathS $paths
    )
    {
    }

    public function index(Request $request)
    {
        $query = $this->employeeJoinedQuery('enterprise_reimbursements');

        if (! $this->userHasPermission('enterprise_reimbursement.manage')) {
            $employeeId = $this->ownEmployeeId();
            abort_if(! $employeeId, 403);
            $query->where('enterprise_reimbursements.employee_id', $employeeId);
        } else {
            if ($request->filled('employee_id')) {
                $query->where('enterprise_reimbursements.employee_id', $request->input('employee_id'));
            }
        }

        if ($request->filled('status')) {
            $query->where('enterprise_reimbursements.status', $request->input('status'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('enterprise_reimbursements.claim_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('enterprise_reimbursements.claim_date', '<=', $request->input('to_date'));
        }

        $employees = $this->employeeOptions();
        $filterEmployees = $this->userHasPermission('enterprise_reimbursement.manage')
            ? $this->mergeExitedEmployeesForTable(
                $employees,
                'enterprise_reimbursements',
                function ($q) use ($request) {
                    if ($request->filled('from_date')) {
                        $q->whereDate('rec.claim_date', '>=', $request->input('from_date'));
                    }
                    if ($request->filled('to_date')) {
                        $q->whereDate('rec.claim_date', '<=', $request->input('to_date'));
                    }
                }
            )
            : $employees;

        return view('hrms.enterprise-payroll.reimbursements.index', [
            'accesses' => $this->accesses(),
            'active' => 'enterprise_payroll',
            'rows' => $query->orderByDesc('enterprise_reimbursements.created_at')->get(),
            'employees' => $employees,
            'filterEmployees' => $filterEmployees,
            'canManage' => $this->userHasPermission('enterprise_reimbursement.manage'),
            'self' => false,
        ]);
    }

    public function self(Request $request)
    {
        $employeeId = $this->ownEmployeeId();
        abort_if(! $employeeId, 403);

        $query = $this->employeeJoinedQuery('enterprise_reimbursements')
            ->where('enterprise_reimbursements.employee_id', $employeeId);

        if ($request->filled('status')) {
            $query->where('enterprise_reimbursements.status', $request->input('status'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('enterprise_reimbursements.claim_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('enterprise_reimbursements.claim_date', '<=', $request->input('to_date'));
        }

        return view('hrms.enterprise-payroll.reimbursements.index', [
            'accesses' => $this->accesses(),
            'active' => 'employee.salary',
            'rows' => $query->orderByDesc('enterprise_reimbursements.created_at')->get(),
            'employees' => collect(),
            'canManage' => false,
            'self' => true,
        ]);
    }

    public function store(Request $request)
    {
        $isManager = $this->userHasPermission('enterprise_reimbursement.manage');
        $employeeId = $isManager
            ? $request->input('employee_id')
            : $this->ownEmployeeId();

        $data = $request->validate([
            'employee_id' => ['nullable', 'integer', 'exists:employees_new,id'],
            'title' => ['required', 'string', 'max:255'],
            'claim_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:pending,approved'],
            'attachment' => ['nullable', 'file', 'max:5120'],
            'remarks' => ['nullable', 'string'],
        ]);

        abort_if(! $employeeId, 403);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store($this->paths->employeePayroll((int) $employeeId, 'reimbursements'), 'private');
        }

        $status = 'pending';
        $approvedAmount = 0;
        $approvedBy = null;
        $approvedAt = null;

        if ($isManager) {
            $status = $request->input('status', 'approved');
            if ($status === 'approved') {
                $approvedAmount = !empty($data['approved_amount']) && (float)$data['approved_amount'] > 0
                    ? (float)$data['approved_amount']
                    : (float)$data['amount'];
                $approvedBy = $this->actorId();
                $approvedAt = Carbon::now('Asia/Kolkata');
            } elseif (!empty($data['approved_amount'])) {
                $approvedAmount = (float)$data['approved_amount'];
            }
        }

        EnterpriseReimbursementM::create([
            'employee_id' => $employeeId,
            'title' => $data['title'],
            'claim_date' => $data['claim_date'],
            'amount' => $data['amount'],
            'approved_amount' => $approvedAmount,
            'attachment_path' => $attachmentPath,
            'status' => $status,
            'approved_by_user_id' => $approvedBy,
            'approved_at' => $approvedAt,
            'remarks' => $data['remarks'] ?? null,
        ]);

        return back()->with('success', $status === 'approved' ? 'Reimbursement created and approved for payroll.' : 'Reimbursement submitted.');
    }

    public function update(Request $request, int $reimbursement)
    {
        $record = EnterpriseReimbursementM::findOrFail($reimbursement);
        abort_if($record->status === 'paid', 403, 'Paid reimbursement cannot be edited.');
        $record->update($request->only(['title', 'claim_date', 'amount', 'approved_amount', 'remarks']));

        return back()->with('success', 'Reimbursement updated.');
    }

    public function approve(Request $request, EnterpriseReimbursementM $reimbursement)
    {
        $data = $request->validate(['approved_amount' => ['nullable', 'numeric', 'min:0']]);

        $reimbursement->update([
            'status' => 'approved',
            'approved_amount' => $data['approved_amount'] ?? $reimbursement->amount,
            'approved_by_user_id' => $this->actorId(),
            'approved_at' => Carbon::now('Asia/Kolkata'),
        ]);

        $this->notificationService->notifyEmployee(
            'Reimbursement Approved',
            'Your reimbursement claim has been approved.',
            'enterprise_reimbursement_approved',
            'enterprise-payroll.self.reimbursements',
            [],
            ['reimbursement_id' => $reimbursement->id],
            optional($reimbursement->employee->user)->id
        );

        return back()->with('success', 'Reimbursement approved.');
    }

    public function reject(Request $request, EnterpriseReimbursementM $reimbursement)
    {
        $data = $request->validate(['rejection_reason' => ['nullable', 'string']]);

        $reimbursement->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        $this->notificationService->notifyEmployee(
            'Reimbursement Rejected',
            'Your reimbursement claim has been rejected.',
            'enterprise_reimbursement_rejected',
            'enterprise-payroll.self.reimbursements',
            [],
            ['reimbursement_id' => $reimbursement->id],
            optional($reimbursement->employee->user)->id
        );

        return back()->with('success', 'Reimbursement rejected.');
    }
}
