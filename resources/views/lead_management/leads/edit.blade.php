@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Edit ' . $lead->lead_code)

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .lm-page {
        padding: 14px 16px 36px;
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
    .lm-hero-kicker {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        opacity: 0.85;
        margin-bottom: 4px;
    }
    .lm-hero-title {
        font-size: 24px;
        font-weight: 800;
        margin: 0 0 6px;
        color: #ffffff;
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
        padding: 8px 15px;
        font-weight: 600;
        font-size: 13px;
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
        padding: 22px 24px;
        margin-bottom: 18px;
    }
    .lm-section-head {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 14px;
        margin-bottom: 18px;
        border-bottom: 1px solid #EEF1F7;
    }
    .lm-step-badge {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #F4F2FF;
        color: var(--orb-primary, #4B00E8);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }
    .lm-section-title { font-size: 16px; font-weight: 700; color: #101828; margin: 0; }
    .lm-section-desc { font-size: 12px; color: #667085; margin: 0; }
    .lm-label { font-size: 12.5px; font-weight: 600; color: #344054; margin-bottom: 6px; display: block; }
    .lm-input, .lm-textarea {
        border: 1px solid #D0D5DD;
        border-radius: 10px;
        font-size: 13.5px;
        color: #101828;
    }
    .lm-input { height: 42px; padding: 8px 12px; }
    .lm-action-bar {
        background: #ffffff;
        border: 1px solid #E7EAF3;
        border-radius: 16px;
        padding: 14px 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .lm-btn-submit {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-weight: 600;
        font-size: 14px;
        box-shadow: 0 6px 16px rgba(75, 0, 232, 0.22);
    }
    .lm-btn-submit:hover { color: #ffffff; opacity: 0.95; }

    /* Select2 Multi-Select & Single-Select Polish */
    .lm-page .select2-container--default .select2-selection--multiple {
        min-height: 42px !important;
        padding: 4px 30px 4px 10px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 10px !important;
        background-color: #ffffff !important;
        display: flex !important;
        align-items: center !important;
        flex-wrap: wrap !important;
    }
    .lm-page .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: var(--orb-primary, #4B00E8) !important;
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.10) !important;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100%;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background: #F4F2FF !important;
        border: 1px solid rgba(75, 0, 232, 0.22) !important;
        color: var(--orb-primary, #4B00E8) !important;
        border-radius: 999px !important;
        padding: 3px 10px !important;
        margin: 0 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        line-height: 1.4 !important;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        position: static !important;
        border: none !important;
        background: transparent !important;
        color: var(--orb-primary, #4B00E8) !important;
        padding: 0 2px 0 0 !important;
        margin: 0 !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #FF5252 !important;
        background: transparent !important;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-search--inline {
        margin: 0 !important;
        flex: 1 1 120px;
    }
    .lm-page .select2-container--default .select2-selection--multiple .select2-search__field {
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        margin: 2px 0 !important;
        padding: 0 4px !important;
        height: 26px !important;
        font-size: 13.5px !important;
        width: 100% !important;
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
        height: 40px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 10px !important;
        display: flex !important;
        align-items: center !important;
    }
</style>
@endsection

@section('_content')
@php
    $oldInterests = (array) old('service_interests', $selectedInterests);
@endphp
<div class="lm-page">
    <div class="lm-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
            <div>
                <div class="lm-hero-kicker">Edit Lead • {{ $lead->lead_code }}</div>
                <h1 class="lm-hero-title">{{ $lead->company_name }}</h1>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <span class="lm-hero-pill"><i class="fas fa-hashtag"></i> Lead ID: {{ $lead->lead_code }}</span>
                    <span class="lm-hero-pill"><i class="fas fa-user"></i> Created by: {{ optional($lead->creator)->name ?? 'System' }}</span>
                    <span class="lm-hero-pill"><i class="fas fa-calendar"></i> Created: {{ $lead->created_at?->format('d M Y, h:i A') }}</span>
                    <span class="lm-hero-pill"><i class="fas fa-layer-group"></i> Stage (Read-only): {{ $stages[$lead->stage] ?? ucfirst($lead->stage) }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <a href="{{ route('lead_management.leads.show', $lead->id) }}" class="btn lm-btn-glass">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Details
                </a>
            </div>
        </div>
    </div>

    @include('components.alerts')

    @if($errors->has('version'))
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center mb-3" style="border-radius: 14px;" role="alert">
            <div>
                <strong><i class="fas fa-sync-alt mr-1"></i> Version Conflict:</strong>
                <span>{{ $errors->first('version') }}</span>
            </div>
            <a href="{{ route('lead_management.leads.edit', $lead->id) }}" class="btn btn-sm btn-warning font-weight-bold">Reload Latest Data</a>
        </div>
    @endif

    <form id="edit-lead-form" action="{{ route('lead_management.leads.update', $lead->id) }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $lead->version) }}">

        <div id="duplicate-error-box" class="alert alert-danger shadow-sm d-none mb-3" style="border-radius: 14px;" role="alert">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <span class="small font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i> Unable to verify potential duplicates right now. Please retry.</span>
                <button type="button" id="btn-retry-duplicates" class="btn btn-sm btn-outline-danger">Retry Check</button>
            </div>
        </div>

        <div id="duplicate-warning-box" class="shadow-sm {{ $errors->has('duplicate_override_reason') || old('confirm_duplicate_override') ? '' : 'd-none' }} mb-3" style="background: #FFFBEB; border: 1px solid #FDE68A; border-left: 4px solid #F59E0B; border-radius: 14px; padding: 12px 16px; color: #78350F;" role="alert">
            <div class="d-flex align-items-center" style="gap: 10px;">
                <span class="font-weight-bold" style="color: #92400E; font-size: 13.5px;">Potential Duplicate Lead(s) Detected</span>
                <span class="small" style="color: #B45309;">— Matching email, phone, company, or website found:</span>
            </div>
            <ul id="duplicate-list" class="list-unstyled d-flex flex-wrap mb-0 mt-2" style="gap: 6px;"></ul>

            @if($canOverrideDuplicate)
                <div class="mt-2 pt-2 d-flex flex-wrap align-items-center" style="border-top: 1px solid #FDE68A; gap: 12px;">
                    <label class="d-inline-flex align-items-center mb-0" style="gap: 7px; cursor: pointer; font-weight: 600; color: #78350F; font-size: 13px;" for="confirm_duplicate_override">
                        <input type="hidden" name="confirm_duplicate_override" value="0">
                        <input type="checkbox" id="confirm_duplicate_override" name="confirm_duplicate_override" value="1" @checked(old('confirm_duplicate_override'))>
                        <span>Confirm Override &amp; Save Anyway</span>
                    </label>
                    <div class="flex-grow-1" style="min-width: 240px;">
                        <input type="text" id="duplicate_override_reason" name="duplicate_override_reason" class="form-control form-control-sm lm-input @error('duplicate_override_reason') is-invalid @enderror" style="height: 34px;" value="{{ old('duplicate_override_reason') }}" placeholder="Override Reason *" maxlength="255">
                        @error('duplicate_override_reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            @else
                <div class="mt-2 pt-2 text-danger small font-weight-bold" style="border-top: 1px solid #FDE68A;">
                    Your role does not have permission to override duplicate warnings (<code>leads.duplicate_override</code>).
                </div>
            @endif
        </div>

        <div class="lm-card">
            <div class="lm-section-head">
                <span class="lm-step-badge"><i class="fas fa-user-tie"></i></span>
                <div>
                    <h5 class="lm-section-title">Contact &amp; Company Information</h5>
                    <p class="lm-section-desc">Immutable fields (Lead ID, Creator, Created Date, Stage) are locked.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="full_name">Contact Person Name <span class="text-danger">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control lm-input @error('full_name') is-invalid @enderror" value="{{ old('full_name', $lead->full_name) }}" required maxlength="150">
                    @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="company_name">Company Name <span class="text-danger">*</span></label>
                    <input type="text" id="company_name" name="company_name" class="form-control lm-input @error('company_name') is-invalid @enderror" value="{{ old('company_name', $lead->company_name) }}" required maxlength="180">
                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="designation">Designation / Role</label>
                    <input type="text" id="designation" name="designation" class="form-control lm-input @error('designation') is-invalid @enderror" value="{{ old('designation', $lead->designation) }}" maxlength="120">
                    @error('designation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-email">Email</label>
                    <input type="email" name="email" id="lead-email" class="form-control lm-input @error('email') is-invalid @enderror" value="{{ old('email', $lead->email) }}" maxlength="191">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-phone">Phone</label>
                    <input type="text" name="phone" id="lead-phone" class="form-control lm-input @error('phone') is-invalid @enderror" value="{{ old('phone', $lead->phone) }}" maxlength="30">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="alternate_phone">Alternate Phone</label>
                    <input type="text" id="alternate_phone" name="alternate_phone" class="form-control lm-input @error('alternate_phone') is-invalid @enderror" value="{{ old('alternate_phone', $lead->alternate_phone) }}" maxlength="30">
                    @error('alternate_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="website">Website</label>
                    <input type="url" id="website" name="website" class="form-control lm-input @error('website') is-invalid @enderror" value="{{ old('website', $lead->website) }}" maxlength="255">
                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="industry">Industry</label>
                    <select id="industry" name="industry" class="form-control select2-searchable @error('industry') is-invalid @enderror" data-placeholder="Select Industry">
                        <option value="">-- Select Industry --</option>
                        @foreach($industries as $iKey => $iLabel)
                            <option value="{{ $iKey }}" @selected(old('industry', $lead->industry) === $iKey)>{{ $iLabel }}</option>
                        @endforeach
                    </select>
                    @error('industry') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="city">City</label>
                    <input type="text" id="city" name="city" class="form-control lm-input @error('city') is-invalid @enderror" value="{{ old('city', $lead->city) }}" maxlength="100">
                    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="state">State</label>
                    <input type="text" id="state" name="state" class="form-control lm-input @error('state') is-invalid @enderror" value="{{ old('state', $lead->state) }}" maxlength="100">
                    @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="country">Country</label>
                    <input type="text" id="country" name="country" class="form-control lm-input @error('country') is-invalid @enderror" value="{{ old('country', $lead->country ?? 'India') }}" maxlength="100">
                    @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="lm-card">
            <div class="lm-section-head">
                <span class="lm-step-badge"><i class="fas fa-briefcase"></i></span>
                <div>
                    <h5 class="lm-section-title">Lead Source, Service Interest &amp; Deal Details</h5>
                    <p class="lm-section-desc">Stage changes are handled through the controlled pipeline workflow.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-source">Lead Source <span class="text-danger">*</span></label>
                    <select name="source" id="lead-source" class="form-control select2-searchable @error('source') is-invalid @enderror" required>
                        @foreach($sources as $key => $label)
                            <option value="{{ $key }}" @selected(old('source', $lead->source) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('source') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="source_detail">Source Detail</label>
                    <input type="text" id="source_detail" name="source_detail" class="form-control lm-input @error('source_detail') is-invalid @enderror" value="{{ old('source_detail', $lead->source_detail) }}" maxlength="180">
                    @error('source_detail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label">Current Owner (Read-only)</label>
                    <input type="text" class="form-control lm-input bg-light" value="{{ optional(optional($lead->owner)->user)->name ?? 'Unassigned' }}" readonly>
                </div>

                <div class="col-md-12 mb-4">
                    <label class="lm-label" for="service_interests">Service Interests <span class="text-danger">*</span></label>
                    <select id="service_interests" name="service_interests[]" class="form-control select2-searchable @error('service_interests') is-invalid @enderror" multiple required>
                        @foreach($serviceInterests as $key => $label)
                            <option value="{{ $key }}" @selected(in_array($key, $oldInterests, true))>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if($errors->has('service_interests') || $errors->has('service_interests.*'))
                        <div class="text-danger small mt-2 font-weight-bold d-block">
                            {{ $errors->first('service_interests') ?: $errors->first('service_interests.*') }}
                        </div>
                    @endif
                    <div id="other-service-interest-wrap" class="mt-3" style="display: {{ in_array('other', $oldInterests, true) || $errors->has('other_service_interest') ? 'block' : 'none' }};">
                        <label class="lm-label" for="other_service_interest">Please specify the service <span class="text-danger">*</span></label>
                        <input type="text" id="other_service_interest" name="other_service_interest" class="form-control lm-input @error('other_service_interest') is-invalid @enderror" value="{{ old('other_service_interest', $otherServiceInterest) }}" maxlength="120">
                        @error('other_service_interest') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="form-control select2-searchable @error('priority') is-invalid @enderror" data-allow-clear="false">
                        @foreach($priorities as $key => $label)
                            <option value="{{ $key }}" @selected(old('priority', $lead->priority) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="estimated_value">Estimated Deal Value</label>
                    <input type="number" id="estimated_value" step="0.01" min="0" name="estimated_value" class="form-control lm-input @error('estimated_value') is-invalid @enderror" value="{{ old('estimated_value', $lead->estimated_value) }}">
                    @error('estimated_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="currency">Currency</label>
                    <select id="currency" name="currency" class="form-control select2-searchable @error('currency') is-invalid @enderror" data-allow-clear="false">
                        @foreach($currencies as $cKey => $cLabel)
                            <option value="{{ $cKey }}" @selected(old('currency', $lead->currency ?? 'INR') === $cKey)>{{ $cLabel }}</option>
                        @endforeach
                    </select>
                    @error('currency') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="expected_close_date">Expected Close Date</label>
                    <x-form.date-picker name="expected_close_date" :value="old('expected_close_date', $lead->expected_close_date?->format('Y-m-d'))" />
                    @error('expected_close_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-12 mb-1">
                    <label class="lm-label" for="requirement_summary">Requirement Summary</label>
                    <textarea id="requirement_summary" name="requirement_summary" rows="3" class="form-control lm-textarea @error('requirement_summary') is-invalid @enderror" maxlength="5000">{{ old('requirement_summary', $lead->requirement_summary) }}</textarea>
                    @error('requirement_summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="lm-action-bar">
            <span class="small text-muted"><i class="fas fa-history mr-1"></i> Version {{ $lead->version }} • Changes are audited with old/new values.</span>
            <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                <button type="button" id="btn-check-duplicates" class="btn btn-outline-secondary">
                    <i class="fas fa-search mr-1"></i> Check Duplicates
                </button>
                <button type="submit" class="btn lm-btn-submit">
                    <i class="fas fa-save mr-1"></i> Save Changes
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('_script')
<script>
(function () {
    const checkUrl = @json(route('lead_management.leads.check-duplicates'));
    const csrfToken = @json(csrf_token());
    const ignoreLeadId = @json($lead->id);
    const emailInput = document.getElementById('lead-email');
    const phoneInput = document.getElementById('lead-phone');
    const companyInput = document.getElementById('company_name');
    const websiteInput = document.getElementById('website');
    const warningBox = document.getElementById('duplicate-warning-box');
    const errorBox = document.getElementById('duplicate-error-box');
    const dupList = document.getElementById('duplicate-list');
    const serviceInterestsSelect = document.getElementById('service_interests');
    const otherWrap = document.getElementById('other-service-interest-wrap');
    const otherInput = document.getElementById('other_service_interest');

    function syncOtherServiceInterest() {
        if (!serviceInterestsSelect || !otherWrap || !otherInput) return;
        const selected = Array.from(serviceInterestsSelect.selectedOptions).map(o => o.value);
        const hasOther = selected.includes('other');
        otherWrap.style.display = hasOther ? 'block' : 'none';
        otherInput.required = hasOther;
    }

    if (serviceInterestsSelect) {
        serviceInterestsSelect.addEventListener('change', syncOtherServiceInterest);
        if (window.jQuery) {
            window.jQuery(serviceInterestsSelect).on('change', syncOtherServiceInterest);
        }
    }

    async function runDuplicateCheck() {
        const email = emailInput ? emailInput.value.trim() : '';
        const phone = phoneInput ? phoneInput.value.trim() : '';
        const companyName = companyInput ? companyInput.value.trim() : '';
        const website = websiteInput ? websiteInput.value.trim() : '';

        if (!email && !phone && !companyName && !website) {
            warningBox.classList.add('d-none');
            errorBox.classList.add('d-none');
            return;
        }

        try {
            const res = await fetch(checkUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email,
                    phone,
                    company_name: companyName,
                    website,
                    ignore_lead_id: ignoreLeadId
                })
            });

            if (!res.ok) throw new Error('Duplicate check failed');
            const payload = await res.json();
            errorBox.classList.add('d-none');

            if (payload.has_duplicates) {
                dupList.innerHTML = '';
                (payload.duplicates || []).forEach(function (d) {
                    const li = document.createElement('li');
                    li.className = 'badge badge-light border px-2 py-1';
                    li.textContent = `${d.lead_code} — ${d.company_name} (${d.full_name})`;
                    dupList.appendChild(li);
                });
                if (payload.has_restricted_duplicates) {
                    const li = document.createElement('li');
                    li.className = 'badge badge-warning px-2 py-1';
                    li.textContent = 'Another restricted-scope lead matched.';
                    dupList.appendChild(li);
                }
                warningBox.classList.remove('d-none');
            } else {
                warningBox.classList.add('d-none');
            }
        } catch (e) {
            errorBox.classList.remove('d-none');
        }
    }

    document.getElementById('btn-check-duplicates')?.addEventListener('click', runDuplicateCheck);
    document.getElementById('btn-retry-duplicates')?.addEventListener('click', runDuplicateCheck);
    if (warningBox && !warningBox.classList.contains('d-none')) {
        runDuplicateCheck();
    }
})();
</script>
@endsection

