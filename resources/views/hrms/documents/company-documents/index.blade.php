@extends('layouts.panel', ['accesses' => $accesses, 'active' => 'document-management'])

@section('page_title', 'Company Documents & Policies')

@section('_head')
@include('settings.partials.styles')
<style>
    .policies-page {
        min-height: calc(100vh - 90px);
        padding: 24px;
        background: #F6F7FB;
        font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
    }

    .policies-container {
        max-width: 1440px;
        margin: 0 auto;
        width: 100%;
    }

    /* Original Theme Primary-to-Secondary Gradient Hero */
    .policies-hero {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%) !important;
        border-radius: 20px;
        padding: 26px 30px;
        margin-bottom: 22px;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 14px 36px rgba(75, 0, 232, 0.16);
        position: relative;
        overflow: hidden;
    }

    .policies-hero::before {
        content: "";
        position: absolute;
        right: -40px;
        top: -60px;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0) 70%);
        pointer-events: none;
    }

    .policies-hero-info {
        flex: 1 1 320px;
        min-width: 0;
        position: relative;
        z-index: 2;
    }

    .policies-kicker {
        font-size: 11px;
        font-weight: 850;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 6px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .policies-title {
        font-size: clamp(20px, 2.6vw, 26px);
        font-weight: 900;
        margin: 0 0 4px 0;
        color: #fff;
        line-height: 1.2;
    }

    .policies-subtitle {
        font-size: clamp(12.5px, 1.1vw, 13.5px);
        font-weight: 500;
        color: rgba(255, 255, 255, 0.9);
        margin: 0;
        line-height: 1.45;
        max-width: 620px;
    }

    /* Actions Bar */
    .policies-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        position: relative;
        z-index: 2;
        flex-shrink: 0;
    }

    /* Glass Card Upload Button */
    .btn-hero-glass {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        height: 44px;
        padding: 0 20px;
        border-radius: 14px;
        font-size: 13.5px;
        font-weight: 800;
        letter-spacing: 0.2px;
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.4);
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        white-space: nowrap;
        text-decoration: none !important;
        outline: none;
        user-select: none;
    }

    .btn-hero-glass .btn-icon-bubble {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.32);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        color: #ffffff;
        transition: all 0.25s ease;
    }

    .btn-hero-glass:hover {
        background: rgba(255, 255, 255, 0.28);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff !important;
        transform: translateY(-2px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.55);
    }

    .btn-hero-glass:hover .btn-icon-bubble {
        background: rgba(255, 255, 255, 0.38);
        transform: rotate(90deg);
    }

    .btn-hero-glass:active {
        transform: translateY(0);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
    }

    /* Category Filter Pills */
    .policy-filter-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 6px;
        margin-bottom: 18px;
        scrollbar-width: thin;
    }

    .policy-filter-pill {
        padding: 6px 14px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 750;
        background: #fff;
        border: 1px solid #E2E8F0;
        color: #64748B;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .policy-filter-pill:hover {
        border-color: #CBD5E1;
        color: #1E293B;
        background: #F8FAFC;
    }

    .policy-filter-pill.active {
        background: var(--orb-primary, #4B00E8);
        border-color: var(--orb-primary, #4B00E8);
        color: #fff;
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.2);
    }

    /* Policy Card Grid */
    .policies-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 28px 24px;
        padding-top: 18px;
    }

    /*
     * From Uiverse.io by Cobp - https://uiverse.io/Cobp/mighty-pig-13
     * MIT License, Copyright (c) Cobp (Fabio Cobb)
     * Adapted for OrboOne HRMS Premium UI Theme (Pure Folder Card)
     */
    .policy-card-item {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .pf-folder-wrap {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding-top: 14px;
    }

    .pf-folder-file {
        position: relative;
        width: 100%;
        max-width: 285px;
        height: 192px;
        cursor: pointer;
        transform-origin: bottom;
        perspective: 1500px;
        z-index: 10;
    }

    .pf-work-5 {
        background-color: #3600AD;
        width: 100%;
        height: 100%;
        transform-origin: top;
        border-radius: 18px;
        border-top-left-radius: 0;
        transition: all 0.3s ease;
        position: relative;
    }

    .pf-work-5::after {
        content: "";
        position: absolute;
        bottom: 99%;
        left: 0;
        width: 88px;
        height: 16px;
        background-color: #3600AD;
        border-radius: 16px 16px 0 0;
    }

    .pf-work-5::before {
        content: "";
        position: absolute;
        top: -15px;
        left: 83.5px;
        width: 16px;
        height: 16px;
        background-color: #3600AD;
        clip-path: polygon(0 35%, 0% 100%, 50% 100%);
    }

    .pf-folder-wrap:hover .pf-work-5 {
        box-shadow: 0 20px 40px rgba(75, 0, 232, 0.25);
    }

    .pf-work-4,
    .pf-work-3,
    .pf-work-2 {
        position: absolute;
        inset: 4px;
        border-radius: 16px;
        transform-origin: bottom;
        transition: all 0.3s ease;
        user-select: none;
    }

    .pf-work-4 {
        background-color: #a1a1aa;
    }

    .pf-work-3 {
        background-color: #d4d4d8;
    }

    .pf-work-2 {
        background-color: #e4e4e7;
        padding: 14px 16px;
        display: flex;
        align-items: flex-start;
    }

    .pf-sheet-preview {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .pf-sheet-line {
        display: block;
        height: 5px;
        border-radius: 999px;
        background: #cbd5e1;
    }

    .pf-sheet-line-lg { width: 65%; }
    .pf-sheet-line-md { width: 42%; }

    .pf-folder-wrap:hover .pf-work-4 {
        transform: rotateX(-20deg);
    }

    .pf-folder-wrap:hover .pf-work-3 {
        transform: rotateX(-30deg);
    }

    .pf-folder-wrap:hover .pf-work-2 {
        transform: rotateX(-38deg);
    }

    .pf-work-1 {
        position: absolute;
        bottom: 0;
        width: 100%;
        height: 184px;
        background: linear-gradient(to top, var(--orb-primary, #4B00E8) 0%, #9D2EC5 56%, var(--orb-secondary, #FF5252) 100%);
        border-radius: 18px;
        border-top-right-radius: 0;
        transform-origin: bottom;
        transition: all 0.3s ease;
        display: flex;
        align-items: stretch;
        padding: 16px;
    }

    .pf-work-1::after {
        content: "";
        position: absolute;
        bottom: 99%;
        right: 0;
        width: 164px;
        height: 16px;
        background-color: var(--orb-secondary, #FF5252);
        border-radius: 16px 16px 0 0;
    }

    .pf-work-1::before {
        content: "";
        position: absolute;
        top: -10px;
        right: 160px;
        width: 12px;
        height: 12px;
        background-color: var(--orb-secondary, #FF5252);
        clip-path: polygon(100% 14%, 50% 100%, 100% 100%);
    }

    .pf-folder-wrap:hover .pf-work-1 {
        box-shadow: inset 0 20px 40px rgba(255, 82, 82, 0.55), inset 0 -20px 40px rgba(75, 0, 232, 0.78);
        transform: rotateX(-46deg) translateY(1px);
    }

    .pf-flap-inner {
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100%;
    }

    .pf-flap-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 10px;
    }

    .pf-cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 9.5px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        padding: 4px 9px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.94);
        color: var(--orb-primary, #4B00E8);
        max-width: 140px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    }

    .pf-rev-pill {
        font-size: 9px;
        font-weight: 800;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 3px 7px;
        border-radius: 6px;
        text-transform: uppercase;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        flex-shrink: 0;
        backdrop-filter: blur(4px);
    }

    .pf-missing-badge {
        align-self: flex-start;
        font-size: 9.5px;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.94);
        color: #B45309;
        margin-bottom: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .pf-title {
        font-size: 14.5px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.38;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .pf-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        margin-top: auto;
        padding-top: 10px;
        border-top: 1px solid rgba(255, 255, 255, 0.22);
    }

    .pf-btn {
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        border-radius: 10px;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
        text-decoration: none !important;
        border: none;
    }

    .pf-btn-view {
        background: rgba(255, 255, 255, 0.94);
        color: var(--orb-primary, #4B00E8) !important;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.14);
    }

    .pf-btn-view:hover {
        background: #ffffff;
        color: #3600AD !important;
        transform: translateY(-1px);
    }

    .pf-btn-download {
        background: rgba(15, 23, 42, 0.85);
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    }

    .pf-btn-download:hover {
        transform: translateY(-1px);
        background: #0F172A;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.28);
        color: #ffffff !important;
    }

    .pf-btn-delete {
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        border-radius: 10px;
        border: none;
        background: rgba(255, 255, 255, 0.94);
        color: #EF4444;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.14);
    }

    .pf-btn-delete:hover {
        background: #EF4444;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .pf-btn-disabled {
        background: rgba(255, 255, 255, 0.35);
        color: rgba(255, 255, 255, 0.75);
        cursor: not-allowed;
    }

    /* Comprehensive Responsive Queries */
    @media (max-width: 991px) {
        .policies-page {
            padding: 18px 16px 30px;
        }

        .policies-hero {
            padding: 22px 24px;
            border-radius: 18px;
        }

        .policies-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 16px;
        }
    }

    @media (max-width: 768px) {
        .policies-page {
            padding: 14px 12px 28px;
        }

        .policies-hero {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px 18px;
            gap: 16px;
            border-radius: 16px;
        }

        .policies-hero-info {
            flex: none;
            width: 100%;
        }

        .policies-actions {
            width: 100%;
        }

        .btn-hero-glass {
            width: 100%;
            height: 44px;
            justify-content: center;
        }

        .policy-filter-bar {
            gap: 6px;
            margin-bottom: 16px;
            padding-bottom: 8px;
        }

        .policy-filter-pill {
            padding: 6px 12px;
            font-size: 11.5px;
            flex-shrink: 0;
        }

        .policies-grid {
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 14px;
        }
    }

    @media (max-width: 576px) {
        .policies-page {
            padding: 10px 8px 24px;
        }

        .policies-hero {
            padding: 18px 16px;
            border-radius: 16px;
            margin-bottom: 16px;
        }

        .policies-title {
            font-size: 20px;
        }

        .policies-subtitle {
            font-size: 12px;
            line-height: 1.4;
        }

        .policies-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .pf-card {
            padding: 14px;
            border-radius: 18px;
        }

        .modal-dialog {
            margin: 12px auto;
            max-width: calc(100% - 24px);
        }

        .modal-content {
            border-radius: 18px !important;
        }
    }
</style>
@endsection

@section('_content')
@php
    $isAdmin = auth()->user() && auth()->user()->isAdmin();
@endphp

<div class="policies-page">
    <div class="policies-container">
        
        <!-- Premium Gradient Hero Header (Theme Primary to Secondary) -->
        <div class="policies-hero">
            <div class="policies-hero-info">
                <div class="policies-kicker">
                    <i class="fas fa-folder-open"></i> COMPANY &bull; DOCUMENTS &amp; POLICIES
                </div>
                <h1 class="policies-title">Company Documents &amp; Policies</h1>
                <p class="policies-subtitle">Publish, upload, and manage official organizational documents, templates, forms, and HR policies.</p>
            </div>
            
            <div class="policies-actions">
                @if($isAdmin)
                    <button class="btn-hero-glass" data-toggle="modal" data-target="#addPolicyModal">
                        <span class="btn-icon-bubble"><i class="fas fa-plus"></i></span>
                        <span>Upload Document / Policy</span>
                    </button>
                @endif
            </div>
        </div>

        @include('components.alerts')

        <!-- Category Filter Pills Bar -->
        <div class="policy-filter-bar" id="policyCategoryFilterBar">
            <button class="policy-filter-pill active" data-category="all">
                <i class="fas fa-layer-group"></i> All Documents
            </button>
            <button class="policy-filter-pill" data-category="hr policy">
                <i class="fas fa-user-shield"></i> HR Policy
            </button>
            <button class="policy-filter-pill" data-category="it policy">
                <i class="fas fa-laptop-code"></i> IT Policy
            </button>
            <button class="policy-filter-pill" data-category="finance">
                <i class="fas fa-coins"></i> Finance
            </button>
            <button class="policy-filter-pill" data-category="conduct">
                <i class="fas fa-gavel"></i> Code of Conduct
            </button>
            <button class="policy-filter-pill" data-category="templates">
                <i class="fas fa-file-invoice"></i> Templates &amp; Forms
            </button>
            <button class="policy-filter-pill" data-category="general">
                <i class="fas fa-folder"></i> General
            </button>
        </div>

        <!-- Policies Responsive Grid -->
        <div class="policies-grid" id="policiesGrid">
            @forelse($policies as $policy)
                @include('hrms.documents.company-documents._card', ['policy' => $policy])
            @empty
                <div style="grid-column: 1 / -1;" id="originalEmptyState">
                    @include('hrms.documents.partials.empty-state', [
                        'title' => 'Repository is Empty',
                        'description' => 'There are currently no active documents or policies uploaded. Use the button above to upload.',
                        'background' => 'rgba(75, 0, 232, 0.05)',
                        'color' => 'var(--orb-primary, #4B00E8)',
                        'icon' => 'fas fa-folder-open'
                    ])
                </div>
            @endforelse

            <!-- Dynamic Search Empty State (initially hidden) -->
            <div style="grid-column: 1 / -1;" class="d-none" id="searchEmptyState">
                @include('hrms.documents.partials.empty-state', [
                    'title' => 'No Matching Documents or Policies',
                    'description' => "We couldn't find any documents or policies matching your filters. Try adjusting the category or search terms.",
                    'background' => 'rgba(239, 68, 68, 0.05)',
                    'color' => '#EF4444',
                    'icon' => 'fas fa-search-minus'
                ])
            </div>
        </div>
    </div>
</div>

@if($isAdmin)
<!-- Upload Document / Policy Modal -->
<div class="modal fade" id="addPolicyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border: none; border-radius: 22px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.15);">
            <form action="{{ route('documents.policies.store') }}" method="POST" enctype="multipart/form-data" style="width: 100%;">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, var(--orb-primary, #4B00E8), var(--orb-secondary, #FF5252)); border: none; padding: 22px 24px; color: white;">
                    <div>
                        <h5 class="modal-title font-weight-bold text-white mb-1"><i class="fas fa-file-upload mr-2"></i>Upload Document / Policy</h5>
                        <p class="mb-0" style="font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.85);">Publish a new policy file, template, or form for employees and admins.</p>
                    </div>
                    <button type="button" class="close btn-close btn-close-white" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:1; border:0; background:transparent; font-size:22px; padding:0; outline:none; line-height:1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="padding: 24px; background: #fff;">
                    <div class="form-group mb-3">
                        <label class="set-label font-weight-bold" for="policy_title" style="font-size: 13px; color: #1E293B;">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="policy_title" class="form-control" placeholder="e.g., Annual Leave Policy 2026" required style="height: 42px; border-radius: 10px; border: 1px solid #E2E8F0; font-size: 13.5px;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="set-label font-weight-bold" for="policy_category" style="font-size: 13px; color: #1E293B;">Category <span class="text-danger">*</span></label>
                        <select name="category" id="policy_category" class="select2-searchable" required style="width: 100%;">
                            <option value="HR Policy">HR Policy</option>
                            <option value="IT Policy">IT Policy</option>
                            <option value="Finance">Finance</option>
                            <option value="Conduct">Code of Conduct</option>
                            <option value="Templates">Templates & Forms</option>
                            <option value="General">General Document</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="set-label font-weight-bold" for="policy_file" style="font-size: 13px; color: #1E293B;">Attachment File (PDF/Image) <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="policy_file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png" style="height: 42px; border-radius: 10px; border: 1px solid #E2E8F0; padding: 6px 10px; font-size: 13px;">
                    </div>
                    <div class="form-group mb-2">
                        <label class="set-label font-weight-bold" style="font-size: 13px; color: #1E293B;">Visible To (Target Audience)</label>
                        <div class="d-flex align-items-center gap-4 mt-2">
                            <div class="form-check form-check-inline mr-4">
                                <input class="form-check-input" type="checkbox" name="visible_to[]" value="employee" id="vis_emp" checked style="transform: scale(1.15);">
                                <label class="form-check-label font-weight-bold ml-2" for="vis_emp" style="font-size: 13px; color: #334155; cursor: pointer;">Employees</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="visible_to[]" value="admin" id="vis_adm" checked style="transform: scale(1.15);">
                                <label class="form-check-label font-weight-bold ml-2" for="vis_adm" style="font-size: 13px; color: #334155; cursor: pointer;">Admins / HR</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border: none; padding: 16px 24px; background: #F8FAFC; border-top: 1px solid #F1F5F9;">
                    <button type="button" class="btn" style="background: #E2E8F0; color: #475569; border-radius: 10px; font-weight: 750; font-size: 13px; padding: 8px 18px;" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" style="background: linear-gradient(135deg, var(--orb-primary, #4B00E8), var(--orb-secondary, #FF5252)); color: #fff; border-radius: 10px; font-weight: 750; font-size: 13px; padding: 8px 20px; box-shadow: 0 4px 12px rgba(75, 0, 232, 0.2);"><i class="fas fa-bullhorn mr-1"></i> Publish Now</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('_script')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var searchInput = document.getElementById('policySearchInput');
        var filterPills = document.querySelectorAll('.policy-filter-pill');
        var activeCategory = 'all';

        function filterPolicies() {
            var query = searchInput ? searchInput.value.toLowerCase().trim() : '';
            var items = document.querySelectorAll('.policy-card-item');
            var visibleCount = 0;

            items.forEach(function(item) {
                var title = item.getAttribute('data-title') || '';
                var category = item.getAttribute('data-category') || '';

                var matchesCategory = (activeCategory === 'all') || (category.indexOf(activeCategory) !== -1);
                var matchesSearch = (query === '') || (title.indexOf(query) !== -1) || (category.indexOf(query) !== -1);

                if (matchesCategory && matchesSearch) {
                    item.classList.remove('d-none');
                    visibleCount++;
                } else {
                    item.classList.add('d-none');
                }
            });

            var originalEmpty = document.getElementById('originalEmptyState');
            var searchEmpty = document.getElementById('searchEmptyState');

            if (visibleCount === 0) {
                if (searchEmpty) searchEmpty.classList.remove('d-none');
                if (originalEmpty) originalEmpty.classList.add('d-none');
            } else {
                if (searchEmpty) searchEmpty.classList.add('d-none');
                if (originalEmpty && document.querySelectorAll('.policy-card-item').length > 0) {
                    originalEmpty.classList.add('d-none');
                } else if (originalEmpty) {
                    originalEmpty.classList.remove('d-none');
                }
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterPolicies);
        }

        filterPills.forEach(function(pill) {
            pill.addEventListener('click', function() {
                filterPills.forEach(function(p) { p.classList.remove('active'); });
                this.classList.add('active');
                activeCategory = this.getAttribute('data-category') || 'all';
                filterPolicies();
            });
        });
    });
</script>
@endsection
