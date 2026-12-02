<?php

namespace App\Http\Controllers\Web\HRMS\Leave;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Http\Requests\Web\HRMS\Leave\ApproveLeaveRequestRequest;
use App\Http\Requests\Web\HRMS\Leave\RejectLeaveRequestRequest;
use App\Models\Core\AccessM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Leave\LeaveApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\HRMS\Reporting\ReportingScopeS;
use App\Services\HRMS\Leave\AutoExpireLeaveService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveApprovalC extends Controller
{
    use HrmsCrudPage;

    public function __construct(
        private LeaveApprovalService $approvalService,
        private ReportingScopeS $scopeS
    ) {
    }

    public function index(Request $request)
    {
        abort_unless(
            $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('leave.approvals.view_team')
            || $this->userHasPermission('leave.approvals.view'),
            403
        );

        app(AutoExpireLeaveService::class)->expirePastPendingRequests();

        $supervisorEmpId = $this->scopeS->getOwnEmployeeId();
        $supervisedEmpIds = $this->scopeS->getActiveSupervisedEmployeeIds($supervisorEmpId);

        $query = DB::table('leave_requests')
            ->join('employees_new as e', 'e.id', '=', 'leave_requests.employee_id')
            ->leftJoin('users as eu', 'eu.id', '=', 'e.user_id')
            ->leftJoin('designations as d', 'd.id', '=', 'e.designation_id')
            ->leftJoin('departments as dept', 'dept.id', '=', 'e.department_id')
            ->leftJoin('leave_types as lt', 'lt.id', '=', 'leave_requests.leave_type_id')
            ->leftJoin('users as mu', 'mu.id', '=', 'leave_requests.manager_approved_by')
            ->leftJoin('users as hru', 'hru.id', '=', 'leave_requests.hr_approved_by')
            ->leftJoin('employees_new as rm', 'rm.id', '=', 'e.reporting_manager_employee_id')
            ->leftJoin('users as rmu', 'rmu.id', '=', 'rm.user_id')
            ->leftJoin('users as reju', 'reju.id', '=', 'leave_requests.approved_by_user_id')
            ->leftJoin('leave_allocations as la', function ($join) {
                $join->on('la.employee_id', '=', 'leave_requests.employee_id')
                    ->whereRaw('la.year = YEAR(leave_requests.start_date)');
            });

        $query = $this->scopeS->scopeLeaveQuery($query, $supervisorEmpId);

        if ($request->filled('employee_id')) {
            $query->where('leave_requests.employee_id', $request->employee_id);
        }

        if ($request->filled('reporting_manager_id')) {
            $query->where('e.reporting_manager_employee_id', $request->reporting_manager_id);
        }

        $status = $request->get('status', 'pending');
        if (!empty($status) && strtolower($status) !== 'all') {
            $st = strtolower($status);
            if ($st === 'pending') {
                $query->where('leave_requests.status', 'pending');
            } elseif ($st === 'pending_manager') {
                $query->where('leave_requests.status', 'pending')
                    ->whereNotNull('e.reporting_manager_employee_id')
                    ->whereNull('leave_requests.manager_approved_at');
            } elseif ($st === 'pending_hr') {
                $query->where('leave_requests.status', 'pending')
                    ->where(function ($q) {
                        $q->whereNull('e.reporting_manager_employee_id')
                            ->orWhereNotNull('leave_requests.manager_approved_at')
                            ->orWhere('leave_requests.approval_level', 'manager_approved');
                    });
            } else {
                $query->where('leave_requests.status', $st);
            }
        }

        if ($request->filled('leave_type_id')) {
            $query->where('leave_requests.leave_type_id', $request->leave_type_id);
        }

        $year = (int) ($request->year ?: Carbon::now('Asia/Kolkata')->year);
        $currentMonth = (int) Carbon::now('Asia/Kolkata')->month;

        if ($request->has('month')) {
            $selectedMonth = (string) $request->month;
        } else {
            $selectedMonth = (string) $currentMonth;
        }

        $dateFilterClosure = null;
        if ($selectedMonth !== 'all' && $selectedMonth !== '') {
            $m = (int) $selectedMonth;
            $monthStart = Carbon::createFromDate($year, $m, 1, 'Asia/Kolkata')->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromDate($year, $m, 1, 'Asia/Kolkata')->endOfMonth()->toDateString();

            $dateFilterClosure = function ($q) use ($monthStart, $monthEnd) {
                $q->where(function ($sub) use ($monthStart, $monthEnd) {
                    $sub->whereDate('leave_requests.start_date', '<=', $monthEnd)
                        ->whereDate('leave_requests.end_date', '>=', $monthStart);
                })->orWhereExists(function ($dq) use ($monthStart, $monthEnd) {
                    $dq->select(DB::raw(1))
                        ->from('leave_request_dates')
                        ->whereColumn('leave_request_dates.leave_request_id', 'leave_requests.id')
                        ->whereDate('leave_request_dates.leave_date', '>=', $monthStart)
                        ->whereDate('leave_request_dates.leave_date', '<=', $monthEnd);
                })->orWhere(function ($cq) use ($monthStart, $monthEnd) {
                    $cq->whereDate('leave_requests.created_at', '>=', $monthStart)
                       ->whereDate('leave_requests.created_at', '<=', $monthEnd);
                });
            };
        } elseif ($year) {
            $yearStart = Carbon::createFromDate($year, 1, 1, 'Asia/Kolkata')->startOfYear()->toDateString();
            $yearEnd = Carbon::createFromDate($year, 12, 31, 'Asia/Kolkata')->endOfYear()->toDateString();

            $dateFilterClosure = function ($q) use ($yearStart, $yearEnd) {
                $q->where(function ($sub) use ($yearStart, $yearEnd) {
                    $sub->whereDate('leave_requests.start_date', '<=', $yearEnd)
                        ->whereDate('leave_requests.end_date', '>=', $yearStart);
                })->orWhereExists(function ($dq) use ($yearStart, $yearEnd) {
                    $dq->select(DB::raw(1))
                        ->from('leave_request_dates')
                        ->whereColumn('leave_request_dates.leave_request_id', 'leave_requests.id')
                        ->whereDate('leave_request_dates.leave_date', '>=', $yearStart)
                        ->whereDate('leave_request_dates.leave_date', '<=', $yearEnd);
                })->orWhere(function ($cq) use ($yearStart, $yearEnd) {
                    $cq->whereDate('leave_requests.created_at', '>=', $yearStart)
                       ->whereDate('leave_requests.created_at', '<=', $yearEnd);
                });
            };
        }

        if ($dateFilterClosure !== null) {
            $query->where($dateFilterClosure);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('leave_requests.end_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('leave_requests.start_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $rawSearch = trim(str_replace('#', '', (string) $request->search));
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search, $rawSearch) {
                if (is_numeric($rawSearch)) {
                    $q->orWhere('leave_requests.id', (int) $rawSearch);
                }
                $q->orWhere('eu.name', 'like', $search)
                    ->orWhere('e.employee_code', 'like', $search)
                    ->orWhere('lt.name', 'like', $search)
                    ->orWhere('d.name', 'like', $search)
                    ->orWhere('dept.name', 'like', $search)
                    ->orWhere('leave_requests.reason', 'like', $search);
            });
        }

        $leaveRequests = $query->select(
            'leave_requests.*',
            'e.reporting_manager_employee_id as current_reporting_manager_id',
            DB::raw('COALESCE(eu.name, e.employee_code) as display_name'),
            'e.employee_code',
            'd.name as designation_name',
            'dept.name as department_name',
            'lt.name as leave_type_name',
            'mu.name as manager_approver_name',
            'hru.name as hr_approver_name',
            'rmu.name as reporting_manager_name',
            'reju.name as rejected_by_name',
            'la.paid_allocated',
            'la.paid_remaining',
            'la.paid_used',
            'la.sick_allocated',
            'la.sick_remaining',
            'la.sick_used',
            'la.comp_off_allocated',
            'la.comp_off_remaining',
            'la.comp_off_used',
            'la.lwp_used as total_lwp_used',
            'la.total_allocated',
            'la.total_remaining',
            'la.total_used',
            'la.paid_remaining'
        )
            ->orderByDesc('leave_requests.id')
            ->paginate(20)
            ->appends($request->query());

        $lrIds = $leaveRequests->pluck('id')->filter()->all();
        $dateRowsGrouped = !empty($lrIds)
            ? DB::table('leave_request_dates')->whereIn('leave_request_id', $lrIds)->orderBy('leave_date')->get()->groupBy('leave_request_id')
            : collect();

        foreach ($leaveRequests as $item) {
            $item->dates = $dateRowsGrouped->get($item->id, collect());
        }

        // High-performance single aggregated query for summary metric counts
        $baseCountQuery = DB::table('leave_requests')
            ->join('employees_new as e', 'e.id', '=', 'leave_requests.employee_id');
        $baseCountQuery = $this->scopeS->scopeLeaveQuery($baseCountQuery, $supervisorEmpId);

        if ($request->filled('employee_id')) {
            $baseCountQuery->where('leave_requests.employee_id', $request->employee_id);
        }
        if ($request->filled('reporting_manager_id')) {
            $baseCountQuery->where('e.reporting_manager_employee_id', $request->reporting_manager_id);
        }
        if ($request->filled('leave_type_id')) {
            $baseCountQuery->where('leave_requests.leave_type_id', $request->leave_type_id);
        }
        if ($dateFilterClosure !== null) {
            $baseCountQuery->where($dateFilterClosure);
        }
        if ($request->filled('start_date')) {
            $baseCountQuery->whereDate('leave_requests.end_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $baseCountQuery->whereDate('leave_requests.start_date', '<=', $request->end_date);
        }

        $counts = (clone $baseCountQuery)->selectRaw("
            COUNT(*) as total_all,
            SUM(CASE WHEN leave_requests.status = 'pending' THEN 1 ELSE 0 END) as total_pending,
            SUM(CASE WHEN leave_requests.status = 'pending' AND e.reporting_manager_employee_id IS NOT NULL AND leave_requests.manager_approved_at IS NULL THEN 1 ELSE 0 END) as manager_pending,
            SUM(CASE WHEN leave_requests.status = 'pending' AND (e.reporting_manager_employee_id IS NULL OR leave_requests.manager_approved_at IS NOT NULL OR leave_requests.approval_level = 'manager_approved') THEN 1 ELSE 0 END) as hr_pending,
            SUM(CASE WHEN leave_requests.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN leave_requests.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
        ")->first();

        $totalAllCount = (int) ($counts->total_all ?? 0);
        $totalPendingCount = (int) ($counts->total_pending ?? 0);
        $managerPendingCount = (int) ($counts->manager_pending ?? 0);
        $hrPendingCount = (int) ($counts->hr_pending ?? 0);
        $approvedLeaveCount = (int) ($counts->approved_count ?? 0);
        $rejectedLeaveCount = (int) ($counts->rejected_count ?? 0);

        $user = Auth::user();
        $userRoleId = (int) ($user->system_role_id ?? $user->role_id ?? 0);
        $userRoleName = strtolower($user->role->name ?? '');
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : in_array($userRoleId, [1, 2], true);
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
            || in_array($userRoleId, [1, 2, 3], true)
            || in_array($userRoleName, ['admin', 'super_admin', 'hr_admin', 'hr admin', 'hr'], true)
            || $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('leave.approvals.approve');

        if ($isHrOrAdmin || $isSuperAdmin) {
            $employees = EmployeeM::with(['user'])->active()->get();
        } else {
            $employees = EmployeeM::with(['user'])->active()->whereIn('id', $supervisedEmpIds)->get();
        }

        // Include exited employees who have leave requests in the selected scope/period
        $activeApprovalIds = $employees->pluck('id')->map(fn ($id) => (int) $id)->all();
        $todayStr = Carbon::now('Asia/Kolkata')->toDateString();
        $exitedApprovalQuery = DB::table('leave_requests')
            ->join('employees_new as e', 'e.id', '=', 'leave_requests.employee_id')
            ->where(function ($q) use ($todayStr) {
                $q->where('e.is_active', 0)
                  ->orWhere('e.employment_status', '!=', 'active')
                  ->orWhereNull('e.employment_status')
                  ->orWhere(function ($rq) use ($todayStr) {
                      $rq->whereNotNull('e.relieving_date')
                         ->where('e.relieving_date', '<=', $todayStr);
                  });
            });
        if (!($isHrOrAdmin || $isSuperAdmin)) {
            $exitedApprovalQuery->whereIn('leave_requests.employee_id', !empty($supervisedEmpIds) ? $supervisedEmpIds : [-1]);
        }
        if ($request->filled('start_date')) {
            $exitedApprovalQuery->whereDate('leave_requests.start_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $exitedApprovalQuery->whereDate('leave_requests.end_date', '<=', $request->end_date);
        }
        $exitedApprovalIds = $exitedApprovalQuery->distinct()->pluck('leave_requests.employee_id')->filter()->diff($activeApprovalIds)->values()->all();
        if (!empty($exitedApprovalIds)) {
            $exitedApprovalEmps = EmployeeM::with(['user'])
                ->whereIn('id', $exitedApprovalIds)
                ->get()
                ->each(function ($emp) {
                    $emp->is_exited_in_period = true;
                });
            $employees = $employees->concat($exitedApprovalEmps);
        }

        $leaveTypes = LeaveTypeM::orderBy('name')->get();
        $reportingManagers = EmployeeM::whereIn('id', function ($q) {
            $q->select('reporting_manager_employee_id')->from('employees_new')->whereNotNull('reporting_manager_employee_id');
        })->with(['user'])->get();

        $authEmpId = $supervisorEmpId ?: EmployeeM::where('user_id', $user->id)->value('id');
        $canApprovePermission = $this->userHasPermission('leave.approvals.approve');
        $canRejectPermission = $this->userHasPermission('leave.approvals.reject');
        $canViewTeamPermission = $this->userHasPermission('leave.approvals.view_team');

        return view('hrms.leave.approvals.index', compact(
            'leaveRequests',
            'totalAllCount',
            'totalPendingCount',
            'managerPendingCount',
            'hrPendingCount',
            'approvedLeaveCount',
            'rejectedLeaveCount',
            'employees',
            'leaveTypes',
            'reportingManagers',
            'supervisorEmpId',
            'authEmpId',
            'isHrOrAdmin',
            'isSuperAdmin',
            'canApprovePermission',
            'canRejectPermission',
            'canViewTeamPermission',
            'selectedMonth',
            'year'
        ));
    }

    public function show(Request $request, int|string $id)
    {
        $id = (int) $id;
        $lr = DB::table('leave_requests')
            ->join('employees_new as e', 'e.id', '=', 'leave_requests.employee_id')
            ->leftJoin('users as eu', 'eu.id', '=', 'e.user_id')
            ->leftJoin('designations as d', 'd.id', '=', 'e.designation_id')
            ->leftJoin('departments as dept', 'dept.id', '=', 'e.department_id')
            ->leftJoin('leave_types as lt', 'lt.id', '=', 'leave_requests.leave_type_id')
            ->leftJoin('users as mu', 'mu.id', '=', 'leave_requests.manager_approved_by')
            ->leftJoin('users as hru', 'hru.id', '=', 'leave_requests.hr_approved_by')
            ->leftJoin('employees_new as rm', 'rm.id', '=', 'e.reporting_manager_employee_id')
            ->leftJoin('users as rmu', 'rmu.id', '=', 'rm.user_id')
            ->leftJoin('users as reju', 'reju.id', '=', 'leave_requests.approved_by_user_id')
            ->leftJoin('leave_allocations as la', function ($join) {
                $join->on('la.employee_id', '=', 'leave_requests.employee_id')
                    ->whereRaw('la.year = YEAR(leave_requests.start_date)');
            })
            ->where('leave_requests.id', $id)
            ->select(
                'leave_requests.*',
                'e.reporting_manager_employee_id as current_reporting_manager_id',
                DB::raw('COALESCE(eu.name, e.employee_code) as display_name'),
                'e.employee_code',
                'd.name as designation_name',
                'dept.name as department_name',
                'lt.name as leave_type_name',
                'lt.code as leave_type_code',
                'mu.name as manager_approver_name',
                'hru.name as hr_approver_name',
                'rmu.name as reporting_manager_name',
                'reju.name as rejected_by_name',
                'la.paid_allocated',
                'la.paid_remaining',
                'la.paid_used',
                'la.sick_allocated',
                'la.sick_remaining',
                'la.sick_used',
                'la.comp_off_allocated',
                'la.comp_off_remaining',
                'la.comp_off_used',
                'la.lwp_used as total_lwp_used',
                'la.total_allocated',
                'la.total_remaining',
                'la.total_used'
            )
            ->first();

        if (! $lr) {
            abort(404, 'Leave request not found.');
        }

        $user = Auth::user();
        $userRoleId = (int) ($user->system_role_id ?? $user->role_id ?? 0);
        $userRoleName = strtolower($user->role->name ?? '');
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : in_array($userRoleId, [1, 2], true);
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
            || in_array($userRoleId, [1, 2, 3], true)
            || in_array($userRoleName, ['admin', 'super_admin', 'hr_admin', 'hr admin', 'hr'], true)
            || $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('leave.allocation.view_all')
            || $this->userHasPermission('leave.allocation.manage');

        $emp = EmployeeM::where('user_id', $user->id)->first();
        $isApplicant = $emp && (int) $emp->id === (int) $lr->employee_id;
        $isManager = $emp && (int) $emp->id === (int) $lr->reporting_manager_employee_id;

        abort_unless(
            $isHrOrAdmin || $isApplicant || $isManager
            || $this->userHasPermission('leave.approvals.view')
            || $this->userHasPermission('leave.approvals.view_team')
            || $this->userHasPermission('leave.history.view')
            || $this->userHasPermission('leave.my_requests.view'),
            403,
            'You do not have permission to view this leave request.'
        );

        $dates = DB::table('leave_request_dates')
            ->where('leave_request_id', $id)
            ->orderBy('leave_date')
            ->get();

        $transactions = DB::table('leave_balance_transactions')
            ->where('leave_request_id', $id)
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'request' => $lr,
                'dates' => $dates,
                'transactions' => $transactions,
            ]);
        }

        return view('hrms.leave.approvals.show', compact('lr', 'dates', 'transactions'));
    }

    public function approve(ApproveLeaveRequestRequest $request, $id)
    {
        $referer = $request->header('referer') ?: route('reporting.leave');
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin', 'hr_admin']))
            || in_array((int) ($user->system_role_id ?? $user->role_id ?? 0), [1, 2, 3], true);

        $supervisorEmpId = $this->scopeS->getOwnEmployeeId();
        $isReportingManager = ! empty($supervisorEmpId) && DB::table('employees_new')->where('reporting_manager_employee_id', $supervisorEmpId)->exists();

        abort_unless($isSuperAdmin || $isHrOrAdmin || $isReportingManager, 403);

        try {
            $leaveRequest = LeaveRequestM::findOrFail($id);
            if ($leaveRequest->status === 'approved') {
                return redirect()->to($referer)->with('error', 'Leave request is already approved.');
            }

            $this->authorizeLeaveRequestForApproval($leaveRequest);

            $note = $request->input('note') ?: $request->input('remark') ?: $request->input('admin_remark');
            $employee = EmployeeM::find($leaveRequest->employee_id);
            $managerEmpId = $employee?->reporting_manager_employee_id ?: $leaveRequest->reporting_manager_employee_id;
            $hasManager = ! empty($managerEmpId);
            $managerApproved = ! empty($leaveRequest->manager_approved_at) || $leaveRequest->approval_level === 'manager_approved';

            $isAssignedManager = ($supervisorEmpId && $managerEmpId && (int)$supervisorEmpId === (int)$managerEmpId);

            // CASE 1: Assigned Reporting Manager approving Manager Stage
            if ($hasManager && ! $managerApproved && $isAssignedManager) {
                $this->approvalService->approveManagerStage($leaveRequest, Auth::id(), $note ?: 'Approved by Reporting Manager');
                return redirect()->to($referer)->with('success', 'Leave request approved by Manager. Sent to HR for final approval.');
            }

            // CASE 2: Super Admin or HR Admin Full Approval (Direct / Override)
            if ($isSuperAdmin || $isHrOrAdmin) {
                if ($hasManager && ! $managerApproved) {
                    $leaveRequest->manager_approved_by = Auth::id();
                    $leaveRequest->manager_approved_at = Carbon::now('Asia/Kolkata');
                    $leaveRequest->manager_note = $isSuperAdmin ? 'Super Admin Override Approval' : 'HR Admin Direct Approval';
                    $leaveRequest->save();
                }
                $this->approvalService->approve($leaveRequest, Auth::id(), $note ?: ($isSuperAdmin ? 'Approved by Super Admin' : 'Approved by HR Admin'));
                return redirect()->to($referer)->with('success', 'Leave request approved & finalized.');
            }

            // CASE 3: HR Stage Approval
            if (! $isHrOrAdmin && ! $isAssignedManager) {
                abort(403, 'Unauthorized. HR Admin permission is required for final leave approval.');
            }

            if (! $isHrOrAdmin && $managerApproved) {
                return redirect()->to($referer)->with('error', 'You have already approved this request at Manager stage. Awaiting HR Admin final approval.');
            }

            $this->approvalService->approve($leaveRequest, Auth::id(), $note);

            return redirect()->to($referer)->with('success', 'Leave request approved and attendance synced.');
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: 'Validation failed for leave approval.';
            return redirect()->to($referer)->with('error', $firstError);
        } catch (\Throwable $e) {
            Log::error('Leave approval failed', ['leave_request_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->to($referer)->with('error', $e->getMessage());
        }
    }

    public function reject(RejectLeaveRequestRequest $request, $id)
    {
        $referer = $request->header('referer') ?: route('reporting.leave');
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin', 'hr_admin']))
            || in_array((int) ($user->system_role_id ?? $user->role_id ?? 0), [1, 2, 3], true);

        $supervisorEmpId = $this->scopeS->getOwnEmployeeId();
        $isReportingManager = ! empty($supervisorEmpId) && DB::table('employees_new')->where('reporting_manager_employee_id', $supervisorEmpId)->exists();

        abort_unless($isSuperAdmin || $isHrOrAdmin || $isReportingManager, 403);

        try {
            $leaveRequest = LeaveRequestM::findOrFail($id);
            if (! in_array($leaveRequest->status, ['pending', 'manager_approved', 'approved'], true)) {
                return redirect()->to($referer)->with('error', 'Only pending or approved leave requests can be rejected.');
            }
            $reason = $request->input('rejection_reason') ?: $request->input('reason') ?: $request->input('remark') ?: $request->input('admin_remark') ?: 'Rejected by approver.';
            $this->authorizeLeaveRequestForApproval($leaveRequest);
            $this->approvalService->reject($leaveRequest, Auth::id(), $reason);

            return redirect()->to($referer)->with('success', 'Leave request rejected.');
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: 'Validation failed for leave rejection.';
            return redirect()->to($referer)->with('error', $firstError);
        } catch (\Throwable $e) {
            Log::error('Leave rejection failed', ['leave_request_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->to($referer)->with('error', $e->getMessage());
        }
    }

    public function void(Request $request, $id)
    {
        $referer = $request->header('referer') ?: route('leave-approvals.index');
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $userRoleName = strtolower($user->role->name ?? '');
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin', 'hr_admin']))
            || in_array((int) ($user->system_role_id ?? $user->role_id ?? 0), [1, 2, 3], true)
            || in_array($userRoleName, ['admin', 'super_admin', 'hr_admin', 'hr admin', 'hr'], true)
            || $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('leave.approvals.approve');

        abort_unless($isSuperAdmin || $isHrOrAdmin, 403, 'Only HR Administrators or Super Admins can make approved leaves Null & Void.');

        $request->validate([
            'note' => 'required|string|min:3|max:1000',
        ], [
            'note.required' => 'Please provide a note/reason explaining why this approved leave is being marked Null & Void.',
        ]);

        try {
            $leaveRequest = LeaveRequestM::findOrFail($id);
            if ($leaveRequest->status !== 'approved') {
                return redirect()->to($referer)->with('error', 'Only approved leave requests can be marked as Null & Void.');
            }

            $note = $request->input('note');
            $this->approvalService->voidLeave($leaveRequest, Auth::id(), $note);

            return redirect()->to($referer)->with('success', "Leave request #{$leaveRequest->id} has been marked as Null & Void. Leave balance has been refunded and attendance unlocked.");
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: 'Validation failed for marking leave Null & Void.';
            return redirect()->to($referer)->with('error', $firstError);
        } catch (\Throwable $e) {
            Log::error('Leave void failed', ['leave_request_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->to($referer)->with('error', $e->getMessage());
        }
    }

    private function authorizeLeaveRequestForApproval(LeaveRequestM $leaveRequest): void
    {
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $isHrOrAdmin = $isSuperAdmin
            || (method_exists($user, 'isHrAdmin') && $user->isHrAdmin())
            || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin', 'hr_admin']))
            || $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('leave.approvals.view')
            || $this->userHasPermission('leave.approvals.approve')
            || $this->userHasPermission('leave.approvals.reject');

        if ($isHrOrAdmin || $this->canViewAll('leave.approvals.view_all') || $this->userHasPermission('leave.approvals.view')) {
            return;
        }

        $supervisorEmpId = $this->scopeS->getOwnEmployeeId();
        $employee = EmployeeM::find($leaveRequest->employee_id);
        $managerEmpId = $employee?->reporting_manager_employee_id ?: $leaveRequest->reporting_manager_employee_id;
        $isAssignedManager = ($supervisorEmpId && $managerEmpId && (int) $supervisorEmpId === (int) $managerEmpId);
        $isTeamMember = in_array((int) $leaveRequest->employee_id, $this->teamEmployeeIds(false), true);

        if ($isAssignedManager || $isTeamMember) {
            return;
        }

        abort(403, 'Unauthorized. You can only approve/reject leave requests for your assigned reporting team.');
    }

    private function accesses()
    {
        $roleId = Auth::user()->role_id ?? Auth::user()->system_role_id ?? null;
        return $roleId ? AccessM::where('role_id', $roleId)->get() : collect();
    }

    private function employeeOptions()
    {
        return EmployeeM::query()
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->select('employees_new.*', 'users.name as user_name')
            ->orderByRaw('COALESCE(users.name, employees_new.employee_code)')
            ->get();
    }
}
