@extends('layouts.panel', ['active' => 'lead_management'])

@section('page_title', 'Create Lead')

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
        opacity: 0.85;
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
        opacity: 0.9;
        margin: 0;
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
    .lm-section-title {
        font-size: 16px;
        font-weight: 700;
        color: #101828;
        margin: 0;
    }
    .lm-section-desc {
        font-size: 12px;
        color: #667085;
        margin: 0;
    }
    .lm-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 6px;
        display: block;
    }
    .lm-input, .lm-select, .lm-textarea {
        border: 1px solid #D0D5DD;
        border-radius: 10px;
        font-size: 13.5px;
        color: #101828;
        background-color: #ffffff;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .lm-input, .lm-select {
        height: 40px;
    }
    .lm-input:focus, .lm-select:focus, .lm-textarea:focus {
        border-color: var(--orb-primary, #4B00E8);
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.10);
    }
    .lm-chip-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .lm-chip-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 38px;
        padding: 0 14px;
        border: 1px solid #D0D5DD;
        border-radius: 999px;
        background: #ffffff;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        color: #344054;
        margin: 0;
        white-space: nowrap;
        transition: all 0.15s ease;
        user-select: none;
    }
    .lm-chip-label:hover {
        border-color: var(--orb-primary, #4B00E8);
        background: #F9F8FF;
        color: var(--orb-primary, #4B00E8);
    }
    .lm-chip-input:checked + .lm-chip-label {
        border-color: var(--orb-primary, #4B00E8);
        background: #F4F2FF;
        color: var(--orb-primary, #4B00E8);
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(75, 0, 232, 0.12);
    }
    .lm-chip-input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .lm-chip-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 1.5px solid #98A2B3;
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        color: #ffffff;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }
    .lm-chip-dot i {
        opacity: 0;
        transform: scale(0.6);
        transition: all 0.15s ease;
    }
    .lm-chip-input:checked + .lm-chip-label .lm-chip-dot {
        background: var(--orb-primary, #4B00E8);
        border-color: var(--orb-primary, #4B00E8);
    }
    .lm-chip-input:checked + .lm-chip-label .lm-chip-dot i {
        opacity: 1;
        transform: scale(1);
    }
    .lm-action-bar {
        background: #ffffff;
        border: 1px solid #E7EAF3;
        border-radius: 16px;
        padding: 14px 22px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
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
    .lm-btn-submit:hover {
        color: #ffffff;
        opacity: 0.94;
    }
    .lm-btn-secondary {
        background: #F8FAFC;
        color: #344054;
        border: 1px solid #D0D5DD;
        border-radius: 10px;
        padding: 9px 18px;
        font-weight: 600;
        font-size: 13.5px;
    }

    /* Select2 Multi-Select Polish (Service Interests) */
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
    .lm-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        padding-left: 12px !important;
        font-size: 13.5px !important;
        color: #101828 !important;
    }
    .lm-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 8px !important;
    }
</style>
@endsection

@section('_content')
<div class="lm-page">
    <div class="lm-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
            <div>
                <div class="lm-hero-kicker">Lead Management • New Intake</div>
                <h1 class="lm-hero-title">Create New Lead</h1>
                <p class="lm-hero-sub">Capture prospect details, assign an active owner, and run duplicate checks before saving.</p>
            </div>
        </div>
    </div>

    @include('components.alerts')

    <form id="create-lead-form" action="{{ route('lead_management.leads.store') }}" method="POST">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

        <div id="duplicate-error-box" class="alert alert-danger shadow-sm d-none mb-3" style="border-radius: 14px;" role="alert">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <span class="small font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i> Unable to verify potential duplicates right now. Please retry.</span>
                <button type="button" id="btn-retry-duplicates" class="btn btn-sm btn-outline-danger">Retry Check</button>
            </div>
        </div>

        <div id="duplicate-warning-box" class="shadow-sm {{ $errors->has('duplicate_override_reason') || old('confirm_duplicate_override') ? '' : 'd-none' }} mb-3" style="background: #FFFBEB; border: 1px solid #FDE68A; border-left: 4px solid #F59E0B; border-radius: 14px; padding: 12px 16px; color: #78350F;" role="alert">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span style="width: 28px; height: 28px; border-radius: 8px; background: #FEF3C7; color: #D97706; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 13px;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                    <div>
                        <span class="font-weight-bold" style="color: #92400E; font-size: 13.5px;">Potential Duplicate Lead(s) Detected</span>
                        <span class="small ml-1" style="color: #B45309;">— Matching email, phone, company, or website found:</span>
                    </div>
                </div>
            </div>

            <ul id="duplicate-list" class="list-unstyled d-flex flex-wrap mb-0 mt-2" style="gap: 6px;"></ul>

            @if($canOverrideDuplicate)
                <div class="mt-2 pt-2 d-flex flex-wrap align-items-center" style="border-top: 1px solid #FDE68A; gap: 12px;">
                    <label class="d-inline-flex align-items-center mb-0" style="gap: 7px; cursor: pointer; font-weight: 600; color: #78350F; font-size: 13px; white-space: nowrap;" for="confirm_duplicate_override">
                        <input type="hidden" name="confirm_duplicate_override" value="0">
                        <input type="checkbox" id="confirm_duplicate_override" name="confirm_duplicate_override" value="1" style="width: 15px; height: 15px; accent-color: #D97706; cursor: pointer;" @checked(old('confirm_duplicate_override'))>
                        <span>Confirm Override &amp; Save Anyway</span>
                    </label>
                    <div class="flex-grow-1" style="min-width: 240px;">
                        <input type="text" id="duplicate_override_reason" name="duplicate_override_reason" aria-label="Override Reason" class="form-control form-control-sm lm-input @error('duplicate_override_reason') is-invalid @enderror" style="height: 34px; background: #ffffff; font-size: 13px;" value="{{ old('duplicate_override_reason') }}" placeholder="Override Reason * (Explain why this lead should be saved despite duplicate match)" maxlength="255" @if(old('confirm_duplicate_override')) required @endif>
                        @error('duplicate_override_reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            @else
                <div class="mt-2 pt-2 text-danger small font-weight-bold" style="border-top: 1px solid #FDE68A;">
                    Your role does not have permission to override duplicate warnings (<code>leads.duplicate_override</code>). Please contact your manager or admin.
                </div>
            @endif
        </div>

        {{-- Section 1: Contact & Company --}}
        <div class="lm-card">
            <div class="lm-section-head">
                <span class="lm-step-badge"><i class="fas fa-user-tie"></i></span>
                <div>
                    <h5 class="lm-section-title">Contact &amp; Company Information</h5>
                    <p class="lm-section-desc">Primary point of contact, organization details, and reachability.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="full_name">Contact Person Name <span class="text-danger">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control lm-input @error('full_name') is-invalid @enderror" value="{{ old('full_name') }}" placeholder="e.g. Amit Verma" required maxlength="150">
                    @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="company_name">Company Name <span class="text-danger">*</span></label>
                    <input type="text" id="company_name" name="company_name" class="form-control lm-input @error('company_name') is-invalid @enderror" value="{{ old('company_name') }}" placeholder="Enter company or organization name" required maxlength="180">
                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="designation">Designation / Role</label>
                    <input type="text" id="designation" name="designation" class="form-control lm-input @error('designation') is-invalid @enderror" value="{{ old('designation') }}" placeholder="e.g. VP Engineering" maxlength="120">
                    @error('designation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-email">Email <small class="text-muted font-weight-normal">(Email or Phone — at least one required)</small></label>
                    <input type="email" name="email" id="lead-email" autocomplete="email" class="form-control lm-input @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="name@company.com" maxlength="191">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-phone">Phone <small class="text-muted font-weight-normal">(Email or Phone — at least one required)</small></label>
                    <input type="text" name="phone" id="lead-phone" autocomplete="tel" class="form-control lm-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="+91 98765 43210" maxlength="30">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="alternate_phone">Alternate Phone</label>
                    <input type="text" id="alternate_phone" name="alternate_phone" class="form-control lm-input @error('alternate_phone') is-invalid @enderror" value="{{ old('alternate_phone') }}" placeholder="Optional secondary number" maxlength="30">
                    @error('alternate_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="website">Website</label>
                    <input type="url" id="website" name="website" class="form-control lm-input @error('website') is-invalid @enderror" value="{{ old('website') }}" placeholder="https://example.com" maxlength="255">
                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="industry">Industry</label>
                    <select id="industry" name="industry" class="form-control select2-searchable @error('industry') is-invalid @enderror" data-placeholder="Select Industry">
                        <option value="">-- Select Industry --</option>
                        @foreach($industries as $iKey => $iLabel)
                            <option value="{{ $iKey }}" @selected(old('industry') === $iKey)>{{ $iLabel }}</option>
                        @endforeach
                    </select>
                    @error('industry') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="city">City</label>
                    <input type="text" id="city" name="city" class="form-control lm-input @error('city') is-invalid @enderror" value="{{ old('city') }}" placeholder="City" maxlength="100">
                    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="state">State</label>
                    <input type="text" id="state" name="state" class="form-control lm-input @error('state') is-invalid @enderror" value="{{ old('state') }}" placeholder="State" maxlength="100">
                    @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 mb-3">
                    <label class="lm-label" for="country">Country</label>
                    <input type="text" id="country" name="country" class="form-control lm-input @error('country') is-invalid @enderror" value="{{ old('country', 'India') }}" placeholder="Country" maxlength="100">
                    @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- Section 2: Source, Interest & Ownership --}}
        <div class="lm-card">
            <div class="lm-section-head">
                <span class="lm-step-badge"><i class="fas fa-briefcase"></i></span>
                <div>
                    <h5 class="lm-section-title">Lead Source, Service Interest &amp; Ownership</h5>
                    <p class="lm-section-desc">Attribution, requested services, deal sizing, and assigned owner.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="lead-source">Lead Source <span class="text-danger">*</span></label>
                    <select name="source" id="lead-source" class="form-control select2-searchable @error('source') is-invalid @enderror" data-placeholder="-- Select Source --" required>
                        <option value="">-- Select Source --</option>
                        @foreach($sources as $key => $label)
                            <option value="{{ $key }}" @selected(old('source') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('source') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="source_detail">Source Detail <small class="text-muted font-weight-normal">(Required if Other)</small></label>
                    <input type="text" id="source_detail" name="source_detail" class="form-control lm-input @error('source_detail') is-invalid @enderror" value="{{ old('source_detail') }}" placeholder="Campaign, referrer, or event name" maxlength="180">
                    @error('source_detail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="owner_employee_id">Lead Owner <span class="text-danger">*</span></label>
                    <select id="owner_employee_id" name="owner_employee_id" class="form-control select2-searchable @error('owner_employee_id') is-invalid @enderror" data-placeholder="-- Select Owner --" required>
                        <option value="">-- Select Owner --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((int) old('owner_employee_id', $ownEmployeeId) === (int) $emp->id)>
                                {{ $emp->display_name }} ({{ $emp->employee_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('owner_employee_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-12 mb-4">
                    <label class="lm-label" for="service_interests">Service Interests <span class="text-danger">*</span></label>
                    @php $oldInterests = (array) old('service_interests', []); @endphp
                    <select id="service_interests" name="service_interests[]" class="form-control select2-searchable @error('service_interests') is-invalid @enderror @if($errors->has('service_interests.*')) is-invalid @endif" data-placeholder="Select one or more services" multiple required>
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
                        <input type="text" id="other_service_interest" name="other_service_interest" class="form-control lm-input @error('other_service_interest') is-invalid @enderror" value="{{ old('other_service_interest') }}" maxlength="120" placeholder="Enter the service the client is interested in" @if(in_array('other', $oldInterests, true) || $errors->has('other_service_interest')) required @endif>
                        @error('other_service_interest') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="form-control select2-searchable @error('priority') is-invalid @enderror" data-allow-clear="false">
                        @foreach($priorities as $key => $label)
                            <option value="{{ $key }}" @selected(old('priority', 'medium') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="estimated_value">Estimated Deal Value</label>
                    <input type="number" id="estimated_value" step="0.01" min="0" name="estimated_value" class="form-control lm-input @error('estimated_value') is-invalid @enderror" value="{{ old('estimated_value') }}" placeholder="0.00">
                    @error('estimated_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="currency">Currency</label>
                    <select id="currency" name="currency" class="form-control select2-searchable @error('currency') is-invalid @enderror" data-allow-clear="false">
                        @foreach($currencies as $cKey => $cLabel)
                            <option value="{{ $cKey }}" @selected(old('currency', $defaultCurrency ?? 'INR') === $cKey)>{{ $cLabel }}</option>
                        @endforeach
                    </select>
                    @error('currency') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="lm-label" for="expected_close_date">Expected Close Date</label>
                    <x-form.date-picker name="expected_close_date" :value="old('expected_close_date')" />
                    @error('expected_close_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-12 mb-1">
                    <label class="lm-label" for="requirement_summary">Requirement Summary</label>
                    <textarea id="requirement_summary" name="requirement_summary" rows="3" class="form-control lm-textarea @error('requirement_summary') is-invalid @enderror" placeholder="Summarize client requirements, key pain points, or scope notes..." maxlength="5000">{{ old('requirement_summary') }}</textarea>
                    @error('requirement_summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- Section 3: Initial Follow-up --}}
        <div class="lm-card">
            <div class="lm-section-head">
                <span class="lm-step-badge"><i class="fas fa-calendar-check"></i></span>
                <div>
                    <h5 class="lm-section-title">Initial Follow-up <span class="badge badge-light border ml-1 font-weight-normal">Optional</span></h5>
                    <p class="lm-section-desc">Schedule the first follow-up right at creation; description is required when date &amp; time is set.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="next_follow_up_at">Next Follow-up Date &amp; Time</label>
                    <x-form.datetime-picker id="next_follow_up_at" name="next_follow_up_at" :value="old('next_follow_up_at')" :class="$errors->has('next_follow_up_at') ? 'is-invalid' : ''" />
                    @error('next_follow_up_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="initial_follow_up_type">Follow-up Type</label>
                    <select id="initial_follow_up_type" name="initial_follow_up_type" class="form-control select2-searchable @error('initial_follow_up_type') is-invalid @enderror" data-allow-clear="false">
                        <option value="call" @selected(old('initial_follow_up_type', 'call') === 'call')>Call</option>
                        <option value="email" @selected(old('initial_follow_up_type') === 'email')>Email</option>
                        <option value="meeting" @selected(old('initial_follow_up_type') === 'meeting')>Meeting</option>
                        <option value="demo" @selected(old('initial_follow_up_type') === 'demo')>Demo</option>
                        <option value="proposal_review" @selected(old('initial_follow_up_type') === 'proposal_review')>Proposal Review</option>
                        <option value="other" @selected(old('initial_follow_up_type') === 'other')>Other</option>
                    </select>
                    @error('initial_follow_up_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="lm-label" for="initial_follow_up_title">Follow-up Title <small class="text-muted font-weight-normal">(Optional)</small></label>
                    <input type="text" id="initial_follow_up_title" name="initial_follow_up_title" class="form-control lm-input @error('initial_follow_up_title') is-invalid @enderror" value="{{ old('initial_follow_up_title') }}" placeholder="e.g., Discovery Call" maxlength="200">
                    @error('initial_follow_up_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-12 mb-1">
                    <label class="lm-label" for="initial_follow_up_notes">
                        Follow-up Description / Notes
                        <span id="follow-up-notes-req" class="text-danger {{ old('next_follow_up_at') ? '' : 'd-none' }}">*</span>
                    </label>
                    <textarea id="initial_follow_up_notes" name="initial_follow_up_notes" rows="2" class="form-control lm-textarea @error('initial_follow_up_notes') is-invalid @enderror" placeholder="Agenda or action items for this follow-up..." maxlength="2000" @if(old('next_follow_up_at')) required @endif>{{ old('initial_follow_up_notes') }}</textarea>
                    @error('initial_follow_up_notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="lm-action-bar">
            <span class="small text-muted"><i class="fas fa-info-circle mr-1"></i> Saving generates a unique Lead ID (<code>LD-YYYY-NNNN</code>) and logs a Lead Created audit event.</span>
            <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                <button type="button" id="btn-check-duplicates" class="btn lm-btn-secondary">
                    <i class="fas fa-search mr-1"></i> Check Duplicates
                </button>
                <button type="submit" class="btn lm-btn-submit">
                    <i class="fas fa-save mr-1"></i> Create Lead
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
    const emailInput = document.getElementById('lead-email');
    const phoneInput = document.getElementById('lead-phone');
    const companyInput = document.getElementById('company_name');
    const websiteInput = document.getElementById('website');
    const warningBox = document.getElementById('duplicate-warning-box');
    const errorBox = document.getElementById('duplicate-error-box');
    const dupList = document.getElementById('duplicate-list');
    const overrideCheck = document.getElementById('confirm_duplicate_override');
    const overrideReason = document.getElementById('duplicate_override_reason');
    const followUpAt = document.getElementById('next_follow_up_at');
    const followUpNotes = document.getElementById('initial_follow_up_notes');
    const followUpNotesReq = document.getElementById('follow-up-notes-req');

    function syncFollowUpRequirement() {
        const hasDate = followUpAt && followUpAt.value.trim() !== '';
        if (followUpNotes) {
            followUpNotes.required = hasDate;
        }
        if (followUpNotesReq) {
            followUpNotesReq.classList.toggle('d-none', !hasDate);
        }
    }

    if (followUpAt) {
        followUpAt.addEventListener('change', syncFollowUpRequirement);
        followUpAt.addEventListener('input', syncFollowUpRequirement);
        syncFollowUpRequirement();
    }

    if (overrideCheck && overrideReason) {
        overrideCheck.addEventListener('change', function () {
            overrideReason.required = this.checked;
        });
    }

    function runDuplicateCheck() {
        const email = emailInput.value.trim();
        const phone = phoneInput.value.trim();
        const company_name = companyInput ? companyInput.value.trim() : '';
        const website = websiteInput ? websiteInput.value.trim() : '';
        if (errorBox) {
            errorBox.classList.add('d-none');
        }
        if (!email && !phone && !company_name && !website) {
            warningBox.classList.add('d-none');
            return;
        }

        fetch(checkUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ email, phone, company_name, website })
        })
        .then(r => {
            if (!r.ok) {
                throw new Error('HTTP ' + r.status);
            }
            return r.json();
        })
        .then(res => {
            dupList.innerHTML = '';
            if (res.has_duplicates) {
                if (Array.isArray(res.duplicates)) {
                    res.duplicates.forEach(d => {
                        const li = document.createElement('li');
                        li.style.cssText = 'background: #ffffff; border: 1px solid #FCD34D; border-radius: 999px; padding: 3px 10px; font-size: 12px; color: #78350F;';
                        li.textContent = `${d.lead_code} • ${d.company_name} (${d.full_name}) • ${d.stage} • ${d.owner_name}`;
                        dupList.appendChild(li);
                    });
                }
                if (res.has_restricted_duplicates) {
                    const li = document.createElement('li');
                    li.style.cssText = 'background: #FEF3C7; border: 1px solid #FCD34D; border-radius: 999px; padding: 3px 10px; font-size: 12px; color: #92400E; font-style: italic;';
                    li.textContent = 'Possible duplicate lead exists outside your visibility scope.';
                    dupList.appendChild(li);
                }
                warningBox.classList.remove('d-none');
            } else {
                warningBox.classList.add('d-none');
            }
        })
        .catch(() => {
            if (errorBox) {
                errorBox.classList.remove('d-none');
            }
        });
    }

    emailInput.addEventListener('blur', runDuplicateCheck);
    phoneInput.addEventListener('blur', runDuplicateCheck);
    if (companyInput) {
        companyInput.addEventListener('blur', runDuplicateCheck);
    }
    if (websiteInput) {
        websiteInput.addEventListener('blur', runDuplicateCheck);
    }
    document.getElementById('btn-check-duplicates').addEventListener('click', runDuplicateCheck);
    const retryBtn = document.getElementById('btn-retry-duplicates');
    if (retryBtn) {
        retryBtn.addEventListener('click', runDuplicateCheck);
    }
    if (warningBox && !warningBox.classList.contains('d-none')) {
        runDuplicateCheck();
    }

    // Prevent clicking <label for="..."> from opening the hidden native <select> popup; open Select2 instead.
    document.querySelectorAll('.lm-page label[for]').forEach(function (lbl) {
        lbl.addEventListener('click', function (e) {
            const targetId = lbl.getAttribute('for');
            const target = targetId ? document.getElementById(targetId) : null;
            if (target && target.classList.contains('select2-searchable') && window.jQuery && window.jQuery(target).data('select2')) {
                e.preventDefault();
                window.jQuery(target).select2('open');
            }
        });
    });

    // Show/hide "Please specify the service" input when "other" is selected in Service Interests.
    const serviceSelect = document.getElementById('service_interests');
    const otherServiceWrap = document.getElementById('other-service-interest-wrap');
    const otherServiceInput = document.getElementById('other_service_interest');

    function syncOtherServiceInterest() {
        if (!serviceSelect || !otherServiceWrap || !otherServiceInput) {
            return;
        }
        const selectedByDom = Array.from(serviceSelect.selectedOptions || []).map(function (o) { return o.value; });
        const selectedByJq = window.jQuery ? (window.jQuery(serviceSelect).val() || []) : [];
        const selected = Array.isArray(selectedByJq) && selectedByJq.length ? selectedByJq : selectedByDom;
        const hasOther = selected.includes('other');
        otherServiceWrap.classList.remove('d-none');
        otherServiceWrap.style.display = hasOther ? 'block' : 'none';
        otherServiceInput.required = hasOther;
    }

    function bindOtherServiceListeners() {
        if (window.jQuery) {
            window.jQuery(document)
                .off('.lmOtherService')
                .on('change.lmOtherService select2:select.lmOtherService select2:unselect.lmOtherService select2:clear.lmOtherService', '#service_interests', syncOtherServiceInterest);
        }
        if (serviceSelect) {
            serviceSelect.removeEventListener('change', syncOtherServiceInterest);
            serviceSelect.addEventListener('change', syncOtherServiceInterest);

            // Fallback: watch parent container mutations (catches Select2 container creation + pill changes)
            const s2Parent = serviceSelect.parentElement;
            if (s2Parent && window.MutationObserver && !s2Parent.dataset.lmObserved) {
                s2Parent.dataset.lmObserved = '1';
                new MutationObserver(syncOtherServiceInterest).observe(s2Parent, {
                    childList: true,
                    subtree: true
                });
            }
        }
        syncOtherServiceInterest();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindOtherServiceListeners);
    } else {
        bindOtherServiceListeners();
    }
    window.addEventListener('load', bindOtherServiceListeners);
})();
</script>
@endsection
