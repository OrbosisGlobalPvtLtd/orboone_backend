@extends('layouts.panel', ['active' => 'documents'])

@section('page_title', 'My Documents')

@section('_head')
@include('hrms.documents.partials.styles')
<style>
    .doc-grid {
        display: grid !important;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)) !important;
        gap: 20px !important;
        padding: 24px !important;
    }

    /* Premium Status-Aware Enterprise Cards */
    .doc-card {
        background: #ffffff !important;
        border: 1.5px solid #F1F5F9 !important;
        border-radius: 22px !important;
        padding: 24px 22px !important;
        box-shadow: 0 10px 25px -5px rgba(75, 0, 232, 0.02), 0 8px 16px -6px rgba(75, 0, 232, 0.01) !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        position: relative !important;
        overflow: hidden !important;
        min-height: 235px !important;
    }

    .doc-card:hover {
        transform: translateY(-4px) !important;
        box-shadow: 0 20px 35px -5px rgba(75, 0, 232, 0.08), 0 10px 20px -8px rgba(75, 0, 232, 0.06) !important;
    }

    /* Dynamic Border Accents by Status */
    .doc-card.status-verified {
        border-left: 4.5px solid #10B981 !important;
        border-color: rgba(16, 185, 129, 0.12) !important;
    }
    .doc-card.status-verified:hover {
        border-color: rgba(16, 185, 129, 0.35) !important;
        box-shadow: 0 20px 35px -5px rgba(16, 185, 129, 0.12), 0 10px 20px -8px rgba(16, 185, 129, 0.06) !important;
    }

    .doc-card.status-pending {
        border-left: 4.5px solid #F59E0B !important;
        border-color: rgba(245, 158, 11, 0.12) !important;
    }
    .doc-card.status-pending:hover {
        border-color: rgba(245, 158, 11, 0.35) !important;
        box-shadow: 0 20px 35px -5px rgba(245, 158, 11, 0.12), 0 10px 20px -8px rgba(245, 158, 11, 0.06) !important;
    }

    .doc-card.status-rejected {
        border-left: 4.5px solid #EF4444 !important;
        border-color: rgba(239, 68, 68, 0.12) !important;
    }
    .doc-card.status-rejected:hover {
        border-color: rgba(239, 68, 68, 0.35) !important;
        box-shadow: 0 20px 35px -5px rgba(239, 68, 68, 0.12), 0 10px 20px -8px rgba(239, 68, 68, 0.06) !important;
    }

    .doc-card.status-missing {
        border-left: 4.5px solid #64748B !important;
        border-color: rgba(100, 116, 139, 0.12) !important;
    }
    .doc-card.status-missing:hover {
        border-color: rgba(100, 116, 139, 0.35) !important;
        box-shadow: 0 20px 35px -5px rgba(100, 116, 139, 0.12), 0 10px 20px -8px rgba(100, 116, 139, 0.06) !important;
    }

    /* Icon Avatars by Status */
    .doc-avatar-box {
        width: 42px !important;
        height: 42px !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 15px !important;
        flex-shrink: 0 !important;
        transition: all 0.2s ease !important;
    }

    .status-verified .doc-avatar-box { background: rgba(16, 185, 129, 0.08) !important; color: #10B981 !important; }
    .status-pending .doc-avatar-box { background: rgba(245, 158, 11, 0.08) !important; color: #F59E0B !important; }
    .status-rejected .doc-avatar-box { background: rgba(239, 68, 68, 0.08) !important; color: #EF4444 !important; }
    .status-missing .doc-avatar-box { background: rgba(100, 116, 139, 0.08) !important; color: #64748B !important; }

    .doc-top {
        display: flex !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        gap: 12px !important;
        margin-bottom: 14px !important;
    }

    .doc-name-wrapper {
        display: flex !important;
        flex-direction: column !important;
        gap: 4px !important;
        min-width: 0 !important;
        flex: 1 !important;
    }

    .doc-middle {
        margin: 14px 0 !important;
        flex-grow: 1 !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
    }

    .doc-file-info {
        background: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 12px !important;
        padding: 10px 14px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px !important;
    }

    .doc-file-name {
        font-size: 12px !important;
        font-weight: 700 !important;
        color: var(--dm-text) !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 170px !important;
    }

    .doc-bottom {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 10px !important;
        border-top: 1px solid #F1F5F9 !important;
        padding-top: 14px !important;
    }
</style>
@endsection

@section('_content')
@php
$isDisabled = ($employee->profile && in_array($employee->profile->profile_status, ['submitted', 'approved']));
@endphp

<div class="dm-page">
    <!-- Premium Purple Gradient Hero -->
    <div class="dm-hero">
        <div>
            <div class="dm-kicker">
                <i class="fas fa-file-alt"></i> HRMS &bull; DOCUMENT MANAGEMENT
            </div>
            <h1>My Documents</h1>
            <p>Upload, update, and manage your required compliance and verification documents.</p>
        </div>
        <div class="dm-hero-actions">
            @if(!$employee->profile || $employee->profile->profile_status == 'pending' || $employee->profile->profile_status == 'rejected')
            <form action="{{ route('hrms.documents.self.submit_verification') }}" method="POST">
                @csrf
                <button type="submit" class="dm-btn dm-btn-primary" onclick="return confirm('Are you sure you want to submit? Editing will be disabled.')">
                    <i class="fas fa-paper-plane"></i> Submit for Verification
                </button>
            </form>
            @elseif($employee->profile->profile_status == 'submitted')
            <span class="dm-badge dm-badge-warning" style="font-size: 13px; padding: 8px 16px;"><i class="fas fa-hourglass-half mr-1"></i> Under Verification</span>
            @elseif($employee->profile->profile_status == 'approved')
            <span class="dm-badge dm-badge-success" style="font-size: 13px; padding: 8px 16px;"><i class="fas fa-check-circle mr-1"></i> Verified</span>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success border-0 shadow-sm" style="border-radius: 14px; font-weight: 700; font-size: 13px;">
        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 14px; font-weight: 700; font-size: 13px;">
        <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
    </div>
    @endif

    @php
        $uploadableTypes = $documentTypes->filter(function ($t) use ($documents, $isDisabled) {
            $d = $documents->get($t->id);
            $locked = $isDisabled && ($d || $t->is_mandatory);
            return !$d && !$locked;
        });
    @endphp

    <!-- Upload Document Card -->
    <div class="dm-card mb-4">
        <div class="dm-table-header">
            <div class="dm-table-head-left">
                <div class="dm-icon-box"><i class="fas fa-cloud-upload-alt"></i></div>
                <div>
                    <h5 class="dm-table-title">Upload Document</h5>
                    <p class="dm-table-subtitle">Select a missing document type from the list to upload your file.</p>
                </div>
            </div>
        </div>
        <div style="padding: 22px 26px 26px;">
            @if($uploadableTypes->isNotEmpty())
                <form action="{{ route('hrms.documents.self.upload') }}" method="POST" enctype="multipart/form-data" class="row align-items-end">
                    @csrf
                    <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                        <label class="font-weight-bold text-muted small text-uppercase d-block mb-2">Document Type <span class="text-danger">*</span></label>
                        <select name="document_type_id" class="form-control select2-searchable" required style="height: 42px; border-radius: 12px;">
                            <option value="">Select Missing Document</option>
                            @foreach($uploadableTypes as $mType)
                                <option value="{{ $mType->id }}">
                                    {{ $mType->name }}{{ $mType->is_mandatory ? ' (Mandatory)' : ' (Optional)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                        <label class="font-weight-bold text-muted small text-uppercase d-block mb-2">Upload File <span class="text-danger">*</span></label>
                        <label for="top_upload_file" class="d-flex align-items-center justify-content-between m-0 px-3" style="height: 42px; border-radius: 12px; border: 1px solid #E2E8F0; background: #fff; cursor: pointer; gap: 8px;">
                            <span class="d-flex align-items-center text-truncate" style="gap: 8px; min-width: 0;">
                                <i class="fas fa-paperclip text-primary" style="font-size: 13px; flex-shrink: 0;"></i>
                                <span id="top_upload_file_label" class="font-weight-bold text-dark text-truncate" style="font-size: 12.5px;">Choose Document...</span>
                            </span>
                            <span class="badge badge-light text-muted font-weight-bold" style="font-size: 9.5px; flex-shrink: 0;">PDF/JPG/PNG</span>
                        </label>
                        <input type="file" id="top_upload_file" name="file" class="d-none" required accept=".pdf,.jpg,.jpeg,.png" onchange="document.getElementById('top_upload_file_label').textContent = (this.files && this.files[0]) ? this.files[0].name : 'Choose Document...';">
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                        <label class="font-weight-bold text-muted small text-uppercase d-block mb-2">Expiry Date</label>
                        <x-form.date-picker name="expiry_date" id="top_upload_expiry_date" placeholder="dd-mm-yyyy" class="form-control" style="height: 42px; border-radius: 12px;" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <button type="submit" class="btn text-white font-weight-bold w-100 shadow-sm d-flex align-items-center justify-content-center" style="height: 42px; border-radius: 12px; background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%); border: none;">
                            <i class="fas fa-cloud-upload-alt mr-2"></i> Upload
                        </button>
                    </div>
                </form>
            @else
                <div class="text-muted font-weight-bold small d-flex align-items-center" style="gap: 8px;">
                    <i class="fas fa-check-circle text-success"></i>
                    <span>All available document types have already been uploaded.</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Checklist Card -->
    <div class="dm-card">
        <div class="dm-table-header">
            <div class="dm-table-head-left">
                <div class="dm-icon-box"><i class="fas fa-clipboard-list"></i></div>
                <div>
                    <h5 class="dm-table-title">Document Checklist</h5>
                    <p class="dm-table-subtitle">Complete all mandatory document uploads to enable verification submission.</p>
                </div>
            </div>
        </div>

        <style>
            /*
             * From Uiverse.io by Cobp - https://uiverse.io/Cobp/mighty-pig-13
             * MIT License, Copyright (c) Cobp (Fabio Cobb)
             * Adapted for OrboOne HRMS Employee Document Checklist
             */
            .doc-grid.ef-folder-grid {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 24px 20px;
                padding: 24px 22px 28px;
            }
            @media (max-width: 1199px) {
                .doc-grid.ef-folder-grid {
                    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                }
            }
            @media (max-width: 879px) {
                .doc-grid.ef-folder-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                }
            }
            @media (max-width: 575px) {
                .doc-grid.ef-folder-grid {
                    grid-template-columns: 1fr !important;
                }
            }
            .ef-folder-wrap {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                padding-top: 14px;
            }
            .ef-folder-file {
                position: relative;
                width: 100%;
                max-width: 310px;
                height: 185px;
                cursor: pointer;
                transform-origin: bottom;
                perspective: 1500px;
                z-index: 10;
            }
            .ef-work-5 {
                background-color: #3600AD;
                width: 100%;
                height: 100%;
                transform-origin: top;
                border-radius: 18px;
                border-top-left-radius: 0;
                transition: all 0.3s ease;
                position: relative;
            }
            .ef-work-5::after {
                content: "";
                position: absolute;
                bottom: 99%;
                left: 0;
                width: 88px;
                height: 16px;
                background-color: #3600AD;
                border-radius: 16px 16px 0 0;
            }
            .ef-work-5::before {
                content: "";
                position: absolute;
                top: -15px;
                left: 83.5px;
                width: 16px;
                height: 16px;
                background-color: #3600AD;
                clip-path: polygon(0 35%, 0% 100%, 50% 100%);
            }
            .ef-folder-wrap:hover .ef-work-5 {
                box-shadow: 0 20px 40px rgba(75, 0, 232, 0.25);
            }
            .ef-work-4,
            .ef-work-3,
            .ef-work-2 {
                position: absolute;
                inset: 4px;
                border-radius: 16px;
                transform-origin: bottom;
                transition: all 0.3s ease;
                user-select: none;
            }
            .ef-work-4 { background-color: #a1a1aa; }
            .ef-work-3 { background-color: #d4d4d8; }
            .ef-work-2 {
                background-color: #ffffff;
                border: 1px solid #E2E8F0;
                padding: 12px 15px;
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            .ef-sheet-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }
            .ef-sheet-type {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 10.5px;
                font-weight: 850;
                letter-spacing: 0.4px;
                text-transform: uppercase;
                padding: 3px 9px;
                border-radius: 7px;
            }
            .ef-type-pdf { background: #FEE2E2; color: #DC2626; }
            .ef-type-img { background: #EDE9FE; color: #6D28D9; }
            .ef-type-none { background: #F1F5F9; color: #64748B; }
            .ef-sheet-name {
                font-size: 11px;
                font-weight: 700;
                color: #475569;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .ef-sheet-line {
                display: block;
                height: 4px;
                border-radius: 999px;
                background: #E2E8F0;
            }
            .ef-folder-wrap:hover .ef-work-4 { transform: rotateX(-20deg); }
            .ef-folder-wrap:hover .ef-work-3 { transform: rotateX(-30deg); }
            .ef-folder-wrap:hover .ef-work-2 { transform: rotateX(-38deg); }

            .ef-work-1 {
                position: absolute;
                bottom: 0;
                width: 100%;
                height: 176px;
                background: linear-gradient(to top, var(--orb-primary, #4B00E8) 0%, #9D2EC5 56%, var(--orb-secondary, #FF5252) 100%);
                border-radius: 18px;
                border-top-right-radius: 0;
                transform-origin: bottom;
                transition: all 0.3s ease;
                display: flex;
                align-items: stretch;
                padding: 13px 15px;
            }
            .ef-work-1::after {
                content: "";
                position: absolute;
                bottom: 99%;
                right: 0;
                width: 170px;
                height: 16px;
                background-color: var(--orb-secondary, #FF5252);
                border-radius: 16px 16px 0 0;
            }
            .ef-work-1::before {
                content: "";
                position: absolute;
                top: -10px;
                right: 166px;
                width: 12px;
                height: 12px;
                background-color: var(--orb-secondary, #FF5252);
                clip-path: polygon(100% 14%, 50% 100%, 100% 100%);
            }
            .ef-folder-wrap:hover .ef-work-1 {
                box-shadow: inset 0 20px 40px rgba(255, 82, 82, 0.55), inset 0 -20px 40px rgba(75, 0, 232, 0.78);
                transform: rotateX(-46deg) translateY(1px);
            }
            .ef-flap-inner {
                display: flex;
                flex-direction: column;
                width: 100%;
                height: 100%;
            }
            .ef-flap-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 6px;
                margin-bottom: 8px;
            }
            .ef-pill {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                font-size: 9px;
                font-weight: 850;
                letter-spacing: 0.4px;
                text-transform: uppercase;
                padding: 3px 8px;
                border-radius: 7px;
            }
            .ef-pill-mandatory { background: rgba(255, 255, 255, 0.94); color: #DC2626; }
            .ef-pill-optional { background: rgba(255, 255, 255, 0.24); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); }
            .ef-pill-verified { background: #DCFCE7; color: #15803D; }
            .ef-pill-pending { background: #FEF3C7; color: #B45309; }
            .ef-pill-rejected { background: #FEE2E2; color: #B91C1C; }
            .ef-pill-missing { background: rgba(255, 255, 255, 0.22); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); }

            .ef-title {
                font-size: 14.5px;
                font-weight: 850;
                color: #ffffff;
                line-height: 1.35;
                margin: 0 0 6px 0;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            }
            .ef-file-chip {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 11px;
                font-weight: 650;
                color: rgba(255, 255, 255, 0.92);
                background: rgba(15, 23, 42, 0.24);
                border: 1px solid rgba(255, 255, 255, 0.18);
                border-radius: 9px;
                padding: 5px 10px;
                margin-bottom: 6px;
            }
            .ef-file-chip span {
                flex: 1;
                min-width: 0;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .ef-actions {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 7px;
                margin-top: auto;
                padding-top: 8px;
                border-top: 1px solid rgba(255, 255, 255, 0.22);
            }
            .ef-icon-btn {
                width: 36px;
                height: 36px;
                border-radius: 11px;
                border: 1px solid rgba(255, 255, 255, 0.42);
                background: rgba(255, 255, 255, 0.22);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.35);
                color: #ffffff !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
                cursor: pointer;
                transition: all 0.2s ease;
                text-decoration: none !important;
            }
            .ef-icon-btn:hover {
                background: rgba(255, 255, 255, 0.36);
                border-color: rgba(255, 255, 255, 0.65);
                transform: translateY(-1px);
            }
            .ef-btn-delete:hover {
                background: rgba(239, 68, 68, 0.85);
                border-color: rgba(255, 255, 255, 0.5);
                color: #ffffff !important;
            }
            .ef-btn-upload {
                height: 36px;
                padding: 0 15px;
                border-radius: 11px;
                border: 1px solid rgba(255, 255, 255, 0.45);
                background: rgba(255, 255, 255, 0.24);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.4);
                color: #ffffff;
                font-size: 12px;
                font-weight: 800;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            .ef-btn-upload:hover {
                background: rgba(255, 255, 255, 0.38);
                border-color: rgba(255, 255, 255, 0.7);
                transform: translateY(-1px);
            }
            .ef-locked-pill {
                height: 34px;
                font-size: 10.5px;
                font-weight: 800;
                padding: 0 12px;
                border-radius: 10px;
                background: rgba(255, 255, 255, 0.18);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.34);
                color: #ffffff;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
        </style>

        <div class="doc-grid ef-folder-grid">
            @php $uploadedCount = 0; @endphp
            @foreach($documentTypes as $type)
            @php
                $doc = $documents->get($type->id);
                if (!$doc || !$doc->file_path) {
                    continue;
                }
                $uploadedCount++;
                $isCardLocked = $isDisabled && ($doc || $type->is_mandatory);
                $fileExt = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
                $isPdf = $fileExt === 'pdf';
                $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
            @endphp

            <div class="ef-folder-wrap">
                <div class="ef-folder-file">
                    <div class="ef-work-5"></div>
                    <div class="ef-work-4"></div>
                    <div class="ef-work-3"></div>
                    <div class="ef-work-2">
                        <div class="ef-sheet-head">
                            @if($isPdf)
                                <span class="ef-sheet-type ef-type-pdf"><i class="fas fa-file-pdf"></i> PDF Document</span>
                            @elseif($isImage)
                                <span class="ef-sheet-type ef-type-img"><i class="fas fa-file-image"></i> Image ({{ strtoupper($fileExt) }})</span>
                            @elseif($doc && $doc->file_path)
                                <span class="ef-sheet-type ef-type-img"><i class="fas fa-file-alt"></i> {{ strtoupper($fileExt ?: 'FILE') }}</span>
                            @else
                                <span class="ef-sheet-type ef-type-none"><i class="fas fa-folder-open"></i> Empty</span>
                            @endif
                        </div>
                        <div class="ef-sheet-name">
                            {{ ($doc && $doc->file_path) ? ($doc->file_original_name ?? basename($doc->file_path)) : 'No file uploaded yet' }}
                        </div>
                        <span class="ef-sheet-line" style="width: 65%;"></span>
                    </div>

                    <div class="ef-work-1">
                        <div class="ef-flap-inner">
                            <div class="ef-flap-top">
                                <div class="d-flex align-items-center" style="gap: 4px;">
                                    @if($type->is_mandatory)
                                        <span class="ef-pill ef-pill-mandatory">Mandatory</span>
                                    @else
                                        <span class="ef-pill ef-pill-optional">Optional</span>
                                    @endif
                                </div>

                                @if($doc)
                                    @if($doc->verification_status == 'pending')
                                        <span class="ef-pill ef-pill-pending"><i class="fas fa-hourglass-half"></i> Pending</span>
                                    @elseif($doc->verification_status == 'verified')
                                        <span class="ef-pill ef-pill-verified"><i class="fas fa-check-circle"></i> Verified</span>
                                    @else
                                        <span class="ef-pill ef-pill-rejected"><i class="fas fa-times-circle"></i> Rejected</span>
                                    @endif
                                @else
                                    <span class="ef-pill ef-pill-missing"><i class="fas fa-minus-circle"></i> Missing</span>
                                @endif
                            </div>

                            <h5 class="ef-title" title="{{ $type->name }}">{{ $type->name }}</h5>

                            @if($doc && $doc->file_path)
                                <div class="ef-file-chip">
                                    <i class="fas fa-paperclip"></i>
                                    <span title="{{ $doc->file_original_name ?? basename($doc->file_path) }}">
                                        {{ $doc->file_original_name ?? basename($doc->file_path) }}
                                    </span>
                                </div>
                            @else
                                <div class="ef-file-chip" style="opacity: 0.78;">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>No file uploaded</span>
                                </div>
                            @endif

                            <div class="ef-actions">
                                @if($doc && $doc->file_path)
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('hrms.documents.signed-file', now()->addMinutes(5), ['path' => $doc->file_path]) }}" target="_blank" class="ef-icon-btn ef-btn-view" title="View Document (Link expires in 5 mins)" aria-label="View Document">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endif

                                @if(!$isCardLocked || ($doc && $doc->verification_status == 'rejected'))
                                    @if($doc)
                                        <button type="button" class="ef-icon-btn ef-btn-replace" data-toggle="modal" data-target="#replaceModal{{ $type->id }}" title="Replace Document" aria-label="Replace Document">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                        <form action="{{ route('hrms.documents.self.destroy', $doc->id) }}" method="POST" class="m-0 d-inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ef-icon-btn ef-btn-delete" onclick="return confirm('Delete this document?')" title="Delete Document" aria-label="Delete Document">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="ef-btn-upload" data-toggle="modal" data-target="#uploadModal{{ $type->id }}">
                                            <i class="fas fa-cloud-upload-alt"></i> Upload
                                        </button>
                                    @endif
                                @else
                                    <span class="ef-locked-pill" title="Locked for Verification">
                                        <i class="fas fa-lock"></i> Locked
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
            @if($uploadedCount === 0)
                <div style="grid-column: 1 / -1;" class="text-center py-4 text-muted font-weight-bold">
                    <i class="fas fa-folder-open mr-1"></i> No documents uploaded yet. Use the Upload Document section above to upload your files.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modals Container (Rendered outside card grid to prevent flex/overflow clipping) --}}
@foreach($documentTypes as $type)
@php
$doc = $documents->get($type->id);
@endphp
<!-- Upload/Replace Modal -->
<div class="modal fade" id="{{ $doc ? 'replace' : 'upload' }}Modal{{ $type->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md" role="document">
        <div class="modal-content" style="border: none; border-radius: 24px; overflow: hidden; box-shadow: var(--dm-shadow);">
            <form action="{{ $doc ? route('hrms.documents.self.replace', $doc->id) : route('hrms.documents.self.upload') }}"
                method="POST"
                enctype="multipart/form-data">
                @csrf

                @if(!$doc)
                <input type="hidden" name="document_type_id" value="{{ $type->id }}">
                @endif

                <div class="dm-modal-header">
                    <h5 class="modal-title"><i class="fas fa-cloud-upload-alt mr-2"></i>{{ $doc ? 'Replace' : 'Upload' }} {{ $type->name }}</h5>
                    <p>Supported formats: PDF, JPG, JPEG, PNG, WEBP (Max 5MB)</p>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
                </div>

                <div class="dm-modal-body">
                    <div class="dm-form-group" style="text-align: left;">
                        <label style="font-weight: 700; font-size: 13px; color: var(--dm-text); margin-bottom: 8px; display: block;">Select File</label>
                        <label class="eo-file-upload" style="margin: 0; width: 100%;">
                            <div class="eo-file-left">
                                <div class="eo-file-icon"><i class="fas fa-paperclip"></i></div>
                                <div class="eo-file-title selected-file-name" style="font-weight: 700;">Choose file...</div>
                            </div>

                            <span class="eo-file-browse">
                                <i class="fas fa-folder-open"></i> Browse
                            </span>

                            <input type="file"
                                name="file"
                                class="eo-file-input js-file-input"
                                required
                                accept=".pdf,.jpg,.jpeg,.png,.webp">
                        </label>
                    </div>

                    @if(($type->has_expiry_date ?? false) || ($type->has_expiry ?? false))
                    <div class="dm-form-group mt-3" style="text-align: left;">
                        <label style="font-weight: 700; font-size: 13px; color: var(--dm-text); margin-bottom: 8px; display: block;">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ $doc && $doc->expiry_date ? \Carbon\Carbon::parse($doc->expiry_date)->format('Y-m-d') : '' }}" required>
                    </div>
                    @endif
                </div>

                <div class="dm-modal-footer">
                    <button type="button" class="dm-btn dm-btn-dark-light" style="height: 38px;" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="dm-btn dm-btn-gradient" style="height: 38px;">
                        <i class="fas fa-save"></i> Save Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
    document.querySelectorAll('.js-file-input').forEach(function(input) {
        input.addEventListener('change', function() {
            const box = this.closest('.eo-file-upload').querySelector('.selected-file-name');
            box.textContent = this.files && this.files.length ? this.files[0].name : 'Choose file...';
        });
    });
</script>
@endsection