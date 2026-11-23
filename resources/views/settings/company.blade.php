@extends('layouts.panel', ['active' => 'settings'])

@section('page_title', 'Company Settings & Policies')

@section('_head')
@include('settings.partials.styles')
<style>
    /* Full Body Width Fit & Compact Layout */
    .set-page {
        padding: 16px 22px !important;
        background: var(--set-bg);
        min-height: calc(100vh - 60px);
        width: 100%;
    }
    .set-container {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
    }

    /* Sleek Compact Header */
    .set-header {
        background: linear-gradient(135deg, var(--set-primary), var(--set-secondary));
        border-radius: 16px !important;
        padding: 14px 22px !important;
        margin-bottom: 14px !important;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 4px 16px rgba(75, 0, 232, 0.12);
    }
    .set-kicker {
        font-size: 10.5px !important;
        font-weight: 850;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        opacity: 0.9;
        margin-bottom: 3px !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .set-title {
        font-size: 20px !important;
        font-weight: 850 !important;
        margin: 0;
        line-height: 1.2;
    }
    .set-subtitle {
        font-size: 11.5px !important;
        font-weight: 600;
        margin: 2px 0 0 !important;
        opacity: 0.85;
    }
    .set-glass-badge {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 12px !important;
        padding: 6px 14px !important;
        min-width: 100px !important;
        text-align: center;
        color: #fff;
    }

    /* Compact Primary Tabs */
    .set-tabs-nav {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px !important;
        margin-bottom: 14px !important;
    }
    .set-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px !important;
        border-radius: 10px !important;
        background: #ffffff;
        border: 1px solid var(--set-border);
        color: var(--set-muted);
        font-weight: 750;
        font-size: 12.5px !important;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 1px 4px rgba(16, 24, 40, 0.03);
        cursor: pointer;
    }
    .set-tab-btn:hover {
        background: #f8fafc;
        color: var(--set-primary);
        border-color: rgba(75, 0, 232, 0.25);
    }
    .set-tab-btn.active {
        background: linear-gradient(135deg, var(--set-primary), var(--set-secondary));
        color: #ffffff !important;
        border-color: transparent;
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.22);
    }
    .set-tab-btn.active i {
        color: #ffffff !important;
    }
    .tab-content-pane {
        display: none;
    }
    .tab-content-pane.active {
        display: block;
        animation: fadeIn 0.2s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(3px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Single-Line Card Header (Title Left, Actions Right) */
    .card-header-fit {
        padding: 14px 20px !important;
        border-bottom: 1px solid var(--set-border);
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 16px !important;
    }

    /* Dedicated Policy Action Buttons */
    .btn-action-primary {
        background: linear-gradient(135deg, var(--set-primary, var(--orb-primary, #4B00E8)) 0%, var(--set-secondary, var(--orb-secondary, #FF5252)) 100%) !important;
        color: #ffffff !important;
        font-weight: 750;
        font-size: 12.5px;
        padding: 7px 15px;
        border-radius: 10px;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none !important;
        box-shadow: 0 3px 10px rgba(75, 0, 232, 0.2);
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .btn-action-primary i {
        color: #ffffff !important;
    }
    .btn-action-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(75, 0, 232, 0.3);
        color: #ffffff !important;
    }
    .btn-action-secondary {
        background: #ffffff;
        color: #1e293b !important;
        font-weight: 700;
        font-size: 12.5px;
        padding: 7px 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none !important;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .btn-action-secondary i {
        color: #475569 !important;
    }
    .btn-action-secondary:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-1px);
    }
    .btn-action-secondary:hover i {
        color: #0f172a !important;
    }

    /* Compact Executive Stat Strip */
    .metric-stat-strip {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 18px !important;
        margin-bottom: 14px !important;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
    }
    .metric-col-box {
        padding: 2px 14px !important;
        border-right: 1px solid #e2e8f0;
    }
    .metric-col-box:last-child {
        border-right: none;
    }
    @media (max-width: 991px) {
        .metric-col-box {
            border-right: none;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .metric-col-box:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
    }
    .metric-col-title {
        font-size: 10.5px !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 2px !important;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .metric-col-value {
        font-size: 17px !important;
        font-weight: 850 !important;
        color: #0f172a;
        line-height: 1.2;
        margin-bottom: 2px !important;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .metric-col-subtext {
        font-size: 11px !important;
        color: #64748b;
        font-weight: 500;
    }

    /* Subtab Navigation inside Terms */
    .term-subtab-nav {
        display: flex;
        align-items: center;
        gap: 6px !important;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 14px !important;
        padding-bottom: 2px !important;
        flex-wrap: wrap;
    }
    .term-subtab-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px !important;
        border: none;
        background: transparent;
        color: #64748b;
        font-weight: 750;
        font-size: 12.5px !important;
        border-radius: 8px !important;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .term-subtab-btn:hover {
        background: rgba(75, 0, 232, 0.08);
        color: #4b00e8;
    }
    .term-subtab-btn.active {
        background: linear-gradient(135deg, #4b00e8 0%, #7c3aed 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(75, 0, 232, 0.25);
    }
    .term-subtab-btn.active i {
        color: #ffffff !important;
    }
    .term-subtab-pane {
        display: none;
    }
    .term-subtab-pane.active {
        display: block;
        animation: fadeIn 0.2s ease;
    }

    /* Letterhead Inside Preview */
    .letterhead-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 14px !important;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 16px !important;
        flex-wrap: wrap;
        gap: 14px;
    }
    .letterhead-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .letterhead-logo {
        height: 44px !important;
        width: auto;
        max-width: 140px;
        object-fit: contain;
    }
    .letterhead-info {
        text-align: right;
        font-size: 11px;
        color: #334155;
        line-height: 1.4;
    }
    @media (max-width: 768px) {
        .letterhead-info {
            text-align: left;
        }
    }

    /* Policy Editor Area */
    .policy-editor-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px;
    }
    .policy-editor-textarea {
        width: 100%;
        min-height: 420px;
        font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
        font-size: 13px;
        line-height: 1.6;
        color: #1e293b;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 14px;
        resize: vertical;
        outline: none;
        transition: border-color 0.2s ease;
    }
    .policy-editor-textarea:focus {
        border-color: #4b00e8;
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.1);
    }

    .policy-pillar-card {
        background: #ffffff;
        border: 1.5px solid #edf2f7;
        border-radius: 12px;
        padding: 18px 20px;
        height: 100%;
        transition: all 0.25s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .policy-pillar-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
        transform: translateY(-2px);
    }
    .policy-pillar-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .metric-strip-card {
        background: #ffffff;
        border: 1.5px solid #edf2f7;
        border-radius: 12px;
        padding: 14px 18px;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
        transition: all 0.2s ease;
    }
    .metric-strip-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 3px 10px rgba(0,0,0,0.04);
    }

    .policy-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        height: 100%;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .policy-metric-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 3px 10px rgba(0,0,0,0.04);
    }
    .policy-preview-frame {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        padding: 20px 24px;
        max-height: calc(100vh - 380px);
        min-height: 420px;
        overflow-y: auto;
    }
    .badge-subtle-success {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
        padding: 3px 8px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 10.5px;
    }
    .badge-subtle-warning {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
        padding: 3px 8px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 10.5px;
    }

    /* Policy Accordion Directory */
    .policy-accordion {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .policy-accordion-item {
        background: #ffffff;
        border: 1.5px solid #edf2f7;
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.2s ease;
    }
    .policy-accordion-item:hover {
        border-color: #cbd5e1;
    }
    .policy-accordion-item.open {
        border-color: #4b00e8;
        box-shadow: 0 4px 14px rgba(75, 0, 232, 0.08);
    }
    .policy-accordion-header {
        padding: 13px 18px;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #ffffff;
        user-select: none;
        transition: background 0.15s ease;
    }
    .policy-accordion-header:hover {
        background: #f8fafc;
    }
    .policy-accordion-item.open .policy-accordion-header {
        background: #faf5ff;
        border-bottom: 1px solid #f1f5f9;
    }
    .policy-accordion-title {
        font-size: 13.5px;
        font-weight: 750;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .policy-accordion-badge {
        font-size: 10.5px;
        font-weight: 800;
        color: #4b00e8;
        background: rgba(75, 0, 232, 0.08);
        border: 1px solid rgba(75, 0, 232, 0.18);
        padding: 2px 8px;
        border-radius: 6px;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .policy-accordion-chevron {
        font-size: 11px;
        color: #94a3b8;
        transition: transform 0.25s ease;
        margin-left: 10px;
    }
    .policy-accordion-item.open .policy-accordion-chevron {
        transform: rotate(180deg);
        color: #4b00e8;
    }
    .policy-accordion-body {
        display: none;
        padding: 18px 22px;
        font-size: 13px;
        line-height: 1.7;
        color: #334155;
        background: #ffffff;
    }
    .policy-accordion-item.open .policy-accordion-body {
        display: block;
        animation: fadeIn 0.2s ease;
    }
    .policy-accordion-body h1,
    .policy-accordion-body h2,
    .policy-accordion-body h3,
    .policy-accordion-body h4 {
        font-size: 13.5px !important;
        font-weight: 750 !important;
        color: #0f172a !important;
        margin-top: 14px !important;
        margin-bottom: 6px !important;
    }
    .policy-accordion-body p {
        margin-bottom: 8px !important;
        font-size: 13px !important;
        color: #475569 !important;
    }
    .policy-accordion-body ul, .policy-accordion-body ol {
        margin-bottom: 10px !important;
        padding-left: 20px !important;
    }
    .policy-accordion-body li {
        margin-bottom: 4px !important;
        font-size: 12.5px !important;
        color: #475569 !important;
    }
    .policy-accordion-body table {
        width: 100% !important;
        border-collapse: collapse !important;
        margin: 12px 0 !important;
        font-size: 12px !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 6px !important;
        overflow: hidden !important;
    }
    .policy-accordion-body th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-weight: 750 !important;
        padding: 8px 12px !important;
        border: 1px solid #e2e8f0 !important;
        font-size: 11.5px !important;
    }
    .policy-accordion-body td {
        padding: 8px 12px !important;
        border: 1px solid #e2e8f0 !important;
        color: #334155 !important;
    }
    .policy-accordion-body hr {
        margin: 14px 0 !important;
        border: none !important;
        border-top: 1px solid #f1f5f9 !important;
    }

    /* Modal Backdrop */
    .orbo-modal-backdrop {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(5px);
        z-index: 1050;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .orbo-modal-backdrop.show {
        display: flex;
        animation: fadeIn 0.2s ease;
    }
    .orbo-modal-box {
        background: #ffffff;
        border-radius: 20px;
        width: 94%;
        max-width: 880px;
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25), 0 10px 25px rgba(75, 0, 232, 0.15);
        display: flex;
        flex-direction: column;
        border: none;
        animation: modalScaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes modalScaleUp {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    /* Publish Option Card */
    .publish-option-card {
        background: #f8faff;
        border: 1.5px solid #e0e7ff;
        border-radius: 12px;
        padding: 14px 18px;
        transition: all 0.2s ease;
        margin-top: 14px;
        cursor: pointer;
    }
    .publish-option-card:hover {
        border-color: #4b00e8;
        background: #f5f3ff;
    }
    .publish-option-label {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin: 0;
        cursor: pointer;
        width: 100%;
        user-select: none;
    }
    .publish-custom-checkbox {
        width: 19px;
        height: 19px;
        min-width: 19px;
        accent-color: #4b00e8;
        cursor: pointer;
        margin: 2px 0 0 0 !important;
        position: static !important;
    }
    .publish-option-title {
        font-size: 13.5px;
        font-weight: 750;
        color: #0f172a;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .publish-option-desc {
        font-size: 12px;
        color: #64748b;
        margin-top: 3px;
        line-height: 1.45;
    }
</style>
@endsection

@section('_content')
<div class="set-page">
    <div class="set-container">
        <!-- Compact Purple Gradient Hero -->
        <div class="set-header">
            <div>
                <div class="set-kicker">
                    <i class="fas fa-building"></i> HRMS &bull; SETTINGS
                </div>
                <h1 class="set-title">Company Settings</h1>
                <p class="set-subtitle">Establish company identities, active addresses, official logos/seals, and Terms & Conditions policies.</p>
            </div>
            <!-- Glassmorphic Info Badge -->
            <div class="set-glass-badge">
                <div style="font-size: 20px; font-weight: 900; line-height: 1;"><i class="fas fa-building"></i></div>
                <div style="font-size: 8.5px; font-weight: 850; text-transform: uppercase; letter-spacing: 1px; margin-top: 3px; opacity: 0.9;">Company Profile</div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-3" style="border-radius: 12px; font-weight: 800; font-size: 13px; padding: 12px 18px;">
                <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            </div>
        @endif
        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius: 12px; font-weight: 800; font-size: 13px; padding: 12px 18px;">
                <i class="fas fa-exclamation-circle mr-2"></i> {{ $errors->first() }}
            </div>
        @endif

        <!-- Settings Tab Navigation -->
        <div class="set-tabs-nav" id="companySettingsTabs">
            <button type="button" class="set-tab-btn active" data-target="#tab-profile">
                <i class="fas fa-building text-primary"></i>
                <span>Corporate Profile</span>
            </button>
            <button type="button" class="set-tab-btn" data-target="#tab-terms">
                <i class="fas fa-file-contract text-primary"></i>
                <span>Terms & Conditions</span>
                @if(isset($currentTerms) && $currentTerms->status === 'published')
                    <span class="badge bg-success ms-1" style="font-size: 9.5px; padding: 2px 7px; border-radius: 50px;">Live v{{ $currentTerms->version }}</span>
                @endif
            </button>
            <a href="{{ route('settings.branding.index') }}" class="set-tab-btn text-muted">
                <i class="fas fa-palette text-secondary"></i>
                <span>Company Branding</span>
                <i class="fas fa-external-link-alt ms-1" style="font-size: 9px; opacity: 0.6;"></i>
            </a>
            <a href="{{ route('hrms.policy_change_logs.index') }}" class="set-tab-btn text-muted">
                <i class="fas fa-history text-secondary"></i>
                <span>Policy Change Logs</span>
                <i class="fas fa-external-link-alt ms-1" style="font-size: 9px; opacity: 0.6;"></i>
            </a>
        </div>

        <!-- ========================================== -->
        <!-- TAB 1: CORPORATE PROFILE                   -->
        <!-- ========================================== -->
        <div class="tab-content-pane active" id="tab-profile">
            <div class="set-card">
                <div class="set-card-header">
                    <div class="set-head-left">
                        <div class="set-icon-box"><i class="fas fa-building"></i></div>
                        <div>
                            <h5 class="set-card-title">Corporate Profile details</h5>
                            <p class="set-card-subtitle">Adjust public identifiers, web portals, physical addresses, and corporate seals.</p>
                        </div>
                    </div>
                </div>

                <div class="set-card-body" style="padding: 24px;">
                    <form action="{{ route('settings.company.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="set-grid mb-4">
                            <div>
                                <label class="set-label">Company Name <span class="text-danger">*</span></label>
                                <input type="text" name="company_name" class="set-control" value="{{ old('company_name', $company->company_name ?? '') }}" placeholder="e.g. {{ branding_name() }}" required>
                            </div>
                            <div>
                                <label class="set-label">Corporate Email Address</label>
                                <input type="email" name="email" class="set-control" value="{{ old('email', $company->email ?? '') }}" placeholder="e.g. contact@company.com">
                            </div>
                            <div>
                                <label class="set-label">Contact Phone Number</label>
                                <input type="text" name="phone" class="set-control" value="{{ old('phone', $company->phone ?? '') }}" placeholder="e.g. +91 9876543210">
                            </div>
                            <div>
                                <label class="set-label">Corporate Web URL</label>
                                <input type="url" name="website" class="set-control" value="{{ old('website', $company->website ?? '') }}" placeholder="e.g. https://www.company.com">
                            </div>

                            <div style="grid-column: 1 / -1;">
                                <label class="set-label">Physical Address</label>
                                <textarea name="address" class="set-control" placeholder="Enter physical HQ address locations...">{{ old('address', $company->address ?? '') }}</textarea>
                            </div>

                            <div>
                                <label class="set-label">Company Corporate Logo</label>
                                <div class="d-flex align-items-center" style="gap:14px;">
                                    <div class="set-preview">
                                        @if(! empty($company?->logo))
                                            <img src="{{ route('hrms.documents.file', ['path' => $company->logo]) }}" alt="Company Logo">
                                        @else
                                            <span>Logo</span>
                                        @endif
                                    </div>
                                    <div style="flex: 1;">
                                        <input type="file" name="logo" class="set-control" accept="image/*" style="padding: 6px 12px; height: 38px;">
                                        <span class="small text-muted mt-1 d-block" style="font-size: 11px;">PNG, JPG formats (Max 2MB)</span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="set-label">Company Corporate Seal</label>
                                <div class="d-flex align-items-center" style="gap:14px;">
                                    <div class="set-preview">
                                        @if(! empty($company?->seal))
                                            <img src="{{ route('hrms.documents.file', ['path' => $company->seal]) }}" alt="Company Seal">
                                        @else
                                            <span>Seal</span>
                                        @endif
                                    </div>
                                    <div style="flex: 1;">
                                        <input type="file" name="seal" class="set-control" accept="image/*" style="padding: 6px 12px; height: 38px;">
                                        <span class="small text-muted mt-1 d-block" style="font-size: 11px;">PNG formats with transparency preferred</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center flex-wrap pt-3 border-top" style="gap:10px;">
                            <button type="submit" class="set-btn">
                                <i class="fas fa-save"></i> Save Corporate Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: TERMS & CONDITIONS MANAGEMENT HUB   -->
        <!-- ========================================== -->
        <div class="tab-content-pane" id="tab-terms">
            
            <!-- Management Header Card (Simplified) -->
            <div class="set-card mb-3">
                <div class="card-header-fit py-3 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="set-icon-box" style="width: 38px; height: 38px; border-radius: 10px; background: rgba(75, 0, 232, 0.1); color: #4b00e8; font-size: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <div>
                            <h5 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                                Terms & Conditions
                            </h5>
                            <p style="font-size: 12px; color: #64748b; margin: 2px 0 0 0;">
                                Manage company employment policies, edit active terms, and track digital signatures.
                            </p>
                        </div>
                    </div>

                    <!-- Clean Action Toolbar -->
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('terms.show') }}" target="_blank" class="btn btn-sm btn-outline-primary fw-bold px-3">
                            <i class="fas fa-external-link-alt me-1"></i> View Live Terms
                        </a>
                        <button type="button" class="btn btn-sm btn-primary fw-bold px-3" onclick="openNewDraftModal()">
                            <i class="fas fa-plus me-1"></i> New Version
                        </button>
                    </div>
                </div>

                <div class="set-card-body p-3">
                    
                    <!-- Clean Responsive Metric Stat Strip -->
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Active Policy</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(75, 0, 232, 0.08); color: #4b00e8; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-file-contract"></i>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <span style="font-size: 17px; font-weight: 850; color: #0f172a;">v{{ $currentTerms->version ?? '1.0' }}</span>
                                    <span style="background: rgba(75, 0, 232, 0.08); color: #4b00e8; font-size: 10px; font-weight: 750; border: 1px solid rgba(75, 0, 232, 0.18); padding: 2px 7px; border-radius: 50px;">Live & Enforced</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Total Workforce</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(59, 130, 246, 0.08); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 17px; font-weight: 850; color: #0f172a;">{{ $totalEmployees ?? 0 }} Staff</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Signed & Compliant</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.08); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-1 mt-2">
                                    <span style="font-size: 17px; font-weight: 850; color: #027a48;">{{ $acceptedCount ?? 0 }}</span>
                                    <span style="font-size: 12px; font-weight: 700; color: #64748b;">({{ $complianceRate ?? 0 }}% completed)</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Pending Signatures</span>
                                    <span style="font-size: 10.5px; font-weight: 750; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 50px;">
                                        {{ $pendingCount ?? $totalEmployees }} Staff
                                    </span>
                                </div>
                                <div class="progress mt-3" style="height: 6px; border-radius: 10px; background: #e2e8f0;">
                                    <div class="progress-bar" style="width: {{ max(4, $complianceRate ?? 0) }}%; border-radius: 10px; background: linear-gradient(135deg, #4b00e8 0%, #FF5252 100%);"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Subtab Navigation -->
                    <div class="term-subtab-nav" id="termsSubtabs">
                        <button type="button" class="term-subtab-btn active" data-subtab="#subtab-preview">
                            <i class="fas fa-file-alt"></i> Policy Overview
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-compliance">
                            <i class="fas fa-user-check"></i> Employee Signatures ({{ $acceptedCount ?? 0 }}/{{ $totalEmployees ?? 0 }})
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-editor">
                            <i class="fas fa-edit"></i> Edit Document
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-versions">
                            <i class="fas fa-history"></i> Version History ({{ $termsVersions->count() }})
                        </button>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 1: POLICY OVERVIEW                      -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane active" id="subtab-preview">
                        
                        <!-- Policy Overview Main Card -->
                        <div class="card border rounded-3 overflow-hidden shadow-sm mb-4" style="border-color: #e2e8f0 !important;">
                            <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <h6 class="fw-bold text-dark mb-0" style="font-size: 15px; letter-spacing: -0.2px;">
                                            <i class="fas fa-file-contract me-2" style="color: #4b00e8;"></i> {{ $currentTerms->title ?? 'Terms & Conditions of Employment' }}
                                        </h6>
                                        <span style="background: rgba(75, 0, 232, 0.08); color: #4b00e8; font-size: 11px; font-weight: 750; border: 1px solid rgba(75, 0, 232, 0.18); padding: 2px 8px; border-radius: 6px;">
                                            v{{ $currentTerms->version ?? '1.0' }}
                                        </span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 12px;">
                                        <span><i class="far fa-calendar-alt me-1"></i> Effective: {{ optional($currentTerms->effective_at ?? $currentTerms->created_at)->format('d F Y') }}</span>
                                        <span class="mx-2">&bull;</span>
                                        <span><i class="fas fa-shield-alt text-success me-1"></i> Live & Legally Enforced</span>
                                        @if(!empty($currentTerms->content_hash))
                                            <span class="mx-2">&bull;</span>
                                            <span class="font-monospace" style="font-size: 11px;">SHA: {{ substr($currentTerms->content_hash, 0, 10) }}...</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold" onclick="document.querySelector('[data-subtab=\'#subtab-editor\']').click()" style="font-size: 12px;">
                                        <i class="fas fa-edit me-1"></i> Edit Policy
                                    </button>
                                    <a href="{{ route('terms.show') }}" target="_blank" class="btn btn-sm px-3 rounded-pill fw-bold" style="background: linear-gradient(135deg, #4b00e8 0%, #7c3aed 100%); color: #ffffff; font-size: 12px; box-shadow: 0 3px 10px rgba(75, 0, 232, 0.25); text-decoration: none;">
                                        <i class="fas fa-external-link-alt me-1"></i> Live Employee View
                                    </a>
                                </div>
                            </div>

                            <div class="card-body p-3">
                                <!-- 3 Key Policy Pillar Cards -->
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <div class="policy-pillar-card">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="policy-pillar-icon" style="background: rgba(75, 0, 232, 0.08); color: #4b00e8;">
                                                        <i class="fas fa-clock"></i>
                                                    </div>
                                                    <div>
                                                        <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Shift & Attendance</div>
                                                        <div style="font-size: 11px; color: #64748b;">Daily office timings</div>
                                                    </div>
                                                </div>
                                                <span style="font-size: 10.5px; font-weight: 750; color: #4b00e8; background: rgba(75, 0, 232, 0.08); padding: 3px 8px; border-radius: 5px;">9h / Day</span>
                                            </div>
                                            <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                <li><strong>10:00 AM – 7:00 PM</strong> standard office shift</li>
                                                <li>Grace login window: <strong>10:00 AM – 11:00 AM</strong></li>
                                                <li>After <strong>11:15 AM</strong> recorded as Late Mark</li>
                                                <li><strong>2 Late Marks</strong> = 0.5 Day leave deduction</li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="policy-pillar-card">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="policy-pillar-icon" style="background: rgba(16, 185, 129, 0.08); color: #10b981;">
                                                        <i class="fas fa-calendar-alt"></i>
                                                    </div>
                                                    <div>
                                                        <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Leaves & Schedule</div>
                                                        <div style="font-size: 11px; color: #64748b;">Yearly leaves quota</div>
                                                    </div>
                                                </div>
                                                <span style="font-size: 10.5px; font-weight: 750; color: #027a48; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 5px;">25 Paid Leaves</span>
                                            </div>
                                            <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                <li><strong>Mon–Fri</strong> working; <strong>2nd & 4th Sat Off</strong></li>
                                                <li><strong>25 Total:</strong> 18 PL (1.5/mo) + 7 SL (0.583/mo)</li>
                                                <li>Max <strong>2 leaves/month</strong> (excess treated as LWP)</li>
                                                <li><strong>Sandwich Rule:</strong> Fri + Mon = 4 days deduction</li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="policy-pillar-card">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="policy-pillar-icon" style="background: rgba(245, 158, 11, 0.08); color: #f59e0b;">
                                                        <i class="fas fa-shield-alt"></i>
                                                    </div>
                                                    <div>
                                                        <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Notice & Governance</div>
                                                        <div style="font-size: 11px; color: #64748b;">Exit & separation policy</div>
                                                    </div>
                                                </div>
                                                <span style="font-size: 10.5px; font-weight: 750; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; padding: 3px 8px; border-radius: 5px;">2 Mo. Notice</span>
                                            </div>
                                            <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                <li>WFH: <strong>Max 2 days/month</strong> with prior approval</li>
                                                <li>Standard Notice Period: <strong>2 Months</strong></li>
                                                <li>F&F Settlement finalized within <strong>15–20 days</strong></li>
                                                <li>Unutilized leaves lapse on <strong>Dec 31st</strong> (no carryover)</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Early Logout Matrix Table -->
                                <div class="border rounded-3 overflow-hidden mb-4" style="border-color: #e2e8f0 !important;">
                                    <div class="bg-light py-2 px-3 d-flex justify-content-between align-items-center" style="border-bottom: 1.5px solid #e2e8f0;">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0" style="font-size: 13px;">
                                                <i class="fas fa-table me-2" style="color: #4b00e8;"></i> Early Logout Classification Matrix
                                            </h6>
                                        </div>
                                        <span class="text-muted small" style="font-size: 11px;">Biometric punch-out threshold rules</span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                                            <thead style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
                                                <tr>
                                                    <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 10px 16px;">Punch-out Time</th>
                                                    <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 10px 16px; text-align: center;">Attendance Status</th>
                                                    <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 10px 16px;">Operational Policy Impact</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                                    <td style="padding: 10px 16px; font-weight: 750; color: #0f172a;">6:00 PM – 7:00 PM</td>
                                                    <td style="padding: 10px 16px; text-align: center;">
                                                        <span style="display: inline-flex; align-items: center; gap: 5px; background: #ecfdf5; color: #027a48; font-weight: 700; font-size: 11.5px; padding: 3px 10px; border-radius: 50px; border: 1px solid #a7f3d0;">
                                                            <i class="fas fa-check-circle" style="color: #10b981; font-size: 10px;"></i> Full Day - No Violation
                                                        </span>
                                                    </td>
                                                    <td style="padding: 10px 16px; color: #475569;">Compliant full day credit (within standard grace window)</td>
                                                </tr>
                                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                                    <td style="padding: 10px 16px; font-weight: 750; color: #0f172a;">5:30 PM – 5:59 PM</td>
                                                    <td style="padding: 10px 16px; text-align: center;">
                                                        <span style="display: inline-flex; align-items: center; gap: 5px; background: #fffbeb; color: #b45309; font-weight: 700; font-size: 11.5px; padding: 3px 10px; border-radius: 50px; border: 1px solid #fde68a;">
                                                            <i class="fas fa-exclamation-triangle" style="color: #f59e0b; font-size: 10px;"></i> Full Day - Early Logout
                                                        </span>
                                                    </td>
                                                    <td style="padding: 10px 16px; color: #475569;">Full day credit granted; early logout violation formally recorded</td>
                                                </tr>
                                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                                    <td style="padding: 10px 16px; font-weight: 750; color: #0f172a;">2:00 PM – 5:29 PM</td>
                                                    <td style="padding: 10px 16px; text-align: center;">
                                                        <span style="display: inline-flex; align-items: center; gap: 5px; background: #eff6ff; color: #1d4ed8; font-weight: 700; font-size: 11.5px; padding: 3px 10px; border-radius: 50px; border: 1px solid #bfdbfe;">
                                                            <i class="fas fa-adjust" style="color: #3b82f6; font-size: 10px;"></i> Half Day - Standard
                                                        </span>
                                                    </td>
                                                    <td style="padding: 10px 16px; color: #475569;">Half day attendance credit (0.5 day salary calculation)</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 10px 16px; font-weight: 750; color: #dc2626;">Before 2:00 PM</td>
                                                    <td style="padding: 10px 16px; text-align: center;">
                                                        <span style="display: inline-flex; align-items: center; gap: 5px; background: #fef2f2; color: #dc2626; font-weight: 700; font-size: 11.5px; padding: 3px 10px; border-radius: 50px; border: 1px solid #fecaca;">
                                                            <i class="fas fa-times-circle" style="color: #ef4444; font-size: 10px;"></i> Absent / LWP
                                                        </span>
                                                    </td>
                                                    <td style="padding: 10px 16px; color: #475569;">Insufficient office hours &rarr; Treated as Leave Without Pay (LWP)</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Complete Policy Clauses Directory (Accordion) -->
                                @php
                                    $clausesList = [];
                                    if (!empty($currentTerms->content)) {
                                        $rawClauses = preg_split('/^##\s+/m', $currentTerms->content);
                                        foreach ($rawClauses as $cIdx => $cRaw) {
                                            $cRaw = trim($cRaw);
                                            if (empty($cRaw)) continue;
                                            if ($cIdx === 0) continue; // Skip top markdown preamble
                                            $cLines = explode("\n", $cRaw);
                                            $cTitle = trim($cLines[0]);
                                            array_shift($cLines);
                                            $cBody = trim(implode("\n", $cLines));
                                            $clausesList[] = [
                                                'title' => $cTitle,
                                                'body'  => $cBody,
                                            ];
                                        }
                                    }
                                @endphp

                                <div class="card border rounded-3 overflow-hidden shadow-sm" style="border-color: #e2e8f0 !important;">
                                    <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">
                                                <i class="fas fa-list-check me-2" style="color: #4b00e8;"></i> Complete Policy Clause Directory
                                            </h6>
                                            <small class="text-muted" style="font-size: 11.5px;">Review each active clause individually or expand all at once</small>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="expandAllClauses()" style="font-size: 11px; font-weight: 700;">
                                                <i class="fas fa-chevron-down me-1"></i> Expand All
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="collapseAllClauses()" style="font-size: 11px; font-weight: 700;">
                                                <i class="fas fa-chevron-up me-1"></i> Collapse All
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body p-3 bg-light">
                                        <div class="policy-accordion">
                                            @forelse($clausesList as $cItem)
                                            <div class="policy-accordion-item" id="clause-item-{{ $loop->iteration }}">
                                                <div class="policy-accordion-header" onclick="toggleClause({{ $loop->iteration }})">
                                                    <div class="policy-accordion-title">
                                                        <span class="policy-accordion-badge">Clause {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                                        <span>{{ $cItem['title'] }}</span>
                                                    </div>
                                                    <i class="fas fa-chevron-down policy-accordion-chevron"></i>
                                                </div>
                                                <div class="policy-accordion-body">
                                                    {!! \Illuminate\Support\Str::markdown($cItem['body']) !!}
                                                </div>
                                            </div>
                                            @empty
                                            <div class="text-center py-4 text-muted bg-white rounded border">
                                                No policy clauses available to preview.
                                            </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 2: POLICY DOCUMENT EDITOR               -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane" id="subtab-editor">
                        <div class="policy-editor-box">
                            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="fas fa-edit text-primary me-2"></i> Edit Active Policy Document
                                    </h6>
                                    <p class="text-muted small mb-0">Changes saved here directly update the active live terms enforced for all employees.</p>
                                </div>
                                <span class="badge-subtle-success">
                                    <i class="fas fa-lock me-1"></i> SHA-256 Verified
                                </span>
                            </div>

                            @if($currentTerms)
                            <form action="{{ route('terms.update', $currentTerms->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">

                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label class="set-label">Document Title <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="set-control" value="{{ old('title', $currentTerms->title) }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="set-label">Version Number <span class="text-danger">*</span></label>
                                        <input type="text" name="version" class="set-control" value="{{ old('version', $currentTerms->version) }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="set-label">Effective Date</label>
                                        <input type="date" name="effective_at" class="set-control" value="{{ old('effective_at', optional($currentTerms->effective_at ?? $currentTerms->created_at)->format('Y-m-d')) }}">
                                    </div>
                                </div>

                                <!-- Policy Content Textarea -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                        <label class="set-label mb-0">Full Policy Document Content & Regulations <span class="text-danger">*</span></label>
                                        <small class="text-muted">Plain text with markdown sections, lists, and formatted tables</small>
                                    </div>
                                    <textarea name="content" id="termsContentEditor" class="policy-editor-textarea" placeholder="Enter complete company policy rules and sections..." required>{{ old('content', $currentTerms->content) }}</textarea>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top flex-wrap gap-2">
                                    <div class="text-muted small">
                                        <i class="fas fa-info-circle me-1"></i> Saving will update the live document version and regenerate the cryptographic integrity hash.
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="openNewDraftModal()">
                                            <i class="fas fa-code-branch me-1"></i> Save as New Draft
                                        </button>
                                        <button type="submit" class="btn-action-primary">
                                            <i class="fas fa-save me-1"></i> Save & Publish Policy Changes
                                        </button>
                                    </div>
                                </div>
                            </form>
                            @else
                                <div class="text-center py-5">
                                    <p class="text-muted">No terms record found to edit.</p>
                                    <button type="button" class="btn-action-primary" onclick="openNewDraftModal()">Create First Version</button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 3: EMPLOYEE COMPLIANCE ROSTER           -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane" id="subtab-compliance">
                        <div class="card border rounded-3 overflow-hidden shadow-sm" style="border-color: #e2e8f0 !important;">
                            <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 13.5px; letter-spacing: -0.2px;">
                                        <i class="fas fa-user-shield me-2" style="color: #4b00e8;"></i> Employee Policy Acknowledgment Roster
                                    </h6>
                                    <small class="text-muted" style="font-size: 11.5px;">Digital signature audit log for live version v{{ $currentTerms->version ?? '1.0' }}</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span style="display: inline-flex; align-items: center; gap: 5px; background: #ecfdf5; color: #027a48; border: 1px solid #a7f3d0; font-weight: 750; font-size: 11.5px; padding: 4px 12px; border-radius: 50px;">
                                        <i class="fas fa-check-circle" style="font-size: 10px;"></i> {{ $acceptedCount ?? 0 }} Signed
                                    </span>
                                    <span style="display: inline-flex; align-items: center; gap: 5px; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-weight: 750; font-size: 11.5px; padding: 4px 12px; border-radius: 50px;">
                                        <i class="fas fa-clock" style="font-size: 10px;"></i> {{ $pendingCount ?? $totalEmployees }} Pending
                                    </span>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                        <tr>
                                            <th style="width: 65px; text-align: center; color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 14px;">S.No.</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Employee</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Employee Code</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Department</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px; text-align: center;">Acknowledgment Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($employeeComplianceList ?? [] as $emp)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="text-align: center; font-weight: 700; color: #64748b; font-size: 12px; padding: 12px 14px;">
                                                {{ $loop->iteration }}
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <div style="font-size: 13.5px; font-weight: 750; color: #0f172a; line-height: 1.35;">{{ $emp->employee_name }}</div>
                                                <div style="font-size: 11.5px; color: #64748b; line-height: 1.25; margin-top: 1px;">{{ $emp->employee_email }}</div>
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <span style="display: inline-block; background: rgba(75, 0, 232, 0.08); color: #4b00e8; font-weight: 750; font-size: 11.5px; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(75, 0, 232, 0.18);">
                                                    {{ $emp->employee_code ?? 'EMP-' . $emp->employee_id }}
                                                </span>
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <span style="font-size: 12.5px; font-weight: 600; color: #334155;">
                                                    <i class="far fa-building me-1" style="color: #94a3b8; font-size: 11px;"></i> {{ $emp->department_name ?? 'Operations' }}
                                                </span>
                                            </td>
                                            <td style="text-align: center; padding: 12px 16px;">
                                                @if($emp->accepted_at)
                                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; color: #027a48; font-weight: 700; font-size: 11.5px; padding: 4px 12px; border-radius: 50px; border: 1px solid #a7f3d0;">
                                                        <i class="fas fa-check-circle" style="color: #10b981; font-size: 11px;"></i> Acknowledged
                                                    </span>
                                                @else
                                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #fffbeb; color: #b45309; font-weight: 700; font-size: 11.5px; padding: 4px 12px; border-radius: 50px; border: 1px solid #fde68a;">
                                                        <i class="fas fa-clock" style="color: #f59e0b; font-size: 11px;"></i> Pending Signature
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">No employee records found.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 4: VERSION AUDIT HISTORY                -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane" id="subtab-versions">
                        <div class="card border rounded-3 overflow-hidden">
                            <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 13px;">
                                        <i class="fas fa-history text-secondary me-2"></i> Policy Versions History & Audit Log
                                    </h6>
                                    <small class="text-muted">Immutable cryptographic version ledger</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1 shadow-sm" onclick="openNewDraftModal()" style="font-size: 11.5px;">
                                    <i class="fas fa-plus me-1"></i> Create New Version
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Version</th>
                                            <th>Policy Title</th>
                                            <th>Status</th>
                                            <th>Effective Date</th>
                                            <th>Integrity Hash</th>
                                            <th>Acceptances</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($termsVersions as $v)
                                        <tr>
                                            <td><span class="badge" style="background: rgba(75, 0, 232, 0.1); color: #4b00e8; font-weight: 700; border: 1px solid rgba(75, 0, 232, 0.2); font-size: 11px;">v{{ $v->version }}</span></td>
                                            <td class="fw-semibold text-dark">{{ $v->title }}</td>
                                            <td>
                                                @if($v->status === 'published')
                                                    <span class="badge-subtle-success"><i class="fas fa-check-circle me-1"></i> Published</span>
                                                @elseif($v->status === 'draft')
                                                    <span class="badge-subtle-warning"><i class="fas fa-edit me-1"></i> Draft</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ ucfirst($v->status) }}</span>
                                                @endif
                                            </td>
                                            <td class="small">{{ $v->effective_at ? $v->effective_at->format('d M Y') : 'N/A' }}</td>
                                            <td>
                                                <code style="font-size: 10.5px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">{{ substr($v->content_hash ?? 'N/A', 0, 12) }}...</code>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-dark">{{ $v->acceptances_count ?? 0 }} signed</span>
                                            </td>
                                            <td>
                                                <a href="{{ route('terms.show') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" title="View Page" style="font-size: 11px;">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if($v->status === 'draft')
                                                    <form method="POST" action="{{ route('terms.drafts.publish', $v->id) }}" class="d-inline ms-1">
                                                        @csrf
                                                        <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">
                                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-2 py-1" title="Publish Version Live" style="font-size: 11px;">
                                                            <i class="fas fa-upload"></i> Publish
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('terms.destroy', $v->id) }}" class="d-inline ms-1" onsubmit="return confirm('Delete this draft?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1" title="Delete Draft" style="font-size: 11px;">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No terms versions created yet.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<!-- ============================================== -->
<!-- MODAL: CREATE NEW POLICY VERSION DRAFT         -->
<!-- ============================================== -->
<div class="orbo-modal-backdrop" id="modalCreateDraft">
    <div class="orbo-modal-box">
        <!-- Brand Theme Modal Header (Primary + Secondary Dual Gradient) -->
        <div style="background: linear-gradient(135deg, var(--set-primary, var(--orb-primary, #4B00E8)) 0%, var(--set-secondary, var(--orb-secondary, #FF5252)) 100%) !important; color: #ffffff; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: none;">
            <div>
                <h5 style="margin: 0; font-size: 16.5px; font-weight: 800; color: #ffffff; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-file-signature"></i> Create New Terms & Policy Version
                </h5>
                <p style="margin: 3px 0 0 0; font-size: 11.5px; color: rgba(255, 255, 255, 0.9); font-weight: 500;">
                    Draft a new version or publish immediately to enforce updated regulations.
                </p>
            </div>
            <button type="button" onclick="closeNewDraftModal()" style="border: none; background: transparent; color: #ffffff; font-size: 26px; line-height: 1; cursor: pointer; opacity: 0.9; transition: opacity 0.2s; padding: 0 4px;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.9'">&times;</button>
        </div>

        <form action="{{ route('terms.drafts.store') }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden; margin-bottom: 0;">
            @csrf
            <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">

            <div style="padding: 22px 24px; overflow-y: auto; max-height: calc(85vh - 135px); background: #ffffff;">
                <div class="row g-2 mb-3">
                    <div class="col-md-8">
                        <label class="set-label" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-bottom: 6px;">Policy Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="set-control" value="Terms & Conditions of Employment" style="height: 42px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; padding: 8px 14px;" required>
                    </div>
                    <div class="col-md-4">
                        <label class="set-label" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-bottom: 6px;">New Version <span class="text-danger">*</span></label>
                        <input type="text" name="version" class="set-control" placeholder="e.g. 1.1 or 2.0" style="height: 42px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; padding: 8px 14px;" required>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="set-label mb-0" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569;">Policy Content & Regulations <span class="text-danger">*</span></label>
                        <small class="text-muted" style="font-size: 11px;">Markdown formatting & tables supported</small>
                    </div>
                    <textarea name="content" class="policy-editor-textarea" style="min-height: 280px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 12.5px; font-family: 'SFMono-Regular', Consolas, monospace; padding: 12px; width: 100%; resize: vertical;" required>{{ $currentTerms->content ?? '' }}</textarea>
                    <small class="text-muted mt-1 d-block" style="font-size: 11px;">Pre-loaded with current version content. Modify as needed for the new version.</small>
                </div>

                <div class="publish-option-card">
                    <label class="publish-option-label" for="publishImmediatelyCheck">
                        <input type="checkbox" name="publish_immediately" value="1" id="publishImmediatelyCheck" class="publish-custom-checkbox">
                        <div class="publish-option-text">
                            <div class="publish-option-title">
                                <span>Publish & Enforce Immediately</span>
                                <span class="badge" style="background: rgba(75, 0, 232, 0.1); color: #4b00e8; font-size: 10px; font-weight: 750; padding: 2px 8px; border-radius: 6px;">Live Policy</span>
                            </div>
                            <div class="publish-option-desc">
                                When checked, this version becomes active immediately for all employees. If unchecked, it will be saved as a Draft for HR review before being published.
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <div style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 14px 24px; display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
                <button type="button" onclick="closeNewDraftModal()" style="background: #ffffff; border: 1.5px solid #cbd5e1; color: #475569; min-height: 38px; border-radius: 10px; padding: 8px 20px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#ffffff'">
                    Cancel
                </button>
                <button type="submit" style="color: #ffffff; border: none; background: linear-gradient(135deg, var(--set-primary, var(--orb-primary, #4B00E8)) 0%, var(--set-secondary, var(--orb-secondary, #FF5252)) 100%) !important; box-shadow: 0 4px 14px rgba(75, 0, 232, 0.28); min-height: 38px; border-radius: 10px; padding: 8px 24px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: all 0.2s;" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fas fa-check-circle"></i> Create Version
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Vanilla JS Scripts for Tab & Subtab Navigation --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Primary Page Tabs Switcher (Corporate Profile vs Terms & Conditions)
    const tabButtons = document.querySelectorAll('#companySettingsTabs .set-tab-btn[data-target]');
    const tabPanes = document.querySelectorAll('.tab-content-pane');

    function switchTab(targetId) {
        if (!targetId) return;

        tabButtons.forEach(btn => {
            if (btn.getAttribute('data-target') === targetId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        tabPanes.forEach(pane => {
            if ('#' + pane.id === targetId) {
                pane.classList.add('active');
            } else {
                pane.classList.remove('active');
            }
        });

        if (history.replaceState) {
            history.replaceState(null, null, targetId);
        }
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-target');
            switchTab(targetId);
        });
    });

    const currentHash = window.location.hash;
    if (currentHash && document.querySelector('#companySettingsTabs .set-tab-btn[data-target="' + currentHash + '"]')) {
        switchTab(currentHash);
    }

    // 2. Terms & Conditions Subtab Switcher (Preview, Editor, Compliance, Versions)
    window.switchTermSubtab = function(subtabId) {
        if (!subtabId) return;

        const subtabBtns = document.querySelectorAll('#termsSubtabs .term-subtab-btn');
        const subtabPanes = document.querySelectorAll('.term-subtab-pane');

        subtabBtns.forEach(btn => {
            if (btn.getAttribute('data-subtab') === subtabId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        subtabPanes.forEach(pane => {
            if ('#' + pane.id === subtabId) {
                pane.classList.add('active');
            } else {
                pane.classList.remove('active');
            }
        });
    };

    document.querySelectorAll('#termsSubtabs .term-subtab-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const subtabId = this.getAttribute('data-subtab');
            window.switchTermSubtab(subtabId);
        });
    });

    // 3. Modal Controls for New Draft
    window.openNewDraftModal = function() {
        document.getElementById('modalCreateDraft').classList.add('show');
    };

    window.closeNewDraftModal = function() {
        document.getElementById('modalCreateDraft').classList.remove('show');
    };

    // 4. Policy Clause Accordion Controls
    window.toggleClause = function(id) {
        const item = document.getElementById('clause-item-' + id);
        if (item) {
            item.classList.toggle('open');
        }
    };

    window.expandAllClauses = function() {
        document.querySelectorAll('.policy-accordion-item').forEach(function(el) {
            el.classList.add('open');
        });
    };

    window.collapseAllClauses = function() {
        document.querySelectorAll('.policy-accordion-item').forEach(function(el) {
            el.classList.remove('open');
        });
    };
});
</script>
@endsection
