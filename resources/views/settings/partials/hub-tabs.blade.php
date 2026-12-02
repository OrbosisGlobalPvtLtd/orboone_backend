@php
    use Illuminate\Support\Facades\Route;

    $hub = $hub ?? 'general';
    $user = auth()->user();

    $canAccessTab = static function (array $tab) use ($user): bool {
        if (! empty($tab['super_admin_only'])) {
            return (bool) ($user && (
                (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
                || (method_exists($user, 'hasRole') && $user->hasRole('super_admin'))
                || ((int) ($user->system_role_id ?? 0) === 1)
            ));
        }

        $permission = $tab['permission'] ?? null;
        if (! $permission) {
            return true;
        }
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }
        if (method_exists($user, 'hasPermission')) {
            foreach (explode('|', $permission) as $perm) {
                if ($user->hasPermission(trim($perm))) {
                    return true;
                }
            }
            return false;
        }
        return true;
    };

    $isPoliciesCompanyTab = request()->routeIs('settings.company.*') && request('hub') === 'policies';

    $hubDefinitions = [
        'general' => [
            'title' => 'General Settings',
            'tabs' => [
                [
                    'label' => 'Company Settings',
                    'icon' => 'fas fa-building',
                    'route' => 'settings.company.index',
                    'active' => fn () => request()->routeIs('settings.company.*') && ! $isPoliciesCompanyTab,
                    'permission' => 'settings.company.manage',
                ],
                [
                    'label' => 'Company Branding',
                    'icon' => 'fas fa-palette',
                    'route' => 'settings.branding.index',
                    'active' => fn () => request()->routeIs('settings.branding.*'),
                    'permission' => 'settings.branding.view|settings.branding.update',
                ],
                [
                    'label' => 'System Settings',
                    'icon' => 'fas fa-sliders-h',
                    'route' => 'settings.system.index',
                    'active' => fn () => request()->routeIs('settings.system.*'),
                    'permission' => 'settings.system.manage',
                ],
            ],
        ],
        'policies' => [
            'title' => 'HR Policies & Compliance',
            'tabs' => [
                [
                    'label' => 'Policy Assignments',
                    'icon' => 'fas fa-user-shield',
                    'route' => 'hrms.employee_policy_assignments.index',
                    'active' => fn () => request()->routeIs('hrms.employee_policy_assignments.*'),
                    'permission' => 'settings.employee_policy_assignments.view|settings.employee_policy_assignments.manage',
                ],
                [
                    'label' => 'Exit Policy',
                    'icon' => 'fas fa-user-clock',
                    'route' => 'settings.hrms_exit_policies.index',
                    'active' => fn () => request()->routeIs('settings.hrms_exit_policies.*'),
                    'permission' => 'hrms_exit_policy.view|hrms_exit_policy.manage',
                ],
                [
                    'label' => 'Policy Change Logs',
                    'icon' => 'fas fa-history',
                    'route' => 'hrms.policy_change_logs.index',
                    'active' => fn () => request()->routeIs('hrms.policy_change_logs.*'),
                    'permission' => 'settings.policy_change_logs.view',
                ],
                [
                    'label' => 'Terms & Conditions',
                    'icon' => 'fas fa-file-contract',
                    'route' => 'settings.company.index',
                    'params' => ['hub' => 'policies'],
                    'fragment' => '#tab-terms',
                    'active' => fn () => $isPoliciesCompanyTab,
                    'permission' => 'settings.company.manage',
                ],
            ],
        ],
        'system' => [
            'title' => 'System & Maintenance',
            'tabs' => [
                [
                    'label' => 'Notification Retention',
                    'icon' => 'fas fa-bell-slash',
                    'route' => 'settings.notification_retention.index',
                    'active' => fn () => request()->routeIs('settings.notification_retention.*'),
                    'permission' => null,
                ],
                [
                    'label' => 'Mobile App Updates',
                    'icon' => 'fas fa-mobile-alt',
                    'route' => 'hrms.mobile-app-versions.index',
                    'active' => fn () => request()->routeIs('hrms.mobile-app-versions.*'),
                    'permission' => 'mobile_app_versions.view|mobile_app_versions.manage',
                ],
                [
                    'label' => 'Laravel Log Viewer',
                    'icon' => 'fas fa-terminal',
                    'route' => 'log-viewer.index',
                    'active' => fn () => request()->routeIs(['log-viewer.*', 'settings.laravel-log-viewer.*']),
                    'permission' => null,
                    'super_admin_only' => true,
                ],
            ],
        ],
    ];

    $activeHub = $hubDefinitions[$hub] ?? $hubDefinitions['general'];
    $visibleTabs = collect($activeHub['tabs'])->filter(function ($tab) use ($canAccessTab) {
        return Route::has($tab['route']) && $canAccessTab($tab);
    })->values();
@endphp

@once
<style>
    .settings-hub-tabs {
        display: flex;
        align-items: center;
        gap: 10px;
        overflow-x: auto;
        padding: 4px 2px 6px;
        margin: -4px 0 18px;
        scrollbar-width: thin;
    }

    .settings-hub-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: #475467;
        background: #ffffff;
        border: 1px solid #e7eaf3;
        box-shadow: 0 2px 8px rgba(16, 24, 40, 0.04);
        text-decoration: none !important;
        white-space: nowrap;
        transition: all 0.18s ease;
    }

    .settings-hub-tab:hover {
        background: #f8fafc;
        color: #101828;
        border-color: #cbd5e1;
        transform: translateY(-1px);
    }

    .settings-hub-tab.active {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #8600EE) 100%);
        color: #ffffff !important;
        border-color: transparent;
        box-shadow: 0 8px 20px rgba(75, 0, 232, 0.24);
    }

    .settings-hub-tab i {
        font-size: 13px;
        opacity: 0.92;
    }
</style>
@endonce

@if($visibleTabs->isNotEmpty())
<nav class="settings-hub-tabs" aria-label="{{ $activeHub['title'] }}">
    @foreach($visibleTabs as $tab)
        @php
            $isActive = ($tab['active'])();
            $href = route($tab['route'], $tab['params'] ?? []) . ($tab['fragment'] ?? '');
        @endphp
        <a href="{{ $href }}" class="settings-hub-tab {{ $isActive ? 'active' : '' }}">
            <i class="{{ $tab['icon'] }}"></i>
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
@endif
