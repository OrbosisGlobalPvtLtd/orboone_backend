@extends('layouts.panel', ['active' => 'projects'])

@section('page_title', 'My Projects')

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
    --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
    --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
    --orb-bg: #F6F7FB;
    --orb-card: #FFFFFF;
    --orb-border: #E7EAF3;
    --orb-text: #101828;
    --orb-muted: #667085;
    --orb-soft: #F4F2FF;
    --orb-shadow: 0 14px 35px rgba(16, 24, 40, .07);
}

.prj-page {
    padding: 16px 18px 40px;
    background: var(--orb-bg);
    min-height: calc(100vh - 90px);
    font-family: 'Outfit', sans-serif;
}

.prj-container {
    max-width: 100% !important;
    width: 100%;
    margin: 0 auto;
}

/* Signature Hero Header Banner */
.prj-hero {
    background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
    border-radius: 22px;
    padding: 24px 28px;
    margin-bottom: 20px;
    color: #ffffff;
    box-shadow: 0 16px 40px rgba(75, 0, 232, 0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    position: relative;
    overflow: hidden;
}

.prj-hero:before {
    content: "";
    position: absolute;
    right: -60px;
    top: -80px;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.12);
    pointer-events: none;
}

.prj-hero:after {
    content: "";
    position: absolute;
    right: 120px;
    bottom: -110px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.07);
    pointer-events: none;
}

.prj-hero-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    opacity: .92;
    margin-bottom: 6px;
    display: flex;
    gap: 8px;
    align-items: center;
}

.prj-hero h1 {
    font-size: 25px;
    font-weight: 800;
    margin: 0;
    color: #ffffff;
    line-height: 1.15;
    letter-spacing: -0.02em;
}

.prj-hero p {
    margin: 5px 0 0;
    font-size: 13.5px;
    opacity: 0.92;
}

.prj-hero-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    position: relative;
    z-index: 1;
}

.prj-btn-glass {
    background: rgba(255, 255, 255, 0.18) !important;
    border: 1px solid rgba(255, 255, 255, 0.38) !important;
    color: #ffffff !important;
    backdrop-filter: blur(10px) !important;
    -webkit-backdrop-filter: blur(10px) !important;
    border-radius: 999px !important;
    padding: 9px 18px !important;
    font-size: 12.5px !important;
    font-weight: 700 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    text-decoration: none !important;
    white-space: nowrap !important;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08) !important;
    transition: all 0.2s ease !important;
}

.prj-btn-glass:hover {
    background: rgba(255, 255, 255, 0.30) !important;
    border-color: rgba(255, 255, 255, 0.65) !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15) !important;
}

/* Metric KPI Cards Grid (4 balanced columns) */
.team-metric-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}

.team-metric-card {
    background: #fff;
    border: 1px solid var(--orb-border);
    border-radius: 18px;
    padding: 16px 18px 12px;
    box-shadow: 0 8px 22px rgba(16, 24, 40, .05);
    position: relative;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.team-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(16, 24, 40, .09);
}

.team-metric-card:after {
    content: "";
    position: absolute;
    right: -24px;
    top: -28px;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    background: var(--metric-soft, #F4F2FF);
    pointer-events: none;
}

.team-metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.team-metric-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: var(--metric-soft, #F4F2FF);
    color: var(--metric-color, var(--orb-primary));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.team-metric-value {
    font-size: 26px;
    font-weight: 800;
    color: #101828;
    line-height: 1;
}

.team-metric-label {
    font-size: 11px;
    font-weight: 800;
    color: #475467;
    text-transform: uppercase;
    margin-top: 12px;
    position: relative;
    z-index: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    letter-spacing: 0.04em;
}

.team-metric-line {
    height: 3px;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--metric-color, var(--orb-primary)), transparent);
    margin-top: 9px;
}

/* Filter Toolbar */
.prj-toolbar {
    background: #ffffff;
    border: 1px solid var(--orb-border);
    border-radius: 18px;
    padding: 12px 16px;
    box-shadow: 0 6px 18px rgba(16, 24, 40, .04);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.prj-search-wrap {
    position: relative;
    flex: 1 1 280px;
    max-width: 420px;
}

.prj-search-wrap i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #98A2B3;
    font-size: 13px;
    pointer-events: none;
}

.prj-search-input {
    width: 100%;
    height: 40px;
    padding: 0 14px 0 38px;
    border-radius: 12px;
    border: 1px solid var(--orb-border);
    background: #F9FAFB;
    font-size: 13px;
    font-weight: 500;
    color: var(--orb-text);
    transition: all 0.2s ease;
    outline: none;
}

.prj-search-input:focus {
    background: #ffffff;
    border-color: var(--orb-primary);
    box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.10);
}

.prj-status-pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.prj-filter-pill {
    border: 1px solid var(--orb-border);
    background: #F9FAFB;
    color: #475467;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}

.prj-filter-pill:hover {
    border-color: rgba(75, 0, 232, 0.3);
    color: var(--orb-primary);
}

.prj-filter-pill.active {
    background: var(--orb-soft);
    border-color: var(--orb-primary);
    color: var(--orb-primary);
}

/* Project Cards */
.prj-card {
    background: var(--orb-card);
    border: 1px solid var(--orb-border);
    border-radius: 20px;
    box-shadow: 0 8px 26px rgba(15, 23, 42, 0.05);
    display: flex;
    flex-direction: column;
    height: 100%;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    overflow: hidden;
    position: relative;
}

.prj-card-accent {
    height: 4px;
    width: 100%;
    background: linear-gradient(90deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
}

.prj-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 38px rgba(15, 23, 42, 0.10);
    border-color: rgba(75, 0, 232, 0.25);
}

.prj-card-body {
    padding: 20px 22px 18px;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
}

.prj-card-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--orb-text);
    margin: 0 0 6px;
    letter-spacing: -0.01em;
    line-height: 1.25;
}

.prj-card-desc {
    color: var(--orb-muted);
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 16px;
    min-height: 39px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.prj-meta-list {
    margin-top: auto;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.prj-meta-item {
    background: #F8FAFC;
    border: 1px solid #EEF2F6;
    border-radius: 12px;
    padding: 9px 13px;
    font-size: 12.5px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.prj-meta-label {
    color: #64748B;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.prj-meta-value {
    font-weight: 700;
    color: #0F172A;
    text-align: right;
    overflow: hidden;
    text-overflow: ellipsis;
}

.badge-lead {
    background: #FEF3C7;
    color: #92400E;
    border: 1px solid #FCD34D;
    font-weight: 700;
    border-radius: 8px;
    padding: 4px 10px;
    font-size: 11.5px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.badge-code {
    background: #F4F2FF;
    color: var(--orb-primary);
    border: 1px solid #DDD6FE;
    font-weight: 800;
    border-radius: 8px;
    padding: 5px 10px;
    font-size: 11.5px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.badge-status {
    font-weight: 800;
    border-radius: 999px;
    padding: 5px 11px;
    font-size: 10.5px;
    letter-spacing: 0.04em;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.badge-status-active {
    background: #ECFDF5;
    color: #047857;
    border: 1px solid #A7F3D0;
}

.badge-status-hold {
    background: #FFFBEB;
    color: #B45309;
    border: 1px solid #FDE68A;
}

.badge-status-completed {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
}

.badge-status-default {
    background: #F1F5F9;
    color: #475569;
    border: 1px solid #CBD5E1;
}

.prj-card-footer {
    padding: 14px 20px;
    background: #F8FAFC;
    border-top: 1px solid var(--orb-border);
    display: flex;
    align-items: center;
    gap: 10px;
}

.prj-btn-outline {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 14px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    color: var(--orb-primary) !important;
    background: #ffffff;
    border: 1.5px solid rgba(75, 0, 232, 0.35);
    text-decoration: none !important;
    transition: all 0.2s ease;
}

.prj-btn-outline:hover {
    background: var(--orb-soft);
    border-color: var(--orb-primary);
    transform: translateY(-1px);
}

.prj-btn-gradient {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 14px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    color: #ffffff !important;
    background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
    border: none;
    text-decoration: none !important;
    box-shadow: 0 6px 16px rgba(75, 0, 232, 0.20);
    transition: all 0.2s ease;
}

.prj-btn-gradient:hover {
    opacity: 0.94;
    transform: translateY(-1px);
    box-shadow: 0 10px 22px rgba(75, 0, 232, 0.28);
}

@media (max-width: 1199px) {
    .team-metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 768px) {
    .prj-page { padding: 10px 10px 30px; }
    .prj-hero { padding: 18px 16px; border-radius: 18px; }
    .prj-hero h1 { font-size: 20px; }
    .team-metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .prj-search-wrap { max-width: 100%; }
}
</style>
@endsection

@section('_content')
@php
    $totalAssigned = $projects->count();
    $activeCount = $projects->where('status', 'active')->count();
    $teamsCount = $projects->sum(fn ($p) => $p->teams->count());
    $membersCount = $projects->sum(fn ($p) => $p->activeAssignments->count());
@endphp

<div class="prj-page">
    <div class="prj-container">

        <!-- Hero Header -->
        <div class="prj-hero">
            <div>
                <div class="prj-hero-kicker">
                    <i class="fas fa-project-diagram"></i> Project Management &bull; Personal Workspace
                </div>
                <h1>My Assigned Projects</h1>
                <p>Projects where you are actively assigned. Explore project dashboard, team members, and hierarchy tree.</p>
            </div>
            <div class="prj-hero-actions">
                <a href="{{ route('projects.index') }}" class="prj-btn-glass">
                    <i class="fas fa-layer-group"></i> All Projects Directory
                </a>
                <a href="{{ route('projects.tasks.index') }}" class="prj-btn-glass">
                    <i class="fas fa-tasks"></i> My Tasks
                </a>
            </div>
        </div>

        <!-- Metric KPI Cards Grid -->
        <div class="team-metric-grid">
            <div class="team-metric-card" style="--metric-color:#4B00E8;--metric-soft:#F4F2FF;">
                <div class="team-metric-top">
                    <div class="team-metric-icon"><i class="fas fa-layer-group"></i></div>
                    <div class="team-metric-value">{{ $totalAssigned }}</div>
                </div>
                <div class="team-metric-label">Assigned Projects</div>
                <div class="team-metric-line"></div>
            </div>

            <div class="team-metric-card" style="--metric-color:#059669;--metric-soft:#ECFDF5;">
                <div class="team-metric-top">
                    <div class="team-metric-icon"><i class="fas fa-play-circle"></i></div>
                    <div class="team-metric-value text-success">{{ $activeCount }}</div>
                </div>
                <div class="team-metric-label">Active Projects</div>
                <div class="team-metric-line"></div>
            </div>

            <div class="team-metric-card" style="--metric-color:#0284C7;--metric-soft:#E0F2FE;">
                <div class="team-metric-top">
                    <div class="team-metric-icon"><i class="fas fa-sitemap"></i></div>
                    <div class="team-metric-value" style="color:#0284C7;">{{ $teamsCount }}</div>
                </div>
                <div class="team-metric-label">Project Teams</div>
                <div class="team-metric-line"></div>
            </div>

            <div class="team-metric-card" style="--metric-color:#D97706;--metric-soft:#FEF3C7;">
                <div class="team-metric-top">
                    <div class="team-metric-icon"><i class="fas fa-users"></i></div>
                    <div class="team-metric-value" style="color:#D97706;">{{ $membersCount }}</div>
                </div>
                <div class="team-metric-label">Assigned Members</div>
                <div class="team-metric-line"></div>
            </div>
        </div>

        @if($projects->isNotEmpty())
        <!-- Search & Filter Toolbar -->
        <div class="prj-toolbar">
            <div class="prj-search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="myProjectSearch" class="prj-search-input" placeholder="Search by project name, code, lead or head...">
            </div>
            <div class="prj-status-pills">
                <button type="button" class="prj-filter-pill active" data-status="all">All ({{ $totalAssigned }})</button>
                <button type="button" class="prj-filter-pill" data-status="active">Active ({{ $activeCount }})</button>
                @if($projects->where('status', 'on_hold')->count() > 0)
                    <button type="button" class="prj-filter-pill" data-status="on_hold">On Hold</button>
                @endif
                @if($projects->where('status', 'completed')->count() > 0)
                    <button type="button" class="prj-filter-pill" data-status="completed">Completed</button>
                @endif
            </div>
        </div>
        @endif

        <div class="row" id="myProjectsGrid">
            @forelse($projects as $project)
                @php
                    $deliveryHeadName = optional(optional($project->deliveryHead)->user)->name ?? 'Unassigned';

                    $teamLeadNames = [];
                    foreach ($project->teams as $tm) {
                        if ($tm->teamLead && $tm->teamLead->user) {
                            $teamLeadNames[] = $tm->teamLead->user->name;
                        }
                    }
                    foreach ($project->activeAssignments as $asgn) {
                        $role = strtolower((string)($asgn->project_role ?? ''));
                        if (in_array($role, ['team_lead', 'team lead', 'project_lead', 'lead'], true) && $asgn->employee && $asgn->employee->user) {
                            $teamLeadNames[] = $asgn->employee->user->name;
                        }
                    }
                    $teamLeadNames = array_values(array_unique($teamLeadNames));
                    $totalMembersCount = $project->activeAssignments->count();

                    $statusKey = strtolower((string) ($project->status ?? 'active'));
                    $statusClass = match ($statusKey) {
                        'active' => 'badge-status-active',
                        'on_hold', 'paused' => 'badge-status-hold',
                        'completed' => 'badge-status-completed',
                        default => 'badge-status-default',
                    };
                    $statusLabel = strtoupper(str_replace('_', ' ', $statusKey));
                    $searchBlob = strtolower($project->name . ' ' . $project->project_code . ' ' . $deliveryHeadName . ' ' . implode(' ', $teamLeadNames));
                @endphp

                <div class="col-12 col-md-6 col-xl-4 mb-4 prj-grid-item" data-status="{{ $statusKey }}" data-search="{{ $searchBlob }}">
                    <div class="prj-card">
                        <div class="prj-card-accent"></div>
                        <div class="prj-card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge-code">
                                    <i class="fas fa-hashtag text-muted"></i>{{ $project->project_code }}
                                </span>
                                <span class="badge-status {{ $statusClass }}">
                                    <i class="fas fa-circle" style="font-size: 6px;"></i>{{ $statusLabel }}
                                </span>
                            </div>

                            <h4 class="prj-card-title">{{ $project->name }}</h4>
                            <p class="prj-card-desc">
                                {{ Str::limit($project->description ?: 'No project overview provided.', 95) }}
                            </p>

                            <div class="prj-meta-list">
                                <div class="prj-meta-item">
                                    <span class="prj-meta-label"><i class="fas fa-user-shield text-primary"></i> Delivery Head</span>
                                    <span class="prj-meta-value">{{ $deliveryHeadName }}</span>
                                </div>

                                <div class="prj-meta-item">
                                    <span class="prj-meta-label"><i class="fas fa-user-tie text-warning"></i> Team Lead</span>
                                    <span class="prj-meta-value">
                                        @if(!empty($teamLeadNames))
                                            <span class="badge-lead"><i class="fas fa-crown"></i>{{ implode(', ', $teamLeadNames) }}</span>
                                        @else
                                            <span class="text-muted font-weight-normal">Unassigned</span>
                                        @endif
                                    </span>
                                </div>

                                <div class="prj-meta-item">
                                    <span class="prj-meta-label"><i class="fas fa-users text-info"></i> Team Members</span>
                                    <span class="prj-meta-value">{{ $totalMembersCount }} {{ Str::plural('Member', $totalMembersCount) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Action Footer -->
                        <div class="prj-card-footer">
                            <a href="{{ route('projects.show', $project->id) }}" class="prj-btn-outline">
                                <i class="fas fa-chart-line"></i> Dashboard
                            </a>
                            <a href="{{ route('projects.hierarchy', $project->id) }}" class="prj-btn-gradient">
                                <i class="fas fa-sitemap"></i> Hierarchy Tree
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm text-center py-5" style="border-radius: 20px;">
                        <div class="card-body">
                            <div style="width: 70px; height: 70px; border-radius: 20px; background: #F4F2FF; color: var(--orb-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 12px;">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <h4 class="font-weight-bold text-dark mb-2">No Projects Assigned</h4>
                            <p class="text-muted mb-0">You are not currently assigned to any active project team.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        <div id="myProjectsNoMatch" class="card border-0 shadow-sm text-center py-5" style="border-radius: 20px; display: none;">
            <div class="card-body">
                <div style="width: 64px; height: 64px; border-radius: 18px; background: #F4F2FF; color: var(--orb-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 12px;">
                    <i class="fas fa-search"></i>
                </div>
                <h5 class="font-weight-bold text-dark mb-1">No Matching Projects</h5>
                <p class="text-muted mb-0">Try clearing your search or selecting a different status filter.</p>
            </div>
        </div>

    </div>
</div>
@endsection

@section('_script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('myProjectSearch');
    var filterPills = document.querySelectorAll('.prj-filter-pill');
    var gridItems = document.querySelectorAll('.prj-grid-item');
    var noMatchEl = document.getElementById('myProjectsNoMatch');

    if (!gridItems.length) return;

    var activeStatus = 'all';

    function applyFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var visibleCount = 0;

        gridItems.forEach(function (item) {
            var itemStatus = (item.getAttribute('data-status') || '').toLowerCase();
            var itemSearch = item.getAttribute('data-search') || '';
            var matchesStatus = activeStatus === 'all' || itemStatus === activeStatus;
            var matchesQuery = !q || itemSearch.indexOf(q) !== -1;

            if (matchesStatus && matchesQuery) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        if (noMatchEl) {
            noMatchEl.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            filterPills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');
            activeStatus = pill.getAttribute('data-status') || 'all';
            applyFilters();
        });
    });
});
</script>
@endsection
