<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\HRMS\Attendance\AttendanceWorkLogM as WorkLog;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Illuminate\Http\Request;
use App\Models\ProjectManagement\ProjectM;

class ProjectTeamWorkReportC extends Controller
{
    use ModuleCrudPage;

    public function __construct(private ProjectAccessScopeS $accessScope)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_unless(
            $this->userHasPermission('projects.team_work_reports.view')
            || $this->userHasPermission('attendance.work_reports.view_all')
            || $this->userHasPermission('projects.team_lead.view')
            || $this->userHasPermission('projects.delivery_head.view')
            || $this->accessScope->isProjectManagerOrLead(),
            403
        );

        $projectId = $request->filled('project_id') ? (int) $request->project_id : null;
        $perPage = in_array((int) $request->input('per_page', 25), [10, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $query = WorkLog::with([
            'user',
            'employee.department',
            'employee.designation',
            'attendance',
        ]);

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        if (!$this->accessScope->isSuperAdminOrGlobal()) {
            $memberIds = $this->accessScope->getTeamMemberEmployeeIdsForLead(null, $projectId);
            $query->whereIn('employee_id', $memberIds);
        }

        $now = \Carbon\Carbon::now('Asia/Kolkata');
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = $request->input('month', (string) $now->month);
        $isCustomRange = $selectedMonth === 'custom' || $request->filled('from') || $request->filled('to');
        if ($isCustomRange && !$request->filled('month')) {
            $selectedMonth = 'custom';
        }

        if ($isCustomRange) {
            if ($request->filled('from')) {
                $query->whereDate('work_date', '>=', $request->from);
            }
            if ($request->filled('to')) {
                $query->whereDate('work_date', '<=', $request->to);
            }
        } else {
            $monthNum = max(1, min(12, (int) $selectedMonth));
            $query->whereYear('work_date', $selectedYear)
                  ->whereMonth('work_date', $monthNum);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('work_summary', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('employee_code', 'like', "%{$search}%")
                         ->orWhereHas('user', function ($uq) use ($search) {
                             $uq->where('name', 'like', "%{$search}%");
                         });
                  });
            });
        }

        $workLogs = $query->orderByDesc('work_date')->orderByDesc('id')->paginate($perPage)->appends($request->query());

        $projectsQuery = ProjectM::where('status', 'active')->orderBy('name');
        if (!$this->accessScope->isSuperAdminOrGlobal()) {
            $projectsQuery->whereIn('id', $this->accessScope->getAccessibleProjectIds());
        }
        $projects = $projectsQuery->get();

        $availableYears = WorkLog::query()
            ->whereNotNull('work_date')
            ->selectRaw('DISTINCT YEAR(work_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn($y) => (int) $y)
            ->push($now->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('project_management.projects.team.work-reports', compact(
            'workLogs',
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
