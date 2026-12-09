@extends('layouts.panel', ['active' => 'attendances'])

@section('page_title', request()->routeIs('hrms.attendance.my') ? 'My Attendance' : 'Attendance Records')

@section('_head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap4.min.css">
<style>
    .select2-container--default .select2-selection--single {
        height: 43px !important;
        border: 1px solid #E4E7EC !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 10px !important;
        background-color: #fff !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 41px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #101828 !important;
        padding-left: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 41px !important;
        right: 8px !important;
    }
    .select2-dropdown {
        border: 1px solid #E4E7EC !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
        font-size: 13px !important;
        font-weight: 550 !important;
        z-index: 9999 !important;
    }
    .select2-search--dropdown .select2-search__field {
        border-radius: 8px !important;
        border: 1px solid #E4E7EC !important;
        padding: 6px 10px !important;
    }

    /* Compact Select2 for Table Length Entries */
    .select2-container--per-page.select2-container--default .select2-selection--single {
        min-height: 38px !important;
        height: 38px !important;
        border: 1px solid var(--orb-border, #E7EAF3) !important;
        border-radius: 10px !important;
        padding: 0 6px !important;
        width: 75px !important;
        background-color: #fff !important;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container--per-page.select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        font-size: 13px !important;
        font-weight: 750 !important;
        color: var(--orb-text, #101828) !important;
        padding-left: 4px !important;
    }
    .select2-container--per-page.select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 6px !important;
    }
    .select2-dropdown-per-page {
        min-width: 75px !important;
        border: 1px solid var(--orb-border, #E7EAF3) !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        z-index: 99999 !important;
    }
    .select2-dropdown-per-page .select2-results__option {
        padding: 6px 10px !important;
        text-align: center !important;
    }
    .select2-dropdown-per-page .select2-results__option--highlighted[aria-selected] {
        background-color: var(--orb-primary, #4B00E8) !important;
        color: #ffffff !important;
    }
</style>
@endsection

@section('_content')
@php
    $isMyAttendance = request()->routeIs('hrms.attendance.my');
@endphp

<style>
    :root {

        --orb-bg: #F6F7FB;
        --orb-card: #FFFFFF;
        --orb-border: #E7EAF3;
        --orb-text: #101828;
        --orb-muted: #667085;
        --orb-soft: #F4F2FF;
        --orb-shadow: 0 14px 35px rgba(16, 24, 40, .07);
    }

    .att-page {
        min-height: calc(100vh - 90px);
        background: var(--orb-bg);
        padding: 12px 14px 28px;
    }

    .att-container {
        max-width: 100% !important;
        width: 100%;
        margin: 0 auto;
    }

    .att-hero {
        background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        border-radius: 30px;
        padding: 30px;
        margin-bottom: 18px;
        box-shadow: 0 18px 45px rgba(75, 0, 232, .20);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        color: #fff;
        position: relative;
        overflow: hidden;
    }

    .att-hero:before {
        content: "";
        position: absolute;
        right: -80px;
        top: -110px;
        width: 360px;
        height: 360px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .12)
    }

    .att-kicker {
        font-size: 12px;
        font-weight: 950;
        letter-spacing: .14em;
        text-transform: uppercase;
        opacity: .9;
        margin-bottom: 10px;
        display: flex;
        gap: 9px;
        align-items: center;
    }

    .att-title {
        font-size: 34px;
        font-weight: 950;
        margin: 0;
        line-height: 1.1;
        color: #fff;
    }

    .att-subtitle {
        font-size: 15px;
        font-weight: 650;
        margin-top: 10px;
        opacity: .92;
        max-width: 850px;
    }

    .att-hero-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }

    .att-btn {
        border: 0;
        border-radius: 14px;
        padding: 13px 18px;
        font-weight: 950;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .att-btn-glass,
    .att-hero-actions .att-btn {
        background: rgba(255, 255, 255, 0.18) !important;
        border: 1px solid rgba(255, 255, 255, 0.38) !important;
        color: #ffffff !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
        border-radius: 999px !important;
        padding: 9px 20px !important;
        font-size: 13.5px !important;
        font-weight: 750 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        text-decoration: none !important;
        white-space: nowrap !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08) !important;
        transition: all 0.2s ease !important;
    }

    .att-btn-glass:hover,
    .att-hero-actions .att-btn:hover {
        background: rgba(255, 255, 255, 0.32) !important;
        border-color: rgba(255, 255, 255, 0.65) !important;
        color: #ffffff !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15) !important;
    }

    .att-btn-glass i,
    .att-hero-actions .att-btn i {
        color: #ffffff !important;
    }


    .att-metric-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .att-metric {
        background: #fff;
        border: 1px solid var(--orb-border);
        border-radius: 18px;
        padding: 14px 14px 10px;
        box-shadow: 0 10px 24px rgba(16, 24, 40, .055);
        position: relative;
        overflow: hidden;
        min-height: 92px;
    }

    .att-metric:after {
        content: "";
        position: absolute;
        right: -22px;
        top: -30px;
        width: 86px;
        height: 86px;
        border-radius: 50%;
        background: var(--metric-soft, #F4F2FF);
    }

    .att-metric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        position: relative;
        z-index: 1;
    }

    .att-metric-icon {
        width: 36px;
        height: 36px;
        border-radius: 13px;
        background: var(--metric-soft, #F4F2FF);
        color: var(--metric-color, var(--orb-primary));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .att-metric-value {
        font-size: 25px;
        font-weight: 950;
        color: #101828;
        line-height: 1;
    }

    .att-metric-label {
        font-size: 11px;
        font-weight: 950;
        color: #475467;
        text-transform: uppercase;
        margin-top: 14px;
        position: relative;
        z-index: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .att-metric-line {
        height: 3px;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--metric-color, var(--orb-primary)), transparent);
        margin-top: 8px;
    }

    .att-card {
        background: #fff;
        border: 1px solid var(--orb-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--orb-shadow);
        width: 100%;
    }

    .att-section-head {
        padding: 16px 20px;
        border-bottom: 1px solid var(--orb-border);
        background: linear-gradient(180deg, #fff, #FAFBFF);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .att-section-title {
        font-size: 18px;
        font-weight: 900;
        color: var(--orb-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .att-section-title i {
        color: var(--orb-primary)
    }

    .att-section-sub {
        font-size: 13px;
        color: var(--orb-muted);
        font-weight: 600;
        margin-top: 4px;
    }

    .att-table-toolbar {
        padding: 10px 18px;
        background: #F8FAFC;
        border-bottom: 1px solid #EAECF0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .att-total-pill {
        border: 1px solid #FAD7AA;
        background: #FFF7ED;
        color: #C2410C;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 850;
        white-space: nowrap;
    }

    .att-filter-panel {
        padding: 12px 18px;
        border-bottom: 1px solid var(--orb-border);
        background: #fff;
    }

    .att-filter-grid {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        flex-wrap: nowrap;
        width: 100%;
    }

    .att-filter-group {
        flex: 1 1 0;
        min-width: 0;
    }

    .att-filter-group.att-filter-employee {
        flex: 1.5 1 145px;
        min-width: 125px;
    }

    .att-filter-group.att-filter-year {
        flex: 0.85 1 85px;
        min-width: 80px;
    }

    .att-filter-group.att-filter-month {
        flex: 1.05 1 105px;
        min-width: 95px;
    }

    .att-filter-group.att-filter-date {
        flex: 1 1 105px;
        min-width: 95px;
    }

    .att-filter-group.custom-date-filter {
        flex: 1 1 100px;
        min-width: 90px;
    }

    .att-filter-group.att-filter-status {
        flex: 0.9 1 90px;
        min-width: 80px;
    }

    .att-filter-group.att-filter-shift {
        flex: 0.9 1 90px;
        min-width: 80px;
    }

    .att-filter-group.att-filter-workmode {
        flex: 0.7 1 70px;
        min-width: 65px;
    }

    .att-filter-group.att-filter-flags {
        flex: 0.95 1 95px;
        min-width: 85px;
    }

    .att-filter-group.att-filter-actions {
        flex: 0 0 auto;
        min-width: auto;
        display: flex;
        align-items: flex-end;
        gap: 6px;
    }

    .att-filter-group label {
        font-size: 9.5px;
        font-weight: 850;
        text-transform: uppercase;
        color: #667085;
        margin-bottom: 5px;
        display: block;
        letter-spacing: .03em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .att-filter-group .form-control {
        height: 38px;
        border-radius: 10px;
        border: 1px solid #E4E7EC;
        font-size: 12.5px;
        font-weight: 650;
        padding: 0 10px;
        box-shadow: none !important;
        background: #fff;
    }

    .att-filter-group .form-control:focus {
        border-color: var(--orb-primary);
        box-shadow: 0 0 0 .15rem rgba(75, 0, 232, .10) !important;
    }

    /* Select2 Single Selection in Filter */
    .att-filter-group .select2-container {
        width: 100% !important;
    }

    .att-filter-group .select2-container .select2-selection--single {
        position: relative !important;
        height: 38px !important;
        border-radius: 10px !important;
        border: 1px solid #E4E7EC !important;
        display: flex !important;
        align-items: center !important;
        background: #fff !important;
    }

    .att-filter-group .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        font-size: 12px !important;
        font-weight: 650 !important;
        color: #1D2939 !important;
        padding-left: 10px !important;
        padding-right: 28px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        order: 1 !important;
        flex: 1 1 auto !important;
    }

    .att-filter-group .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 4px !important;
    }

    .att-filter-group .select2-container--default .select2-selection--single .select2-selection__clear {
        position: absolute !important;
        right: 20px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        float: none !important;
        margin: 0 !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #94A3B8 !important;
        cursor: pointer !important;
        z-index: 2 !important;
        line-height: 1 !important;
        order: 2 !important;
    }

    .att-filter-group .select2-container--default .select2-selection--single .select2-selection__clear:hover {
        color: #EF4444 !important;
    }

    .att-table-wrap {
        padding: 0 !important;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #CBD5E1 #F1F5F9;
    }

    .att-table-wrap::-webkit-scrollbar {
        height: 6px;
    }

    .att-table-wrap::-webkit-scrollbar-track {
        background: #F1F5F9;
        border-radius: 999px;
    }

    .att-table-wrap::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 999px;
    }

    .att-table-wrap::-webkit-scrollbar-thumb:hover {
        background: #94A3B8;
    }

    .att-table {
        width: 100% !important;
        min-width: 1040px;
        border-collapse: separate !important;
        border-spacing: 0;
        margin: 0 !important;
    }

    .att-table thead th {
        background: #F8FAFC !important;
        color: #475467 !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 11px 8px !important;
        border-top: none !important;
        border-bottom: 1px solid #EAECF0 !important;
        white-space: nowrap;
        vertical-align: middle !important;
    }

    .att-table tbody td {
        background: #fff;
        border-bottom: 1px solid #F2F4F7 !important;
        padding: 9px 8px !important;
        vertical-align: middle !important;
        white-space: nowrap;
        font-size: 12.5px;
    }

    .att-table tbody tr:hover td {
        background: #FCFAFF !important;
    }

    .att-emp {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0
    }

    .att-avatar {
        width: 40px;
        height: 40px;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--orb-soft), #fff);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 950;
        color: var(--orb-primary);
        border: 1px solid rgba(75, 0, 232, .08);
        flex-shrink: 0;
        position: relative !important;
        overflow: hidden !important;
    }

    .att-avatar-img {
        width: 40px !important;
        height: 40px !important;
        border-radius: 14px !important;
        object-fit: cover !important;
        display: block !important;
        border: 1px solid rgba(75, 0, 232, 0.1) !important;
        flex-shrink: 0 !important;
    }

    .att-emp-name {
        font-size: 13px;
        font-weight: 900;
        color: var(--orb-text);
        max-width: 160px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .att-emp-code {
        font-size: 11px;
        color: var(--orb-muted);
        margin-top: 2px;
        max-width: 160px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .att-badge,
    .mode-badge,
    .flag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        font-weight: 950;
        text-transform: uppercase
    }

    .att-badge,
    .mode-badge {
        padding: 6px 10px;
        font-size: 10px
    }

    .flag {
        padding: 4px 8px;
        font-size: 9px;
        margin: 2px 3px 2px 0
    }

    .badge-present {
        background: #DCFCE7;
        color: #166534
    }

    .badge-absent,
    .badge-lwp {
        background: #FEE2E2;
        color: #991B1B
    }

    .badge-half_day {
        background: #FEF3C7;
        color: #92400E
    }

    .badge-leave {
        background: #DBEAFE;
        color: #1E40AF
    }

    .badge-week_off {
        background: #F1F5F9;
        color: #475569
    }

    .badge-holiday {
        background: #EDE9FE;
        color: #5B21B6
    }

    .badge-punch_blocked {
        background: #FFE4E6;
        color: #BE123C
    }

    .badge-missed_punch {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .badge-default {
        background: #F1F5F9;
        color: #475569
    }

    .mode-wfo {
        background: #EEF2FF;
        color: #3730A3
    }

    .mode-wfh {
        background: #ECFEFF;
        color: #155E75
    }

    .mode-default {
        background: #F1F5F9;
        color: #475569
    }

    .flag-late {
        background: #FFF7ED;
        color: #C2410C
    }

    .flag-early,
    .flag-blocked {
        background: #FEF2F2;
        color: #B42318
    }

    .flag-missed {
        background: #FEF3C7;
        color: #92400E
    }

    .flag-clear {
        background: #F1F5F9;
        color: #475569
    }

    .att-task {
        max-width: 205px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: var(--orb-muted);
        font-size: 12px;
        font-weight: 650
    }

    .att-action-wrap {
        display: flex;
        justify-content: flex-end
    }

    .action-dot {
        width: 35px;
        height: 35px;
        border-radius: 12px;
        border: 1px solid var(--orb-border);
        background: #fff;
        color: #475467;
        display: flex;
        align-items: center;
        justify-content: center
    }

    .action-dot:hover {
        background: var(--orb-soft);
        color: var(--orb-primary)
    }

    .dropdown-menu.att-action-menu {
        border: 1px solid #EAECF0;
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(16, 24, 40, 0.1), 0 8px 10px -6px rgba(16, 24, 40, 0.06);
        padding: 6px;
        min-width: 175px;
        background: #ffffff;
    }

    .att-action-menu .dropdown-item {
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 13px;
        font-weight: 600;
        color: #344054;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.15s ease;
    }

    .att-action-menu .dropdown-item i {
        font-size: 13px;
        width: 16px;
        text-align: center;
        flex-shrink: 0;
    }

    .att-action-menu .dropdown-item:hover {
        background: #F4F3FF;
        color: var(--orb-primary, #4B00E8);
    }

    .att-action-menu .dropdown-item.disabled,
    .att-action-menu .dropdown-item:disabled {
        color: #98A2B3 !important;
        background: transparent !important;
        cursor: not-allowed;
        opacity: 0.6;
    }

    /* Premium unified Datatables styles */
    .leave-dt-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 24px;
        border-top: 1px solid #E7EAF3;
        border-bottom: 1px solid #E7EAF3;
        background: #fff;
    }

    .leave-dt-left {
        display: flex;
        align-items: center;
    }

    .leave-dt-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dt-buttons {
        display: flex !important;
        gap: 8px;
    }

    .leave-export-btn {
        height: 38px !important;
        border-radius: 12px !important;
        padding: 8px 16px !important;
        font-size: 13px !important;
        font-weight: 800 !important;
        color: #344054 !important;
        background: #fff !important;
        border: 1px solid #E7EAF3 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        box-shadow: 0 1px 2px rgba(16,24,40,0.05) !important;
        transition: all 0.2s ease !important;
        margin-bottom: 0 !important;
    }

    .leave-export-btn:hover {
        background: #F9F5FF !important;
        color: var(--orb-primary) !important;
        border-color: #D9CCFF !important;
    }

    .dataTables_length select {
        border-radius: 10px !important;
        padding: 4px 22px 4px 8px !important;
        height: 38px !important;
        border: 1px solid #E7EAF3 !important;
    }

    .leave-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 24px;
        background: #fff;
        border-top: 1px solid #E7EAF3;
    }

    .dataTables_scroll {
        border: 1px solid #EEF2F6;
        border-radius: 18px;
        overflow: hidden;
        margin: 16px 24px;
    }

    .dataTables_scrollHead {
        background: #F8FAFC
    }

    .dataTables_scrollBody {
        overflow-x: auto !important;
        overflow-y: hidden !important;
        border-bottom: 0 !important
    }

    .dataTables_scrollBody::-webkit-scrollbar {
        height: 10px
    }

    .dataTables_scrollBody::-webkit-scrollbar-thumb {
        background: #D0D5DD;
        border-radius: 20px
    }

    .dataTables_info {
        font-size: 12px;
        color: var(--orb-muted);
        font-weight: 700
    }

    .page-link {
        border-radius: 10px !important;
        margin: 0 2px;
        border-color: var(--orb-border);
        color: var(--orb-primary);
        font-weight: 800
    }

    .page-item.active .page-link {
        background: var(--orb-primary) !important;
        border-color: var(--orb-primary) !important;
        color: #fff !important
    }

    @media(max-width:1300px) {
        .att-metric-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .att-filter-panel {
            overflow-x: auto;
        }

        .att-filter-grid {
            flex-wrap: nowrap;
            min-width: 960px;
        }
    }

    @media(max-width:992px) {
        .leave-dt-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }
        .leave-dt-right {
            justify-content: flex-end;
        }
    }

    @media(max-width:768px) {
        .att-page {
            padding: 12px 8px 25px
        }

        .att-hero {
            flex-direction: column;
            align-items: flex-start;
            padding: 22px;
            border-radius: 24px
        }

        .att-title {
            font-size: 25px
        }

        .att-hero-actions {
            width: 100%
        }

        .att-btn {
            width: 100%
        }

        .att-metric-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .att-section-head {
            flex-direction: column;
            gap: 12px;
        }

        .att-head-badges {
            justify-content: flex-start
        }

        .att-filter-panel {
            overflow-x: visible;
            padding: 14px 16px;
        }

        .att-filter-grid {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            align-items: end !important;
            min-width: 0 !important;
            gap: 12px !important;
        }

        .att-filter-group,
        .att-filter-group[class*="att-filter-"] {
            flex: none !important;
            width: 100% !important;
            min-width: 0 !important;
        }

        .att-filter-group.att-filter-actions {
            grid-column: 1 / -1 !important;
            width: 100% !important;
            display: flex !important;
            gap: 8px !important;
        }

        .att-filter-group.att-filter-actions button[type="submit"] {
            flex: 1 !important;
        }

        .att-filter-group.att-filter-actions a {
            flex: 0 0 42px !important;
            width: 42px !important;
        }
    }

    @media(max-width:575px) {
        .att-filter-grid {
            grid-template-columns: 1fr !important;
            gap: 10px !important;
        }
    }

    /* Smooth AJAX Loading & Skeleton Shimmer */
    .att-stats-loading {
        opacity: 0.55;
        transition: opacity 0.2s ease;
        pointer-events: none;
    }

    .att-table-section {
        position: relative;
        min-height: 220px;
    }

    .att-loading-overlay {
        position: absolute;
        inset: 0;
        z-index: 30;
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(2px);
        border-radius: 16px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .att-loading-pill {
        position: sticky;
        top: 84px;
        z-index: 35;
        align-self: center;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid #E4E7EC;
        box-shadow: 0 8px 20px rgba(16, 24, 40, 0.08);
        font-size: 13px;
        font-weight: 700;
        color: var(--orb-primary, #4B00E8);
        margin-bottom: 4px;
    }

    .att-skeleton-row {
        display: grid;
        grid-template-columns: 0.5fr 1.8fr 1fr 0.8fr 1.2fr 0.9fr 0.9fr 1fr 1fr;
        gap: 12px;
        padding: 10px 8px;
        border-bottom: 1px solid #F2F4F7;
    }

    .att-skeleton-bar {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #F2F4F7 25%, #E4E7EC 50%, #F2F4F7 75%);
        background-size: 200% 100%;
        animation: attShimmer 1.25s infinite linear;
    }

    @keyframes attShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
</style>

<div class="att-page">
    <div class="att-container">

        <div class="att-hero">
            <div>
                <div class="att-kicker">
                    <i class="fas fa-calendar-check"></i>
                    {{ $isMyAttendance ? 'EMPLOYEE • ATTENDANCE' : 'HRMS • ATTENDANCE' }}
                </div>
                <h3 class="att-title">{{ $isMyAttendance ? 'My Attendance' : 'Attendance Records' }}</h3>
                <div class="att-subtitle">
                    {{ $isMyAttendance 
                        ? 'Track your daily punches, working hours, late marks, missed punches, and monthly attendance summary.'
                        : 'Overall employee attendance records with filters, shift timing, work duration, flags and export options.' }}
                </div>
            </div>
            @if(!$isMyAttendance)
            <div class="att-hero-actions">
                {{-- <a href="{{ route('attendances.index') }}" class="att-btn att-btn-glass">
                    <i class="fas fa-chart-line"></i> Attendance Dashboard
                </a> --}}
            </div>
            @endif
        </div>

        <div id="attStatsContainer">
            @include('hrms.attendance.records._stats')
        </div>

        @if(session('status'))
        <div class="alert alert-success" style="border-radius:16px;font-weight:800;">{{ session('status') }}</div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger" style="border-radius:16px;font-weight:800;">{{ session('error') }}</div>
        @endif

        <div class="att-card">
            <div class="att-section-head">
                @if($isMyAttendance)
                <div class="d-flex align-items-center gap-3">
                    <div style="width:40px; height:40px; border-radius:50%; background:#F4F2FF; color:var(--orb-primary); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fas fa-table"></i>
                    </div>
                    <div>
                        <h5 class="att-section-title" style="margin:0; font-size:18px;">My Attendance History</h5>
                        <div class="att-section-sub" style="margin-top:4px;">Review your attendance logs, punch timings, working hours, and status.</div>
                    </div>
                </div>
                @else
                <div class="d-flex align-items-center gap-3">
                    <div style="width:40px; height:40px; border-radius:50%; background:#F4F2FF; color:var(--orb-primary); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fas fa-fingerprint"></i>
                    </div>
                    <div>
                        <h5 class="att-section-title" style="margin:0; font-size:18px;">Employee Attendance Records</h5>
                        <div class="att-section-sub" style="margin-top:4px;">Filter by employee to inspect their attendance history, timings, and status.</div>
                    </div>
                </div>
                @endif
            </div>

            <div class="att-filter-panel">
                <form method="GET" action="{{ $isMyAttendance ? route('hrms.attendance.my') : route('attendances.record') }}" id="dailyAttendanceFilterForm">
                    <div class="att-filter-grid">

                        @if(!$isMyAttendance)
                        <div class="att-filter-group att-filter-employee">
                            <label><i class="fas fa-user text-primary mr-1"></i> Employee</label>
                            <select name="employee_id" class="form-control select2-searchable" id="employeeSelect" data-allow-clear="false">
                                <option value="all" {{ ((string)($selectedEmployeeId ?? request('employee_id')) === 'all') ? 'selected' : '' }}>All Employees</option>
                                @foreach($employees as $emp)
                                @php 
                                    $empId = optional($emp->employee)->id ?? $emp->id; 
                                    $empName = $emp->name ?? optional($emp->user)->name ?? 'Employee';
                                    $empCode = optional($emp->employee)->employee_code ?? $emp->employee_code ?? '';
                                    $isExitedEmp = $emp->employee && ! (bool) ($emp->employee->is_active ?? true);
                                @endphp
                                <option value="{{ $empId }}" {{ ((string)($selectedEmployeeId ?? request('employee_id')) === (string)$empId) ? 'selected' : '' }}>
                                    {{ $empName }}{{ $empCode ? " ({$empCode})" : '' }}{{ $isExitedEmp ? ' [Exited]' : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        @php
                            $hasRangeParam = request()->filled('from_date') || request()->filled('to_date') || request()->filled('from') || request()->filled('to');
                            $hasSingleDate = request()->filled('date');
                            $isCustomRange = ($hasRangeParam && !$hasSingleDate) || request('month') === 'custom';

                            $currentYearVal = (int) \Carbon\Carbon::now()->format('Y');
                            $activeYear = ($selectedYear && $selectedYear !== 'all') ? $selectedYear : request('year', $currentYearVal);

                            $currentMonthVal = (int) \Carbon\Carbon::now()->format('m');
                            $activeMonth = $isCustomRange ? 'custom' : (($selectedMonth && $selectedMonth !== 'all') ? $selectedMonth : request('month', $currentMonthVal));
                        @endphp

                        {{-- SEPARATE YEAR DROPDOWN --}}
                        <div class="att-filter-group att-filter-year">
                            <label><i class="fas fa-calendar text-primary mr-1"></i> Year</label>
                            <select name="year" class="form-control select2-searchable" id="yearSelect" data-allow-clear="false">
                                @foreach(($availableYears ?? get_filter_years(0, 1)) as $y)
                                    <option value="{{ $y }}" {{ ((string)$activeYear === (string)$y) ? 'selected' : '' }}>
                                        {{ $y }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- SEPARATE MONTH DROPDOWN --}}
                        <div class="att-filter-group att-filter-month">
                            <label><i class="fas fa-calendar-alt text-primary mr-1"></i> Month</label>
                            <select name="month" class="form-control select2-searchable" id="monthSelect" data-allow-clear="false">
                                <option value="custom" {{ ($activeMonth === 'custom' || request('month') === 'custom') ? 'selected' : '' }}>Custom Date Range</option>
                                @foreach(get_filter_months(false) as $num => $fullMonthName)
                                    <option value="{{ $num }}" {{ ($activeMonth !== 'custom' && (string)(int)$activeMonth === (string)(int)$num) ? 'selected' : '' }}>
                                        {{ $fullMonthName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="att-filter-group att-filter-date {{ $isCustomRange ? 'd-none' : '' }}">
                            <label><i class="fas fa-calendar-day text-primary mr-1"></i> Date</label>
                            <x-form.date-picker name="date" id="record_date" :value="request('date')" placeholder="dd-mm-yyyy" class="form-control" />
                        </div>

                        <div class="att-filter-group custom-date-filter {{ $isCustomRange ? '' : 'd-none' }}">
                            <label>From Date</label>
                            <x-form.date-picker name="from_date" id="record_from_date" :value="request('from_date')" placeholder="dd-mm-yyyy" class="form-control" />
                        </div>

                        <div class="att-filter-group custom-date-filter {{ $isCustomRange ? '' : 'd-none' }}">
                            <label>To Date</label>
                            <x-form.date-picker name="to_date" id="record_to_date" :value="request('to_date')" placeholder="dd-mm-yyyy" class="form-control" />
                        </div>

                        <div class="att-filter-group att-filter-status">
                            <label>Status</label>
                            <select name="attendance_type_id" class="form-control select2-searchable" data-allow-clear="false">
                                <option value="">All Status</option>
                                @foreach($attendanceTypes as $type)
                                <option value="{{ $type->id }}" {{ request('attendance_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="att-filter-group att-filter-shift">
                            <label>Shift</label>
                            <select name="attendance_time_id" class="form-control select2-searchable" data-allow-clear="false">
                                <option value="">All Shifts</option>
                                @foreach($attendanceTimes ?? [] as $shift)
                                <option value="{{ $shift->id }}" {{ request('attendance_time_id') == $shift->id ? 'selected' : '' }}>
                                    {{ $shift->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="att-filter-group att-filter-workmode">
                            <label>Work Mode</label>
                            <select name="work_mode" class="form-control select2-searchable" data-allow-clear="false">
                                <option value="">All</option>
                                <option value="wfo" {{ request('work_mode') == 'wfo' ? 'selected' : '' }}>WFO</option>
                                <option value="wfh" {{ request('work_mode') == 'wfh' ? 'selected' : '' }}>WFH</option>
                            </select>
                        </div>

                        <div class="att-filter-group att-filter-flags">
                            <label>Flags</label>
                            <select name="flag" class="form-control select2-searchable" data-allow-clear="false">
                                <option value="">All Records</option>
                                <option value="late" {{ request('flag') == 'late' ? 'selected' : '' }}>Late</option>
                                <option value="early_out" {{ request('flag') == 'early_out' ? 'selected' : '' }}>Early Logout</option>
                                <option value="blocked" {{ request('flag') == 'blocked' ? 'selected' : '' }}>Punch Blocked</option>
                                <option value="missed_punch" {{ request('flag') == 'missed_punch' ? 'selected' : '' }}>Missed Punch</option>
                                <option value="clear" {{ request('flag') == 'clear' ? 'selected' : '' }}>Clear</option>
                            </select>
                        </div>

                        <div class="att-filter-group att-filter-actions">
                            <button type="submit" id="attSearchBtn" class="btn text-white font-weight-bold shadow-sm" style="height:38px; padding: 0 14px; border-radius:10px; background:linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%); border:none; display:inline-flex; align-items:center; justify-content:center; gap:5px; font-size:12px; white-space:nowrap;">
                                <i class="fas fa-search"></i> <span>Search</span>
                            </button>
                            <a href="{{ $isMyAttendance ? route('hrms.attendance.my') : route('attendances.record') }}" id="resetAttendanceFiltersBtn" class="btn btn-light" style="height:38px; width:38px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-weight:750; border:1px solid #E4E7EC; background:#fff; color:#344054; flex-shrink:0;" title="Reset Filters">
                                <i class="fas fa-undo"></i>
                            </a>
                        </div>

                    </div>
                </form>
            </div>

            <!-- Table Action Toolbar with Show Entries & Export Tools -->
            <div class="orb-table-tools-bar eo-toolbar">
                <div class="orb-table-length-box eo-toolbar-left">
                    <div class="dataTables_length d-flex align-items-center">
                        <label class="eo-entries-label mb-0 d-flex align-items-center font-weight-bold text-muted" style="font-size: 13px; gap: 8px;">
                            <span>Show</span>
                            <select id="recordsPerPageSelect" name="per_page" class="table-per-page-select orb-per-page-select" style="width: 75px;">
                                @foreach([10, 25, 50, 100, 250] as $size)
                                    <option value="{{ $size }}" {{ (int) request('per_page', 50) === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                            <span>entries</span>
                        </label>
                    </div>
                </div>
                <div class="orb-table-export-buttons eo-toolbar-right">
                    @if(!$isMyAttendance)
                    @php
                        $exportParams = request()->query();
                        if (!isset($exportParams['month_year']) && !isset($exportParams['date']) && !isset($exportParams['from_date']) && !isset($exportParams['month'])) {
                            if (!empty($selectedMonthYear)) {
                                $exportParams['month_year'] = $selectedMonthYear;
                            }
                        }
                        if (!isset($exportParams['employee_id']) && !empty($selectedEmployeeId)) {
                            $exportParams['employee_id'] = $selectedEmployeeId;
                        }
                    @endphp
                    <x-ui.export-buttons 
                        :csvUrl="route('attendances.export-excel', $exportParams)" 
                        :excelUrl="route('attendances.export-excel', $exportParams)" 
                        :pdfUrl="route('attendances.export-pdf', $exportParams)" 
                        :printUrl="route('attendances.print', $exportParams)" 
                    />
                    @endif
                </div>
            </div>

            <div id="attTableSection" class="att-table-section">
                <div id="attLoadingOverlay" class="att-loading-overlay d-none" aria-hidden="true">
                    <div class="att-loading-pill">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Loading attendance records...</span>
                    </div>
                    @for($sk = 0; $sk < 6; $sk++)
                    <div class="att-skeleton-row">
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                        <div class="att-skeleton-bar"></div>
                    </div>
                    @endfor
                </div>

                <div id="attTableContainer">
                    @include('hrms.attendance.records._table')
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Shared Premium Modal -->
@include('hrms.attendance.partials.work-report-modal')
@endsection

@section('_script')
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap4.min.js"></script>

<script>
    $(function() {
        if (typeof initSearchableSelects === 'function') {
            initSearchableSelects();
        }

        if (typeof $.fn.select2 !== 'undefined') {
            $('#recordsPerPageSelect').select2({
                minimumResultsForSearch: Infinity,
                width: '75px',
                dropdownCssClass: 'select2-dropdown-per-page',
                containerCssClass: 'select2-container--per-page'
            });
        }

        const form = document.getElementById('dailyAttendanceFilterForm');
        const searchBtn = document.getElementById('attSearchBtn');
        const resetBtn = document.getElementById('resetAttendanceFiltersBtn');
        const statsContainer = document.getElementById('attStatsContainer');
        const tableContainer = document.getElementById('attTableContainer');
        const loadingOverlay = document.getElementById('attLoadingOverlay');

        const dateInput = document.querySelector('input[name="date"]');
        const fromDateInput = document.querySelector('input[name="from_date"]');
        const toDateInput = document.querySelector('input[name="to_date"]');
        const monthSelect = document.getElementById('monthSelect') || document.getElementById('monthYearSelect');
        const customDateFilters = document.querySelectorAll('.custom-date-filter');
        const dateFilterGroup = document.querySelector('.att-filter-date');

        let activeController = null;

        $('#yearSelect, #monthSelect').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
            $(this).select2({
                allowClear: false,
                width: '100%',
                minimumResultsForSearch: 7
            });
        });

        function toggleCustomDateFilters(show) {
            customDateFilters.forEach(function(el) {
                el.classList.toggle('d-none', !show);
            });
            if (dateFilterGroup) {
                dateFilterGroup.classList.toggle('d-none', show);
            }
        }

        if (monthSelect) {
            $(monthSelect).on('change', function() {
                const val = $(this).val();
                if (val === 'custom') {
                    toggleCustomDateFilters(true);
                    if (dateInput) dateInput.value = '';
                } else {
                    toggleCustomDateFilters(false);
                    if (fromDateInput) fromDateInput.value = '';
                    if (toDateInput) toDateInput.value = '';
                }
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', function() {
                if (this.value) {
                    if (fromDateInput) fromDateInput.value = '';
                    if (toDateInput) toDateInput.value = '';
                }
            });
        }

        if (fromDateInput) {
            fromDateInput.addEventListener('change', function() {
                if (this.value && dateInput) dateInput.value = '';
            });
        }

        if (toDateInput) {
            toDateInput.addEventListener('change', function() {
                if (this.value && dateInput) dateInput.value = '';
            });
        }

        function initAttendanceDataTable() {
            const $table = $('#dailyAttendanceDataTable');
            if (!$table.length) return;

            if ($.fn.DataTable.isDataTable('#dailyAttendanceDataTable')) {
                $table.DataTable().destroy();
            }

            const currentPerPage = $('#recordsPerPageSelect').val() || "{{ request('per_page', '50') }}";

            $table.DataTable({
                destroy: true,
                pageLength: currentPerPage === 'all' || currentPerPage === '-1' ? -1 : parseInt(currentPerPage, 10) || 50,
                ordering: true,
                order: [],
                responsive: false,
                autoWidth: false,
                scrollX: true,
                scrollCollapse: true,
                paging: false,
                info: false,
                searching: false,
                deferRender: true,
                dom: 'rt',
                language: {
                    emptyTable: 'No attendance records found.'
                }
            });

            requestAnimationFrame(function() {
                if ($.fn.DataTable.isDataTable('#dailyAttendanceDataTable')) {
                    $('#dailyAttendanceDataTable').DataTable().columns.adjust();
                }
            });
        }

        function syncExportLinks() {
            if (!form) return;
            const formData = $(form).serializeArray();
            $('.orb-table-export-buttons a').each(function() {
                const href = $(this).attr('href');
                if (!href || href === '#' || href.startsWith('javascript:')) return;
                const url = new URL(href, window.location.origin);
                formData.forEach(function(item) {
                    if (item.value && item.value !== 'all' && item.value !== '') {
                        url.searchParams.set(item.name, item.value);
                    } else {
                        url.searchParams.delete(item.name);
                    }
                });
                $(this).attr('href', url.toString());
            });
        }

        function setLoadingState(isLoading) {
            if (loadingOverlay) {
                loadingOverlay.classList.toggle('d-none', !isLoading);
            }
            if (statsContainer) {
                statsContainer.classList.toggle('att-stats-loading', isLoading);
            }
            if (searchBtn) {
                searchBtn.disabled = isLoading;
                const icon = searchBtn.querySelector('i');
                const label = searchBtn.querySelector('span');
                if (icon) {
                    icon.className = isLoading ? 'fas fa-spinner fa-spin' : 'fas fa-search';
                }
                if (label) {
                    label.textContent = isLoading ? 'Loading...' : 'Search';
                }
            }
        }

        async function loadAttendanceRecords(targetUrl, pushHistory = true) {
            if (!tableContainer) {
                window.location.href = targetUrl;
                return;
            }

            if (activeController) {
                activeController.abort();
            }
            const controller = new AbortController();
            activeController = controller;

            setLoadingState(true);

            try {
                const response = await fetch(targetUrl, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('Request failed with status ' + response.status);
                }

                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    window.location.href = targetUrl;
                    return;
                }

                const data = await response.json();
                if (activeController !== controller) return;

                if (typeof data.stats_html === 'string' && statsContainer) {
                    statsContainer.innerHTML = data.stats_html;
                }
                if (Array.isArray(data.employees)) {
                    const empSelect = document.getElementById('employeeSelect');
                    if (empSelect) {
                        const prevVal = empSelect.value || 'all';
                        empSelect.innerHTML = '<option value="all">All Employees</option>';
                        let hasPrev = prevVal === 'all';
                        data.employees.forEach(function(item) {
                            const opt = document.createElement('option');
                            opt.value = item.id;
                            opt.textContent = item.label;
                            if (String(item.id) === String(prevVal)) {
                                opt.selected = true;
                                hasPrev = true;
                            }
                            empSelect.appendChild(opt);
                        });
                        empSelect.value = hasPrev ? prevVal : 'all';
                        if (window.jQuery && jQuery.fn.select2) {
                            jQuery(empSelect).trigger('change.select2');
                        }
                    }
                }
                if (typeof data.table_html === 'string') {
                    // Close any open modals before replacing DOM
                    $('.modal.show').modal('hide');
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');

                    tableContainer.innerHTML = data.table_html;
                    initAttendanceDataTable();
                }

                if (pushHistory && window.history && typeof window.history.pushState === 'function') {
                    window.history.pushState({ url: targetUrl }, '', targetUrl);
                }

                syncExportLinks();
            } catch (err) {
                if (err.name === 'AbortError') return;
                window.location.href = targetUrl;
                return;
            } finally {
                if (activeController === controller) {
                    setLoadingState(false);
                }
            }
        }

        function buildFilterUrl(resetPage = true) {
            const url = new URL(form ? form.action : window.location.pathname, window.location.origin);
            if (form) {
                const params = new URLSearchParams(new FormData(form));
                params.forEach(function(val, key) {
                    if (val !== '') {
                        url.searchParams.set(key, val);
                    }
                });
            }
            const perPageVal = $('#recordsPerPageSelect').val();
            if (perPageVal) {
                url.searchParams.set('per_page', perPageVal === '-1' ? 'all' : perPageVal);
            }
            if (resetPage) {
                url.searchParams.delete('page');
            }
            return url.toString();
        }

        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                loadAttendanceRecords(buildFilterUrl(true), true);
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const baseHref = this.getAttribute('href');
                if (form) {
                    form.reset();
                    $(form).find('select').each(function() {
                        const firstOpt = $(this).find('option:first').val();
                        if ($(this).attr('id') === 'yearSelect') {
                            $(this).val('{{ (int) \Carbon\Carbon::now()->format("Y") }}').trigger('change.select2');
                        } else if ($(this).attr('id') === 'monthSelect') {
                            $(this).val('{{ (int) \Carbon\Carbon::now()->format("m") }}').trigger('change.select2');
                            toggleCustomDateFilters(false);
                        } else {
                            $(this).val(firstOpt).trigger('change.select2');
                        }
                    });
                }
                loadAttendanceRecords(baseHref, true);
            });
        }

        $('#recordsPerPageSelect').on('change', function() {
            let val = $(this).val();
            let url = new URL(window.location.href);
            if (val === '-1') val = 'all';
            url.searchParams.set('per_page', val);
            url.searchParams.delete('page');
            loadAttendanceRecords(url.toString(), true);
        });

        $(document).on('click', '#attTableContainer .pagination a', function(e) {
            const href = $(this).attr('href');
            if (!href || href === '#') return;
            e.preventDefault();
            loadAttendanceRecords(href, true);
            const cardTop = document.querySelector('.att-card');
            if (cardTop) {
                cardTop.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        window.addEventListener('popstate', function() {
            loadAttendanceRecords(window.location.href, false);
        });

        $('.orb-table-export-buttons a').on('click', function() {
            syncExportLinks();
        });

        initAttendanceDataTable();
    });
</script>
@endsection
