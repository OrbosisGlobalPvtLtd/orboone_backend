<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\ProjectManagement\ProjectDocumentM;
use App\Models\ProjectManagement\ProjectM;
use App\Models\ProjectManagement\ProjectTaskM;
use App\Services\LeadManagement\LeadAccessScopeService;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use App\Services\ProjectManagement\ProjectManagementS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectC extends Controller
{
    use ModuleCrudPage;

    public function __construct(
        private ProjectManagementS $projectService,
        private ProjectAccessScopeS $accessScope,
        private LeadAccessScopeService $leadScope
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $accessibleProjectIds = $this->accessScope->getAccessibleProjectIds();

        abort_unless(
            $this->userHasPermission('projects.view_all')
            || $this->userHasPermission('projects.my_projects.view')
            || $this->userHasPermission('projects.delivery_head.view')
            || $this->userHasPermission('projects.team_lead.view')
            || $this->accessScope->isProjectManagerOrLead()
            || !empty($accessibleProjectIds),
            403
        );

        $query = ProjectM::with(['deliveryHead.user', 'activeTeams.teamLead.user', 'activeAssignments']);

        if (!$this->accessScope->isSuperAdminOrGlobal()) {
            $query->whereIn('id', $accessibleProjectIds);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('project_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%");
            });
        }

        $projects = $query->orderByDesc('id')->paginate(15)->appends($request->query());
        $employees = $this->employeeOptions();
        $nextProjectCode = $this->projectService->generateProjectCode();

        return view('project_management.projects.index', compact('projects', 'employees', 'nextProjectCode'));
    }

    public function store(Request $request)
    {
        abort_unless(
            $this->userHasPermission('projects.create') 
            || $this->canViewAll('projects.manage') 
            || $this->accessScope->isProjectManagerOrLead(), 
            403
        );

        $validated = $request->validate([
            'project_code' => 'nullable|string|max:50',
            'name' => 'required|string|max:191',
            'client_name' => 'nullable|string|max:191',
            'delivery_head_employee_id' => 'nullable',
            'delivery_head_name' => 'nullable|string|max:191',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:planning,active,on_hold,completed,archived',
            'description' => 'nullable|string',
            'document_category' => 'nullable|in:general,sow,srs,design,contract,other',
            'documents' => 'nullable|array',
            'documents.*' => 'file|max:5120',
        ]);

        $validated['project_code'] = $this->projectService->generateProjectCode();

        $validated = array_merge($validated, $this->resolveDeliveryHeadInputs($request));

        $project = $this->projectService->createProject($validated);

        $category = $request->input('document_category', 'general');
        foreach ($request->file('documents', []) as $file) {
            if ($file && $file->isValid()) {
                $this->projectService->addDocument($project->id, $file, $category);
            }
        }

        return redirect()->route('projects.show', $project->id)->with('success', 'Project created successfully.');
    }

    public function show(int $id)
    {
        abort_unless($this->accessScope->canAccessProject((int) $id), 403);

        $project = ProjectM::with([
            'sourceLead:id,lead_code,owner_employee_id',
            'deliveryHead.user',
            'teams.teamLead.user',
            'teams.activeAssignments.employee.user',
            'activeAssignments.employee.user',
            'activeAssignments.employee.designation',
            'milestones.tasks',
            'documents.uploader',
            'tasks.assignedEmployee.user'
        ])->findOrFail($id);

        $hierarchy = $this->projectService->getProjectHierarchy((int) $id);
        $employees = $this->employeeOptions();
        $taskStats = [
            'total' => $project->tasks->where('status', '!=', 'cancelled')->count(),
            'completed' => $project->tasks->where('status', 'completed')->count(),
            'in_progress' => $project->tasks->where('status', 'in_progress')->count(),
            'blocked' => $project->tasks->where('status', 'blocked')->count(),
            'todo' => $project->tasks->where('status', 'todo')->count(),
            'progress_percentage' => $project->progress_percentage,
        ];

        $assignedEmployeeIds = $project->activeAssignments->pluck('employee_id')->all();

        $technicalSupervisors = DB::table('technical_lead_assignments')
            ->join('employees_new as tl', 'tl.id', '=', 'technical_lead_assignments.technical_lead_employee_id')
            ->join('employees_new as dev', 'dev.id', '=', 'technical_lead_assignments.employee_id')
            ->leftJoin('users as tlu', 'tlu.id', '=', 'tl.user_id')
            ->leftJoin('users as devu', 'devu.id', '=', 'dev.user_id')
            ->leftJoin('designations', 'designations.id', '=', 'tl.designation_id')
            ->whereIn('technical_lead_assignments.employee_id', $assignedEmployeeIds)
            ->where('technical_lead_assignments.is_active', 1)
            ->select(
                'tl.id as tl_id',
                DB::raw('COALESCE(tlu.name, tl.employee_code) as tl_name'),
                'tl.employee_code as tl_code',
                'designations.name as designation_name',
                DB::raw('COALESCE(devu.name, dev.employee_code) as dev_name')
            )
            ->get()
            ->groupBy('tl_id');

        $canManageProject = $this->accessScope->canManageProject((int) $id);
        $canViewSourceLead = $project->sourceLead
            ? $this->leadScope->canViewLead($project->sourceLead)
            : false;

        return view('project_management.projects.show', compact('project', 'hierarchy', 'employees', 'taskStats', 'technicalSupervisors', 'canManageProject', 'canViewSourceLead'));
    }

    public function update(Request $request, int $id)
    {
        abort_unless(
            $this->accessScope->canManageProject((int) $id)
            || $this->userHasPermission('projects.update')
            || $this->canViewAll('projects.manage'),
            403
        );

        $project = ProjectM::findOrFail($id);

        $validated = $request->validate([
            'project_code' => "required|string|max:50|unique:projects,project_code,{$id}",
            'name' => 'required|string|max:191',
            'client_name' => 'nullable|string|max:191',
            'delivery_head_employee_id' => 'nullable',
            'delivery_head_name' => 'nullable|string|max:191',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:planning,active,on_hold,completed,archived',
            'description' => 'nullable|string',
            'document_category' => 'nullable|in:general,sow,srs,design,contract,other',
            'documents' => 'nullable|array',
            'documents.*' => 'file|max:5120',
        ]);

        $validated['project_code'] = $project->project_code;
        $validated = array_merge($validated, $this->resolveDeliveryHeadInputs($request), [
            'updated_by' => Auth::id(),
        ]);

        $this->projectService->updateProject($project, $validated);

        return back()->with('success', 'Project details updated successfully.');
    }

    /**
     * Resolve delivery head employee ID or custom external name from request.
     */
    private function resolveDeliveryHeadInputs(Request $request): array
    {
        $empId = $request->input('delivery_head_employee_id');
        $customName = trim((string) $request->input('delivery_head_name', ''));

        if ($empId === 'custom' || ($customName !== '' && empty($empId))) {
            return [
                'delivery_head_employee_id' => null,
                'delivery_head_name' => $customName !== '' ? $customName : null,
            ];
        }

        if (is_numeric($empId) && EmployeeM::where('id', (int) $empId)->exists()) {
            return [
                'delivery_head_employee_id' => (int) $empId,
                'delivery_head_name' => null,
            ];
        }

        return [
            'delivery_head_employee_id' => null,
            'delivery_head_name' => null,
        ];
    }

    public function hierarchy(int $id)
    {
        abort_unless($this->accessScope->canAccessProject((int) $id), 403);

        $hierarchy = $this->projectService->getProjectHierarchy((int) $id);
        $project = ProjectM::findOrFail($id);

        return view('project_management.projects.hierarchy', compact('project', 'hierarchy'));
    }

    public function myProjects()
    {
        $employeeId = $this->ownEmployeeId();
        abort_if(!$employeeId, 403);

        $projectIds = $this->accessScope->getEmployeeProjectIds($employeeId);
        $projects = ProjectM::with([
            'deliveryHead.user',
            'teams.teamLead.user',
            'teams.activeAssignments.employee.user',
            'activeAssignments.employee.user',
            'activeAssignments.employee.designation'
        ])
        ->whereIn('id', $projectIds)
        ->get();

        return view('project_management.projects.my-projects', compact('projects'));
    }

    public function uploadDocument(Request $request, int $id)
    {
        abort_unless($this->accessScope->canManageProject((int) $id), 403);

        $project = ProjectM::findOrFail($id);

        $request->validate([
            'category' => 'nullable|in:general,sow,srs,design,contract,other',
            'documents' => 'required|array|min:1',
            'documents.*' => 'required|file|max:5120',
        ]);

        $category = $request->input('category', 'general');
        $count = 0;
        foreach ($request->file('documents', []) as $file) {
            if ($file && $file->isValid()) {
                $this->projectService->addDocument($project->id, $file, $category);
                $count++;
            }
        }

        return back()->with('success', "{$count} document(s) uploaded successfully.");
    }

    public function downloadDocument(int $docId)
    {
        $doc = ProjectDocumentM::findOrFail($docId);
        abort_unless($this->accessScope->canAccessProject((int) $doc->project_id), 403);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('private');
        abort_unless($disk->exists($doc->storage_path), 404);

        return $disk->download($doc->storage_path, $doc->original_name);
    }

    public function destroyDocument(int $docId)
    {
        $doc = ProjectDocumentM::findOrFail($docId);
        abort_unless($this->accessScope->canManageProject((int) $doc->project_id), 403);

        $this->projectService->deleteDocument($doc);

        return back()->with('success', 'Document removed successfully.');
    }
}
