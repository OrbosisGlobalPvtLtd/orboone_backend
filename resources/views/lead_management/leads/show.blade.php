@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', $lead->lead_code . ' — Lead Details')

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .lm-page {
        padding: 16px 16px 36px;
        font-family: 'Outfit', 'Inter', sans-serif;
    }
    .lm-hero {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        border-radius: 20px;
        padding: 22px 26px;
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
        margin: 0 0 6px;
        color: #ffffff;
    }
    .lm-hero-sub {
        font-size: 13.5px;
        opacity: 0.92;
        margin: 0;
    }
    .lm-hero-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 600;
        color: #ffffff;
    }
    .lm-btn-glass {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 10px;
        padding: 9px 16px;
        font-weight: 600;
        font-size: 13px;
        backdrop-filter: blur(6px);
    }
    .lm-btn-glass:hover {
        background: rgba(255, 255, 255, 0.28);
        color: #ffffff;
    }
    .lm-card {
        background: #ffffff;
        border: 1px solid #E7EAF3;
        border-radius: 18px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        padding: 20px 22px;
        margin-bottom: 18px;
    }
    .lm-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid #EEF1F7;
    }
    .lm-card-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 15.5px;
        font-weight: 700;
        color: #101828;
        margin: 0;
    }
    .lm-card-icon {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #F4F2FF;
        color: var(--orb-primary, #4B00E8);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
    }
    .lm-meta-box {
        background: #F9FAFB;
        border: 1px solid #EEF1F7;
        border-radius: 12px;
        padding: 10px 13px;
        height: 100%;
    }
    .lm-meta-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #667085;
        font-weight: 600;
        margin-bottom: 3px;
    }
    .lm-meta-val {
        font-size: 13.5px;
        color: #101828;
        font-weight: 600;
        word-break: break-word;
    }
    .lm-service-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #F4F2FF;
        color: var(--orb-primary, #4B00E8);
        border: 1px solid rgba(75, 0, 232, 0.16);
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12.5px;
        font-weight: 600;
        margin: 0 6px 6px 0;
    }
    .lm-timeline {
        position: relative;
        padding-left: 22px;
    }
    .lm-timeline::before {
        content: "";
        position: absolute;
        left: 7px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: #E5E7EB;
    }
    .lm-timeline-item {
        position: relative;
        padding-bottom: 16px;
    }
    .lm-timeline-item:last-child {
        padding-bottom: 0;
    }
    .lm-timeline-dot {
        position: absolute;
        left: -20px;
        top: 4px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--orb-primary, #4B00E8);
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(75, 0, 232, 0.2);
    }
    .lm-cap-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #EEF1F7;
        font-size: 13px;
    }
    .lm-cap-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .lm-badge-yes {
        background: #ECFDF3;
        color: #027A48;
        border: 1px solid #A6F4C5;
        border-radius: 999px;
        padding: 2px 10px;
        font-size: 11.5px;
        font-weight: 600;
    }
    .lm-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(2px);
        z-index: 1055;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.25s ease;
    }
    .lm-drawer-backdrop.is-open {
        opacity: 1;
        pointer-events: auto;
    }
    .lm-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: min(520px, 94vw);
        background: #ffffff;
        z-index: 1060;
        box-shadow: -12px 0 36px rgba(15, 23, 42, 0.18);
        display: flex;
        flex-direction: column;
        transform: translateX(100%);
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .lm-drawer.is-open {
        transform: translateX(0);
    }
    .lm-drawer-head {
        padding: 18px 22px;
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-shrink: 0;
    }
    .lm-drawer-body {
        padding: 20px 22px;
        overflow-y: auto;
        flex: 1;
    }
    .lm-badge-no {
        background: #F2F4F7;
        color: #475467;
        border: 1px solid #E4E7EC;
        border-radius: 999px;
        padding: 2px 10px;
        font-size: 11.5px;
        font-weight: 600;
    }
    .lm-page .btn-primary {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%) !important;
        border: none !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(75, 0, 232, 0.22);
        transition: opacity 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
    }
    .lm-page .btn-primary:hover,
    .lm-page .btn-primary:focus {
        opacity: 0.94;
        color: #ffffff !important;
        box-shadow: 0 6px 18px rgba(75, 0, 232, 0.30);
    }
</style>
@endsection

@section('_content')
<div class="lm-page">
    <div class="lm-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 14px;">
            <div>
                <div class="lm-hero-kicker">{{ $lead->lead_code }} • Lead Profile</div>
                <h1 class="lm-hero-title">{{ $lead->company_name }}</h1>
                <p class="lm-hero-sub mb-2">
                    Contact: <strong>{{ $lead->full_name }}</strong>
                    @if($lead->designation) ({{ $lead->designation }}) @endif
                    • Owner: <strong>{{ optional(optional($lead->owner)->user)->name ?? 'Unassigned' }}</strong>
                </p>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <span class="lm-hero-pill"><i class="fas fa-layer-group"></i> {{ $stages[$lead->stage] ?? ucfirst($lead->stage) }}</span>
                    <span class="lm-hero-pill"><i class="fas fa-flag"></i> {{ $priorities[$lead->priority] ?? ucfirst($lead->priority) }} Priority</span>
                    <span class="lm-hero-pill"><i class="fas fa-bullhorn"></i> {{ $sources[$lead->source] ?? $lead->source }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                @php
                    $resolvedBackUrl = $backUrl ?? route('lead_management.leads.index');
                    $backLabel = str_starts_with($resolvedBackUrl, '/lead-management/pipeline') ? 'Back to Pipeline' : 'Back to Leads';
                @endphp
                <a href="{{ $resolvedBackUrl }}" class="btn lm-btn-glass">
                    <i class="fas fa-arrow-left mr-1"></i> {{ $backLabel }}
                </a>
                @if(! empty($capabilities['edit']))
                    <a href="{{ route('lead_management.leads.edit', $lead->id) }}" class="btn lm-btn-glass">
                        <i class="fas fa-edit mr-1"></i> Edit Lead
                    </a>
                @endif
                @if(auth()->user()->hasPermission('leads.create'))
                    <a href="{{ route('lead_management.leads.create') }}" class="btn lm-btn-glass">
                        <i class="fas fa-plus mr-1"></i> New Lead
                    </a>
                @endif
            </div>
        </div>
    </div>

    @include('components.alerts')

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-id-card"></i></span>
                        <span>Lead Overview</span>
                    </h5>
                    <span class="badge badge-light border px-2 py-1 text-muted">Version {{ $lead->version }}</span>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Email</div>
                            <div class="lm-meta-val">{{ $lead->email ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Phone</div>
                            <div class="lm-meta-val">{{ $lead->phone ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Alternate Phone</div>
                            <div class="lm-meta-val">{{ $lead->alternate_phone ?? '—' }}</div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Industry</div>
                            <div class="lm-meta-val">{{ $lead->industry ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Website</div>
                            <div class="lm-meta-val">
                                @if($lead->website)
                                    <a href="{{ $lead->website }}" target="_blank" rel="noopener noreferrer">{{ $lead->website }}</a>
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Location</div>
                            @php
                                $loc = collect([$lead->city, $lead->state, $lead->country])->filter()->implode(', ');
                            @endphp
                            <div class="lm-meta-val">{{ $loc ?: '—' }}</div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Estimated Deal Value</div>
                            <div class="lm-meta-val">{{ $lead->estimated_value ? $lead->currency . ' ' . number_format((float)$lead->estimated_value, 2) : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Expected Close Date</div>
                            <div class="lm-meta-val">{{ $lead->expected_close_date ? $lead->expected_close_date->format('d M Y') : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="lm-meta-box">
                            <div class="lm-meta-label">Conversion Status</div>
                            <div class="lm-meta-val">
                                <span class="badge badge-secondary px-2 py-1">{{ ucfirst(str_replace('_', ' ', $lead->conversion_status)) }}</span>
                                @if($lead->convertedProject && $canViewConvertedProject)
                                    <a class="ml-1 small" href="{{ route('projects.show', $lead->convertedProject->id) }}">{{ $lead->convertedProject->project_code }} — {{ $lead->convertedProject->name }}</a>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($lead->conversion_status === 'converted' || ($lead->stage === 'won' && $capabilities['convert']))
                        <div class="col-md-12 mb-3">
                            <div class="lm-meta-box" style="{{ $lead->conversion_status === 'converted' ? 'border-color: #A7F3D0; background: #F0FDF4;' : '' }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                    <div class="lm-meta-label mb-0">Project Conversion &amp; Delivery Handover</div>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        @if($lead->conversion_status === 'converted')
                                            <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Converted</span>
                                            @if($lead->convertedProject && $canViewConvertedProject)
                                                <a href="{{ route('projects.show', $lead->convertedProject->id) }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1" style="font-size: 11.5px; font-weight: 600;">
                                                    View Project <i class="fas fa-arrow-right ml-1"></i>
                                                </a>
                                            @elseif($lead->convertedProject)
                                                <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 11px;">Handed over to Delivery</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                @if($lead->conversion_status === 'converted')
                                    @php
                                        $convProject = $lead->convertedProject;
                                        $convRecord = $lead->projectConversion;
                                        $projectTimeline = ($convProject?->start_date || $convProject?->end_date)
                                            ? trim(($convProject?->start_date ? \Carbon\Carbon::parse($convProject->start_date)->format('d M Y') : 'TBD') . ' – ' . ($convProject?->end_date ? \Carbon\Carbon::parse($convProject->end_date)->format('d M Y') : 'TBD'))
                                            : 'Not specified';
                                    @endphp
                                    <div class="row mt-2" style="row-gap: 10px;">
                                        <div class="col-md-4">
                                            <div class="small text-muted text-uppercase font-weight-bold" style="font-size: 10.5px;">Project</div>
                                            <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                                @if($convProject)
                                                    <span class="text-primary">{{ $convProject->project_code }}</span> — {{ $convProject->name }}
                                                @else
                                                    Linked Project #{{ $lead->converted_project_id }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="small text-muted text-uppercase font-weight-bold" style="font-size: 10.5px;">Delivery Head</div>
                                            <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                                {{ $convProject?->delivery_head_display_name ?? 'Assigned' }}
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="small text-muted text-uppercase font-weight-bold" style="font-size: 10.5px;">Project Status</div>
                                            <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                                <span class="badge badge-info px-2 py-1">{{ ucfirst(str_replace('_', ' ', $convProject?->status ?? 'active')) }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="small text-muted text-uppercase font-weight-bold" style="font-size: 10.5px;">Planned Timeline</div>
                                            <div class="font-weight-bold text-dark" style="font-size: 12.5px;">
                                                {{ $projectTimeline }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="small text-muted mt-2 pt-2 border-top" style="border-color: #D1FAE5 !important;">
                                        <i class="fas fa-user-check mr-1 text-success"></i>
                                        Client: <strong>{{ $convProject?->client_name ?: ($convRecord?->client_name_snapshot ?: $lead->company_name) }}</strong>
                                        @if($convRecord)
                                            &nbsp;•&nbsp; Converted by <strong>{{ $convRecord->converter->name ?? 'User' }}</strong> on {{ $convRecord->converted_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                        @endif
                                    </div>
                                @else
                                    @if($lead->conversion_status === 'failed' && $lead->projectConversion?->failure_reason)
                                        <div class="alert alert-warning py-2 mt-2 mb-3">Previous attempt failed. You can retry conversion.</div>
                                    @endif
                                    <form method="POST" action="{{ route('lead_management.leads.convert', $lead->id) }}" class="mt-2">
                                        @csrf
                                        <div class="form-row">
                                            <div class="col-md-4 mb-2">
                                                <label class="small font-weight-bold">Project Name *</label>
                                                <input class="form-control @error('project_name') is-invalid @enderror" name="project_name" value="{{ old('project_name', $lead->company_name) }}" maxlength="191" required>
                                                @error('project_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="small font-weight-bold">Client Name *</label>
                                                <input class="form-control @error('client_name') is-invalid @enderror" name="client_name" value="{{ old('client_name', $lead->company_name) }}" maxlength="180" required>
                                                @error('client_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="small font-weight-bold">Delivery Head *</label>
                                                <select class="form-control select2-searchable @error('delivery_head_employee_id') is-invalid @enderror" name="delivery_head_employee_id" required>
                                                    <option value="">Select active employee</option>
                                                    @foreach($conversionEmployees as $employee)
                                                        <option value="{{ $employee->id }}" @selected((string) old('delivery_head_employee_id') === (string) $employee->id)>{{ $employee->display_name }} ({{ $employee->employee_code }})</option>
                                                    @endforeach
                                                </select>
                                                @error('delivery_head_employee_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-12 mb-2">
                                                <label class="small font-weight-bold">Scope Summary</label>
                                                <textarea class="form-control @error('scope_summary') is-invalid @enderror" name="scope_summary" rows="2" maxlength="5000">{{ old('scope_summary', $lead->requirement_summary) }}</textarea>
                                                @error('scope_summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="small font-weight-bold">Planned Start</label>
                                                <x-form.date-picker name="start_date" :value="old('start_date')" :class="$errors->has('start_date') ? 'is-invalid' : ''" />
                                                @error('start_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="small font-weight-bold">Planned End</label>
                                                <x-form.date-picker name="end_date" :value="old('end_date')" :class="$errors->has('end_date') ? 'is-invalid' : ''" />
                                                @error('end_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="small font-weight-bold">Initial Status</label>
                                                <select class="form-control select2-searchable @error('status') is-invalid @enderror" name="status" data-allow-clear="false">
                                                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                                                    <option value="planning" @selected(old('status') === 'planning')>Planning</option>
                                                </select>
                                                @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-3 mb-2 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="background: var(--orb-primary, #4B00E8); border-color: var(--orb-primary, #4B00E8); border-radius: 10px; height: 38px; box-shadow: 0 4px 12px rgba(75, 0, 232, 0.18);" onclick="return confirm('Convert this Won lead into one Project Management project?')">
                                                    <i class="fas fa-project-diagram mr-1"></i> {{ $lead->conversion_status === 'failed' ? 'Retry Conversion' : 'Convert to Project' }}
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="col-md-12 mb-3">
                        <div class="lm-meta-label mb-2">Service Interests</div>
                        <div class="d-flex flex-wrap">
                            @foreach((array) $lead->service_interests as $si)
                                @php
                                    $siLabel = str_starts_with((string) $si, 'other:')
                                        ? 'Other: ' . trim(substr((string) $si, 6))
                                        : ($serviceInterests[$si] ?? $si);
                                @endphp
                                <span class="lm-service-pill"><i class="fas fa-check-circle" style="font-size: 11px;"></i> {{ $siLabel }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="lm-meta-label mb-1">Requirement Summary</div>
                        <div class="p-3 rounded" style="background: #F9FAFB; border: 1px solid #EEF1F7; font-size: 13.5px; color: #344054;">
                            {{ $lead->requirement_summary ?: 'No requirement summary added.' }}
                        </div>
                    </div>
                </div>
            </div>

            @php
                $totalActivitiesCount = $lead->activities_count ?? $lead->activities->count();
                $recentActivities = $lead->activities->take(3);
            @endphp
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-comments"></i></span>
                        <span>Activity Timeline &amp; Internal Notes</span>
                    </h5>
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="small text-muted font-weight-semibold">{{ $totalActivitiesCount }} {{ $totalActivitiesCount === 1 ? 'entry' : 'entries' }}</span>
                        @if($lead->activities->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-open-drawer="activity-history-drawer" style="border-radius: 8px; font-size: 12px; padding: 4px 10px;">
                                <i class="fas fa-list-ul mr-1"></i> View History
                            </button>
                        @endif
                    </div>
                </div>

                @if(! empty($capabilities['activity_manage']))
                    <form method="POST" action="{{ route('lead_management.leads.activities.store', $lead->id) }}" class="p-3 mb-4 rounded" style="background: #F9FAFB; border: 1px solid #E7EAF3;">
                        @csrf
                        <div id="activity-future-warning" class="alert alert-warning py-2 px-3 small d-none mb-2" role="alert">
                            <i class="fas fa-exclamation-triangle mr-1"></i> The selected activity date/time is in the future. If this is a planned task, consider scheduling a Follow-up below.
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_type">
                                    Activity Type <span class="text-danger">*</span>
                                </label>
                                <select id="activity_type" name="activity_type" class="form-control select2-searchable @error('activity_type') is-invalid @enderror" required>
                                    @foreach($activityTypes as $aKey => $aLabel)
                                        <option value="{{ $aKey }}" @selected(old('activity_type', 'call') === $aKey)>{{ $aLabel }}</option>
                                    @endforeach
                                </select>
                                @error('activity_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-5 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_subject">
                                    Subject <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="activity_subject" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" maxlength="200" required placeholder="e.g. Discovery call with CTO">
                                @error('subject') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_at">
                                    Date &amp; Time <span class="text-danger">*</span>
                                </label>
                                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                                <x-form.datetime-picker id="activity_at" name="activity_at" :value="old('activity_at', now(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d H:i'))" :required="true" :class="$errors->has('activity_at') ? 'is-invalid' : ''" />
                                @error('activity_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_outcome">Outcome</label>
                                <input type="text" id="activity_outcome" name="outcome" class="form-control @error('outcome') is-invalid @enderror" value="{{ old('outcome') }}" maxlength="80" placeholder="e.g. Interested, Requested quote">
                                @error('outcome') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-5 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_next_action">Next Action</label>
                                <input type="text" id="activity_next_action" name="next_action" class="form-control @error('next_action') is-invalid @enderror" value="{{ old('next_action') }}" maxlength="255" placeholder="e.g. Send proposal by Friday">
                                @error('next_action') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="duration_minutes">Duration (mins)</label>
                                <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="1440" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes') }}" placeholder="e.g. 20">
                                @error('duration_minutes') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="activity_description">Notes / Description</label>
                                <textarea id="activity_description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror" maxlength="5000" placeholder="Log call summary, meeting notes, or internal remarks...">{{ old('description') }}</textarea>
                                @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-2">
                                <label class="d-inline-flex align-items-center mb-1 small font-weight-bold text-dark" style="gap: 6px; cursor: pointer;">
                                    <input type="hidden" name="create_follow_up" value="0">
                                    <input type="checkbox" id="activity_create_follow_up" name="create_follow_up" value="1" @checked(old('create_follow_up'))>
                                    <span>Also schedule a Next Follow-up</span>
                                </label>
                                <div id="activity-inline-followup" class="row mt-1 {{ old('create_follow_up') ? '' : 'd-none' }}">
                                    <div class="col-md-4 mb-2">
                                        <x-form.datetime-picker id="inline_next_follow_up_at" name="next_follow_up_at" :value="old('next_follow_up_at')" :class="'form-control-sm ' . ($errors->has('next_follow_up_at') ? 'is-invalid' : '')" />
                                        @error('next_follow_up_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <select name="next_follow_up_type" class="form-control form-control-sm select2-searchable" style="width: 100%;">
                                            <option value="call">Call</option>
                                            <option value="email">Email</option>
                                            <option value="meeting">Meeting</option>
                                            <option value="demo">Demo</option>
                                            <option value="proposal_review">Proposal Review</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5 mb-2">
                                        <input type="text" name="next_follow_up_title" class="form-control form-control-sm" value="{{ old('next_follow_up_title') }}" maxlength="200" placeholder="Follow-up title (optional)">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-right mt-1">
                            <button type="submit" class="btn btn-sm btn-primary font-weight-bold px-3" style="background: var(--orb-primary, #4B00E8); border-color: var(--orb-primary, #4B00E8); border-radius: 8px;">
                                <i class="fas fa-plus mr-1"></i> Log Activity
                            </button>
                        </div>
                    </form>
                @endif

                @if($recentActivities->isNotEmpty())
                    <div class="lm-timeline">
                        @foreach($recentActivities as $act)
                            @php
                                $isInternalNote = $act->activity_type === 'internal_note';
                                $typeLabel = $activityTypes[$act->activity_type] ?? ucwords(str_replace('_', ' ', $act->activity_type));
                            @endphp
                            <div class="lm-timeline-item">
                                <span class="lm-timeline-dot" style="{{ $isInternalNote ? 'background: #F59E0B;' : '' }}"></span>
                                <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <span class="badge {{ $isInternalNote ? 'badge-warning' : 'badge-light border text-primary' }}" style="font-size: 11px;">
                                            {{ $typeLabel }}
                                        </span>
                                        <strong class="text-dark" style="font-size: 13.5px;">{{ $act->subject }}</strong>
                                    </div>
                                    <small class="text-muted">{{ $act->activity_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}</small>
                                </div>
                                <div class="small text-muted mt-1">
                                    By: {{ optional(optional($act->employee)->user)->name ?? optional($act->creator)->name ?? 'System' }}
                                    @if($act->duration_minutes)
                                        • Duration: {{ $act->duration_minutes }} min
                                    @endif
                                    @if($act->outcome)
                                        • Outcome: <strong>{{ $act->outcome }}</strong>
                                    @endif
                                </div>
                                @if($act->description)
                                    <div class="small mt-1 text-secondary">{{ $act->description }}</div>
                                @endif
                                @if($act->next_action)
                                    <div class="small mt-1 text-primary">
                                        <i class="fas fa-forward mr-1"></i><strong>Next Action:</strong> {{ $act->next_action }}
                                    </div>
                                @endif
                                @if(! empty($capabilities['activity_manage']))
                                    <div class="mt-1">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 11.5px;" onclick="document.getElementById('act-edit-{{ $act->id }}').classList.toggle('d-none');">
                                            <i class="fas fa-pen mr-1"></i> Correct Entry
                                        </button>
                                        <form id="act-edit-{{ $act->id }}" method="POST" action="{{ route('lead_management.leads.activities.update', [$lead->id, $act->id]) }}" class="p-2 mt-2 rounded d-none" style="background: #F9FAFB; border: 1px solid #E7EAF3;">
                                            @csrf
                                            @method('PUT')
                                            <div class="row">
                                                <div class="col-md-4 mb-2">
                                                    <select name="activity_type" class="form-control form-control-sm select2-searchable" style="width: 100%;" required>
                                                        @foreach($activityTypes as $aKey => $aLabel)
                                                            <option value="{{ $aKey }}" @selected($act->activity_type === $aKey)>{{ $aLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-5 mb-2">
                                                    <input type="text" name="subject" class="form-control form-control-sm" value="{{ $act->subject }}" maxlength="200" required>
                                                </div>
                                                <div class="col-md-3 mb-2">
                                                    <x-form.datetime-picker :id="'edit_activity_at_' . $act->id" name="activity_at" :value="$act->activity_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d H:i')" :required="true" class="form-control-sm" />
                                                </div>
                                                <div class="col-md-12 mb-2">
                                                    <textarea name="description" rows="2" class="form-control form-control-sm" maxlength="5000">{{ $act->description }}</textarea>
                                                </div>
                                                <div class="col-md-8 mb-1">
                                                    <input type="text" name="correction_reason" class="form-control form-control-sm" maxlength="1000" required placeholder="Correction reason *">
                                                </div>
                                                <div class="col-md-4 mb-1">
                                                    <button type="submit" class="btn btn-sm btn-primary btn-block">Save Correction</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-0">No activities or internal notes logged yet.</p>
                @endif
                @if($totalActivitiesCount > $recentActivities->count())
                    <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Showing latest {{ $recentActivities->count() }} of {{ $totalActivitiesCount }} entries</span>
                        <button type="button" class="btn btn-link btn-sm p-0 font-weight-bold" data-open-drawer="activity-history-drawer" style="color: var(--orb-primary, #4B00E8); font-size: 12.5px;">
                            View all {{ $totalActivitiesCount }} entries <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                @endif
            </div>

            {{-- Right-Side Activity History Drawer --}}
            <aside id="activity-history-drawer" class="lm-drawer" aria-labelledby="activity-drawer-title" aria-hidden="true">
                <div class="lm-drawer-head">
                    <div>
                        <div class="text-uppercase font-weight-bold" style="font-size: 10.5px; opacity: .88; letter-spacing: .08em;">{{ $lead->lead_code }}</div>
                        <h5 id="activity-drawer-title" class="font-weight-bold m-0" style="font-size: 17px;">Activity Timeline &amp; Notes ({{ $totalActivitiesCount }})</h5>
                    </div>
                    <button type="button" class="btn btn-sm text-white" data-close-drawer aria-label="Close activity drawer" style="background: rgba(255,255,255,0.18); border-radius: 50%; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="lm-drawer-body">
                    @if($lead->activities->isNotEmpty())
                        <div class="lm-timeline">
                            @foreach($lead->activities as $act)
                                @php
                                    $isInternalNote = $act->activity_type === 'internal_note';
                                    $typeLabel = $activityTypes[$act->activity_type] ?? ucwords(str_replace('_', ' ', $act->activity_type));
                                @endphp
                                <div class="lm-timeline-item">
                                    <span class="lm-timeline-dot" style="{{ $isInternalNote ? 'background: #F59E0B;' : '' }}"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                            <span class="badge {{ $isInternalNote ? 'badge-warning' : 'badge-light border text-primary' }}" style="font-size: 11px;">
                                                {{ $typeLabel }}
                                            </span>
                                            <strong class="text-dark" style="font-size: 13.5px;">{{ $act->subject }}</strong>
                                        </div>
                                        <small class="text-muted">{{ $act->activity_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}</small>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        By: {{ optional(optional($act->employee)->user)->name ?? optional($act->creator)->name ?? 'System' }}
                                        @if($act->duration_minutes)
                                            • Duration: {{ $act->duration_minutes }} min
                                        @endif
                                        @if($act->outcome)
                                            • Outcome: <strong>{{ $act->outcome }}</strong>
                                        @endif
                                    </div>
                                    @if($act->description)
                                        <div class="small mt-1 text-secondary">{{ $act->description }}</div>
                                    @endif
                                    @if($act->next_action)
                                        <div class="small mt-1 text-primary">
                                            <i class="fas fa-forward mr-1"></i><strong>Next Action:</strong> {{ $act->next_action }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if(($lead->activities_count ?? 0) > $lead->activities->count())
                            <div class="mt-3 text-center">
                                <a href="{{ route('lead_management.leads.show', array_merge(['lead' => $lead->id], request()->query(), ['activity_limit' => ($limits['activity'] ?? 15) + 15])) }}" class="btn btn-sm btn-outline-secondary">
                                    Load More Activities ({{ $lead->activities->count() }} of {{ $lead->activities_count }})
                                </a>
                            </div>
                        @endif
                    @else
                        <p class="text-muted small mb-0">No activities or internal notes logged yet.</p>
                    @endif
                </div>
            </aside>

            @php
                $totalAuditCount = $lead->audit_logs_count ?? $lead->auditLogs->count();
                $recentAuditLogs = $lead->auditLogs->take(3);
            @endphp
            <div class="lm-card">
                <div class="lm-card-head">
                    <h5 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-history"></i></span>
                        <span>Audit &amp; History Timeline</span>
                    </h5>
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="small text-muted font-weight-semibold">{{ $totalAuditCount }} event(s)</span>
                        @if($lead->auditLogs->isNotEmpty())
                            <button type="button" id="open-audit-drawer-btn" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 4px 10px;">
                                <i class="fas fa-list-ul mr-1"></i> View History
                            </button>
                        @endif
                    </div>
                </div>

                @if($recentAuditLogs->isNotEmpty())
                    <div class="lm-timeline">
                        @foreach($recentAuditLogs as $log)
                            <div class="lm-timeline-item">
                                <span class="lm-timeline-dot"></span>
                                <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                    <strong class="text-dark" style="font-size: 13.5px;">{{ ucwords(str_replace('_', ' ', $log->event_type)) }}</strong>
                                    <small class="text-muted">{{ $log->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}</small>
                                </div>
                                <div class="small text-muted">By: {{ $log->actor_name_snapshot }}</div>
                                @if($log->from_stage || $log->to_stage)
                                    <div class="small mt-1 text-dark">
                                        <strong>Stage:</strong>
                                        {{ $stages[$log->from_stage] ?? ucfirst((string) $log->from_stage) }}
                                        <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                        <span class="font-weight-bold text-primary">{{ $stages[$log->to_stage] ?? ucfirst((string) $log->to_stage) }}</span>
                                    </div>
                                @endif
                                @if(in_array($log->event_type, ['assigned', 'reassigned'], true) && (! empty($log->old_values['owner_name']) || ! empty($log->new_values['owner_name'])))
                                    <div class="small mt-1 text-dark">
                                        <strong>Owner:</strong>
                                        {{ $log->old_values['owner_name'] ?? 'Unassigned' }}
                                        <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                        <span class="font-weight-bold text-primary">{{ $log->new_values['owner_name'] ?? 'Unassigned' }}</span>
                                    </div>
                                @endif
                                @if($log->reason)
                                    <div class="small mt-1 px-2 py-1 rounded" style="background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F;">
                                        <strong>{{ in_array($log->event_type, ['assigned', 'reassigned'], true) ? 'Handover Note:' : 'Reason:' }}</strong> {{ $log->reason }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if($totalAuditCount > 3)
                        <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Showing latest 3 of {{ $totalAuditCount }} events</span>
                            <button type="button" class="btn btn-link btn-sm p-0 font-weight-bold js-open-audit-drawer" style="color: var(--orb-primary, #4B00E8); font-size: 12.5px;">
                                View all {{ $totalAuditCount }} events <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                        </div>
                    @endif
                @else
                    <p class="text-muted small mb-0">No history events recorded yet.</p>
                @endif
            </div>

            {{-- Right-Side Audit History Drawer --}}
            <div id="audit-history-backdrop" class="lm-drawer-backdrop" aria-hidden="true"></div>
            <aside id="audit-history-drawer" class="lm-drawer" aria-labelledby="audit-drawer-title" aria-hidden="true">
                <div class="lm-drawer-head">
                    <div>
                        <div class="text-uppercase font-weight-bold" style="font-size: 10.5px; opacity: .88; letter-spacing: .08em;">{{ $lead->lead_code }}</div>
                        <h5 id="audit-drawer-title" class="font-weight-bold m-0" style="font-size: 17px;">Audit &amp; History Timeline ({{ $totalAuditCount }})</h5>
                    </div>
                    <button type="button" id="close-audit-drawer-btn" class="btn btn-sm text-white" aria-label="Close history drawer" style="background: rgba(255,255,255,0.18); border-radius: 50%; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="lm-drawer-body">
                    @if($lead->auditLogs->isNotEmpty())
                        <div class="lm-timeline">
                            @foreach($lead->auditLogs as $log)
                                <div class="lm-timeline-item">
                                    <span class="lm-timeline-dot"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                        <strong class="text-dark" style="font-size: 13.5px;">{{ ucwords(str_replace('_', ' ', $log->event_type)) }}</strong>
                                        <small class="text-muted">{{ $log->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}</small>
                                    </div>
                                    <div class="small text-muted">By: {{ $log->actor_name_snapshot }}</div>
                                    @if($log->from_stage || $log->to_stage)
                                        <div class="small mt-1 text-dark">
                                            <strong>Stage:</strong>
                                            {{ $stages[$log->from_stage] ?? ucfirst((string) $log->from_stage) }}
                                            <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                            <span class="font-weight-bold text-primary">{{ $stages[$log->to_stage] ?? ucfirst((string) $log->to_stage) }}</span>
                                        </div>
                                    @endif
                                    @if(in_array($log->event_type, ['assigned', 'reassigned'], true) && (! empty($log->old_values['owner_name']) || ! empty($log->new_values['owner_name'])))
                                        <div class="small mt-1 text-dark">
                                            <strong>Owner:</strong>
                                            {{ $log->old_values['owner_name'] ?? 'Unassigned' }}
                                            <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                            <span class="font-weight-bold text-primary">{{ $log->new_values['owner_name'] ?? 'Unassigned' }}</span>
                                        </div>
                                    @endif
                                    @if($log->reason)
                                        <div class="small mt-1 px-2 py-1 rounded" style="background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F;">
                                            <strong>{{ in_array($log->event_type, ['assigned', 'reassigned'], true) ? 'Handover Note:' : 'Reason:' }}</strong> {{ $log->reason }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if(($lead->audit_logs_count ?? 0) > $lead->auditLogs->count())
                            <div class="mt-3 text-center">
                                <a href="{{ route('lead_management.leads.show', array_merge(['lead' => $lead->id], request()->query(), ['audit_limit' => ($limits['audit'] ?? 15) + 15])) }}" class="btn btn-sm btn-outline-secondary">
                                    Load More Audit Events ({{ $lead->auditLogs->count() }} of {{ $lead->audit_logs_count }})
                                </a>
                            </div>
                        @endif
                    @else
                        <p class="text-muted small mb-0">No history events recorded yet.</p>
                    @endif
                </div>
            </aside>
        </div>

        <div class="col-lg-4 mb-3">
            @if(($capabilities['stage_change'] || $capabilities['close'] || $capabilities['reopen']) && $lead->conversion_status !== 'converted')
                @php
                    $closedStages = ['won', 'lost', 'on_hold'];
                    $isCurrentlyClosed = in_array($lead->stage, $closedStages, true);
                @endphp
                <div class="lm-card">
                    <div class="lm-card-head">
                        <h6 class="lm-card-title">
                            <span class="lm-card-icon"><i class="fas fa-stream"></i></span>
                            <span>Update Pipeline Stage</span>
                        </h6>
                    </div>

                    <form method="POST" action="{{ route('lead_management.leads.stage', $lead->id) }}" id="lead-stage-form">
                        @csrf
                        <input type="hidden" name="version" value="{{ $lead->version }}">
                        @if(!empty($returnUrl))
                            <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                        @endif

                        <div class="mb-3">
                            <label class="small font-weight-bold text-dark d-block mb-1" for="stage_select">
                                Target Stage <span class="text-danger">*</span>
                            </label>
                            <select id="stage_select" name="stage" class="form-control select2-searchable @error('stage') is-invalid @enderror" required>
                                @foreach($stages as $key => $label)
                                    @php
                                        $isTargetClosed = in_array($key, $closedStages, true);
                                        $allowed = $key === $lead->stage
                                            || ($isCurrentlyClosed && ! $isTargetClosed && $capabilities['reopen'])
                                            || ($isTargetClosed && $capabilities['close'])
                                            || (! $isCurrentlyClosed && ! $isTargetClosed && $capabilities['stage_change']);
                                    @endphp
                                    @if($allowed)
                                        <option value="{{ $key }}" @selected(old('stage', $stagePrompt ?? $lead->stage) === $key)>{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('stage')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="stage-won-fields" class="d-none">
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="contract_reference">Contract Reference</label>
                                <input type="text" id="contract_reference" name="contract_reference" class="form-control @error('contract_reference') is-invalid @enderror" value="{{ old('contract_reference', $lead->contract_reference) }}" maxlength="120" placeholder="Optional PO / contract ref">
                                @error('contract_reference') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="won_remarks">Won Remarks</label>
                                <textarea id="won_remarks" name="won_remarks" rows="2" class="form-control @error('won_remarks') is-invalid @enderror" maxlength="2000" placeholder="Closing summary...">{{ old('won_remarks', $lead->won_remarks) }}</textarea>
                                @error('won_remarks') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="d-inline-flex align-items-center mb-0 small font-weight-bold text-dark" style="gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="confirm_won" value="1" @checked(old('confirm_won'))>
                                    <span>Confirm marking this lead as Won <span class="text-danger">*</span></span>
                                </label>
                                @error('confirm_won') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div id="stage-proposal-fields" class="d-none mb-2">
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="proposal_reference">Proposal Reference</label>
                                <input type="text" id="proposal_reference" name="proposal_reference" class="form-control @error('proposal_reference') is-invalid @enderror" value="{{ old('proposal_reference') }}" maxlength="120" placeholder="Proposal doc / quote ID">
                                @error('proposal_reference') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="proposal_sent_at">Proposal Sent Date &amp; Time</label>
                                <x-form.datetime-picker id="proposal_sent_at" name="proposal_sent_at" :value="old('proposal_sent_at')" :class="$errors->has('proposal_sent_at') ? 'is-invalid' : ''" />
                                @error('proposal_sent_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div id="stage-lost-fields" class="d-none">
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="lost_reason">
                                    Lost Reason <span class="text-danger">*</span>
                                </label>
                                <select id="lost_reason" name="lost_reason" class="form-control select2-searchable @error('lost_reason') is-invalid @enderror" style="width: 100%;">
                                    <option value="">-- Select Reason --</option>
                                    @foreach($lostReasons as $rKey => $rLabel)
                                        <option value="{{ $rKey }}" @selected(old('lost_reason', $lead->lost_reason) === $rKey)>{{ $rLabel }}</option>
                                    @endforeach
                                </select>
                                @error('lost_reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="lost_remarks">Lost Remarks</label>
                                <textarea id="lost_remarks" name="lost_remarks" rows="2" class="form-control @error('lost_remarks') is-invalid @enderror" maxlength="2000" placeholder="Additional context (required if Other)...">{{ old('lost_remarks', $lead->lost_remarks) }}</textarea>
                                @error('lost_remarks') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="d-inline-flex align-items-center mb-0 small font-weight-bold text-dark" style="gap: 6px; cursor: pointer;">
                                    <input type="hidden" name="cancel_open_follow_ups" value="0">
                                    <input type="checkbox" name="cancel_open_follow_ups" value="1" @checked(old('cancel_open_follow_ups', true))>
                                    <span>Cancel any open follow-ups on this lead</span>
                                </label>
                            </div>
                        </div>

                        <div id="stage-hold-fields" class="d-none">
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="on_hold_reason">
                                    On Hold Reason <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="on_hold_reason" name="on_hold_reason" class="form-control @error('on_hold_reason') is-invalid @enderror" value="{{ old('on_hold_reason', $lead->on_hold_reason) }}" maxlength="255" placeholder="Why is this lead paused?">
                                @error('on_hold_reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="on_hold_until">On Hold Until</label>
                                <x-form.date-picker name="on_hold_until" :value="old('on_hold_until', $lead->on_hold_until?->format('Y-m-d'))" />
                                @error('on_hold_until') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div id="stage-reason-field" class="mb-3">
                            <label class="small font-weight-bold text-dark d-block mb-1" for="stage_reason">
                                Notes / Reason <span id="stage-reason-req" class="text-danger d-none">*</span>
                            </label>
                            <textarea id="stage_reason" name="reason" rows="2" class="form-control @error('reason') is-invalid @enderror" maxlength="1000" placeholder="Optional transition notes (required when reopening)...">{{ old('reason') }}</textarea>
                            @error('reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="background: var(--orb-primary, #4B00E8); border-color: var(--orb-primary, #4B00E8); border-radius: 10px;">
                            <i class="fas fa-check-circle mr-1"></i> Update Stage
                        </button>
                    </form>
                </div>
            @endif

            @if(! empty($capabilities['assign']))
                <div class="lm-card">
                    <div class="lm-card-head">
                        <h6 class="lm-card-title">
                            <span class="lm-card-icon"><i class="fas fa-user-tag"></i></span>
                            <span>Assign / Reassign Owner</span>
                        </h6>
                    </div>

                    <form method="POST" action="{{ route('lead_management.leads.assign', $lead->id) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $lead->version }}">

                        <div class="mb-3">
                            <label class="small font-weight-bold text-dark d-block mb-1" for="assign_owner_employee_id">
                                New Lead Owner <span class="text-danger">*</span>
                            </label>
                            <select id="assign_owner_employee_id" name="owner_employee_id" class="form-control select2-searchable @error('owner_employee_id') is-invalid @enderror" required>
                                <option value="">-- Select Owner --</option>
                                @foreach($assignableEmployees as $emp)
                                    <option value="{{ $emp->id }}" @selected((int) old('owner_employee_id', $lead->owner_employee_id) === (int) $emp->id)>
                                        {{ $emp->display_name }} ({{ $emp->employee_code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('owner_employee_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="small font-weight-bold text-dark d-block mb-1" for="handover_note">
                                Handover Note <small class="text-muted font-weight-normal">(Optional)</small>
                            </label>
                            <textarea id="handover_note" name="handover_note" rows="2" class="form-control @error('handover_note') is-invalid @enderror" maxlength="1000" placeholder="Add context or handover instructions for the new owner...">{{ old('handover_note') }}</textarea>
                            @error('handover_note')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="background: var(--orb-primary, #4B00E8); border-color: var(--orb-primary, #4B00E8); border-radius: 10px;">
                            <i class="fas fa-exchange-alt mr-1"></i> Assign / Reassign Lead
                        </button>
                    </form>
                </div>
            @endif

            <div class="lm-card">
                <div class="lm-card-head">
                    <h6 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-calendar-alt"></i></span>
                        <span>Scheduled Follow-ups</span>
                    </h6>
                    @php
                        $totalFollowUpsCount = $lead->follow_ups_count ?? $lead->followUps->count();
                        $openFollowUps = $lead->followUps->filter(fn ($f) => ! in_array($f->status, ['completed', 'cancelled'], true));
                        $cardFollowUps = $openFollowUps->isNotEmpty()
                            ? $openFollowUps->take(3)
                            : $lead->followUps->take(3);
                    @endphp
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="badge badge-light border">{{ $totalFollowUpsCount }}</span>
                        @if($lead->followUps->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-open-drawer="followup-history-drawer" style="border-radius: 8px; font-size: 11.5px; padding: 3px 9px;">
                                <i class="fas fa-history mr-1"></i> View History
                            </button>
                        @endif
                    </div>
                </div>

                @if(! empty($capabilities['followup_manage']))
                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-block font-weight-bold" onclick="document.getElementById('schedule-followup-form').classList.toggle('d-none');">
                            <i class="fas fa-plus mr-1"></i> Schedule Follow-up
                        </button>

                        <form id="schedule-followup-form" method="POST" action="{{ route('lead_management.leads.follow-ups.store', $lead->id) }}" class="p-3 mt-2 rounded {{ $errors->hasAny(['title', 'follow_up_type', 'due_at', 'assignee_employee_id', 'notes']) ? '' : 'd-none' }}" style="background: #F9FAFB; border: 1px solid #E7EAF3;">
                            @csrf
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="fu_title">Title <span class="text-danger">*</span></label>
                                <input type="text" id="fu_title" name="title" class="form-control form-control-sm @error('title') is-invalid @enderror" value="{{ old('title') }}" maxlength="200" required placeholder="e.g. Proposal Review Call">
                                @error('title') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <label class="small font-weight-bold text-dark d-block mb-1" for="fu_type">Type <span class="text-danger">*</span></label>
                                    <select id="fu_type" name="follow_up_type" class="form-control form-control-sm select2-searchable" style="width: 100%;" required>
                                        <option value="call" @selected(old('follow_up_type', 'call') === 'call')>Call</option>
                                        <option value="email" @selected(old('follow_up_type') === 'email')>Email</option>
                                        <option value="meeting" @selected(old('follow_up_type') === 'meeting')>Meeting</option>
                                        <option value="demo" @selected(old('follow_up_type') === 'demo')>Demo</option>
                                        <option value="proposal_review" @selected(old('follow_up_type') === 'proposal_review')>Proposal Review</option>
                                        <option value="other" @selected(old('follow_up_type') === 'other')>Other</option>
                                    </select>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="small font-weight-bold text-dark d-block mb-1" for="fu_priority">Priority</label>
                                    <select id="fu_priority" name="priority" class="form-control form-control-sm select2-searchable" style="width: 100%;">
                                        @foreach($priorities as $pKey => $pLabel)
                                            <option value="{{ $pKey }}" @selected(old('priority', $lead->priority) === $pKey)>{{ $pLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="fu_due_at">Due Date &amp; Time <span class="text-danger">*</span></label>
                                <x-form.datetime-picker id="fu_due_at" name="due_at" :value="old('due_at')" :required="true" :class="'form-control-sm ' . ($errors->has('due_at') ? 'is-invalid' : '')" />
                                @error('due_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="fu_assignee">Assignee</label>
                                <select id="fu_assignee" name="assignee_employee_id" class="form-control form-control-sm select2-searchable" style="width: 100%;">
                                    @foreach($assignableEmployees as $emp)
                                        <option value="{{ $emp->id }}" @selected((int) old('assignee_employee_id', $lead->owner_employee_id) === (int) $emp->id)>
                                            {{ $emp->display_name }} ({{ $emp->employee_code }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('assignee_employee_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="small font-weight-bold text-dark d-block mb-1" for="fu_notes">Notes</label>
                                <textarea id="fu_notes" name="notes" rows="2" class="form-control form-control-sm" maxlength="2000" placeholder="Agenda or action items...">{{ old('notes') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold" style="background: var(--orb-primary, #4B00E8); border-color: var(--orb-primary, #4B00E8);">
                                Save Follow-up
                            </button>
                        </form>
                    </div>
                @endif

                @forelse($cardFollowUps as $fu)
                    @php
                        $isClosedFu = in_array($fu->status, ['completed', 'cancelled'], true);
                        $isOverdueFu = ! $isClosedFu && $fu->due_at && $fu->due_at->isPast();
                        $badgeClass = match (true) {
                            $fu->status === 'completed' => 'badge-success',
                            $fu->status === 'cancelled' => 'badge-secondary',
                            $isOverdueFu => 'badge-danger',
                            default => 'badge-info',
                        };
                        $badgeText = match (true) {
                            $fu->status === 'completed' => 'Completed',
                            $fu->status === 'cancelled' => 'Cancelled',
                            $isOverdueFu => 'Overdue',
                            default => 'Upcoming',
                        };
                    @endphp
                    <div class="p-3 mb-2" style="border: 1px solid {{ $isOverdueFu ? '#FECDCA' : '#E7EAF3' }}; border-radius: 12px; background: {{ $isOverdueFu ? '#FEF3F2' : '#FCFCFD' }};">
                        <div class="d-flex justify-content-between align-items-start" style="gap: 8px;">
                            <div class="font-weight-bold text-dark" style="font-size: 13.5px;">{{ $fu->title }}</div>
                            <span class="badge {{ $badgeClass }} px-2 py-1">{{ $badgeText }}</span>
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="far fa-clock mr-1"></i>{{ $fu->due_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                            @if($fu->reschedule_count > 0)
                                <span class="badge badge-light border ml-1">Rescheduled ×{{ $fu->reschedule_count }}</span>
                            @endif
                        </div>
                        <div class="text-muted small mt-1">
                            Assignee: {{ optional(optional($fu->assignee)->user)->name ?? 'Lead Owner' }}
                        </div>
                        @if($fu->notes)
                            <div class="small text-secondary mt-2 pt-2 border-top">{{ $fu->notes }}</div>
                        @endif
                        @if($fu->completion_notes)
                            <div class="small text-dark mt-2 pt-2 border-top">
                                <strong>{{ $fu->status === 'cancelled' ? 'Cancel Reason:' : 'Outcome:' }}</strong> {{ $fu->completion_notes }}
                                @if($fu->completer)
                                    <span class="text-muted">({{ $fu->completer->name }})</span>
                                @endif
                            </div>
                        @endif

                        @if(! $isClosedFu && ! empty($capabilities['followup_manage']))
                            <div class="d-flex flex-wrap mt-2 pt-2 border-top" style="gap: 6px;">
                                <button type="button" class="btn btn-xs btn-outline-success px-2 py-1" style="font-size: 11px;" onclick="document.getElementById('fu-complete-{{ $fu->id }}').classList.toggle('d-none');">
                                    <i class="fas fa-check mr-1"></i> Complete
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-primary px-2 py-1" style="font-size: 11px;" onclick="document.getElementById('fu-reschedule-{{ $fu->id }}').classList.toggle('d-none');">
                                    <i class="fas fa-calendar-alt mr-1"></i> Reschedule
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-danger px-2 py-1" style="font-size: 11px;" onclick="document.getElementById('fu-cancel-{{ $fu->id }}').classList.toggle('d-none');">
                                    <i class="fas fa-times mr-1"></i> Cancel
                                </button>
                            </div>

                            <form id="fu-complete-{{ $fu->id }}" method="POST" action="{{ route('lead_management.leads.follow-ups.complete', [$lead->id, $fu->id]) }}" class="mt-2 d-none">
                                @csrf
                                <input type="text" name="completion_notes" class="form-control form-control-sm mb-1" maxlength="2000" placeholder="Outcome / completion notes (optional)">
                                <button type="submit" class="btn btn-sm btn-success btn-block">Mark Completed</button>
                            </form>

                            <form id="fu-reschedule-{{ $fu->id }}" method="POST" action="{{ route('lead_management.leads.follow-ups.reschedule', [$lead->id, $fu->id]) }}" class="mt-2 d-none">
                                @csrf
                                <div class="mb-1">
                                    <x-form.datetime-picker :id="'reschedule_due_at_' . $fu->id" name="due_at" :required="true" class="form-control-sm" />
                                </div>
                                <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="1000" required placeholder="Reschedule reason *">
                                <button type="submit" class="btn btn-sm btn-primary btn-block">Save New Time</button>
                            </form>

                            <form id="fu-cancel-{{ $fu->id }}" method="POST" action="{{ route('lead_management.leads.follow-ups.cancel', [$lead->id, $fu->id]) }}" class="mt-2 d-none">
                                @csrf
                                <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="1000" required placeholder="Cancellation reason *">
                                <button type="submit" class="btn btn-sm btn-danger btn-block">Confirm Cancel</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small mb-0">No follow-ups scheduled yet.</p>
                @endforelse
                @if($totalFollowUpsCount > $cardFollowUps->count())
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Showing {{ $cardFollowUps->count() }} of {{ $totalFollowUpsCount }}</span>
                        <button type="button" class="btn btn-link btn-sm p-0 font-weight-bold" data-open-drawer="followup-history-drawer" style="color: var(--orb-primary, #4B00E8); font-size: 12px;">
                            View all {{ $totalFollowUpsCount }} <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                @endif
            </div>

            {{-- Right-Side Follow-ups History Drawer --}}
            <aside id="followup-history-drawer" class="lm-drawer" aria-labelledby="followup-drawer-title" aria-hidden="true">
                <div class="lm-drawer-head">
                    <div>
                        <div class="text-uppercase font-weight-bold" style="font-size: 10.5px; opacity: .88; letter-spacing: .08em;">{{ $lead->lead_code }}</div>
                        <h5 id="followup-drawer-title" class="font-weight-bold m-0" style="font-size: 17px;">Scheduled Follow-ups History ({{ $totalFollowUpsCount }})</h5>
                    </div>
                    <button type="button" class="btn btn-sm text-white" data-close-drawer aria-label="Close follow-ups drawer" style="background: rgba(255,255,255,0.18); border-radius: 50%; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="lm-drawer-body">
                    @forelse($lead->followUps as $fu)
                        @php
                            $isClosedFu = in_array($fu->status, ['completed', 'cancelled'], true);
                            $isOverdueFu = ! $isClosedFu && $fu->due_at && $fu->due_at->isPast();
                            $badgeClass = match (true) {
                                $fu->status === 'completed' => 'badge-success',
                                $fu->status === 'cancelled' => 'badge-secondary',
                                $isOverdueFu => 'badge-danger',
                                default => 'badge-info',
                            };
                            $badgeText = match (true) {
                                $fu->status === 'completed' => 'Completed',
                                $fu->status === 'cancelled' => 'Cancelled',
                                $isOverdueFu => 'Overdue',
                                default => 'Upcoming',
                            };
                        @endphp
                        <div class="p-3 mb-2" style="border: 1px solid {{ $isOverdueFu ? '#FECDCA' : '#E7EAF3' }}; border-radius: 12px; background: {{ $isOverdueFu ? '#FEF3F2' : '#FCFCFD' }};">
                            <div class="d-flex justify-content-between align-items-start" style="gap: 8px;">
                                <div class="font-weight-bold text-dark" style="font-size: 13.5px;">{{ $fu->title }}</div>
                                <span class="badge {{ $badgeClass }} px-2 py-1">{{ $badgeText }}</span>
                            </div>
                            <div class="text-muted small mt-1">
                                <i class="far fa-clock mr-1"></i>{{ $fu->due_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                @if($fu->reschedule_count > 0)
                                    <span class="badge badge-light border ml-1">Rescheduled ×{{ $fu->reschedule_count }}</span>
                                @endif
                            </div>
                            <div class="text-muted small mt-1">
                                Assignee: {{ optional(optional($fu->assignee)->user)->name ?? 'Lead Owner' }}
                            </div>
                            @if($fu->notes)
                                <div class="small text-secondary mt-2 pt-2 border-top">{{ $fu->notes }}</div>
                            @endif
                            @if($fu->completion_notes)
                                <div class="small text-dark mt-2 pt-2 border-top">
                                    <strong>{{ $fu->status === 'cancelled' ? 'Cancel Reason:' : 'Outcome:' }}</strong> {{ $fu->completion_notes }}
                                    @if($fu->completer)
                                        <span class="text-muted">({{ $fu->completer->name }})</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No follow-ups scheduled yet.</p>
                    @endforelse
                    @if(($lead->follow_ups_count ?? 0) > $lead->followUps->count())
                        <div class="mt-3 text-center">
                            <a href="{{ route('lead_management.leads.show', array_merge(['lead' => $lead->id], request()->query(), ['follow_up_limit' => ($limits['follow_up'] ?? 15) + 15])) }}" class="btn btn-sm btn-outline-secondary">
                                Load More Follow-ups ({{ $lead->followUps->count() }} of {{ $lead->follow_ups_count }})
                            </a>
                        </div>
                    @endif
                </div>
            </aside>

            <div class="lm-card">
                <div class="lm-card-head">
                    <h6 class="lm-card-title">
                        <span class="lm-card-icon"><i class="fas fa-shield-alt"></i></span>
                        <span>Your Access Capabilities</span>
                    </h6>
                </div>

                <div>
                    <div class="lm-cap-row">
                        <span class="text-secondary">Edit Lead</span>
                        <span class="{{ $capabilities['edit'] ? 'lm-badge-yes' : 'lm-badge-no' }}">{{ $capabilities['edit'] ? 'Allowed' : 'Read-only' }}</span>
                    </div>
                    <div class="lm-cap-row">
                        <span class="text-secondary">Assign Owner</span>
                        <span class="{{ $capabilities['assign'] ? 'lm-badge-yes' : 'lm-badge-no' }}">{{ $capabilities['assign'] ? 'Allowed' : 'No' }}</span>
                    </div>
                    <div class="lm-cap-row">
                        <span class="text-secondary">Change Stage</span>
                        <span class="{{ $capabilities['stage_change'] ? 'lm-badge-yes' : 'lm-badge-no' }}">{{ $capabilities['stage_change'] ? 'Allowed' : 'No' }}</span>
                    </div>
                    <div class="lm-cap-row">
                        <span class="text-secondary">Close (Won/Lost/Hold)</span>
                        <span class="{{ $capabilities['close'] ? 'lm-badge-yes' : 'lm-badge-no' }}">{{ $capabilities['close'] ? 'Allowed' : 'No' }}</span>
                    </div>
                    <div class="lm-cap-row">
                        <span class="text-secondary">Convert to Project</span>
                        <span class="{{ $capabilities['convert'] ? 'lm-badge-yes' : 'lm-badge-no' }}">{{ $capabilities['convert'] ? 'Allowed' : 'No' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('_script')
<script>
(function () {
    const stageSelect = document.getElementById('stage_select');
    if (!stageSelect) return;

    const currentStage = @json($lead->stage);
    const closedStages = ['won', 'lost', 'on_hold'];
    const wonBox = document.getElementById('stage-won-fields');
    const proposalBox = document.getElementById('stage-proposal-fields');
    const lostBox = document.getElementById('stage-lost-fields');
    const holdBox = document.getElementById('stage-hold-fields');
    const reasonReq = document.getElementById('stage-reason-req');
    const reasonInput = document.getElementById('stage_reason');

    function syncStageFields() {
        const val = stageSelect.value;
        wonBox?.classList.toggle('d-none', val !== 'won');
        proposalBox?.classList.toggle('d-none', val !== 'proposal_sent');
        lostBox?.classList.toggle('d-none', val !== 'lost');
        holdBox?.classList.toggle('d-none', val !== 'on_hold');

        const isReopen = closedStages.includes(currentStage) && !closedStages.includes(val);
        reasonReq?.classList.toggle('d-none', !isReopen);
        if (reasonInput) reasonInput.required = isReopen;
    }

    const actAtInput = document.getElementById('activity_at');
    const actWarn = document.getElementById('activity-future-warning');
    function syncActivityWarning() {
        if (!actAtInput || !actWarn || !actAtInput.value) return;
        const chosen = new Date(actAtInput.value);
        actWarn.classList.toggle('d-none', !(chosen instanceof Date && !isNaN(chosen) && chosen.getTime() > Date.now()));
    }
    actAtInput?.addEventListener('change', syncActivityWarning);

    const createFuCheck = document.getElementById('activity_create_follow_up');
    const inlineFuBox = document.getElementById('activity-inline-followup');
    createFuCheck?.addEventListener('change', function () {
        inlineFuBox?.classList.toggle('d-none', !this.checked);
    });

    syncStageFields();
    stageSelect.addEventListener('change', syncStageFields);
    if (window.jQuery) {
        window.jQuery(stageSelect).on('change', syncStageFields);
    }
})();

(function () {
    const backdrop = document.getElementById('audit-history-backdrop');
    const drawers = document.querySelectorAll('.lm-drawer');
    if (!backdrop || !drawers.length) return;

    function closeAllDrawers() {
        drawers.forEach(function (d) {
            d.classList.remove('is-open');
            d.setAttribute('aria-hidden', 'true');
        });
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    function openDrawerById(id) {
        const target = document.getElementById(id);
        if (!target) return;
        closeAllDrawers();
        target.classList.add('is-open');
        target.setAttribute('aria-hidden', 'false');
        backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    document.getElementById('open-audit-drawer-btn')?.addEventListener('click', function () {
        openDrawerById('audit-history-drawer');
    });
    document.querySelectorAll('.js-open-audit-drawer').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openDrawerById('audit-history-drawer');
        });
    });
    document.querySelectorAll('[data-open-drawer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openDrawerById(btn.getAttribute('data-open-drawer'));
        });
    });
    document.getElementById('close-audit-drawer-btn')?.addEventListener('click', closeAllDrawers);
    document.querySelectorAll('[data-close-drawer]').forEach(function (btn) {
        btn.addEventListener('click', closeAllDrawers);
    });
    backdrop.addEventListener('click', closeAllDrawers);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllDrawers();
        }
    });
})();
</script>
@endsection
