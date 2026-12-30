@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Lead Follow-ups')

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
        margin-bottom: 22px;
        color: #fff;
        box-shadow: 0 14px 35px rgba(75, 0, 232, 0.18);
        position: relative;
        overflow: hidden;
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

    .orb-table-card {
        background: #fff;
        border: 1px solid var(--orb-border);
        border-radius: 24px;
        box-shadow: 0 14px 35px rgba(16, 24, 40, .07);
        overflow: hidden;
    }

    .orb-table-head {
        padding: 18px 24px;
        border-bottom: 1px solid var(--orb-border);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .lm-head-btn {
        height: 36px;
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

    .lm-head-btn:hover {
        border-color: var(--orb-primary);
        color: var(--orb-primary);
    }

    .lm-filter-section {
        padding: 16px 22px;
        background: #FAFAFB;
        border-bottom: 1px solid var(--orb-border);
    }

    .lm-filter-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr auto;
        gap: 12px;
        align-items: flex-end;
    }

    @media (max-width: 991px) {
        .lm-filter-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 575px) {
        .lm-filter-grid {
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
        gap: 5px;
        text-decoration: none !important;
    }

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
        padding: 13px 16px;
        border-top: none;
        border-bottom: 1px solid var(--orb-border);
        white-space: nowrap;
    }

    .lh-table tbody td {
        padding: 14px 16px;
        font-size: 13px;
        color: var(--orb-text);
        vertical-align: middle;
        border-color: #EEF2F6;
    }

    .lh-table tbody tr:hover {
        background: #FAF9FF;
    }

    .lm-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .lm-status-overdue { background: #FEF3F2; color: #B42318; }
    .lm-status-upcoming { background: #E0F2FE; color: #0369A1; }
    .lm-status-completed { background: #ECFDF3; color: #027A48; }
    .lm-status-cancelled { background: #F1F5F9; color: #475467; }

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
<div class="lm-page">
    <div class="lm-hero">
        <div style="position: relative; z-index: 2;">
            <div class="text-uppercase font-weight-bold" style="font-size: 11px; opacity: .88; letter-spacing: .1em;">Lead Management • Follow-ups</div>
            <h1 class="font-weight-bold m-0" style="font-size: 26px;">Lead Follow-ups</h1>
            <p class="m-0 mt-1" style="font-size: 13.5px; opacity: .92;">Track upcoming, due today, overdue, and completed follow-ups across accessible leads.</p>
        </div>
    </div>

    <div class="orb-table-card">
        <div class="orb-table-head">
            <div class="d-flex align-items-center" style="gap: 14px;">
                <span class="d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 14px; background: var(--orb-soft); color: var(--orb-primary); font-size: 18px;">
                    <i class="fas fa-calendar-check"></i>
                </span>
                <div>
                    <h4 class="m-0 font-weight-bold" style="font-size: 17px; color: var(--orb-text);">Follow-up Queue</h4>
                    <p class="m-0 text-muted" style="font-size: 12.5px;">{{ $followUps->total() }} {{ $followUps->total() === 1 ? 'follow-up' : 'follow-ups' }} found</p>
                </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <a href="{{ route('lead_management.leads.index') }}" class="lm-head-btn"><i class="fas fa-layer-group"></i> All Leads</a>
                <a href="{{ route('lead_management.leads.my') }}" class="lm-head-btn"><i class="fas fa-user-check"></i> My Leads</a>
                <a href="{{ route('lead_management.pipeline.index') }}" class="lm-head-btn"><i class="fas fa-columns"></i> Pipeline Board</a>
            </div>
        </div>

        <form id="fuFilterForm" method="GET" action="{{ route('lead_management.follow-ups.index') }}" class="lm-filter-section">
            <div class="lm-filter-grid">
                <div class="eo-field">
                    <label for="fu_status"><i class="fas fa-tasks mr-1 text-primary"></i> Status</label>
                    <select id="fu_status" name="status" class="form-control select2-searchable" data-allow-clear="false">
                        <option value="open" @selected($statusFilter === 'open')>All Open</option>
                        <option value="overdue" @selected($statusFilter === 'overdue')>Overdue Only</option>
                        <option value="due_today" @selected($statusFilter === 'due_today')>Due Today</option>
                        <option value="upcoming" @selected($statusFilter === 'upcoming')>Upcoming</option>
                        <option value="completed" @selected($statusFilter === 'completed')>Completed</option>
                        <option value="cancelled" @selected($statusFilter === 'cancelled')>Cancelled</option>
                        <option value="all" @selected($statusFilter === 'all')>All Statuses</option>
                    </select>
                </div>
                <div class="eo-field">
                    <label for="fu_assignee"><i class="fas fa-user mr-1 text-primary"></i> Assignee</label>
                    <select id="fu_assignee" name="assignee_employee_id" class="form-control select2-searchable">
                        <option value="">All Assignees</option>
                        @foreach($assigneeOptions as $emp)
                            <option value="{{ $emp->id }}" @selected($assigneeId === (int) $emp->id)>{{ $emp->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="eo-field">
                    <label for="fu_scope"><i class="fas fa-filter mr-1 text-primary"></i> Scope</label>
                    <select id="fu_scope" name="my_only" class="form-control select2-searchable" data-allow-clear="false">
                        <option value="0" @selected(! $myOnly)>All Accessible Follow-ups</option>
                        <option value="1" @selected($myOnly)>My Follow-ups Only</option>
                    </select>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="submit" class="lm-btn-grad">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('lead_management.follow-ups.index') }}" class="lm-btn-reset">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="orb-table-tools-bar">
            <label class="mb-0 d-flex align-items-center font-weight-bold text-muted" style="font-size: 13px; gap: 8px;">
                <span>Show</span>
                <select name="per_page" form="fuFilterForm" class="orb-per-page-select" onchange="document.getElementById('fuFilterForm').submit();">
                    @foreach($perPageOptions as $opt)
                        <option value="{{ $opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <span>entries</span>
            </label>
            <span class="small text-muted font-weight-bold">Sorted by Due Date &amp; Time (Earliest First)</span>
        </div>

        @if($followUps->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                <p class="mb-0 font-weight-semibold">No follow-ups match the selected filter.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="lh-table table table-hover m-0">
                    <thead>
                        <tr>
                            <th style="width: 48px;" class="text-center">#</th>
                            <th>Lead</th>
                            <th>Follow-up</th>
                            <th>Type</th>
                            <th>Assignee</th>
                            <th>Due Date &amp; Time</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($followUps as $fu)
                            @php
                                $isClosed = in_array($fu->status, ['completed', 'cancelled'], true);
                                $isOverdue = ! $isClosed && $fu->due_at && $fu->due_at->lt(now(config('app.timezone', 'Asia/Kolkata')));
                                $pillClass = match (true) {
                                    $fu->status === 'completed' => 'lm-status-completed',
                                    $fu->status === 'cancelled' => 'lm-status-cancelled',
                                    $isOverdue => 'lm-status-overdue',
                                    default => 'lm-status-upcoming',
                                };
                                $pillLabel = match (true) {
                                    $fu->status === 'completed' => 'Completed',
                                    $fu->status === 'cancelled' => 'Cancelled',
                                    $isOverdue => 'Overdue',
                                    default => 'Upcoming',
                                };
                            @endphp
                            <tr>
                                <td class="text-center text-muted font-weight-bold">{{ ($followUps->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    @if($fu->lead)
                                        <a href="{{ route('lead_management.leads.show', $fu->lead->id) }}" class="font-weight-bold" style="color: var(--orb-primary);">{{ $fu->lead->lead_code }}</a>
                                        <div class="small text-dark font-weight-bold">{{ $fu->lead->company_name }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-weight-bold">{{ $fu->title }}</div>
                                    @if($fu->reschedule_count > 0)
                                        <span class="badge badge-light border">Rescheduled ×{{ $fu->reschedule_count }}</span>
                                    @endif
                                </td>
                                <td>{{ ucwords(str_replace('_', ' ', $fu->follow_up_type)) }}</td>
                                <td>{{ optional(optional($fu->assignee)->user)->name ?? 'Unassigned' }}</td>
                                <td class="text-nowrap {{ $isOverdue ? 'text-danger font-weight-bold' : '' }}">
                                    {{ $fu->due_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                </td>
                                <td><span class="lm-status-pill {{ $pillClass }}">{{ $pillLabel }}</span></td>
                                <td class="text-center">
                                    @if($fu->lead)
                                        <a href="{{ route('lead_management.leads.show', $fu->lead->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 8px;">
                                            <i class="fas fa-external-link-alt mr-1"></i> Open Lead
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $followUps->links('vendor.pagination.orbo') }}
        @endif
    </div>
</div>
@endsection
