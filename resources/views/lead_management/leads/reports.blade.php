@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Lead Operational Reports')

@section('_head')
@include('hrms.leave.shared.style')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
        --orb-secondary: {{ $branding['secondary_color'] ?? '#8600EE' }};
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
        padding: 22px 24px 48px;
        font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
    }

    .lm-hero {
        background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.22), transparent 35%),
                    linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        border-radius: 26px;
        padding: 26px 32px;
        margin-bottom: 20px;
        color: #fff;
        box-shadow: 0 14px 35px rgba(75, 0, 232, 0.18);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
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

    .lm-hero-btn-glass:hover {
        background: #ffffff;
        color: var(--orb-primary) !important;
        transform: translateY(-1px);
    }

    .lm-filter-card {
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-radius: 20px;
        padding: 18px 22px;
        margin-bottom: 22px;
        box-shadow: 0 10px 24px rgba(16, 24, 40, 0.045);
    }

    .lm-filter-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--orb-muted);
        margin-bottom: 5px;
        display: block;
    }

    .lm-btn-grad {
        height: 38px;
        padding: 0 18px;
        border-radius: 10px;
        border: none;
        background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        color: #fff !important;
        font-weight: 700;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 6px 14px rgba(75, 0, 232, 0.18);
    }

    .lm-btn-reset {
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid var(--orb-border);
        background: #fff;
        color: var(--orb-primary);
        font-weight: 700;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }

    .lm-btn-reset:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }

    .lm-btn-export {
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid var(--orb-border);
        background: #F8FAFC;
        color: var(--orb-text) !important;
        font-weight: 700;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none !important;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .lm-btn-export:hover {
        background: #fff;
        border-color: var(--orb-primary);
        color: var(--orb-primary) !important;
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.08);
        transform: translateY(-1px);
    }

    .lm-btn-export--csv i { color: #059669; }
    .lm-btn-export--pdf i { color: #DC2626; }
    .lm-btn-export--leads i { color: #0284C7; }
    .lm-btn-export--print i { color: #64748B; }

    .lm-metric-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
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
        min-height: 98px !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
    }

    .lm-card {
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-radius: 22px;
        box-shadow: 0 10px 26px rgba(16, 24, 40, 0.045);
        overflow: hidden;
        height: 100%;
    }

    .lm-card-head {
        padding: 16px 22px;
        border-bottom: 1px solid #EEF2F6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #fff;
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

    .lh-table {
        width: 100%;
        margin: 0;
    }

    .lh-table thead th {
        background: #F8FAFC;
        color: var(--orb-muted);
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 12px 18px;
        border-top: none;
        border-bottom: 1px solid var(--orb-border);
    }

    .lh-table tbody td {
        padding: 12px 18px;
        font-size: 13px;
        color: var(--orb-text);
        vertical-align: middle;
        border-color: #EEF2F6;
    }

    .lm-page select.select2-hidden-accessible {
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        pointer-events: none !important;
    }

    .lm-page .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid var(--orb-border) !important;
        border-radius: 10px !important;
        display: flex !important;
        align-items: center !important;
    }

    @media print {
        .lm-filter-card, .lm-hero-btn-glass { display: none !important; }
        .lm-page { padding: 0 !important; }
    }
    .lm-page .btn-primary {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%) !important;
        border: none !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(75, 0, 232, 0.22);
    }
    .lm-page .btn-primary:hover,
    .lm-page .btn-primary:focus {
        opacity: 0.94;
        color: #ffffff !important;
    }
</style>
@endsection

@section('_content')
@php
    $totals = $report['totals'];
    $periodText = (! empty($filters['created_from']) || ! empty($filters['created_to']))
        ? trim(($filters['created_from'] ?: 'Start') . ' to ' . ($filters['created_to'] ?: 'Today'))
        : 'All Time';

    $pipeByCurr = collect($totals['active_pipeline_value_by_currency'] ?? [])->filter(fn ($v) => $v > 0);
    $formatCompactAmount = function ($amount): string {
        $val = (float) $amount;
        if ($val >= 1000000000) return rtrim(rtrim(number_format($val / 1000000000, 2), '0'), '.') . 'B';
        if ($val >= 1000000) return rtrim(rtrim(number_format($val / 1000000, 2), '0'), '.') . 'M';
        if ($val >= 1000) return rtrim(rtrim(number_format($val / 1000, 1), '0'), '.') . 'K';
        return number_format($val, 0);
    };
    $pipeFullTooltip = $pipeByCurr->isNotEmpty()
        ? $pipeByCurr->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 0))->implode(' | ')
        : ($defaultCurrency . ' ' . number_format((float) ($totals['active_pipeline_value'] ?? 0), 0));
@endphp

<div class="lm-page">
    <div class="lm-hero">
        <div style="position: relative; z-index: 2;">
            <div class="text-uppercase font-weight-bold" style="font-size: 11px; opacity: .88; letter-spacing: .1em;">Lead Management • Reports • {{ $periodText }}</div>
            <h1 class="font-weight-bold m-0" style="font-size: 26px;">Operational Reports</h1>
            <p class="m-0 mt-1" style="font-size: 13.5px; opacity: .92;">Scoped pipeline conversion rates, owner/source breakdowns, and lost reason analysis.</p>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px; position: relative; z-index: 2;">
            <a href="{{ route('lead_management.dashboard') }}" class="lm-hero-btn-glass"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="{{ route('lead_management.leads.index') }}" class="lm-hero-btn-glass"><i class="fas fa-list-ul"></i> All Leads</a>
        </div>
    </div>

    <form method="GET" action="{{ route('lead_management.reports.index') }}" class="lm-filter-card">
        <div class="row align-items-end">
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="far fa-calendar-alt mr-1 text-primary"></i> From</label>
                <x-form.date-picker name="created_from" :value="$filters['created_from']" />
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="far fa-calendar-alt mr-1 text-primary"></i> To</label>
                <x-form.date-picker name="created_to" :value="$filters['created_to']" />
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="fas fa-user mr-1 text-primary"></i> Owner</label>
                <select name="owner_employee_id" class="form-control select2-searchable">
                    <option value="">All Owners</option>
                    @foreach($ownerOptions as $owner)
                        <option value="{{ $owner->id }}" @selected((string) $filters['owner_employee_id'] === (string) $owner->id)>{{ $owner->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="fas fa-bullhorn mr-1 text-primary"></i> Source</label>
                <select name="source" class="form-control select2-searchable">
                    <option value="">All Sources</option>
                    @foreach($sources as $k => $l)
                        <option value="{{ $k }}" @selected($filters['source'] === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="fas fa-tasks mr-1 text-primary"></i> Stage</label>
                <select name="stage" class="form-control select2-searchable">
                    <option value="">All Stages</option>
                    @foreach($stages as $k => $l)
                        <option value="{{ $k }}" @selected($filters['stage'] === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="fas fa-flag-checkered mr-1 text-primary"></i> Outcome</label>
                <select name="outcome" class="form-control select2-searchable">
                    <option value="">All Outcomes</option>
                    <option value="open" @selected($filters['outcome'] === 'open')>Open Pipeline</option>
                    <option value="won" @selected($filters['outcome'] === 'won')>Won</option>
                    <option value="lost" @selected($filters['outcome'] === 'lost')>Lost</option>
                    <option value="on_hold" @selected($filters['outcome'] === 'on_hold')>On Hold</option>
                </select>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 pt-3 border-top" style="gap: 10px;">
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                @if($canExport)
                    <a href="{{ route('lead_management.reports.export', request()->query()) }}" class="lm-btn-export lm-btn-export--csv">
                        <i class="fas fa-file-csv"></i> Report CSV
                    </a>
                    <a href="{{ route('lead_management.reports.pdf', request()->query()) }}" class="lm-btn-export lm-btn-export--pdf">
                        <i class="fas fa-file-pdf"></i> Report PDF
                    </a>
                    <a href="{{ route('lead_management.leads.export', request()->query()) }}" class="lm-btn-export lm-btn-export--leads">
                        <i class="fas fa-table"></i> Leads CSV
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="lm-btn-export lm-btn-export--print">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('lead_management.reports.index') }}" class="lm-btn-reset"><i class="fas fa-undo"></i> Reset</a>
                <button type="submit" class="lm-btn-grad"><i class="fas fa-chart-line"></i> Run Report</button>
            </div>
        </div>
    </form>

    <div class="lm-metric-grid">
        <div class="leave-metric-card" style="--metric-color:#4B00E8;--metric-soft:#F4F2FF;">
            <div class="leave-metric-top">
                <div class="leave-metric-icon"><i class="fas fa-layer-group"></i></div>
                <div class="leave-metric-value">{{ $totals['total_leads'] }}</div>
            </div>
            <div class="leave-metric-label">Total Leads ({{ $periodText }})</div>
            <div class="leave-metric-line"></div>
        </div>

        <div class="leave-metric-card" style="--metric-color:#10B981;--metric-soft:#ECFDF5;">
            <div class="leave-metric-top">
                <div class="leave-metric-icon"><i class="fas fa-trophy"></i></div>
                <div class="leave-metric-value">{{ $totals['win_rate_closed_pct'] }}%</div>
            </div>
            <div class="leave-metric-label">Win Rate ({{ $totals['won_count'] }}/{{ $totals['closed_denominator'] }} Closed • {{ $totals['win_rate_total_pct'] }}% Total)</div>
            <div class="leave-metric-line"></div>
        </div>

        <div class="leave-metric-card" style="--metric-color:#0284C7;--metric-soft:#E0F2FE;" title="{{ $pipeFullTooltip }}">
            <div class="leave-metric-top" style="align-items: flex-start; gap: 8px;">
                <div class="leave-metric-icon" style="flex-shrink: 0;"><i class="fas fa-coins"></i></div>
                @if($pipeByCurr->count() > 1)
                    <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 4px; max-height: 48px; overflow: hidden;">
                        @foreach($pipeByCurr as $curr => $val)
                            <span style="background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; border-radius: 6px; padding: 2px 6px; font-size: 11px; font-weight: 700; line-height: 1.2; white-space: nowrap;">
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

        <div class="leave-metric-card" style="--metric-color:#EF4444;--metric-soft:#FEF2F2;">
            <div class="leave-metric-top">
                <div class="leave-metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="leave-metric-value">{{ $totals['overdue_follow_ups'] }}</div>
            </div>
            <div class="leave-metric-label">Overdue Open Follow-ups</div>
            <div class="leave-metric-line"></div>
        </div>
    </div>

    {{-- Visual Analytics Charts Row --}}
    <div class="row mb-4">
        <div class="col-lg-5 mb-3 mb-lg-0">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-chart-bar"></i></span><span>Stage Breakdown Chart</span></h5>
                </div>
                <div class="p-3" style="height: 240px; position: relative;">
                    <canvas id="reportStageChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-3 mb-lg-0">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-chart-line"></i></span><span>Source Performance</span></h5>
                </div>
                <div class="p-3" style="height: 240px; position: relative;">
                    <canvas id="reportSourceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-calendar-alt"></i></span><span>Monthly Volume</span></h5>
                </div>
                <div class="p-3" style="height: 240px; position: relative;">
                    <canvas id="reportPeriodChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-stream"></i></span><span>By Stage</span></h5>
                    <span class="small text-muted font-weight-bold">{{ $totals['total_leads'] }} leads</span>
                </div>
                <div class="table-responsive">
                    <table class="lh-table table table-hover">
                        <thead><tr><th>Stage</th><th class="text-right">Leads</th><th class="text-right">Value</th></tr></thead>
                        <tbody>
                            @foreach($stages as $sKey => $sLabel)
                                @php
                                    $stEntry = $report['by_stage'][$sKey] ?? null;
                                    $stCount = (int) ($stEntry->lead_count ?? 0);
                                    $stVal = $stEntry
                                        ? collect($stEntry->value_by_currency ?? [])->filter(fn ($v) => $v > 0)->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' / ')
                                        : '';
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">{{ $sLabel }}</td>
                                    <td class="text-right"><span class="badge badge-pill {{ $stCount > 0 ? 'badge-primary' : 'badge-light border text-muted' }} px-2">{{ $stCount }}</span></td>
                                    <td class="text-right font-weight-semibold">{{ $stVal ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-bullhorn"></i></span><span>By Source</span></h5>
                </div>
                <div class="table-responsive">
                    <table class="lh-table table table-hover">
                        <thead><tr><th>Source</th><th class="text-right">Leads</th><th class="text-right">Won</th><th class="text-right">Lost</th><th class="text-right">Win %</th></tr></thead>
                        <tbody>
                            @forelse($report['by_source'] as $row)
                                @php
                                    $srcClosed = (int) $row->won_count + (int) $row->lost_count;
                                    $srcWinPct = $srcClosed > 0 ? round(((int) $row->won_count / $srcClosed) * 100, 1) : 0;
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">{{ $sources[$row->source] ?? $row->source }}</td>
                                    <td class="text-right font-weight-bold">{{ $row->lead_count }}</td>
                                    <td class="text-right"><span class="badge badge-success px-2">{{ $row->won_count }}</span></td>
                                    <td class="text-right"><span class="badge badge-danger px-2">{{ $row->lost_count }}</span></td>
                                    <td class="text-right font-weight-bold text-primary">{{ $srcWinPct }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center py-4">No data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon"><i class="fas fa-users"></i></span><span>By Owner</span></h5>
                </div>
                <div class="table-responsive">
                    <table class="lh-table table table-hover">
                        <thead><tr><th>Owner</th><th class="text-right">Leads</th><th class="text-right">Won</th><th class="text-right">Lost</th><th class="text-right">Active Value</th></tr></thead>
                        <tbody>
                            @forelse($report['by_owner'] as $row)
                                @php
                                    $ownerVal = collect($row->active_value_by_currency ?? [])
                                        ->filter(fn ($v) => $v > 0)
                                        ->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 2))
                                        ->implode(' / ');
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">{{ $row->owner_name }}</td>
                                    <td class="text-right font-weight-bold">{{ $row->lead_count }}</td>
                                    <td class="text-right text-success font-weight-bold">{{ $row->won_count }}</td>
                                    <td class="text-right text-danger font-weight-bold">{{ $row->lost_count }}</td>
                                    <td class="text-right font-weight-semibold">{{ $ownerVal ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center py-4">No data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title"><span class="lm-card-icon" style="background: #FEF3F2; color: #D92D20;"><i class="fas fa-times-circle"></i></span><span>Lost Reasons &amp; Monthly Created</span></h5>
                </div>
                <div class="table-responsive">
                    <table class="lh-table table table-hover mb-3">
                        <thead><tr><th>Lost Reason</th><th class="text-right">Count</th></tr></thead>
                        <tbody>
                            @forelse($report['lost_reasons'] as $lr)
                                <tr>
                                    <td class="font-weight-bold">{{ $lostReasons[$lr->lost_reason] ?? ($lr->lost_reason ?: 'Unspecified') }}</td>
                                    <td class="text-right font-weight-bold">{{ $lr->lead_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center py-3">No lost leads in selection.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-2 bg-light border-top border-bottom font-weight-bold small text-uppercase text-muted">Created by Period</div>
                <div class="table-responsive">
                    <table class="lh-table table table-hover">
                        <thead><tr><th>Month</th><th class="text-right">Created</th></tr></thead>
                        <tbody>
                            @forelse($report['created_by_period'] as $cp)
                                <tr><td class="font-weight-bold">{{ $cp->period }}</td><td class="text-right font-weight-bold">{{ $cp->lead_count }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center py-3">No records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('_script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    const stageLabels = {{ \Illuminate\Support\Js::from(array_values($stages)) }};
    const stageKeys = {{ \Illuminate\Support\Js::from(array_keys($stages)) }};
    const byStage = {{ \Illuminate\Support\Js::from($report['by_stage']) }};
    const stageCounts = stageKeys.map(k => (byStage[k] && byStage[k].lead_count) ? Number(byStage[k].lead_count) : 0);

    const bySource = {{ \Illuminate\Support\Js::from($report['by_source']) }};
    const sourcesMap = {{ \Illuminate\Support\Js::from($sources) }};

    const byPeriod = {{ \Illuminate\Support\Js::from($report['created_by_period']) }};

    const stageEl = document.getElementById('reportStageChart');
    if (stageEl) {
        new Chart(stageEl, {
            type: 'bar',
            data: {
                labels: stageLabels,
                datasets: [{
                    label: 'Leads',
                    data: stageCounts,
                    backgroundColor: ['#4B00E8', '#6366F1', '#0284C7', '#0EA5E9', '#8B5CF6', '#D946EF', '#F59E0B', '#10B981', '#EF4444'],
                    borderRadius: 6,
                    barPercentage: 0.65
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { font: { size: 10 } } } }
            }
        });
    }

    const sourceEl = document.getElementById('reportSourceChart');
    if (sourceEl) {
        new Chart(sourceEl, {
            type: 'bar',
            data: {
                labels: bySource.map(r => sourcesMap[r.source] || r.source),
                datasets: [
                    { label: 'Total', data: bySource.map(r => Number(r.lead_count)), backgroundColor: '#4B00E8', borderRadius: 5 },
                    { label: 'Won', data: bySource.map(r => Number(r.won_count)), backgroundColor: '#10B981', borderRadius: 5 },
                    { label: 'Lost', data: bySource.map(r => Number(r.lost_count)), backgroundColor: '#EF4444', borderRadius: 5 }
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

    const periodEl = document.getElementById('reportPeriodChart');
    if (periodEl) {
        new Chart(periodEl, {
            type: 'line',
            data: {
                labels: byPeriod.map(r => r.period),
                datasets: [{
                    label: 'Created',
                    data: byPeriod.map(r => Number(r.lead_count)),
                    borderColor: '#4B00E8',
                    backgroundColor: 'rgba(75, 0, 232, 0.12)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
})();
</script>
@endsection
