<?php

namespace App\Http\Controllers\Web\ProjectManagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Models\ProjectManagement\ProjectTeamM;
use App\Services\ProjectManagement\ProjectManagementS;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Illuminate\Http\Request;

class ProjectTeamC extends Controller
{
    use ModuleCrudPage;

    public function __construct(
        private ProjectManagementS $projectService,
        private ProjectAccessScopeS $accessScope
    ) {
        $this->middleware('auth');
    }

    public function store(Request $request, $projectId)
    {
        abort_unless($this->accessScope->canManageProject((int) $projectId), 403);

        $validated = $request->validate([
            'team_name' => 'required|string|max:100',
            'team_lead_employee_id' => 'nullable|exists:employees_new,id',
            'description' => 'nullable|string',
        ]);

        $this->projectService->createTeam([
            'project_id' => $projectId,
            'team_name' => $validated['team_name'],
            'team_lead_employee_id' => $validated['team_lead_employee_id'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Project team created successfully.');
    }

    public function update(Request $request, $id)
    {
        $team = ProjectTeamM::findOrFail($id);
        abort_unless($this->accessScope->canManageProject((int) $team->project_id), 403);

        $validated = $request->validate([
            'team_name' => 'required|string|max:100',
            'team_lead_employee_id' => 'nullable|exists:employees_new,id',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $newLeadId = !empty($validated['team_lead_employee_id']) ? (int) $validated['team_lead_employee_id'] : null;
        if ($newLeadId && $newLeadId !== (int) $team->team_lead_employee_id) {
            $this->projectService->reassignTeamLead($team->id, $newLeadId);
        } elseif (!$newLeadId && $team->team_lead_employee_id) {
            \App\Models\ProjectManagement\ProjectAssignmentM::where('project_team_id', $team->id)
                ->where('employee_id', $team->team_lead_employee_id)
                ->where('project_role', 'team_lead')
                ->where('is_active', 1)
                ->update(['is_active' => 0, 'relieved_at' => now()]);
        }

        $team->update([
            'team_name' => trim($validated['team_name']),
            'team_lead_employee_id' => $newLeadId,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $team->is_active,
        ]);

        return back()->with('success', 'Project team updated successfully.');
    }
}
