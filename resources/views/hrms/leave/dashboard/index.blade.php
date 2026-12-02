@extends('layouts.panel', ['active' => 'leave_management'])

@section('page_title', 'Leave Management Dashboard')

@section('_head')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap4.min.css">
<style>
:root {
    --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
    --orb-secondary: {{ $branding['secondary_color'] ?? '#8600EE' }};
    --orb-primary-hover: {{ $branding['primary_color'] ?? '#4B00E8' }};
    --orb-bg: #F8FAFC;
    --orb-border: #E2E8F0;
    --orb-text: #0F172A;
    --orb-muted: #64748B;
    --orb-soft: rgba(75, 0, 232, 0.08);
}

body {
    background: var(--orb-bg) !important;
    overflow-x: hidden !important;
}

.ld-page {
    padding: 24px 24px 48px;
    font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
}

.ld-container {
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
}

.ld-hero {
    background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.22), transparent 35%),
                linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);
    position: relative;
    overflow: hidden;
    border-radius: 26px;
    padding: 30px 34px;
    margin-bottom: 24px;
    color: #fff;
    box-shadow: 0 14px 35px rgba(75, 0, 232, 0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.ld-hero::after {
    content: '';
    position: absolute;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    right: -70px;
    bottom: -110px;
    background: rgba(255, 255, 255, 0.12);
    pointer-events: none;
    z-index: 1;
}

.ld-hero-content {
    position: relative;
    z-index: 2;
}

.ld-hero h1 {
    font-size: 26px;
    font-weight: 900;
    margin: 0;
    color: #fff;
    letter-spacing: -0.02em;
}

.ld-hero p {
    margin: 6px 0 0;
    font-size: 13.5px;
    opacity: 0.92;
}

.ld-hero-actions {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

/* 5-Column Theme Metric Grid & Cards (Matching OrboOne Design System) */
.leave-metric-grid,
.ld-stat-grid {
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    gap: 16px !important;
    margin-bottom: 24px !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.leave-metric-card {
    background: #FFFFFF !important;
    border: 1px solid #E7EAF3 !important;
    border-radius: 16px !important;
    padding: 14px 16px 12px !important;
    box-shadow: 0 10px 24px rgba(16, 24, 40, .055) !important;
    position: relative !important;
    overflow: hidden !important;
    min-height: 92px !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.leave-metric-card:hover {
    transform: translateY(-3px) !important;
    box-shadow: 0 16px 32px rgba(75, 0, 232, .10) !important;
    border-color: rgba(75, 0, 232, .22) !important;
}

.leave-metric-link {
    text-decoration: none !important;
    color: inherit !important;
    display: block !important;
}

.ld-chart-wrap {
    position: relative;
    height: 255px;
    width: 100%;
}

.ld-donut-wrap {
    position: relative;
    height: 205px;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ld-donut-center {
    position: absolute;
    text-align: center;
    pointer-events: none;
}

.ld-donut-center .val {
    font-size: 24px;
    font-weight: 950;
    color: #101828;
    line-height: 1;
}

.ld-donut-center .lbl {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--orb-muted);
    margin-top: 4px;
}

.ld-legend-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
    justify-content: center;
}

.ld-legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 50px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    font-size: 11px;
    font-weight: 700;
    color: #334155;
}

.ld-legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

.leave-metric-card::after {
    content: "" !important;
    position: absolute !important;
    right: -22px !important;
    top: -30px !important;
    width: 82px !important;
    height: 82px !important;
    border-radius: 50% !important;
    background: var(--metric-soft, #F4F2FF) !important;
    pointer-events: none !important;
    z-index: 0 !important;
}

.leave-metric-card .leave-metric-top {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
    position: relative !important;
    z-index: 1 !important;
    width: 100% !important;
}

.leave-metric-card .leave-metric-icon {
    width: 38px !important;
    height: 38px !important;
    border-radius: 12px !important;
    background: var(--metric-soft, #F4F2FF) !important;
    color: var(--metric-color, #7C3AED) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 16px !important;
    flex-shrink: 0 !important;
}

.leave-metric-card .leave-metric-value {
    font-size: 26px !important;
    font-weight: 950 !important;
    color: #101828 !important;
    line-height: 1 !important;
    letter-spacing: -0.02em !important;
    text-align: right !important;
}

.leave-metric-card .leave-metric-label {
    font-size: 11px !important;
    font-weight: 900 !important;
    color: #475467 !important;
    text-transform: uppercase !important;
    margin-top: 12px !important;
    position: relative !important;
    z-index: 1 !important;
    letter-spacing: 0.03em !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

.leave-metric-card .leave-metric-line {
    position: relative !important;
    height: 3px !important;
    border-radius: 999px !important;
    background: linear-gradient(90deg, var(--metric-color, #7C3AED), transparent) !important;
    margin-top: 8px !important;
    width: 100% !important;
    z-index: 1 !important;
}

/* Dashboard Cards */
.ld-card {
    background: #fff;
    border-radius: 22px;
    border: 1px solid #E7EAF3;
    box-shadow: 0 14px 35px rgba(16, 24, 40, 0.055);
    margin-bottom: 24px;
    overflow: hidden;
    transition: box-shadow 0.22s ease, transform 0.22s ease;
}

.ld-card-header {
    padding: 18px 22px;
    border-bottom: 1px solid #E7EAF3;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #fff;
}

.ld-head-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.ld-icon-box {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: var(--orb-soft);
    color: var(--orb-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.ld-card-title {
    font-size: 15.5px;
    font-weight: 850;
    color: #101828;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
    letter-spacing: -0.01em;
}

.ld-card-subtitle {
    font-size: 12px;
    font-weight: 600;
    color: var(--orb-muted);
    margin: 2px 0 0;
}

.ld-pill-link {
    height: 34px;
    padding: 0 14px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 800;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    color: var(--orb-text);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none !important;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.ld-pill-link:hover {
    background: var(--orb-soft);
    border-color: var(--orb-primary);
    color: var(--orb-primary);
}

.ld-hero-btn-white {
    height: 40px;
    padding: 0 20px;
    border-radius: 50px;
    background: #fff;
    color: var(--orb-primary) !important;
    font-size: 13px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none !important;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    transition: all 0.2s ease;
}

.ld-hero-btn-white:hover {
    transform: translateY(-1px);
    background: #F4F2FF;
}

.ld-hero-btn-glass {
    height: 40px;
    padding: 0 18px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.32);
    color: #fff !important;
    font-size: 13px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none !important;
    backdrop-filter: blur(8px);
    transition: all 0.2s ease;
}

.ld-hero-btn-glass:hover {
    background: rgba(255, 255, 255, 0.28);
    transform: translateY(-1px);
}

.ld-card-body {
    padding: 20px 22px;
}

.ld-table {
    width: 100% !important;
    margin: 0 !important;
}

.ld-table thead th {
    background: #F8FAFC !important;
    color: var(--orb-muted) !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 14px 16px !important;
    border-bottom: 1px solid var(--orb-border) !important;
}

.ld-table td {
    padding: 13px 16px !important;
    vertical-align: middle !important;
    font-size: 13px;
    border-bottom: 1px solid #F1F5F9;
}

.ld-table tbody tr {
    transition: background 0.15s ease;
}

.ld-table tbody tr:hover {
    background: #FAF8FF !important;
}

.orb-badge {
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.orb-badge-success { background: #ECFDF5; color: #047857; border: 1px solid rgba(16, 185, 129, 0.2); }
.orb-badge-warning { background: #FFFBEB; color: #B45309; border: 1px solid rgba(245, 158, 11, 0.2); }
.orb-badge-danger { background: #FEF2F2; color: #B91C1C; border: 1px solid rgba(239, 68, 68, 0.2); }
.orb-badge-secondary { background: #F1F5F9; color: #475569; border: 1px solid rgba(100, 116, 139, 0.15); }

.holiday-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #FFFFFF;
    border: 1px solid var(--orb-border);
    margin-bottom: 10px;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.holiday-item:last-child {
    margin-bottom: 0;
}

.holiday-item:hover {
    transform: translateY(-1px);
    border-color: #EF4444;
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.08);
}

.holiday-date-badge {
    width: 44px;
    height: 44px;
    background: #FEF2F2;
    color: #EF4444;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    flex-shrink: 0;
}

.holiday-date-badge .day { font-size: 14px; line-height: 1; }
.holiday-date-badge .month { font-size: 9px; text-transform: uppercase; line-height: 1; margin-top: 2px; }

.leave-type-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 14px;
    border-radius: 12px;
    background: #FFFFFF;
    border: 1px solid var(--orb-border);
    margin-bottom: 9px;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.leave-type-pill:last-child {
    margin-bottom: 0;
}

.leave-type-pill:hover {
    transform: translateY(-1px);
    border-color: var(--orb-primary);
    box-shadow: 0 4px 12px rgba(75, 0, 232, 0.06);
}

.quick-nav-btn {
    background: #FFFFFF;
    border: 1px solid var(--orb-border);
    border-radius: 12px;
    padding: 12px 14px;
    color: var(--orb-text);
    font-weight: 750;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    text-decoration: none !important;
    transition: all 0.2s ease;
}

.quick-nav-btn:hover {
    background: #FAF8FF;
    border-color: var(--orb-primary);
    color: var(--orb-primary);
    transform: translateX(3px);
    box-shadow: 0 4px 14px rgba(75, 0, 232, 0.07);
}

/* RESPONSIVE BREAKPOINTS */
@media (max-width: 1280px) {
    .leave-metric-grid,
    .ld-stat-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }
}
@media (max-width: 992px) {
    .ld-hero { flex-direction: column; align-items: flex-start; }
    .ld-hero-actions { width: 100%; justify-content: flex-start; }
}
@media (max-width: 768px) {
    .leave-metric-grid,
    .ld-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
    .ld-page { padding: 16px 12px 32px; }
    .ld-hero { padding: 20px; border-radius: 16px; }
    .ld-hero h1 { font-size: 22px; }
}
@media (max-width: 480px) {
    .leave-metric-grid,
    .ld-stat-grid {
        grid-template-columns: 1fr !important;
    }
    .ld-hero-actions .btn { width: 100%; text-align: center; justify-content: center; }
}
</style>
@endsection

@section('_content')
<div class="ld-page">
    <div class="ld-container">

        <!-- Hero Banner with Dynamic Branding -->
        <div class="ld-hero">
            <div class="ld-hero-content">
                <div style="font-size: 11px; font-weight: 900; letter-spacing: 0.1em; text-transform: uppercase; opacity: 0.9; margin-bottom: 6px;">
                    <i class="fas fa-chart-pie mr-1"></i> HRMS &bull; LEAVE MANAGEMENT WORKBENCH
                </div>
                <h1>Leave Management Dashboard</h1>
                <p>Real-time overview of organization leave volume, pending approvals, employees on leave, and holidays.</p>
            </div>
            <div class="ld-hero-actions">
                <a href="{{ route('hrms.leave.team_calendar.index') }}" class="ld-hero-btn-glass">
                    <i class="fas fa-calendar-alt"></i> Team Calendar
                </a>
                @if(!$isEmployeeRole)
                <a href="{{ route('leave-approvals.index') }}" class="ld-hero-btn-white">
                    <i class="fas fa-check-circle"></i> Approvals Workbench
                </a>
                @endif
            </div>
        </div>

        @include('hrms.leave.shared.flash')

        <!-- Stat Cards Grid (Clickable Brand Theme Metric Cards) -->
        <div class="leave-metric-grid ld-stat-grid">
            <!-- 1. Pending Approvals -->
            <a href="{{ $isEmployeeRole ? route('employees-leave-request.index') : route('leave-approvals.index') }}" class="leave-metric-link">
                <div class="leave-metric-card" style="--metric-color:#F59E0B;--metric-soft:#FFFBEB;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="leave-metric-value">{{ $stats['pending'] ?? 0 }}</div>
                    </div>
                    <div class="leave-metric-label">Pending Approvals</div>
                    <div class="leave-metric-line"></div>
                </div>
            </a>

            <!-- 2. On Leave Today -->
            <a href="{{ route('hrms.leave.team_calendar.index') }}" class="leave-metric-link">
                <div class="leave-metric-card" style="--metric-color:#7C3AED;--metric-soft:#F4F2FF;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <div class="leave-metric-value">{{ $stats['on_leave_today'] ?? 0 }}</div>
                    </div>
                    <div class="leave-metric-label">On Leave Today</div>
                    <div class="leave-metric-line"></div>
                </div>
            </a>

            <!-- 3. Approved (This Month) -->
            <a href="{{ route('hrms.leave.history') }}" class="leave-metric-link">
                <div class="leave-metric-card" style="--metric-color:#10B981;--metric-soft:#ECFDF5;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="leave-metric-value">{{ $stats['approved_this_month'] ?? 0 }}</div>
                    </div>
                    <div class="leave-metric-label">Approved (This Month)</div>
                    <div class="leave-metric-line"></div>
                </div>
            </a>

            <!-- 4. LWP Days -->
            <a href="{{ route('hrms.leave.history') }}" class="leave-metric-link">
                <div class="leave-metric-card" style="--metric-color:#EF4444;--metric-soft:#FEF2F2;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon">
                            <i class="fas fa-file-invoice-dollar"></i>
                        </div>
                        <div class="leave-metric-value">{{ is_numeric($stats['lwp_this_month'] ?? 0) ? number_format((float) ($stats['lwp_this_month'] ?? 0), 2) : ($stats['lwp_this_month'] ?? 0) }}</div>
                    </div>
                    <div class="leave-metric-label">LWP Days</div>
                    <div class="leave-metric-line"></div>
                </div>
            </a>

            <!-- 5. Allocated Staff -->
            <a href="{{ route('leave-allocations.index') }}" class="leave-metric-link">
                <div class="leave-metric-card" style="--metric-color:#2563EB;--metric-soft:#EFF6FF;">
                    <div class="leave-metric-top">
                        <div class="leave-metric-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="leave-metric-value">{{ $stats['allocated_employees'] ?? 0 }}</div>
                    </div>
                    <div class="leave-metric-label">Allocated Staff</div>
                    <div class="leave-metric-line"></div>
                </div>
            </a>
        </div>

        <!-- Analytics & Charts Row -->
        <div class="row">
            <div class="col-xl-8 col-lg-8 col-12">
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box"><i class="fas fa-chart-bar"></i></div>
                            <div>
                                <h5 class="ld-card-title">Leave Volume Trend</h5>
                                <p class="ld-card-subtitle">6-month overview of approved, pending, and rejected requests</p>
                            </div>
                        </div>
                        <span class="ld-pill-link" style="cursor: default;">
                            <i class="fas fa-calendar-alt text-primary"></i> Last 6 Months
                        </span>
                    </div>
                    <div class="ld-card-body">
                        <div class="ld-chart-wrap">
                            <canvas id="leaveTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-4 col-12">
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box" style="background: #FFF1F2; color: var(--orb-secondary);"><i class="fas fa-chart-pie"></i></div>
                            <div>
                                <h5 class="ld-card-title">Leave Breakdown</h5>
                                <p class="ld-card-subtitle">Distribution by leave category ({{ date('Y') }})</p>
                            </div>
                        </div>
                    </div>
                    <div class="ld-card-body">
                        @php
                            $totalTypeRequests = collect($leaveTypeBreakdown ?? [])->sum('count');
                        @endphp
                        @if($totalTypeRequests > 0)
                            <div class="ld-donut-wrap">
                                <canvas id="leaveTypeChart"></canvas>
                                <div class="ld-donut-center">
                                    <div class="val">{{ $totalTypeRequests }}</div>
                                    <div class="lbl">Requests</div>
                                </div>
                            </div>
                            <div class="ld-legend-list" id="leaveTypeLegend"></div>
                        @else
                            <div class="text-center text-muted py-5" style="font-size: 13px; font-weight: 600;">
                                <i class="fas fa-chart-pie fa-2x mb-2 d-block opacity-50"></i>
                                No leave activity recorded for {{ date('Y') }} yet.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Multi-Column Grid -->
        <div class="row">
            <!-- Left 8 Columns: Tables & Activity -->
            <div class="col-xl-8 col-lg-8 col-12">

                <!-- On Leave Today Panel (Only rendered if data exists) -->
                @if(!empty($onLeaveTodayList) && count($onLeaveTodayList) > 0)
                <div class="ld-card">
                    <div class="ld-card-header">
                        <h5 class="ld-card-title">
                            <i class="fas fa-user-clock text-warning"></i> Employees On Leave Today
                        </h5>
                        <span class="badge badge-warning p-2 font-weight-bold" style="border-radius: 8px;">
                            {{ count($onLeaveTodayList) }} On Leave
                        </span>
                    </div>
                    <div class="ld-card-body">
                        <div class="row">
                            @foreach($onLeaveTodayList as $onLeave)
                            @php
                                $empName = optional(optional($onLeave->employee)->user)->name ?? optional($onLeave->employee)->display_name ?? 'Employee';
                                $deptName = optional(optional($onLeave->employee)->department)->name ?? 'N/A';
                                $photoUrl = resolveEmployeePassportPhoto($onLeave->employee_id);
                                $initials = resolveEmployeeInitials($onLeave->employee_id);
                            @endphp
                            <div class="col-md-6 col-12 mb-3">
                                <div class="p-3 rounded-lg border bg-white d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        @if($photoUrl)
                                            <img src="{{ $photoUrl }}" class="rounded-circle mr-3" style="width:40px; height:40px; object-fit:cover;" alt="">
                                        @else
                                            <div class="rounded-circle mr-3 d-inline-flex align-items-center justify-content-center" style="width:40px; height:40px; background: var(--orb-soft); color: var(--orb-primary); font-weight: 900; font-size: 13px;">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ $empName }}</div>
                                            <div class="text-muted small">{{ $deptName }} &bull; <span class="text-primary font-weight-bold">{{ optional($onLeave->leaveType)->name }}</span></div>
                                        </div>
                                    </div>
                                    <span class="badge badge-light border text-muted small font-weight-bold">
                                        Until {{ \Carbon\Carbon::parse($onLeave->end_date)->format('d M') }}
                                    </span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                <!-- Recent Leave Applications Table -->
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box"><i class="fas fa-history"></i></div>
                            <div>
                                <h5 class="ld-card-title">Active Leave Applications</h5>
                                <p class="ld-card-subtitle">Latest employee leave requests and approval statuses</p>
                            </div>
                        </div>
                        <a href="{{ route('hrms.leave.history') }}" class="ld-pill-link">
                            View Audit Log <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="ld-card-body p-0">
                        <div class="table-responsive">
                            <table class="ld-table table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Leave Type</th>
                                        <th>Period</th>
                                        <th class="text-center">Days</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentRequests as $req)
                                    @php
                                        $empName = optional(optional($req->employee)->user)->name ?? optional($req->employee)->display_name ?? 'Employee';
                                        $deptName = optional(optional($req->employee)->department)->name ?? 'N/A';
                                        $photoUrl = resolveEmployeePassportPhoto($req->employee_id);
                                        $initials = resolveEmployeeInitials($req->employee_id);
                                        $days = $req->total_days ?? $req->days ?? 1;

                                        $statusBadge = $req->status === 'approved'
                                            ? 'orb-badge-success'
                                            : ($req->status === 'pending'
                                                ? 'orb-badge-warning'
                                                : ($req->status === 'rejected'
                                                    ? 'orb-badge-danger'
                                                    : 'orb-badge-secondary'));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                @if($photoUrl)
                                                    <img src="{{ $photoUrl }}" class="rounded-circle mr-2" style="width:32px; height:32px; object-fit:cover; flex-shrink:0;" alt="{{ $empName }}" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                                    <div class="rounded-circle mr-2 align-items-center justify-content-center" style="display:none; width:32px; height:32px; background: var(--orb-soft); color: var(--orb-primary); font-weight: 900; font-size: 11px; flex-shrink:0;">
                                                        {{ $initials }}
                                                    </div>
                                                @else
                                                    <div class="rounded-circle mr-2 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px; background: var(--orb-soft); color: var(--orb-primary); font-weight: 900; font-size: 11px; flex-shrink:0;">
                                                        {{ $initials }}
                                                    </div>
                                                @endif
                                                <div>
                                                    <div class="font-weight-bold text-dark" style="line-height: 1.2;">{{ $empName }}</div>
                                                    <div class="text-muted small" style="font-size: 11px;">{{ $deptName }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="orb-badge" style="background: #F0F9FF; color: #0369A1; border: 1px solid rgba(3, 105, 161, 0.14); border-radius: 50px; padding: 4px 11px;">
                                                {{ optional($req->leaveType)->name ?? 'Paid Leave' }}
                                            </span>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <span class="font-weight-bold text-dark">{{ \Carbon\Carbon::parse($req->start_date)->format('d M') }}</span>
                                            <span class="text-muted small">&rarr;</span>
                                            <span class="font-weight-bold text-dark">{{ \Carbon\Carbon::parse($req->end_date)->format('d M Y') }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="orb-badge" style="background: var(--orb-soft); color: var(--orb-primary); border-radius: 50px; padding: 4px 10px;">{{ $days }} D</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="orb-badge {{ $statusBadge }}" style="border-radius: 50px; padding: 4px 11px;">
                                                {{ ucfirst($req->status) }}
                                            </span>
                                        </td>
                                        <td class="text-right" style="white-space: nowrap;">
                                            @if($req->status === 'pending' && !$isEmployeeRole)
                                            <button type="button"
                                                class="btn btn-sm font-weight-bold quick-review-btn"
                                                data-id="{{ $req->id }}"
                                                data-employee="{{ $empName }}"
                                                data-type="{{ optional($req->leaveType)->name ?? 'Paid Leave' }}"
                                                data-period="{{ \Carbon\Carbon::parse($req->start_date)->format('d M Y') }} → {{ \Carbon\Carbon::parse($req->end_date)->format('d M Y') }}"
                                                data-days="{{ $days }}"
                                                data-reason="{{ $req->reason ?? 'No reason provided.' }}"
                                                style="border-radius: 50px; font-size: 11.5px; background: linear-gradient(135deg, var(--orb-primary), var(--orb-secondary)); color: #fff; border: none; padding: 5px 14px; display: inline-flex; align-items: center; gap: 5px; box-shadow: 0 4px 12px rgba(75, 0, 232, 0.18);">
                                                <i class="fas fa-check-circle" style="font-size: 11px;"></i> Review
                                            </button>
                                            @else
                                            <a href="{{ route('hrms.leave.history') }}" class="btn btn-sm" style="border-radius: 50px; font-size: 11px; background: var(--orb-soft); color: var(--orb-primary); padding: 5px 11px;">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                            No recent leave applications found.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Quick Navigation Shortcuts (3-Column Horizontal Strip) -->
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box"><i class="fas fa-compass"></i></div>
                            <div>
                                <h5 class="ld-card-title">Quick Navigation</h5>
                                <p class="ld-card-subtitle">Jump to key leave workflows</p>
                            </div>
                        </div>
                    </div>
                    <div class="ld-card-body">
                        <div class="row" style="row-gap: 10px;">
                            <div class="col-md-6 col-xl-3 col-12">
                                <a href="{{ route('employees-leave-request.summary') }}" class="quick-nav-btn h-100">
                                    <span class="d-flex align-items-center" style="gap: 10px;">
                                        <span class="d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 10px; background: #FFF1F2; color: var(--orb-secondary); flex-shrink: 0;"><i class="fas fa-wallet"></i></span>
                                        <span>Balance Tracker</span>
                                    </span>
                                    <i class="fas fa-chevron-right text-muted small"></i>
                                </a>
                            </div>
                            <div class="col-md-6 col-xl-3 col-12">
                                <a href="{{ route('leave-allocations.index') }}" class="quick-nav-btn h-100">
                                    <span class="d-flex align-items-center" style="gap: 10px;">
                                        <span class="d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 10px; background: #FFFBEB; color: #F59E0B; flex-shrink: 0;"><i class="fas fa-coins"></i></span>
                                        <span>Leave Allocations</span>
                                    </span>
                                    <i class="fas fa-chevron-right text-muted small"></i>
                                </a>
                            </div>
                            <div class="col-md-6 col-xl-3 col-12">
                                <a href="{{ route('hrms.leave.team_calendar.index') }}" class="quick-nav-btn h-100">
                                    <span class="d-flex align-items-center" style="gap: 10px;">
                                        <span class="d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 10px; background: var(--orb-soft); color: var(--orb-primary); flex-shrink: 0;"><i class="fas fa-calendar-alt"></i></span>
                                        <span>Team Calendar</span>
                                    </span>
                                    <i class="fas fa-chevron-right text-muted small"></i>
                                </a>
                            </div>
                            <div class="col-md-6 col-xl-3 col-12">
                                <a href="{{ route('hrms.comp_offs.index') }}" class="quick-nav-btn h-100">
                                    <span class="d-flex align-items-center" style="gap: 10px;">
                                        <span class="d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 10px; background: #ECFDF5; color: #10B981; flex-shrink: 0;"><i class="fas fa-exchange-alt"></i></span>
                                        <span>Comp-Offs @if(($activeCompOffs ?? 0) > 0)<span class="badge ml-1" style="background: #ECFDF5; color: #047857; border-radius: 50px;">{{ $activeCompOffs }}</span>@endif</span>
                                    </span>
                                    <i class="fas fa-chevron-right text-muted small"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 4 Columns: Widgets & Quick Actions -->
            <div class="col-xl-4 col-lg-4 col-12">
                <!-- Leave Categories Widget -->
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box"><i class="fas fa-layer-group"></i></div>
                            <div>
                                <h5 class="ld-card-title">Leave Categories</h5>
                                <p class="ld-card-subtitle">Configured annual allowances</p>
                            </div>
                        </div>
                        @if(!$isEmployeeRole)
                        <a href="{{ route('hrms.leave.types.index') }}" class="ld-pill-link">Manage</a>
                        @endif
                    </div>
                    <div class="ld-card-body">
                        @forelse($leaveTypes as $lt)
                        <div class="leave-type-pill">
                            <div class="d-flex align-items-center">
                                <span class="mr-2 d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; border-radius: 9px; background: var(--orb-soft); color: var(--orb-primary); font-size: 11px;">
                                    <i class="fas fa-tag"></i>
                                </span>
                                <span class="font-weight-bold text-dark" style="font-size: 13px;">{{ $lt->name }}</span>
                            </div>
                            <span class="badge font-weight-bold" style="font-size: 11px; background: #F8FAFC; border: 1px solid #E2E8F0; color: var(--orb-muted); padding: 5px 10px; border-radius: 50px;">
                                {{ $lt->max_days_per_year ?? $lt->max_days ?? 'Flexible' }} Days/Yr
                            </span>
                        </div>
                        @empty
                        <div class="text-muted text-center py-2">No leave types configured.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Upcoming Holidays Widget -->
                <div class="ld-card">
                    <div class="ld-card-header">
                        <div class="ld-head-left">
                            <div class="ld-icon-box" style="background: #FEF2F2; color: #EF4444;"><i class="fas fa-umbrella-beach"></i></div>
                            <div>
                                <h5 class="ld-card-title">Upcoming Holidays</h5>
                                <p class="ld-card-subtitle">Scheduled company holidays</p>
                            </div>
                        </div>
                        <a href="{{ route('hrms.holidays.index') }}" class="ld-pill-link">View All</a>
                    </div>
                    <div class="ld-card-body">
                        @forelse($upcomingHolidays as $hol)
                        @php
                            $holDate = \Carbon\Carbon::parse($hol->holiday_date);
                        @endphp
                        <div class="holiday-item">
                            <div class="holiday-date-badge">
                                <span class="day">{{ $holDate->format('d') }}</span>
                                <span class="month">{{ $holDate->format('M') }}</span>
                            </div>
                            <div class="flex-grow-1">
                                <div class="font-weight-bold text-dark" style="line-height: 1.25; font-size: 13.5px;">{{ $hol->title ?? $hol->name ?? 'Holiday' }}</div>
                                <div class="text-muted small" style="font-size: 11.5px; margin-top: 2px;">{{ $holDate->format('l, d M Y') }}</div>
                            </div>
                        </div>
                        @empty
                        <div class="text-muted text-center py-3">No upcoming holidays scheduled.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Quick Leave Review Modal -->
@if(!$isEmployeeRole)
<div class="modal fade" id="quickLeaveReviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border: none; border-radius: 22px; overflow: hidden; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);">
            <div class="modal-header" style="background: linear-gradient(135deg, var(--orb-primary), var(--orb-secondary)); color: #fff; border: none; padding: 20px 24px;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" style="font-size: 16px;"><i class="fas fa-clipboard-check mr-2"></i>Quick Leave Review</h5>
                    <p class="mb-0" style="font-size: 11.5px; opacity: 0.85; margin-top: 3px;" id="qrEmployeeSubtitle">Review employee leave application</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="width: 30px; height: 30px; border-radius: 50%; background: rgba(255,255,255,0.18); color: #fff; opacity: 1; border: none; display: inline-flex; align-items: center; justify-content: center; margin: 0; padding: 0;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 22px 24px; background: #fff;">
                <div class="p-3 mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px;">
                    <div class="row" style="row-gap: 10px;">
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 10px; font-weight: 800; text-transform: uppercase;">Leave Type</div>
                            <div class="font-weight-bold text-dark" style="font-size: 13px;" id="qrLeaveType">-</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 10px; font-weight: 800; text-transform: uppercase;">Duration</div>
                            <div class="font-weight-bold text-primary" style="font-size: 13px;" id="qrDays">-</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted" style="font-size: 10px; font-weight: 800; text-transform: uppercase;">Period</div>
                            <div class="font-weight-bold text-dark" style="font-size: 13px;" id="qrPeriod">-</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted" style="font-size: 10px; font-weight: 800; text-transform: uppercase;">Reason</div>
                            <div class="text-dark" style="font-size: 12.5px; line-height: 1.45;" id="qrReason">-</div>
                        </div>
                    </div>
                </div>

                <form id="quickRejectForm" method="POST" action="">
                    @csrf
                    <div class="form-group mb-0">
                        <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--orb-muted);">Rejection Reason (Required only if rejecting)</label>
                        <textarea name="rejection_reason" id="qrRejectionReason" rows="2" class="form-control" style="border-radius: 10px; border: 1px solid #E2E8F0; font-size: 13px;" placeholder="Enter reason if rejecting..."></textarea>
                    </div>
                </form>
                <form id="quickApproveForm" method="POST" action="" class="d-none">@csrf</form>
            </div>
            <div class="modal-footer" style="background: #F8FAFC; border-top: 1px solid #E2E8F0; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center;">
                <a href="{{ route('leave-approvals.index') }}" class="small font-weight-bold" style="color: var(--orb-primary);">Open Full Workbench &rarr;</a>
                <div class="d-flex" style="gap: 8px;">
                    <button type="button" id="qrRejectBtn" class="btn btn-sm font-weight-bold" style="height: 36px; padding: 0 16px; border-radius: 50px; background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;">
                        <i class="fas fa-times mr-1"></i> Reject
                    </button>
                    <button type="button" id="qrApproveBtn" class="btn btn-sm font-weight-bold" style="height: 36px; padding: 0 18px; border-radius: 50px; background: linear-gradient(135deg, #10B981, #059669); color: #fff; border: none;">
                        <i class="fas fa-check mr-1"></i> Approve
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('_script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function() {
    $('[data-toggle="tooltip"]').tooltip();

    const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--orb-primary').trim() || '#4B00E8';
    const secondaryColor = getComputedStyle(document.documentElement).getPropertyValue('--orb-secondary').trim() || '#FF5252';

    // 1. Monthly Leave Trend Chart
    const trendCtx = document.getElementById('leaveTrendChart');
    if (trendCtx && typeof Chart !== 'undefined') {
        const trendData = {!! json_encode($monthlyTrend ?? ['labels' => [], 'approved' => [], 'pending' => [], 'rejected' => []]) !!};
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Approved',
                        data: trendData.approved,
                        backgroundColor: '#10B981',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.72
                    },
                    {
                        label: 'Pending',
                        data: trendData.pending,
                        backgroundColor: '#F59E0B',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.72
                    },
                    {
                        label: 'Rejected',
                        data: trendData.rejected,
                        backgroundColor: secondaryColor,
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.72
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            font: { size: 11.5, weight: '700' },
                            color: '#475569'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 10,
                        titleFont: { weight: '800' }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11, weight: '700' }, color: '#64748B' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11, weight: '600' }, color: '#94A3B8' },
                        grid: { color: '#F1F5F9', drawBorder: false }
                    }
                }
            }
        });
    }

    // 2. Leave Type Breakdown Doughnut Chart
    const typeCtx = document.getElementById('leaveTypeChart');
    if (typeCtx && typeof Chart !== 'undefined') {
        const breakdown = @json($leaveTypeBreakdown ?? []);
        const palette = [primaryColor, '#10B981', '#F59E0B', secondaryColor, '#3B82F6', '#8B5CF6', '#EC4899'];
        if (breakdown.length > 0) {
            new Chart(typeCtx, {
                type: 'doughnut',
                data: {
                    labels: breakdown.map(item => item.name),
                    datasets: [{
                        data: breakdown.map(item => item.count),
                        backgroundColor: breakdown.map((_, idx) => palette[idx % palette.length]),
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(ctx) {
                                    const item = breakdown[ctx.dataIndex];
                                    return ` ${item.name}: ${item.count} req (${item.days} days)`;
                                }
                            }
                        }
                    }
                }
            });

            const legendEl = document.getElementById('leaveTypeLegend');
            if (legendEl) {
                legendEl.innerHTML = breakdown.map((item, idx) => `
                    <span class="ld-legend-pill">
                        <span class="ld-legend-dot" style="background: ${palette[idx % palette.length]};"></span>
                        <span>${item.name} (${item.count})</span>
                    </span>
                `).join('');
            }
        }
    }

    // 3. Quick Leave Review Modal Handlers
    $(document).on('click', '.quick-review-btn', function() {
        const $btn = $(this);
        const id = $btn.data('id');
        $('#qrEmployeeSubtitle').text($btn.data('employee'));
        $('#qrLeaveType').text($btn.data('type'));
        $('#qrPeriod').text($btn.data('period'));
        $('#qrDays').text($btn.data('days') + ' Days');
        $('#qrReason').text($btn.data('reason'));
        $('#qrRejectionReason').val('');

        $('#quickApproveForm').attr('action', "{{ url('/leave-approvals') }}/" + id + "/approve");
        $('#quickRejectForm').attr('action', "{{ url('/leave-approvals') }}/" + id + "/reject");
        $('#quickLeaveReviewModal').modal('show');
    });

    $('#qrApproveBtn').on('click', function() {
        $('#quickApproveForm').submit();
    });

    $('#qrRejectBtn').on('click', function() {
        const reason = $('#qrRejectionReason').val().trim();
        if (!reason) {
            alert('Please enter a rejection reason.');
            $('#qrRejectionReason').focus();
            return;
        }
        $('#quickRejectForm').submit();
    });
});
</script>
@endsection