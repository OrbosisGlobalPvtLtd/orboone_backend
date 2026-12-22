<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Models\ProjectManagement\ProjectMilestoneM;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectMilestoneC extends Controller
{
    public function __construct(private ProjectAccessScopeS $accessScope)
    {
        $this->middleware('auth');
    }

    public function store(Request $request, $projectId)
    {
        abort_unless($this->accessScope->canManageProject((int) $projectId), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'type' => 'required|in:milestone,sprint',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:planned,active,completed,delayed',
            'weightage' => 'nullable|integer|min:1|max:100',
        ]);

        $maxOrder = (int) ProjectMilestoneM::where('project_id', $projectId)->max('sort_order');

        ProjectMilestoneM::create(array_merge($validated, [
            'project_id' => (int) $projectId,
            'weightage' => $validated['weightage'] ?? 1,
            'sort_order' => $maxOrder + 1,
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
            'created_by' => Auth::id(),
        ]));

        return back()->with('success', 'Milestone created successfully.');
    }

    public function update(Request $request, $id)
    {
        $milestone = ProjectMilestoneM::findOrFail($id);
        abort_unless($this->accessScope->canManageProject((int) $milestone->project_id), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'type' => 'required|in:milestone,sprint',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:planned,active,completed,delayed',
            'weightage' => 'nullable|integer|min:1|max:100',
        ]);

        $milestone->update(array_merge($validated, [
            'weightage' => $validated['weightage'] ?? $milestone->weightage,
            'completed_at' => $validated['status'] === 'completed' ? ($milestone->completed_at ?? now()) : null,
            'updated_by' => Auth::id(),
        ]));

        return back()->with('success', 'Milestone updated successfully.');
    }

    public function destroy($id)
    {
        $milestone = ProjectMilestoneM::findOrFail($id);
        abort_unless($this->accessScope->canManageProject((int) $milestone->project_id), 403);

        $milestone->delete();

        return back()->with('success', 'Milestone deleted successfully.');
    }
}

