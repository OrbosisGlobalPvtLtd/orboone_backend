@extends('layouts.panel', ['active' => 'document_generation'])

@section('page_title', 'Generate HR Document')

@section('_head')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Select2 Theme Customization */
    .select2-container--default .select2-selection--single {
        height: 48px !important;
        border-radius: 12px !important;
        border: 1.5px solid #E2E8F0 !important;
        background-color: #FFFFFF !important;
        display: flex !important;
        align-items: center !important;
        transition: all 0.2s ease-in-out !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-weight: 600 !important;
        font-size: 13.5px !important;
        padding-left: 16px !important;
        padding-right: 36px !important;
        line-height: 46px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #94A3B8 !important;
        font-weight: 500 !important;
    }

    .smart-select-wrapper .smart-select-icon {
        z-index: 3;
        pointer-events: none;
    }

    .smart-select-wrapper .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-left: 44px !important;
    }

    .smart-select-wrapper .select2-container ~ .smart-select-arrow {
        display: none !important;
    }

    .smart-form-field .orbo-date-picker-display,
    .smart-form-field input[data-date-picker] {
        height: 48px !important;
        border-radius: 12px !important;
        border: 1.5px solid #E2E8F0 !important;
        background-color: #FFFFFF !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        color: #1E293B !important;
    }

    .flatpickr-calendar {
        z-index: 99999 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 46px !important;
        right: 14px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: #64748B transparent transparent transparent !important;
        border-width: 6px 5px 0 5px !important;
    }

    .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
        border-color: transparent transparent #64748B transparent !important;
        border-width: 0 5px 6px 5px !important;
    }

    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--orb-primary, #4B00E8) !important;
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.12) !important;
        outline: none !important;
    }

    .select2-dropdown {
        border: 1.5px solid #E2E8F0 !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
        overflow: hidden !important;
        z-index: 1060 !important;
    }

    .select2-search--dropdown {
        padding: 8px 10px !important;
        background: #F8FAFC !important;
    }

    .select2-search--dropdown .select2-search__field {
        border: 1.5px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 8px 12px !important;
        font-size: 13px !important;
        outline: none !important;
        box-sizing: border-box !important;
        width: 100% !important;
    }

    .select2-search--dropdown .select2-search__field:focus {
        border-color: var(--orb-primary, #4B00E8) !important;
        box-shadow: 0 0 0 2px rgba(75, 0, 232, 0.1) !important;
    }

    .select2-results__option {
        padding: 10px 14px !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        color: #334155 !important;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: var(--orb-primary, #4B00E8) !important;
        color: #FFFFFF !important;
    }

    .select2-container--default .select2-results__option[aria-selected=true] {
        background-color: #EDE9FE !important;
        color: var(--orb-primary, #4B00E8) !important;
        font-weight: 700 !important;
    }

    .document-page {
        background: #F8FAFC;
        padding: 24px;
        min-height: calc(100vh - 80px);
        box-sizing: border-box;
        width: 100%;
        /* overflow-x: hidden; */
    }

    .premium-hero {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        border-radius: 20px;
        padding: 26px 30px;
        color: white;
        margin-bottom: 24px;
        box-shadow: 0 8px 30px rgba(75, 0, 232, 0.12);
        box-sizing: border-box;
    }

    .premium-hero h2 {
        font-weight: 800;
        margin-bottom: 6px;
        font-size: clamp(1.2rem, 3.5vw, 1.75rem);
        line-height: 1.25;
        word-break: break-word;
    }

    .premium-hero p {
        font-size: clamp(0.8rem, 2vw, 0.92rem);
        line-height: 1.4;
        opacity: 0.9;
    }

    .orb-card {
        background: white;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02);
        overflow: hidden;
        margin-bottom: 24px;
        box-sizing: border-box;
    }

    .orb-card-header {
        background: #F8FAFC;
        padding: 16px 22px;
        border-bottom: 1px solid #E2E8F0;
    }

    .orb-card-header h4 {
        margin: 0;
        font-size: clamp(13px, 2.5vw, 16px);
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .step-number {
        width: 26px;
        height: 26px;
        min-width: 26px;
        border-radius: 50%;
        background: #E2E8F0;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 12px;
        margin-right: 6px;
    }

    .step-active .step-number {
        background: var(--orb-primary, #4B00E8);
        color: white;
    }

    .form-label {
        font-size: 11px;
        text-transform: uppercase;
        color: #475569;
        font-weight: 700;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .form-control,
    .form-select {
        height: 44px;
        border-radius: 10px;
        border: 1px solid #CBD5E1;
        font-size: 13.5px;
        background-color: #fff;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--orb-primary, #4B00E8);
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.15);
    }

    textarea.form-control {
        height: auto;
    }

    .btn-orb-primary {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: white;
        border: none;
        border-radius: 50px;
        padding: 11px 22px;
        font-weight: 700;
        font-size: 13.5px;
        white-space: nowrap;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(75, 0, 232, 0.2);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-orb-primary:hover {
        opacity: 0.95;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(75, 0, 232, 0.3);
        color: white;
    }

    .btn-orb-soft {
        background: var(--primary-light, #F3EDFF);
        color: var(--orb-primary, #4B00E8);
        border: 1px solid var(--border, #E7EAF3);
        border-radius: 50px;
        padding: 11px 22px;
        font-weight: 700;
        font-size: 13.5px;
        white-space: nowrap;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-orb-soft:hover {
        background: var(--border, #E7EAF3);
    }

    .preview-pane {
        background: #f1f5f9;
        border-radius: 20px;
        overflow: hidden;
        height: 100%;
        min-height: 650px;
        box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    #previewIframe {
        background: transparent;
        border: none;
        width: 100% !important;
        height: 100% !important;
        top: 0;
        left: 0;
        position: absolute;
    }

    #previewLoader {
        background: rgba(255, 255, 255, 0.85) !important;
        color: #1e293b !important;
        backdrop-filter: blur(4px);
    }

    #previewLoader .spinner-border {
        color: var(--orb-primary, #4B00E8) !important;
    }

    #noPreviewSplash {
        color: #475569 !important;
    }

    /* Group styling */
    .form-group-section {
        background: #FCFDFE;
        border: 1px solid #F1F5F9;
        border-radius: 12px;
        padding: 18px;
        margin-bottom: 18px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.01);
        box-sizing: border-box;
    }
    
    .form-group-section-title {
        font-size: 12.5px;
        font-weight: 800;
        color: var(--orb-primary, #4B00E8);
        margin-bottom: 14px;
        border-bottom: 1px solid #F1F5F9;
        padding-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    /* Premium Smart Form styles */
    .smart-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
    }

    .smart-form-grid.two-col {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    }

    .smart-form-grid-stacked {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .smart-form-field {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .smart-form-label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
        display: inline-flex;
        align-items: center;
        user-select: none;
        word-break: break-word;
    }

    .smart-form-control,
    .smart-select {
        height: 46px;
        border-radius: 12px;
        border: 1.5px solid #E2E8F0;
        font-size: 13.5px;
        padding: 0 14px;
        background-color: #FFFFFF;
        color: #1E293B;
        font-weight: 600;
        transition: all 0.2s ease-in-out;
        width: 100%;
        box-sizing: border-box;
        max-width: 100%;
    }

    /* select wrapper for custom premium icons and arrows */
    .smart-select-wrapper {
        position: relative;
        width: 100%;
        display: block;
    }

    .smart-select-wrapper .smart-select {
        padding-left: 48px !important;
        padding-right: 40px !important;
        height: 48px !important;
        line-height: 48px !important;
        appearance: none !important;
        background-image: none !important;
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }

    .smart-select-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--orb-primary, #4B00E8);
        font-size: 15px;
        pointer-events: none;
        z-index: 10;
    }

    .smart-select-arrow {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #475569;
        font-size: 13px;
        pointer-events: none;
        z-index: 10;
    }

    select.smart-select:not(.smart-select-wrapper select) {
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23475569' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 12px 12px;
        padding-right: 36px;
    }

    .smart-form-control:focus,
    .smart-select:focus {
        border-color: var(--orb-primary, #4B00E8);
        box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.12);
        outline: none;
    }

    textarea.smart-form-control {
        height: auto;
        padding: 10px 14px;
        line-height: 1.5;
        min-height: 80px;
    }

    input[type="file"].smart-form-control {
        height: auto;
        padding: 8px 10px;
        line-height: 1.4;
        font-size: 12.5px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .grid-col-span-2 {
        grid-column: span 2;
    }

    @media (max-width: 1360px) {
        .grid-col-span-2 {
            grid-column: 1 / -1;
        }
    }

    .card-footer {
        background: #F8FAFC !important;
        padding: 16px 22px;
        border-top: 1px solid #E2E8F0;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    /* Desktop View: dual-pane split workspace (only on wide screens >= 1200px) */
    @media (min-width: 1200px) {
        .workspace-row {
            height: calc(100vh - 120px);
            min-height: 820px;
        }
        .workspace-col {
            height: 100%;
        }
        .workspace-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin-bottom: 0 !important;
        }
        .workspace-card-body-scroll {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            min-height: 0;
            -webkit-overflow-scrolling: touch;
        }
        .workspace-card-body-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .workspace-card-body-scroll::-webkit-scrollbar-track {
            background: #F8FAFC;
        }
        .workspace-card-body-scroll::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 10px;
        }
        .workspace-card-body-scroll::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
        .workspace-preview-body {
            aspect-ratio: unset !important;
            height: 100% !important;
            flex-grow: 1;
            min-height: 0;
        }
    }

    /* Half-screen / Tablet & Mobile Layout (< 1200px) */
    @media (max-width: 1199.98px) {
        .document-page {
            padding: 16px 12px;
            min-height: auto;
        }
        .workspace-row {
            height: auto !important;
            min-height: 0 !important;
        }
        .workspace-col {
            height: auto !important;
            margin-bottom: 20px !important;
        }
        .workspace-card {
            height: auto !important;
            border-radius: 16px;
        }
        .workspace-card-body-scroll {
            overflow: visible !important;
            height: auto !important;
            min-height: 0 !important;
        }
        .workspace-preview-body {
            aspect-ratio: unset !important;
            height: 680px !important;
            min-height: 460px;
        }
    }

    /* Mobile screens (<= 768px) */
    @media (max-width: 767.98px) {
        .premium-hero {
            padding: 18px 16px;
            border-radius: 14px;
            margin-bottom: 16px;
        }
        .premium-hero .btn {
            width: 100%;
            margin-top: 6px;
            padding: 9px 16px;
            font-size: 13px;
            text-align: center;
            justify-content: center;
        }
        .orb-card {
            border-radius: 14px;
            margin-bottom: 16px;
        }
        .orb-card-header {
            padding: 12px 14px;
        }
        .orb-card .card-body.p-4 {
            padding: 14px 12px !important;
        }
        .form-group-section {
            padding: 12px 10px;
            border-radius: 10px;
            margin-bottom: 12px;
        }
        .form-group-section-title {
            font-size: 12px;
            margin-bottom: 10px;
        }
        .smart-form-grid,
        .smart-form-grid.two-col {
            grid-template-columns: 1fr !important;
            gap: 12px;
        }
        .grid-col-span-2 {
            grid-column: span 1 !important;
        }
        .card-footer {
            padding: 12px !important;
            flex-direction: column-reverse !important;
            gap: 8px !important;
        }
        .btn-orb-primary,
        .btn-orb-soft {
            width: 100% !important;
            padding: 10px 16px !important;
            font-size: 13px !important;
            justify-content: center !important;
            text-align: center !important;
        }
    }

    /* Small Mobile screens (<= 576px) */
    @media (max-width: 575.98px) {
        .document-page {
            padding: 10px 6px;
        }
        .orb-card {
            border-radius: 12px;
        }
        .orb-card-header {
            padding: 10px 12px;
        }
        .orb-card .card-body.p-4 {
            padding: 10px 8px !important;
        }
        .smart-form-control,
        .smart-select {
            height: 42px;
            border-radius: 10px;
            font-size: 13px;
            padding: 0 12px;
        }
        .smart-select-wrapper .smart-select {
            padding-left: 36px !important;
            padding-right: 32px !important;
            height: 42px !important;
            line-height: 42px !important;
            font-size: 12.5px !important;
        }
        .smart-select-icon {
            left: 12px;
            font-size: 13px;
        }
        .smart-select-arrow {
            right: 12px;
            font-size: 11px;
        }
        .workspace-preview-body {
            height: 480px !important;
            min-height: 360px;
        }
    }

    /* Extra Small Devices (<= 360px, e.g. 295px - 320px) */
    @media (max-width: 359.98px) {
        .document-page {
            padding: 6px 4px;
        }
        .orb-card-header h4 {
            font-size: 12.5px;
        }
        .step-number {
            width: 22px;
            height: 22px;
            min-width: 22px;
            font-size: 11px;
        }
        .smart-form-control,
        .smart-select {
            height: 38px;
            font-size: 12px;
            padding: 0 10px;
            border-radius: 8px;
        }
        .smart-select-wrapper .smart-select {
            padding-left: 30px !important;
            padding-right: 26px !important;
            height: 38px !important;
            line-height: 38px !important;
            font-size: 11.5px !important;
        }
        .smart-select-icon {
            left: 10px;
            font-size: 12px;
        }
        .smart-select-arrow {
            right: 10px;
            font-size: 10px;
        }
        .btn-orb-primary,
        .btn-orb-soft {
            padding: 9px 12px !important;
            font-size: 12px !important;
        }
    }
</style>
@endsection

@section('_content')
<div class="document-page">

    <!-- Hero Header -->
    <div class="premium-hero">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h2><i class="fas fa-file-pdf me-2"></i> Document Generation</h2>
                <p class="mb-0 opacity-80">Generate professional HR documents using HTML PDF templates.</p>
            </div>
            <a href="{{ route('hrms.document-generation.generated.index') }}" class="btn btn-light rounded-pill px-4 fw-bold">
                <i class="fas fa-list me-2"></i> View History
            </a>
        </div>
    </div>

    <!-- Error Alerts -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <h5 class="alert-heading fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> Required Fields Missing</h5>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row align-items-start workspace-row">
        <!-- Input & Form Config Side -->
        <div class="col-12 col-xl-6 mb-4 workspace-col">
            <div class="orb-card workspace-card">

                <form id="generationForm" method="POST" action="{{ route('hrms.document-generation.generated.store') }}" enctype="multipart/form-data" class="d-flex flex-column h-100 overflow-hidden">
                    @csrf

                    <!-- Scrollable Form Body -->
                    <div class="workspace-card-body-scroll">

                    <!-- Step 1: Employee/Candidate Select -->
                    <div class="orb-card-header step-active">
                        <h4><span class="step-number">1</span> Select Recipient</h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="smart-form-grid two-col">
                            <div class="smart-form-field">
                                <label class="smart-form-label">Employee <span class="text-danger">*</span></label>
                                <select name="employee_id" id="employee_select" class="smart-select">
                                    <option value="">-- Candidate / Manual Entry --</option>
                                    @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">
                                        {{ $emp->display_name }} ({{ $emp->employee_code }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="smart-form-field" id="candidate_name_field">
                                <label class="smart-form-label">Candidate / Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="manual_fields[candidate_name]" id="candidate_name" class="smart-form-control" placeholder="Enter Full Name" value="">
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Select Document Type Dropdown -->
                    <div class="orb-card-header step-active border-top">
                        <h4><span class="step-number">2</span> Select Document Type</h4>
                    </div>
                    <div class="card-body p-4">
                        <input type="hidden" name="document_type" id="document_type_input" value="">
                        <div class="smart-form-field mb-0">
                            <label class="smart-form-label">Choose Document Template <span class="text-danger">*</span></label>
                            <div class="smart-select-wrapper">
                                <i class="fas fa-file-signature smart-select-icon" id="document_type_icon"></i>
                                <select id="document_type_select" class="smart-select select2-searchable text-dark shadow-sm" data-allow-clear="false" data-minimum-results-for-search="0">
                                    @foreach($documentTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <i class="fas fa-chevron-down smart-select-arrow"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Document Specific Form Fields -->
                    <div class="orb-card-header step-active border-top">
                        <h4><span class="step-number">3</span> Fill Document Details</h4>
                    </div>
                    <div class="card-body p-4">
                        <!-- Dynamic Smart Form Container -->
                        <div id="dynamic_form_container"></div>
                    </div>

                    <!-- Step 4: Email Delivery -->
                    <div class="orb-card-header step-active border-top">
                        <h4><span class="step-number">4</span> Email Delivery</h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="send_email" id="send_email_checkbox" value="1">
                            <label class="form-check-label fw-bold text-dark" for="send_email_checkbox">Send generated document to employee email</label>
                        </div>
                        <div id="email_delivery_fields" class="d-none">
                            <div class="smart-form-grid two-col">
                                <div class="smart-form-field">
                                    <label class="smart-form-label">Employee Email <span class="text-danger">*</span></label>
                                    <input type="email" name="employee_email" id="employee_email" class="smart-form-control" placeholder="employee@example.com">
                                    <span id="no_email_warning" class="text-danger d-none small mt-1"><i class="fas fa-exclamation-circle"></i> Employee has no email address. Checkbox is disabled.</span>
                                </div>
                                <div class="smart-form-field">
                                    <label class="smart-form-label">CC Email (Optional)</label>
                                    <input type="email" name="cc_email" id="cc_email" class="smart-form-control" placeholder="cc@example.com">
                                </div>
                            </div>
                            <div class="smart-form-field mt-3">
                                <label class="smart-form-label">Email Subject Override (Optional)</label>
                                <input type="text" name="email_subject" id="email_subject" class="smart-form-control" placeholder="Enter custom subject to override default">
                            </div>
                            <div class="smart-form-field mt-3">
                                <label class="smart-form-label">Email Message Override (Optional)</label>
                                <textarea name="email_message" id="email_message" class="smart-form-control" rows="3" placeholder="Enter custom email message to override default"></textarea>
                            </div>
                        </div>
                    </div>
                    </div>

                    <!-- Actions Toolbar -->
                    <div class="card-footer">
                        <button type="button" class="btn-orb-soft" onclick="openPreviewInNewTab()">
                            <i class="fas fa-external-link-alt me-2"></i> Preview Document
                        </button>
                        <button type="submit" class="btn-orb-primary">
                            <i class="fas fa-check-circle me-2"></i> Generate & Save PDF
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- Live Preview IFrame Side -->
        <div class="col-12 col-xl-6 mb-4 sticky-xl-top workspace-col" style="z-index: 10;">
            <div class="orb-card d-flex flex-column workspace-card">
                <div class="orb-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="mb-0"><i class="fas fa-file-pdf text-danger me-2"></i> Live Document Preview</h4>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openPreviewInNewTab()">
                            <i class="fas fa-external-link-alt me-1"></i> Open in New Tab
                        </button>
                        <span class="badge bg-primary rounded-pill px-2.5 py-1.5" id="preview_doc_type_badge">Offer Letter</span>
                    </div>
                </div>
                <div class="card-body p-0 position-relative workspace-preview-body" style="background: #f1f5f9; width: 100%; aspect-ratio: 1 / 1.414; overflow: hidden; box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);">

                    <div id="previewLoader" class="position-absolute top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center" style="background: rgba(255, 255, 255, 0.85); z-index: 10; backdrop-filter: blur(4px);">
                        <div class="text-center text-dark">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>Generating Realtime Preview...</div>
                        </div>
                    </div>

                    <div id="noPreviewSplash" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted p-5 text-center" style="position: absolute; top:0; left:0;">
                        <i class="fas fa-file-invoice fs-1 mb-3 text-secondary"></i>
                        <h5>No Active Preview</h5>
                        <p class="small mb-0">Fill in recipient information and click the "Preview Document" button to render an exact A4 PDF blueprint preview.</p>
                    </div>

                    <iframe id="previewIframe" src="" class="w-100 h-100 border-0 d-none" style="position: absolute; top:0; left:0;"></iframe>
                </div>
            </div>
        </div>

    </div>
</div>
<div class="d-none">
    <x-form.date-picker name="_orbo_dp_init" id="_orbo_dp_init" />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Templates configuration map
    const TEMPLATE_CONFIGS = @json(\App\Services\HRMS\DocumentGeneration\DocumentFieldConfigS::getTemplates());
    @php
        $dbCompany = \Illuminate\Support\Facades\DB::table('company_settings')->first();
        $companyNameDefaultVal = $dbCompany?->company_name ?: (branding_name() === 'HRMS' || branding_name() === 'Default' ? 'Orbosis Global Pvt. Ltd.' : branding_name());
    @endphp
    const COMPANY_NAME_DEFAULT = @json($companyNameDefaultVal);

    // Map of form values for placeholder replacement in rich text fields
    function getFormValuesMap() {
        const values = {
            'company_name': COMPANY_NAME_DEFAULT,
            'candidate_name': document.getElementById('candidate_name')?.value || 'Candidate Name',
            'employee_name': document.getElementById('candidate_name')?.value || 'Candidate Name',
        };
        
        const inputs = document.querySelectorAll('#generationForm input, #generationForm select, #generationForm textarea');
        inputs.forEach(input => {
            const id = input.id;
            if (id && id.startsWith('field_')) {
                const name = id.substring(6); // remove 'field_'
                let val = input.value;
                
                // Format dates nicely
                if ((input.type === 'date' || input.hasAttribute('data-date-picker')) && val) {
                    try {
                        const dateObj = new Date(val);
                        if (!isNaN(dateObj.getTime())) {
                            const day = String(dateObj.getDate()).padStart(2, '0');
                            const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                            const month = months[dateObj.getMonth()];
                            const year = dateObj.getFullYear();
                            val = `${day} ${month}, ${year}`;
                        }
                    } catch(e) {}
                }
                values[name] = val;
            }
        });
        
        return values;
    }

    // Resolve template placeholders in textareas in real-time
    function updateParagraphsWithPlaceholders() {
        const values = getFormValuesMap();
        
        const compensationType = values['compensation_type'];
        values['compensation_type_clause'] = (compensationType === 'Unpaid') ? 'unpaid' : '';
        
        const stipendAmount = values['stipend_amount'];
        values['stipend_clause'] = (compensationType === 'Paid')
            ? 'You will receive a monthly stipend of ₹' + (stipendAmount ? Number(stipendAmount).toLocaleString('en-IN') : '0') + ' during the internship period.'
            : '';

        const textareas = document.querySelectorAll('#dynamic_form_container textarea');
        textareas.forEach(textarea => {
            const template = textarea.getAttribute('data-template');
            if (!template) return;
            
            const currentVal = textarea.value;
            const lastResolved = textarea.getAttribute('data-last-resolved');
            
            if (!lastResolved || currentVal === lastResolved) {
                let resolvedText = template;
                Object.keys(values).forEach(placeholder => {
                    const regex = new RegExp('\\{' + placeholder + '\\}', 'gi');
                    resolvedText = resolvedText.replace(regex, values[placeholder]);
                });
                
                textarea.value = resolvedText;
                textarea.setAttribute('data-last-resolved', resolvedText);
            }
        });
    }

    // Employee structural data lookup map for automatic field pre-filling
    @php
        $preparedEmployeesMap = [];
        foreach ($employees as $emp) {
            $preparedEmployeesMap[(string) $emp->id] = [
                'name' => (string) ($emp->display_name ?? ''),
                'employee_code' => (string) ($emp->employee_code ?? ''),
                'email' => (string) ($emp->user?->email ?: $emp->email ?: ''),
                'phone' => (string) ($emp->mobile ?: $emp->profile?->mobile ?: ''),
                'designation' => (string) ($emp->designation?->name ?? ''),
                'department' => (string) ($emp->department?->name ?? ''),
                'employment_type' => (string) ($emp->employment_type ?? ''),
                'joining_date' => $emp->joining_date ? date('Y-m-d', strtotime($emp->joining_date)) : '',
                'salary' => (string) ($emp->salaryStructure?->gross_salary ?? $emp->gross_salary ?? ''),
                'location' => (string) ($emp->profile?->work_location ?? 'Remote'),
                'address' => (string) ($emp->profile?->present_address ?: $emp->profile?->address ?: ''),
                'city' => (string) ($emp->profile?->city ?: $emp->profile?->present_city ?: ''),
                'state' => (string) ($emp->profile?->state ?? ''),
                'country' => (string) ($emp->profile?->country ?? ''),
                'gender' => (string) ($emp->gender ?: $emp->profile?->gender ?: ''),
                'reporting_manager_name' => (string) ($emp->reportingManager?->employee_name ?: $emp->reportingManager?->full_name ?: $emp->reportingManager?->display_name ?: ''),
            ];
        }
    @endphp
    const employeesMap = @json($preparedEmployeesMap);

    // Evaluates conditional visibility fields dynamically
    function evaluateConditionalVisibility() {
        const form = document.getElementById('generationForm');
        const conditionalElements = document.querySelectorAll('[data-show-if]');
        
        conditionalElements.forEach(wrapper => {
            const rule = JSON.parse(wrapper.getAttribute('data-show-if'));
            let isVisible = true;

            Object.keys(rule).forEach(key => {
                const targetInput = form.querySelector(`[name="manual_fields[${key}]"]`);
                if (targetInput) {
                    if (targetInput.value !== rule[key]) {
                        isVisible = false;
                    }
                }
            });

            const colWrapper = wrapper.closest('.smart-form-field, .col-md-6, .col-md-12');
            if (colWrapper) {
                if (isVisible) {
                    colWrapper.classList.remove('d-none');
                    colWrapper.querySelectorAll('input, select, textarea').forEach(el => {
                        el.disabled = false;
                        if (wrapper.getAttribute('data-required') === 'true') {
                            el.required = true;
                        }
                    });
                } else {
                    colWrapper.classList.add('d-none');
                    colWrapper.querySelectorAll('input, select, textarea').forEach(el => {
                        el.disabled = true;
                        el.required = false;
                    });
                }
            }
        });
    }

    // Build the dynamic smart form elements based on chosen template config
    function buildDynamicForm(selectedType) {
        const container = document.getElementById('dynamic_form_container');
        container.innerHTML = ''; // Clear container

        const config = TEMPLATE_CONFIGS[selectedType];
        if (!config || !config.fields) {
            container.innerHTML = '<div class="alert alert-warning">No configuration found for this document type.</div>';
            return;
        }

        // Section mappings and ordering
        const sections = {
            'recipient': { title: 'Recipient Information', fields: [], icon: 'fa-user-tie text-primary' },
            'details': { title: 'Document Specific Details', fields: [], icon: 'fa-info-circle text-primary' },
            'salary': { title: 'Compensation Structure', fields: [], icon: 'fa-wallet text-success' },
            'paragraphs': { title: 'Rich Text / Paragraph Clauses', fields: [], icon: 'fa-paragraph text-info' },
            'signatory': { title: 'Authorized Signatories', fields: [], icon: 'fa-signature text-secondary' }
        };

        // Distribute fields to sections
        config.fields.forEach(field => {
            const sec = field.section || 'details';
            if (sections[sec]) {
                sections[sec].fields.push(field);
            } else {
                sections['details'].fields.push(field);
            }
        });

        const todayDate = getFormattedDate(new Date());
        const yesterdayDate = getFormattedDate(new Date(Date.now() - 86400000));
        const validTillDate = getFormattedDate(new Date(Date.now() + (7 * 86400000)));

        // Render sections that have fields
        Object.keys(sections).forEach(key => {
            const sec = sections[key];
            if (sec.fields.length === 0 && key !== 'signatory') return;

            const sectionEl = document.createElement('div');
            sectionEl.className = 'form-group-section';
            
            sectionEl.innerHTML = `
                <div class="form-group-section-title">
                    <i class="fas ${sec.icon} me-2"></i> ${sec.title}
                </div>
                <div class="smart-form-grid" id="section_row_${key}"></div>
            `;
            container.appendChild(sectionEl);

            const rowEl = sectionEl.querySelector(`#section_row_${key}`);

            sec.fields.forEach(field => {
                const isFullWidth = (field.type === 'textarea');
                const fieldContainer = document.createElement('div');
                fieldContainer.className = `smart-form-field ${isFullWidth ? 'grid-col-span-2' : ''}`;

                // Calculate default value
                let val = '';
                const candidateNameInput = document.getElementById('candidate_name');
                const existingCandidateName = candidateNameInput ? candidateNameInput.value.trim() : '';

                if ((field.autofill === 'name' || ['employee_name', 'candidate_name', 'intern_name'].includes(field.name)) && existingCandidateName !== '') {
                    val = existingCandidateName;
                } else if (field.default === 'today') val = todayDate;
                else if (field.default === 'yesterday') val = yesterdayDate;
                else if (field.default === 'today+7') val = validTillDate;
                else if (field.default === 'company_name') val = COMPANY_NAME_DEFAULT;
                else if (field.default !== undefined) val = field.default;

                const showIfAttr = field.show_if ? `data-show-if='${JSON.stringify(field.show_if)}'` : '';
                const reqStar = field.required ? ' <span class="text-danger">*</span>' : '';
                const reqAttr = field.required ? 'required' : '';
                let readonlyAttr = field.readonly ? 'readonly' : '';
                if (field.autofill === 'employee_code' && document.getElementById('employee_select').value !== '') {
                    readonlyAttr = 'readonly style="background-color: #e9ecef; cursor: not-allowed; border: 1px solid #ced4da;"';
                }
                const autofillData = field.autofill ? `data-autofill="${field.autofill}"` : '';

                let inputHtml = '';
                if (field.type === 'textarea') {
                    const escapedTemplate = (field.default || '').replace(/"/g, '&quot;');
                    inputHtml = `<textarea name="manual_fields[${field.name}]" id="field_${field.name}" data-template="${escapedTemplate}" class="smart-form-control" rows="4" ${autofillData} ${reqAttr} ${readonlyAttr} placeholder="${field.placeholder || ''}">${val}</textarea>`;
                } else if (field.type === 'select') {
                    const opts = field.options || [];
                    inputHtml = `<select name="manual_fields[${field.name}]" id="field_${field.name}" class="smart-select select2-searchable" data-allow-clear="false" ${autofillData} ${reqAttr}>`;
                    opts.forEach(o => {
                        inputHtml += `<option value="${o}" ${o === val ? 'selected' : ''}>${o}</option>`;
                    });
                    inputHtml += `</select>`;
                } else if (field.type === 'date') {
                    inputHtml = `<input type="text" name="manual_fields[${field.name}]" id="field_${field.name}" class="smart-form-control orbo-date-picker" data-date-picker="true" placeholder="dd-mm-yyyy" autocomplete="off" value="${val}" ${autofillData} ${reqAttr} ${readonlyAttr}>`;
                } else {
                    inputHtml = `<input type="${field.type}" name="manual_fields[${field.name}]" id="field_${field.name}" class="smart-form-control" value="${val}" ${autofillData} ${reqAttr} ${readonlyAttr}>`;
                }

                fieldContainer.innerHTML = `
                    <div ${showIfAttr} data-required="${field.required ? 'true' : 'false'}" class="smart-form-field">
                        <label class="smart-form-label">${field.label}${reqStar}</label>
                        ${inputHtml}
                    </div>
                `;
                rowEl.appendChild(fieldContainer);
            });

            // If signatory section, append custom upload buttons
            if (key === 'signatory') {
                const sigContainer = document.createElement('div');
                sigContainer.className = `smart-form-field`;
                sigContainer.innerHTML = `
                    <label class="smart-form-label">Custom Signature Image (Optional)</label>
                    <input type="file" id="signature_image_file" name="signature_image_file" class="smart-form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <input type="hidden" name="manual_fields[signature_image_base64]" id="signature_image_base64">
                    <small class="text-muted">Overwrites default signature. Max 2MB.</small>
                `;
                rowEl.appendChild(sigContainer);

                const sealContainer = document.createElement('div');
                sealContainer.className = `smart-form-field`;
                sealContainer.innerHTML = `
                    <label class="smart-form-label">Custom Seal Image (Optional)</label>
                    <input type="file" id="seal_image_file" name="seal_image_file" class="smart-form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <input type="hidden" name="manual_fields[seal_image_base64]" id="seal_image_base64">
                    <small class="text-muted">Overwrites default seal. Max 2MB.</small>
                `;
                rowEl.appendChild(sealContainer);
            }
        });

        // Attach change listeners to custom signature & seal uploads
        const sigFile = document.getElementById('signature_image_file');
        const sealFile = document.getElementById('seal_image_file');

        if (sigFile) {
            sigFile.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('Signature file exceeds 2MB limit.');
                        e.target.value = '';
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(evt) {
                        document.getElementById('signature_image_base64').value = evt.target.result;
                        debouncedPreview();
                    };
                    reader.readAsDataURL(file);
                } else {
                    document.getElementById('signature_image_base64').value = '';
                    debouncedPreview();
                }
            });
        }

        if (sealFile) {
            sealFile.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('Seal file exceeds 2MB limit.');
                        e.target.value = '';
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(evt) {
                        document.getElementById('seal_image_base64').value = evt.target.result;
                        debouncedPreview();
                    };
                    reader.readAsDataURL(file);
                } else {
                    document.getElementById('seal_image_base64').value = '';
                    debouncedPreview();
                }
            });
        }

        // Initialize Select2 searchable dropdowns & Orbo theme date pickers inside dynamic form
        const dynamicContainer = document.getElementById('dynamic_form_container');
        if (typeof window.initSearchableSelects === 'function') {
            window.initSearchableSelects(dynamicContainer, true);
        }
        if (typeof window.initOrboDatePickers === 'function') {
            window.initOrboDatePickers(dynamicContainer);
        }

        // Attach pronoun & prefix change listeners for automatic synchronization
        const prefixEl = document.getElementById('field_employee_prefix');
        const subjectEl = document.getElementById('field_gender_pronoun_subject');
        const possessiveEl = document.getElementById('field_gender_pronoun_possessive');
        const subjectCapEl = document.getElementById('field_gender_pronoun_subject_capitalized');
        const objectEl = document.getElementById('field_gender_pronoun_object');

        const bindPronounSync = function(el, source) {
            if (!el) return;
            const handler = function() {
                synchronizePronouns(source);
                debouncedPreview();
            };
            if (typeof window.jQuery !== 'undefined') {
                window.jQuery(el).on('change', handler);
            } else {
                el.addEventListener('change', handler);
            }
        };

        bindPronounSync(prefixEl, 'prefix');
        bindPronounSync(subjectEl, 'subject');
        bindPronounSync(possessiveEl, 'possessive');
        bindPronounSync(subjectCapEl, 'subject_cap');
        bindPronounSync(objectEl, 'object');

        // Trigger dynamic auto-fill if employee is already selected
        handleEmployeeAutofill();

        // Evaluate conditional field rules
        evaluateConditionalVisibility();

        // Attach field listeners for calculations
        attachCalculationListeners(selectedType);

        // Update paragraphs with current placeholder values
        updateParagraphsWithPlaceholders();

        // Immediate preview reload
        triggerLivePreview();
    }

    // Helper function to update gender pronouns in all textareas
    function updateTextareaPronouns(targetGender) {
        const textareas = document.querySelectorAll('#dynamic_form_container textarea');
        textareas.forEach(textarea => {
            let text = textarea.value;
            if (!text) return;

            if (targetGender === 'female') {
                text = text.replace(/\b(He|They)\b/g, 'She');
                text = text.replace(/\b(he|they)\b/g, 'she');
                text = text.replace(/\b(His|Their)\b/g, 'Her');
                text = text.replace(/\b(his|their|him|them)\b/g, 'her');
            } else if (targetGender === 'male') {
                text = text.replace(/\b(She|They)\b/g, 'He');
                text = text.replace(/\b(she|they)\b/g, 'he');
                text = text.replace(/\b(Her|Their)\b/g, 'His');
                text = text.replace(/\b(her|their)\b/g, 'his');
                text = text.replace(/\b(them)\b/g, 'him');
            } else if (targetGender === 'neutral') {
                text = text.replace(/\b(He|She)\b/g, 'They');
                text = text.replace(/\b(he|she)\b/g, 'they');
                text = text.replace(/\b(His|Her)\b/g, 'Their');
                text = text.replace(/\b(his|her)\b/g, 'their');
                text = text.replace(/\b(him)\b/g, 'them');
            }

            if (textarea.value !== text) {
                textarea.value = text;
            }
        });
    }

    // Helper function to synchronize salutation prefix, pronouns, and textareas
    function synchronizePronouns(triggerSource) {
        const prefixInput = document.getElementById('field_employee_prefix');
        const subjectInput = document.getElementById('field_gender_pronoun_subject');
        const possessiveInput = document.getElementById('field_gender_pronoun_possessive');
        const subjectCapInput = document.getElementById('field_gender_pronoun_subject_capitalized');
        const objectInput = document.getElementById('field_gender_pronoun_object');

        let genderMode = 'male';

        if (triggerSource === 'prefix' && prefixInput) {
            const val = prefixInput.value;
            if (val === 'Ms.' || val === 'Mrs.') genderMode = 'female';
            else if (val === 'Mr.') genderMode = 'male';
        } else if (triggerSource === 'subject' && subjectInput) {
            const val = subjectInput.value;
            if (val === 'she') genderMode = 'female';
            else if (val === 'they') genderMode = 'neutral';
            else genderMode = 'male';
        } else if (triggerSource === 'possessive' && possessiveInput) {
            const val = possessiveInput.value;
            if (val === 'her') genderMode = 'female';
            else if (val === 'their') genderMode = 'neutral';
            else genderMode = 'male';
        } else if (triggerSource === 'subject_cap' && subjectCapInput) {
            const val = subjectCapInput.value;
            if (val === 'She') genderMode = 'female';
            else if (val === 'They') genderMode = 'neutral';
            else genderMode = 'male';
        } else if (triggerSource === 'object' && objectInput) {
            const val = objectInput.value;
            if (val === 'her') genderMode = 'female';
            else if (val === 'them') genderMode = 'neutral';
            else genderMode = 'male';
        } else if (prefixInput) {
            const val = prefixInput.value;
            if (val === 'Ms.' || val === 'Mrs.') genderMode = 'female';
        }

        // Apply synchronized values to all dropdowns
        if (genderMode === 'female') {
            if (prefixInput && (prefixInput.value === 'Mr.' || !prefixInput.value)) prefixInput.value = 'Ms.';
            if (subjectInput) subjectInput.value = 'she';
            if (possessiveInput) possessiveInput.value = 'her';
            if (subjectCapInput) subjectCapInput.value = 'She';
            if (objectInput) objectInput.value = 'her';
        } else if (genderMode === 'neutral') {
            if (subjectInput) subjectInput.value = 'they';
            if (possessiveInput) possessiveInput.value = 'their';
            if (subjectCapInput) subjectCapInput.value = 'They';
            if (objectInput) objectInput.value = 'them';
        } else {
            if (prefixInput && (prefixInput.value === 'Ms.' || prefixInput.value === 'Mrs.' || !prefixInput.value)) prefixInput.value = 'Mr.';
            if (subjectInput) subjectInput.value = 'he';
            if (possessiveInput) possessiveInput.value = 'his';
            if (subjectCapInput) subjectCapInput.value = 'He';
            if (objectInput) objectInput.value = 'him';
        }

        // Sync Select2 UI for synchronized pronoun dropdowns
        if (typeof window.jQuery !== 'undefined') {
            [prefixInput, subjectInput, possessiveInput, subjectCapInput, objectInput].forEach(el => {
                if (el && window.jQuery(el).hasClass('select2-hidden-accessible')) {
                    window.jQuery(el).trigger('change.select2');
                }
            });
        }

        // Update all paragraph textareas
        updateTextareaPronouns(genderMode);
    }

    // Date helper
    function getFormattedDate(d) {
        let month = '' + (d.getMonth() + 1),
            day = '' + d.getDate(),
            year = d.getFullYear();

        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;

        return [year, month, day].join('-');
    }

    // Number to words converter (Indian Rupees Style)
    function numberToWords(num) {
        const ones = {
            0: "Zero", 1: "One", 2: "Two", 3: "Three", 4: "Four", 5: "Five", 6: "Six", 7: "Seven", 8: "Eight", 9: "Nine",
            10: "Ten", 11: "Eleven", 12: "Twelve", 13: "Thirteen", 14: "Fourteen", 15: "Fifteen", 16: "Sixteen", 17: "Seventeen", 18: "Eighteen", 19: "Nineteen"
        };
        const tens = {
            0: "Zero", 1: "Ten", 2: "Twenty", 3: "Thirty", 4: "Forty", 5: "Fifty", 6: "Sixty", 7: "Seventy", 8: "Eighty", 9: "Ninety"
        };

        if (num < 20) return ones[num];
        let res = "";
        if (num >= 10000000) {
            res += numberToWords(Math.floor(num / 10000000)) + " Crore ";
            num %= 10000000;
        }
        if (num >= 100000) {
            res += numberToWords(Math.floor(num / 100000)) + " Lakh ";
            num %= 100000;
        }
        if (num >= 1000) {
            res += numberToWords(Math.floor(num / 1000)) + " Thousand ";
            num %= 1000;
        }
        if (num >= 100) {
            res += numberToWords(Math.floor(num / 100)) + " Hundred ";
            num %= 100;
        }
        if (num > 0) {
            if (res !== "") res += "and ";
            if (num < 20) {
                res += ones[num];
            } else {
                res += tens[Math.floor(num / 10)];
                if (num % 10 > 0) {
                    res += " " + ones[num % 10];
                }
            }
        }
        return res.trim();
    }

    @php
        $activePtSlabs = \Illuminate\Support\Facades\Schema::hasTable('enterprise_professional_tax_slabs')
            ? \Illuminate\Support\Facades\DB::table('enterprise_professional_tax_slabs')
                ->where('is_active', true)
                ->orderBy('monthly_gross_min')
                ->get(['monthly_gross_min', 'monthly_gross_max', 'monthly_tax_amount'])
            : collect();
    @endphp
    window.__ptSlabs = @json($activePtSlabs);

    function resolvePtFromSlabs(gross) {
        if (!gross || gross <= 0 || !Array.isArray(window.__ptSlabs) || window.__ptSlabs.length === 0) {
            return gross > 15000 ? 200 : 0;
        }
        for (let i = 0; i < window.__ptSlabs.length; i++) {
            const s = window.__ptSlabs[i];
            const min = parseFloat(s.monthly_gross_min) || 0;
            const max = s.monthly_gross_max !== null ? parseFloat(s.monthly_gross_max) : null;
            if (gross >= min && (max === null || gross <= max)) {
                return parseFloat(s.monthly_tax_amount) || 0;
            }
        }
        return 0;
    }

    // Attach calculation calculation handlers based on template keys
    function attachCalculationListeners(docType) {
        if (docType === 'offer_letter') {
            const grossInput = document.getElementById('field_monthly_gross_salary');
            const ptInput = document.getElementById('field_professional_tax_monthly');
            let ptManuallyEdited = false;

            const calculate = (fromGross = false) => {
                if (!grossInput) return;
                const gross = parseFloat(grossInput.value) || 0;
                if (ptInput && (fromGross || !ptManuallyEdited)) {
                    ptInput.value = resolvePtFromSlabs(gross).toFixed(2);
                }
                const pt = parseFloat(ptInput ? ptInput.value : 0) || 0;
                
                if (document.getElementById('field_annual_ctc')) document.getElementById('field_annual_ctc').value = gross * 12;
                if (document.getElementById('field_basic_monthly')) document.getElementById('field_basic_monthly').value = (gross * 0.50).toFixed(2);
                if (document.getElementById('field_hra_monthly')) document.getElementById('field_hra_monthly').value = (gross * 0.20).toFixed(2);
                
                const special = gross - (gross * 0.50) - (gross * 0.20);
                if (document.getElementById('field_special_allowance_monthly')) document.getElementById('field_special_allowance_monthly').value = Math.max(0, special).toFixed(2);
                
                if (document.getElementById('field_net_pay_monthly')) document.getElementById('field_net_pay_monthly').value = Math.max(0, gross - pt).toFixed(2);
            };

            if (grossInput) grossInput.addEventListener('input', () => calculate(true));
            if (ptInput) ptInput.addEventListener('input', () => { ptManuallyEdited = true; calculate(false); });
            if (grossInput) calculate(true);
        } else if (docType === 'salary_certificate') {
            const salaryInput = document.getElementById('field_monthly_salary');
            const calculate = () => {
                if (!salaryInput) return;
                const gross = parseFloat(salaryInput.value) || 0;
                document.getElementById('field_annual_salary').value = (gross * 12).toFixed(2);
                
                const inWords = numberToWords(Math.floor(gross));
                document.getElementById('field_salary_in_words').value = inWords ? inWords + ' Rupees Only' : 'Zero Rupees Only';
            };
            if (salaryInput) {
                salaryInput.addEventListener('input', calculate);
                calculate();
            }
        } else if (docType === 'appointment_letter') {
            const salaryInput = document.getElementById('field_monthly_salary');
            const calculate = () => {
                if (!salaryInput) return;
                const gross = parseFloat(salaryInput.value) || 0;
                const inWords = numberToWords(Math.floor(gross));
                if (document.getElementById('field_salary_in_words')) {
                    document.getElementById('field_salary_in_words').value = inWords ? inWords + ' Rupees Only' : 'Zero Rupees Only';
                }
                
                // Set default components (50% basic, 20% hra, remaining into allowances)
                const basic = gross * 0.50;
                const hra = gross * 0.20;
                const allowances = gross - basic - hra;

                if (document.getElementById('field_basic_salary')) document.getElementById('field_basic_salary').value = basic.toFixed(2);
                if (document.getElementById('field_hra')) document.getElementById('field_hra').value = hra.toFixed(2);
                if (document.getElementById('field_allowances')) document.getElementById('field_allowances').value = Math.max(0, allowances).toFixed(2);
            };
            if (salaryInput) {
                salaryInput.addEventListener('input', calculate);
                calculate();
            }
        } else if (['promotion_letter', 'increment_letter'].includes(docType)) {
            const salaryInput = document.getElementById('field_monthly_salary');
            const calculate = () => {
                if (!salaryInput) return;
                const gross = parseFloat(salaryInput.value) || 0;
                const inWords = numberToWords(Math.floor(gross));
                document.getElementById('field_salary_in_words').value = inWords ? inWords + ' Rupees Only' : 'Zero Rupees Only';
            };
            if (salaryInput) {
                salaryInput.addEventListener('input', calculate);
                calculate();
            }
        } else if (docType === 'salary_revision_letter') {
            const existingGrossInput = document.getElementById('field_existing_gross_salary');
            const revisedGrossInput = document.getElementById('field_revised_gross_salary');
            const existingPtInput = document.getElementById('field_existing_pt');
            const revisedPtInput = document.getElementById('field_revised_pt');

            const calculate = () => {
                const existGross = parseFloat(existingGrossInput ? existingGrossInput.value : 0) || 0;
                const revGross = parseFloat(revisedGrossInput ? revisedGrossInput.value : 0) || 0;
                const existPt = parseFloat(existingPtInput ? existingPtInput.value : 200) || 0;
                const revPt = parseFloat(revisedPtInput ? revisedPtInput.value : 200) || 0;

                // 1. Calculate Existing Salary Breakdown
                if (existGross > 0) {
                    const eBasic = existGross * 0.50;
                    const eHra = existGross * 0.20;
                    const eSpl = Math.max(0, existGross - eBasic - eHra);
                    const eSubA = existGross;
                    const eSubB = existPt;
                    const eCtc = existGross;
                    const eNet = Math.max(0, eSubA - existPt);

                    if (document.getElementById('field_existing_basic')) document.getElementById('field_existing_basic').value = Math.round(eBasic);
                    if (document.getElementById('field_existing_hra')) document.getElementById('field_existing_hra').value = Math.round(eHra);
                    if (document.getElementById('field_existing_special_allowance')) document.getElementById('field_existing_special_allowance').value = Math.round(eSpl);
                    if (document.getElementById('field_existing_subtotal_a')) document.getElementById('field_existing_subtotal_a').value = Math.round(eSubA);
                    if (document.getElementById('field_existing_subtotal_b')) document.getElementById('field_existing_subtotal_b').value = Math.round(eSubB);
                    if (document.getElementById('field_existing_ctc')) document.getElementById('field_existing_ctc').value = Math.round(eCtc);
                    if (document.getElementById('field_existing_net_pay')) document.getElementById('field_existing_net_pay').value = Math.round(eNet);
                }

                // 2. Calculate Revised Salary Breakdown
                if (revGross > 0) {
                    const rBasic = revGross * 0.50;
                    const rHra = revGross * 0.20;
                    const rSpl = Math.max(0, revGross - rBasic - rHra);
                    const rSubA = revGross;
                    const rSubB = revPt;
                    const rCtc = revGross;
                    const rNet = Math.max(0, rSubA - revPt);

                    if (document.getElementById('field_revised_basic')) document.getElementById('field_revised_basic').value = Math.round(rBasic);
                    if (document.getElementById('field_revised_hra')) document.getElementById('field_revised_hra').value = Math.round(rHra);
                    if (document.getElementById('field_revised_special_allowance')) document.getElementById('field_revised_special_allowance').value = Math.round(rSpl);
                    if (document.getElementById('field_revised_subtotal_a')) document.getElementById('field_revised_subtotal_a').value = Math.round(rSubA);
                    if (document.getElementById('field_revised_subtotal_b')) document.getElementById('field_revised_subtotal_b').value = Math.round(rSubB);
                    if (document.getElementById('field_revised_ctc')) document.getElementById('field_revised_ctc').value = Math.round(rCtc);
                    if (document.getElementById('field_revised_net_pay')) document.getElementById('field_revised_net_pay').value = Math.round(rNet);

                    // 3. Dynamic Calculation of Revised Annual CTC (LPA)
                    const annualCtc = revGross * 12;
                    const lpa = annualCtc / 100000;
                    const lpaStr = (Math.round(lpa * 100) / 100).toString() + ' LPA';
                    if (document.getElementById('field_revised_annual_ctc_lpa')) {
                        document.getElementById('field_revised_annual_ctc_lpa').value = lpaStr;
                    }
                }
            };

            if (existingGrossInput) existingGrossInput.addEventListener('input', calculate);
            if (revisedGrossInput) revisedGrossInput.addEventListener('input', calculate);
            if (existingPtInput) existingPtInput.addEventListener('input', calculate);
            if (revisedPtInput) revisedPtInput.addEventListener('input', calculate);
            
            calculate();
        }
    }

    // Handles the employee selection event & auto-fills mapped values
    function handleEmployeeAutofill() {
        const empId = document.getElementById('employee_select').value;
        const candField = document.getElementById('candidate_name_field');
        const emailCheckbox = document.getElementById('send_email_checkbox');
        const emailWarning = document.getElementById('no_email_warning');
        const empEmailInput = document.getElementById('employee_email');

        if (!empId) {
            candField.classList.remove('d-none');
            document.getElementById('candidate_name').required = true;
            if (emailCheckbox) {
                emailCheckbox.disabled = false;
            }
            if (emailWarning) emailWarning.classList.add('d-none');
            return;
        }

        candField.classList.add('d-none');
        document.getElementById('candidate_name').required = false;

        // Fetch data from API
        const url = `/hrms/document-generation/employees/${empId}/document-data`;
        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error("Failed to fetch employee details.");
                return res.json();
            })
            .then(data => {
                // Populate Candidate/Full Name field
                const candNameInput = document.getElementById('candidate_name');
                if (candNameInput) {
                    candNameInput.value = data.employee_name;
                }

                // Autofill email
                if (empEmailInput) empEmailInput.value = data.employee_email;
                if (emailCheckbox) {
                    if (!data.employee_email) {
                        emailCheckbox.checked = false;
                        emailCheckbox.disabled = true;
                        if (emailWarning) emailWarning.classList.remove('d-none');
                        const emailFieldsDiv = document.getElementById('email_delivery_fields');
                        if (emailFieldsDiv) emailFieldsDiv.classList.add('d-none');
                    } else {
                        emailCheckbox.disabled = false;
                        if (emailWarning) emailWarning.classList.add('d-none');
                    }
                }

                // Autofill dynamic fields
                const autofillInputs = document.querySelectorAll('[data-autofill]');
                autofillInputs.forEach(input => {
                    const key = input.getAttribute('data-autofill');
                    
                    // We map the keys to data keys
                    let val = data[key];
                    if (val === undefined || val === null) {
                        // fallback checks
                        if (key === 'name') val = data.employee_name;
                        else if (key === 'phone') val = data.employee_mobile;
                        else if (key === 'location') val = data.work_location;
                        else if (key === 'address') val = data.employee_address;
                        else if (key === 'city') val = data.employee_city;
                        else if (key === 'state') val = data.employee_state;
                        else if (key === 'country') val = data.employee_country;
                        else if (key === 'salary') val = data.monthly_salary;
                        else if (key === 'code') val = data.employee_code;
                    }

                    // Specific pronoun derivations
                    if (key === 'gender' && ['Mr.', 'Ms.', 'Mrs.'].includes(input.value)) {
                        const g = (data.gender || '').toLowerCase();
                        val = (g === 'female' || g === 'f') ? 'Ms.' : 'Mr.';
                    }

                    // Set value
                    if (val !== undefined && val !== null && val !== '') {
                        input.value = val;
                        if (input._flatpickr) {
                            input._flatpickr.setDate(val, false, 'Y-m-d');
                        }
                        if (typeof window.jQuery !== 'undefined' && window.jQuery(input).hasClass('select2-hidden-accessible')) {
                            window.jQuery(input).trigger('change.select2');
                        }
                        // Trigger input event to run calculation listeners automatically
                        input.dispatchEvent(new Event('input'));
                    }

                    // Check if Employee Code
                    if (key === 'employee_code') {
                        input.setAttribute('readonly', 'readonly');
                        input.style.backgroundColor = '#e9ecef';
                        input.style.cursor = 'not-allowed';
                        input.style.border = '1px solid #ced4da';
                    }
                });

                // Trigger pronoun logic if Mr/Ms selector exists
                const prefixInput = document.getElementById('field_employee_prefix');
                if (prefixInput) {
                    const g = (data.gender || '').toLowerCase();
                    prefixInput.value = (g === 'female' || g === 'f') ? 'Ms.' : 'Mr.';
                    synchronizePronouns('prefix');
                }

                // Trigger salary calculations
                const selectedType = document.getElementById('document_type_select').value;
                attachCalculationListeners(selectedType);

                // Update paragraphs with current placeholder values
                updateParagraphsWithPlaceholders();

                // Update live preview
                triggerLivePreview();
            })
            .catch(err => {
                console.error(err);
            });
    }

    // Automatic Form Selector based on Dropdown
    function handleDocumentTypeChange() {
        const selectEl = document.getElementById('document_type_select');
        if (!selectEl || selectEl.selectedIndex < 0) return;

        const selectedType = selectEl.value;
        const selectedText = selectEl.options[selectEl.selectedIndex].text;

        document.getElementById('document_type_input').value = selectedType;
        document.getElementById('preview_doc_type_badge').innerText = selectedText;

        // Update premium icon dynamically
        const iconMap = {
            'offer_letter': 'fas fa-envelope-open-text text-primary',
            'appointment_letter': 'fas fa-file-signature text-primary',
            'internship_offer_letter': 'fas fa-envelope-open-text text-success',
            'experience_letter': 'fas fa-award text-primary',
            'relieving_letter': 'fas fa-door-open text-primary',
            'internship_certificate': 'fas fa-graduation-cap text-primary',
            'salary_certificate': 'fas fa-wallet text-primary',
            'warning_letter': 'fas fa-exclamation-triangle text-danger',
            'appreciation_letter': 'fas fa-thumbs-up text-success',
            'nda_agreement': 'fas fa-balance-scale text-primary',
            'joining_letter': 'fas fa-sign-in-alt text-primary',
            'promotion_letter': 'fas fa-level-up-alt text-success',
            'confirmation_letter': 'fas fa-user-check text-primary',
            'employment_verification_letter': 'fas fa-user-shield text-info',
            'noc_letter': 'fas fa-handshake text-primary',
            'increment_letter': 'fas fa-chart-line text-success',
            'transfer_letter': 'fas fa-exchange-alt text-warning',
            'resignation_acceptance_letter': 'fas fa-sign-out-alt text-danger',
            'discontinuing_letter': 'fas fa-user-times text-danger'
        };
        
        const iconEl = document.getElementById('document_type_icon');
        if (iconEl) {
            iconEl.className = 'smart-select-icon ' + (iconMap[selectedType] || 'fas fa-file-alt text-primary');
        }

        // Rebuild form fields based on config
        buildDynamicForm(selectedType);
    }

    if (typeof window.jQuery !== 'undefined') {
        window.jQuery('#document_type_select').on('change', handleDocumentTypeChange);
    } else {
        document.getElementById('document_type_select').addEventListener('change', handleDocumentTypeChange);
    }

    // Open Full Document Preview in a New Tab
    function openPreviewInNewTab() {
        const form = document.getElementById('generationForm');
        if (!form) return;

        const newWin = window.open('about:blank', '_blank');
        if (newWin) {
            newWin.document.open();
            newWin.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Document Preview</title>
                    <style>
                        body {
                            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            height: 100vh;
                            margin: 0;
                            background: #F8FAFC;
                            color: #4B00E8;
                        }
                        .loader-box { text-align: center; font-weight: 700; font-size: 18px; }
                    </style>
                </head>
                <body>
                    <div class="loader-box">⏳ Generating Document Preview...</div>
                </body>
                </html>
            `);
            newWin.document.close();
        }

        const formData = buildPreviewFormData(form);

        fetch("{{ route('hrms.document-generation.generated.preview') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => {
                    throw new Error(err.html || 'Required fields missing or preview rendering failed.');
                });
            }
            return response.json();
        })
        .then(data => {
            if (data && data.html) {
                if (newWin) {
                    newWin.document.open();
                    newWin.document.write(data.html);
                    newWin.document.close();
                }
            }
        })
        .catch(error => {
            if (newWin) {
                newWin.document.open();
                newWin.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Preview Error</title>
                        <style>
                            body { font-family: sans-serif; padding: 40px; background: #fff5f5; color: #c53030; }
                            .card { background: white; border: 1px solid #feb2b2; border-radius: 12px; padding: 24px; max-width: 500px; margin: 0 auto; }
                            h3 { margin: 0 0 10px 0; }
                            p { margin: 0; font-size: 14px; line-height: 1.5; color: #4a5568; }
                        </style>
                    </head>
                    <body>
                        <div class="card">
                            <h3>⚠️ Preview Notice</h3>
                            <p>${error.message || 'Please fill in required fields to generate preview.'}</p>
                        </div>
                    </body>
                    </html>
                `);
                newWin.document.close();
            } else {
                alert(error.message || 'Error generating preview.');
            }
        });
    }

    let activePreviewRequest = null;
    let previewRequestVersion = 0;

    // Live preview renderer using iframe
    function triggerLivePreview() {
        const form = document.getElementById('generationForm');
        const formData = buildPreviewFormData(form);
        const requestVersion = ++previewRequestVersion;

        if (activePreviewRequest) {
            activePreviewRequest.abort();
        }
        activePreviewRequest = new AbortController();

        const loader = document.getElementById('previewLoader');
        const splash = document.getElementById('noPreviewSplash');
        const iframe = document.getElementById('previewIframe');

        loader.classList.remove('d-none');
        loader.classList.add('d-flex');

        fetch("{{ route('hrms.document-generation.generated.preview') }}", {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: activePreviewRequest.signal
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => {
                        throw new Error(err.html || 'Required fields missing or dynamic preview failed.');
                    }).catch(() => {
                        throw new Error('Required fields missing or preview rendering failed.');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (requestVersion !== previewRequestVersion) return;

                splash.classList.add('d-none');
                iframe.classList.remove('d-none');

                // Write rendered Blade HTML directly into iframe
                const doc = iframe.contentDocument || iframe.contentWindow.document;
                doc.open();
                doc.write(data.html);
                doc.close();
            })
            .catch(error => {
                if (error.name === 'AbortError' || requestVersion !== previewRequestVersion) return;

                splash.classList.add('d-none');
                iframe.classList.remove('d-none');

                const doc = iframe.contentDocument || iframe.contentWindow.document;
                doc.open();
                doc.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body {
                        font-family: 'DejaVu Sans', sans-serif;
                        padding: 30px;
                        background: #fff5f5;
                        color: #c53030;
                        margin: 0;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        min-height: 100vh;
                        box-sizing: border-box;
                    }
                    .error-card {
                        background: white;
                        border: 1px solid #feb2b2;
                        border-radius: 12px;
                        padding: 24px;
                        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
                        max-width: 480px;
                        width: 100%;
                    }
                    h4 { margin: 0 0 10px 0; font-size: 16px; display: flex; align-items: center; gap: 8px; }
                    p { margin: 0 0 15px 0; font-size: 13px; line-height: 1.5; color: #4a5568; }
                    small { font-size: 11px; color: #718096; display: block; border-top: 1px solid #edf2f7; padding-top: 10px; }
                </style>
            </head>
            <body>
                <div class="error-card">
                    <h4>⚠️ Live Preview Dynamic Loading</h4>
                    <p>Provide a valid recipient name or select an active employee in Step 1 to populate the blueprint view.</p>
                    <small>Real-time synchronizer is active. All keystrokes and template selections will update this pane automatically.</small>
                </div>
            </body>
            </html>
        `);
                doc.close();
                console.warn("Live Preview Render Notice: ", error.message);
            })
            .finally(() => {
                if (requestVersion !== previewRequestVersion) return;

                activePreviewRequest = null;
                loader.classList.add('d-none');
                loader.classList.remove('d-flex');
            });
    }

    // Preview rendering uses the existing Base64 values for signature/seal images.
    // The original file inputs are retained for final submission only, so they are
    // not uploaded again on every preview request.
    function buildPreviewFormData(form) {
        const formData = new FormData(form);
        formData.delete('signature_image_file');
        formData.delete('seal_image_file');

        return formData;
    }

    // Debounce helper to avoid heavy server requests on each keystroke
    let previewTimeout = null;
    function debouncedPreview() {
        clearTimeout(previewTimeout);
        previewTimeout = setTimeout(() => {
            triggerLivePreview();
        }, 600); // 600ms debounce
    }

    // Register dynamic realtime listener on all inputs, select lists, and textareas
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Select2 searchable dropdown on employee selector
        if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.select2 !== 'undefined') {
            $('#employee_select').select2({
                placeholder: '-- Candidate / Manual Entry --',
                allowClear: true,
                width: '100%'
            }).on('change', function(e) {
                handleEmployeeAutofill();
            });
        } else {
            document.getElementById('employee_select').addEventListener('change', handleEmployeeAutofill);
        }

        // Trigger initial select logic
        const docTypeSelect = document.getElementById('document_type_select');
        document.getElementById('document_type_input').value = docTypeSelect.value;
        buildDynamicForm(docTypeSelect.value);

        // Attach input/change event listeners to all form controls inside generationForm
        const form = document.getElementById('generationForm');
        if (form) {
            form.addEventListener('input', function(e) {
                if (e.target && e.target.matches('input, textarea')) {
                    // Bi-directional synchronization for manual recipient name
                    if (e.target.id === 'candidate_name') {
                        const val = e.target.value;
                        ['field_employee_name', 'field_candidate_name', 'field_intern_name'].forEach(id => {
                            const field = document.getElementById(id);
                            if (field && field !== e.target) field.value = val;
                        });
                    } else if (['field_employee_name', 'field_candidate_name', 'field_intern_name'].includes(e.target.id)) {
                        const val = e.target.value;
                        const candInput = document.getElementById('candidate_name');
                        if (candInput && candInput !== e.target) candInput.value = val;
                    }

                    updateParagraphsWithPlaceholders();
                    debouncedPreview();
                }
            });
            form.addEventListener('change', function(e) {
                if (e.target && e.target.matches('select, input, textarea')) {
                    if (e.target.id === 'candidate_name') {
                        const val = e.target.value;
                        ['field_employee_name', 'field_candidate_name', 'field_intern_name'].forEach(id => {
                            const field = document.getElementById(id);
                            if (field && field !== e.target) field.value = val;
                        });
                    } else if (['field_employee_name', 'field_candidate_name', 'field_intern_name'].includes(e.target.id)) {
                        const val = e.target.value;
                        const candInput = document.getElementById('candidate_name');
                        if (candInput && candInput !== e.target) candInput.value = val;
                    }

                    evaluateConditionalVisibility();
                    updateParagraphsWithPlaceholders();
                    debouncedPreview();
                }
            });

            if (typeof window.jQuery !== 'undefined') {
                window.jQuery('#dynamic_form_container').on('change', 'select.select2-searchable', function() {
                    evaluateConditionalVisibility();
                    updateParagraphsWithPlaceholders();
                    debouncedPreview();
                });
            }
        }
        // Attach send_email checkbox logic
        const sendEmailCheckbox = document.getElementById('send_email_checkbox');
        if (sendEmailCheckbox) {
            sendEmailCheckbox.addEventListener('change', function() {
                const fields = document.getElementById('email_delivery_fields');
                const empEmailInput = document.getElementById('employee_email');
                if (this.checked) {
                    fields.classList.remove('d-none');
                    if (empEmailInput) empEmailInput.required = true;
                } else {
                    fields.classList.add('d-none');
                    if (empEmailInput) empEmailInput.required = false;
                }
            });
        }
    });
</script>
@endpush
