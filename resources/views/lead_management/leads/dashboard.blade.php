@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Lead Management Dashboard')

@section('_head')
@include('hrms.leave.shared.style')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
        --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
        --orb-bg: #F8FAFC;
        --orb-border: #E2E8F0;
        --orb-text: #0F172A;
        --orb-muted: #64748B;
        --orb-soft: rgba(75, 0, 232, 0.08);
    }

    body {
        background: var(--orb-bg) !important;
        overflow-x: hidden !important;
    }

    .lm-page {
        padding: 24px 24px 48px;
        font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
    }

    .lm-hero {
        background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.22), transparent 35%),
                    linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        position: relative;
        overflow: hidden;
        border-radius: 26px;
        padding: 28px 34px;
        margin-bottom: 24px;
        color: #fff;
        box-shadow: 0 14px 35px rgba(75, 0, 232, 0.18);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .lm-hero::after {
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

    .lm-hero-kicker {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        opacity: 0.88;
        margin-bottom: 4px;
    }

    .lm-hero h1 {
        font-size: 26px;
        font-weight: 900;
        margin: 0;
        color: #fff;
        letter-spacing: -0.02em;
    }

    .lm-hero p {
        margin: 6px 0 0;
        font-size: 13.5px;
        opacity: 0.92;
    }

    .lm-hero-btn-glass {
        height: 38px;
        padding: 0 16px;
        border-radius: 50px;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: #fff !important;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none !important;
        backdrop-filter: blur(8px);
        transition: all 0.2s ease;
    }

    .lm-hero-btn-glass:hover,
    .lm-hero-btn-glass.active {
        background: #ffffff;
        color: var(--orb-primary) !important;
        transform: translateY(-1px);
    }

    .lm-metric-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
        width: 100%;
    }

    @media (max-width: 1199px) {
        .lm-metric-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575px) {
        .lm-metric-grid {
            grid-template-columns: 1fr;
        }
    }

    .leave-metric-card {
        background: #FFFFFF !important;
        border: 1px solid #E7EAF3 !important;
        border-radius: 16px !important;
        padding: 14px 16px 12px !important;
        box-shadow: 0 10px 24px rgba(16, 24, 40, .055) !important;
        position: relative !important;
        overflow: hidden !important;
        min-height: 92px !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease !important;
    }

    .leave-metric-card:hover {
        transform: translateY(-3px) !important;
        box-shadow: 0 16px 32px rgba(75, 0, 232, .10) !important;
        border-color: rgba(75, 0, 232, .22) !important;
    }

    .leave-metric-link {
        text-decoration: none !important;
        color: inherit !important;
        display: block !important;
    }

    .lm-card {
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-radius: 22px;
        padding: 20px 22px;
        box-shadow: 0 10px 26px rgba(16, 24, 40, 0.045);
        height: 100%;
    }

    .lm-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 14px;
        margin-bottom: 14px;
        border-bottom: 1px solid #EEF2F6;
    }

    .lm-card-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 800;
        color: var(--orb-text);
        margin: 0;
    }

    .lm-card-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--orb-soft);
        color: var(--orb-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .lm-stage-row {
        display: block;
        padding: 10px 12px;
        border-radius: 12px;
        text-decoration: none !important;
        color: var(--orb-text);
        transition: background 0.15s ease;
        margin-bottom: 6px;
    }

    .lm-stage-row:hover {
        background: #F8F7FF;
        color: var(--orb-text);
    }

    .lm-progress-track {
        height: 6px;
        background: #EEF2F6;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 6px;
    }

    .lm-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
    }

    .lm-feed-item {
        padding: 12px 14px;
        border: 1px solid #EEF2F6;
        border-radius: 14px;
        background: #FCFCFD;
        margin-bottom: 10px;
    }

    .lm-feed-item:last-child {
        margin-bottom: 0;
    }
</style>
@endsection

@section('_content')
@php
    $viewData = ($activeView === 'management' && $dashboard['management'])
        ? $dashboard['management']
        : $dashboard['personal'];
    $kpis = $viewData['kpis'];
    $isPersonal = $activeView === 'personal';
    $registerRoute = $isPersonal ? 'lead_management.leads.my' : 'lead_management.leads.index';
    $maxStageCount = max(1, (int) collect($viewData['stage_distribution'])->max('count'));

    $pipeByCurr = collect($kpis['active_pipeline_value_by_currency'] ?? $kpis['active_pipeline_by_currency'] ?? [])->filter(fn ($v) => $v > 0);
    $formatCompactAmount = function ($amount): string {
        $val = (float) $amount;
        if ($val >= 1000000000) return rtrim(rtrim(number_format($val / 1000000000, 2), '0'), '.') . 'B';
        if ($val >= 1000000) return rtrim(rtrim(number_format($val / 1000000, 2), '0'), '.') . 'M';
        if ($val >= 1000) return rtrim(rtrim(number_format($val / 1000, 1), '0'), '.') . 'K';
        return number_format($val, 0);
    };
    $pipeFullTooltip = $pipeByCurr->isNotEmpty()
        ? $pipeByCurr->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 0))->implode(' | ')
        : ($defaultCurrency . ' ' . number_format((float) ($kpis['active_pipeline_value'] ?? 0), 0));
@endphp

<div class="lm-page">
    <div class="lm-hero">
        <div style="position: relative; z-index: 2;">
            <div class="lm-hero-kicker">Lead Management • {{ $isPersonal ? 'Personal View' : $dashboard['scope_label'] }}</div>
            <h1>Lead Dashboard</h1>
            <p>Scoped pipeline KPIs, stage distribution, follow-up alerts, and team activity.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px; position: relative; z-index: 2;">
            <a href="{{ route('lead_management.dashboard', ['view' => 'personal']) }}" class="lm-hero-btn-glass {{ $isPersonal ? 'active' : '' }}">
                <i class="fas fa-user"></i> Personal View
            </a>
            @if($dashboard['has_management_scope'])
                <a href="{{ route('lead_management.dashboard', ['view' => 'management']) }}" class="lm-hero-btn-glass {{ ! $isPersonal ? 'active' : '' }}">
                    <i class="fas fa-users"></i> Management View
                </a>
            @endif
            <a href="{{ route('lead_management.pipeline.index') }}" class="lm-hero-btn-glass">
                <i class="fas fa-columns"></i> Pipeline Board
            </a>
            @if($canViewReports)
                <a href="{{ route('lead_management.reports.index') }}" class="lm-hero-btn-glass">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
            @endif
            @if($canCreate)
                <a href="{{ route('lead_management.leads.create') }}" class="lm-hero-btn-glass">
                    <i class="fas fa-plus-circle"></i> New Lead
                </a>
            @endif
        </div>
    </div>

    {{-- 8 HRMS-Style Metric Cards --}}
    <div class="lm-metric-grid">
        <a href="{{ route($registerRoute) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#4B00E8;--metric-soft:#F4F2FF;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-layer-group"></i></div>
                    <div class="leave-metric-value">{{ $kpis['total_leads'] }}</div>
                </div>
                <div class="leave-metric-label">Total Leads</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['stage' => 'new']) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#0284C7;--metric-soft:#E0F2FE;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-star"></i></div>
                    <div class="leave-metric-value">{{ $kpis['new_leads'] }}</div>
                </div>
                <div class="leave-metric-label">New Leads</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['outcome' => 'open']) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#7C3AED;--metric-soft:#F4F2FF;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-bolt"></i></div>
                    <div class="leave-metric-value">{{ $kpis['active_leads'] }}</div>
                </div>
                <div class="leave-metric-label">Active Leads</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['outcome' => 'open']) }}" class="leave-metric-link" title="{{ $pipeFullTooltip }}">
            <div class="leave-metric-card" style="--metric-color:#059669;--metric-soft:#ECFDF5;">
                <div class="leave-metric-top" style="align-items: flex-start; gap: 8px;">
                    <div class="leave-metric-icon" style="flex-shrink: 0;"><i class="fas fa-coins"></i></div>
                    @if($pipeByCurr->count() > 1)
                        <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 4px; max-height: 48px; overflow: hidden;">
                            @foreach($pipeByCurr as $curr => $val)
                                <span style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 6px; padding: 2px 6px; font-size: 11px; font-weight: 700; line-height: 1.2; white-space: nowrap;">
                                    {{ $curr }} {{ $formatCompactAmount($val) }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="leave-metric-value" style="font-size: 21px !important;">
                            {{ $pipeByCurr->isNotEmpty() ? ($pipeByCurr->keys()->first() . ' ' . $formatCompactAmount($pipeByCurr->first())) : ($defaultCurrency . ' 0') }}
                        </div>
                    @endif
                </div>
                <div class="leave-metric-label">Active Pipeline Value</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route('lead_management.follow-ups.index', ['status' => 'due_today', 'my_only' => $isPersonal ? 1 : 0]) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#0EA5E9;--metric-soft:#E0F2FE;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-calendar-day"></i></div>
                    <div class="leave-metric-value">{{ $kpis['due_today'] }}</div>
                </div>
                <div class="leave-metric-label">Follow-ups Due Today</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['overdue_follow_up' => 1]) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#EF4444;--metric-soft:#FEF2F2;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="leave-metric-value">{{ $kpis['overdue_follow_ups'] }}</div>
                </div>
                <div class="leave-metric-label">Overdue Follow-ups</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['stage' => 'won']) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#10B981;--metric-soft:#ECFDF5;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-trophy"></i></div>
                    <div class="leave-metric-value">{{ $kpis['won_leads'] }}</div>
                </div>
                <div class="leave-metric-label">Won Leads</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>

        <a href="{{ route($registerRoute, ['stage' => 'lost']) }}" class="leave-metric-link">
            <div class="leave-metric-card" style="--metric-color:#64748B;--metric-soft:#F1F5F9;">
                <div class="leave-metric-top">
                    <div class="leave-metric-icon"><i class="fas fa-times-circle"></i></div>
                    <div class="leave-metric-value">{{ $kpis['lost_leads'] }}</div>
                </div>
                <div class="leave-metric-label">Lost Leads</div>
                <div class="leave-metric-line"></div>
            </div>
        </a>
    </div>

    {{-- Interactive Charts Row --}}
    <div class="row mb-3">
        <div class="col-lg-5 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-chart-bar"></i></span>
                        <span>Pipeline Stage Chart</span>
                    </h5>
                    <span class="badge badge-light border">Win Rate: {{ $kpis['win_rate_pct'] ?? 0 }}%</span>
                </div>
                <div style="height: 250px; position: relative;">
                    <canvas id="leadStageChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-chart-line"></i></span>
                        <span>6-Month Lead Trend</span>
                    </h5>
                    <span class="small text-muted">Created vs Won/Lost</span>
                </div>
                <div style="height: 250px; position: relative;">
                    <canvas id="leadTrendChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-chart-pie"></i></span>
                        <span>Leads by Source</span>
                    </h5>
                </div>
                <div style="height: 250px; position: relative;">
                    <canvas id="leadSourceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Stage Distribution, Due/Overdue Follow-ups, Recent Activity --}}
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-stream"></i></span>
                        <span>Stage Distribution</span>
                    </h5>
                    <span class="small text-muted font-weight-bold">{{ $kpis['total_leads'] }} total</span>
                </div>

                @foreach($viewData['stage_distribution'] as $row)
                    @php
                        $pct = $row['count'] > 0 ? round(($row['count'] / $maxStageCount) * 100) : 0;
                        $stageCurrencies = collect($row['value_by_currency'] ?? [])->filter(fn ($v) => $v > 0);
                        $stageValText = $stageCurrencies->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 0))->implode(' / ');
                    @endphp
                    <a href="{{ route($registerRoute, ['stage' => $row['stage']]) }}" class="lm-stage-row">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold small">{{ $row['label'] }}</span>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                @if($stageValText !== '')
                                    <span class="small text-muted font-weight-semibold">{{ $stageValText }}</span>
                                @endif
                                <span class="badge badge-pill {{ $row['count'] > 0 ? 'badge-primary' : 'badge-light border text-muted' }} px-2">{{ $row['count'] }}</span>
                            </div>
                        </div>
                        <div class="lm-progress-track">
                            <div class="lm-progress-fill" style="width: {{ $pct }}%;"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon" style="background: #FEF3F2; color: #D92D20;"><i class="fas fa-clock"></i></span>
                        <span>Due &amp; Overdue Follow-ups</span>
                    </h5>
                    <a href="{{ route('lead_management.follow-ups.index', ['status' => 'overdue']) }}" class="small font-weight-bold">View All</a>
                </div>

                @forelse($viewData['due_and_overdue'] as $fu)
                    @php $isOverdue = $fu->due_at && $fu->due_at->lt(now(config('app.timezone', 'Asia/Kolkata'))); @endphp
                    <div class="lm-feed-item" style="{{ $isOverdue ? 'border-color: #FECDCA; background: #FEF3F2;' : '' }}">
                        <div class="d-flex justify-content-between align-items-start" style="gap: 8px;">
                            <a href="{{ route('lead_management.leads.show', $fu->lead_id) }}" class="font-weight-bold text-dark small">
                                <span class="text-primary">{{ optional($fu->lead)->lead_code }}</span> — {{ $fu->title }}
                            </a>
                            <span class="badge {{ $isOverdue ? 'badge-danger' : 'badge-info' }} px-2">{{ $isOverdue ? 'Overdue' : 'Due Today' }}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            <i class="far fa-calendar mr-1"></i>{{ $fu->due_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                            • {{ optional(optional($fu->assignee)->user)->name ?? 'Owner' }}
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                        <p class="small mb-0">All caught up! No due or overdue follow-ups.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-comments"></i></span>
                        <span>Recent Activity</span>
                    </h5>
                </div>

                @forelse($viewData['recent_activities'] as $act)
                    <div class="lm-feed-item">
                        <div class="d-flex justify-content-between align-items-start" style="gap: 8px;">
                            <a href="{{ route('lead_management.leads.show', $act->lead_id) }}" class="font-weight-bold text-dark small">
                                <span class="text-primary">{{ optional($act->lead)->lead_code }}</span> — {{ $act->subject }}
                            </a>
                            <span class="badge badge-light border">{{ ucwords(str_replace('_', ' ', $act->activity_type)) }}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            {{ optional(optional($act->employee)->user)->name ?? optional($act->creator)->name ?? 'System' }}
                            • {{ $act->activity_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-inbox fa-2x mb-2"></i>
                        <p class="small mb-0">No recent activity logged yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @if(! $isPersonal && ! empty($viewData['top_owners']) && $viewData['top_owners']->isNotEmpty())
        <div class="row mt-3">
            <div class="col-12">
                <div class="lm-card">
                    <div class="lm-card-head">
                        <h5 class="lm-card-title">
                            <span class="lm-card-icon"><i class="fas fa-users"></i></span>
                            <span>Top Lead Owners Performance</span>
                        </h5>
                        <a href="{{ route('lead_management.reports.index') }}" class="small font-weight-bold">Full Report →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead style="background: #F8FAFC;">
                                <tr>
                                    <th>Owner</th>
                                    <th class="text-right">Total Leads</th>
                                    <th class="text-right">Won</th>
                                    <th class="text-right">Active Pipeline Value ({{ $defaultCurrency }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($viewData['top_owners'] as $ownerRow)
                                    <tr>
                                        <td class="font-weight-bold">{{ $ownerRow->owner_name }}</td>
                                        <td class="text-right font-weight-bold">{{ $ownerRow->lead_count }}</td>
                                        <td class="text-right text-success font-weight-bold">{{ $ownerRow->won_count }}</td>
                                        <td class="text-right">{{ number_format((float) $ownerRow->active_value, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@section('_script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    const stageData = {{ \Illuminate\Support\Js::from(array_values($viewData['stage_distribution'])) }};
    const trendData = {{ \Illuminate\Support\Js::from($viewData['monthly_trend'] ?? ['labels' => [], 'created' => [], 'won' => [], 'lost' => []]) }};
    const sourceData = {{ \Illuminate\Support\Js::from($viewData['source_breakdown'] ?? ['labels' => [], 'counts' => []]) }};

    const stageCtx = document.getElementById('leadStageChart');
    if (stageCtx) {
        new Chart(stageCtx, {
            type: 'bar',
            data: {
                labels: stageData.map(s => s.label),
                datasets: [{
                    label: 'Leads',
                    data: stageData.map(s => s.count),
                    backgroundColor: ['#4B00E8', '#6366F1', '#0284C7', '#0EA5E9', '#8B5CF6', '#D946EF', '#F59E0B', '#10B981', '#EF4444'],
                    borderRadius: 6,
                    barPercentage: 0.65
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { font: { size: 10 } } }
                }
            }
        });
    }

    const trendCtx = document.getElementById('leadTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: trendData.labels,
                datasets: [
                    { label: 'Created', data: trendData.created, backgroundColor: '#4B00E8', borderRadius: 5 },
                    { label: 'Won', data: trendData.won, backgroundColor: '#10B981', borderRadius: 5 },
                    { label: 'Lost', data: trendData.lost, backgroundColor: '#EF4444', borderRadius: 5 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const sourceCtx = document.getElementById('leadSourceChart');
    if (sourceCtx) {
        new Chart(sourceCtx, {
            type: 'doughnut',
            data: {
                labels: sourceData.labels.length ? sourceData.labels : ['No Data'],
                datasets: [{
                    data: sourceData.counts.length ? sourceData.counts : [1],
                    backgroundColor: sourceData.counts.length
                        ? ['#4B00E8', '#FF5252', '#0EA5E9', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#64748B']
                        : ['#E2E8F0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
            }
        });
    }
})();
</script>
@endsection
