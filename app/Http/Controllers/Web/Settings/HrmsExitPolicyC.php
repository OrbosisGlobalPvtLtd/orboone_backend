<?php

namespace App\Http\Controllers\Web\Settings;

use App\Http\Controllers\Controller;
use App\Models\HRMS\Employee\HrmsExitPolicyM;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HrmsExitPolicyC extends Controller
{
    public function index()
    {
        $this->authorizeExitPolicyAccess(['hrms_exit_policy.view', 'hrms_exit_policy.manage', 'hrms_exit_policy.update']);

        $policies = HrmsExitPolicyM::query()
            ->orderByDesc('is_active')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        $canManageExitPolicies = $this->userHasAnyPermission(['hrms_exit_policy.manage', 'hrms_exit_policy.update']);

        return view('settings.hrms-exit-policies', compact('policies', 'canManageExitPolicies'));
    }

    public function store(Request $request)
    {
        $this->authorizeExitPolicyAccess(['hrms_exit_policy.manage', 'hrms_exit_policy.update']);

        $data = $this->validated($request);
        $data['created_by_user_id'] = Auth::id();
        $data['updated_by_user_id'] = Auth::id();

        HrmsExitPolicyM::query()->create($data);

        return back()->with('success', 'Exit policy created successfully.');
    }

    public function update(Request $request, HrmsExitPolicyM $policy)
    {
        $this->authorizeExitPolicyAccess(['hrms_exit_policy.manage', 'hrms_exit_policy.update']);

        $data = $this->validated($request);
        $data['updated_by_user_id'] = Auth::id();

        $policy->update($data);

        return back()->with('success', 'Exit policy updated successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'applies_to' => ['required', 'in:all,internship,probation,permanent,contract'],
            'exit_type' => ['nullable', 'in:resignation,termination,retirement,contract_end,mutual_separation,layoff_redundancy,absconding,deceased,other,internship_exit,internship_completed'],
            'notice_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            'fnf_processing_days' => ['required', 'integer', 'min:0', 'max:365'],
            'allow_waiver' => ['nullable', 'boolean'],
            'allow_buyout' => ['nullable', 'boolean'],
            'allow_immediate_exit' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'effective_from' => ['nullable', 'date'],
        ]) + [
            'allow_waiver' => $request->boolean('allow_waiver'),
            'allow_buyout' => $request->boolean('allow_buyout'),
            'allow_immediate_exit' => $request->boolean('allow_immediate_exit'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function authorizeExitPolicyAccess(array $permissions): void
    {
        $user = Auth::user();
        abort_if(! $user, 401);
        abort_if(! $this->userHasAnyPermission($permissions), 403, 'You do not have permission to access exit policies.');
    }

    private function userHasAnyPermission(array $permissions): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        if (! method_exists($user, 'hasPermission')) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}

