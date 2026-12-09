@extends('layouts.panel', ['active' => 'my_documents'])

@section('page_title', 'My Official Documents')

@section('_head')
@include('settings.partials.styles')

<style>
    .doc-page-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 24px 20px;
    }

    /* Tab Pills Navigation */
    .tab-pill-container {
        display: flex;
        gap: 6px;
        background: #F1F5F9;
        padding: 6px;
        border-radius: 14px;
        width: fit-content;
        border: 1px solid var(--set-border);
    }

    .tab-pill {
        border: none;
        background: transparent;
        color: var(--set-muted);
        font-size: 13px;
        font-weight: 800;
        padding: 8px 18px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
    }

    .tab-pill.active {
        background: #ffffff;
        color: var(--set-primary);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
    }

    /* Premium Search Bar */
    .search-input-wrapper {
        position: relative;
        width: 100%;
    }

    .search-control {
        width: 100%;
        height: 44px;
        border: 1px solid var(--set-border) !important;
        border-radius: 14px !important;
        padding: 0 44px 0 42px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        color: var(--set-text) !important;
        background: #F9FAFB !important;
        outline: none;
        transition: all 0.25s ease;
    }

    .search-control:focus {
        border-color: var(--set-primary) !important;
        background: #fff !important;
        box-shadow: 0 0 0 4px rgba(75, 0, 232, 0.08) !important;
    }

    .search-icon {
        position: absolute;
        left: 15px;
        top: 14px;
        color: var(--set-muted);
        font-size: 15px;
        pointer-events: none;
    }

    .search-clear-btn {
        position: absolute;
        right: 15px;
        top: 12px;
        color: var(--set-muted);
        font-size: 18px;
        cursor: pointer;
        transition: color 0.15s ease;
    }

    .search-clear-btn:hover {
        color: var(--set-text);
    }

    /* Grid Items styling */
    .doc-grid-item {
        background: #ffffff;
        border: 1px solid var(--set-border);
        border-radius: 22px;
        padding: 24px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 4px 15px rgba(16, 24, 40, 0.02);
    }

    .doc-grid-item:hover {
        transform: translateY(-6px);
        box-shadow: var(--set-shadow);
        border-color: var(--set-primary);
    }

    .doc-visual-box {
        width: 52px;
        height: 52px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: #ffffff;
        flex-shrink: 0;
    }

    .bg-gradient-indigo { background: linear-gradient(135deg, var(--set-primary) 0%, var(--set-secondary) 100%); }
    .bg-gradient-emerald { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }
    .bg-gradient-purple { background: linear-gradient(135deg, #8B5CF6 0%, #A78BFA 100%); }
    .bg-gradient-orange { background: linear-gradient(135deg, #F97316 0%, #F59E0B 100%); }

    .doc-title {
        font-size: 15px;
        font-weight: 850;
        color: var(--set-text);
        line-height: 1.4;
        margin-bottom: 6px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        height: 42px;
    }

    .doc-meta-badge {
        font-size: 10px;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 8px;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    .badge-gray { background: #F1F5F9; color: var(--set-muted); }
    .badge-soft-indigo-fill { background: var(--set-soft); color: var(--set-primary); }

    .doc-metadata-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
        padding-top: 12px;
        border-top: 1px dashed var(--set-border);
    }

    .doc-meta-item {
        font-size: 11.5px;
        color: var(--set-muted);
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .doc-meta-item i {
        font-size: 13px;
        color: var(--set-muted);
    }

    .btn-premium-download {
        background: #F8FAFC;
        border: 1px solid var(--set-border);
        color: var(--set-primary);
        font-weight: 800;
        font-size: 13px;
        height: 42px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        flex: 1;
        transition: all 0.2s ease;
    }

    .btn-premium-download:hover {
        background: linear-gradient(135deg, var(--set-primary), var(--set-secondary));
        color: #ffffff;
        border-color: transparent;
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.2);
    }
</style>
@endsection

@section('_content')
@php
    $employeeId = Auth::user()->employee->id ?? 0;
    
    $totalOfficial = \App\Models\HRMS\DocumentGeneration\GeneratedDocument::where('employee_id', $employeeId)
        ->whereIn('status', ['generated', 'sent', 'reviewed'])
        ->count();

    $lettersCount = \App\Models\HRMS\DocumentGeneration\GeneratedDocument::where('employee_id', $employeeId)
        ->whereIn('status', ['generated', 'sent', 'reviewed'])
        ->whereIn('document_type', ['offer_letter', 'appointment_letter', 'internship_certificate', 'internship_offer_letter'])
        ->count();

    $serviceCount = \App\Models\HRMS\DocumentGeneration\GeneratedDocument::where('employee_id', $employeeId)
        ->whereIn('status', ['generated', 'sent', 'reviewed'])
        ->whereIn('document_type', ['experience_letter', 'relieving_letter', 'discontinuing_letter'])
        ->count();

    $otherCount = $totalOfficial - ($lettersCount + $serviceCount);
@endphp

<div class="doc-page-container">
    <!-- Premium Branded Header Banner -->
    <div class="set-header">
        <div>
            <div class="set-kicker"><i class="fas fa-fingerprint"></i> Official Records</div>
            <h2 class="set-title">Your Verified Document Vault</h2>
            <p class="set-subtitle">Access, review, and download official company correspondence, offer letters, appointment agreements, and experience credentials issued directly by {{ branding_name() }}.</p>
        </div>
        <div class="set-glass-badge">
            <small class="d-block font-weight-bold" style="font-size: 9px; text-transform: uppercase; color: rgba(255, 255, 255, 0.75); letter-spacing: 0.05em;">Total Documents</small>
            <span class="font-weight-black fs-4" style="line-height:1.1;">{{ $totalOfficial }}</span>
        </div>
    </div>

    <!-- Live Branded Metrics Widgets -->
    <div class="row">
        <div class="col-md-4">
            <div class="set-card">
                <div class="set-card-body d-flex align-items-center" style="gap: 16px; padding: 20px;">
                    <div class="set-icon-box" style="background: var(--set-soft); color: var(--set-primary); width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-signature fa-lg"></i>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 900; color: var(--set-text); line-height: 1.2;">{{ $lettersCount }}</div>
                        <small style="font-size: 11px; font-weight: 850; text-transform: uppercase; color: var(--set-muted); letter-spacing: 0.05em;">Contracts & Offers</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="set-card">
                <div class="set-card-body d-flex align-items-center" style="gap: 16px; padding: 20px;">
                    <div class="set-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-award fa-lg"></i>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 900; color: var(--set-text); line-height: 1.2;">{{ $serviceCount }}</div>
                        <small style="font-size: 11px; font-weight: 850; text-transform: uppercase; color: var(--set-muted); letter-spacing: 0.05em;">Service & Experience</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="set-card">
                <div class="set-card-body d-flex align-items-center" style="gap: 16px; padding: 20px;">
                    <div class="set-icon-box" style="background: rgba(249, 115, 22, 0.08); color: #EA580C; width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-invoice fa-lg"></i>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 900; color: var(--set-text); line-height: 1.2;">{{ max(0, $otherCount) }}</div>
                        <small style="font-size: 11px; font-weight: 850; text-transform: uppercase; color: var(--set-muted); letter-spacing: 0.05em;">Other Certificates</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic Search Bar -->
    <div class="row align-items-center mb-4">
        <div class="col-12">
            <div class="search-input-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="docSearch" class="search-control" placeholder="Search by title, category, document number...">
                <span class="search-clear-btn" id="clearSearch" style="display: none;"><i class="fas fa-times-circle"></i></span>
            </div>
        </div>
    </div>

    <!-- Official Documents Grid -->
    <style>
        /*
         * From Uiverse.io by Cobp - https://uiverse.io/Cobp/mighty-pig-13
         * MIT License, Copyright (c) Cobp (Fabio Cobb)
         * Adapted for OrboOne HRMS Verified Document Vault
         */
        .sd-folder-grid {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 24px 20px;
            padding-top: 12px;
        }
        @media (max-width: 1199px) {
            .sd-folder-grid { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
        }
        @media (max-width: 879px) {
            .sd-folder-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        }
        @media (max-width: 575px) {
            .sd-folder-grid { grid-template-columns: 1fr !important; }
        }
        .sd-folder-wrap {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 14px;
        }
        .sd-folder-file {
            position: relative;
            width: 100%;
            max-width: 310px;
            height: 185px;
            cursor: pointer;
            transform-origin: bottom;
            perspective: 1500px;
            z-index: 10;
        }
        .sd-work-5 {
            background-color: #3600AD;
            width: 100%;
            height: 100%;
            transform-origin: top;
            border-radius: 18px;
            border-top-left-radius: 0;
            transition: all 0.3s ease;
            position: relative;
        }
        .sd-work-5::after {
            content: "";
            position: absolute;
            bottom: 99%;
            left: 0;
            width: 88px;
            height: 16px;
            background-color: #3600AD;
            border-radius: 16px 16px 0 0;
        }
        .sd-work-5::before {
            content: "";
            position: absolute;
            top: -15px;
            left: 83.5px;
            width: 16px;
            height: 16px;
            background-color: #3600AD;
            clip-path: polygon(0 35%, 0% 100%, 50% 100%);
        }
        .sd-folder-wrap:hover .sd-work-5 {
            box-shadow: 0 20px 40px rgba(75, 0, 232, 0.25);
        }
        .sd-work-4,
        .sd-work-3,
        .sd-work-2 {
            position: absolute;
            inset: 4px;
            border-radius: 16px;
            transform-origin: bottom;
            transition: all 0.3s ease;
            user-select: none;
        }
        .sd-work-4 { background-color: #a1a1aa; }
        .sd-work-3 { background-color: #d4d4d8; }
        .sd-work-2 {
            background-color: #ffffff;
            border: 1px solid #E2E8F0;
            padding: 12px 15px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .sd-sheet-badge {
            align-self: flex-start;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 850;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 3px 9px;
            border-radius: 7px;
            background: #FEE2E2;
            color: #DC2626;
        }
        .sd-sheet-num {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .sd-folder-wrap:hover .sd-work-4 { transform: rotateX(-20deg); }
        .sd-folder-wrap:hover .sd-work-3 { transform: rotateX(-30deg); }
        .sd-folder-wrap:hover .sd-work-2 { transform: rotateX(-38deg); }

        .sd-work-1 {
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
        .sd-work-1::after {
            content: "";
            position: absolute;
            bottom: 99%;
            right: 0;
            width: 170px;
            height: 16px;
            background-color: var(--orb-secondary, #FF5252);
            border-radius: 16px 16px 0 0;
        }
        .sd-work-1::before {
            content: "";
            position: absolute;
            top: -10px;
            right: 166px;
            width: 12px;
            height: 12px;
            background-color: var(--orb-secondary, #FF5252);
            clip-path: polygon(100% 14%, 50% 100%, 100% 100%);
        }
        .sd-folder-wrap:hover .sd-work-1 {
            box-shadow: inset 0 20px 40px rgba(255, 82, 82, 0.55), inset 0 -20px 40px rgba(75, 0, 232, 0.78);
            transform: rotateX(-46deg) translateY(1px);
        }
        .sd-flap-inner {
            display: flex;
            flex-direction: column;
            width: 100%;
            height: 100%;
        }
        .sd-flap-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 8px;
        }
        .sd-type-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 9px;
            font-weight: 850;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 7px;
            background: rgba(255, 255, 255, 0.94);
            color: var(--orb-primary, #4B00E8);
            max-width: 145px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sd-verified-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 9px;
            font-weight: 850;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 7px;
            background: #DCFCE7;
            color: #15803D;
        }
        .sd-title {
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
        .sd-meta-chip {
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
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sd-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin-top: auto;
            padding-top: 8px;
            border-top: 1px solid rgba(255, 255, 255, 0.22);
        }
        .sd-icon-btn {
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
        .sd-icon-btn:hover {
            background: rgba(255, 255, 255, 0.36);
            border-color: rgba(255, 255, 255, 0.65);
            transform: translateY(-1px);
        }
    </style>

    <div class="sd-folder-grid" id="documentsGrid">
        @forelse($documents as $doc)
            @php
                $category = 'other';
                $iconClass = 'fas fa-file-alt';
                $typeName = 'Letter';

                if (in_array($doc->document_type, ['offer_letter', 'appointment_letter', 'internship_offer_letter'])) {
                    $category = 'contract';
                    $iconClass = 'fas fa-file-signature';
                    $typeName = str_replace('_', ' ', ucwords($doc->document_type));
                } elseif (in_array($doc->document_type, ['experience_letter', 'relieving_letter', 'internship_certificate', 'discontinuing_letter'])) {
                    $category = 'service';
                    $iconClass = ($doc->document_type === 'discontinuing_letter') ? 'fas fa-user-times' : 'fas fa-award';
                    $typeName = str_replace('_', ' ', ucwords($doc->document_type));
                } elseif ($doc->document_type === 'salary_certificate') {
                    $category = 'other';
                    $iconClass = 'fas fa-certificate';
                    $typeName = 'Salary Certificate';
                }
            @endphp
            <div class="sd-folder-wrap doc-item-card" data-category="{{ $category }}" data-title="{{ strtolower($doc->document_title) }}" data-number="{{ strtolower($doc->document_number) }}" data-type="{{ strtolower($typeName) }}">
                <div class="sd-folder-file">
                    <div class="sd-work-5"></div>
                    <div class="sd-work-4"></div>
                    <div class="sd-work-3"></div>
                    <div class="sd-work-2">
                        <span class="sd-sheet-badge"><i class="fas fa-file-pdf"></i> Secure PDF</span>
                        <span class="sd-sheet-num">{{ $doc->document_number }}</span>
                    </div>

                    <div class="sd-work-1">
                        <div class="sd-flap-inner">
                            <div class="sd-flap-top">
                                <span class="sd-type-pill"><i class="{{ $iconClass }}"></i> {{ $typeName }}</span>
                                <span class="sd-verified-pill"><i class="fas fa-check-circle"></i> Verified</span>
                            </div>

                            <h5 class="sd-title" title="{{ $doc->document_title }}">{{ $doc->document_title }}</h5>

                            <div class="sd-meta-chip">
                                <i class="far fa-calendar-alt"></i>
                                <span>Issued: {{ $doc->created_at->format('d M, Y') }} &bull; {{ $doc->document_number }}</span>
                            </div>

                            <div class="sd-actions">
                                <a href="{{ route('hrms.document-generation.self.view', $doc->id) }}" target="_blank" class="sd-icon-btn" title="View Document" aria-label="View Document">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('hrms.document-generation.self.download', $doc->id) }}" class="sd-icon-btn" title="Download PDF" aria-label="Download PDF">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5 my-4 bg-white border rounded-20" style="box-shadow: 0 4px 15px rgba(16,24,40,.02);">
                <div class="mx-auto mb-3 text-muted d-flex align-items-center justify-content-center bg-light rounded-circle" style="width: 70px; height: 70px; font-size: 32px; opacity: 0.65;">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h4 class="font-weight-black text-dark mb-2">Your Document Vault is Empty</h4>
                <p class="text-muted max-w-md mx-auto mb-0" style="font-size: 13.5px;">Official corporate documents, offer contracts, or work credentials generated for you by {{ branding_name() }} will be displayed here securely.</p>
            </div>
        @endforelse
    </div>

    <!-- Laravel Pagination Controls -->
    @if($documents->hasPages())
        <div class="mt-4 pt-3 border-top d-flex justify-content-center">
            {{ $documents->links() }}
        </div>
    @endif
</div>
@endsection

@section('_script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('docSearch');
    const clearBtn = document.getElementById('clearSearch');
    const tabs = document.querySelectorAll('.tab-pill');
    const cards = document.querySelectorAll('.doc-item-card');
    let activeFilter = 'all';
    let searchQuery = '';

    // Search and filter logic combined for perfect synchronization
    function filterCards() {
        let visibleCount = 0;
        
        cards.forEach(card => {
            const cardCategory = card.getAttribute('data-category');
            const cardTitle = card.getAttribute('data-title');
            const cardNumber = card.getAttribute('data-number');
            const cardType = card.getAttribute('data-type');
            
            const matchesFilter = (activeFilter === 'all' || cardCategory === activeFilter);
            const matchesSearch = (!searchQuery || 
                                   cardTitle.includes(searchQuery) || 
                                   cardNumber.includes(searchQuery) ||
                                   cardType.includes(searchQuery));
            
            if (matchesFilter && matchesSearch) {
                card.style.display = 'block';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.25s ease';
                    card.style.opacity = '1';
                }, 10);
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Toggle empty search warning if count is 0
        let emptyState = document.getElementById('noResultsWarning');
        if (visibleCount === 0 && cards.length > 0) {
            if (!emptyState) {
                emptyState = document.createElement('div');
                emptyState.id = 'noResultsWarning';
                emptyState.className = 'col-12 text-center py-5 text-muted';
                emptyState.innerHTML = `
                    <div class="fs-1 mb-2"><i class="fas fa-search"></i></div>
                    <h5>No Matching Documents Found</h5>
                    <p class="small">Try refining your search terms or selecting "All Docs".</p>
                `;
                document.getElementById('documentsGrid').appendChild(emptyState);
            }
        } else if (emptyState) {
            emptyState.remove();
        }
    }

    // Input listener for live search
    searchInput.addEventListener('input', function(e) {
        searchQuery = e.target.value.toLowerCase().trim();
        clearBtn.style.display = searchQuery ? 'block' : 'none';
        filterCards();
    });

    // Clear search trigger
    clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        searchQuery = '';
        clearBtn.style.display = 'none';
        searchInput.focus();
        filterCards();
    });

    // Tab switcher filters
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            activeFilter = this.getAttribute('data-filter');
            filterCards();
        });
    });
});
</script>
@endsection
