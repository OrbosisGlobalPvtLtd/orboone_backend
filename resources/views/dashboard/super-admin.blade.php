@extends('layouts.panel')

@section('page_title', ($dashboard['meta']['title'] ?? 'Super Admin Dashboard') . ' | ' . branding_name())

@section('_content')
@php
    use Illuminate\Support\Facades\Route;

    $meta = $dashboard['meta'] ?? [];
    $cards = $dashboard['cards'] ?? [];
    $attendanceCards = collect($dashboard['attendance_cards'] ?? [])->keyBy('label');
    $actionRequired = collect($dashboard['action_required'] ?? []);
    $payroll = $dashboard['payroll'] ?? [];
    $leave = $dashboard['leave'] ?? [];
    $charts = $dashboard['charts'] ?? [];

    $yearly = $charts['yearly_analysis'] ?? [];
    $selectedYear = $yearly['year'] ?? now()->year;
    $availableYears = $yearly['available_years'] ?? [$selectedYear];
    $yLabels = $yearly['labels'] ?? ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $yAtt = $yearly['attendance'] ?? [];
    $yAttTotals = $yAtt['totals'] ?? ['present' => 0, 'late' => 0, 'absent' => 0];
    $yLeave = $yearly['leave'] ?? [];
    $yLeaveTotals = $yLeave['totals'] ?? ['approved' => 0, 'pending' => 0, 'rejected' => 0, 'approved_days' => 0];
    $yPay = $yearly['payroll'] ?? [];
    $yPayTotals = $yPay['totals'] ?? ['gross' => 0, 'net' => 0, 'deductions' => 0, 'runs' => 0];
    $yWf = $yearly['workforce'] ?? [];
    $yWfTotals = $yWf['totals'] ?? ['joined' => 0, 'exited' => 0];

    $deptAnalytics = $charts['department_analytics'] ?? ['labels' => [], 'headcount' => [], 'present' => [], 'rate' => []];
    $deptPayroll = $charts['department_payroll'] ?? ['labels' => [], 'values' => []];
    $wfStatus = $charts['workforce_status'] ?? ['labels' => [], 'values' => []];
    $lifecycleChart = $charts['employee_lifecycle'] ?? ['labels' => [], 'values' => []];
    $lifecycleData = $dashboard['lifecycle'] ?? [];

    $money = fn($v) => '₹' . number_format((float)($v ?? 0), 2);
    $moneyShort = function ($v) {
        $num = (float) ($v ?? 0);
        if ($num >= 10000000) return '₹' . number_format($num / 10000000, 2) . ' Cr';
        if ($num >= 100000) return '₹' . number_format($num / 100000, 2) . ' L';
        if ($num >= 1000) return '₹' . number_format($num / 1000, 1) . ' K';
        return '₹' . number_format($num, 0);
    };
    $num = fn($v) => number_format((float)($v ?? 0));

    $safeRoute = function (array $names) {
        foreach ($names as $name) {
            if (Route::has($name)) return route($name);
        }
        return null;
    };

    $totalActive = (int) array_sum($wfStatus['values'] ?? []);
    if ($totalActive === 0) {
        $totalActive = (int) array_sum($deptAnalytics['headcount'] ?? []);
    }
    $presentToday = (int) (($attendanceCards['Present Today']['value'] ?? null) ?? (($wfStatus['values'][0] ?? 0) + ($wfStatus['values'][1] ?? 0)));
    $attendanceRate = $totalActive > 0 ? round(($presentToday / $totalActive) * 100, 1) : 0;
    $lateToday = (int) ($attendanceCards['Late Employees']['value'] ?? 0);
    $blockedCount = (int) ($attendanceCards['Punch Blocked']['value'] ?? 0);

    $actionByTitle = $actionRequired->keyBy('title');
    $pendingLeavesCount = (int) ($actionByTitle['Pending Leave Requests']['count'] ?? $leave['pending'] ?? 0);
    $pendingProfilesCount = (int) ($actionByTitle['Profile Verification Pending']['count'] ?? 0);
    $pendingDocsCount = (int) ($actionByTitle['Document Verification Required']['count'] ?? 0);
    $pendingVerifications = $pendingProfilesCount + $pendingDocsCount;
    $workModeSplit = $charts['work_mode_split'] ?? ['wfo' => 0, 'wfh' => 0, 'other' => 0];
    $wfoCount = (int) ($workModeSplit['wfo'] ?? 0);
    $wfhCount = (int) ($workModeSplit['wfh'] ?? 0);

    $activeStageMap = collect($lifecycleChart['labels'] ?? [])->combine($lifecycleChart['values'] ?? []);
    $lcPermanent = (int) ($activeStageMap['Permanent'] ?? 0);
    $lcProbation = (int) ($activeStageMap['Probation'] ?? 0);
    $lcIntern = (int) ($activeStageMap['Internship'] ?? $activeStageMap['Intern'] ?? 0);
    $lcExitedTotal = (int) ($yWfTotals['exited'] ?? 0);
    $permanentPct = $totalActive > 0 ? round(($lcPermanent / $totalActive) * 100, 1) : 0;

    $addEmployeeUrl = $safeRoute(['hrms.employees.create', 'employees.create', 'hrms.employees.index']);
    $leavesUrl = $safeRoute(['hrms.leave.requests.index', 'leave.requests.index', 'hrms.leaves.index']);
    $payrollUrl = $safeRoute(['hrms.enterprise-payroll.index', 'enterprise-payroll.index', 'hrms.enterprise_payroll.index']);
    $attendanceUrl = $safeRoute(['attendances.today', 'hrms.attendance.today', 'attendances.index']);
    $employeesUrl = $safeRoute(['hrms.employees.index', 'employees.index']);
@endphp

<style>
    .sa-exec-page {
        padding: 24px 26px 40px;
        background: #F6F7FB;
        min-height: calc(100vh - 70px);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    /* Purple Gradient Hero Header */
    .sa-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 24px 28px;
        border-radius: 20px;
        margin-bottom: 20px;
        background:
            radial-gradient(circle at top right, rgba(255, 255, 255, 0.22), transparent 36%),
            linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #ffffff;
        box-shadow: 0 12px 32px rgba(75, 0, 232, 0.18);
    }
    .sa-hero-kicker {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: rgba(255, 255, 255, 0.88);
        margin-bottom: 6px;
    }
    .sa-exec-title {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.025em;
    }
    .sa-exec-sub {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: rgba(255, 255, 255, 0.9);
    }
    .sa-exec-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .sa-year-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 40px;
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.32);
        border-radius: 12px;
        padding: 0 12px;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(16, 24, 40, 0.08);
    }
    .sa-year-pill select {
        border: none;
        background: transparent;
        font-size: 13px;
        font-weight: 700;
        color: #ffffff;
        outline: none;
        cursor: pointer;
    }
    .sa-year-pill select option {
        color: #101828;
        background: #ffffff;
    }
    .sa-year-pill .select2-container {
        width: auto !important;
        min-width: 66px;
    }
    .sa-year-pill .select2-container--default .select2-selection--single {
        background: transparent !important;
        border: none !important;
        height: 38px !important;
        display: flex;
        align-items: center;
        box-shadow: none !important;
    }
    .sa-year-pill .select2-container--default .select2-selection--single .select2-selection__clear {
        display: none !important;
    }
    .sa-year-pill .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #ffffff !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        padding-left: 2px !important;
        padding-right: 18px !important;
        line-height: 38px !important;
    }
    .sa-year-pill .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 0 !important;
    }
    .sa-year-pill .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: #ffffff transparent transparent transparent !important;
    }
    .sa-btn-brand {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 40px;
        padding: 0 18px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.36);
        box-shadow: 0 6px 18px rgba(16, 24, 40, 0.12);
        text-decoration: none !important;
        transition: transform 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    .sa-btn-brand:hover {
        transform: translateY(-1px);
        background: rgba(255, 255, 255, 0.28);
        box-shadow: 0 8px 22px rgba(16, 24, 40, 0.18);
    }
    .sa-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.28);
        text-decoration: none !important;
        transition: background 0.15s ease;
    }
    .sa-btn-outline:hover {
        background: rgba(255, 255, 255, 0.24);
    }

    /* Essential KPI Cards (4x2 Grid, Original .sa-stat horizontal style + bottom accent bar) */
    .sa-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }
    @media (max-width: 1200px) {
        .sa-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 576px) {
        .sa-kpi-grid { grid-template-columns: 1fr; }
    }
    .sa-stat {
        background: #ffffff;
        border: 1px solid #E7EAF3;
        border-radius: 16px;
        padding: 15px 18px;
        display: flex;
        gap: 14px;
        align-items: center;
        text-decoration: none !important;
        color: inherit;
        min-width: 0;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(16, 24, 40, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .sa-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(16, 24, 40, 0.08);
    }
    .sa-stat::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: transparent;
    }
    .sa-stat.tone-primary::after { background: var(--orb-primary, #4B00E8); }
    .sa-stat.tone-success::after { background: #12B76A; }
    .sa-stat.tone-info::after { background: #0BA5EC; }
    .sa-stat.tone-warning::after { background: #F79009; }
    .sa-stat.tone-danger::after { background: #F04438; }
    .sa-stat.tone-purple::after { background: #7C3AED; }

    .sa-stat-icon {
        width: 44px;
        height: 44px;
        min-width: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex: 0 0 auto;
    }
    .sa-stat.tone-primary .sa-stat-icon { background: #F4F2FF; color: var(--orb-primary, #4B00E8); }
    .sa-stat.tone-success .sa-stat-icon { background: #ECFDF3; color: #027A48; }
    .sa-stat.tone-info .sa-stat-icon { background: #EFF8FF; color: #026AA2; }
    .sa-stat.tone-warning .sa-stat-icon { background: #FFFAEB; color: #B54708; }
    .sa-stat.tone-danger .sa-stat-icon { background: #FEF3F2; color: #B42318; }
    .sa-stat.tone-purple .sa-stat-icon { background: #F5F3FF; color: #7C3AED; }

    .sa-stat-body {
        min-width: 0;
        flex: 1;
    }
    .sa-stat-label {
        font-size: 12px;
        font-weight: 700;
        color: #667085;
        text-transform: uppercase;
        letter-spacing: 0.35px;
    }
    .sa-stat-val {
        font-size: 23px;
        font-weight: 800;
        color: #101828;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 2px 0;
    }
    .sa-stat-sub {
        font-size: 12px;
        font-weight: 600;
        color: #667085;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-kpi-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }

    /* Clean Panel Cards */
    .sa-panel {
        background: #ffffff;
        border: 1px solid #E7EAF3;
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(16, 24, 40, 0.03);
        height: 100%;
        min-width: 0;
        overflow: hidden;
    }
    .sa-panel-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 12px;
        margin-bottom: 14px;
    }
    .sa-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
        color: #101828;
    }
    .sa-panel-sub {
        margin: 2px 0 0;
        font-size: 12.5px;
        color: #667085;
    }

    /* Grid Layouts */
    .sa-row-split {
        display: grid;
        grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        gap: 18px;
        margin-bottom: 18px;
    }
    .sa-row-half {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 18px;
    }
    @media (max-width: 1024px) {
        .sa-row-split, .sa-row-half { grid-template-columns: minmax(0, 1fr); }
    }

    /* Matrix Table */
    .sa-matrix-wrap {
        border: 1px solid #E7EAF3;
        border-radius: 12px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        max-width: 100%;
    }

    @media (max-width: 768px) {
        .sa-exec-page { padding: 14px 14px 28px; }
        .sa-hero { padding: 18px 18px; border-radius: 16px; margin-bottom: 16px; }
        .sa-exec-title { font-size: 20px; }
        .sa-exec-controls { width: 100%; }
        .sa-panel { padding: 16px 16px; }
    }

    @media (max-width: 480px) {
        .sa-exec-page { padding: 12px 10px 24px; }
        .sa-hero { padding: 16px 14px; }
        .sa-exec-controls .sa-btn-brand,
        .sa-exec-controls .sa-btn-outline {
            flex: 1 1 auto;
            justify-content: center;
            padding: 8px 10px;
            font-size: 12.5px;
        }
        .sa-stat { padding: 13px 14px; gap: 12px; }
        .sa-stat-val { font-size: 20px; }
    }
    .sa-matrix-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }
    .sa-matrix-table th {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475467;
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        padding: 11px 14px;
        white-space: nowrap;
    }
    .sa-matrix-table td {
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
        padding: 10px 14px;
        border-bottom: 1px solid #F1F5F9;
        white-space: nowrap;
    }
    .sa-matrix-table tbody tr:hover {
        background: #F8F7FF;
    }
    .sa-matrix-table tfoot td {
        font-size: 13px;
        font-weight: 800;
        color: #101828;
        background: #F4F2FF;
        border-top: 2px solid #DDD6FE;
        padding: 12px 14px;
    }

    /* Action & Dept Lists */
    .sa-list-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 14px;
        border-radius: 12px;
        background: #F8FAFC;
        border: 1px solid #EEF2F6;
        margin-bottom: 10px;
        text-decoration: none !important;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .sa-list-item:last-child { margin-bottom: 0; }
    .sa-list-item:hover {
        background: #F4F2FF;
        border-color: #DDD6FE;
    }
</style>

<div class="sa-exec-page">
    {{-- 1. PURPLE GRADIENT HERO HEADER --}}
    <div class="sa-hero">
        <div>
            <div class="sa-hero-kicker">
                <i class="fas fa-crown"></i> HRMS &bull; EXECUTIVE OVERVIEW
            </div>
            <h1 class="sa-exec-title">Super Admin Dashboard</h1>
            <p class="sa-exec-sub">
                Welcome back, {{ auth()->user()->name ?? 'Super Admin' }}. Company &amp; all-employee analytics for <strong>{{ $selectedYear }}</strong>.
            </p>
        </div>

        <div class="sa-exec-controls">
            <form method="GET" action="{{ route('dashboard.super_admin') }}" class="sa-year-pill">
                <i class="fas fa-calendar-alt" style="font-size: 13px;"></i>
                <span class="small fw-bold" style="opacity: 0.9;">Year:</span>
                <select name="year" class="select2-searchable" data-minimum-results-for-search="Infinity" data-allow-clear="false" onchange="this.form.submit()" aria-label="Select Year">
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int)$selectedYear === (int)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- 2. ESSENTIAL KPI CARDS (4x2 GRID, ORIGINAL .sa-stat STYLE) --}}
    <div class="sa-kpi-grid">
        <a href="{{ $employeesUrl ?? '#' }}" class="sa-stat tone-primary">
            <span class="sa-stat-icon"><i class="fas fa-users"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Active Employees</div>
                <div class="sa-stat-val">{{ $num($totalActive) }}</div>
                <div class="sa-stat-sub">+{{ $num($yWfTotals['joined'] ?? 0) }} joined in {{ $selectedYear }}</div>
            </div>
        </a>

        <a href="{{ $attendanceUrl ?? '#' }}" class="sa-stat tone-success">
            <span class="sa-stat-icon"><i class="fas fa-user-check"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Present Today</div>
                <div class="sa-stat-val">{{ $num($presentToday) }}</div>
                <div class="sa-stat-sub">{{ $attendanceRate }}% attendance rate today</div>
            </div>
        </a>

        <a href="{{ $attendanceUrl ?? '#' }}" class="sa-stat tone-warning">
            <span class="sa-stat-icon"><i class="fas fa-clock"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Late Today</div>
                <div class="sa-stat-val">{{ $num($lateToday) }}</div>
                <div class="sa-stat-sub">Daily punctuality check</div>
            </div>
        </a>

        <a href="{{ $attendanceUrl ?? '#' }}" class="sa-stat tone-danger">
            <span class="sa-stat-icon"><i class="fas fa-user-lock"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Blocked Accounts</div>
                <div class="sa-stat-val">{{ $num($blockedCount) }}</div>
                <div class="sa-stat-sub">{{ $blockedCount > 0 ? 'Requires HR unlock review' : 'All accounts clear' }}</div>
            </div>
        </a>

        <a href="{{ $employeesUrl ?? '#' }}" class="sa-stat tone-primary">
            <span class="sa-stat-icon"><i class="fas fa-user-shield"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Permanent Staff</div>
                <div class="sa-stat-val">{{ $num($lcPermanent) }}</div>
                <div class="sa-stat-sub">{{ $permanentPct }}% confirmed workforce</div>
            </div>
        </a>

        <a href="{{ $employeesUrl ?? '#' }}" class="sa-stat tone-info">
            <span class="sa-stat-icon"><i class="fas fa-user-graduate"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Probation &amp; Interns</div>
                <div class="sa-stat-val">{{ $num($lcProbation) }} <span style="font-size:13px;font-weight:700;color:#667085;">Probation</span> / {{ $num($lcIntern) }} <span style="font-size:13px;font-weight:700;color:#667085;">Intern</span></div>
                <div class="sa-stat-sub">Non-permanent active staff</div>
            </div>
        </a>

        <a href="{{ $employeesUrl ?? '#' }}" class="sa-stat tone-purple">
            <span class="sa-stat-icon"><i class="fas fa-laptop-house"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">WFO / WFH Staff</div>
                <div class="sa-stat-val">{{ $num($wfoCount) }} <span style="font-size:13px;font-weight:700;color:#667085;">WFO</span> / {{ $num($wfhCount) }} <span style="font-size:13px;font-weight:700;color:#667085;">WFH</span></div>
                <div class="sa-stat-sub">Active work mode split</div>
            </div>
        </a>

        <a href="{{ $employeesUrl ?? '#' }}" class="sa-stat tone-warning">
            <span class="sa-stat-icon"><i class="fas fa-clipboard-check"></i></span>
            <div class="sa-stat-body">
                <div class="sa-stat-label">Pending Verifications</div>
                <div class="sa-stat-val">{{ $num($pendingProfilesCount) }} <span style="font-size:13px;font-weight:700;color:#667085;">Profiles</span> / {{ $num($pendingDocsCount) }} <span style="font-size:13px;font-weight:700;color:#667085;">Docs</span></div>
                <div class="sa-stat-sub">Awaiting HR approval</div>
            </div>
        </a>
    </div>

    {{-- 3. PRIMARY CHARTS: YEARLY ATTENDANCE TREND + DEPARTMENT HEADCOUNT DONUT --}}
    <div class="sa-row-split">
        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Yearly Attendance Trend ({{ $selectedYear }})</h3>
                    <p class="sa-panel-sub">Month-by-month Present, Late, and Absent counts across all employees.</p>
                </div>
                <span class="sa-kpi-pill" style="background: #F4F2FF; color: #4B00E8;">
                    {{ $num($yAttTotals['present'] ?? 0) }} Present &bull; {{ $num($yAttTotals['late'] ?? 0) }} Late
                </span>
            </div>
            <div id="yearlyAttendanceChart"></div>
        </div>

        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Department Distribution</h3>
                    <p class="sa-panel-sub">Active employee headcount across departments.</p>
                </div>
            </div>
            <div id="departmentDonutChart"></div>
        </div>
    </div>

    {{-- 4. SECONDARY CHARTS: YEARLY PAYROLL + YEARLY LEAVE & HIRING --}}
    <div class="sa-row-half">
        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Yearly Payroll Analysis ({{ $selectedYear }})</h3>
                    <p class="sa-panel-sub">12-month Gross Pay, Net Pay, and Deductions breakdown.</p>
                </div>
                <span class="sa-kpi-pill" style="background: #ECFDF3; color: #027A48;">
                    Gross: {{ $moneyShort($yPayTotals['gross'] ?? 0) }}
                </span>
            </div>
            <div id="yearlyPayrollChart"></div>
        </div>

        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Yearly Leave &amp; Hiring Analysis ({{ $selectedYear }})</h3>
                    <p class="sa-panel-sub">Monthly approved leaves vs. new joiners across the year.</p>
                </div>
                <span class="sa-kpi-pill" style="background: #FFFAEB; color: #B54708;">
                    {{ $yLeaveTotals['approved_days'] ?? 0 }} Leave Days
                </span>
            </div>
            <div id="yearlyLeaveChart"></div>
        </div>
    </div>

    {{-- 4B. COMPANY PROGRESS & EMPLOYEE LIFECYCLE --}}
    <div class="sa-row-split">
        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Company Progress: Joined vs. Exited ({{ $selectedYear }})</h3>
                    <p class="sa-panel-sub">Month-by-month hiring &amp; exit movement across {{ $selectedYear }}.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="sa-kpi-pill" style="background: #ECFDF3; color: #027A48;">+{{ $num($yWfTotals['joined'] ?? 0) }} Joined</span>
                    <span class="sa-kpi-pill" style="background: #FEF3F2; color: #B42318;">-{{ $num($yWfTotals['exited'] ?? 0) }} Exited</span>
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6 col-sm-3">
                    <div style="background:#F8FAFC;border:1px solid #EEF2F6;border-radius:10px;padding:10px 12px;">
                        <div class="small text-muted fw-bold">Active</div>
                        <div class="fw-bold text-dark" style="font-size:17px;">{{ $num($totalActive) }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div style="background:#F8FAFC;border:1px solid #EEF2F6;border-radius:10px;padding:10px 12px;">
                        <div class="small text-muted fw-bold">Permanent</div>
                        <div class="fw-bold" style="font-size:17px;color:#4B00E8;">{{ $num($lcPermanent) }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div style="background:#F8FAFC;border:1px solid #EEF2F6;border-radius:10px;padding:10px 12px;">
                        <div class="small text-muted fw-bold">Blocked</div>
                        <div class="fw-bold text-danger" style="font-size:17px;">{{ $num($blockedCount) }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div style="background:#F8FAFC;border:1px solid #EEF2F6;border-radius:10px;padding:10px 12px;">
                        <div class="small text-muted fw-bold">Exited</div>
                        <div class="fw-bold text-secondary" style="font-size:17px;">{{ $num($lcExitedTotal) }}</div>
                    </div>
                </div>
            </div>
            <div id="companyGrowthChart"></div>
        </div>

        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Employee Lifecycle Stages</h3>
                    <p class="sa-panel-sub">Active workforce split: Permanent ({{ $num($lcPermanent) }}), Probation ({{ $num($lcProbation) }}), Intern ({{ $num($lcIntern) }}).</p>
                </div>
            </div>
            <div id="employeeLifecycleChart"></div>
        </div>
    </div>

    {{-- 5. MONTH-BY-MONTH EXECUTIVE MATRIX (JAN - DEC) --}}
    <div class="sa-panel" style="margin-bottom: 18px;">
        <div class="sa-panel-head">
            <div>
                <h3 class="sa-panel-title">Month-by-Month Company Summary ({{ $selectedYear }})</h3>
                <p class="sa-panel-sub">Complete monthly breakdown of Attendance, Leaves, Payroll, and Workforce movement.</p>
            </div>
        </div>
        <div class="sa-matrix-wrap">
            <table class="sa-matrix-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th class="text-end">Present</th>
                        <th class="text-end">Late</th>
                        <th class="text-end">Absent / LWP</th>
                        <th class="text-end">Leaves (App / Pen)</th>
                        <th class="text-end">Gross Payroll</th>
                        <th class="text-end">Net Payroll</th>
                        <th class="text-end">Joined / Exited</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($yLabels as $idx => $mLabel)
                        @php
                            $mPres = (int) ($yAtt['present'][$idx] ?? 0);
                            $mLate = (int) ($yAtt['late'][$idx] ?? 0);
                            $mAbs = (int) ($yAtt['absent'][$idx] ?? 0);
                            $mLApp = (int) ($yLeave['approved'][$idx] ?? 0);
                            $mLPen = (int) ($yLeave['pending'][$idx] ?? 0);
                            $mGross = (float) ($yPay['gross'][$idx] ?? 0);
                            $mNet = (float) ($yPay['net'][$idx] ?? 0);
                            $mJoin = (int) ($yWf['joined'][$idx] ?? 0);
                            $mExit = (int) ($yWf['exited'][$idx] ?? 0);
                            $hasActivity = ($mPres + $mLate + $mAbs + $mLApp + $mLPen + $mGross + $mJoin + $mExit) > 0;
                        @endphp
                        <tr style="{{ $hasActivity ? '' : 'opacity: 0.55;' }}">
                            <td><strong>{{ $mLabel }} {{ $selectedYear }}</strong></td>
                            <td class="text-end text-success">{{ $num($mPres) }}</td>
                            <td class="text-end text-warning">{{ $num($mLate) }}</td>
                            <td class="text-end text-danger">{{ $num($mAbs) }}</td>
                            <td class="text-end">{{ $mLApp }} <span class="text-muted">/ {{ $mLPen }}</span></td>
                            <td class="text-end">{{ $mGross > 0 ? $money($mGross) : '—' }}</td>
                            <td class="text-end" style="color:#4B00E8;">{{ $mNet > 0 ? $money($mNet) : '—' }}</td>
                            <td class="text-end"><span class="text-success">+{{ $mJoin }}</span> <span class="text-muted">/ -{{ $mExit }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Annual Total ({{ $selectedYear }})</td>
                        <td class="text-end text-success">{{ $num($yAttTotals['present'] ?? 0) }}</td>
                        <td class="text-end text-warning">{{ $num($yAttTotals['late'] ?? 0) }}</td>
                        <td class="text-end text-danger">{{ $num($yAttTotals['absent'] ?? 0) }}</td>
                        <td class="text-end">{{ $num($yLeaveTotals['approved'] ?? 0) }} / {{ $num($yLeaveTotals['pending'] ?? 0) }}</td>
                        <td class="text-end">{{ $money($yPayTotals['gross'] ?? 0) }}</td>
                        <td class="text-end" style="color:#4B00E8;">{{ $money($yPayTotals['net'] ?? 0) }}</td>
                        <td class="text-end">+{{ $num($yWfTotals['joined'] ?? 0) }} / -{{ $num($yWfTotals['exited'] ?? 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- 6. ACTION REQUIRED & DEPARTMENT PAYROLL COST --}}
    <div class="sa-row-half">
        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Action Required</h3>
                    <p class="sa-panel-sub">Items waiting for HR / Super Admin review.</p>
                </div>
            </div>
            <div>
                @forelse($actionRequired as $act)
                    @php
                        $toneColors = [
                            'warning' => 'background:#FFFAEB;color:#B54708;',
                            'primary' => 'background:#F4F2FF;color:#4B00E8;',
                            'danger' => 'background:#FEF3F2;color:#B42318;',
                            'info' => 'background:#EFF8FF;color:#026AA2;',
                            'success' => 'background:#ECFDF3;color:#027A48;',
                        ];
                        $pillStyle = $toneColors[$act['tone'] ?? 'primary'] ?? $toneColors['primary'];
                    @endphp
                    <a href="{{ $act['url'] ?? '#' }}" class="sa-list-item">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $act['title'] ?? 'Action Item' }}</div>
                            <div class="small text-muted">{{ $act['subtitle'] ?? '' }}</div>
                        </div>
                        <span class="sa-kpi-pill" style="{{ $pillStyle }} font-size: 13px;">{{ $num($act['count'] ?? 0) }}</span>
                    </a>
                @empty
                    <div class="text-muted small py-3 text-center">No pending actions right now.</div>
                @endforelse
            </div>
        </div>

        <div class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h3 class="sa-panel-title">Department Monthly Payroll Cost (CTC)</h3>
                    <p class="sa-panel-sub">Active monthly salary budget across top departments.</p>
                </div>
            </div>
            <div id="departmentPayrollChart"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script id="data-yearly-analysis" type="application/json">@json($yearly)</script>
<script id="data-department-analytics" type="application/json">@json($deptAnalytics)</script>
<script id="data-department-payroll" type="application/json">@json($deptPayroll)</script>
<script id="data-employee-lifecycle" type="application/json">@json($lifecycleChart)</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function renderEmptyState(selector, message) {
        var el = document.querySelector(selector);
        if (!el) return;
        el.innerHTML = '<div style="height:260px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#98A2B3;font-size:13px;font-weight:600;gap:8px;"><i class="fas fa-chart-bar" style="font-size:26px;opacity:0.45;"></i><span>' + message + '</span></div>';
    }

    function formatInrShort(val) {
        var num = Number(val || 0);
        if (num >= 10000000) return '₹' + (num / 10000000).toFixed(2) + 'Cr';
        if (num >= 100000) return '₹' + (num / 100000).toFixed(1) + 'L';
        if (num >= 1000) return '₹' + (num / 1000).toFixed(0) + 'K';
        return '₹' + num.toFixed(0);
    }

    function formatInrFull(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
    }

    var yearlyData = JSON.parse(document.getElementById('data-yearly-analysis')?.textContent || '{}');
    var deptData = JSON.parse(document.getElementById('data-department-analytics')?.textContent || '{}');
    var deptPayData = JSON.parse(document.getElementById('data-department-payroll')?.textContent || '{}');

    // 1. Yearly Attendance Trend (12M Area)
    if (yearlyData.labels && yearlyData.attendance) {
        var attSum = (yearlyData.attendance.present || []).reduce((a, b) => a + Number(b || 0), 0)
            + (yearlyData.attendance.late || []).reduce((a, b) => a + Number(b || 0), 0);
        if (attSum > 0) {
            new ApexCharts(document.querySelector('#yearlyAttendanceChart'), {
                chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                series: [
                    { name: 'Present', data: yearlyData.attendance.present || [] },
                    { name: 'Late', data: yearlyData.attendance.late || [] },
                    { name: 'Absent / LWP', data: yearlyData.attendance.absent || [] }
                ],
                xaxis: { categories: yearlyData.labels, labels: { style: { fontSize: '11px', colors: '#667085' } } },
                yaxis: { labels: { style: { fontSize: '11px', colors: '#667085' } } },
                grid: { borderColor: '#EEF2F6', strokeDashArray: 4 },
                colors: ['#4B00E8', '#F79009', '#F04438'],
                stroke: { curve: 'smooth', width: 2.5 },
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.04, stops: [0, 90, 100] } },
                tooltip: { shared: true, intersect: false },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                dataLabels: { enabled: false }
            }).render();
        } else {
            renderEmptyState('#yearlyAttendanceChart', 'No attendance records found for ' + (yearlyData.year || '') + '.');
        }
    }

    // 2. Department Distribution Donut
    if (deptData.labels && deptData.labels.length > 0) {
        new ApexCharts(document.querySelector('#departmentDonutChart'), {
            chart: { type: 'donut', height: 300, fontFamily: 'Inter, sans-serif' },
            series: deptData.headcount || [],
            labels: deptData.labels,
            colors: ['#4B00E8', '#7C3AED', '#0BA5EC', '#12B76A', '#F79009', '#F04438', '#EC4899', '#6366F1', '#14B8A6', '#64748B'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            total: { show: true, label: 'Top 10 Depts', fontSize: '12px', fontWeight: 700, color: '#667085' }
                        }
                    }
                }
            },
            legend: { position: 'bottom', fontSize: '11.5px' },
            dataLabels: { enabled: false }
        }).render();
    } else {
        renderEmptyState('#departmentDonutChart', 'No department headcount data available.');
    }

    // 3. Yearly Payroll Analysis (12M Bar)
    if (yearlyData.labels && yearlyData.payroll) {
        var paySum = (yearlyData.payroll.gross || []).reduce((a, b) => a + Number(b || 0), 0);
        if (paySum > 0) {
            new ApexCharts(document.querySelector('#yearlyPayrollChart'), {
                chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                series: [
                    { name: 'Gross Pay', data: yearlyData.payroll.gross || [] },
                    { name: 'Net Pay', data: yearlyData.payroll.net || [] }
                ],
                xaxis: { categories: yearlyData.labels, labels: { style: { fontSize: '11px', colors: '#667085' } } },
                yaxis: { labels: { formatter: formatInrShort, style: { fontSize: '11px', colors: '#667085' } } },
                grid: { borderColor: '#EEF2F6', strokeDashArray: 4 },
                colors: ['#4B00E8', '#12B76A'],
                plotOptions: { bar: { borderRadius: 5, columnWidth: '52%' } },
                tooltip: { shared: true, intersect: false, y: { formatter: formatInrFull } },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                dataLabels: { enabled: false }
            }).render();
        } else {
            renderEmptyState('#yearlyPayrollChart', 'No payroll runs found for ' + (yearlyData.year || '') + '.');
        }
    }

    // 4. Yearly Leave & Hiring Analysis (12M)
    if (yearlyData.labels && yearlyData.leave) {
        var leaveSum = (yearlyData.leave.approved || []).reduce((a, b) => a + Number(b || 0), 0)
            + (yearlyData.workforce?.joined || []).reduce((a, b) => a + Number(b || 0), 0);
        if (leaveSum > 0) {
            new ApexCharts(document.querySelector('#yearlyLeaveChart'), {
                chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                series: [
                    { name: 'Approved Leaves', data: yearlyData.leave.approved || [] },
                    { name: 'Pending Leaves', data: yearlyData.leave.pending || [] },
                    { name: 'New Joiners', data: (yearlyData.workforce && yearlyData.workforce.joined) ? yearlyData.workforce.joined : [] }
                ],
                xaxis: { categories: yearlyData.labels, labels: { style: { fontSize: '11px', colors: '#667085' } } },
                yaxis: { labels: { style: { fontSize: '11px', colors: '#667085' } } },
                grid: { borderColor: '#EEF2F6', strokeDashArray: 4 },
                colors: ['#0BA5EC', '#F79009', '#12B76A'],
                plotOptions: { bar: { borderRadius: 4, columnWidth: '56%' } },
                tooltip: { shared: true, intersect: false },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                dataLabels: { enabled: false }
            }).render();
        } else {
            renderEmptyState('#yearlyLeaveChart', 'No leave or hiring records for ' + (yearlyData.year || '') + '.');
        }
    }

    // 5. Department Payroll Cost (Horizontal Bar)
    if (deptPayData.labels && deptPayData.labels.length > 0) {
        new ApexCharts(document.querySelector('#departmentPayrollChart'), {
            chart: { type: 'bar', height: 290, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
            series: [{ name: 'Monthly CTC', data: deptPayData.values || [] }],
            xaxis: { categories: deptPayData.labels, labels: { formatter: formatInrShort, style: { fontSize: '11px', colors: '#667085' } } },
            yaxis: { labels: { style: { fontSize: '11px', colors: '#344054', fontWeight: 600 } } },
            grid: { borderColor: '#EEF2F6', strokeDashArray: 4 },
            colors: ['#7C3AED'],
            plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '58%' } },
            tooltip: { y: { formatter: formatInrFull } },
            dataLabels: { enabled: false }
        }).render();
    } else {
        renderEmptyState('#departmentPayrollChart', 'No active salary structures found.');
    }
    // 6. Company Progress: Joined vs Exited (12M)
    if (yearlyData.labels && yearlyData.workforce) {
        var wfMoveSum = (yearlyData.workforce.joined || []).reduce((a, b) => a + Number(b || 0), 0)
            + (yearlyData.workforce.exited || []).reduce((a, b) => a + Number(b || 0), 0);
        if (wfMoveSum > 0) {
            new ApexCharts(document.querySelector('#companyGrowthChart'), {
                chart: { type: 'bar', height: 250, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                series: [
                    { name: 'Joined', data: yearlyData.workforce.joined || [] },
                    { name: 'Exited', data: yearlyData.workforce.exited || [] }
                ],
                xaxis: { categories: yearlyData.labels, labels: { style: { fontSize: '11px', colors: '#667085' } } },
                yaxis: { labels: { style: { fontSize: '11px', colors: '#667085' } } },
                grid: { borderColor: '#EEF2F6', strokeDashArray: 4 },
                colors: ['#12B76A', '#F04438'],
                plotOptions: { bar: { borderRadius: 5, columnWidth: '50%' } },
                tooltip: { shared: true, intersect: false },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                dataLabels: { enabled: false }
            }).render();
        } else {
            renderEmptyState('#companyGrowthChart', 'No joiner or exit movements recorded in ' + (yearlyData.year || '') + '.');
        }
    }

    // 7. Employee Lifecycle Stages Donut
    var lcData = JSON.parse(document.getElementById('data-employee-lifecycle')?.textContent || '{}');
    if (lcData.labels && lcData.labels.length > 0) {
        new ApexCharts(document.querySelector('#employeeLifecycleChart'), {
            chart: { type: 'donut', height: 300, fontFamily: 'Inter, sans-serif' },
            series: lcData.values || [],
            labels: lcData.labels,
            colors: ['#4B00E8', '#F79009', '#0BA5EC', '#12B76A', '#F04438'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            total: { show: true, label: 'Workforce', fontSize: '12px', fontWeight: 700, color: '#667085' }
                        }
                    }
                }
            },
            legend: { position: 'bottom', fontSize: '12px' },
            dataLabels: { enabled: false }
        }).render();
    } else {
        renderEmptyState('#employeeLifecycleChart', 'No employee lifecycle data available.');
    }
});
</script>
@endsection
