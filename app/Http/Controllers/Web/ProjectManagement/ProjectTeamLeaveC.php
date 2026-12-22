<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\HRMS\Leave\LeaveRequestM as LeaveRequest;
use App\Models\ProjectManagement\ProjectM;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Illuminate\Http\Request;

class ProjectTeamLeaveC extends Controller
{
    use ModuleCrudPage;

    public function __construct(private ProjectAccessScopeS $accessScope)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_unless(
            $this->userHasPermission('projects.team_leave.view')
            || $this->userHasPermission('leave.approvals.view_all')
            || $this->userHasPermission('projects.team_lead.view')
            || $this->userHasPermission('projects.delivery_head.view'),
            403
        );

        $projectId = $request->filled('project_id') ? (int) $request->project_id : null;
        $perPage = in_array((int) $request->input('per_page', 25), [10, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $query = LeaveRequest::with(['employee.user', 'employee.designation', 'leaveType', 'dates']);

        if (!$this->accessScope->isSuperAdminOrGlobal() || $projectId) {
            $memberIds = $this->accessScope->getTeamMemberEmployeeIdsForLead(null, $projectId);
            if ($this->accessScope->isSuperAdminOrGlobal() && $projectId) {
                $memberIds = \Illuminate\Support\Facades\DB::table('project_assignments')
                    ->where('project_id', $projectId)
                    ->where('is_active', 1)
                    ->pluck('employee_id')
                    ->map(fn($id) => (int) $id)
                    ->all();
            }
            $query->whereIn('employee_id', $memberIds);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $now = \Carbon\Carbon::now('Asia/Kolkata');
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = $request->input('month', (string) $now->month);
        $isCustomRange = $selectedMonth === 'custom' || $request->filled('from') || $request->filled('to');

        $availableYears = LeaveRequest::query()
            ->whereNotNull('start_date')
            ->selectRaw('DISTINCT YEAR(start_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn($y) => (int) $y)
            ->push($now->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($isCustomRange) {
            if ($request->filled('from')) {
                $query->whereDate('end_date', '>=', $request->from);
            }
            if ($request->filled('to')) {
                $query->whereDate('start_date', '<=', $request->to);
            }
        } else {
            $monthNum = max(1, min(12, (int) $selectedMonth));
            $monthStart = \Carbon\Carbon::create($selectedYear, $monthNum, 1, 0, 0, 0, 'Asia/Kolkata')->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $query->whereDate('end_date', '>=', $monthStart->toDateString())
                  ->whereDate('start_date', '<=', $monthEnd->toDateString());
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('employee', function ($eq) use ($search) {
                $eq->where('employee_code', 'like', "%{$search}%")
                   ->orWhereHas('user', function ($uq) use ($search) {
                       $uq->where('name', 'like', "%{$search}%");
                   });
            });
        }

        $requests = $query->orderByDesc('start_date')->paginate($perPage)->appends($request->query());

        $projectsQuery = ProjectM::where('status', 'active')->orderBy('name');
        if (!$this->accessScope->isSuperAdminOrGlobal()) {
            $projectsQuery->whereIn('id', $this->accessScope->getAccessibleProjectIds());
        }
        $projects = $projectsQuery->get();

        return view('project_management.projects.team.leave', compact(
            'requests',
            'projectId',
            'projects',
            'perPage',
            'selectedYear',
            'selectedMonth',
            'isCustomRange',
            'availableYears'
        ));
    }
}
