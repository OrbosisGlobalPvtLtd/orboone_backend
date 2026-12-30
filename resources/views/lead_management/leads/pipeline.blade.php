@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Lead Pipeline Board')

@section('_head')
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
        margin-bottom: 18px;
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

    .lm-input {
        height: 38px !important;
        border-radius: 10px !important;
        border: 1px solid var(--orb-border) !important;
        font-size: 13px !important;
        font-weight: 600 !important;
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
        color: var(--orb-muted);
        font-weight: 700;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none !important;
    }

    .lm-toggle-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid var(--orb-border);
        background: #F8FAFC;
        font-size: 12px;
        font-weight: 700;
        color: var(--orb-text);
        cursor: pointer;
        margin: 0;
    }

    /* Stage Summary Strip */
    .lm-stage-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .lm-stage-chip {
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-radius: 14px;
        padding: 10px 14px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.035);
        cursor: pointer;
        transition: all 0.16s ease;
        text-decoration: none !important;
        color: var(--orb-text);
    }

    .lm-stage-chip:hover,
    .lm-stage-chip.active {
        border-color: var(--chip-color, var(--orb-primary));
        background: #FAF9FF;
        transform: translateY(-1px);
    }

    .lm-stage-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--chip-color, var(--orb-primary));
    }

    /* Responsive 3-Column Pipeline Grid (Equal Height Lanes) */
    .lm-board-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        align-items: stretch;
    }

    @media (max-width: 1199px) {
        .lm-board-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .lm-board-grid {
            grid-template-columns: 1fr;
        }
    }

    .lm-col-cards {
        flex: 1;
        display: flex;
        flex-direction: column;
        max-height: 540px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .lm-col.is-drag-over {
        box-shadow: 0 0 0 2px var(--col-color, #4B00E8), 0 12px 28px rgba(75, 0, 232, 0.12);
        background: #FAF9FF;
    }

    .lm-col-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
        padding-bottom: 12px;
        border-bottom: 1px solid #EEF2F6;
    }

    .lm-col-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--orb-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .lm-col-count {
        min-width: 28px;
        height: 28px;
        border-radius: 999px;
        background: var(--col-soft, #F4F2FF);
        color: var(--col-color, #4B00E8);
        font-weight: 800;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px;
    }

    .lm-card {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 14px 15px;
        margin-bottom: 12px;
        transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
    }

    .lm-card:last-child {
        margin-bottom: 0;
    }

    .lm-card:hover {
        background: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(75, 0, 232, 0.08);
        border-color: rgba(75, 0, 232, 0.25);
    }

    .lm-card.is-overdue {
        border-left: 4px solid #EF4444;
        background: #FFF9F9;
    }

    .lm-avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--orb-soft);
        color: var(--orb-primary);
        font-size: 10.5px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .lm-chip-meta {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #E2E8F0;
        color: #334155;
    }

    .lm-col {
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-top: 4px solid var(--col-color, #4B00E8);
        border-radius: 20px;
        padding: 16px;
        box-shadow: 0 10px 26px rgba(16, 24, 40, 0.045);
        display: flex;
        flex-direction: column;
        min-height: 300px;
    }

    .lm-empty-col {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border: 1.5px dashed #CBD5E1;
        border-radius: 14px;
        padding: 28px 14px;
        text-align: center;
        color: #94A3B8;
        font-size: 12.5px;
        font-weight: 600;
        background: #FAFBFD;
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

    .lm-card .select2-container--default .select2-selection--single {
        height: 30px !important;
        border-radius: 8px !important;
        font-size: 11.5px !important;
    }

    .lm-card .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 28px !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
    }

    .lm-card .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 28px !important;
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
    $stageColors = [
        'new' => ['color' => '#4B00E8', 'soft' => '#F4F2FF'],
        'contacted' => ['color' => '#0284C7', 'soft' => '#E0F2FE'],
        'qualified' => ['color' => '#0EA5E9', 'soft' => '#E0F2FE'],
        'meeting_scheduled' => ['color' => '#8B5CF6', 'soft' => '#F3E8FF'],
        'proposal_sent' => ['color' => '#D946EF', 'soft' => '#FAE8FF'],
        'negotiation' => ['color' => '#F59E0B', 'soft' => '#FEF3C7'],
        'on_hold' => ['color' => '#64748B', 'soft' => '#F1F5F9'],
        'won' => ['color' => '#10B981', 'soft' => '#ECFDF5'],
        'lost' => ['color' => '#EF4444', 'soft' => '#FEF2F2'],
    ];
@endphp

<div class="lm-page">
    <div class="lm-hero">
        <div style="position: relative; z-index: 2;">
            <div class="text-uppercase font-weight-bold" style="font-size: 11px; opacity: .88; letter-spacing: .1em;">Lead Management • Pipeline</div>
            <h1 class="font-weight-bold m-0" style="font-size: 26px;">Pipeline Board</h1>
            <p class="m-0 mt-1" style="font-size: 13.5px; opacity: .92;">Manage deal progression across stages within your authorized access scope.</p>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px; position: relative; z-index: 2;">
            <a href="{{ route('lead_management.dashboard') }}" class="lm-hero-btn-glass"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="{{ route('lead_management.leads.index') }}" class="lm-hero-btn-glass"><i class="fas fa-list-ul"></i> All Leads</a>
            @if($canCreate)
                <a href="{{ route('lead_management.leads.create') }}" class="lm-hero-btn-glass"><i class="fas fa-plus-circle"></i> New Lead</a>
            @endif
        </div>
    </div>

    @include('components.alerts')

    <form method="GET" action="{{ route('lead_management.pipeline.index') }}" class="lm-filter-card">
        <div class="row align-items-end">
            <div class="col-lg-3 col-md-6 mb-2">
                <label class="lm-filter-label"><i class="fas fa-search mr-1 text-primary"></i> Search</label>
                <input type="text" name="search" class="form-control lm-input" value="{{ $filters['search'] }}" placeholder="Lead ID, company, contact">
            </div>
            <div class="col-lg-2 col-md-3 mb-2">
                <label class="lm-filter-label"><i class="fas fa-user mr-1 text-primary"></i> Owner</label>
                <select name="owner_employee_id" class="form-control select2-searchable">
                    <option value="">All Owners</option>
                    @foreach($ownerOptions as $owner)
                        <option value="{{ $owner->id }}" @selected((string) $filters['owner_employee_id'] === (string) $owner->id)>{{ $owner->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-3 mb-2">
                <label class="lm-filter-label"><i class="fas fa-bullhorn mr-1 text-primary"></i> Source</label>
                <select name="source" class="form-control select2-searchable">
                    <option value="">All Sources</option>
                    @foreach($sources as $key => $label)
                        <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label class="lm-filter-label"><i class="far fa-calendar-alt mr-1 text-primary"></i> Created From</label>
                <x-form.date-picker name="created_from" :value="$filters['created_from']" />
            </div>
            <div class="col-lg-3 col-md-8 mb-2 d-flex align-items-center justify-content-lg-end" style="gap: 8px;">
                <button type="submit" class="lm-btn-grad"><i class="fas fa-filter"></i> Apply</button>
                <a href="{{ route('lead_management.pipeline.index') }}" class="lm-btn-reset"><i class="fas fa-undo"></i> Reset</a>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2 pt-2 border-top" style="gap: 8px;">
            <span class="small font-weight-bold text-muted mr-1">Include Closed / Paused:</span>
            <label class="lm-toggle-pill"><input type="checkbox" name="include_on_hold" value="1" @checked($filters['include_on_hold']) onchange="this.form.submit()"> On Hold</label>
            <label class="lm-toggle-pill"><input type="checkbox" name="include_won" value="1" @checked($filters['include_won']) onchange="this.form.submit()"> Won</label>
            <label class="lm-toggle-pill"><input type="checkbox" name="include_lost" value="1" @checked($filters['include_lost']) onchange="this.form.submit()"> Lost</label>
        </div>
    </form>

    {{-- Stage Summary Strip --}}
    <div class="lm-stage-strip">
        <button type="button" class="lm-stage-chip active" data-filter-stage="all" style="--chip-color: #4B00E8;">
            <span class="lm-stage-dot"></span>
            <span class="font-weight-bold small">All Stages</span>
            <span class="badge badge-light border">{{ collect($columns)->sum('total_count') }}</span>
        </button>
        @foreach($columns as $stageKey => $col)
            @php $sc = $stageColors[$stageKey]['color'] ?? '#4B00E8'; @endphp
            <button type="button" class="lm-stage-chip" data-filter-stage="{{ $stageKey }}" style="--chip-color: {{ $sc }};">
                <span class="lm-stage-dot"></span>
                <span class="font-weight-bold small">{{ $col['label'] }}</span>
                <span class="badge badge-light border">{{ $col['total_count'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- 3-Column Responsive Pipeline Grid --}}
    <div class="lm-board-grid">
        @foreach($columns as $stageKey => $col)
            @php
                $colColor = $stageColors[$stageKey]['color'] ?? '#4B00E8';
                $colSoft = $stageColors[$stageKey]['soft'] ?? '#F4F2FF';
            @endphp
            <div class="lm-col" style="--col-color: {{ $colColor }}; --col-soft: {{ $colSoft }};" data-stage="{{ $stageKey }}">
                <div class="lm-col-head">
                    <div>
                        <div class="lm-col-title">
                            <span class="lm-stage-dot" style="--chip-color: {{ $colColor }};"></span>
                            <span>{{ $col['label'] }}</span>
                        </div>
                        <div class="small text-muted font-weight-semibold mt-1">
                            Pipeline:
                            @forelse($col['total_value_by_currency'] as $currency => $amount)
                                {{ $currency }} {{ number_format($amount, 0) }}@if(!$loop->last), @endif
                            @empty
                                —
                            @endforelse
                        </div>
                    </div>
                    <span class="lm-col-count">{{ $col['total_count'] }}</span>
                </div>

                <div class="lm-col-cards" id="col-cards-{{ $stageKey }}">
                    @forelse($col['leads'] as $lead)
                        @php
                            $isOverdue = ($lead->overdue_follow_ups_count ?? 0) > 0 && ! in_array($lead->stage, ['won', 'lost'], true);
                            $ownerName = optional(optional($lead->owner)->user)->name ?? 'Unassigned';
                            $initials = collect(explode(' ', $ownerName))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                            $canChangeStage = $canChangeStageMap[$lead->id] ?? false;
                            $canClose = $canCloseMap[$lead->id] ?? false;
                            $canMove = ($canChangeStage || $canClose)
                                && ! in_array($lead->stage, ['won', 'lost', 'on_hold'], true)
                                && $lead->conversion_status !== 'converted';
                            $cardShowUrl = route('lead_management.leads.show', ['lead' => $lead->id, 'return_url' => request()->getRequestUri()]);
                        @endphp
                        <div class="lm-card {{ $isOverdue ? 'is-overdue' : '' }}"
                            @if($canMove)
                                draggable="true"
                                data-lead-id="{{ $lead->id }}"
                                data-current-stage="{{ $lead->stage }}"
                                data-stage-url="{{ route('lead_management.leads.stage', $lead->id) }}"
                                data-show-url="{{ $cardShowUrl }}"
                                data-version="{{ $lead->version }}"
                                data-can-change-stage="{{ $canChangeStage ? 'true' : 'false' }}"
                                data-can-close="{{ $canClose ? 'true' : 'false' }}"
                                style="cursor: grab;"
                            @endif>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <a href="{{ $cardShowUrl }}" class="badge badge-light border font-weight-bold" style="color: var(--orb-primary); font-size: 11px;">
                                    {{ $lead->lead_code }}
                                </a>
                                @if($isOverdue)
                                    <span class="badge badge-danger px-2" style="font-size: 10px;">Overdue</span>
                                @elseif($lead->priority === 'urgent' || $lead->priority === 'high')
                                    <span class="badge badge-warning px-2" style="font-size: 10px;">{{ ucfirst($lead->priority) }}</span>
                                @endif
                            </div>

                            <div class="font-weight-bold text-dark mt-1" style="font-size: 15px; line-height: 1.25;">{{ $lead->company_name }}</div>
                            <div class="small text-muted mb-2">{{ $lead->full_name }}</div>

                            <div class="d-flex align-items-center mb-2" style="gap: 8px;">
                                <span class="lm-avatar">{{ $initials ?: 'U' }}</span>
                                <span class="small font-weight-semibold text-dark">{{ $ownerName }}</span>
                            </div>

                            <div class="d-flex flex-wrap mb-2" style="gap: 6px;">
                                @if($lead->estimated_value !== null)
                                    <span class="lm-chip-meta text-dark font-weight-bold">
                                        <i class="fas fa-coins text-success"></i>
                                        {{ $lead->currency ?? 'INR' }} {{ number_format((float) $lead->estimated_value, 0) }}
                                    </span>
                                @endif
                                @if($lead->expected_close_date)
                                    <span class="lm-chip-meta">
                                        <i class="far fa-calendar text-muted"></i>
                                        {{ $lead->expected_close_date->format('d M Y') }}
                                    </span>
                                @endif
                                @if($lead->next_follow_up_at)
                                    <span class="lm-chip-meta {{ $isOverdue ? 'text-danger border-danger' : '' }}">
                                        <i class="far fa-clock {{ $isOverdue ? 'text-danger' : 'text-info' }}"></i>
                                        {{ $lead->next_follow_up_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M, h:i A') }}
                                    </span>
                                @endif
                            </div>

                            @if($lead->stage === 'won')
                                <div class="mb-2">
                                    <span class="badge badge-light border" style="font-size: 10.5px;">
                                        Conversion: {{ ucfirst(str_replace('_', ' ', $lead->conversion_status)) }}
                                    </span>
                                </div>
                            @endif

                            <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="gap: 8px;">
                                <a href="{{ $cardShowUrl }}" class="btn btn-xs btn-outline-primary px-2 py-1 font-weight-bold" style="font-size: 11.5px; border-radius: 8px;">
                                    <i class="fas fa-eye mr-1"></i> Open
                                </a>
                                @if($canMove)
                                    <form method="POST" action="{{ route('lead_management.leads.stage', $lead->id) }}" class="flex-grow-1">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $lead->version }}">
                                        <input type="hidden" name="return_url" value="{{ request()->getRequestUri() }}">
                                        <select name="stage" class="form-control form-control-sm select2-searchable lm-card-stage-select" data-current-stage="{{ $lead->stage }}" data-show-url="{{ $cardShowUrl }}" data-allow-clear="false">
                                            @if(!$canChangeStage)
                                                <option value="{{ $lead->stage }}" selected>{{ $stages[$lead->stage] }}</option>
                                            @endif
                                            @if($canChangeStage)
                                                @foreach(\App\Services\LeadManagement\LeadAnalyticsService::ACTIVE_STAGES as $sKey)
                                                    <option value="{{ $sKey }}" @selected($lead->stage === $sKey)>{{ $stages[$sKey] }}</option>
                                                @endforeach
                                            @endif
                                            @if($canClose)
                                                <option value="on_hold">On Hold (Details)...</option>
                                                <option value="won">Won (Details)...</option>
                                                <option value="lost">Lost (Details)...</option>
                                            @endif
                                        </select>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="lm-empty-col">
                            <i class="fas fa-inbox d-block mb-1"></i>
                            No leads in this stage
                        </div>
                    @endforelse
                </div>

                @if($col['has_more'])
                    <button type="button"
                        class="btn btn-sm btn-outline-primary btn-block mt-2 font-weight-bold lm-load-more"
                        data-stage="{{ $stageKey }}"
                        data-next-page="2"
                        style="border-radius: 10px;">
                        Load More
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection

@section('_script')
<script>
if (window.jQuery) {
    window.jQuery(document).on('change', '.lm-card-stage-select', function () {
        const val = this.value;
        const current = this.dataset.currentStage;
        const showUrl = this.dataset.showUrl;
        if (['won', 'lost', 'on_hold', 'proposal_sent'].includes(val)) {
            const target = new URL(showUrl, window.location.origin);
            target.searchParams.set('target_stage', val);
            window.location.href = target.toString();
        } else if (val && val !== current) {
            this.form.submit();
        }
    });
}

let draggedCard = null;
document.addEventListener('dragstart', function (e) {
    const card = e.target.closest('.lm-card[draggable="true"]');
    if (!card) return;
    draggedCard = card;
    card.style.opacity = '0.6';
});
document.addEventListener('dragend', function (e) {
    const card = e.target.closest('.lm-card[draggable="true"]');
    if (card) card.style.opacity = '1';
    draggedCard = null;
});

document.querySelectorAll('.lm-col').forEach(function (col) {
    col.addEventListener('dragover', function (e) {
        if (!draggedCard) return;
        e.preventDefault();
        this.classList.add('is-drag-over');
    });
    col.addEventListener('dragleave', function () {
        this.classList.remove('is-drag-over');
    });
    col.addEventListener('drop', function (e) {
        e.preventDefault();
        this.classList.remove('is-drag-over');
        if (!draggedCard) return;

        const targetStage = this.dataset.stage;
        const currentStage = draggedCard.dataset.currentStage;
        if (!targetStage || targetStage === currentStage) return;

        if (['won', 'lost', 'on_hold', 'proposal_sent'].includes(targetStage)) {
            const needsClose = ['won', 'lost', 'on_hold'].includes(targetStage);
            if ((needsClose && draggedCard.dataset.canClose !== 'true')
                || (!needsClose && draggedCard.dataset.canChangeStage !== 'true')) return;
            const target = new URL(draggedCard.dataset.showUrl, window.location.origin);
            target.searchParams.set('target_stage', targetStage);
            window.location.href = target.toString();
            return;
        }
        if (draggedCard.dataset.canChangeStage !== 'true') return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = draggedCard.dataset.stageUrl;
        form.innerHTML = `<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="stage" value="${targetStage}"><input type="hidden" name="version" value="${draggedCard.dataset.version}"><input type="hidden" name="return_url" value="${escHtml(window.location.pathname + window.location.search)}">`;
        document.body.appendChild(form);
        form.submit();
    });
});

document.querySelectorAll('.lm-stage-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
        document.querySelectorAll('.lm-stage-chip').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const target = this.dataset.filterStage;
        document.querySelectorAll('.lm-col').forEach(function (col) {
            col.style.display = (target === 'all' || col.dataset.stage === target) ? 'flex' : 'none';
        });
    });
});

const activeStagesList = @json(collect(\App\Services\LeadManagement\LeadAnalyticsService::ACTIVE_STAGES)->mapWithKeys(fn ($k) => [$k => $stages[$k]])->all());
const allLeadStages = @json($stages);

function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

document.querySelectorAll('.lm-load-more').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        const stage = this.dataset.stage;
        const page = parseInt(this.dataset.nextPage || '2', 10);
        const url = new URL(@json(url('/lead-management/pipeline/column')) + '/' + stage);
        const currentParams = new URLSearchParams(window.location.search);
        currentParams.forEach((v, k) => url.searchParams.set(k, v));
        url.searchParams.set('page', String(page));
        url.searchParams.set('return_url', window.location.pathname + window.location.search);

        this.disabled = true;
        try {
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const container = document.getElementById('col-cards-' + stage);
            (data.cards || []).forEach(c => {
                const canChangeStage = Boolean(c.can_change_stage);
                const canClose = Boolean(c.can_close);
                const canMove = (canChangeStage || canClose) && !['won', 'lost', 'on_hold'].includes(c.stage) && c.conversion_status !== 'converted';
                const div = document.createElement('div');
                div.className = 'lm-card' + (c.is_overdue ? ' is-overdue' : '');
                if (canMove) {
                    div.draggable = true;
                    div.dataset.leadId = String(c.id);
                    div.dataset.currentStage = c.stage;
                    div.dataset.stageUrl = c.stage_url;
                    div.dataset.showUrl = c.show_url;
                    div.dataset.version = String(c.version);
                    div.dataset.canChangeStage = canChangeStage ? 'true' : 'false';
                    div.dataset.canClose = canClose ? 'true' : 'false';
                    div.style.cursor = 'grab';
                }

                let stageSelectHtml = '';
                if (canMove) {
                    const opts = (canChangeStage ? Object.entries(activeStagesList).map(([k, label]) =>
                        `<option value="${escHtml(k)}" ${c.stage === k ? 'selected' : ''}>${escHtml(label)}</option>`
                    ).join('') : `<option value="${escHtml(c.stage)}" selected>${escHtml(allLeadStages[c.stage] || c.stage)}</option>`)
                        + (canClose ? '<option value="on_hold">On Hold (Details)...</option><option value="won">Won (Details)...</option><option value="lost">Lost (Details)...</option>' : '');
                    stageSelectHtml = `<form method="POST" action="${escHtml(c.stage_url)}" class="flex-grow-1"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="version" value="${escHtml(String(c.version))}"><input type="hidden" name="return_url" value="${escHtml(window.location.pathname + window.location.search)}"><select name="stage" class="form-control form-control-sm select2-searchable lm-card-stage-select" data-current-stage="${escHtml(c.stage)}" data-show-url="${escHtml(c.show_url)}" data-allow-clear="false">${opts}</select></form>`;
                }

                div.innerHTML = `<div class="d-flex justify-content-between align-items-center mb-1"><a href="${escHtml(c.show_url)}" class="badge badge-light border font-weight-bold" style="color:var(--orb-primary);font-size:11px;">${escHtml(c.lead_code)}</a>${c.is_overdue ? '<span class="badge badge-danger px-2" style="font-size:10px;">Overdue</span>' : ''}</div><div class="font-weight-bold text-dark mt-1" style="font-size:15px;line-height:1.25;">${escHtml(c.company_name)}</div><div class="small text-muted mb-2">${escHtml(c.full_name)}</div><div class="small font-weight-semibold text-dark mb-2">${escHtml(c.owner_name)}</div><div class="d-flex flex-wrap mb-2" style="gap:6px;">${c.estimated_value ? `<span class="lm-chip-meta text-dark font-weight-bold"><i class="fas fa-coins text-success"></i> ${escHtml(c.estimated_value)}</span>` : ''}${c.expected_close_date ? `<span class="lm-chip-meta"><i class="far fa-calendar text-muted"></i> ${escHtml(c.expected_close_date)}</span>` : ''}${c.next_follow_up_at ? `<span class="lm-chip-meta ${c.is_overdue ? 'text-danger border-danger' : ''}"><i class="far fa-clock ${c.is_overdue ? 'text-danger' : 'text-info'}"></i> ${escHtml(c.next_follow_up_at)}</span>` : ''}</div><div class="pt-2 border-top d-flex justify-content-between align-items-center" style="gap:8px;"><a href="${escHtml(c.show_url)}" class="btn btn-xs btn-outline-primary px-2 py-1 font-weight-bold" style="font-size:11.5px;border-radius:8px;"><i class="fas fa-eye mr-1"></i> Open</a>${stageSelectHtml}</div>`;
                container.appendChild(div);
                if (canMove && window.jQuery && window.jQuery.fn.select2) {
                    window.jQuery(div).find('.select2-searchable').select2({ width: '100%' });
                }
            });
            if (data.has_more) {
                this.dataset.nextPage = String(page + 1);
                this.disabled = false;
            } else {
                this.remove();
            }
        } catch (e) {
            this.disabled = false;
        }
    });
});
</script>
@endsection
