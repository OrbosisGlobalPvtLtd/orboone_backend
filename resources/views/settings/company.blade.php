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

    /* Modern Sleek Subtab Segmented Control */
    .term-subtab-nav {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 4px;
        border-radius: 12px;
        margin-bottom: 20px !important;
        flex-wrap: wrap;
    }
    .term-subtab-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 18px !important;
        border: none;
        background: transparent;
        color: #64748b;
        font-weight: 600;
        font-size: 13px !important;
        border-radius: 9px !important;
        cursor: pointer;
        transition: all 0.18s ease;
        text-decoration: none;
        line-height: 1.3;
    }
    .term-subtab-btn:hover {
        color: #0f172a;
        background: rgba(255, 255, 255, 0.6);
    }
    .term-subtab-btn.active {
        background: #ffffff !important;
        color: #4b00e8 !important;
        font-weight: 750 !important;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08) !important;
    }
    .term-subtab-btn.active i {
        color: #4b00e8 !important;
    }
    .term-subtab-btn .subtab-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 50px;
        background: #e2e8f0;
        color: #64748b;
        transition: all 0.18s ease;
    }
    .term-subtab-btn.active .subtab-pill {
        background: rgba(75, 0, 232, 0.1);
        color: #4b00e8;
    }
    .term-subtab-pane {
        display: none;
    }
    .term-subtab-pane.active {
        display: block;
        animation: fadeIn 0.2s ease;
    }

    /* Policy Stream Segmented Switcher */
    .stream-segment-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }
    .stream-segment-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
    }
    .stream-segment-btn {
        border: none;
        background: transparent;
        color: #64748b;
        padding: 7px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.18s ease;
    }
    .stream-segment-btn:hover {
        color: #0f172a;
    }
    .stream-segment-btn.active {
        background: #ffffff;
        color: #4b00e8;
        font-weight: 750;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    }
    .stream-segment-btn.active i {
        color: #4b00e8;
    }
    .stream-segment-btn .stream-badge {
        font-size: 11px;
        font-weight: 750;
        padding: 2px 7px;
        border-radius: 50px;
        background: #e2e8f0;
        color: #475569;
    }
    .stream-segment-btn.active .stream-badge {
        background: rgba(75, 0, 232, 0.1);
        color: #4b00e8;
    }

    /* Clean Card Action Buttons */
    .btn-clean-outline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 7px 15px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 650;
        text-decoration: none !important;
        transition: all 0.15s ease;
        line-height: 1.3;
    }
    .btn-clean-outline:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .btn-clean-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #4b00e8;
        color: #ffffff !important;
        border: 1px solid transparent;
        padding: 7px 16px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 650;
        text-decoration: none !important;
        transition: all 0.15s ease;
        line-height: 1.3;
        box-shadow: 0 2px 6px rgba(75, 0, 232, 0.2);
    }
    .btn-clean-primary:hover {
        background: #3b00b8;
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.28);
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

        <!-- Settings Hub Tab Navigation -->
        @include('settings.partials.hub-tabs', ['hub' => request('hub') === 'policies' ? 'policies' : 'general'])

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

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="set-label">Company Name <span class="text-danger">*</span></label>
                                <input type="text" name="company_name" class="set-control" value="{{ old('company_name', $company->company_name ?? '') }}" placeholder="e.g. {{ branding_name() }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="set-label">Corporate Email Address</label>
                                <input type="email" name="email" class="set-control" value="{{ old('email', $company->email ?? '') }}" placeholder="e.g. contact@company.com">
                            </div>
                            <div class="col-md-6">
                                <label class="set-label">Contact Phone Number</label>
                                <input type="text" name="phone" class="set-control" value="{{ old('phone', $company->phone ?? '') }}" placeholder="e.g. +91 9876543210">
                            </div>
                            <div class="col-md-6">
                                <label class="set-label">Corporate Web URL</label>
                                <input type="url" name="website" class="set-control" value="{{ old('website', $company->website ?? '') }}" placeholder="e.g. https://www.company.com">
                            </div>

                            <div class="col-12">
                                <label class="set-label">Physical Address</label>
                                <textarea name="address" class="set-control" rows="3" placeholder="Enter physical HQ address locations...">{{ old('address', $company->address ?? '') }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="set-label">Company Corporate Logo</label>
                                <div class="d-flex align-items-center" style="gap:14px; background: #f8fafc; border: 1px solid var(--set-border); padding: 12px; border-radius: 10px;">
                                    <div class="set-preview" style="width: 58px; height: 58px; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;">
                                        @if(! empty($company?->logo))
                                            <img src="{{ route('hrms.documents.file', ['path' => $company->logo]) }}" alt="Company Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        @else
                                            <span style="font-size: 11px; font-weight: 700; color: #94a3b8;">Logo</span>
                                        @endif
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <input type="file" name="logo" class="set-control" accept="image/*" style="padding: 6px 12px; height: 38px; background: #ffffff;">
                                        <span class="small text-muted mt-1 d-block" style="font-size: 11px;">PNG, JPG formats (Max 2MB)</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="set-label">Company Corporate Seal</label>
                                <div class="d-flex align-items-center" style="gap:14px; background: #f8fafc; border: 1px solid var(--set-border); padding: 12px; border-radius: 10px;">
                                    <div class="set-preview" style="width: 58px; height: 58px; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;">
                                        @if(! empty($company?->seal))
                                            <img src="{{ route('hrms.documents.file', ['path' => $company->seal]) }}" alt="Company Seal" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        @else
                                            <span style="font-size: 11px; font-weight: 700; color: #94a3b8;">Seal</span>
                                        @endif
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <input type="file" name="seal" class="set-control" accept="image/*" style="padding: 6px 12px; height: 38px; background: #ffffff;">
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
                                Company employment regulations, leave policies, and digital signature tracking.
                            </p>
                        </div>
                    </div>

                    <!-- Clean Action Toolbar -->
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('terms.show') }}" target="_blank" id="btnLiveTermsHeaderLink" class="btn-clean-outline">
                            <i class="fas fa-external-link-alt me-1"></i> <span id="lblLiveTermsHeader">Live Preview</span>
                        </a>
                        <button type="button" class="btn-clean-primary" onclick="openNewDraftModal()">
                            <i class="fas fa-plus me-1"></i> New Draft
                        </button>
                    </div>
                </div>

                <div class="set-card-body p-3">
                    
                    <!-- Modern Policy Category Segmented Switcher -->
                    <div class="stream-segment-bar">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.6px;">Policy Category:</span>
                            <div class="stream-segment-group" id="policyStreamGroup">
                                <button type="button" class="stream-segment-btn active" id="btnStreamFt" onclick="switchPolicyStream('full_time')">
                                    <i class="fas fa-user-tie"></i> Full-Time Staff
                                    <span class="stream-badge">{{ $totalFt ?? 0 }}</span>
                                </button>
                                <button type="button" class="stream-segment-btn" id="btnStreamIntern" onclick="switchPolicyStream('intern')">
                                    <i class="fas fa-graduation-cap"></i> Intern Trainees
                                    <span class="stream-badge">{{ $totalInterns ?? 0 }}</span>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('terms.show', ['preview_as' => 'full_time']) }}" target="_blank" id="btnLivePreviewStreamLink" class="btn-clean-outline" style="font-size: 12px; padding: 6px 14px;">
                                <i class="fas fa-external-link-alt me-1"></i> <span id="lblLivePreviewStream">Preview Full-Time</span>
                            </a>
                        </div>
                    </div>

                    <!-- Metric Stat Strip for Full-Time Staff -->
                    <div class="row g-3 mb-3 stream-metrics-box" id="metricsStripFt">
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Total Employees</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(75, 0, 232, 0.08); color: #4b00e8; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #0f172a;">{{ $totalFt ?? 0 }} Staff</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Full-time workforce</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Signed</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.08); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #027a48;">{{ $acceptedFt ?? 0 }}</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Digital signatures logged</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Pending Signatures</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(245, 158, 11, 0.08); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #b45309;">{{ $pendingFt ?? 0 }} Staff</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Awaiting signature</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Completion</span>
                                    <span style="font-size: 11.5px; font-weight: 750; color: #4b00e8;">{{ $ftComplianceRate ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-3" style="height: 6px; border-radius: 10px; background: #e2e8f0;">
                                    <div class="progress-bar" style="width: {{ max(4, $ftComplianceRate ?? 0) }}%; border-radius: 10px; background: linear-gradient(135deg, #4b00e8 0%, #FF5252 100%);"></div>
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 6px;">{{ $acceptedFt ?? 0 }} of {{ $totalFt ?? 0 }} signed</div>
                            </div>
                        </div>
                    </div>

                    <!-- Metric Stat Strip for Intern Trainees -->
                    <div class="row g-3 mb-3 stream-metrics-box d-none" id="metricsStripIntern">
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Total Interns</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(14, 165, 233, 0.08); color: #0ea5e9; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #0f172a;">{{ $totalInterns ?? 0 }} Interns</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Active trainee batch</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Signed</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.08); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #027a48;">{{ $acceptedInterns ?? 0 }}</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Agreements acknowledged</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Pending Signatures</span>
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(245, 158, 11, 0.08); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span style="font-size: 19px; font-weight: 850; color: #b45309;">{{ $pendingInterns ?? 0 }} Interns</span>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Awaiting signature</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="metric-strip-card">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; color: #64748b;">Completion</span>
                                    <span style="font-size: 11.5px; font-weight: 750; color: #0ea5e9;">{{ $internComplianceRate ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-3" style="height: 6px; border-radius: 10px; background: #e2e8f0;">
                                    <div class="progress-bar" style="width: {{ max(4, $internComplianceRate ?? 0) }}%; border-radius: 10px; background: linear-gradient(135deg, #0ea5e9 0%, #10b981 100%);"></div>
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 6px;">{{ $acceptedInterns ?? 0 }} of {{ $totalInterns ?? 0 }} signed</div>
                            </div>
                        </div>
                    </div>

                    <!-- Modern Segmented Subtab Navigation -->
                    <div class="term-subtab-nav" id="termsSubtabs">
                        <button type="button" class="term-subtab-btn active" data-subtab="#subtab-preview">
                            <i class="fas fa-file-alt"></i>
                            <span>Overview</span>
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-compliance">
                            <i class="fas fa-user-check"></i>
                            <span>Signatures</span>
                            <span class="subtab-pill">{{ $acceptedCount ?? 0 }}/{{ $totalEmployees ?? 0 }}</span>
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-editor">
                            <i class="fas fa-edit"></i>
                            <span>Edit Policy</span>
                        </button>
                        <button type="button" class="term-subtab-btn" data-subtab="#subtab-versions">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                            <span class="subtab-pill">{{ $termsVersions->count() }}</span>
                        </button>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 1: POLICY OVERVIEW                      -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane active" id="subtab-preview">
                        
                        <!-- Full-Time Policy Overview Pane -->
                        <div id="overviewPaneFt" class="stream-overview-pane">
                            <div class="card border rounded-3 overflow-hidden shadow-sm mb-4" style="border-color: #e2e8f0 !important;">
                                <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <h6 class="fw-bold text-dark mb-0" style="font-size: 15px; letter-spacing: -0.2px;">
                                                Full-Time Employment Policy
                                            </h6>
                                            <span style="background: #ecfdf5; color: #027a48; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 50px;">
                                                <i class="fas fa-check-circle" style="font-size: 9px;"></i> Active
                                            </span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 12px;">
                                            Official operational schedule, leave rules, and workplace policies for permanent employees.
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn-clean-outline" onclick="goToEditor('full_time')">
                                            <i class="fas fa-edit me-1"></i> Edit Policy
                                        </button>
                                        <a href="{{ route('terms.show', ['preview_as' => 'full_time']) }}" target="_blank" class="btn-clean-primary">
                                            <i class="fas fa-external-link-alt me-1"></i> Live Preview
                                        </a>
                                    </div>
                                </div>

                                <div class="card-body p-3">
                                    <!-- 3 Key Full-Time Policy Pillars -->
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
                                                    <i class="fas fa-table me-2" style="color: #4b00e8;"></i> Full-Time Early Logout Classification Matrix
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
                                        $ftClausesList = [];
                                        if (!empty($ftTerms->content)) {
                                            $rawClauses = preg_split('/^##\s+/m', $ftTerms->content);
                                            foreach ($rawClauses as $cIdx => $cRaw) {
                                                $cRaw = trim($cRaw);
                                                if (empty($cRaw)) continue;
                                                if ($cIdx === 0) continue;
                                                $cLines = explode("\n", $cRaw);
                                                $cTitle = trim($cLines[0]);
                                                array_shift($cLines);
                                                $cBody = trim(implode("\n", $cLines));
                                                $ftClausesList[] = [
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
                                                    <i class="fas fa-list-check me-2" style="color: #4b00e8;"></i> Full-Time Policy Clauses ({{ count($ftClausesList) }} Sections)
                                                </h6>
                                                <small class="text-muted" style="font-size: 11.5px;">Detailed rules governing permanent and probationary staff</small>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="expandClauses('ft')" style="font-size: 11px; font-weight: 700;">
                                                    <i class="fas fa-chevron-down me-1"></i> Expand All
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="collapseClauses('ft')" style="font-size: 11px; font-weight: 700;">
                                                    <i class="fas fa-chevron-up me-1"></i> Collapse All
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body p-3 bg-light">
                                            <div class="policy-accordion" id="accordionFt">
                                                @forelse($ftClausesList as $cItem)
                                                <div class="policy-accordion-item" id="clause-ft-{{ $loop->iteration }}">
                                                    <div class="policy-accordion-header" onclick="toggleClauseCustom('ft', {{ $loop->iteration }})">
                                                        <div class="policy-accordion-title">
                                                            <span class="policy-accordion-badge">Section {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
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
                                                    No policy clauses available for Full-Time staff.
                                                </div>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Intern Policy Overview Pane -->
                        <div id="overviewPaneIntern" class="stream-overview-pane d-none">
                            <div class="card border rounded-3 overflow-hidden shadow-sm mb-4" style="border-color: #e2e8f0 !important;">
                                <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <h6 class="fw-bold text-dark mb-0" style="font-size: 15px; letter-spacing: -0.2px;">
                                                Internship Agreement & Guidelines
                                            </h6>
                                            <span style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 50px;">
                                                <i class="fas fa-check-circle" style="font-size: 9px;"></i> Active
                                            </span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 12px;">
                                            Training guidelines, stipend terms, and conversion criteria for intern trainees.
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn-clean-outline" onclick="goToEditor('intern')">
                                            <i class="fas fa-edit me-1"></i> Edit Policy
                                        </button>
                                        <a href="{{ route('terms.show', ['preview_as' => 'intern']) }}" target="_blank" class="btn-clean-primary" style="background: #0284c7 !important;">
                                            <i class="fas fa-external-link-alt me-1"></i> Live Preview
                                        </a>
                                    </div>
                                </div>

                                <div class="card-body p-3">
                                    <!-- 3 Key Intern Policy Pillars -->
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-4">
                                            <div class="policy-pillar-card">
                                                <div class="d-flex align-items-center justify-content-between mb-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="policy-pillar-icon" style="background: rgba(14, 165, 233, 0.08); color: #0ea5e9;">
                                                            <i class="fas fa-book-reader"></i>
                                                        </div>
                                                        <div>
                                                            <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Learning & Working Shift</div>
                                                            <div style="font-size: 11px; color: #64748b;">Daily training & schedule</div>
                                                        </div>
                                                    </div>
                                                    <span style="font-size: 10.5px; font-weight: 750; color: #0284c7; background: #e0f2fe; padding: 3px 8px; border-radius: 5px;">9h / Day</span>
                                                </div>
                                                <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                    <li><strong>10:00 AM – 7:00 PM</strong> mandatory shift</li>
                                                    <li>Grace login window: <strong>10:00 AM – 11:00 AM</strong></li>
                                                    <li>Mandatory daily sprint report & learning log</li>
                                                    <li><strong>2 Late Marks</strong> = Stipend deduction</li>
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="policy-pillar-card">
                                                <div class="d-flex align-items-center justify-content-between mb-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="policy-pillar-icon" style="background: rgba(239, 68, 68, 0.08); color: #ef4444;">
                                                            <i class="fas fa-calendar-times"></i>
                                                        </div>
                                                        <div>
                                                            <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Strict Leave Policy</div>
                                                            <div style="font-size: 11px; color: #64748b;">Entire tenure quota</div>
                                                        </div>
                                                    </div>
                                                    <span style="font-size: 10.5px; font-weight: 750; color: #b91c1c; background: #fee2e2; border: 1px solid #fecaca; padding: 3px 8px; border-radius: 5px;">Strictly 1 Leave</span>
                                                </div>
                                                <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                    <li><strong>Strictly 1 Leave</strong> allowed for entire tenure</li>
                                                    <li>Must be pre-approved by Mentor & HR</li>
                                                    <li>Excess absence treated as <strong>LWP / Stipend Cut</strong></li>
                                                    <li>Uninformed absence may result in tenure extension</li>
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="policy-pillar-card">
                                                <div class="d-flex align-items-center justify-content-between mb-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="policy-pillar-icon" style="background: rgba(16, 185, 129, 0.08); color: #10b981;">
                                                            <i class="fas fa-hand-holding-usd"></i>
                                                        </div>
                                                        <div>
                                                            <div style="font-size: 13.5px; font-weight: 750; color: #0f172a;">Stipend & Conversion</div>
                                                            <div style="font-size: 11px; color: #64748b;">Notice & PPO guidelines</div>
                                                        </div>
                                                    </div>
                                                    <span style="font-size: 10.5px; font-weight: 750; color: #027a48; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 5px;">7–15d Notice</span>
                                                </div>
                                                <ul class="mb-0 ps-3" style="font-size: 12px; line-height: 1.7; color: #475569;">
                                                    <li>Stipend disbursed between <strong>7th – 10th of each month</strong></li>
                                                    <li>Separation / Resignation Notice: <strong>7 to 15 Days</strong></li>
                                                    <li>Eligibility for <strong>Pre-Placement Offer (PPO)</strong> on merit</li>
                                                    <li>Official Internship Certificate upon complete tenure</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Complete Intern Policy Clauses Directory -->
                                    @php
                                        $internClausesList = [];
                                        if (!empty($internTerms->content)) {
                                            $rawClauses = preg_split('/^##\s+/m', $internTerms->content);
                                            foreach ($rawClauses as $cIdx => $cRaw) {
                                                $cRaw = trim($cRaw);
                                                if (empty($cRaw)) continue;
                                                if ($cIdx === 0) continue;
                                                $cLines = explode("\n", $cRaw);
                                                $cTitle = trim($cLines[0]);
                                                array_shift($cLines);
                                                $cBody = trim(implode("\n", $cLines));
                                                $internClausesList[] = [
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
                                                    <i class="fas fa-list-check me-2" style="color: #0ea5e9;"></i> Intern Trainee Agreement Clauses ({{ count($internClausesList) }} Sections)
                                                </h6>
                                                <small class="text-muted" style="font-size: 11.5px;">Rules governing intern trainees and learning deliverables</small>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="expandClauses('intern')" style="font-size: 11px; font-weight: 700;">
                                                    <i class="fas fa-chevron-down me-1"></i> Expand All
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary px-3 rounded-pill" onclick="collapseClauses('intern')" style="font-size: 11px; font-weight: 700;">
                                                    <i class="fas fa-chevron-up me-1"></i> Collapse All
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body p-3 bg-light">
                                            <div class="policy-accordion" id="accordionIntern">
                                                @forelse($internClausesList as $cItem)
                                                <div class="policy-accordion-item" id="clause-intern-{{ $loop->iteration }}">
                                                    <div class="policy-accordion-header" onclick="toggleClauseCustom('intern', {{ $loop->iteration }})">
                                                        <div class="policy-accordion-title">
                                                            <span class="policy-accordion-badge" style="background: rgba(14, 165, 233, 0.1); color: #0284c7;">Section {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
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
                                                    No policy clauses available for Intern Trainees.
                                                </div>
                                                @endforelse
                                            </div>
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
                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 14.5px;">
                                        <i class="fas fa-edit text-primary me-2"></i> Edit Policy Content
                                    </h6>
                                    <p class="text-muted small mb-0">Changes saved here directly update the active live terms.</p>
                                </div>
                                <div class="stream-segment-group" id="editorStreamToggleGroup">
                                    <button type="button" class="stream-segment-btn active" id="btnEditorFt" onclick="toggleEditorStream('full_time')">
                                        <i class="fas fa-user-tie"></i> Full-Time Policy
                                    </button>
                                    <button type="button" class="stream-segment-btn" id="btnEditorIntern" onclick="toggleEditorStream('intern')">
                                        <i class="fas fa-graduation-cap"></i> Intern Policy
                                    </button>
                                </div>
                            </div>

                            <!-- Full-Time Policy Editor Form -->
                            <div id="formBoxFt">
                                @if($ftTerms)
                                <form action="{{ route('terms.update', $ftTerms->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">

                                    <div class="alert alert-info py-2 px-3 small d-flex align-items-center justify-content-between mb-3" style="border-radius: 8px; background: rgba(75, 0, 232, 0.06); border-color: rgba(75, 0, 232, 0.18); color: #4b00e8;">
                                        <div>
                                            <i class="fas fa-user-tie me-2"></i> Currently editing: <strong>Full-Time Employment Policy (v{{ $ftTerms->version }})</strong>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="set-label">Document Title <span class="text-danger">*</span></label>
                                            <input type="text" name="title" class="set-control" value="{{ old('title', $ftTerms->title) }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="set-label">Version Number <span class="text-danger">*</span></label>
                                            <input type="text" name="version" class="set-control" value="{{ old('version', $ftTerms->version) }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="set-label">Effective Date</label>
                                            <input type="date" name="effective_at" class="set-control" value="{{ old('effective_at', optional($ftTerms->effective_at ?? $ftTerms->created_at)->format('Y-m-d')) }}">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                            <label class="set-label mb-0">Policy Document Content & Rules <span class="text-danger">*</span></label>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" onclick="openPolicyInstructionsModal()" style="font-size: 12px; font-weight: 600;">
                                                <i class="fas fa-book-open me-1"></i> Instruction Note
                                            </button>
                                        </div>
                                        <textarea name="content" class="policy-editor-textarea" style="min-height: 340px;" placeholder="Enter complete full-time employment rules..." required>{{ old('content', $ftTerms->content) }}</textarea>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top flex-wrap gap-2">
                                        <div class="text-muted small">
                                            <i class="fas fa-info-circle me-1"></i> Saving will update the active document for employees.
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="openNewDraftModal('full_time')">
                                                <i class="fas fa-code-branch me-1"></i> Save as New Draft
                                            </button>
                                            <button type="submit" class="btn-action-primary">
                                                <i class="fas fa-save me-1"></i> Save Changes
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                @else
                                    <div class="text-center py-5">
                                        <p class="text-muted">No Full-Time policy found.</p>
                                        <button type="button" class="btn-action-primary" onclick="openNewDraftModal('full_time')">Create Full-Time Version</button>
                                    </div>
                                @endif
                            </div>

                            <!-- Intern Policy Editor Form -->
                            <div id="formBoxIntern" class="d-none">
                                @if($internTerms)
                                <form action="{{ route('terms.update', $internTerms->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="return_url" value="{{ route('settings.company.index') }}#tab-terms">

                                    <div class="alert alert-info py-2 px-3 small d-flex align-items-center justify-content-between mb-3" style="border-radius: 8px; background: #e0f2fe; border-color: #bae6fd; color: #0369a1;">
                                        <div>
                                            <i class="fas fa-graduation-cap me-2"></i> Currently editing: <strong>Intern Trainee Policy & Guidelines (v{{ $internTerms->version }})</strong>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="set-label">Document Title <span class="text-danger">*</span></label>
                                            <input type="text" name="title" class="set-control" value="{{ old('title', $internTerms->title) }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="set-label">Version Number <span class="text-danger">*</span></label>
                                            <input type="text" name="version" class="set-control" value="{{ old('version', $internTerms->version) }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="set-label">Effective Date</label>
                                            <input type="date" name="effective_at" class="set-control" value="{{ old('effective_at', optional($internTerms->effective_at ?? $internTerms->created_at)->format('Y-m-d')) }}">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                            <label class="set-label mb-0">Internship Policy Content & Rules <span class="text-danger">*</span></label>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" onclick="openPolicyInstructionsModal()" style="font-size: 12px; font-weight: 600;">
                                                <i class="fas fa-book-open me-1"></i> Instruction Note
                                            </button>
                                        </div>
                                        <textarea name="content" class="policy-editor-textarea" style="min-height: 340px;" placeholder="Enter complete intern training guidelines..." required>{{ old('content', $internTerms->content) }}</textarea>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top flex-wrap gap-2">
                                        <div class="text-muted small">
                                            <i class="fas fa-info-circle me-1"></i> Saving will update the active document for intern trainees.
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="openNewDraftModal('intern')">
                                                <i class="fas fa-code-branch me-1"></i> Save as New Draft
                                            </button>
                                            <button type="submit" class="btn-action-primary" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important;">
                                                <i class="fas fa-save me-1"></i> Save Changes
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                @else
                                    <div class="text-center py-5">
                                        <p class="text-muted">No Intern policy found.</p>
                                        <button type="button" class="btn-action-primary" onclick="openNewDraftModal('intern')">Create Intern Version</button>
                                    </div>
                                @endif
                            </div>

                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- SUBTAB 3: EMPLOYEE COMPLIANCE ROSTER           -->
                    <!-- ============================================== -->
                    <div class="term-subtab-pane" id="subtab-compliance">
                        <div class="card border rounded-3 overflow-hidden shadow-sm" style="border-color: #e2e8f0 !important;">
                            <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1.5px solid #edf2f7;">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 14px; letter-spacing: -0.2px;">
                                        <i class="fas fa-user-check me-2" style="color: #4b00e8;"></i> Employee Policy Signatures
                                    </h6>
                                    <small class="text-muted" style="font-size: 11.5px;">Track digital signature status across employees</small>
                                </div>
                                <div class="stream-segment-group" id="complianceFilterGroup">
                                    <button type="button" class="stream-segment-btn active" id="btnFilterCompAll" onclick="filterComplianceTable('all')">
                                        All <span class="stream-badge">{{ $totalEmployees }}</span>
                                    </button>
                                    <button type="button" class="stream-segment-btn" id="btnFilterCompFt" onclick="filterComplianceTable('full_time')">
                                        <i class="fas fa-user-tie"></i> Full-Time <span class="stream-badge">{{ $totalFt }}</span>
                                    </button>
                                    <button type="button" class="stream-segment-btn" id="btnFilterCompIntern" onclick="filterComplianceTable('intern')">
                                        <i class="fas fa-graduation-cap"></i> Interns <span class="stream-badge">{{ $totalInterns }}</span>
                                    </button>
                                    <button type="button" class="stream-segment-btn" id="btnFilterCompPending" onclick="filterComplianceTable('pending')">
                                        <i class="fas fa-clock text-warning"></i> Pending <span class="stream-badge">{{ $pendingCount }}</span>
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                        <tr>
                                            <th style="width: 60px; text-align: center; color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 14px;">#</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Employee</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Code</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Department</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px;">Category</th>
                                            <th style="color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 16px; text-align: center;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="complianceTableBody">
                                        @forelse($employeeComplianceList ?? [] as $emp)
                                        <tr class="compliance-row" data-stream="{{ $emp->stream_type }}" data-status="{{ $emp->accepted_at ? 'acknowledged' : 'pending' }}" style="border-bottom: 1px solid #f1f5f9;">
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
                                            <td style="padding: 12px 16px;">
                                                @if($emp->stream_type === 'intern')
                                                    <span style="display: inline-flex; align-items: center; gap: 5px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 750; font-size: 11px; padding: 3px 9px; border-radius: 50px;">
                                                        <i class="fas fa-graduation-cap" style="font-size: 10px;"></i> Intern Trainee
                                                    </span>
                                                @else
                                                    <span style="display: inline-flex; align-items: center; gap: 5px; background: rgba(75, 0, 232, 0.08); color: #4b00e8; border: 1px solid rgba(75, 0, 232, 0.18); font-weight: 750; font-size: 11px; padding: 3px 9px; border-radius: 50px;">
                                                        <i class="fas fa-user-tie" style="font-size: 10px;"></i> Full-Time Staff
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="text-align: center; padding: 12px 16px;">
                                                @if($emp->accepted_at)
                                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; color: #027a48; font-weight: 700; font-size: 11.5px; padding: 4px 12px; border-radius: 50px; border: 1px solid #a7f3d0;" title="Signed on {{ $emp->accepted_at->format('d M Y, h:i A') }}">
                                                        <i class="fas fa-check-circle" style="color: #10b981; font-size: 11px;"></i> Signed ({{ $emp->accepted_at->format('d M Y') }})
                                                    </span>
                                                @else
                                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #fffbeb; color: #b45309; font-weight: 700; font-size: 11.5px; padding: 4px 12px; border-radius: 50px; border: 1px solid #fde68a;">
                                                        <i class="fas fa-clock" style="color: #f59e0b; font-size: 11px;"></i> Pending
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr id="complianceEmptyRow">
                                            <td colspan="6" class="text-center py-4 text-muted">No employee records found.</td>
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
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 13.5px;">
                                        <i class="fas fa-history text-secondary me-2"></i> Policy History
                                    </h6>
                                    <small class="text-muted">Previous revisions and active policy versions</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="stream-segment-group">
                                        <button type="button" class="stream-segment-btn active" id="btnFilterVerAll" onclick="filterVersionsTable('all')">
                                            All
                                        </button>
                                        <button type="button" class="stream-segment-btn" id="btnFilterVerFt" onclick="filterVersionsTable('full_time')">
                                            Full-Time
                                        </button>
                                        <button type="button" class="stream-segment-btn" id="btnFilterVerIntern" onclick="filterVersionsTable('intern')">
                                            Interns
                                        </button>
                                    </div>
                                    <button type="button" class="btn-clean-primary" onclick="openNewDraftModal()" style="font-size: 12px; padding: 6px 14px;">
                                        <i class="fas fa-plus me-1"></i> New Draft
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Category</th>
                                            <th>Version</th>
                                            <th>Policy Title</th>
                                            <th>Status</th>
                                            <th>Effective Date</th>
                                            <th>Signatures</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="versionsTableBody">
                                        @forelse($termsVersions as $v)
                                        <tr class="version-row" data-stream="{{ $v->policy_type ?? 'full_time' }}">
                                            <td>
                                                @if(($v->policy_type ?? 'full_time') === 'intern')
                                                    <span class="badge" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 10.5px;">Intern</span>
                                                @else
                                                    <span class="badge" style="background: rgba(75, 0, 232, 0.1); color: #4b00e8; border: 1px solid rgba(75, 0, 232, 0.2); font-size: 10.5px;">Full-Time</span>
                                                @endif
                                            </td>
                                            <td><span class="badge bg-light text-dark border fw-bold" style="font-size: 11px;">v{{ $v->version }}</span></td>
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
                                                <span class="badge bg-info text-dark">{{ $v->acceptances_count ?? 0 }} signed</span>
                                            </td>
                                            <td>
                                                <a href="{{ route('terms.show', ['preview_as' => $v->policy_type ?? 'full_time']) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" title="View Page" style="font-size: 11px;">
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
<!-- MODAL: POLICY EDITING & FORMATTING GUIDE       -->
<!-- ============================================== -->
<div class="orbo-modal-backdrop" id="modalPolicyInstructions" onclick="if(event.target===this) closePolicyInstructionsModal()">
    <div class="orbo-modal-box" style="max-width: 720px;">
        <div style="background: linear-gradient(135deg, var(--set-primary, var(--orb-primary, #4B00E8)) 0%, var(--set-secondary, var(--orb-secondary, #FF5252)) 100%) !important; color: #ffffff; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: none;">
            <div>
                <h5 style="margin: 0; font-size: 16.5px; font-weight: 800; color: #ffffff; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-book-open"></i> Policy Editing &amp; Formatting Instructions
                </h5>
                <p style="margin: 3px 0 0 0; font-size: 11.5px; color: rgba(255, 255, 255, 0.9); font-weight: 500;">
                    HR guide for writing, formatting, and publishing Terms &amp; Conditions cleanly.
                </p>
            </div>
            <button type="button" onclick="closePolicyInstructionsModal()" style="border: none; background: transparent; color: #ffffff; font-size: 26px; line-height: 1; cursor: pointer; opacity: 0.9; padding: 0 4px;">&times;</button>
        </div>

        <div style="padding: 22px 24px; overflow-y: auto; max-height: calc(85vh - 135px); background: #ffffff; font-size: 13.5px; color: #334155;">
            <div class="mb-3">
                <h6 class="fw-bold text-dark mb-2" style="font-size: 13.5px;">1. Supported Markdown Format</h6>
                <div class="p-3 small" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; font-family: monospace; line-height: 1.6; white-space: pre-wrap;"># Main Title
## 1. Section Heading
### 1.1 Sub-section Heading

**Bold text**, *Italic text*, `code_tag`

- Bullet point
  - Nested sub-bullet (2 spaces indent)
1. Numbered rule

| Event | System Classification |
|---|---|
| Arrival up to 11:15 AM | Full Day Present |</div>
            </div>

            <div class="mb-3">
                <h6 class="fw-bold text-dark mb-2" style="font-size: 13.5px;">2. Save Changes vs. Save as New Draft</h6>
                <ul class="mb-0 ps-3 small" style="line-height: 1.7;">
                    <li><strong>Save Changes:</strong> Updates the currently active version in place (existing employee acceptances remain valid — best for typo or formatting fixes).</li>
                    <li><strong>Save as New Draft → Publish:</strong> Creates a new version (e.g. <code>1.1</code>, <code>2.0</code>), archives the old one on publish, and prompts employees to re-accept the updated policy.</li>
                </ul>
            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                <span class="small text-muted">Preview rendered policy before/after saving:</span>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('terms.show', ['preview_as' => 'full_time']) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="fas fa-external-link-alt me-1"></i> Preview Full-Time
                    </a>
                    <a href="{{ route('terms.show', ['preview_as' => 'intern']) }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3">
                        <i class="fas fa-external-link-alt me-1"></i> Preview Intern
                    </a>
                </div>
            </div>
        </div>

        <div style="padding: 14px 24px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: flex-end;">
            <button type="button" class="btn-action-primary" onclick="closePolicyInstructionsModal()">Got it</button>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL: CREATE NEW POLICY VERSION DRAFT         -->
<!-- ============================================== -->
<div class="orbo-modal-backdrop" id="modalCreateDraft">
    <div class="orbo-modal-box">
        <!-- Brand Theme Modal Header -->
        <div style="background: linear-gradient(135deg, var(--set-primary, var(--orb-primary, #4B00E8)) 0%, var(--set-secondary, var(--orb-secondary, #FF5252)) 100%) !important; color: #ffffff; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: none;">
            <div>
                <h5 style="margin: 0; font-size: 16.5px; font-weight: 800; color: #ffffff; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-file-signature"></i> Create Policy Draft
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
                    <div class="col-md-5">
                        <label class="set-label" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-bottom: 6px;">Target Category <span class="text-danger">*</span></label>
                        <select name="policy_type" id="modalPolicyTypeSelect" class="set-control select2-searchable" data-minimum-results-for-search="Infinity" onchange="onModalPolicyTypeChange(this.value)" style="height: 42px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; padding: 8px 14px;" required>
                            <option value="full_time">Full-Time Staff Policy</option>
                            <option value="intern">Intern Trainees Policy</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="set-label" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-bottom: 6px;">Policy Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="modalDraftTitleInput" class="set-control" value="{{ $ftTerms->title ?? 'Terms & Conditions of Employment' }}" style="height: 42px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; padding: 8px 14px;" required>
                    </div>
                    <div class="col-md-2">
                        <label class="set-label" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-bottom: 6px;">Version <span class="text-danger">*</span></label>
                        <input type="text" name="version" id="modalDraftVersionInput" class="set-control" placeholder="e.g. 1.1" style="height: 42px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; padding: 8px 14px;" required>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="set-label mb-0" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #475569;">Policy Regulations & Content <span class="text-danger">*</span></label>
                        <small class="text-muted" style="font-size: 11px;">Markdown formatting & tables supported</small>
                    </div>
                    <textarea name="content" id="modalDraftContentTextarea" class="policy-editor-textarea" style="min-height: 280px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; font-size: 12.5px; font-family: 'SFMono-Regular', Consolas, monospace; padding: 12px; width: 100%; resize: vertical;" required>{{ $ftTerms->content ?? '' }}</textarea>
                    <small class="text-muted mt-1 d-block" style="font-size: 11px;">Pre-loaded with active content of selected category. Modify as needed.</small>
                </div>

                <div class="publish-option-card">
                    <label class="publish-option-label" for="publishImmediatelyCheck">
                        <input type="checkbox" name="publish_immediately" value="1" id="publishImmediatelyCheck" class="publish-custom-checkbox">
                        <div class="publish-option-text">
                            <div class="publish-option-title">
                                <span>Publish Immediately</span>
                                <span class="badge" style="background: rgba(75, 0, 232, 0.1); color: #4b00e8; font-size: 10px; font-weight: 750; padding: 2px 8px; border-radius: 6px;">Live Policy</span>
                            </div>
                            <div class="publish-option-desc">
                                When checked, this version becomes active immediately for employees in this category. If unchecked, it will be saved as a Draft for HR review.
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
                    <i class="fas fa-check-circle"></i> Create Draft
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
    if (currentHash === '#tab-terms') {
        switchTab('#tab-terms');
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

    // 3. Policy Stream Switcher (Full-Time vs Intern Trainees)
    let activePolicyStream = 'full_time';

    window.switchPolicyStream = function(stream) {
        activePolicyStream = stream;
        const btnFt = document.getElementById('btnStreamFt');
        const btnIntern = document.getElementById('btnStreamIntern');
        const metricsFt = document.getElementById('metricsStripFt');
        const metricsIntern = document.getElementById('metricsStripIntern');
        const previewFt = document.getElementById('overviewPaneFt');
        const previewIntern = document.getElementById('overviewPaneIntern');
        const previewLink = document.getElementById('btnLivePreviewStreamLink');
        const previewLabel = document.getElementById('lblLivePreviewStream');

        if (stream === 'intern') {
            if (btnFt) btnFt.classList.remove('active');
            if (btnIntern) btnIntern.classList.add('active');
            if (metricsFt) metricsFt.classList.add('d-none');
            if (metricsIntern) metricsIntern.classList.remove('d-none');
            if (previewFt) previewFt.classList.add('d-none');
            if (previewIntern) previewIntern.classList.remove('d-none');
            if (previewLink) previewLink.href = '{{ route('terms.show') }}?preview_as=intern';
            if (previewLabel) previewLabel.innerText = 'Preview Intern';
            window.toggleEditorStream('intern');
        } else {
            if (btnFt) btnFt.classList.add('active');
            if (btnIntern) btnIntern.classList.remove('active');
            if (metricsFt) metricsFt.classList.remove('d-none');
            if (metricsIntern) metricsIntern.classList.add('d-none');
            if (previewFt) previewFt.classList.remove('d-none');
            if (previewIntern) previewIntern.classList.add('d-none');
            if (previewLink) previewLink.href = '{{ route('terms.show') }}?preview_as=full_time';
            if (previewLabel) previewLabel.innerText = 'Preview Full-Time';
            window.toggleEditorStream('full_time');
        }
    };

    // 4. Policy Editor Stream Toggle
    window.toggleEditorStream = function(stream) {
        const btnFt = document.getElementById('btnEditorFt');
        const btnIntern = document.getElementById('btnEditorIntern');
        const formFt = document.getElementById('formBoxFt');
        const formIntern = document.getElementById('formBoxIntern');

        if (stream === 'intern') {
            if (btnFt) btnFt.classList.remove('active');
            if (btnIntern) btnIntern.classList.add('active');
            if (formFt) formFt.classList.add('d-none');
            if (formIntern) formIntern.classList.remove('d-none');
        } else {
            if (btnFt) btnFt.classList.add('active');
            if (btnIntern) btnIntern.classList.remove('active');
            if (formFt) formFt.classList.remove('d-none');
            if (formIntern) formIntern.classList.add('d-none');
        }
    };

    // Quick Jump to Editor from Overview
    window.goToEditor = function(stream) {
        window.switchTermSubtab('#subtab-editor');
        window.toggleEditorStream(stream);
    };

    // 5. Compliance Table Filter
    window.filterComplianceTable = function(filter) {
        const buttons = document.querySelectorAll('#complianceFilterGroup .stream-segment-btn');
        buttons.forEach(b => b.classList.remove('active'));

        const activeBtnMap = {
            'all': 'btnFilterCompAll',
            'full_time': 'btnFilterCompFt',
            'intern': 'btnFilterCompIntern',
            'pending': 'btnFilterCompPending'
        };
        const activeBtn = document.getElementById(activeBtnMap[filter]);
        if (activeBtn) {
            activeBtn.classList.add('active');
        }

        const rows = document.querySelectorAll('.compliance-row');
        let visibleCount = 0;
        rows.forEach(r => {
            const stream = r.getAttribute('data-stream');
            const status = r.getAttribute('data-status');

            let show = false;
            if (filter === 'all') {
                show = true;
            } else if (filter === 'full_time' && stream === 'full_time') {
                show = true;
            } else if (filter === 'intern' && stream === 'intern') {
                show = true;
            } else if (filter === 'pending' && status === 'pending') {
                show = true;
            }

            if (show) {
                r.style.display = '';
                visibleCount++;
            } else {
                r.style.display = 'none';
            }
        });
    };

    // 6. Versions Table Filter
    window.filterVersionsTable = function(filter) {
        const btnAll = document.getElementById('btnFilterVerAll');
        const btnFt = document.getElementById('btnFilterVerFt');
        const btnIntern = document.getElementById('btnFilterVerIntern');

        [btnAll, btnFt, btnIntern].forEach(b => {
            if (b) b.classList.remove('active');
        });

        if (filter === 'intern' && btnIntern) {
            btnIntern.classList.add('active');
        } else if (filter === 'full_time' && btnFt) {
            btnFt.classList.add('active');
        } else if (btnAll) {
            btnAll.classList.add('active');
        }

        const rows = document.querySelectorAll('.version-row');
        rows.forEach(r => {
            const stream = r.getAttribute('data-stream');
            if (filter === 'all' || stream === filter) {
                r.style.display = '';
            } else {
                r.style.display = 'none';
            }
        });
    };

    // 7. Preloaded Contents for Draft Creation Modal
    const streamDefaults = {
        full_time: {
            title: @json($ftTerms->title ?? 'Terms & Conditions of Employment'),
            content: @json($ftTerms->content ?? '')
        },
        intern: {
            title: @json($internTerms->title ?? 'Internship Agreement & Policy Guidelines'),
            content: @json($internTerms->content ?? '')
        }
    };

    window.openNewDraftModal = function(preferredStream) {
        const streamToUse = preferredStream || activePolicyStream || 'full_time';
        const select = document.getElementById('modalPolicyTypeSelect');
        if (select) {
            select.value = streamToUse;
            if (window.jQuery && jQuery(select).hasClass('select2-hidden-accessible')) {
                jQuery(select).val(streamToUse).trigger('change.select2');
            }
            window.onModalPolicyTypeChange(streamToUse);
        }
        document.getElementById('modalCreateDraft').classList.add('show');
        if (window.jQuery && typeof jQuery.fn.select2 !== 'undefined') {
            jQuery('#modalPolicyTypeSelect').select2({
                width: '100%',
                dropdownParent: jQuery('#modalCreateDraft'),
                minimumResultsForSearch: Infinity
            });
        }
    };

    window.closeNewDraftModal = function() {
        document.getElementById('modalCreateDraft').classList.remove('show');
    };

    window.openPolicyInstructionsModal = function() {
        document.getElementById('modalPolicyInstructions').classList.add('show');
    };

    window.closePolicyInstructionsModal = function() {
        document.getElementById('modalPolicyInstructions').classList.remove('show');
    };

    window.onModalPolicyTypeChange = function(stream) {
        const def = streamDefaults[stream] || streamDefaults.full_time;
        const titleInput = document.getElementById('modalDraftTitleInput');
        const contentArea = document.getElementById('modalDraftContentTextarea');

        if (titleInput && def) titleInput.value = def.title;
        if (contentArea && def) contentArea.value = def.content;
    };

    if (window.jQuery) {
        jQuery('#modalPolicyTypeSelect').on('change', function() {
            window.onModalPolicyTypeChange(this.value);
        });
    }

    // 8. Policy Accordion Controls
    window.toggleClauseCustom = function(prefix, id) {
        const item = document.getElementById('clause-' + prefix + '-' + id);
        if (item) {
            item.classList.toggle('open');
        }
    };

    window.expandClauses = function(prefix) {
        const accordion = document.getElementById('accordion' + (prefix === 'intern' ? 'Intern' : 'Ft'));
        if (accordion) {
            accordion.querySelectorAll('.policy-accordion-item').forEach(function(el) {
                el.classList.add('open');
            });
        }
    };

    window.collapseClauses = function(prefix) {
        const accordion = document.getElementById('accordion' + (prefix === 'intern' ? 'Intern' : 'Ft'));
        if (accordion) {
            accordion.querySelectorAll('.policy-accordion-item').forEach(function(el) {
                el.classList.remove('open');
            });
        }
    };
});
</script>
@endsection
