<?php

return [
    'roles' => [
        'system' => [
            'super_admin' => 'Super Admin',
            'hr_admin' => 'HR Admin',
            'finance_admin' => 'Finance Admin',
            'project_admin' => 'Project Admin',
            'operations_admin' => 'Operations Admin',
            'employee' => 'Employee',
        ],
        'web_login_allowed' => [
            'super_admin',
            'admin',
            'hr_admin',
            'finance_admin',
            'project_admin',
            'operations_admin',
            'custom_admin',
            'manager',
            'employee',
        ],
    ],

    'modules' => [
        'employee' => 'Employee',
        'attendance' => 'Attendance',
        'leave' => 'Leave',
        'payroll' => 'Payroll',
        'document' => 'Document',
        'announcement' => 'Announcement',
        'project_management' => 'Project Management',
        'lead_management' => 'Lead Management',
    ],

    // Central permission dictionary.
    // Keep middleware keys here instead of hardcoding across controllers/routes.
    'permissions' => [
        'employee' => [
            'employees.view',
            'employees.create',
            'employees.update',
            'departments.manage',
            'designations.manage',
            'asset_allocation.manage',
        ],
        'attendance' => [
            'attendances.view',
            'attendances.manage',
        ],
        'leave' => [
            'leave.view',
            'leave.manage',
            'leave.approve',
        ],
        'payroll' => [
            'payroll.view',
            'payroll.manage',
        ],
        'document' => [
            'employee_documents.view',
            'company_documents.manage',
            'documents_self.view',
            'documents_self.upload',
        ],
        'announcement' => [
            'announcements.view',
            'announcements.manage',
        ],
        'project_management' => [
            'projects.view_all',
            'projects.manage',
            'projects.my_projects.view',
            'projects.tasks.view',
            'projects.tasks.manage',
            'projects.templates.manage',
        ],
        'lead_management' => [
            'leads.view_own',
            'leads.view_team',
            'leads.view_all',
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
            'leads.admin.config',
        ],
    ],

    // Role permission templates for seeders/sync jobs.
    // This is data structure only; no forced runtime overrides.
    'role_permission_templates' => [
        'super_admin' => ['*'],
        'hr_admin' => [
            'employee',
            'attendance',
            'leave',
            'document',
            'announcement',
        ],
        'finance_admin' => [
            'payroll',
            'leave',
            'document',
        ],
        'project_admin' => [
            'employee',
            'attendance',
            'leave',
            'announcement',
            'project_management',
        ],
        'operations_admin' => [
            'employee',
            'attendance',
            'leave',
            'document',
            'leads.view_all',
            'leads.reports.view',
            'leads.export',
        ],
    ],
];
