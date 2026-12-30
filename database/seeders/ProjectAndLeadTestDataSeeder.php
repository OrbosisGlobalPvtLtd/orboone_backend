<?php

namespace Database\Seeders;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Models\LeadManagement\LeadAuditLog;
use App\Models\LeadManagement\LeadFollowUp;
use App\Models\LeadManagement\LeadProjectConversion;
use App\Models\ProjectManagement\ProjectAssignmentM;
use App\Models\ProjectManagement\ProjectM;
use App\Models\ProjectManagement\ProjectMilestoneM;
use App\Models\ProjectManagement\ProjectTaskCommentM;
use App\Models\ProjectManagement\ProjectTaskM;
use App\Models\ProjectManagement\ProjectTaskSubtaskM;
use App\Models\ProjectManagement\ProjectTeamM;
use App\Services\ProjectManagement\WorkReportTemplateS;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProjectAndLeadTestDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = UserM::whereIn('system_role_id', [1, 2])->where('is_active', 1)->first()
            ?? UserM::where('is_active', 1)->first();
        $adminId = $adminUser ? (int) $adminUser->id : 1;

        $employees = EmployeeM::with('user')
            ->where('is_active', 1)
            ->orderBy('id')
            ->limit(25)
            ->get();

        if ($employees->isEmpty()) {
            $this->command?->warn('No active employees found. Skipping ProjectAndLeadTestDataSeeder.');
            return;
        }

        app(WorkReportTemplateS::class)->seedDefaultTemplates();

        DB::transaction(function () use ($adminId, $adminUser, $employees) {
            $wonLeads = $this->seedLeads($adminId, $adminUser?->name ?? 'System Admin', $employees);
            $this->seedProjects($adminId, $employees, $wonLeads);
        });

        $this->command?->info('Seeded 60+ leads, 60+ projects, milestones, teams, and 150+ tasks successfully.');
    }

    private function seedLeads(int $adminId, string $adminName, $employees): array
    {
        $stages = array_keys(Lead::STAGES);
        $sources = array_keys(Lead::SOURCES);
        $services = array_keys(Lead::SERVICE_INTERESTS);
        $priorities = array_keys(Lead::PRIORITIES);
        $industries = array_keys(Lead::INDUSTRIES);
        $currencies = array_keys(Lead::CURRENCIES);
        $lostReasons = array_keys(Lead::LOST_REASONS);

        $companies = [
            'Aarav FinTech Solutions', 'NexaCloud Systems', 'Vanguard Logistics Pvt Ltd', 'Saffron HealthTech',
            'BluePeak Retail', 'Zenith EduCorp', 'Orbital Manufacturing', 'Crestline Capital',
            'Apex Mobility Labs', 'Indus AgriTech', 'PulsePay Payments', 'Veritas LegalTech',
            'Kinetix Robotics', 'Horizon Realty Group', 'Stratos Aviation', 'NovaMed Diagnostics',
            'MetroGrid Energy', 'CivicSmart Infra', 'Quantum Analytics', 'SilverLine Textiles',
        ];

        $firstNames = ['Aarav', 'Priya', 'Rohan', 'Ananya', 'Vikram', 'Sneha', 'Karan', 'Meera', 'Aditya', 'Neha', 'Siddharth', 'Kavya', 'Rahul', 'Ishita', 'Arjun'];
        $lastNames = ['Sharma', 'Patel', 'Mehta', 'Verma', 'Nair', 'Gupta', 'Iyer', 'Kapoor', 'Malhotra', 'Reddy', 'Joshi', 'Kulkarni', 'Bhatia', 'Rao', 'Desai'];
        $cities = ['Bengaluru', 'Mumbai', 'Pune', 'Hyderabad', 'Gurugram', 'Noida', 'Chennai', 'Ahmedabad', 'Jaipur', 'Kolkata'];

        $wonLeads = [];

        for ($i = 1; $i <= 60; $i++) {
            $leadCode = sprintf('LD-2026-%04d', $i);
            $existing = Lead::withTrashed()->where('lead_code', $leadCode)->first();
            if ($existing) {
                if ($existing->stage === 'won') {
                    $wonLeads[] = $existing;
                }
                continue;
            }

            $stage = $stages[($i - 1) % count($stages)];
            $owner = $employees[($i - 1) % $employees->count()];
            $company = $companies[($i - 1) % count($companies)] . ($i > 20 ? ' ' . ceil($i / 20) : '');
            $fullName = $firstNames[($i - 1) % count($firstNames)] . ' ' . $lastNames[($i * 3) % count($lastNames)];
            $email = strtolower(str_replace(' ', '.', $fullName)) . ".{$i}@example.com";
            $phone = '+9198' . str_pad((string) (10000000 + $i * 137), 8, '0', STR_PAD_LEFT);
            $createdAt = now()->subDays(65 - $i);

            $isWon = $stage === 'won';
            $isLost = $stage === 'lost';
            $isOnHold = $stage === 'on_hold';

            $nextFollowUpAt = match (true) {
                $isWon || $isLost => null,
                $i % 5 === 0 => now()->subDays(rand(1, 5)),
                $i % 4 === 0 => now()->addHours(rand(2, 6)),
                default => now()->addDays(rand(1, 10)),
            };

            $lead = Lead::create([
                'lead_code' => $leadCode,
                'full_name' => $fullName,
                'company_name' => $company,
                'designation' => ['CTO', 'VP Engineering', 'Head of HR', 'Founder & CEO', 'Product Director'][$i % 5],
                'email' => $email,
                'email_normalized' => strtolower($email),
                'phone' => $phone,
                'phone_normalized' => preg_replace('/\D+/', '', $phone),
                'city' => $cities[$i % count($cities)],
                'country' => 'India',
                'industry' => $industries[$i % count($industries)],
                'website' => 'https://www.' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $company)) . '.example.com',
                'source' => $sources[$i % count($sources)],
                'service_interests' => [$services[$i % count($services)], $services[($i + 1) % count($services)]],
                'requirement_summary' => "Enterprise implementation for {$company} covering workflow automation, reporting, and role-based access.",
                'estimated_value' => rand(2, 45) * 100000,
                'currency' => $currencies[$i % count($currencies)],
                'priority' => $priorities[$i % count($priorities)],
                'stage' => $stage,
                'owner_employee_id' => $owner->id,
                'assigned_at' => $createdAt,
                'next_follow_up_at' => $nextFollowUpAt,
                'last_activity_at' => $createdAt->copy()->addDays(1),
                'expected_close_date' => now()->addDays(rand(5, 45))->toDateString(),
                'won_at' => $isWon ? $createdAt->copy()->addDays(3) : null,
                'won_remarks' => $isWon ? 'Signed commercial agreement and kickoff approved.' : null,
                'lost_reason' => $isLost ? $lostReasons[$i % count($lostReasons)] : null,
                'lost_remarks' => $isLost ? 'Client deferred decision for next quarter budget cycle.' : null,
                'on_hold_reason' => $isOnHold ? 'Awaiting board approval.' : null,
                'on_hold_until' => $isOnHold ? now()->addDays(14)->toDateString() : null,
                'conversion_status' => 'not_converted',
                'version' => 1,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addDays(1),
            ]);

            if ($isWon) {
                $wonLeads[] = $lead;
            }

            LeadAuditLog::create([
                'lead_id' => $lead->id,
                'event_type' => 'created',
                'to_stage' => $stage,
                'to_owner_employee_id' => $owner->id,
                'reason' => 'Seeded test lead',
                'actor_user_id' => $adminId,
                'actor_name_snapshot' => $adminName,
                'created_at' => $createdAt,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'activity_type' => ['call', 'email', 'meeting', 'note'][$i % 4],
                'subject' => "Discovery & scoping session for {$company}",
                'description' => 'Discussed timeline, team size, integration requirements, and commercial proposal.',
                'outcome' => ['connected', 'positive', 'follow_up_needed'][$i % 3],
                'activity_at' => $createdAt->copy()->addHours(4),
                'duration_minutes' => rand(15, 60),
                'created_by' => $adminId,
            ]);

            if ($nextFollowUpAt) {
                LeadFollowUp::create([
                    'lead_id' => $lead->id,
                    'assignee_employee_id' => $owner->id,
                    'created_by' => $adminId,
                    'title' => $i % 5 === 0 ? "Overdue proposal follow-up: {$company}" : "Scheduled demo & pricing review: {$company}",
                    'notes' => 'Confirm stakeholders and share final SOW.',
                    'due_at' => $nextFollowUpAt,
                    'status' => 'pending',
                ]);
            } elseif ($isWon || $isLost) {
                LeadFollowUp::create([
                    'lead_id' => $lead->id,
                    'assignee_employee_id' => $owner->id,
                    'created_by' => $adminId,
                    'title' => "Final closure call: {$company}",
                    'due_at' => $createdAt->copy()->addDays(2),
                    'status' => 'completed',
                    'completed_at' => $createdAt->copy()->addDays(2),
                    'completed_by' => $adminId,
                    'completion_notes' => 'Completed closing discussion.',
                ]);
            }
        }

        return $wonLeads;
    }

    private function seedProjects(int $adminId, $employees, array $wonLeads): void
    {
        $statuses = ['planning', 'active', 'on_hold', 'completed', 'archived'];
        $taskStatuses = ['todo', 'in_progress', 'in_review', 'blocked', 'completed', 'cancelled'];
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $taskTypes = ['Feature', 'Bug', 'Enhancement', 'Research', 'DevOps'];

        $projectDomains = [
            'HRMS Core Rollout', 'Payroll Automation Suite', 'Customer Portal v2', 'Mobile Attendance App',
            'ERP Inventory Sync', 'Payment Gateway Migration', 'AI Support Chatbot', 'Cloud Infrastructure Upgrade',
            'Analytics BI Dashboard', 'Vendor Onboarding Platform', 'Compliance Audit Tracker', 'CRM Pipeline Engine',
        ];

        $taskCounter = 1;

        for ($i = 1; $i <= 60; $i++) {
            $projectCode = sprintf('PRJ-2026-%04d', $i);
            $existing = ProjectM::where('project_code', $projectCode)->first();
            if ($existing) {
                continue;
            }

            $sourceLead = $wonLeads[$i - 1] ?? null;
            $dh = $employees[($i - 1) % $employees->count()];
            $useExternalDh = ($i % 15 === 0);
            $status = $sourceLead ? 'active' : $statuses[($i - 1) % count($statuses)];
            $startDate = now()->subDays(rand(10, 90))->toDateString();
            $endDate = now()->addDays(rand(15, 120))->toDateString();

            $projectName = $sourceLead
                ? "{$sourceLead->company_name} - Implementation"
                : $projectDomains[($i - 1) % count($projectDomains)] . " #{$i}";

            $clientName = $sourceLead
                ? $sourceLead->company_name
                : "Client Partner {$i} Pvt Ltd";

            $project = ProjectM::create([
                'project_code' => $projectCode,
                'name' => $projectName,
                'client_name' => $clientName,
                'delivery_head_employee_id' => $useExternalDh ? null : $dh->id,
                'delivery_head_name' => $useExternalDh ? "External Consultant {$i}" : null,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $status,
                'description' => "End-to-end delivery for {$projectName} with sprint milestones, QA gates, and daily work reporting.",
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'source_lead_id' => $sourceLead?->id,
            ]);

            if ($sourceLead) {
                LeadProjectConversion::firstOrCreate(
                    ['lead_id' => $sourceLead->id],
                    [
                        'project_id' => $project->id,
                        'client_name_snapshot' => $sourceLead->company_name,
                        'delivery_head_employee_id' => $dh->id,
                        'scope_summary_snapshot' => $sourceLead->requirement_summary,
                        'conversion_status' => 'converted',
                        'attempt_count' => 1,
                        'converted_by' => $adminId,
                        'converted_at' => now()->subDays(2),
                    ]
                );

                $sourceLead->update([
                    'conversion_status' => 'converted',
                    'converted_project_id' => $project->id,
                    'converted_at' => now()->subDays(2),
                ]);
            }

            if (!$useExternalDh) {
                ProjectAssignmentM::create([
                    'project_id' => $project->id,
                    'employee_id' => $dh->id,
                    'project_role' => 'delivery_head',
                    'is_active' => 1,
                    'assigned_at' => now()->subDays(10),
                ]);
            }

            // Create 2 teams for the first 30 projects, 1 team for the rest
            $teamCount = $i <= 30 ? 2 : 1;
            $firstTeam = null;
            for ($t = 1; $t <= $teamCount; $t++) {
                $teamLead = $employees[($i + $t) % $employees->count()];
                $team = ProjectTeamM::create([
                    'project_id' => $project->id,
                    'team_name' => $t === 1 ? 'Core Engineering' : 'QA & Release',
                    'team_lead_employee_id' => $teamLead->id,
                    'description' => $t === 1 ? 'Backend & Frontend delivery' : 'Automated & manual testing',
                    'is_active' => 1,
                ]);

                if ($t === 1) {
                    $firstTeam = $team;
                }

                ProjectAssignmentM::create([
                    'project_id' => $project->id,
                    'project_team_id' => $team->id,
                    'employee_id' => $teamLead->id,
                    'project_role' => 'team_lead',
                    'is_active' => 1,
                    'assigned_at' => now()->subDays(9),
                ]);

                $member = $employees[($i + $t + 3) % $employees->count()];
                if ($member->id !== $teamLead->id && $member->id !== $dh->id) {
                    ProjectAssignmentM::create([
                        'project_id' => $project->id,
                        'project_team_id' => $team->id,
                        'employee_id' => $member->id,
                        'project_role' => 'team_member',
                        'is_active' => 1,
                        'assigned_at' => now()->subDays(8),
                    ]);
                }
            }

            // Create 2 milestones per project
            $m1 = ProjectMilestoneM::create([
                'project_id' => $project->id,
                'title' => 'Phase 1: Architecture & Setup',
                'type' => 'milestone',
                'description' => 'Initial environment, schema, and core auth setup.',
                'start_date' => $startDate,
                'due_date' => now()->addDays(10)->toDateString(),
                'status' => $status === 'completed' ? 'completed' : 'active',
                'weightage' => 40,
                'sort_order' => 1,
                'completed_at' => $status === 'completed' ? now()->subDays(5) : null,
                'created_by' => $adminId,
            ]);

            $m2 = ProjectMilestoneM::create([
                'project_id' => $project->id,
                'title' => 'Sprint 2: Core Modules & UAT',
                'type' => 'sprint',
                'description' => 'Feature delivery, integration testing, and UAT signoff.',
                'start_date' => now()->addDays(11)->toDateString(),
                'due_date' => $endDate,
                'status' => $status === 'completed' ? 'completed' : 'planned',
                'weightage' => 60,
                'sort_order' => 2,
                'completed_at' => $status === 'completed' ? now()->subDays(1) : null,
                'created_by' => $adminId,
            ]);

            // Create 3 tasks per project (180 project tasks total)
            for ($k = 1; $k <= 3; $k++) {
                $tStatus = $status === 'completed'
                    ? 'completed'
                    : $taskStatuses[($taskCounter - 1) % count($taskStatuses)];
                $progress = match ($tStatus) {
                    'completed' => 100,
                    'in_review' => 85,
                    'in_progress' => 45,
                    'blocked' => 30,
                    default => 0,
                };
                $assignee = $employees[($i + $k + 2) % $employees->count()];

                $task = ProjectTaskM::create([
                    'task_code' => sprintf('TSK-2026-%04d', $taskCounter++),
                    'project_id' => $project->id,
                    'project_team_id' => $firstTeam?->id,
                    'milestone_id' => $k === 1 ? $m1->id : $m2->id,
                    'assigned_employee_id' => $assignee->id,
                    'title' => match ($k) {
                        1 => "Setup API & RBAC permissions for {$project->project_code}",
                        2 => "Implement dashboard & reporting UI for {$project->project_code}",
                        default => "Run integration & regression suite for {$project->project_code}",
                    },
                    'description' => 'Seeded task with realistic acceptance criteria and progress tracking.',
                    'task_type' => $taskTypes[$taskCounter % count($taskTypes)],
                    'priority' => $priorities[$taskCounter % count($priorities)],
                    'status' => $tStatus,
                    'progress_percentage' => $progress,
                    'estimated_hours' => rand(4, 24),
                    'board_order' => $k,
                    'start_date' => $startDate,
                    'due_date' => now()->addDays($k * 5)->toDateString(),
                    'completed_at' => $tStatus === 'completed' ? now()->subDays(1) : null,
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ]);

                if ($taskCounter <= 30) {
                    ProjectTaskSubtaskM::create([
                        'project_task_id' => $task->id,
                        'title' => 'Verify edge cases and validation rules',
                        'is_completed' => $tStatus === 'completed',
                        'sort_order' => 1,
                        'completed_by' => $tStatus === 'completed' ? $adminId : null,
                        'completed_at' => $tStatus === 'completed' ? now() : null,
                    ]);

                    ProjectTaskCommentM::create([
                        'project_task_id' => $task->id,
                        'user_id' => $adminId,
                        'body' => 'Initial review looks good. Keep track of milestone due date.',
                    ]);
                }
            }
        }

        // Also seed 10 standalone tasks (not linked to any project)
        for ($s = 1; $s <= 10; $s++) {
            $code = sprintf('TSK-STD-%04d', $s);
            if (ProjectTaskM::where('task_code', $code)->exists()) {
                continue;
            }
            $assignee = $employees[$s % $employees->count()];
            ProjectTaskM::create([
                'task_code' => $code,
                'project_id' => null,
                'assigned_employee_id' => $assignee->id,
                'title' => "Standalone Internal Task #{$s}: Security & Compliance Review",
                'description' => 'Cross-project operational task.',
                'task_type' => 'Research',
                'priority' => $priorities[$s % count($priorities)],
                'status' => $taskStatuses[$s % 4],
                'progress_percentage' => ($s % 4) * 25,
                'estimated_hours' => 6,
                'board_order' => $s,
                'due_date' => now()->addDays($s + 2)->toDateString(),
                'created_by' => $adminId,
                'updated_by' => $adminId,
            ]);
        }
    }
}
