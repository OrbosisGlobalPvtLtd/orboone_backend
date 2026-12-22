@extends('layouts.panel', ['active' => 'projects'])

@section('page_title', 'Project Dashboard - ' . $project->name)

@section('_head')
@include('hrms.leave.shared.style')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
    --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
    --orb-bg: #F8FAFC;
    --orb-card: #FFFFFF;
    --orb-border: #E2E8F0;
    --orb-text: #0F172A;
    --orb-muted: #64748B;
    --orb-soft: rgba(75, 0, 232, 0.08);
    --orb-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
}

.prj-page {
    padding: 24px 24px 48px;
    background: var(--orb-bg);
    min-height: calc(100vh - 90px);
    font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
}

.prj-container {
    max-width: 1550px;
    margin: 0 auto;
}

/* Hero Header Banner */
.prj-hero {
    background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.22), transparent 35%),
                linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);
    position: relative;
    overflow: hidden;
    border-radius: 26px;
    padding: 28px 34px;
    margin-bottom: 24px;
    color: #ffffff;
    box-shadow: 0 14px 35px rgba(75, 0, 232, 0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
}

.prj-hero::after {
    content: '';
    position: absolute;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    right: -70px;
    bottom: -110px;
    background: rgba(255, 255, 255, 0.12);
    pointer-events: none;
}

.prj-hero-info {
    flex: 1 1 340px;
    min-width: 0;
}

.prj-hero-badges {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.prj-hero-status {
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(8px);
    color: #ffffff;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    padding: 5px 14px;
    border-radius: 20px;
    letter-spacing: 0.06em;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.prj-hero-code {
    background: rgba(0, 0, 0, 0.2);
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 14px;
    border-radius: 10px;
    letter-spacing: 0.04em;
}

.prj-hero h1 {
    font-size: 28px;
    font-weight: 800;
    margin: 0 0 10px 0;
    color: #ffffff;
    letter-spacing: -0.02em;
    line-height: 1.2;
}

.prj-hero-meta {
    font-size: 14px;
    opacity: 0.95;
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.prj-hero-actions {
    display: grid;
    grid-template-columns: repeat(3, minmax(128px, auto));
    gap: 9px;
    flex-shrink: 0;
    position: relative;
    z-index: 2;
}

.prj-hero-btn {
    height: 38px;
    padding: 0 14px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.32);
    color: #ffffff !important;
    font-weight: 700;
    font-size: 12.5px;
    backdrop-filter: blur(8px);
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
    cursor: pointer;
    text-decoration: none !important;
}

.prj-hero-btn-primary {
    background: #ffffff;
    color: var(--orb-primary) !important;
    border-color: #ffffff;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.prj-hero-btn:hover {
    background: #ffffff;
    color: var(--orb-primary) !important;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
}

@media (max-width: 991.98px) {
    .prj-hero {
        padding: 22px 20px;
    }
    .prj-hero-actions {
        width: 100%;
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 575.98px) {
    .prj-hero-actions {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Metric KPI Cards */
.prj-metric-card {
    background: var(--orb-card);
    border: 1px solid #E7EAF3;
    border-radius: 18px;
    padding: 20px 22px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
    display: flex;
    align-items: center;
    gap: 16px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.prj-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
}

.prj-metric-icon {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    background: var(--orb-soft);
    color: var(--orb-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

/* Section Cards & Tables */
.prj-section-card {
    background: var(--orb-card);
    border: 1px solid #E7EAF3;
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
    margin-bottom: 20px;
    overflow: hidden;
}

.prj-section-header {
    padding: 18px 24px;
    border-bottom: 1px solid #EEF1F7;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.prj-section-body {
    padding: 20px 24px;
}

.prj-meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid #F1F5F9;
}

.prj-meta-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.prj-section-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--orb-text);
    margin: 0;
    display: flex;
    align-items: center;
}

.prj-section-title i {
    margin-right: 10px;
    color: var(--orb-primary);
}

.role-badge-delivery_head { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
.role-badge-team_lead { background: #E0E7FF; color: #3730A3; border: 1px solid #A5B4FC; }
.role-badge-team_member { background: #F1F5F9; color: #334155; border: 1px solid #CBD5E1; }

.orbo-file-input {
    height: auto !important;
    padding: 5px 12px 5px 5px !important;
    border-radius: 12px !important;
    border: 1px solid #D0D5DD !important;
    background: #fff !important;
    font-size: 13px;
    color: #475467;
    cursor: pointer;
}
.orbo-file-input::file-selector-button {
    background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
    color: #fff;
    border: none;
    border-radius: 9px;
    padding: 7px 16px;
    margin-right: 12px;
    font-weight: 700;
    font-size: 12.5px;
    cursor: pointer;
    transition: opacity 0.15s ease;
}
.prj-drawer-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
    z-index: 1055; display: none; backdrop-filter: blur(2px);
}
.prj-drawer {
    position: fixed; top: 0; right: -480px; width: 460px; max-width: 94vw; height: 100vh;
    background: #fff; z-index: 1060; box-shadow: -10px 0 35px rgba(15, 23, 42, 0.18);
    display: flex; flex-direction: column; transition: right 0.25s ease;
}
.prj-drawer.open { right: 0; }
.prj-drawer-header {
    background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
    color: #fff; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center;
}
.prj-drawer-body { padding: 18px 22px; overflow-y: auto; flex: 1; }
</style>
@endsection

@section('_content')
<div class="prj-page">
    <div class="prj-container">
        <!-- Hero Header -->
        <div class="prj-hero">
            <div class="prj-hero-info">
                <div class="prj-hero-badges">
                    <span class="prj-hero-status">{{ str_replace('_', ' ', $project->status) }}</span>
                    <span class="prj-hero-code"><i class="fas fa-barcode mr-1"></i> {{ $project->project_code }}</span>
                </div>
                <h1><i class="fas fa-project-diagram mr-2"></i>{{ $project->name }}</h1>
                <div class="prj-hero-meta">
                    <span><i class="fas fa-building mr-1 opacity-80"></i> Client: <strong>{{ $project->client_name ?? 'N/A' }}</strong></span>
                    <span><i class="fas fa-user-tie mr-1 opacity-80"></i> Delivery Head: <strong>{{ $project->delivery_head_display_name }}</strong></span>
                    @if($project->source_lead_id && ($canViewSourceLead ?? false) && $project->sourceLead)
                        <span><i class="fas fa-link mr-1 opacity-80"></i> Source Lead: <a class="text-white font-weight-bold" href="{{ route('lead_management.leads.show', $project->sourceLead->id) }}">{{ $project->sourceLead->lead_code }}</a></span>
                    @endif
                </div>
            </div>
            <div class="prj-hero-actions">
                <a href="{{ route('projects.index') }}" class="prj-hero-btn">
                    <i class="fas fa-arrow-left"></i> Projects
                </a>
                <a href="{{ route('projects.tasks.board', ['project_id' => $project->id]) }}" class="prj-hero-btn">
                    <i class="fas fa-columns"></i> Kanban Board
                </a>
                <a href="{{ route('projects.hierarchy', $project->id) }}" class="prj-hero-btn">
                    <i class="fas fa-sitemap"></i> Hierarchy
                </a>
                @if($canManageProject ?? false)
                <button type="button" class="prj-hero-btn" data-toggle="modal" data-target="#editProjectModal">
                    <i class="fas fa-edit"></i> Edit Project
                </button>
                <button type="button" class="prj-hero-btn" data-toggle="modal" data-target="#assignMemberModal">
                    <i class="fas fa-user-plus"></i> Assign Member
                </button>
                <button type="button" class="prj-hero-btn" data-toggle="modal" data-target="#createTeamModal">
                    <i class="fas fa-users-cog"></i> Create Team
                </button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #A7F3D0; background: #ECFDF5; color: #065F46;" role="alert">
                <i class="fas fa-check-circle mr-2"></i><strong>{{ session('success') }}</strong>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" style="border-radius: 14px;" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i><strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-1 pl-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="row mb-4">
            <div class="col-12 col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="leave-metric-card" style="--metric-color:#4B00E8;--metric-soft:#F4F2FF;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon"><i class="fas fa-users-cog"></i></div>
                        <div class="leave-metric-value">{{ $project->teams->count() }}</div>
                    </div>
                    <div class="leave-metric-label">Sub-Teams</div>
                    <div class="leave-metric-line"></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="leave-metric-card" style="--metric-color:#059669;--metric-soft:#ECFDF5;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon"><i class="fas fa-user-friends"></i></div>
                        <div class="leave-metric-value">{{ $project->activeAssignments->count() }}</div>
                    </div>
                    <div class="leave-metric-label">Active Members</div>
                    <div class="leave-metric-line"></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="leave-metric-card" style="--metric-color:#D97706;--metric-soft:#FEF3C7;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon"><i class="fas fa-tasks"></i></div>
                        <div class="leave-metric-value">{{ $taskStats['total'] }}</div>
                    </div>
                    <div class="leave-metric-label">Total Tasks</div>
                    <div class="leave-metric-line"></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <div class="leave-metric-card" style="--metric-color:#0284C7;--metric-soft:#E0F2FE;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon"><i class="fas fa-chart-line"></i></div>
                        <div class="leave-metric-value">{{ $taskStats['progress_percentage'] }}%</div>
                    </div>
                    <div class="leave-metric-label">Overall Progress</div>
                    <div class="leave-metric-line"></div>
                </div>
            </div>
        </div>

        <!-- Row 1: Project Overview & Metadata (Left 8) + Technical Supervisors (Right 4) -->
        <div class="row">
            <div class="col-lg-8 d-flex">
                <div class="prj-section-card w-100">
                    <div class="prj-section-header">
                        <h5 class="prj-section-title"><i class="fas fa-info-circle"></i>Project Overview &amp; Metadata</h5>
                        <span class="badge font-weight-bold text-uppercase" style="background: #F4F2FF; color: var(--orb-primary); border: 1px solid #DDD6FE; border-radius: 999px; padding: 5px 12px; font-size: 11px;">
                            {{ str_replace('_', ' ', $project->status) }}
                        </span>
                    </div>
                    <div class="prj-section-body">
                        <div class="mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-left: 3px solid var(--orb-primary); border-radius: 12px; padding: 12px 16px;">
                            <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 10.5px; letter-spacing: 0.06em;">Scope / Overview</div>
                            <p class="text-dark small mb-0" style="line-height: 1.6; white-space: pre-line;">{{ $project->description ?: 'No project overview entered.' }}</p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="prj-meta-row">
                                    <span class="text-muted small"><i class="fas fa-building mr-2 text-primary opacity-75"></i>Client Name</span>
                                    <strong class="text-dark small text-right">{{ $project->client_name ?? 'N/A' }}</strong>
                                </div>
                                <div class="prj-meta-row">
                                    <span class="text-muted small"><i class="fas fa-user-tie mr-2 text-primary opacity-75"></i>Delivery Head</span>
                                    <strong class="text-dark small text-right">{{ $project->delivery_head_display_name }}</strong>
                                </div>
                                @if($project->source_lead_id && ($canViewSourceLead ?? false) && $project->sourceLead)
                                    <div class="prj-meta-row border-bottom-0">
                                        <span class="text-muted small"><i class="fas fa-link mr-2 text-primary opacity-75"></i>Source Lead</span>
                                        <a href="{{ route('lead_management.leads.show', $project->sourceLead->id) }}" class="badge font-weight-bold" style="background: #F3E8FF; color: var(--orb-primary); border: 1px solid #DDD6FE; border-radius: 999px; padding: 5px 10px; font-size: 11.5px; text-decoration: none;">
                                            <i class="fas fa-external-link-alt mr-1"></i>{{ $project->sourceLead->lead_code }}
                                        </a>
                                    </div>
                                @else
                                    <div class="prj-meta-row border-bottom-0">
                                        <span class="text-muted small"><i class="fas fa-barcode mr-2 text-primary opacity-75"></i>Project Code</span>
                                        <strong class="text-dark small text-right">{{ $project->project_code }}</strong>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="prj-meta-row">
                                    <span class="text-muted small"><i class="far fa-calendar-plus mr-2 text-primary opacity-75"></i>Start Date</span>
                                    <strong class="text-dark small text-right">{{ $project->start_date ? $project->start_date->format('d M Y') : 'N/A' }}</strong>
                                </div>
                                <div class="prj-meta-row">
                                    <span class="text-muted small"><i class="far fa-calendar-check mr-2 text-primary opacity-75"></i>End Date</span>
                                    <strong class="text-dark small text-right">{{ $project->end_date ? $project->end_date->format('d M Y') : 'N/A' }}</strong>
                                </div>
                                <div class="prj-meta-row border-bottom-0">
                                    <span class="text-muted small"><i class="far fa-calendar mr-2 text-primary opacity-75"></i>Created Date</span>
                                    <strong class="text-dark small text-right">{{ $project->created_at ? $project->created_at->format('d M Y') : 'N/A' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 d-flex">
                <div class="prj-section-card w-100">
                    <div class="prj-section-header">
                        <h5 class="prj-section-title"><i class="fas fa-user-shield"></i>Technical Supervisors</h5>
                        <span class="badge font-weight-bold" style="background: #F4F2FF; color: var(--orb-primary); border: 1px solid #DDD6FE; border-radius: 999px; padding: 4px 10px; font-size: 11px;">Informational</span>
                    </div>
                    <div class="prj-section-body">
                        <p class="text-muted small mb-3" style="line-height: 1.5;">Technical Leads supervising developers assigned to this project.</p>
                        @if(isset($technicalSupervisors) && count($technicalSupervisors) > 0)
                            @foreach($technicalSupervisors as $tlId => $tlDevs)
                                @php $first = $tlDevs->first(); @endphp
                                <div class="mb-3 last:mb-0" style="padding: 12px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-left: 3px solid var(--orb-primary); border-radius: 12px;">
                                    <div class="d-flex align-items-center mb-2" style="gap: 10px;">
                                        <span style="width: 34px; height: 34px; border-radius: 10px; background: var(--orb-soft); color: var(--orb-primary); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px;">
                                            <i class="fas fa-laptop-code"></i>
                                        </span>
                                        <div style="min-width: 0;">
                                            <strong class="text-dark d-block font-weight-bold" style="font-size: 13.5px; line-height: 1.25;">{{ $first->tl_name }}</strong>
                                            <small class="text-muted d-block" style="font-size: 11.5px;">{{ $first->tl_code }} &bull; {{ $first->designation_name ?? 'Technical Lead' }}</small>
                                        </div>
                                    </div>
                                    <div class="text-muted font-weight-bold text-uppercase mb-2" style="font-size: 10px; letter-spacing: 0.06em;">Supervised Developers in Project</div>
                                    <div class="d-flex flex-wrap" style="gap: 6px;">
                                        @foreach($tlDevs as $item)
                                            <span class="badge font-weight-semibold" style="background: #ffffff; border: 1px solid #DDD6FE; color: var(--orb-primary); border-radius: 999px; padding: 5px 10px; font-size: 11.5px;">
                                                <i class="fas fa-user mr-1" style="font-size: 10px;"></i>{{ $item->dev_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center text-muted small py-3">No external Technical Lead supervision assigned for developers in this project.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Full-Width Delivery & Team Tables -->
        <div class="row">
            <div class="col-12">
                <!-- Milestones / Sprints Section -->
                <div class="prj-section-card">
                    <div class="prj-section-header" style="flex-wrap: wrap; gap: 10px;">
                        <h5 class="prj-section-title"><i class="fas fa-flag-checkered"></i>Milestones &amp; Sprints</h5>
                        @if($canManageProject ?? false)
                        <button type="button" class="btn btn-sm text-white font-weight-bold px-3 shadow-sm text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px; white-space: nowrap;" data-toggle="modal" data-target="#createMilestoneModal">
                            <i class="fas fa-plus mr-1"></i> Add Milestone
                        </button>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3 pl-4 pr-2" style="width: 55px;">S.No.</th>
                                    <th class="py-3 px-3">Title</th>
                                    <th class="py-3">Type</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3">Progress</th>
                                    <th class="py-3">Due Date</th>
                                    @if($canManageProject ?? false)
                                    <th class="py-3 px-4 text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->milestones as $ms)
                                <tr>
                                    <td class="py-3 pl-4 pr-2 text-muted font-weight-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-3">
                                        <strong class="text-dark d-block">{{ $ms->title }}</strong>
                                        <small class="text-muted">{{ $ms->tasks->count() }} tasks</small>
                                    </td>
                                    <td class="py-3"><span class="badge badge-light border text-uppercase" style="font-size: 10.5px;">{{ $ms->type }}</span></td>
                                    <td class="py-3"><span class="badge badge-info text-uppercase" style="font-size: 10.5px;">{{ $ms->status }}</span></td>
                                    <td class="py-3" style="min-width: 130px;">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <div class="progress flex-fill" style="height: 6px; border-radius: 999px; background: #EEF2F6;">
                                                <div class="progress-bar bg-success" style="width: {{ $ms->progress_percentage }}%;"></div>
                                            </div>
                                            <small class="font-weight-bold text-dark">{{ $ms->progress_percentage }}%</small>
                                        </div>
                                    </td>
                                    <td class="py-3"><span class="small text-muted">{{ $ms->due_date ? $ms->due_date->format('d M Y') : 'N/A' }}</span></td>
                                    @if($canManageProject ?? false)
                                    <td class="py-3 px-4 text-right text-nowrap">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary px-2 font-weight-bold edit-milestone-btn mr-1"
                                            style="border-radius: 8px;"
                                            data-toggle="modal"
                                            data-target="#editMilestoneModal"
                                            data-update-url="{{ route('projects.milestones.update', $ms->id) }}"
                                            data-title="{{ $ms->title }}"
                                            data-type="{{ $ms->type }}"
                                            data-status="{{ $ms->status }}"
                                            data-weightage="{{ $ms->weightage }}"
                                            data-start-date="{{ $ms->start_date ? $ms->start_date->format('Y-m-d') : '' }}"
                                            data-due-date="{{ $ms->due_date ? $ms->due_date->format('Y-m-d') : '' }}"
                                            data-description="{{ $ms->description ?? '' }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('projects.milestones.destroy', $ms->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this milestone? Tasks will be unlinked, not deleted.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2" style="border-radius: 8px;"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ ($canManageProject ?? false) ? 7 : 6 }}" class="text-center text-muted py-4">No milestones or sprints added yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Project Tasks Section -->
                <div class="prj-section-card">
                    <div class="prj-section-header" style="flex-wrap: wrap; gap: 10px;">
                        <h5 class="prj-section-title"><i class="fas fa-tasks"></i>Project Tasks ({{ $project->tasks->where('status', '!=', 'cancelled')->count() }})</h5>
                        <a href="{{ route('projects.tasks.index', ['project_id' => $project->id]) }}" class="btn btn-sm btn-outline-primary font-weight-bold px-3 text-nowrap" style="border-radius: 10px; white-space: nowrap;">
                            <i class="fas fa-external-link-alt mr-1"></i> Manage All Tasks
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3 pl-4 pr-2" style="width: 55px;">S.No.</th>
                                    <th class="py-3 px-3">Task</th>
                                    <th class="py-3">Assignee</th>
                                    <th class="py-3">Priority</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3">Progress</th>
                                    <th class="py-3 px-4">Due Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->tasks->take(8) as $pTask)
                                <tr>
                                    <td class="py-3 pl-4 pr-2 text-muted font-weight-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-3">
                                        <a href="{{ route('projects.tasks.show', $pTask->id) }}" class="font-weight-bold text-dark text-decoration-none">
                                            @if($pTask->task_code)
                                                <span class="badge badge-light border mr-1" style="font-size: 10px;">{{ $pTask->task_code }}</span>
                                            @endif
                                            {{ Str::limit($pTask->title, 40) }}
                                        </a>
                                    </td>
                                    <td class="py-3"><span class="small font-weight-bold text-dark">{{ optional(optional($pTask->assignedEmployee)->user)->name ?? 'Unassigned' }}</span></td>
                                    <td class="py-3">
                                        @php
                                            $pBg = '#EDE9FE'; $pCol = '#5B21B6';
                                            if ($pTask->priority === 'urgent') { $pBg = '#FEF2F2'; $pCol = '#DC2626'; }
                                            elseif ($pTask->priority === 'high') { $pBg = '#FFFBEB'; $pCol = '#B45309'; }
                                            elseif ($pTask->priority === 'low') { $pBg = '#F1F5F9'; $pCol = '#475569'; }
                                        @endphp
                                        <span class="badge font-weight-bold text-uppercase px-2 py-1" style="background: {{ $pBg }}; color: {{ $pCol }}; border-radius: 6px; font-size: 10.5px;">{{ $pTask->priority }}</span>
                                    </td>
                                    <td class="py-3">
                                        @php
                                            $sBg = '#EFF6FF'; $sCol = '#1D4ED8';
                                            if ($pTask->status === 'completed') { $sBg = '#ECFDF5'; $sCol = '#047857'; }
                                            elseif ($pTask->status === 'in_review') { $sBg = '#F3E8FF'; $sCol = '#6D28D9'; }
                                            elseif ($pTask->status === 'blocked') { $sBg = '#FEF2F2'; $sCol = '#DC2626'; }
                                        @endphp
                                        <span class="badge font-weight-bold text-uppercase px-2 py-1" style="background: {{ $sBg }}; color: {{ $sCol }}; border-radius: 999px; font-size: 10.5px;">{{ str_replace('_', ' ', $pTask->status) }}</span>
                                    </td>
                                    <td class="py-3" style="min-width: 110px;">
                                        <div class="d-flex align-items-center" style="gap: 6px;">
                                            <div class="progress flex-fill" style="height: 6px; border-radius: 999px; background: #EEF2F6;">
                                                <div class="progress-bar bg-success" style="width: {{ $pTask->progress_percentage }}%;"></div>
                                            </div>
                                            <small class="font-weight-bold text-dark">{{ $pTask->progress_percentage }}%</small>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4"><span class="small {{ $pTask->is_overdue ? 'text-danger font-weight-bold' : 'text-muted' }}">{{ $pTask->due_date ? $pTask->due_date->format('d M Y') : 'N/A' }}</span></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No tasks created for this project yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Teams Section -->
                <div class="prj-section-card">
                    <div class="prj-section-header" style="flex-wrap: wrap; gap: 10px;">
                        <h5 class="prj-section-title"><i class="fas fa-users-cog"></i>Project Sub-Teams ({{ $project->teams->count() }})</h5>
                        @if($canManageProject ?? false)
                        <button type="button" class="btn btn-sm text-white font-weight-bold px-3 shadow-sm text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px; white-space: nowrap;" data-toggle="modal" data-target="#createTeamModal">
                            <i class="fas fa-plus mr-1"></i> Create Team
                        </button>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3 pl-4 pr-2" style="width: 55px;">S.No.</th>
                                    <th class="py-3 px-3">Team Name</th>
                                    <th class="py-3">Team Lead</th>
                                    <th class="py-3">Active Members</th>
                                    <th class="py-3 px-4">Description</th>
                                    @if($canManageProject ?? false)
                                    <th class="py-3 px-4 text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->teams as $team)
                                <tr class="{{ !$team->is_active ? 'opacity-75' : '' }}">
                                    <td class="py-3 pl-4 pr-2 text-muted font-weight-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-3">
                                        <strong class="text-dark font-weight-bold">{{ $team->team_name }}</strong>
                                        @if(!$team->is_active)
                                            <span class="badge badge-secondary ml-1" style="font-size: 10px;">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        @if($team->teamLead)
                                            <span class="badge badge-info px-3 py-1 font-weight-bold" style="border-radius: 8px;"><i class="fas fa-user-shield mr-1"></i> {{ $team->teamLead->display_name }}</span>
                                        @else
                                            <span class="text-muted small">Unassigned</span>
                                        @endif
                                    </td>
                                    <td class="py-3"><span class="badge badge-light border font-weight-bold px-3 py-1" style="border-radius: 8px;">{{ $team->activeAssignments->count() }} members</span></td>
                                    <td class="py-3 px-4"><span class="text-muted small">{{ $team->description ?? 'N/A' }}</span></td>
                                    @if($canManageProject ?? false)
                                    <td class="py-3 px-4 text-right">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary px-3 font-weight-bold edit-team-btn"
                                            style="border-radius: 8px;"
                                            data-toggle="modal"
                                            data-target="#editTeamModal"
                                            data-update-url="{{ route('projects.teams.update', $team->id) }}"
                                            data-team-name="{{ $team->team_name }}"
                                            data-team-lead-id="{{ $team->team_lead_employee_id ?? '' }}"
                                            data-description="{{ $team->description ?? '' }}"
                                            data-is-active="{{ $team->is_active ? '1' : '0' }}">
                                            <i class="fas fa-edit mr-1"></i> Edit
                                        </button>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ ($canManageProject ?? false) ? 6 : 5 }}" class="text-center text-muted py-4">No sub-teams created yet. Member assignments belong directly to the project.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Active Members Section -->
                <div class="prj-section-card">
                    <div class="prj-section-header" style="flex-wrap: wrap; gap: 10px;">
                        <h5 class="prj-section-title"><i class="fas fa-users"></i>Assigned Project Members ({{ $project->activeAssignments->count() }})</h5>
                        @if($canManageProject ?? false)
                        <button type="button" class="btn btn-sm text-white font-weight-bold px-3 shadow-sm text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px; white-space: nowrap;" data-toggle="modal" data-target="#assignMemberModal">
                            <i class="fas fa-user-plus mr-1"></i> Assign Member
                        </button>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3 pl-4 pr-2" style="width: 60px;">S.No.</th>
                                    <th class="py-3 px-3">Employee</th>
                                    <th class="py-3">Project Role</th>
                                    <th class="py-3">Sub-Team</th>
                                    <th class="py-3">HR Designation</th>
                                    <th class="py-3">Assigned Date</th>
                                    @if($canManageProject ?? false)
                                    <th class="py-3 px-4 text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->activeAssignments as $assign)
                                <tr>
                                    <td class="py-3 pl-4 pr-2 text-muted font-weight-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-3">
                                        <strong class="text-dark font-weight-bold">{{ optional($assign->employee)->display_name }}</strong>
                                        <div class="small text-muted">{{ optional($assign->employee)->employee_code }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge role-badge-{{ $assign->project_role }} font-weight-bold text-uppercase px-3 py-1" style="border-radius: 8px;">
                                            {{ str_replace('_', ' ', $assign->project_role) }}
                                        </span>
                                    </td>
                                    <td class="py-3"><span class="font-weight-bold text-secondary small">{{ optional($assign->team)->team_name ?? 'Direct Member' }}</span></td>
                                    <td class="py-3"><span class="small text-muted">{{ optional(optional($assign->employee)->designation)->name ?? 'N/A' }}</span></td>
                                    <td class="py-3"><span class="small text-muted">{{ $assign->assigned_at ? $assign->assigned_at->format('d M Y') : 'N/A' }}</span></td>
                                    @if($canManageProject ?? false)
                                    <td class="py-3 px-4 text-right">
                                        <form action="{{ route('projects.relieve', $assign->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Relieve employee from this project?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger px-3 font-weight-bold" style="border-radius: 8px;"><i class="fas fa-user-minus mr-1"></i> Relieve</button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ ($canManageProject ?? false) ? 7 : 6 }}" class="text-center text-muted py-4">No active members assigned to this project yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Project Documents Section -->
                <div class="prj-section-card">
                    <div class="prj-section-header" style="flex-wrap: wrap; gap: 10px;">
                        <h5 class="prj-section-title"><i class="fas fa-folder-open"></i>Project Documents ({{ $project->documents->count() }})</h5>
                        @if($project->documents->count() > 3)
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 open-prj-drawer-btn" style="border-radius: 9px;" data-drawer-title="All Project Documents ({{ $project->documents->count() }})" data-drawer-source="#drawerProjectDocsContent">
                                <i class="fas fa-folder-open mr-1"></i> View All ({{ $project->documents->count() }})
                            </button>
                        @endif
                    </div>
                    <div class="prj-section-body">
                        @if($canManageProject ?? false)
                        <form action="{{ route('projects.documents.store', $project->id) }}" method="POST" enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <div class="row align-items-end">
                                <div class="col-md-3 form-group mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1">Category</label>
                                    <select name="category" class="form-control select2-searchable">
                                        <option value="general">General</option>
                                        <option value="sow">SOW / Proposal</option>
                                        <option value="srs">SRS / Specs</option>
                                        <option value="design">Design / UI</option>
                                        <option value="contract">Contract / Legal</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-7 form-group mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1">Upload Files <span class="font-weight-normal">(Max 5 MB each)</span></label>
                                    <input type="file" name="documents[]" class="form-control orbo-file-input" multiple required>
                                </div>
                                <div class="col-md-2 form-group mb-0">
                                    <button type="submit" class="btn btn-block text-white font-weight-bold text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 12px; height: 42px;">
                                        <i class="fas fa-upload mr-1"></i> Upload
                                    </button>
                                </div>
                            </div>
                        </form>
                        @endif

                        @forelse($project->documents->take(3) as $doc)
                            @php
                                $ext = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
                                $fIcon = 'fa-file-alt'; $fBg = '#F1F5F9'; $fColor = '#475569';
                                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) { $fIcon = 'fa-file-image'; $fBg = '#F3E8FF'; $fColor = '#7C3AED'; }
                                elseif ($ext === 'pdf') { $fIcon = 'fa-file-pdf'; $fBg = '#FEF2F2'; $fColor = '#DC2626'; }
                                elseif (in_array($ext, ['doc', 'docx'], true)) { $fIcon = 'fa-file-word'; $fBg = '#EFF6FF'; $fColor = '#2563EB'; }
                                elseif (in_array($ext, ['xls', 'xlsx', 'csv'], true)) { $fIcon = 'fa-file-excel'; $fBg = '#ECFDF5'; $fColor = '#059669'; }
                                elseif (in_array($ext, ['zip', 'rar', '7z'], true)) { $fIcon = 'fa-file-archive'; $fBg = '#FFFBEB'; $fColor = '#D97706'; }
                                $docTime = $doc->created_at ? $doc->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '';
                            @endphp
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 p-2 px-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; gap: 12px;">
                                <div class="d-flex align-items-center" style="gap: 12px; min-width: 0; flex: 1 1 240px;">
                                    <span style="width: 38px; height: 38px; border-radius: 10px; background: {{ $fBg }}; color: {{ $fColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 16px;">
                                        <i class="fas {{ $fIcon }}"></i>
                                    </span>
                                    <div style="min-width: 0; flex: 1;">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <strong class="text-dark small text-truncate" title="{{ $doc->original_name }}">{{ $doc->original_name }}</strong>
                                            <span class="badge badge-light border text-uppercase" style="font-size: 10px;">{{ $doc->category }}</span>
                                        </div>
                                        <small class="text-muted d-block text-truncate" style="font-size: 11px;">
                                            {{ optional($doc->uploader)->name ?? 'User' }} &bull; {{ number_format($doc->size_bytes / 1024, 1) }} KB{{ $docTime ? ' • ' . $docTime : '' }}
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 8px; flex-shrink: 0;">
                                    <a href="{{ route('projects.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold text-nowrap px-3" style="border-radius: 9px;">
                                        <i class="fas fa-download mr-1"></i> Download
                                    </a>
                                    @if($canManageProject ?? false)
                                    <form action="{{ route('projects.documents.destroy', $doc->id) }}" method="POST" class="m-0" onsubmit="return confirm('Delete this project document?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius: 9px;" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0 text-center py-2">No project documents uploaded yet (SOW, SRS, Design, Contracts).</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Right-Side Slide-Over Drawer for All Project Documents -->
<div class="prj-drawer-backdrop" id="prjDrawerBackdrop"></div>
<div class="prj-drawer" id="prjDrawer" aria-hidden="true">
    <div class="prj-drawer-header">
        <h5 class="mb-0 font-weight-bold" id="prjDrawerTitle" style="font-size: 16px;">Project Documents</h5>
        <button type="button" class="close text-white" id="prjDrawerClose" style="opacity: 0.9;"><span>&times;</span></button>
    </div>
    <div class="prj-drawer-body" id="prjDrawerBody"></div>
</div>

<div class="d-none" id="drawerProjectDocsContent">
    @foreach($project->documents as $doc)
        @php
            $ext = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
            $fIcon = 'fa-file-alt'; $fBg = '#F1F5F9'; $fColor = '#475569';
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) { $fIcon = 'fa-file-image'; $fBg = '#F3E8FF'; $fColor = '#7C3AED'; }
            elseif ($ext === 'pdf') { $fIcon = 'fa-file-pdf'; $fBg = '#FEF2F2'; $fColor = '#DC2626'; }
            elseif (in_array($ext, ['doc', 'docx'], true)) { $fIcon = 'fa-file-word'; $fBg = '#EFF6FF'; $fColor = '#2563EB'; }
            elseif (in_array($ext, ['xls', 'xlsx', 'csv'], true)) { $fIcon = 'fa-file-excel'; $fBg = '#ECFDF5'; $fColor = '#059669'; }
            elseif (in_array($ext, ['zip', 'rar', '7z'], true)) { $fIcon = 'fa-file-archive'; $fBg = '#FFFBEB'; $fColor = '#D97706'; }
            $docTime = $doc->created_at ? $doc->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '';
        @endphp
        <div class="d-flex justify-content-between align-items-center mb-2 p-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; gap: 10px;">
            <div class="d-flex align-items-center" style="gap: 10px; min-width: 0; flex: 1;">
                <span style="width: 36px; height: 36px; border-radius: 10px; background: {{ $fBg }}; color: {{ $fColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px;">
                    <i class="fas {{ $fIcon }}"></i>
                </span>
                <div style="min-width: 0; flex: 1;">
                    <strong class="text-dark small d-block text-truncate" title="{{ $doc->original_name }}">{{ $doc->original_name }}</strong>
                    <small class="text-muted d-block text-truncate" style="font-size: 11px;">
                        <span class="text-uppercase font-weight-bold">{{ $doc->category }}</span> &bull; {{ number_format($doc->size_bytes / 1024, 1) }} KB{{ $docTime ? ' • ' . $docTime : '' }}
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 6px; flex-shrink: 0;">
                <a href="{{ route('projects.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold text-nowrap px-2" style="border-radius: 8px;" title="Download">
                    <i class="fas fa-download"></i>
                </a>
                @if($canManageProject ?? false)
                <form action="{{ route('projects.documents.destroy', $doc->id) }}" method="POST" class="m-0" onsubmit="return confirm('Delete this project document?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius: 8px;" title="Delete"><i class="fas fa-trash-alt"></i></button>
                </form>
                @endif
            </div>
        </div>
    @endforeach
</div>

<!-- Create Team Modal -->
<div class="modal fade" id="createTeamModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form action="{{ route('projects.teams.store', $project->id) }}" method="POST">
                @csrf
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-users-cog mr-2"></i>Create Project Team</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Team Name <span class="text-danger">*</span></label>
                        <input type="text" name="team_name" class="form-control" placeholder="e.g. API Backend Team" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Team Lead</label>
                        <select name="team_lead_employee_id" class="form-control select2-searchable">
                            <option value="">-- Select Team Lead --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->display_name }} ({{ $emp->employee_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief team description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Save Team</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Member Modal -->
<div class="modal fade" id="assignMemberModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form action="{{ route('projects.assign', $project->id) }}" method="POST">
                @csrf
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-user-plus mr-2"></i>Assign Member to Project</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Select Employees <span class="text-danger">*</span></label>

                        <!-- Search Bar & Controls -->
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="employeeSearchInput" class="form-control border-left-0" placeholder="Type to search employee by name or code...">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3" id="selectAllEmployeesBtn">Select All</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold px-3" id="deselectAllEmployeesBtn">Clear</button>
                            </div>
                        </div>

                        <!-- Checkbox Scroll Container -->
                        <div class="border rounded p-3 bg-white shadow-inner" id="employeeCheckboxContainer" style="max-height: 220px; overflow-y: auto; border-radius: 12px !important;">
                            @foreach($employees as $emp)
                            <div class="custom-control custom-checkbox py-1.5 border-bottom border-light employee-item">
                                <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" class="custom-control-input emp-checkbox" id="emp_cb_{{ $emp->id }}">
                                <label class="custom-control-label font-weight-bold text-dark cursor-pointer pl-1" for="emp_cb_{{ $emp->id }}" style="user-select: none;">
                                    {{ $emp->display_name }} <span class="text-muted font-weight-normal ml-1">({{ $emp->employee_code }})</span>
                                </label>
                            </div>
                            @endforeach
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                            <small class="text-muted"><i class="fas fa-user-check text-success mr-1"></i><strong id="selectedEmpCount">0</strong> employee(s) selected</small>
                            <small class="text-danger font-weight-bold d-none" id="noEmpErrorMsg">Please select at least one employee.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Project Team (Optional)</label>
                        <select name="project_team_id" class="form-control select2-searchable">
                            <option value="">-- Direct Member (No Sub-Team) --</option>
                            @foreach($project->teams as $team)
                                <option value="{{ $team->id }}">{{ $team->team_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Project Role <span class="text-danger">*</span></label>
                        <select name="project_role" class="form-control select2-searchable" required>
                            <option value="team_member" selected>Team Member</option>
                            <option value="team_lead">Team Lead</option>
                            <option value="delivery_head">Delivery Head</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-check mr-1"></i> Assign Employees</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($canManageProject ?? false)
<!-- Edit Project Modal -->
<div class="modal fade" id="editProjectModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form action="{{ route('projects.update', $project->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Edit Project Details</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Project Code <small class="text-muted font-weight-normal">(Auto-generated)</small></label>
                            <input type="text" name="project_code" class="form-control bg-light" value="{{ old('project_code', $project->project_code) }}" readonly style="cursor: not-allowed;" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label class="font-weight-bold">Project Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $project->name) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Client Name</label>
                            <input type="text" name="client_name" class="form-control" value="{{ old('client_name', $project->client_name) }}" placeholder="Client / Organization">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-control select2-searchable" required>
                                @foreach(['planning' => 'Planning', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed', 'archived' => 'Archived'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('status', $project->status) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @php
                        $isCustomDh = empty($project->delivery_head_employee_id) && !empty($project->delivery_head_name);
                    @endphp
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Delivery Head</label>
                            <select name="delivery_head_employee_id" id="editDeliveryHeadSelect" class="form-control select2-searchable">
                                <option value="">-- Unassigned --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ (string) old('delivery_head_employee_id', $project->delivery_head_employee_id) === (string) $emp->id ? 'selected' : '' }}>
                                        {{ $emp->display_name }} ({{ $emp->employee_code }})
                                    </option>
                                @endforeach
                                <option value="custom" {{ $isCustomDh ? 'selected' : '' }}>-- External / Custom Name --</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group {{ $isCustomDh ? '' : 'd-none' }}" id="editCustomDhGroup">
                            <label class="font-weight-bold">Custom Delivery Head Name</label>
                            <input type="text" name="delivery_head_name" id="editDeliveryHeadName" class="form-control" value="{{ old('delivery_head_name', $project->delivery_head_name) }}" placeholder="Enter external lead name">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Start Date</label>
                            <x-form.date-picker name="start_date" id="editProjectStartDate" :value="old('start_date', $project->start_date ? $project->start_date->format('Y-m-d') : '')" placeholder="Start Date" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">End Date</label>
                            <x-form.date-picker name="end_date" id="editProjectEndDate" :value="old('end_date', $project->end_date ? $project->end_date->format('Y-m-d') : '')" placeholder="End Date" />
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Description / Scope</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Project overview and scope...">{{ old('description', $project->description) }}</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Update Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Team Modal -->
<div class="modal fade" id="editTeamModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form id="editTeamForm" action="" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-users-cog mr-2"></i>Edit Project Team</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Team Name <span class="text-danger">*</span></label>
                        <input type="text" name="team_name" id="editTeamName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Team Lead</label>
                        <select name="team_lead_employee_id" id="editTeamLeadId" class="form-control select2-searchable">
                            <option value="">-- Unassigned --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->display_name }} ({{ $emp->employee_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Description</label>
                        <textarea name="description" id="editTeamDescription" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="custom-control-input" id="editTeamIsActive" name="is_active" value="1" checked>
                        <label class="custom-control-label font-weight-bold" for="editTeamIsActive">Active Team</label>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Update Team</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Milestone Modal -->
<div class="modal fade" id="createMilestoneModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form action="{{ route('projects.milestones.store', $project->id) }}" method="POST">
                @csrf
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-flag-checkered mr-2"></i>Add Milestone / Sprint</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Phase 1 API & Auth" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Type</label>
                            <select name="type" class="form-control select2-searchable">
                                <option value="milestone" selected>Milestone</option>
                                <option value="sprint">Sprint</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Status</label>
                            <select name="status" class="form-control select2-searchable">
                                <option value="planned" selected>Planned</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="delayed">Delayed</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Start Date</label>
                            <x-form.date-picker name="start_date" id="createMsStartDate" placeholder="Start Date" />
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Due Date</label>
                            <x-form.date-picker name="due_date" id="createMsDueDate" placeholder="Due Date" />
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Save Milestone</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Milestone Modal -->
<div class="modal fade" id="editMilestoneModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form id="editMilestoneForm" action="" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Edit Milestone / Sprint</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="editMsTitle" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Type</label>
                            <select name="type" id="editMsType" class="form-control select2-searchable">
                                <option value="milestone">Milestone</option>
                                <option value="sprint">Sprint</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Status</label>
                            <select name="status" id="editMsStatus" class="form-control select2-searchable">
                                <option value="planned">Planned</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="delayed">Delayed</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Start Date</label>
                            <x-form.date-picker name="start_date" id="editMsStartDate" placeholder="Start Date" />
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Due Date</label>
                            <x-form.date-picker name="due_date" id="editMsDueDate" placeholder="Due Date" />
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Description</label>
                        <textarea name="description" id="editMsDescription" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Update Milestone</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('_script')
<script>
$(document).ready(function() {
    // Live Search Filter
    $('#employeeSearchInput').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#employeeCheckboxContainer .employee-item').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // Count Selected Employees
    function updateSelectedCount() {
        var count = $('.emp-checkbox:checked').length;
        $('#selectedEmpCount').text(count);
        if (count > 0) {
            $('#noEmpErrorMsg').addClass('d-none');
        }
    }

    $(document).on('change', '.emp-checkbox', function() {
        updateSelectedCount();
    });

    // Select All Visible
    $('#selectAllEmployeesBtn').on('click', function() {
        $('#employeeCheckboxContainer .employee-item:visible .emp-checkbox').prop('checked', true);
        updateSelectedCount();
    });

    // Clear All
    $('#deselectAllEmployeesBtn').on('click', function() {
        $('.emp-checkbox').prop('checked', false);
        updateSelectedCount();
    });

    // Form Submission Check
    $('#assignMemberModal form').on('submit', function(e) {
        if ($('.emp-checkbox:checked').length === 0) {
            e.preventDefault();
            $('#noEmpErrorMsg').removeClass('d-none');
        } else {
            $('#noEmpErrorMsg').addClass('d-none');
        }
    });

    // Toggle Custom Delivery Head Input in Edit Project Modal
    $('#editDeliveryHeadSelect').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#editCustomDhGroup').removeClass('d-none');
        } else {
            $('#editCustomDhGroup').addClass('d-none');
            $('#editDeliveryHeadName').val('');
        }
    });

    // Populate Edit Team Modal
    $(document).on('click', '.edit-team-btn', function() {
        var btn = $(this);
        $('#editTeamForm').attr('action', btn.data('update-url'));
        $('#editTeamName').val(btn.data('team-name'));
        $('#editTeamLeadId').val(btn.data('team-lead-id') ? String(btn.data('team-lead-id')) : '').trigger('change');
        $('#editTeamDescription').val(btn.data('description'));
        $('#editTeamIsActive').prop('checked', String(btn.data('is-active')) === '1');
    });

    // Populate Edit Milestone Modal
    $(document).on('click', '.edit-milestone-btn', function() {
        var btn = $(this);
        $('#editMilestoneForm').attr('action', btn.data('update-url'));
        $('#editMsTitle').val(btn.data('title'));
        $('#editMsType').val(btn.data('type')).trigger('change');
        $('#editMsStatus').val(btn.data('status')).trigger('change');
        $('#editMsDescription').val(btn.data('description'));

        var startVal = btn.data('start-date') || '';
        var dueVal = btn.data('due-date') || '';
        var startEl = document.getElementById('editMsStartDate');
        var dueEl = document.getElementById('editMsDueDate');
        if (startEl && startEl._flatpickr) {
            startEl._flatpickr.setDate(startVal, false);
        } else if (startEl) {
            startEl.value = startVal;
        }
        if (dueEl && dueEl._flatpickr) {
            dueEl._flatpickr.setDate(dueVal, false);
        } else if (dueEl) {
            dueEl.value = dueVal;
        }
    });

    // Ensure Select2 inside modals always attaches dropdownParent to its own modal
    $('.modal').on('shown.bs.modal', function () {
        var modal = $(this);
        if ($.fn.select2) {
            modal.find('select.select2-searchable').each(function () {
                var sel = $(this);
                if (sel.hasClass('select2-hidden-accessible')) {
                    sel.select2('destroy');
                }
                sel.select2({
                    dropdownParent: modal,
                    width: '100%'
                });
            });
        }
    });

    // Slide-over drawer for All Project Documents
    function closePrjDrawer() {
        $('#prjDrawer').removeClass('open').attr('aria-hidden', 'true');
        $('#prjDrawerBackdrop').fadeOut(180);
    }
    $(document).on('click', '.open-prj-drawer-btn', function () {
        $('#prjDrawerTitle').text($(this).data('drawer-title'));
        $('#prjDrawerBody').html($($(this).data('drawer-source')).html());
        $('#prjDrawerBackdrop').fadeIn(180);
        $('#prjDrawer').addClass('open').attr('aria-hidden', 'false');
    });
    $('#prjDrawerClose, #prjDrawerBackdrop').on('click', closePrjDrawer);
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') closePrjDrawer();
    });
});
</script>
@endsection
