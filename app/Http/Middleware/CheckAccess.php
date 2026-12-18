<?php

namespace App\Http\Middleware;

use App\Models\Core\AccessM as Access;
use App\Models\Core\MenuM as Menu;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $route = $request->route();
        $routeName = $route ? $route->getName() : null;

        // Always allow authenticated users to access their own profile, password update, and logout routes
        if (in_array($routeName, [
            'profile',
            'profile.index',
            'profile.update',
            'profile.submit',
            'profile.password.update',
            'logout',
        ], true)) {
            return $next($request);
        }

        if ((method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || (method_exists($user, 'hasRole') && $user->hasRole(['super_admin', 'admin'])) || in_array(($user->system_role_id ?? $user->role_id ?? 0), [1, 2], true)) {
            return $next($request);
        }

        $route = $request->route();
        $routeName = $route ? $route->getName() : null;

        // If route is unnamed (null), skip access check and allow request.
        if (!$routeName) {
            return $next($request);
        }

        // Always allow project management & lead management routes (governed by route permission middleware & scope services)
        if (strpos($routeName, 'project_management.') === 0 || strpos($routeName, 'lead_management.') === 0) {
            return $next($request);
        }

        // Always allow web attendance clock-in, clock-out, today, my-attendance, work-reports and export/print action routes for authorized users
        if (in_array($routeName, [
            'attendances.today', 
            'attendances.clock-in', 
            'attendances.clock-out', 
            'hrms.attendance.my',
            'attendances.export-pdf',
            'attendances.export-excel',
            'attendances.print',
            'hrms.attendance.work-reports',
            'hrms.attendance.work-reports.employee-history',
            'hrms.attendance.work-reports.employee-history.print',
            'hrms.attendance.work-reports.single.print',
            'hrms.attendance.my-work-reports',
        ], true)) {
            return $next($request);
        }

        // Always allow leave approval action routes to rely on controller-level RBAC & team scope authorization
        if (strpos($routeName, 'leave-approvals.') === 0) {
            return $next($request);
        }


        // Map sub-routes/actions to their primary menu route
        if (strpos($routeName, 'attendance.policy_rules.') === 0 || strpos($routeName, 'attendance.rules.') === 0) {
            $routeName = 'attendance.rules.index';
        } elseif (strpos($routeName, 'employee.shift-assignment.') === 0) {
            $routeName = 'employee.shift-assignment.index';
        } elseif (strpos($routeName, 'attendance.types.') === 0) {
            $routeName = 'attendance.types.index';
        } elseif (strpos($routeName, 'documents.hr.') === 0) {
            $routeName = 'documents.verification.index';
        } elseif (strpos($routeName, 'documents.employee.') === 0) {
            $routeName = 'documents.compliance.index';
        }

        // Always allow enterprise payroll routes to rely on route-level permission middleware
        if (strpos($routeName, 'enterprise-payroll.') === 0) {
            return $next($request);
        }

        $parts     = explode('.', $routeName);
        $main      = $parts[1] ?? null;

        /**
         * ------------------------------------------
         * MAP MODULE → MENU
         * ------------------------------------------
         */

        if ($main === 'payroll') {
            $menuName = 'payroll';
        }
        else if (strpos($routeName, 'hrms.departments.') === 0 || strpos($routeName, 'hrms.designations.') === 0) {
            $menuName = 'data';
        }
        else if (strpos($routeName, 'hrms.employees.performance_scores.') === 0) {
            $menuName = 'performance';
        }
        else if (strpos($routeName, 'hrms.employees.') === 0) {
            $menuName = 'employees-data';
        }
        else if (strpos($routeName, 'hrms.assets.') === 0) {
            $menuName = 'asset-allocations';
        }
        else if (strpos($routeName, 'hrms.documents.employee.') === 0) {
            $menuName = 'employee-documents';
        }
        else if (strpos($routeName, 'hrms.documents.self.') === 0) {
            $menuName = 'employee';
        }
        else if (strpos($routeName, 'documents.hr.') === 0 || strpos($routeName, 'documents.policies.') === 0) {
            $menuName = 'hr';
        }
        else if ($routeName === 'hrms.organization.index') {
            $menuName = 'organization';
        }
        else if (in_array($parts[0], ['users', 'roles'])) {
            $menuName = 'accounts';
        }
        else if ($parts[0] === 'profile') {
            $menuName = 'user';
        }
        else if ($parts[0] === 'employees-leave-request') {
            $menuName = 'leave-request';
        }
        else if (strpos($routeName, 'project_management.tasks.') === 0) {
            $menuName = 'data';
        }
        else if ($parts[0] === 'score-categories') {
            $menuName = 'score-category';
        }
        else {
            $menuName = $parts[0];
        }

        /**
         * ------------------------------------------
         * CHECK MENU EXISTS
         * ------------------------------------------
         */

        // 1. Try to find menu by exact route name
        $menu = Menu::where('route', $routeName)->where('is_active', 1)->first();

        // 2. If not found, try to find menu by route prefix (e.g. leave-approvals.*)
        if (!$menu) {
            $routePrefix = count($parts) > 1 ? implode('.', array_slice($parts, 0, -1)) : $routeName;
            $menu = Menu::where(function($q) use ($routeName, $routePrefix) {
                $q->where('route', 'like', $routePrefix . '.%')
                  ->orWhere('route', 'like', $routePrefix . '%');
            })->where('is_active', 1)->first();
        }

        // 3. Fallback to name-based lookup
        if (!$menu) {
            $menu = Menu::where('name', $menuName)->first();
        }

        if (!$menu) {
            Log::warning('Menu not found. Access denied.', [
                'menu' => $menuName,
                'route' => $routeName,
                'user_id' => $user->id,
                'path' => $request->path(),
            ]);

            return redirect()->route('dashboard')
                ->with('error', 'Access denied.');
        }


        /**
         * ------------------------------------------
         * CHECK ROLE ACCESS
         * ------------------------------------------
         */

        $roleIds = [];

        if (! empty($user->role_id)) {
            $roleIds[] = (int) $user->role_id;
        }

        if (! empty($user->system_role_id)) {
            $roleIds[] = (int) $user->system_role_id;
        }

        if (method_exists($user, 'roles')) {
            $roleIds = array_merge($roleIds, $user->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all());
        }

        $roleIds = array_unique(array_filter($roleIds));

        if (empty($roleIds)) {
            return redirect()->route('dashboard')
                ->with('error', 'Access denied.');
        }

        $access = DB::table('role_menu_access')
            ->where('menu_id', $menu->id)
            ->whereIn('role_id', $roleIds)
            ->first();

        if (!$access) {
            $access = Access::where('menu_id', $menu->id)
                ->whereIn('role_id', $roleIds)
                ->where('status', '>', 0)
                ->first();
        }

        if (!$access) {
            return redirect()->route('dashboard')
                ->with('error', 'Access denied.');
        }

        return $next($request);
    }
}
