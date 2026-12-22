<?php

namespace App\Services\LeadManagement;

use App\Models\Core\UserM;
use App\Models\LeadManagement\Lead;
use App\Services\HRMS\Team\TeamManagementScopeS;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeadAccessScopeService
{
    public function __construct(private TeamManagementScopeS $teamScope)
    {
    }

    public function resolveUser(?UserM $user = null): ?UserM
    {
        return $user ?? Auth::user();
    }

    public function getOwnEmployeeId(?UserM $user = null): ?int
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return null;
        }

        $empId = DB::table('employees_new')->where('user_id', $user->id)->value('id');

        return $empId ? (int) $empId : null;
    }

    public function getTeamEmployeeIds(?UserM $user = null): array
    {
        $ownEmpId = $this->getOwnEmployeeId($user);
        if (! $ownEmpId) {
            return [];
        }

        $teamIds = $this->teamScope->getTeamEmployeeIds($ownEmpId);
        $teamIds[] = $ownEmpId;

        return array_values(array_unique(array_map('intval', $teamIds)));
    }

    public function isSuperAdmin(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    /**
     * Global read/view scope (purely permission-driven via leads.view_all or platform Super Admin).
     * Never grants write/action permissions by itself.
     */
    public function isGlobalViewScope(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return false;
        }

        return $this->isSuperAdmin($user)
            || (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_all'));
    }

    public function scopeLeadsQuery(Builder $query, ?UserM $user = null): Builder
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->isGlobalViewScope($user)) {
            return $query;
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_team')) {
            $teamIds = $this->getTeamEmployeeIds($user);
            if (! empty($teamIds)) {
                return $query->whereIn('owner_employee_id', $teamIds);
            }
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_own')) {
            $ownId = $this->getOwnEmployeeId($user);
            if ($ownId) {
                return $query->where('owner_employee_id', $ownId);
            }
        }

        return $query->whereRaw('1 = 0');
    }

    public function canViewLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return false;
        }

        if ($this->isGlobalViewScope($user)) {
            return true;
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_team')) {
            return in_array((int) $lead->owner_employee_id, $this->getTeamEmployeeIds($user), true);
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_own')) {
            $ownId = $this->getOwnEmployeeId($user);

            return $ownId !== null && (int) $lead->owner_employee_id === $ownId;
        }

        return false;
    }

    /**
     * Record-level scope boundary for mutations (purely permission-driven).
     */
    public function isWithinActionScope(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user || ! $this->canViewLead($lead, $user)) {
            return false;
        }

        if ($this->isSuperAdmin($user) || (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_all'))) {
            return true;
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.view_team')) {
            return in_array((int) $lead->owner_employee_id, $this->getTeamEmployeeIds($user), true);
        }

        $ownId = $this->getOwnEmployeeId($user);

        return $ownId !== null && (int) $lead->owner_employee_id === $ownId;
    }

    public function canViewAnyLeads(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return false;
        }

        return $this->isGlobalViewScope($user)
            || (method_exists($user, 'hasPermission') && (
                $user->hasPermission('leads.view_team')
                || $user->hasPermission('leads.view_own')
            ));
    }

    public function canCreateLead(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user || (int) ($user->is_active ?? 1) !== 1) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (! method_exists($user, 'hasPermission') || ! $user->hasPermission('leads.create')) {
            return false;
        }

        $employee = DB::table('employees_new')
            ->select(['employment_status', 'is_active'])
            ->where('user_id', $user->id)
            ->first();

        if (! $employee) {
            return false;
        }

        return strtolower((string) ($employee->employment_status ?? '')) === 'active'
            && (int) ($employee->is_active ?? 1) === 1;
    }

    public function canOverrideDuplicate(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.create')
            && $user->hasPermission('leads.duplicate_override');
    }

    public function canOverrideDuplicateForEdit(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->canEditLead($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.duplicate_override');
    }

    public function canEditLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user || ! $this->isWithinActionScope($lead, $user)) {
            return false;
        }

        if (method_exists($user, 'hasPermission') && $user->hasPermission('leads.edit_all')) {
            return true;
        }

        $ownId = $this->getOwnEmployeeId($user);

        return method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.edit_own')
            && $ownId !== null
            && (int) $lead->owner_employee_id === $ownId;
    }

    public function canAssignLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.assign');
    }

    public function canChangeStage(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.stage_change');
    }

    public function canManageActivities(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.activity.manage');
    }

    public function canManageFollowUps(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.followup.manage');
    }

    public function canCloseLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.close');
    }

    public function canReopenLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.reopen');
    }

    public function canArchiveLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        return $user
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.archive');
    }

    public function canConvertLead(Lead $lead, ?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);

        if (! $user || (int) ($user->is_active ?? 1) !== 1) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $activeEmployee = DB::table('employees_new')
            ->where('user_id', $user->id)
            ->where('employment_status', 'active')
            ->where(function ($query) {
                $query->whereNull('is_active')->orWhere('is_active', 1);
            })
            ->exists();

        return $activeEmployee
            && $this->isWithinActionScope($lead, $user)
            && method_exists($user, 'hasPermission')
            && $user->hasPermission('leads.convert_project');
    }

    public function activeEligibleEmployeesQuery()
    {
        $today = \Carbon\Carbon::now(config('app.timezone', 'Asia/Kolkata'))->toDateString();

        return DB::table('employees_new')
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->join('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
            ->where('employees_new.employment_status', 'active')
            ->where(function ($query) {
                $query->whereNull('employees_new.is_active')->orWhere('employees_new.is_active', 1);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('employees_new.relieving_date')->orWhere('employees_new.relieving_date', '>', $today);
            })
            ->where(function ($query) {
                $query->whereNull('users.is_active')->orWhere('users.is_active', 1);
            })
            ->where('employee_profiles.is_profile_completed', 1)
            ->where(function ($query) {
                $query->whereNull('employee_profiles.profile_status')
                    ->orWhere('employee_profiles.profile_status', 'approved');
            })
            ->select([
                'employees_new.id',
                'employees_new.employee_code',
                DB::raw("COALESCE(users.name, employees_new.employee_code, 'N/A') as display_name"),
            ]);
    }

    public function canExportLeads(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user || ! method_exists($user, 'hasPermission') || ! $user->hasPermission('leads.export')) {
            return false;
        }

        return $this->canViewAnyLeads($user);
    }

    public function canViewReports(?UserM $user = null): bool
    {
        $user = $this->resolveUser($user);
        if (! $user || ! method_exists($user, 'hasPermission') || ! $user->hasPermission('leads.reports.view')) {
            return false;
        }

        return $this->canViewAnyLeads($user);
    }

    /**
     * Null means unrestricted (any active employee); array means restricted to those employee IDs.
     */
    public function getAssignableOwnerEmployeeIds(?UserM $user = null): ?array
    {
        $user = $this->resolveUser($user);
        if (! $user) {
            return [];
        }

        if ($this->isSuperAdmin($user)) {
            return null;
        }

        $canAssign = method_exists($user, 'hasPermission') && $user->hasPermission('leads.assign');
        if ($canAssign) {
            if ($user->hasPermission('leads.view_all')) {
                return null;
            }
            if ($user->hasPermission('leads.view_team')) {
                return $this->getTeamEmployeeIds($user);
            }
        }

        $ownId = $this->getOwnEmployeeId($user);

        return $ownId ? [$ownId] : [];
    }

    public function canAssignToOwnerEmployee(int $ownerEmployeeId, ?UserM $user = null): bool
    {
        $today = \Carbon\Carbon::now(config('app.timezone', 'Asia/Kolkata'))->toDateString();

        $isActiveEmployee = DB::table('employees_new')
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->join('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
            ->where('employees_new.id', $ownerEmployeeId)
            ->where('employees_new.employment_status', 'active')
            ->where(function ($q) {
                $q->whereNull('employees_new.is_active')->orWhere('employees_new.is_active', 1);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('employees_new.relieving_date')->orWhere('employees_new.relieving_date', '>', $today);
            })
            ->where(function ($q) {
                $q->whereNull('users.is_active')->orWhere('users.is_active', 1);
            })
            ->where('employee_profiles.is_profile_completed', 1)
            ->where(function ($q) {
                $q->whereNull('employee_profiles.profile_status')
                    ->orWhere('employee_profiles.profile_status', 'approved');
            })
            ->exists();

        if (! $isActiveEmployee) {
            return false;
        }

        $allowedIds = $this->getAssignableOwnerEmployeeIds($user);
        if ($allowedIds === null) {
            return true;
        }

        return in_array($ownerEmployeeId, $allowedIds, true);
    }
}

