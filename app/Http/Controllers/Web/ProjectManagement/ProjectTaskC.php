<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\ProjectManagement\ProjectM;
use App\Models\ProjectManagement\ProjectTaskAttachmentM;
use App\Models\ProjectManagement\ProjectTaskM;
use App\Models\ProjectManagement\ProjectTaskSubtaskM;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use App\Services\ProjectManagement\ProjectTaskService;
use App\Services\HRMS\Team\TeamManagementScopeS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectTaskC extends Controller
{
    use ModuleCrudPage;

    public function __construct(
        private ProjectAccessScopeS $accessScope,
        private ProjectTaskService $taskService
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $accessibleProjectIds = $this->accessScope->getAccessibleProjectIds();
        $ownEmpId = $this->ownEmployeeId();
        $allowedEmpIds = $this->getAllowedTeamEmployeeIds();

        $query = ProjectTaskM::with(['project', 'team', 'milestone', 'assignedEmployee.user'])
            ->withCount(['subtasks', 'comments', 'attachments']);

        if (!$this->isGlobalAdmin()) {
            $query->where(function ($q) use ($accessibleProjectIds, $ownEmpId, $allowedEmpIds) {
                if (!empty($accessibleProjectIds)) {
                    $q->whereIn('project_id', $accessibleProjectIds);
                }
                $q->orWhere(function ($sq) use ($ownEmpId, $allowedEmpIds) {
                    $sq->whereNull('project_id')->where(function ($inner) use ($ownEmpId, $allowedEmpIds) {
                        $inner->where('created_by', Auth::id());
                        if ($ownEmpId) {
                            $inner->orWhere('assigned_employee_id', $ownEmpId);
                        }
                        if (!empty($allowedEmpIds)) {
                            $inner->orWhereIn('assigned_employee_id', $allowedEmpIds);
                        }
                    });
                });
            });
        }

        if ($request->filled('project_id')) {
            if ($request->project_id === 'standalone') {
                $query->whereNull('project_id');
            } else {
                $query->where('project_id', (int) $request->project_id);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->boolean('my_tasks') && $ownEmpId) {
            $query->where('assigned_employee_id', $ownEmpId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('task_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tasks = $query->orderByDesc('id')->paginate(20)->appends($request->query());

        $employees = $this->getScopedEmployeeOptions();

        $projectsQuery = ProjectM::where('status', 'active')->orderBy('name');
        if (!$this->isGlobalAdmin()) {
            $projectsQuery->whereIn('id', $accessibleProjectIds);
        }
        $projects = $projectsQuery->get();

        return view('project_management.projects.tasks.index', compact('tasks', 'employees', 'projects'));
    }

    public function board(Request $request)
    {
        $accessibleProjectIds = $this->accessScope->getAccessibleProjectIds();
        $ownEmpId = $this->ownEmployeeId();
        $allowedEmpIds = $this->getAllowedTeamEmployeeIds();

        $query = ProjectTaskM::with(['project', 'milestone', 'assignedEmployee.user'])
            ->withCount(['subtasks', 'comments', 'attachments'])
            ->where('status', '!=', 'cancelled');

        if (!$this->isGlobalAdmin()) {
            $query->where(function ($q) use ($accessibleProjectIds, $ownEmpId, $allowedEmpIds) {
                if (!empty($accessibleProjectIds)) {
                    $q->whereIn('project_id', $accessibleProjectIds);
                }
                $q->orWhere(function ($sq) use ($ownEmpId, $allowedEmpIds) {
                    $sq->whereNull('project_id')->where(function ($inner) use ($ownEmpId, $allowedEmpIds) {
                        $inner->where('created_by', Auth::id());
                        if ($ownEmpId) {
                            $inner->orWhere('assigned_employee_id', $ownEmpId);
                        }
                        if (!empty($allowedEmpIds)) {
                            $inner->orWhereIn('assigned_employee_id', $allowedEmpIds);
                        }
                    });
                });
            });
        }

        if ($request->filled('project_id')) {
            if ($request->project_id === 'standalone') {
                $query->whereNull('project_id');
            } else {
                $query->where('project_id', (int) $request->project_id);
            }
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->boolean('my_tasks') && $ownEmpId) {
            $query->where('assigned_employee_id', $ownEmpId);
        }

        $allTasks = $query->orderBy('board_order')->orderByDesc('id')->limit(250)->get();

        $columns = [
            'todo' => ['label' => 'To Do', 'color' => '#64748B', 'tasks' => $allTasks->where('status', 'todo')->values()],
            'in_progress' => ['label' => 'In Progress', 'color' => '#2563EB', 'tasks' => $allTasks->where('status', 'in_progress')->values()],
            'in_review' => ['label' => 'In Review', 'color' => '#7C3AED', 'tasks' => $allTasks->where('status', 'in_review')->values()],
            'blocked' => ['label' => 'Blocked', 'color' => '#DC2626', 'tasks' => $allTasks->where('status', 'blocked')->values()],
            'completed' => ['label' => 'Completed', 'color' => '#059669', 'tasks' => $allTasks->where('status', 'completed')->values()],
        ];

        $projectsQuery = ProjectM::whereIn('status', ['planning', 'active', 'on_hold'])->orderBy('name');
        if (!$this->isGlobalAdmin()) {
            $projectsQuery->whereIn('id', $accessibleProjectIds);
        }
        $projects = $projectsQuery->get();
        $employees = $this->getScopedEmployeeOptions();

        return view('project_management.projects.tasks.board', compact('columns', 'projects', 'employees'));
    }

    public function moveBoard(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        if (!$this->canAccessTask($task)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access to task.'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:todo,in_progress,in_review,blocked,completed',
        ]);

        $nextProgress = $task->progress_percentage;
        if ($validated['status'] === 'completed') {
            $nextProgress = 100;
        } elseif ($validated['status'] === 'in_review' && $nextProgress < 80) {
            $nextProgress = 80;
        } elseif ($validated['status'] === 'in_progress' && $nextProgress === 0) {
            $nextProgress = 25;
        } elseif ($validated['status'] === 'todo') {
            $nextProgress = 0;
        }

        $updated = $this->taskService->updateStatus($task, $validated['status'], (int) $nextProgress);

        return response()->json([
            'success' => true,
            'message' => 'Task moved successfully.',
            'data' => [
                'id' => $updated->id,
                'status' => $updated->status,
                'progress_percentage' => $updated->progress_percentage,
            ],
        ]);
    }

    public function show(int $id)
    {
        $task = ProjectTaskM::with([
            'project.milestones',
            'team',
            'milestone',
            'assignedEmployee.user',
            'creator',
            'subtasks.completedByUser',
            'comments.user',
            'attachments.uploader',
            'activities.user',
            'workLogs.employee.user',
        ])->findOrFail($id);

        abort_unless($this->canAccessTask($task), 403);

        $employees = $this->getScopedEmployeeOptions();
        $accessibleProjectIds = $this->accessScope->getAccessibleProjectIds();
        $projectsQuery = ProjectM::whereIn('status', ['planning', 'active', 'on_hold'])->orderBy('name');
        if (!$this->isGlobalAdmin()) {
            $projectsQuery->whereIn('id', $accessibleProjectIds);
        }
        $projects = $projectsQuery->get();

        $loggedMinutes = (int) $task->workLogs->sum('duration_minutes');

        return view('project_management.projects.tasks.show', compact('task', 'employees', 'projects', 'loggedMinutes'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTaskPayload($request);

        if (!empty($validated['project_id'])) {
            abort_unless($this->accessScope->canAccessProject((int) $validated['project_id']), 403);
        }

        if (!$this->isGlobalAdmin() && !empty($validated['assigned_employee_id'])) {
            $allowedEmpIds = $this->getAllowedTeamEmployeeIds();
            abort_unless(in_array((int) $validated['assigned_employee_id'], $allowedEmpIds, true), 403);
        }

        $request->validate([
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:5120',
        ]);

        $task = $this->taskService->createTask($validated);

        foreach ($request->file('attachments', []) as $file) {
            if ($file && $file->isValid()) {
                $this->taskService->addAttachment($task, $file);
            }
        }

        return redirect()->route('projects.tasks.show', $task->id)->with('success', 'Task created successfully.');
    }

    public function update(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canAccessTask($task), 403);

        $validated = $this->validateTaskPayload($request);

        if (!empty($validated['project_id'])) {
            abort_unless($this->accessScope->canAccessProject((int) $validated['project_id']), 403);
        }

        if (!$this->isGlobalAdmin() && !empty($validated['assigned_employee_id'])) {
            $allowedEmpIds = $this->getAllowedTeamEmployeeIds();
            abort_unless(in_array((int) $validated['assigned_employee_id'], $allowedEmpIds, true), 403);
        }

        $this->taskService->updateTask($task, $validated);

        return back()->with('success', 'Task updated successfully.');
    }

    public function destroy(int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canManageTask($task), 403);

        $this->taskService->deleteTask($task);

        return redirect()->route('projects.tasks.index')->with('success', 'Task archived successfully.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canAccessTask($task), 403);

        $validated = $request->validate([
            'status' => 'required|in:todo,in_progress,in_review,blocked,completed,cancelled',
            'progress_percentage' => 'required|integer|min:0|max:100',
        ]);

        $this->taskService->updateStatus($task, $validated['status'], (int) $validated['progress_percentage']);

        return back()->with('success', 'Task status updated successfully.');
    }

    public function addComment(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canAccessTask($task), 403);

        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $this->taskService->addComment($task, $validated['body']);

        return back()->with('success', 'Comment posted.');
    }

    public function addSubtask(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canAccessTask($task), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $this->taskService->addSubtask($task, $validated['title']);

        return back()->with('success', 'Subtask added.');
    }

    public function toggleSubtask(int $subtaskId)
    {
        $subtask = ProjectTaskSubtaskM::with('task')->findOrFail($subtaskId);
        abort_unless($subtask->task && $this->canAccessTask($subtask->task), 403);

        $this->taskService->toggleSubtask($subtask);

        return back()->with('success', 'Subtask updated.');
    }

    public function destroySubtask(int $subtaskId)
    {
        $subtask = ProjectTaskSubtaskM::with('task')->findOrFail($subtaskId);
        abort_unless($subtask->task && $this->canAccessTask($subtask->task), 403);

        $subtask->delete();

        return back()->with('success', 'Subtask removed.');
    }

    public function addAttachment(Request $request, int $id)
    {
        $task = ProjectTaskM::findOrFail($id);
        abort_unless($this->canAccessTask($task), 403);

        $request->validate([
            'attachment' => 'required|file|max:5120',
        ]);

        $this->taskService->addAttachment($task, $request->file('attachment'));

        return back()->with('success', 'File attached successfully.');
    }

    public function downloadAttachment(int $attachmentId)
    {
        $attachment = ProjectTaskAttachmentM::with('task')->findOrFail($attachmentId);
        abort_unless($attachment->task && $this->canAccessTask($attachment->task), 403);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('private');
        abort_unless($disk->exists($attachment->storage_path), 404);

        return $disk->download($attachment->storage_path, $attachment->original_name);
    }

    private function validateTaskPayload(Request $request): array
    {
        return $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'project_team_id' => 'nullable|exists:project_teams,id',
            'milestone_id' => 'nullable|exists:project_milestones,id',
            'assigned_employee_id' => 'nullable|exists:employees_new,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'task_type' => 'nullable|string|max:50',
            'priority' => 'required|in:low,medium,high,urgent',
            'status' => 'required|in:todo,in_progress,in_review,blocked,completed,cancelled',
            'progress_percentage' => 'required|integer|min:0|max:100',
            'estimated_hours' => 'nullable|numeric|min:0|max:9999',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
        ]);
    }

    private function canAccessTask(ProjectTaskM $task): bool
    {
        if ($this->isGlobalAdmin()) {
            return true;
        }

        if ($task->project_id) {
            return $this->accessScope->canAccessProject((int) $task->project_id);
        }

        $ownEmpId = $this->ownEmployeeId();
        if ((int) $task->created_by === (int) Auth::id()) {
            return true;
        }
        if ($ownEmpId && (int) $task->assigned_employee_id === (int) $ownEmpId) {
            return true;
        }

        return $task->assigned_employee_id
            && in_array((int) $task->assigned_employee_id, $this->getAllowedTeamEmployeeIds(), true);
    }

    private function canManageTask(ProjectTaskM $task): bool
    {
        if ($this->isGlobalAdmin() || (int) $task->created_by === (int) Auth::id()) {
            return true;
        }

        return $task->project_id
            ? $this->accessScope->canManageProject((int) $task->project_id)
            : false;
    }

    private function isGlobalAdmin(): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        return $this->accessScope->isSuperAdminOrGlobal()
            || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin', 'hr_admin']))
            || in_array(($user->system_role_id ?? 0), [1, 2, 3], true);
    }

    private function getAllowedTeamEmployeeIds(): array
    {
        $teamScope = app(TeamManagementScopeS::class);
        $teamEmpIds = $teamScope->getTeamEmployeeIds();
        $ownEmpId = $this->ownEmployeeId();
        if ($ownEmpId) {
            $teamEmpIds[] = (int) $ownEmpId;
        }
        return array_values(array_unique(array_filter($teamEmpIds)));
    }

    private function getScopedEmployeeOptions()
    {
        if ($this->isGlobalAdmin()) {
            return $this->employeeOptions();
        }

        $allowedEmpIds = $this->getAllowedTeamEmployeeIds();

        return DB::table('employees_new')
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->whereIn('employees_new.id', $allowedEmpIds)
            ->select(
                'employees_new.id',
                'employees_new.employee_code',
                DB::raw("COALESCE(users.name, employees_new.employee_code, 'N/A') as display_name")
            )
            ->orderByRaw("COALESCE(users.name, employees_new.employee_code)")
            ->get();
    }
}
