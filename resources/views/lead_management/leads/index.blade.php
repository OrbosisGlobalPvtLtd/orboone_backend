@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', $myLeadsOnly ? 'My Leads' : 'All Leads')

@section('_head')
@include('hrms.leave.shared.style')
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
        padding: 20px 20px 44px;
        width: 100%;
        box-sizing: border-box;
    }

    .lm-hero {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        border-radius: 22px;
        padding: 24px 28px;
        margin-bottom: 20px;
        color: #ffffff;
        box-shadow: 0 14px 32px rgba(75, 0, 232, 0.16);
        position: relative;
        overflow: hidden;
    }

    .lm-hero::after {
        content: "";
        position: absolute;
        right: -50px;
        top: -60px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.10);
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

    .lm-hero-title {
        font-size: 24px;
        font-weight: 800;
        margin: 0 0 4px;
        color: #ffffff;
    }

    .lm-hero-sub {
        font-size: 13.5px;
        opacity: 0.92;
        margin: 0;
    }

    .lm-btn-glass {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 12px;
        padding: 9px 16px;
        font-weight: 600;
        font-size: 13px;
        backdrop-filter: blur(6px);
        text-decoration: none !important;
    }

    .lm-btn-glass:hover,
    .lm-btn-glass.active {
        background: #ffffff;
        color: var(--orb-primary, #4B00E8) !important;
    }

    /* Unified Orbo Table Card */
    .orb-table-card {
        background: #fff;
        border: 1px solid var(--orb-border);
        border-radius: 24px;
        box-shadow: 0 14px 35px rgba(16, 24, 40, .07);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .orb-table-head {
        padding: 18px 24px;
        border-bottom: 1px solid var(--orb-border);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .orb-table-title-wrap {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .orb-table-icon {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: var(--orb-soft);
        color: var(--orb-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .orb-table-title-wrap h3 {
        font-size: 17px;
        font-weight: 800;
        color: var(--orb-text);
        margin: 0;
        letter-spacing: -0.02em;
    }

    .orb-table-title-wrap p {
        font-size: 12.5px;
        color: var(--orb-muted);
        margin: 2px 0 0 0;
    }

    .lm-head-tabs {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .lm-tab-btn {
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--orb-border);
        background: #fff;
        color: var(--orb-muted);
        text-decoration: none !important;
        transition: all .18s ease;
    }

    .lm-tab-btn:hover {
        border-color: var(--orb-primary);
        color: var(--orb-primary);
    }

    .lm-tab-btn.active {
        background: var(--orb-soft);
        border-color: rgba(75, 0, 232, 0.25);
        color: var(--orb-primary);
    }

    .lm-btn-create {
        height: 38px;
        padding: 0 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #fff !important;
        text-decoration: none !important;
        box-shadow: 0 6px 14px rgba(75, 0, 232, 0.18);
    }

    /* Attached Filters Section */
    .lm-filter-section {
        padding: 16px 22px;
        background: #FAFAFB;
        border-bottom: 1px solid var(--orb-border);
    }

    .lm-filter-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 1fr;
        gap: 12px;
        align-items: flex-end;
    }

    .lm-filter-grid-row2 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 1fr 1fr 1fr auto;
        gap: 12px;
        align-items: flex-end;
        margin-top: 12px;
    }

    @media (max-width: 1280px) {
        .lm-filter-grid,
        .lm-filter-grid-row2 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .lm-filter-grid,
        .lm-filter-grid-row2 {
            grid-template-columns: 1fr;
        }
    }

    .eo-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .eo-field label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--orb-muted);
        margin: 0;
        white-space: nowrap;
    }

    .eo-control {
        width: 100%;
        height: 38px !important;
        padding: 0 12px;
        font-size: 13px;
        font-weight: 600;
        color: var(--orb-text);
        background: #ffffff;
        border: 1px solid var(--orb-border);
        border-radius: 10px;
        outline: none;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .eo-control:focus {
        border-color: var(--orb-primary);
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.12);
    }

    .eo-filter-actions-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    #btnFilterSubmit {
        height: 38px;
        padding: 0 18px;
        font-size: 13px;
        font-weight: 800;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #ffffff;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        cursor: pointer;
    }

    #resetFilter {
        height: 38px;
        padding: 0 14px;
        font-size: 13px;
        font-weight: 700;
        border-radius: 10px;
        border: 1px solid var(--orb-border);
        background: #fff;
        color: var(--orb-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        text-decoration: none !important;
        white-space: nowrap;
    }

    /* Toolbar */
    .orb-table-tools-bar {
        padding: 13px 22px;
        border-bottom: 1px solid var(--orb-border);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .orb-per-page-select {
        height: 34px;
        border: 1px solid var(--orb-border);
        border-radius: 9px;
        padding: 0 8px;
        font-size: 13px;
        font-weight: 700;
        color: var(--orb-text);
        background: #fff;
    }

    /* Table Styling (Leave History Pattern) */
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
        padding: 13px 14px;
        border-top: none;
        border-bottom: 1px solid var(--orb-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .lh-table thead th.is-sorted {
        color: var(--orb-primary);
        background: #F4F2FF;
    }

    .lh-table tbody td {
        padding: 13px 14px;
        font-size: 13px;
        color: var(--orb-text);
        vertical-align: middle;
        border-color: #EEF2F6;
    }

    .lh-table tbody tr:hover {
        background: #FAF9FF;
    }

    .lm-sort-link {
        color: inherit;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .lm-sort-link:hover {
        color: var(--orb-primary);
    }

    .lm-nowrap {
        white-space: nowrap;
    }

    .lm-lead-link {
        font-weight: 700;
        color: var(--orb-primary);
        white-space: nowrap;
    }

    .lm-stage-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: var(--orb-soft);
        color: var(--orb-primary);
        white-space: nowrap;
    }
    .lm-stage-won { background: #ECFDF3; color: #027A48; }
    .lm-stage-lost { background: #FEF3F2; color: #B42318; }
    .lm-stage-on_hold { background: #FFFAEB; color: #B54708; }

    .lm-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .lm-action-btn {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1px solid var(--orb-border);
        background: #ffffff;
        color: #475467;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        text-decoration: none !important;
        transition: all .15s ease;
        cursor: pointer;
        padding: 0;
    }

    .lm-action-btn.view:hover {
        border-color: var(--orb-primary);
        color: var(--orb-primary);
        background: var(--orb-soft);
    }

    .lm-action-btn.edit:hover {
        border-color: #0284C7;
        color: #0284C7;
        background: #F0F9FF;
    }

    .lm-action-btn.delete:hover {
        border-color: #DC2626;
        color: #DC2626;
        background: #FEF2F2;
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

    .lm-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        font-size: 13px !important;
        font-weight: 600 !important;
        color: var(--orb-text) !important;
        line-height: 36px !important;
    }

    .lm-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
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
    $currentRouteName = $myLeadsOnly ? 'lead_management.leads.my' : 'lead_management.leads.index';
    $returnUrl = request()->getRequestUri();
    $hasActiveFilters = ($filters['search'] ?? '') !== ''
        || ($filters['stage'] ?? '') !== ''
        || ($filters['owner_employee_id'] ?? '') !== ''
        || ($filters['source'] ?? '') !== ''
        || ($filters['service_interest'] ?? '') !== ''
        || ($filters['created_from'] ?? '') !== ''
        || ($filters['created_to'] ?? '') !== ''
        || ($filters['follow_up_from'] ?? '') !== ''
        || ($filters['follow_up_to'] ?? '') !== ''
        || ($filters['outcome'] ?? '') !== ''
        || ($filters['conversion_status'] ?? '') !== ''
        || ! empty($filters['overdue_follow_up']);

    $sortHeader = function (string $column, string $label) use ($currentRouteName, $filters) {
        $isActive = ($filters['sort'] ?? 'updated_at') === $column;
        $nextDir = ($isActive && ($filters['dir'] ?? 'desc') === 'asc') ? 'desc' : 'asc';
        $icon = $isActive
            ? (($filters['dir'] ?? 'desc') === 'asc' ? 'fa-sort-up' : 'fa-sort-down')
            : 'fa-sort text-muted';
        $url = route($currentRouteName, array_merge(request()->query(), [
            'sort' => $column,
            'dir' => $nextDir,
            'page' => 1,
        ]));

        return '<th class="' . ($isActive ? 'is-sorted' : '') . '"><a href="' . e($url) . '" class="lm-sort-link">' . e($label) . ' <i class="fas ' . $icon . '"></i></a></th>';
    };
@endphp

<div class="lm-page">
    <div class="lm-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 14px;">
            <div>
                <div class="lm-hero-kicker">Lead Management • Register</div>
                <h1 class="lm-hero-title">{{ $myLeadsOnly ? 'My Leads' : 'All Leads' }}</h1>
                <p class="lm-hero-sub">
                    {{ $myLeadsOnly ? 'Leads currently assigned to you.' : 'Leads visible within your organization/team access scope.' }}
                    
                </p>
            </div>
        </div>
    </div>

    @include('components.alerts')

    @if($errors->any())
        <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center mb-3" style="border-radius: 14px;" role="alert">
            <div>
                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Unable to apply filter/sort parameters:</strong>
                <span class="small ml-1">{{ $errors->first() }}</span>
            </div>
            <a href="{{ route($currentRouteName) }}" class="btn btn-sm btn-outline-danger">Reset &amp; Retry</a>
        </div>
    @endif

    <div class="orb-table-card">
        {{-- 1. Card Header --}}
        <div class="orb-table-head">
            <div class="orb-table-title-wrap">
                <div class="orb-table-icon">
                    <i class="fas {{ $myLeadsOnly ? 'fa-user-check' : 'fa-funnel-dollar' }}"></i>
                </div>
                <div>
                    <h3>{{ $myLeadsOnly ? 'My Leads' : 'All Leads' }}</h3>
                    <p>
                        {{ $myLeadsOnly ? 'Leads currently assigned to you.' : 'Master register of leads visible within your access scope.' }}
                        
                    </p>
                </div>
            </div>

            <div class="lm-head-tabs">
                <a href="{{ route('lead_management.leads.index') }}" class="lm-tab-btn {{ ! $myLeadsOnly ? 'active' : '' }}">
                    <i class="fas fa-layer-group"></i> All Leads
                </a>
                <a href="{{ route('lead_management.leads.my') }}" class="lm-tab-btn {{ $myLeadsOnly ? 'active' : '' }}">
                    <i class="fas fa-user-check"></i> My Leads
                </a>
                @if($canCreate)
                    <a href="{{ route('lead_management.leads.create') }}" class="lm-btn-create">
                        <i class="fas fa-plus-circle"></i> New Lead
                    </a>
                @endif
            </div>
        </div>

        {{-- 2. Attached Filter Section --}}
        <form method="GET" action="{{ route($currentRouteName) }}" id="filterForm" class="lm-filter-section">
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            <input type="hidden" name="dir" value="{{ $filters['dir'] }}">

            <div class="lm-filter-grid">
                <div class="eo-field">
                    <label for="search"><i class="fas fa-search mr-1 text-primary"></i> Search</label>
                    <input type="text" id="search" name="search" class="eo-control" value="{{ $filters['search'] }}" placeholder="Lead ID, company, contact, email, phone">
                </div>
                <div class="eo-field">
                    <label for="stage"><i class="fas fa-tasks mr-1 text-primary"></i> Stage</label>
                    <select id="stage" name="stage" class="eo-control select2-searchable" data-placeholder="All Stages">
                        <option value="">All Stages</option>
                        @foreach($stages as $key => $label)
                            <option value="{{ $key }}" @selected($filters['stage'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="eo-field">
                    <label for="owner_employee_id"><i class="fas fa-user mr-1 text-primary"></i> Owner</label>
                    <select id="owner_employee_id" name="owner_employee_id" class="eo-control select2-searchable" data-placeholder="All Owners">
                        <option value="">All Owners</option>
                        @foreach($ownerOptions as $owner)
                            <option value="{{ $owner->id }}" @selected((string) $filters['owner_employee_id'] === (string) $owner->id)>{{ $owner->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="eo-field">
                    <label for="source"><i class="fas fa-bullhorn mr-1 text-primary"></i> Source</label>
                    <select id="source" name="source" class="eo-control select2-searchable" data-placeholder="All Sources">
                        <option value="">All Sources</option>
                        @foreach($sources as $key => $label)
                            <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="eo-field">
                    <label for="service_interest"><i class="fas fa-briefcase mr-1 text-primary"></i> Service Interest</label>
                    <select id="service_interest" name="service_interest" class="eo-control select2-searchable" data-placeholder="All Services">
                        <option value="">All Services</option>
                        @foreach($serviceInterests as $key => $label)
                            <option value="{{ $key }}" @selected($filters['service_interest'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="eo-field">
                    <label for="outcome"><i class="fas fa-flag-checkered mr-1 text-primary"></i> Outcome</label>
                    <select id="outcome" name="outcome" class="eo-control select2-searchable" data-placeholder="All Outcomes">
                        <option value="">All Outcomes</option>
                        <option value="open" @selected($filters['outcome'] === 'open')>Open Pipeline</option>
                        <option value="won" @selected($filters['outcome'] === 'won')>Won</option>
                        <option value="lost" @selected($filters['outcome'] === 'lost')>Lost</option>
                        <option value="on_hold" @selected($filters['outcome'] === 'on_hold')>On Hold</option>
                    </select>
                </div>
            </div>

            <div class="lm-filter-grid-row2">
                <div class="eo-field">
                    <label for="created_from"><i class="far fa-calendar-alt mr-1 text-primary"></i> Created From</label>
                    <x-form.date-picker name="created_from" :value="$filters['created_from']" />
                </div>
                <div class="eo-field">
                    <label for="created_to"><i class="far fa-calendar-alt mr-1 text-primary"></i> Created To</label>
                    <x-form.date-picker name="created_to" :value="$filters['created_to']" />
                </div>
                <div class="eo-field">
                    <label for="follow_up_from"><i class="far fa-clock mr-1 text-primary"></i> Follow-up From</label>
                    <x-form.date-picker name="follow_up_from" :value="$filters['follow_up_from']" />
                </div>
                <div class="eo-field">
                    <label for="follow_up_to"><i class="far fa-clock mr-1 text-primary"></i> Follow-up To</label>
                    <x-form.date-picker name="follow_up_to" :value="$filters['follow_up_to']" />
                </div>
                <div class="eo-field">
                    <label for="conversion_status"><i class="fas fa-exchange-alt mr-1 text-primary"></i> Conversion</label>
                    <select id="conversion_status" name="conversion_status" class="eo-control select2-searchable" data-placeholder="All Statuses">
                        <option value="">All Statuses</option>
                        <option value="not_converted" @selected($filters['conversion_status'] === 'not_converted')>Not Converted</option>
                        <option value="converted" @selected($filters['conversion_status'] === 'converted')>Converted</option>
                        <option value="failed" @selected($filters['conversion_status'] === 'failed')>Failed</option>
                    </select>
                </div>
                <div class="eo-field">
                    <label for="overdue_follow_up"><i class="fas fa-exclamation-circle mr-1 text-primary"></i> Follow-up Status</label>
                    <select id="overdue_follow_up" name="overdue_follow_up" class="eo-control select2-searchable" data-placeholder="All Follow-ups">
                        <option value="">All Follow-ups</option>
                        <option value="1" @selected($filters['overdue_follow_up'])>Overdue Only</option>
                    </select>
                </div>

                <div class="eo-filter-actions-wrap">
                    <button type="submit" id="btnFilterSubmit">
                        <i class="fas fa-search"></i> Search
                    </button>
                    @if($hasActiveFilters)
                        <a href="{{ route($currentRouteName) }}" id="resetFilter" title="Reset Filters">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 3. Table Action Toolbar --}}
        <div class="orb-table-tools-bar">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <label class="mb-0 d-flex align-items-center font-weight-bold text-muted" style="font-size: 13px; gap: 8px;" for="per_page">
                    <span>Show</span>
                    <select id="per_page" name="per_page" form="filterForm" class="orb-per-page-select" onchange="document.getElementById('filterForm').submit();">
                        @foreach($perPageOptions as $opt)
                            <option value="{{ $opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                    <span>entries</span>
                </label>
            </div>

            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="small text-muted font-weight-bold">
                    <i class="fas fa-sort-amount-down mr-1 text-primary"></i>
                    Sorted by: {{ str_replace('_', ' ', ucfirst($filters['sort'])) }} ({{ strtoupper($filters['dir']) }})
                </span>
                @if(auth()->user()->hasPermission('leads.export'))
                    <a href="{{ route('lead_management.leads.export', array_merge(request()->query(), ['my_leads' => $myLeadsOnly ? 1 : 0])) }}" class="btn btn-sm btn-outline-success font-weight-bold">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                @endif
            </div>
        </div>

        {{-- 4. Table Listing --}}
        @if($leads->isEmpty())
            <div class="text-center py-5 px-3">
                <div class="mb-2 text-muted" style="font-size: 32px;"><i class="fas fa-inbox"></i></div>
                <h5 class="font-weight-bold mb-1">No leads found</h5>
                <p class="text-muted small mb-3">
                    {{ $hasActiveFilters ? 'No leads match your current search or filter criteria.' : 'There are no leads in this view yet.' }}
                </p>
                <div class="d-flex justify-content-center" style="gap: 8px;">
                    @if($hasActiveFilters)
                        <a href="{{ route($currentRouteName) }}" id="resetFilter">Clear Filters</a>
                    @endif
                    @if($canCreate)
                        <a href="{{ route('lead_management.leads.create') }}" class="lm-btn-create">Create Lead</a>
                    @endif
                </div>
            </div>
        @else
            <div class="table-responsive">
                <table class="lh-table table table-hover m-0">
                    <thead>
                        <tr>
                            <th style="width: 48px;" class="text-center">#</th>
                            {!! $sortHeader('lead_code', 'Lead ID') !!}
                            {!! $sortHeader('company_name', 'Company') !!}
                            {!! $sortHeader('full_name', 'Contact') !!}
                            <th>Owner</th>
                            <th>Source</th>
                            <th>Service Interest</th>
                            {!! $sortHeader('stage', 'Stage') !!}
                            {!! $sortHeader('estimated_value', 'Value') !!}
                            {!! $sortHeader('expected_close_date', 'Expected Close') !!}
                            {!! $sortHeader('next_follow_up_at', 'Next Follow-up') !!}
                            {!! $sortHeader('updated_at', 'Updated') !!}
                            <th class="text-center" style="width: 115px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leads as $lead)
                            @php
                                $showUrl = route('lead_management.leads.show', ['lead' => $lead->id, 'return_url' => $returnUrl]);
                                $stageClass = match ($lead->stage) {
                                    'won' => 'lm-stage-won',
                                    'lost' => 'lm-stage-lost',
                                    'on_hold' => 'lm-stage-on_hold',
                                    default => '',
                                };
                                $interests = collect((array) $lead->service_interests)->map(function ($item) use ($serviceInterests) {
                                    if (is_string($item) && str_starts_with($item, 'other: ')) {
                                        return $item;
                                    }
                                    return $serviceInterests[$item] ?? $item;
                                });
                            @endphp
                            <tr>
                                <td class="text-center text-muted font-weight-bold lm-nowrap">{{ ($leads->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="lm-nowrap"><a href="{{ $showUrl }}" class="lm-lead-link">{{ $lead->lead_code }}</a></td>
                                <td style="min-width: 140px;"><a href="{{ $showUrl }}" class="text-dark font-weight-bold">{{ $lead->company_name }}</a></td>
                                <td style="min-width: 165px;">
                                    <a href="{{ $showUrl }}" class="text-dark font-weight-bold">{{ $lead->full_name }}</a>
                                    @if($lead->email)
                                        <div class="small text-muted">{{ $lead->email }}</div>
                                    @elseif($lead->phone)
                                        <div class="small text-muted">{{ $lead->phone }}</div>
                                    @endif
                                </td>
                                <td class="lm-nowrap">{{ optional(optional($lead->owner)->user)->name ?? 'Unassigned' }}</td>
                                <td class="lm-nowrap">{{ $sources[$lead->source] ?? $lead->source }}</td>
                                <td style="min-width: 165px;">
                                    <span class="small">{{ $interests->take(2)->implode(', ') }}</span>
                                    @if($interests->count() > 2)
                                        <span class="badge badge-light border">+{{ $interests->count() - 2 }}</span>
                                    @endif
                                </td>
                                <td class="lm-nowrap"><span class="lm-stage-badge {{ $stageClass }}">{{ $stages[$lead->stage] ?? ucfirst($lead->stage) }}</span></td>
                                <td class="lm-nowrap font-weight-bold">
                                    @if($lead->estimated_value !== null)
                                        {{ $lead->currency ?? 'INR' }} {{ number_format((float) $lead->estimated_value, 2) }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="lm-nowrap">{{ $lead->expected_close_date ? $lead->expected_close_date->format('d M Y') : '—' }}</td>
                                <td class="lm-nowrap">
                                    @php $isOverdueLead = ($lead->overdue_follow_ups_count ?? 0) > 0 && ! in_array($lead->stage, ['won', 'lost'], true); @endphp
                                    @if($lead->next_follow_up_at)
                                        <span class="{{ $isOverdueLead ? 'text-danger font-weight-bold' : '' }}">
                                            {{ $lead->next_follow_up_at->format('d M Y, h:i A') }}
                                        </span>
                                    @elseif($isOverdueLead)
                                        <span class="text-danger font-weight-bold">Overdue</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="lm-nowrap text-muted">{{ $lead->updated_at ? $lead->updated_at->format('d M Y, h:i A') : '—' }}</td>
                                <td class="text-center lm-nowrap">
                                    @php $actions = $leadActions[$lead->id] ?? ['edit' => false, 'delete' => false]; @endphp
                                    <div class="lm-action-group">
                                        <a href="{{ $showUrl }}" class="lm-action-btn view" title="View Lead">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(! empty($actions['edit']))
                                            <a href="{{ route('lead_management.leads.edit', $lead->id) }}" class="lm-action-btn edit" title="Edit Lead">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                        @endif
                                        @if(! empty($actions['delete']))
                                            <form method="POST" action="{{ route('lead_management.leads.destroy', $lead->id) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete lead {{ $lead->lead_code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="lm-action-btn delete" title="Delete Lead">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- 5. Orbo Standard Pagination --}}
            {{ $leads->links('vendor.pagination.orbo') }}
        @endif
    </div>
</div>
@endsection

@section('_script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.jQuery) return;
    window.jQuery('.lm-page label[for]').on('click', function (e) {
        const targetId = this.getAttribute('for');
        const el = targetId ? document.getElementById(targetId) : null;
        if (el && el.classList.contains('select2-hidden-accessible')) {
            e.preventDefault();
            window.jQuery(el).select2('open');
        }
    });
});
</script>
@endsection
