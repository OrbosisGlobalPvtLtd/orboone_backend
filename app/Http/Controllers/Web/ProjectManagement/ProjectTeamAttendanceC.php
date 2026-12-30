<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\HRMS\Attendance\AttendanceM as Attendance;
use App\Models\ProjectManagement\ProjectM;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectTeamAttendanceC extends Controller
{
    use ModuleCrudPage;

    public function __construct(private ProjectAccessScopeS $accessScope)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_unless(
            $this->userHasPermission('projects.team_attendance.view')
            || $this->userHasPermission('attendance.records.view_all')
            || $this->userHasPermission('projects.team_lead.view')
            || $this->userHasPermission('projects.delivery_head.view'),
            403
        );

        $now = Carbon::now('Asia/Kolkata');
        $date = $request->input('date', $now->toDateString());
        $projectId = $request->filled('project_id') ? (int) $request->project_id : null;
        $perPage = in_array((int) $request->input('per_page', 25), [10, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $query = Attendance::with(['employee.user', 'employee.designation', 'attendanceType'])
            ->whereDate('attendance_date', $date);

        $query = $this->accessScope->scopeAttendanceQuery($query, $projectId, $date, $date);

        if ($request->filled('work_mode')) {
            $query->where('work_mode', $request->work_mode);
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

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($query->orderBy('id', 'desc')->get(), $date);
        }

        $attendances = $query->orderBy('id', 'desc')->paginate($perPage)->appends($request->query());

        $projectsQuery = ProjectM::where('status', 'active')->orderBy('name');
        if (!$this->accessScope->isSuperAdminOrGlobal()) {
            $projectsQuery->whereIn('id', $this->accessScope->getAccessibleProjectIds());
        }
        $projects = $projectsQuery->get();

        return view('project_management.projects.team.attendance', compact('attendances', 'date', 'projectId', 'projects', 'perPage'));
    }

    private function exportCsv($rows, string $date): StreamedResponse
    {
        $filename = 'team_attendance_' . $date . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['S.No.', 'Date', 'Employee Code', 'Employee Name', 'Designation', 'Status', 'Work Mode', 'Punch In', 'Punch Out', 'Total Hours']);

            foreach ($rows as $idx => $att) {
                fputcsv($out, [
                    $idx + 1,
                    $att->attendance_date ? $att->attendance_date->format('d M Y') : '',
                    optional($att->employee)->employee_code ?? '',
                    optional($att->employee)->display_name ?? '',
                    optional(optional($att->employee)->designation)->name ?? 'Team Member',
                    $att->status_name ?? '',
                    strtoupper($att->work_mode ?? 'wfo'),
                    $att->punch_in_time ? $att->punch_in_time->format('h:i A') : '-',
                    $att->punch_out_time ? $att->punch_out_time->format('h:i A') : '-',
                    $att->duration ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
