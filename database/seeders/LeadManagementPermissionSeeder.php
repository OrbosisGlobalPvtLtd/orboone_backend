<?php

namespace Database\Seeders;

use App\Services\AccessControl\SidebarS;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LeadManagementPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $permissions = [
            ['key' => 'leads.view_own', 'submodule' => 'leads', 'action' => 'view_own', 'description' => 'View own assigned leads'],
            ['key' => 'leads.view_team', 'submodule' => 'leads', 'action' => 'view_team', 'description' => 'View own and team leads'],
            ['key' => 'leads.view_all', 'submodule' => 'leads', 'action' => 'view_all', 'description' => 'View all organization leads'],
            ['key' => 'leads.create', 'submodule' => 'leads', 'action' => 'create', 'description' => 'Create new leads'],
            ['key' => 'leads.duplicate_override', 'submodule' => 'leads', 'action' => 'duplicate_override', 'description' => 'Override duplicate lead warning with reason'],
            ['key' => 'leads.edit_own', 'submodule' => 'leads', 'action' => 'edit_own', 'description' => 'Edit own leads'],
            ['key' => 'leads.edit_all', 'submodule' => 'leads', 'action' => 'edit_all', 'description' => 'Edit any accessible lead'],
            ['key' => 'leads.assign', 'submodule' => 'leads', 'action' => 'assign', 'description' => 'Assign or reassign lead owner'],
            ['key' => 'leads.stage_change', 'submodule' => 'leads', 'action' => 'stage_change', 'description' => 'Change pipeline stage on accessible leads'],
            ['key' => 'leads.activity.manage', 'submodule' => 'leads', 'action' => 'activity_manage', 'description' => 'Log and manage activities on accessible leads'],
            ['key' => 'leads.followup.manage', 'submodule' => 'leads', 'action' => 'followup_manage', 'description' => 'Schedule, complete, reschedule, or cancel follow-ups'],
            ['key' => 'leads.close', 'submodule' => 'leads', 'action' => 'close', 'description' => 'Mark accessible lead as Won, Lost, or On Hold'],
            ['key' => 'leads.reopen', 'submodule' => 'leads', 'action' => 'reopen', 'description' => 'Reopen closed or on-hold leads with reason'],
            ['key' => 'leads.archive', 'submodule' => 'leads', 'action' => 'archive', 'description' => 'Archive or restore leads'],
            ['key' => 'leads.convert_project', 'submodule' => 'leads', 'action' => 'convert_project', 'description' => 'Convert Won lead into a Project'],
            ['key' => 'leads.reports.view', 'submodule' => 'leads', 'action' => 'reports_view', 'description' => 'View Lead Management dashboard and reports'],
            ['key' => 'leads.export', 'submodule' => 'leads', 'action' => 'export', 'description' => 'Export permitted leads as CSV'],
            ['key' => 'leads.admin.config', 'submodule' => 'leads', 'action' => 'admin_config', 'description' => 'Manage Lead Management configuration'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['key' => $perm['key']],
                [
                    'module' => 'lead_management',
                    'submodule' => $perm['submodule'],
                    'action' => $perm['action'],
                    'description' => $perm['description'],
                    'updated_at' => $now,
                    'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                ]
            );
        }

        $permIds = DB::table('permissions')
            ->where('module', 'lead_management')
            ->pluck('id', 'key')
            ->toArray();

        $bdRoles = [
            [
                'name' => 'BD Executive',
                'slug' => 'bd_executive',
                'description' => 'Sales / Business Development Executive with access to own leads, activities, and follow-ups',
            ],
            [
                'name' => 'BD Manager',
                'slug' => 'bd_manager',
                'description' => 'Sales / Business Development Manager with team lead oversight, assignment, archive, and export access',
            ],
        ];

        foreach ($bdRoles as $bdRole) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $bdRole['slug']],
                [
                    'name' => $bdRole['name'],
                    'description' => $bdRole['description'],
                    'is_system' => 0,
                    'status' => 1,
                    'updated_at' => $now,
                    'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                ]
            );
        }

        $rolesBySlug = DB::table('roles')->pluck('id', 'slug')->toArray();

        $allKeys = array_keys($permIds);
        $bdExecutiveKeys = [
            'leads.view_own',
            'leads.create',
            'leads.edit_own',
            'leads.stage_change',
            'leads.activity.manage',
            'leads.followup.manage',
            'leads.close',
            'leads.reports.view',
        ];
        $bdManagerKeys = [
            'leads.view_own',
            'leads.view_team',
            'leads.create',
            'leads.duplicate_override',
            'leads.edit_own',
            'leads.edit_all',
            'leads.assign',
            'leads.stage_change',
            'leads.activity.manage',
            'leads.followup.manage',
            'leads.close',
            'leads.reopen',
            'leads.archive',
            'leads.convert_project',
            'leads.reports.view',
            'leads.export',
        ];

        $roleMatrix = [
            'super_admin' => $allKeys,
            'admin' => $allKeys,
            'operations_admin' => [
                'leads.view_all',
                'leads.reports.view',
                'leads.export',
            ],
            'manager' => $bdManagerKeys,
            'bd_manager' => array_values(array_unique(array_merge($bdManagerKeys, ['leads.view_all']))),
            'employee' => $bdExecutiveKeys,
            'bd_executive' => $bdExecutiveKeys,
        ];

        $touchedRoleIds = [];
        foreach ($roleMatrix as $slug => $keys) {
            $roleId = $rolesBySlug[$slug] ?? null;
            if (! $roleId) {
                continue;
            }

            // Preserve any manual RBAC customizations for roles that already have lead permissions.
            $roleAlreadyConfigured = DB::table('role_permissions')
                ->where('role_id', $roleId)
                ->whereIn('permission_id', array_values($permIds))
                ->exists();

            if ($roleAlreadyConfigured) {
                continue;
            }

            $touchedRoleIds[] = (int) $roleId;

            foreach ($keys as $key) {
                $permId = $permIds[$key] ?? null;
                if (! $permId) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId],
                    [
                        'updated_at' => $now,
                        'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                    ]
                );
            }
        }

        // Ensure BD roles also inherit base Employee self-service permissions (Attendance, Leave, Payroll, Profile, etc.).
        $employeeRoleId = $rolesBySlug['employee'] ?? null;
        if ($employeeRoleId) {
            $baseEmployeePermIds = DB::table('role_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('role_permissions.role_id', $employeeRoleId)
                ->where('permissions.module', '!=', 'lead_management')
                ->pluck('role_permissions.permission_id')
                ->all();

            foreach (['bd_executive', 'bd_manager'] as $bdSlug) {
                $bdRoleId = $rolesBySlug[$bdSlug] ?? null;
                if (! $bdRoleId) {
                    continue;
                }
                $touchedRoleIds[] = (int) $bdRoleId;
                foreach ($baseEmployeePermIds as $basePermId) {
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $bdRoleId, 'permission_id' => $basePermId],
                        [
                            'updated_at' => $now,
                            'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                        ]
                    );
                }
            }

            if (Schema::hasTable('role_menu_access')) {
                $baseEmployeeMenuIds = DB::table('role_menu_access')
                    ->join('menus', 'menus.id', '=', 'role_menu_access.menu_id')
                    ->where('role_menu_access.role_id', $employeeRoleId)
                    ->where('menus.module_key', '!=', 'lead_management')
                    ->pluck('role_menu_access.menu_id')
                    ->all();

                foreach (['bd_executive', 'bd_manager'] as $bdSlug) {
                    $bdRoleId = $rolesBySlug[$bdSlug] ?? null;
                    if (! $bdRoleId) {
                        continue;
                    }
                    $touchedRoleIds[] = (int) $bdRoleId;
                    foreach ($baseEmployeeMenuIds as $baseMenuId) {
                        DB::table('role_menu_access')->updateOrInsert(
                            ['role_id' => $bdRoleId, 'menu_id' => $baseMenuId],
                            [
                                'updated_at' => $now,
                                'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                            ]
                        );
                    }
                }
            }
        }

        // Seed only Step 6 valid menus (Parent: Lead Management, Child: Create Lead).
        if (Schema::hasTable('menus')) {
            $parentMenu = DB::table('menus')
                ->where('module_key', 'lead_management')
                ->whereNull('parent_id')
                ->first();

            if (! $parentMenu) {
                $parentId = DB::table('menus')->insertGetId([
                    'name' => 'Lead Management',
                    'route' => '#',
                    'icon' => 'fas fa-funnel-dollar',
                    'module_key' => 'lead_management',
                    'permission_key' => null,
                    'parent_id' => null,
                    'sort_order' => 55,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $parentId = (int) $parentMenu->id;
            }

            $dashboardMenuId = $this->upsertChildMenu(
                'Dashboard',
                'lead_management.dashboard',
                'fas fa-chart-pie',
                null,
                $parentId,
                0,
                $now
            );

            $allLeadsMenuId = $this->upsertChildMenu(
                'All Leads',
                'lead_management.leads.index',
                'fas fa-list-ul',
                null,
                $parentId,
                1,
                $now
            );

            $myLeadsMenuId = $this->upsertChildMenu(
                'My Leads',
                'lead_management.leads.my',
                'fas fa-user-check',
                null,
                $parentId,
                2,
                $now
            );

            $pipelineMenuId = $this->upsertChildMenu(
                'Pipeline Board',
                'lead_management.pipeline.index',
                'fas fa-columns',
                null,
                $parentId,
                3,
                $now
            );

            $createMenuId = $this->upsertChildMenu(
                'Create Lead',
                'lead_management.leads.create',
                'fas fa-plus-circle',
                'leads.create',
                $parentId,
                4,
                $now
            );

            $followUpsMenuId = $this->upsertChildMenu(
                'Follow-ups',
                'lead_management.follow-ups.index',
                'fas fa-calendar-check',
                null,
                $parentId,
                5,
                $now
            );

            $reportsMenuId = $this->upsertChildMenu(
                'Reports',
                'lead_management.reports.index',
                'fas fa-chart-bar',
                'leads.reports.view',
                $parentId,
                6,
                $now
            );

            // Parent & All Leads visible to all mapped roles; My Leads & Create Lead visible to roles with own/create access.
            $parentRoles = ['super_admin', 'admin', 'operations_admin', 'manager', 'bd_manager', 'employee', 'bd_executive'];
            $myLeadsRoles = ['super_admin', 'admin', 'manager', 'bd_manager', 'employee', 'bd_executive'];
            $createRoles = ['super_admin', 'admin', 'manager', 'bd_manager', 'employee', 'bd_executive'];

            if (Schema::hasTable('role_menu_access')) {
                $menuRoleMap = [
                    $parentId => $parentRoles,
                    $dashboardMenuId => $parentRoles,
                    $allLeadsMenuId => $parentRoles,
                    $myLeadsMenuId => $myLeadsRoles,
                    $pipelineMenuId => $parentRoles,
                    $createMenuId => $createRoles,
                    $followUpsMenuId => $parentRoles,
                    $reportsMenuId => $parentRoles,
                ];

                $leadMenuIds = array_keys($menuRoleMap);

                foreach ($menuRoleMap as $menuId => $roleSlugs) {
                    foreach ($roleSlugs as $slug) {
                        $roleId = $rolesBySlug[$slug] ?? null;
                        if (! $roleId) {
                            continue;
                        }

                        // Only seed menu access for roles that do not yet have any Lead Management menu configured.
                        $isNewBdRole = in_array($slug, ['bd_executive', 'bd_manager'], true);
                        $menuAlreadyAssigned = DB::table('role_menu_access')
                            ->where('menu_id', $menuId)
                            ->exists();

                        if ($menuAlreadyAssigned && ! $isNewBdRole) {
                            continue;
                        }

                        $existsForRole = DB::table('role_menu_access')
                            ->where('role_id', $roleId)
                            ->where('menu_id', $menuId)
                            ->exists();

                        if (! $existsForRole) {
                            $touchedRoleIds[] = (int) $roleId;
                            DB::table('role_menu_access')->insert([
                                'role_id' => $roleId,
                                'menu_id' => $menuId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                }
            }
        }

        // Clear sidebar cache for all affected roles using verified SidebarS::clearRoleCaches(int $roleId).
        if (app()->bound(SidebarS::class) || class_exists(SidebarS::class)) {
            $sidebarS = app(SidebarS::class);
            foreach (array_unique($touchedRoleIds) as $roleId) {
                $sidebarS->clearRoleCaches($roleId);
            }
        }
    }

    private function upsertChildMenu(
        string $name,
        string $route,
        string $icon,
        ?string $permissionKey,
        int $parentId,
        int $sortOrder,
        Carbon $now
    ): int {
        $existing = DB::table('menus')->where('route', $route)->first();
        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table('menus')->insertGetId([
            'name' => $name,
            'route' => $route,
            'icon' => $icon,
            'module_key' => 'lead_management',
            'permission_key' => $permissionKey,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

