@extends('layouts.app')

@section('title', 'Terms & Conditions | ' . branding_name())

@section('head')
<style>
    body {
        background-color: #f8fafc !important;
        color: #1e293b;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        line-height: 1.65;
    }

    /* Clean Professional Top Navigation Bar */
    .terms-topbar {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 32px;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .terms-topbar-inner {
        max-width: 1280px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .terms-brand-group {
        display: flex;
        align-items: center;
        gap: 14px;
        text-decoration: none !important;
    }

    .terms-logo {
        height: 38px;
        width: auto;
        max-width: 160px;
        object-fit: contain;
    }

    .brand-vr {
        width: 1px;
        height: 28px;
        background: #cbd5e1;
    }

    .brand-meta {
        display: flex;
        flex-direction: column;
        line-height: 1.25;
    }

    .brand-title {
        font-size: 13.5px;
        font-weight: 750;
        color: #0f172a;
    }

    .brand-sub {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
    }

    .terms-nav-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .user-profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 4px 14px 4px 5px;
        border-radius: 50px;
    }

    .user-avatar-circle {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4b00e8 0%, #7c3aed 100%);
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .user-badge-name {
        font-size: 12.5px;
        font-weight: 700;
        color: #1e293b;
    }

    .btn-top-control {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        text-decoration: none !important;
        transition: all 0.15s ease;
        line-height: 1.3;
    }

    .btn-top-control:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .btn-top-dashboard {
        background: rgba(75, 0, 232, 0.08) !important;
        color: #4b00e8 !important;
        border: 1px solid rgba(75, 0, 232, 0.25) !important;
        font-weight: 700 !important;
    }

    .btn-top-dashboard:hover {
        background: #4b00e8 !important;
        color: #ffffff !important;
        border-color: #4b00e8 !important;
        box-shadow: 0 3px 10px rgba(75, 0, 232, 0.25);
        transform: translateY(-1px);
    }

    .btn-top-dashboard:hover i, .btn-top-dashboard:hover span {
        color: #ffffff !important;
    }

    .btn-top-logout {
        color: #dc2626 !important;
        border-color: #fecaca;
        background: #ffffff;
    }

    .btn-top-logout:hover {
        background: #fee2e2;
        color: #b91c1c !important;
        border-color: #fca5a5;
    }

    /* Paper Container */
    .terms-container {
        max-width: 900px;
        margin: 28px auto 140px auto;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 44px 52px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    }

    @media (max-width: 768px) {
        .terms-topbar {
            padding: 10px 16px;
        }
        .brand-vr, .brand-meta {
            display: none !important;
        }
        .terms-container {
            padding: 20px 16px;
            margin: 16px auto 120px auto;
            border-radius: 0;
            border-left: none;
            border-right: none;
        }
        .terms-fixed-bottom-bar {
            padding: 12px 16px;
        }
        .terms-fixed-bottom-inner {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }
        .terms-fixed-bottom-inner .terms-btn-group,
        .terms-fixed-bottom-inner .btn-accept-main,
        .terms-fixed-bottom-inner .btn-dashboard-main {
            width: 100%;
            justify-content: center;
        }
    }

    /* Document Header inside Paper */
    .terms-header {
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 20px;
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 12px;
    }

    .terms-title {
        font-size: 24px;
        font-weight: 850;
        color: #0f172a;
        margin: 0 0 4px 0;
        letter-spacing: -0.3px;
    }

    .terms-meta {
        font-size: 13px;
        color: #64748b;
    }

    .terms-corp-badge {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 5px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }

    /* Dynamic Policy Body */
    .terms-dynamic-body {
        font-size: 13.5px;
        color: #334155;
        line-height: 1.7;
    }

    .terms-dynamic-body h1,
    .terms-dynamic-body h2,
    .terms-dynamic-body h3,
    .terms-dynamic-body h4 {
        color: #0f172a;
        font-weight: 800;
        letter-spacing: -0.2px;
    }

    .terms-dynamic-body h1 {
        font-size: 20px;
        margin-top: 26px;
        margin-bottom: 12px;
        border-bottom: 1.5px solid #e2e8f0;
        padding-bottom: 8px;
    }

    .terms-dynamic-body h2 {
        font-size: 16px;
        font-weight: 800;
        margin-top: 28px;
        margin-bottom: 10px;
        color: #0f172a;
    }

    .terms-dynamic-body h3 {
        font-size: 14px;
        font-weight: 750;
        margin-top: 14px;
        margin-bottom: 6px;
        color: #1e293b;
    }

    .terms-dynamic-body p {
        margin-bottom: 10px;
        font-size: 13.5px;
        color: #334155;
    }

    .terms-dynamic-body ul,
    .terms-dynamic-body ol {
        padding-left: 22px;
        margin-bottom: 14px;
    }

    .terms-dynamic-body li {
        margin-bottom: 5px;
        font-size: 13.5px;
        color: #334155;
    }

    .terms-dynamic-body hr {
        border: 0;
        border-top: 1px solid #e2e8f0;
        margin: 22px 0;
    }

    .terms-dynamic-body strong {
        color: #0f172a;
        font-weight: 700;
    }

    .terms-dynamic-body blockquote {
        border-left: 3.5px solid #4b00e8;
        background: rgba(75, 0, 232, 0.04);
        padding: 10px 16px;
        border-radius: 0 8px 8px 0;
        margin: 14px 0;
        color: #1e293b;
        font-size: 13px;
    }

    .terms-dynamic-body table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        margin: 14px 0 18px 0;
        border: 1px solid #e2e8f0;
    }

    .terms-dynamic-body th {
        background: #f8fafc;
        color: #0f172a;
        font-weight: 700;
        padding: 9px 12px;
        border: 1px solid #e2e8f0;
        text-align: left;
    }

    .terms-dynamic-body td {
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        color: #334155;
    }

    .terms-sec-title {
        font-size: 16px;
        font-weight: 750;
        color: #0f172a;
        margin-top: 26px;
        margin-bottom: 10px;
    }

    .terms-sec-sub {
        font-size: 13.5px;
        font-weight: 600;
        color: #334155;
        margin-top: 10px;
        margin-bottom: 4px;
    }

    .terms-p {
        font-size: 13.5px;
        color: #334155;
        margin-bottom: 8px;
    }

    .terms-ul {
        margin: 6px 0 12px 20px;
        padding: 0;
        font-size: 13.5px;
        color: #334155;
    }

    .terms-ul li {
        margin-bottom: 4px;
    }

    /* Clean Callouts */
    .terms-callout {
        padding: 12px 16px;
        border-radius: 6px;
        font-size: 13px;
        margin: 12px 0;
        background: #f8fafc;
        border-left: 3.5px solid #64748b;
    }

    .terms-callout-warning {
        background: #fffbeb;
        border-left-color: #f59e0b;
        color: #92400e;
    }

    .terms-callout-danger {
        background: #fef2f2;
        border-left-color: #ef4444;
        color: #991b1b;
    }

    /* Clean Simple Tables */
    .terms-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        margin: 12px 0 16px 0;
        border: 1px solid #e2e8f0;
    }

    .terms-table th {
        background: #f8fafc;
        color: #0f172a;
        font-weight: 700;
        padding: 9px 12px;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        text-align: center;
    }

    .terms-table td {
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        text-align: center;
        color: #334155;
    }

    .terms-table tr:last-child td {
        border-bottom: none;
    }

    .terms-table td:last-child, .terms-table th:last-child {
        border-right: none;
    }

    /* Fixed Bottom Acceptance Bar & Buttons */
    .terms-fixed-bottom-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-top: 1.5px solid #e2e8f0;
        box-shadow: 0 -4px 20px rgba(15, 23, 42, 0.08);
        z-index: 1000;
        padding: 14px 28px;
    }

    .terms-fixed-bottom-inner {
        max-width: 900px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .terms-check-wrap {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0 !important;
    }

    .terms-checkbox-label {
        font-size: 13.5px;
        font-weight: 650;
        color: #1e293b;
        cursor: pointer;
        user-select: none;
        margin: 0 !important;
    }

    .custom-terms-check {
        width: 19px;
        height: 19px;
        cursor: pointer;
        accent-color: #4b00e8;
        border: 1.5px solid #cbd5e1;
        border-radius: 4px;
        margin: 0 !important;
    }

    .terms-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 12px;
    }

    .terms-btn-group > * + * {
        margin-left: 12px !important;
    }

    .btn-accept-main {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: linear-gradient(135deg, #4b00e8 0%, #7c3aed 100%);
        color: #ffffff !important;
        font-size: 13.5px;
        font-weight: 700;
        height: 40px;
        padding: 0 24px;
        border-radius: 8px;
        border: 1.5px solid transparent;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(75, 0, 232, 0.28);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none !important;
        white-space: nowrap;
        line-height: 1;
    }

    .btn-accept-main:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(75, 0, 232, 0.38);
        color: #ffffff !important;
    }

    .btn-accept-main:active {
        transform: translateY(0);
    }

    .btn-dashboard-main {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: #ffffff;
        color: #4b00e8 !important;
        border: 1.5px solid #4b00e8;
        font-size: 13.5px;
        font-weight: 700;
        height: 40px;
        padding: 0 20px;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.2s ease;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(75, 0, 232, 0.08);
        line-height: 1;
    }

    .btn-dashboard-main:hover {
        background: rgba(75, 0, 232, 0.08);
        color: #3b00b8 !important;
        border-color: #3b00b8;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(75, 0, 232, 0.16);
    }

    .btn-dashboard-main:active {
        transform: translateY(0);
    }

    /* Floating Snackbar */
    .terms-snackbar {
        position: fixed;
        bottom: 85px;
        left: 50%;
        transform: translate(-50%, 20px) scale(0.95);
        background: #0f172a;
        color: #ffffff;
        padding: 12px 24px;
        border-radius: 50px;
        box-shadow: 0 12px 30px -5px rgba(15, 23, 42, 0.45), 0 8px 12px -6px rgba(15, 23, 42, 0.25);
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 13.5px;
        font-weight: 600;
        z-index: 2100;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        border: 1px solid rgba(255, 255, 255, 0.18);
        white-space: nowrap;
        max-width: 90vw;
    }

    .terms-snackbar.show {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translate(-50%, 0) scale(1);
    }

    .terms-snackbar-icon {
        width: 26px;
        height: 26px;
        background: #f59e0b;
        color: #ffffff;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        flex-shrink: 0;
        animation: bounceIcon 1.5s infinite;
    }

    @keyframes bounceIcon {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(3px); }
    }

    .terms-check-disabled {
        cursor: not-allowed !important;
        opacity: 0.55 !important;
    }

    @media print {
        .terms-topbar, .terms-fixed-bottom-bar, .terms-acceptance-bar, .btn-print-hide {
            display: none !important;
        }
        body, .terms-container {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            box-shadow: none !important;
            max-width: 100% !important;
        }
    }
</style>
@endsection

@section('content')

{{-- Clean Professional Top Navigation Bar --}}
<header class="terms-topbar btn-print-hide">
    <div class="terms-topbar-inner">
        {{-- Brand / Logo --}}
        <div class="terms-brand-group">
            <img src="{{ branding_logo() }}" 
                 alt="{{ branding_name() }}" 
                 class="terms-logo">
        </div>

        {{-- User Chip & Actions --}}
        <div class="terms-nav-actions">
            @auth
                <div class="user-profile-badge">
                    <div class="user-avatar-circle">
                        {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                    </div>
                    <span class="user-badge-name">{{ Auth::user()->name }}</span>
                </div>

                <a href="{{ route('logout') }}" 
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();" 
                   class="btn-top-control btn-top-logout" 
                   title="Logout">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            @endauth
        </div>
    </div>
</header>

<div class="terms-container">

    {{-- Document Title Header (Dynamic from Database) --}}
    <div class="terms-header">
        <div>
            <h1 class="terms-title">{{ $terms->title ?? 'Terms & Conditions of Employment' }}</h1>
            <div class="terms-meta">
                Orbosis Global Pvt. Ltd.
            </div>
        </div>
    </div>

    {{-- Dynamic Policy Document Body (Editable via Company Settings > Edit Document) --}}
    <div class="terms-dynamic-body mb-4">
        @if(!empty($terms->content))
            {!! \Illuminate\Support\Str::markdown($terms->content) !!}
        @else
            <div class="text-muted py-4">No policy document content available.</div>
        @endif
    </div>

    {{-- End of Document Sentinel for Scroll Detection --}}
    <div id="termsBottomSentinel" style="height: 2px; width: 100%; margin-top: 20px;"></div>

</div>

{{-- Floating Snackbar Notification --}}
<div id="termsSnackbar" class="terms-snackbar btn-print-hide">
    <div class="terms-snackbar-icon">
        <i class="fas fa-arrow-down"></i>
    </div>
    <span id="termsSnackbarMsg">Please scroll down and read all Terms & Conditions before accepting.</span>
</div>

{{-- Fixed Bottom Acceptance Bar --}}
<div class="terms-fixed-bottom-bar btn-print-hide">
    @php
        $isInternPolicy = ($policyType ?? 'full_time') === 'intern';
        $policyAgreementLabel = $isInternPolicy ? 'Internship Agreement & Policy' : 'Terms & Conditions of Employment';
    @endphp
    @if(isset($hasAccepted) && $hasAccepted && $acceptance)
        <div class="terms-fixed-bottom-inner">
            <div class="d-flex align-items-center text-success fw-bold" style="font-size: 13.5px;">
                <i class="fas fa-check-circle fs-5" style="margin-right: 8px;"></i>
                <span>{{ $policyAgreementLabel }} digitally accepted on {{ $acceptance->accepted_at->format('d M, Y \a\t h:i A') }}</span>
            </div>
            <div class="terms-btn-group">
                <a href="{{ route('dashboard') }}" class="btn-accept-main">
                    <i class="fas fa-th-large"></i> Go to Dashboard
                </a>
            </div>
        </div>
    @elseif(isset($isAcceptanceRequired) && $isAcceptanceRequired)
        <form method="POST" action="{{ route('terms.accept') }}" id="formTermsAccept" class="w-100 m-0">
            @csrf
            <div class="terms-fixed-bottom-inner">
                <div class="terms-check-wrap terms-check-disabled" id="termsCheckWrap">
                    <input class="custom-terms-check terms-check-disabled" 
                           type="checkbox" 
                           name="accepted" 
                           value="1" 
                           id="agreeCheck" 
                           disabled
                           required>
                    <label class="terms-checkbox-label terms-check-disabled" for="agreeCheck" id="agreeCheckLabel">
                        I have read, understood, and accept the {{ $policyAgreementLabel }}
                    </label>
                </div>

                <div class="terms-btn-group">
                    <button type="submit" id="btnSubmitAccept" class="btn-accept-main" disabled style="opacity: 0.5; cursor: not-allowed; pointer-events: none;">
                        <i class="fas fa-check-circle"></i> Accept & Continue
                    </button>
                </div>
            </div>
        </form>
    @else
        {{-- Admin Preview Mode --}}
        <div class="terms-fixed-bottom-inner">
            <div class="terms-check-wrap terms-check-disabled" id="termsCheckWrapAdmin">
                <input class="custom-terms-check terms-check-disabled" 
                       type="checkbox" 
                       id="agreeCheckAdmin" 
                       disabled>
                <label class="terms-checkbox-label terms-check-disabled" for="agreeCheckAdmin" id="agreeCheckLabelAdmin">
                    I have read, understood, and accept the {{ $policyAgreementLabel }}
                </label>
            </div>

            <div class="terms-btn-group">
                <a href="{{ route('dashboard') }}" class="btn-dashboard-main">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <a href="{{ route('dashboard') }}" id="btnAdminAccept" class="btn-accept-main" style="opacity: 0.45; pointer-events: none;">
                    <i class="fas fa-check-circle"></i> Accept
                </a>
            </div>
        </div>
    @endif
</div>

@endsection

@section('script')
<script>
    let hasScrolledToBottom = false;
    let snackbarTimer = null;

    const snackbarEl = document.getElementById('termsSnackbar');
    const snackbarMsg = document.getElementById('termsSnackbarMsg');

    function showSnackbar(msg) {
        if (!snackbarEl) return;
        if (msg && snackbarMsg) snackbarMsg.innerText = msg;
        snackbarEl.classList.add('show');
        clearTimeout(snackbarTimer);
        snackbarTimer = setTimeout(function() {
            snackbarEl.classList.remove('show');
        }, 3500);
    }

    const checkEl = document.getElementById('agreeCheck');
    const labelEl = document.getElementById('agreeCheckLabel');
    const wrapEl = document.getElementById('termsCheckWrap');
    const submitBtn = document.getElementById('btnSubmitAccept');
    const formEl = document.getElementById('formTermsAccept');

    const adminCheck = document.getElementById('agreeCheckAdmin');
    const adminLabel = document.getElementById('agreeCheckLabelAdmin');
    const adminWrap = document.getElementById('termsCheckWrapAdmin');
    const adminAcceptBtn = document.getElementById('btnAdminAccept');

    function enableTermsAcceptance() {
        if (hasScrolledToBottom) return;
        hasScrolledToBottom = true;

        // Unlock Employee Acceptance Checkbox
        if (checkEl) {
            checkEl.disabled = false;
            checkEl.classList.remove('terms-check-disabled');
        }
        if (labelEl) labelEl.classList.remove('terms-check-disabled');
        if (wrapEl) wrapEl.classList.remove('terms-check-disabled');

        // Unlock Admin Preview Checkbox
        if (adminCheck) {
            adminCheck.disabled = false;
            adminCheck.classList.remove('terms-check-disabled');
        }
        if (adminLabel) adminLabel.classList.remove('terms-check-disabled');
        if (adminWrap) adminWrap.classList.remove('terms-check-disabled');
    }

    // Intercept clicks before user scrolls to bottom
    function handleWrapClick(e) {
        if (!hasScrolledToBottom) {
            e.preventDefault();
            e.stopPropagation();
            showSnackbar("Please scroll down and read all Terms & Conditions before accepting.");
        }
    }

    if (wrapEl) wrapEl.addEventListener('click', handleWrapClick, true);
    if (adminWrap) adminWrap.addEventListener('click', handleWrapClick, true);

    // Scroll Detection using IntersectionObserver + Scroll Fallback
    const sentinel = document.getElementById('termsBottomSentinel');
    if ('IntersectionObserver' in window && sentinel) {
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    enableTermsAcceptance();
                }
            });
        }, { root: null, threshold: 0.1 });
        observer.observe(sentinel);
    }

    function checkScrollPosition() {
        if (hasScrolledToBottom) return;
        const scrollY = window.scrollY || window.pageYOffset || document.documentElement.scrollTop;
        const windowHeight = window.innerHeight;
        const docHeight = document.documentElement.scrollHeight;
        
        // If within 150px of bottom, unlock
        if (scrollY + windowHeight >= docHeight - 150) {
            enableTermsAcceptance();
        }
    }
    window.addEventListener('scroll', checkScrollPosition, { passive: true });

    // In case the document fits completely on screen without scrolling
    window.addEventListener('load', function() {
        if (document.documentElement.scrollHeight <= window.innerHeight + 100) {
            enableTermsAcceptance();
        }
    });

    // Employee checkbox change listener
    if (checkEl && submitBtn) {
        checkEl.addEventListener('change', function() {
            if (this.checked && hasScrolledToBottom) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
                submitBtn.style.pointerEvents = 'auto';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
                submitBtn.style.pointerEvents = 'none';
            }
        });
    }

    if (formEl && checkEl) {
        formEl.addEventListener('submit', function(e) {
            if (!hasScrolledToBottom) {
                e.preventDefault();
                showSnackbar("Please scroll down and read all Terms & Conditions before accepting.");
                return;
            }
            if (!checkEl.checked) {
                e.preventDefault();
                showSnackbar("Please tick the checkbox to agree to the Terms & Conditions.");
                checkEl.focus();
            }
        });
    }

    // Admin preview checkbox change listener
    if (adminCheck && adminAcceptBtn) {
        adminCheck.addEventListener('change', function() {
            if (this.checked && hasScrolledToBottom) {
                adminAcceptBtn.style.opacity = '1';
                adminAcceptBtn.style.pointerEvents = 'auto';
            } else {
                adminAcceptBtn.style.opacity = '0.45';
                adminAcceptBtn.style.pointerEvents = 'none';
            }
        });
    }
</script>
@endsection
