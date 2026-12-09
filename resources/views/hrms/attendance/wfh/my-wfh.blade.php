@extends('layouts.panel', ['accesses' => $accesses ?? [], 'active' => $active ?? 'attendance'])

@section('_head')
@include('hrms.enterprise-payroll.partials.styles')
@endsection

@section('_content')
<div class="ep-page">
    <div class="ep-hero">
        <div>
            <div class="ep-kicker"><i class="fas fa-home"></i> Attendance & Time Tracking</div>
            <h1>My WFH Requests</h1>
            <p>Apply and manage your Work From Home requests, check monthly quota, and track approval stages.</p>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #ECFDF3; color: #027A48;">
        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #FEF3F2; color: #B42318;">
        <i class="fas fa-exclamation-circle mr-2"></i> {{ $errors->first() }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif

    @if($isPermanentWfh ?? false)
    <div class="alert alert-info border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #EFF8FF; color: #175CD3;">
        <div class="d-flex align-items-center">
            <i class="fas fa-info-circle fa-2x mr-3"></i>
            <div>
                <h5 class="mb-1 font-weight-bold">Permanent Work From Home Employee</h5>
                <p class="mb-0">You are assigned as a Permanent Work From Home employee. No WFH approval or request is required to mark WFH attendance.</p>
            </div>
        </div>
    </div>
    @else
    <div class="row ep-metrics-grid">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="ep-metric-card border-bottom-primary" style="height:115px;">
                <div class="ep-metric-icon" style="background:#F4F2FF;color:var(--orb-primary);"><i class="fas fa-calendar-alt"></i></div>
                <div class="ep-metric-content">
                    <div class="ep-metric-label">Monthly WFH Limit</div>
                    <div class="ep-metric-value">{{ $balance['monthly_limit'] ?? 0 }} Days</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="ep-metric-card border-bottom-warning" style="height:115px;">
                <div class="ep-metric-icon" style="background:#FFFAEB;color:#B54708;"><i class="fas fa-hourglass-half"></i></div>
                <div class="ep-metric-content">
                    <div class="ep-metric-label">Used This Month</div>
                    <div class="ep-metric-value">{{ $balance['used'] ?? 0 }} Days</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="ep-metric-card border-bottom-success" style="height:115px;">
                <div class="ep-metric-icon" style="background:#ECFDF3;color:#027A48;"><i class="fas fa-check-circle"></i></div>
                <div class="ep-metric-content">
                    <div class="ep-metric-label">Remaining Quota</div>
                    <div class="ep-metric-value">{{ $balance['remaining'] ?? 0 }} Days</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="ep-metric-card border-bottom-primary" style="height:115px;">
                <div class="ep-metric-icon" style="background:#EEF4FF;color:#175CD3;"><i class="fas fa-building"></i></div>
                <div class="ep-metric-content">
                    <div class="ep-metric-label">Non-Quota Approved</div>
                    <div class="ep-metric-value">{{ $balance['non_quota_approved'] ?? 0 }} Days</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="ep-card">
        <div class="ep-table-header">
            <div class="ep-table-head-left">
                <div class="ep-icon-box"><i class="fas fa-home"></i></div>
                <div>
                    <h5 class="ep-table-title">My WFH Request History</h5>
                    <p class="ep-table-subtitle">Apply for new WFH requests or check status and details of previous requests.</p>
                </div>
            </div>
            @if(! ($isPermanentWfh ?? false))
            <div>
                <button type="button" class="ep-btn ep-btn-gradient" data-toggle="modal" data-target="#applyWfhModal">
                    <i class="fas fa-plus-circle"></i> Request WFH
                </button>
            </div>
            @endif
        </div>

        @php
            $isCustomDateRange = ($selectedMonth ?? '') === 'custom' || request('month') === 'custom' || request()->filled('from') || request()->filled('to');
        @endphp
        <style>
            .wfh-filter-grid {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-end;
                gap: 12px;
            }
            .wfh-filter-item {
                flex: 1 1 150px;
                min-width: 0;
            }
            .wfh-filter-item.wfh-filter-year {
                flex: 0 1 115px;
            }
            .wfh-filter-item.wfh-filter-month {
                flex: 1 1 170px;
            }
            .wfh-filter-item.wfh-filter-date {
                flex: 1 1 150px;
            }
            .wfh-filter-actions {
                flex: 0 0 auto;
                display: flex;
                align-items: center;
                gap: 8px;
                min-width: 155px;
            }
            .wfh-filter-grid label {
                display: block;
                margin-bottom: 6px;
                font-size: 11px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                color: #64748B;
            }
            @media (max-width: 991px) {
                .wfh-filter-item,
                .wfh-filter-item.wfh-filter-year,
                .wfh-filter-item.wfh-filter-month,
                .wfh-filter-item.wfh-filter-date {
                    flex: 1 1 calc(50% - 8px);
                }
                .wfh-filter-actions {
                    flex: 1 1 100%;
                }
            }
            @media (max-width: 575px) {
                .wfh-filter-item,
                .wfh-filter-item.wfh-filter-year,
                .wfh-filter-item.wfh-filter-month,
                .wfh-filter-item.wfh-filter-date,
                .wfh-filter-actions {
                    flex: 1 1 100%;
                }
            }
        </style>
        <div class="ep-card-filters">
            <form method="GET" action="{{ route('hrms.attendance.my-wfh.index') }}" class="ep-form">
                <div class="wfh-filter-grid">
                    <div class="wfh-filter-item wfh-filter-year">
                        <label>Year</label>
                        <select name="year" id="wfhYearSelect" class="form-control select2-searchable" data-allow-clear="false" style="height: 42px; border-radius: 12px;">
                            <option value="all" @selected(($selectedYear ?? '') === 'all')>All Years</option>
                            @foreach(get_filter_years(0, 1) as $y)
                                <option value="{{ $y }}" @selected((string) ($selectedYear ?? now('Asia/Kolkata')->year) === (string) $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wfh-filter-item wfh-filter-month">
                        <label>Month</label>
                        <select name="month" id="wfhMonthSelect" class="form-control select2-searchable" data-allow-clear="false" style="height: 42px; border-radius: 12px;">
                            <option value="all" @selected(($selectedMonth ?? '') === 'all')>All Months</option>
                            <option value="custom" @selected($isCustomDateRange)>Custom Date Range</option>
                            @foreach(get_filter_months(false) as $num => $fullMonthName)
                                <option value="{{ $num }}" @selected(!$isCustomDateRange && (string) ($selectedMonth ?? now('Asia/Kolkata')->month) === (string) $num)>{{ $fullMonthName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wfh-filter-item">
                        <label>Status</label>
                        <select name="status" class="form-control select2-searchable" style="height: 42px; border-radius: 12px;">
                            <option value="">All Status</option>
                            @foreach(['pending','manager_approved','hr_approved','approved','rejected','cancelled'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wfh-filter-item">
                        <label>Reason Category</label>
                        <select name="reason_category" class="form-control select2-searchable" style="height: 42px; border-radius: 12px;">
                            <option value="">All Reason</option>
                            @foreach(['normal','personal_reason','internet_issue','electricity_issue','other'] as $r)
                            <option value="{{ $r }}" @selected(request('reason_category') === $r)>{{ ucwords(str_replace('_', ' ', $r)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wfh-filter-item wfh-filter-date wfh-custom-date-filter {{ $isCustomDateRange ? '' : 'd-none' }}">
                        <label>Date From</label>
                        <x-form.date-picker name="from" id="wfh_filter_from" :value="request('from')" placeholder="dd-mm-yyyy" class="form-control" style="height: 42px; border-radius: 12px;" />
                    </div>
                    <div class="wfh-filter-item wfh-filter-date wfh-custom-date-filter {{ $isCustomDateRange ? '' : 'd-none' }}">
                        <label>Date To</label>
                        <x-form.date-picker name="to" id="wfh_filter_to" :value="request('to')" placeholder="dd-mm-yyyy" class="form-control" style="height: 42px; border-radius: 12px;" />
                    </div>
                    <div class="wfh-filter-actions">
                        <button type="submit" class="btn text-white font-weight-bold shadow-sm d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%); border: none; height: 42px; border-radius: 12px; flex: 1; padding: 0 16px;" title="Search Filters">
                            <i class="fas fa-search mr-1"></i> Search
                        </button>
                        <a href="{{ route('hrms.attendance.my-wfh.index') }}" class="btn btn-outline-secondary font-weight-bold d-flex align-items-center justify-content-center shadow-sm" style="border-radius: 12px; height: 42px; width: 42px; flex-shrink: 0;" title="Reset All Filters">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="ep-card-body p-0">
            <div class="ep-table-wrap">
                <table class="table ep-table">
                    <thead>
                        <tr>
                            <th>S.No.</th>
                            <th>Date Range</th>
                            <th>Working Days</th>
                            <th>Source</th>
                            <th>Request Type</th>
                            <th>Reason Category</th>
                            <th>Quota Impact</th>
                            <th>Payroll Impact</th>
                            <th>Status</th>
                            <th>Approved By</th>
                            <th>Submitted At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                        <tr>
                            <td>{{ $loop->iteration + ($rows->currentPage() - 1) * $rows->perPage() }}</td>
                            <td><strong>{{ $row->date_range_label ?? \Carbon\Carbon::parse($row->request_date)->format('d M Y') }}</strong></td>
                            <td><span class="ep-badge ep-badge-primary">{{ $row->working_days ?? 1 }} Days</span></td>
                            <td>{{ $row->source_label ?? 'Employee Requested' }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $row->request_type)) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $row->reason_category)) }}</td>
                            <td>
                                <span class="ep-badge {{ $row->counts_in_monthly_quota ? 'ep-badge-warning' : 'ep-badge-primary' }}">
                                    {{ $row->counts_in_monthly_quota ? 'Counts in Quota' : 'Non-Quota' }}
                                </span>
                            </td>
                            <td>
                                <span class="ep-badge {{ $row->payroll_impact === 'lwp' ? 'ep-badge-danger' : 'ep-badge-success' }}">
                                    {{ strtoupper($row->payroll_impact === 'lwp' ? 'LWP' : 'None') }}
                                </span>
                            </td>
                            <td><span class="ep-badge {{ in_array($row->status, ['pending','manager_approved','hr_approved']) ? 'ep-badge-warning' : (in_array($row->status, ['approved']) ? 'ep-badge-success' : 'ep-badge-danger') }}">{{ ucwords(str_replace('_', ' ', $row->status)) }}</span></td>
                            <td>{{ $row->approved_by_label ?? '-' }}</td>
                            <td>{{ !empty($row->created_at) ? \Carbon\Carbon::parse($row->created_at)->format('d M Y h:i A') : '-' }}</td>
                            <td>
                                <div class="dropdown wfh-action-dropdown">
                                    <button class="wfh-action-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Actions">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right wfh-action-menu">
                                        <button type="button" class="dropdown-item js-view-details" data-row='@json($row)'>
                                            <i class="fas fa-eye text-primary"></i>
                                            <span>View Details</span>
                                        </button>
                                        @if(in_array($row->status, ['pending','manager_approved']))
                                        <div class="dropdown-divider my-1"></div>
                                        <form method="POST" action="{{ route('hrms.attendance.my-wfh.cancel', ['id' => $row->id]) }}" class="d-block m-0" onsubmit="return confirm('Are you sure you want to cancel this request?');">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="fas fa-times-circle"></i>
                                                <span>Cancel Request</span>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="12" class="text-center py-4">No WFH requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $rows->withQueryString()->links('vendor.pagination.orbo') }}</div>
</div>

<style>
    #applyWfhModal .modal-dialog {
        max-width: 540px !important;
        margin: 1.75rem auto !important;
    }
    #applyWfhModal .modal-content {
        overflow: hidden !important;
        border-radius: 24px !important;
    }
    #applyWfhModal .ep-modal-body {
        padding: 22px 24px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 16px !important;
        overflow-x: hidden !important;
    }
    #applyWfhModal .ep-form-group {
        margin: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 7px !important;
        position: relative !important;
    }
    #applyWfhModal .ep-form-group label,
    #applyWfhModal .ep-date-group label {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #475467 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        margin: 0 !important;
        display: block !important;
        line-height: 1.3 !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single {
        height: 42px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 9px !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 12px !important;
        background: #fff !important;
        transition: border-color 0.2s ease !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px !important;
        padding-left: 0 !important;
        color: #101828 !important;
        font-size: 13px !important;
        font-weight: 500 !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        right: 10px !important;
    }
    #applyWfhModal .select2-container.select2-invalid .select2-selection {
        border-color: #EF4444 !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
    }
    #applyWfhModal textarea.form-control {
        border: 1px solid #D0D5DD !important;
        border-radius: 9px !important;
        font-size: 13px !important;
        padding: 10px 12px !important;
        min-height: 85px !important;
        box-sizing: border-box !important;
    }
    #applyWfhModal .orbo-date-picker {
        height: 42px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 9px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        padding: 8px 12px !important;
        box-sizing: border-box !important;
    }
</style>

<div class="modal fade" id="applyWfhModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('hrms.attendance.my-wfh.apply') }}" class="modal-content ep-form border-0 shadow-lg">
            @csrf
            <div class="ep-modal-header">
                <h5 class="modal-title">Request Work From Home</h5>
                <p>Submit a WFH request range for manager and HR approval.</p>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="ep-modal-body">
                <div class="row m-0" style="gap: 12px 0;">
                    <div class="col-12 col-sm-6 pr-sm-2 pl-0 ep-date-group">
                        <label>From Date <span class="text-danger">*</span></label>
                        <input type="text" data-date-picker name="from_date" id="wfh_from_date" class="form-control orbo-date-picker" placeholder="dd-mm-yyyy" required value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-12 col-sm-6 pl-sm-2 pr-0 ep-date-group">
                        <label>To Date <span class="text-danger">*</span></label>
                        <input type="text" data-date-picker name="to_date" id="wfh_to_date" class="form-control orbo-date-picker" placeholder="dd-mm-yyyy" required value="{{ date('Y-m-d') }}">
                    </div>
                </div>

                <div id="wfh_calc_box" class="p-3 d-none" style="background:#F8F9FA; border-radius:10px; border:1px solid #E9ECEF;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-primary font-weight-bold" id="wfh_calc_period" style="font-size:13px;">Requested Period</strong>
                        <span class="badge badge-primary font-weight-bold" id="wfh_calc_total">0 Days</span>
                    </div>
                    <div class="row text-center small">
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 11px;">Working Days</div>
                            <strong class="text-success font-weight-bold" style="font-size:16px;" id="wfh_calc_working">0</strong>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 11px;">Weekly Off</div>
                            <strong class="text-warning font-weight-bold" style="font-size:16px;" id="wfh_calc_weekoff">0</strong>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 11px;">Holidays</div>
                            <strong class="text-info font-weight-bold" style="font-size:16px;" id="wfh_calc_holiday">0</strong>
                        </div>
                    </div>
                    <div class="mt-2 text-center text-dark font-weight-bold pt-2 border-top" style="font-size: 12px;">
                        Actual WFH Days: <span class="text-success font-weight-bold" id="wfh_calc_actual">0</span>
                    </div>
                </div>

                <div class="ep-form-group">
                    <label>Reason Category <span class="text-danger">*</span></label>
                    <select name="reason_category" id="wfh_reason_category" class="form-control select2-modal-searchable" required style="width: 100%;">
                        <option value="" disabled selected>-- Select WFH Reason Category --</option>
                        <option value="personal_reason">Personal / Family Work</option>
                        <option value="health_medical">Health & Medical Care</option>
                        <option value="commute_disruption">Commute & Transport Disruption</option>
                        <option value="home_maintenance">Home Maintenance & Delivery</option>
                        <option value="severe_weather">Severe Weather / Local Disruption</option>
                        <option value="focused_work">Deep Focused Project Work</option>
                        <option value="other">Other Valid Reason</option>
                    </select>
                </div>

                <div class="ep-form-group">
                    <label>Reason Description <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="reason" rows="3" required placeholder="Describe your reason for requesting WFH..."></textarea>
                </div>
            </div>
            <div class="ep-modal-footer">
                <button type="button" class="ep-modal-btn ep-modal-btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="ep-modal-btn ep-modal-btn-primary"><i class="fas fa-check mr-1"></i> Submit Request</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="wfhDetailsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content wfh-details-content border-0">
            <div class="wfh-details-header">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div class="wfh-details-icon">
                        <i class="fas fa-laptop-house"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0 text-white font-weight-bold">WFH Request Details</h5>
                        <p class="mb-0 text-white-50" style="font-size: 12px;">Complete request summary, days breakdown, and approval timeline.</p>
                    </div>
                </div>
                <button type="button" class="wfh-details-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="wfh-details-body">
                {{-- Days Breakdown Strip --}}
                <div class="wfh-days-strip mb-3">
                    <div class="wfh-day-tile">
                        <span class="wfh-day-lbl">Calendar Days</span>
                        <strong class="wfh-day-val" id="d_total_days">-</strong>
                    </div>
                    <div class="wfh-day-tile wfh-day-accent">
                        <span class="wfh-day-lbl">Working Days</span>
                        <strong class="wfh-day-val" id="d_working_days">-</strong>
                    </div>
                    <div class="wfh-day-tile">
                        <span class="wfh-day-lbl">Weekends</span>
                        <strong class="wfh-day-val" id="d_weekoff_days">-</strong>
                    </div>
                    <div class="wfh-day-tile">
                        <span class="wfh-day-lbl">Holidays</span>
                        <strong class="wfh-day-val" id="d_holiday_days">-</strong>
                    </div>
                </div>

                {{-- Application Overview Card --}}
                <div class="wfh-info-card mb-3">
                    <div class="wfh-info-head">
                        <i class="fas fa-file-alt text-primary"></i>
                        <span>Application Overview</span>
                    </div>
                    <div class="wfh-info-grid">
                        <div class="wfh-info-item"><span class="wfh-info-lbl">From Date</span><strong id="d_from_date">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">To Date</span><strong id="d_to_date">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Request Type</span><strong id="d_type">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Reason Category</span><strong id="d_reason_cat">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Quota Impact</span><strong id="d_quota">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Payroll Impact</span><strong id="d_payroll">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Assigned By</span><strong id="d_assigned_by">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">LWP Reason</span><strong id="d_lwp_reason">-</strong></div>
                        <div class="wfh-info-item wfh-span-2"><span class="wfh-info-lbl">Reason</span><strong id="d_reason">-</strong></div>
                        <div class="wfh-info-item wfh-span-2"><span class="wfh-info-lbl">Remarks</span><strong id="d_remarks">-</strong></div>
                    </div>
                </div>

                {{-- Status & Approval History Card --}}
                <div class="wfh-info-card mb-0">
                    <div class="wfh-info-head">
                        <i class="fas fa-history text-primary"></i>
                        <span>Status &amp; Approval History</span>
                    </div>
                    <div class="wfh-info-grid">
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Applied Date</span><strong id="d_applied_at">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Current Status</span><strong id="d_status">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Manager Approved At</span><strong id="d_mgr_at">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">HR Approved At</span><strong id="d_hr_at">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Rejected At</span><strong id="d_rej_at">-</strong></div>
                        <div class="wfh-info-item"><span class="wfh-info-lbl">Rejection Reason</span><strong id="d_rej_reason">-</strong></div>
                    </div>
                </div>
            </div>

            <div class="wfh-details-footer">
                <button type="button" class="btn btn-light font-weight-bold px-4" data-dismiss="modal" style="border-radius: 10px; border: 1px solid #E2E8F0; color: #334155;">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .wfh-action-btn {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .wfh-action-btn:hover {
        background: #EEF2FF;
        border-color: rgba(75, 0, 232, 0.25);
        color: var(--orb-primary, #4B00E8);
    }
    .wfh-action-menu {
        border: 1px solid #E2E8F0 !important;
        border-radius: 14px !important;
        padding: 6px !important;
        min-width: 170px !important;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14) !important;
    }
    .wfh-action-menu .dropdown-item {
        border-radius: 9px;
        padding: 8px 12px;
        font-size: 12.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
        color: #334155;
    }
    .wfh-action-menu .dropdown-item:hover {
        background: #F8FAFC;
    }

    .wfh-details-content {
        border-radius: 22px !important;
        overflow: hidden !important;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22) !important;
    }
    .wfh-details-header {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .wfh-details-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }
    .wfh-details-close {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        font-size: 20px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.18s ease;
    }
    .wfh-details-close:hover {
        background: rgba(255, 255, 255, 0.28);
    }
    .wfh-details-body {
        padding: 20px 24px;
        background: #F8FAFC;
        max-height: 70vh;
        overflow-y: auto;
    }
    .wfh-days-strip {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }
    .wfh-day-tile {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 12px 14px;
        text-align: center;
    }
    .wfh-day-tile.wfh-day-accent {
        border-color: rgba(75, 0, 232, 0.25);
        background: linear-gradient(180deg, #F5F3FF 0%, #FFFFFF 100%);
    }
    .wfh-day-lbl {
        display: block;
        font-size: 10.5px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748B;
        margin-bottom: 4px;
    }
    .wfh-day-val {
        font-size: 18px;
        font-weight: 850;
        color: #0F172A;
    }
    .wfh-day-tile.wfh-day-accent .wfh-day-val {
        color: var(--orb-primary, #4B00E8);
    }
    .wfh-info-card {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 16px 18px;
    }
    .wfh-info-head {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 800;
        color: #0F172A;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid #F1F5F9;
    }
    .wfh-info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px 16px;
    }
    .wfh-info-item {
        min-width: 0;
    }
    .wfh-info-item.wfh-span-2 {
        grid-column: 1 / -1;
    }
    .wfh-info-lbl {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: #64748B;
        margin-bottom: 3px;
    }
    .wfh-info-item strong {
        font-size: 13px;
        font-weight: 700;
        color: #1E293B;
        word-break: break-word;
    }
    .wfh-details-footer {
        background: #ffffff;
        border-top: 1px solid #E2E8F0;
        padding: 14px 24px;
        display: flex;
        justify-content: flex-end;
    }
    @media (max-width: 575px) {
        .wfh-days-strip {
            grid-template-columns: repeat(2, 1fr);
        }
        .wfh-info-grid {
            grid-template-columns: 1fr;
        }
        .wfh-info-item.wfh-span-2 {
            grid-column: auto;
        }
    }
</style>
@endsection

@section('_script')
<script>
    (function() {
        document.querySelectorAll('.js-view-details').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var row = JSON.parse(this.getAttribute('data-row') || '{}');
                var fmt = function(v) { return (v !== null && v !== undefined && String(v).trim() !== '') ? String(v) : '-'; };
                document.getElementById('d_from_date').textContent = fmt(row.from_date_formatted || row.request_date);
                document.getElementById('d_to_date').textContent = fmt(row.to_date_formatted || row.from_date_formatted || row.request_date);
                document.getElementById('d_total_days').textContent = fmt(row.total_days || 1) + ' Days';
                document.getElementById('d_working_days').textContent = fmt(row.working_days || 1) + ' Days';
                document.getElementById('d_weekoff_days').textContent = fmt(row.weekoff_days || 0) + ' Days';
                document.getElementById('d_holiday_days').textContent = fmt(row.holiday_days || 0) + ' Days';
                document.getElementById('d_type').textContent = fmt((row.request_type || '').replaceAll('_', ' '));
                document.getElementById('d_reason_cat').textContent = fmt((row.reason_category || '').replaceAll('_', ' '));
                document.getElementById('d_reason').textContent = fmt(row.reason);
                document.getElementById('d_quota').textContent = row.counts_in_monthly_quota ? 'Counts in Quota' : 'Non-Quota';
                document.getElementById('d_payroll').textContent = fmt((row.payroll_impact || 'none').toUpperCase());
                document.getElementById('d_lwp_reason').textContent = fmt(row.lwp_reason);
                document.getElementById('d_assigned_by').textContent = fmt(row.assigned_by_label);
                document.getElementById('d_remarks').textContent = fmt(row.remarks);
                document.getElementById('d_applied_at').textContent = fmt(row.created_at);
                document.getElementById('d_status').textContent = fmt((row.status || '').replaceAll('_', ' '));
                document.getElementById('d_mgr_at').textContent = fmt(row.manager_approved_at);
                document.getElementById('d_hr_at').textContent = fmt(row.hr_approved_at);
                document.getElementById('d_rej_at').textContent = fmt(row.rejected_at);
                document.getElementById('d_rej_reason').textContent = fmt(row.rejection_reason);
                $('#wfhDetailsModal').modal('show');
            });
        });

        var calcWfhDays = function() {
            var fromEl = document.getElementById('wfh_from_date');
            var toEl = document.getElementById('wfh_to_date');
            if (!fromEl || !toEl) return;
            var from = fromEl.value;
            var to = toEl.value;
            if (!from || !to) return;

            fetch("{{ route('hrms.attendance.my-wfh.calculate-days') }}?from_date=" + from + "&to_date=" + to)
                .then(function(res) { return res.json(); })
                .then(function(res) {
                    if (res.status && res.data) {
                        var d = res.data;
                        document.getElementById('wfh_calc_period').textContent = d.period_label;
                        document.getElementById('wfh_calc_total').textContent = d.total_days + ' Total Days';
                        document.getElementById('wfh_calc_working').textContent = d.working_days;
                        document.getElementById('wfh_calc_weekoff').textContent = d.weekoff_days;
                        document.getElementById('wfh_calc_holiday').textContent = d.holiday_days;
                        document.getElementById('wfh_calc_actual').textContent = d.actual_wfh_days;
                        document.getElementById('wfh_calc_box').classList.remove('d-none');
                    }
                })
                .catch(function(e) { console.error(e); });
        };
        var fromInput = document.getElementById('wfh_from_date');
        var toInput = document.getElementById('wfh_to_date');
        if (fromInput && toInput) {
            fromInput.addEventListener('change', calcWfhDays);
            toInput.addEventListener('change', calcWfhDays);
            calcWfhDays();
        }

        var wfhMonthEl = document.getElementById('wfhMonthSelect');
        var wfhCustomDateEls = document.querySelectorAll('.wfh-custom-date-filter');
        var wfhFromFilter = document.getElementById('wfh_filter_from');
        var wfhToFilter = document.getElementById('wfh_filter_to');

        function toggleWfhCustomDates(isCustom) {
            wfhCustomDateEls.forEach(function(el) {
                el.classList.toggle('d-none', !isCustom);
            });
            if (!isCustom) {
                if (wfhFromFilter) wfhFromFilter.value = '';
                if (wfhToFilter) wfhToFilter.value = '';
            }
        }

        if (wfhMonthEl) {
            $(wfhMonthEl).on('change', function() {
                toggleWfhCustomDates($(this).val() === 'custom');
            });
        }

        $('#applyWfhModal').on('shown.bs.modal', function() {
            if (typeof $.fn.select2 !== 'undefined') {
                $(this).find('.select2-searchable').select2({
                    dropdownParent: $('#applyWfhModal'),
                    width: '100%'
                });
            }
            calcWfhDays();
        });

        $('#applyWfhModal form').on('submit', function(e) {
            var $cat = $(this).find('select[name="reason_category"]');
            if ($cat.length && !$cat.val()) {
                e.preventDefault();
                var $container = $cat.next('.select2-container');
                $container.addClass('select2-invalid');
                $cat.select2('open');
                return false;
            }
        });

        $('#applyWfhModal select[name="reason_category"]').on('change.select2 change', function() {
            if ($(this).val()) {
                $(this).next('.select2-container').removeClass('select2-invalid');
            }
        });
    })();
</script>
@endsection
