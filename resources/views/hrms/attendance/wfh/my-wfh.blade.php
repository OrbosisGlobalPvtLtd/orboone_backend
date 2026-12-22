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
                                        @if(strtolower((string) $row->status) === 'pending')
                                        <button type="button" class="dropdown-item js-edit-my-wfh" data-row='@json($row)'>
                                            <i class="fas fa-edit text-info"></i>
                                            <span>Edit Request</span>
                                        </button>
                                        @endif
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
            {{ $rows->withQueryString()->links('vendor.pagination.orbo') }}
        </div>
    </div>
</div>

<style>
    #applyWfhModal .modal-dialog,
    #editMyWfhModal .modal-dialog {
        max-width: 540px !important;
        margin: 1.75rem auto !important;
    }
    #applyWfhModal .modal-content,
    #editMyWfhModal .modal-content {
        overflow: hidden !important;
        border-radius: 24px !important;
    }
    #applyWfhModal .ep-modal-body,
    #editMyWfhModal .ep-modal-body {
        padding: 22px 24px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 16px !important;
        overflow-x: hidden !important;
    }
    #applyWfhModal .ep-form-group,
    #editMyWfhModal .ep-form-group {
        margin: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 7px !important;
        position: relative !important;
    }
    #applyWfhModal .ep-form-group label,
    #applyWfhModal .ep-date-group label,
    #editMyWfhModal .ep-form-group label,
    #editMyWfhModal .ep-date-group label {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #475467 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        margin: 0 !important;
        display: block !important;
        line-height: 1.3 !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single,
    #editMyWfhModal .select2-container--default .select2-selection--single {
        height: 42px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 9px !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 12px !important;
        background: #fff !important;
        transition: border-color 0.2s ease !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single .select2-selection__rendered,
    #editMyWfhModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px !important;
        padding-left: 0 !important;
        color: #101828 !important;
        font-size: 13px !important;
        font-weight: 500 !important;
    }
    #applyWfhModal .select2-container--default .select2-selection--single .select2-selection__arrow,
    #editMyWfhModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        right: 10px !important;
    }
    #applyWfhModal .select2-container.select2-invalid .select2-selection,
    #editMyWfhModal .select2-container.select2-invalid .select2-selection {
        border-color: #EF4444 !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
    }
    #applyWfhModal textarea.form-control,
    #editMyWfhModal textarea.form-control {
        border: 1px solid #D0D5DD !important;
        border-radius: 9px !important;
        font-size: 13px !important;
        padding: 10px 12px !important;
        min-height: 85px !important;
        box-sizing: border-box !important;
    }
    #applyWfhModal .orbo-date-picker,
    #editMyWfhModal .orbo-date-picker {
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
                    <select name="reason_category" id="wfh_reason_category" class="form-control select2-searchable" required style="width: 100%;">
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

<div class="modal fade" id="editMyWfhModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <form id="editMyWfhForm" method="POST" action="" class="modal-content ep-form border-0 shadow-lg">
            @csrf
            <div class="ep-modal-header">
                <h5 class="modal-title">Edit WFH Request</h5>
                <p>Update dates or reason for your pending Work From Home request.</p>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="ep-modal-body">
                <div class="row m-0" style="gap: 12px 0;">
                    <div class="col-12 col-sm-6 pr-sm-2 pl-0 ep-date-group">
                        <label>From Date <span class="text-danger">*</span></label>
                        <input type="text" data-date-picker name="from_date" id="edit_wfh_from_date" class="form-control orbo-date-picker" placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12 col-sm-6 pl-sm-2 pr-0 ep-date-group">
                        <label>To Date <span class="text-danger">*</span></label>
                        <input type="text" data-date-picker name="to_date" id="edit_wfh_to_date" class="form-control orbo-date-picker" placeholder="dd-mm-yyyy" required>
                    </div>
                </div>

                <div id="edit_wfh_calc_box" class="p-3" style="background:#F8F9FA; border-radius:10px; border:1px solid #E9ECEF;">
                    <div id="edit_wfh_calc_loading" class="text-center text-muted py-2 d-none" style="font-size: 13px;">
                        <i class="fas fa-spinner fa-spin mr-2 text-primary"></i> Calculating WFH days...
                    </div>
                    <div id="edit_wfh_calc_error" class="text-center text-danger py-2 d-none" style="font-size: 12.5px; font-weight: 600;"></div>
                    <div id="edit_wfh_calc_content">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-primary font-weight-bold" id="edit_wfh_calc_period" style="font-size:13px;">Requested Period</strong>
                            <span class="badge badge-primary font-weight-bold" id="edit_wfh_calc_total">0 Days</span>
                        </div>
                        <div class="row text-center small">
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 11px;">Working Days</div>
                                <strong class="text-success font-weight-bold" style="font-size:16px;" id="edit_wfh_calc_working">0</strong>
                            </div>
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 11px;">Weekly Off</div>
                                <strong class="text-warning font-weight-bold" style="font-size:16px;" id="edit_wfh_calc_weekoff">0</strong>
                            </div>
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 11px;">Holidays</div>
                                <strong class="text-info font-weight-bold" style="font-size:16px;" id="edit_wfh_calc_holiday">0</strong>
                            </div>
                        </div>
                        <div class="mt-2 text-center text-dark font-weight-bold pt-2 border-top" style="font-size: 12px;">
                            Actual WFH Days: <span class="text-success font-weight-bold" id="edit_wfh_calc_actual">0</span>
                        </div>
                    </div>
                </div>

                <div class="ep-form-group">
                    <label>Reason Category <span class="text-danger">*</span></label>
                    <select name="reason_category" id="edit_wfh_reason_category" class="form-control select2-searchable" data-allow-clear="true" data-placeholder="-- Select WFH Reason Category --" required style="width: 100%;">
                        <option value=""></option>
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
                    <textarea class="form-control" name="reason" id="edit_wfh_reason" rows="3" required placeholder="Describe your reason for requesting WFH..."></textarea>
                </div>
            </div>
            <div class="ep-modal-footer">
                <button type="button" class="ep-modal-btn ep-modal-btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" id="editWfhSubmitBtn" class="ep-modal-btn ep-modal-btn-primary"><i class="fas fa-save mr-1"></i> Update Request</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="wfhDetailsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content wfh-details-content border-0">
            <div class="wfh-details-header">
                <div class="d-flex align-items-center" style="gap: 14px; min-width: 0;">
                    <div class="wfh-details-icon">
                        <i class="fas fa-laptop-house"></i>
                    </div>
                    <div style="min-width: 0;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <h5 class="modal-title mb-0 text-white font-weight-bold">WFH Request Details</h5>
                            <span id="d_header_status" class="wfh-status-pill">Pending</span>
                        </div>
                        <p class="mb-0 text-white-50 mt-1" id="d_header_range" style="font-size: 12.5px; font-weight: 500;">Complete request summary, days breakdown, and approval timeline.</p>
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
                        <span class="wfh-day-lbl"><i class="far fa-calendar-alt mr-1"></i>Calendar</span>
                        <strong class="wfh-day-val" id="d_total_days">-</strong>
                    </div>
                    <div class="wfh-day-tile wfh-day-accent">
                        <span class="wfh-day-lbl"><i class="fas fa-briefcase mr-1"></i>Working</span>
                        <strong class="wfh-day-val" id="d_working_days">-</strong>
                    </div>
                    <div class="wfh-day-tile wfh-day-warn">
                        <span class="wfh-day-lbl"><i class="fas fa-mug-hot mr-1"></i>Weekends</span>
                        <strong class="wfh-day-val" id="d_weekoff_days">-</strong>
                    </div>
                    <div class="wfh-day-tile wfh-day-info">
                        <span class="wfh-day-lbl"><i class="fas fa-umbrella-beach mr-1"></i>Holidays</span>
                        <strong class="wfh-day-val" id="d_holiday_days">-</strong>
                    </div>
                </div>

                <div class="wfh-details-columns">
                    {{-- Left: Application Overview Card --}}
                    <div class="wfh-info-card mb-0">
                        <div class="wfh-info-head">
                            <i class="fas fa-file-alt text-primary"></i>
                            <span>Application Overview</span>
                        </div>

                        <div class="wfh-date-banner mb-3">
                            <div class="wfh-date-col">
                                <span class="wfh-info-lbl mb-1"><i class="far fa-calendar-alt text-primary mr-1"></i>From Date</span>
                                <strong id="d_from_date">-</strong>
                            </div>
                            <div class="wfh-date-arrow"><i class="fas fa-arrow-right"></i></div>
                            <div class="wfh-date-col text-right">
                                <span class="wfh-info-lbl mb-1"><i class="far fa-calendar-check text-primary mr-1"></i>To Date</span>
                                <strong id="d_to_date">-</strong>
                            </div>
                        </div>

                        <div class="wfh-info-grid">
                            <div class="wfh-info-item wfh-ov-tile">
                                <span class="wfh-info-lbl"><i class="fas fa-laptop-house text-info mr-1"></i>Request Type</span>
                                <strong id="d_type">-</strong>
                            </div>
                            <div class="wfh-info-item wfh-ov-tile">
                                <span class="wfh-info-lbl"><i class="fas fa-tag text-warning mr-1"></i>Reason Category</span>
                                <strong id="d_reason_cat">-</strong>
                            </div>
                            <div class="wfh-info-item wfh-ov-tile">
                                <span class="wfh-info-lbl"><i class="fas fa-chart-pie text-primary mr-1"></i>Quota Impact</span>
                                <div class="mt-1" id="d_quota">-</div>
                            </div>
                            <div class="wfh-info-item wfh-ov-tile">
                                <span class="wfh-info-lbl"><i class="fas fa-wallet text-success mr-1"></i>Payroll Impact</span>
                                <div class="mt-1" id="d_payroll">-</div>
                            </div>
                            <div class="wfh-info-item wfh-ov-tile d-none" id="d_assigned_by_wrap">
                                <span class="wfh-info-lbl"><i class="fas fa-user-tie text-primary mr-1"></i>Assigned By</span>
                                <strong id="d_assigned_by">-</strong>
                            </div>
                            <div class="wfh-info-item wfh-ov-tile d-none" id="d_lwp_reason_wrap">
                                <span class="wfh-info-lbl"><i class="fas fa-exclamation-triangle text-danger mr-1"></i>LWP Reason</span>
                                <strong id="d_lwp_reason">-</strong>
                            </div>
                            <div class="wfh-info-item wfh-span-2">
                                <span class="wfh-info-lbl"><i class="fas fa-align-left text-primary mr-1"></i>Reason Description</span>
                                <div class="wfh-reason-box" id="d_reason">-</div>
                            </div>
                            <div class="wfh-info-item wfh-span-2 d-none" id="d_remarks_wrap">
                                <span class="wfh-info-lbl"><i class="fas fa-comment-dots text-info mr-1"></i>Remarks</span>
                                <div class="wfh-reason-box" id="d_remarks">-</div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Status & Approval Timeline Card --}}
                    <div class="wfh-info-card wfh-timeline-card mb-0">
                        <div>
                            <div class="wfh-info-head justify-content-between">
                                <div class="d-flex align-items-center" style="gap: 8px;">
                                    <i class="fas fa-stream text-primary"></i>
                                    <span>Approval Timeline</span>
                                </div>
                                <span id="d_status_badge" class="ep-badge ep-badge-warning">Pending</span>
                            </div>

                            <div class="wfh-timeline">
                                <div class="wfh-tl-step is-done" id="d_tl_submitted">
                                    <div class="wfh-tl-dot"><i class="fas fa-paper-plane"></i></div>
                                    <div class="wfh-tl-content">
                                        <div class="wfh-tl-title">Request Submitted</div>
                                        <div class="wfh-tl-meta" id="d_applied_at">-</div>
                                    </div>
                                </div>
                                <div class="wfh-tl-step" id="d_tl_manager">
                                    <div class="wfh-tl-dot"><i class="fas fa-user-check"></i></div>
                                    <div class="wfh-tl-content">
                                        <div class="wfh-tl-title">Manager Review</div>
                                        <div class="wfh-tl-meta" id="d_mgr_at">Awaiting review</div>
                                    </div>
                                </div>
                                <div class="wfh-tl-step" id="d_tl_hr">
                                    <div class="wfh-tl-dot"><i class="fas fa-shield-alt"></i></div>
                                    <div class="wfh-tl-content">
                                        <div class="wfh-tl-title">HR Final Approval</div>
                                        <div class="wfh-tl-meta" id="d_hr_at">Awaiting HR approval</div>
                                    </div>
                                </div>
                            </div>

                            <div id="d_rejection_box" class="wfh-rejection-box mt-3 d-none">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <strong class="text-danger" style="font-size: 12.5px;"><i class="fas fa-times-circle mr-1"></i> Rejection Details</strong>
                                    <span class="text-muted" style="font-size: 11.5px;" id="d_rej_at">-</span>
                                </div>
                                <div id="d_rej_reason" style="font-size: 13px; color: #7F1D1D; font-weight: 600;">-</div>
                            </div>
                        </div>

                        <div class="wfh-tl-note mt-3" id="d_tl_note">
                            <i class="fas fa-info-circle text-primary mt-1"></i>
                            <span id="d_tl_note_text">Pending approval. You can edit or cancel this request anytime before it is approved.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wfh-details-footer justify-content-between">
                <div class="text-muted small font-weight-bold d-none d-sm-flex align-items-center" id="d_footer_hint" style="gap: 6px; font-size: 12px;">
                    <i class="fas fa-shield-alt text-primary"></i>
                    <span id="d_footer_hint_text">Editable while status is Pending</span>
                </div>
                <div class="d-flex align-items-center ml-auto" style="gap: 10px;">
                    <button type="button" id="d_edit_shortcut_btn" class="ep-modal-btn ep-modal-btn-primary d-none">
                        <i class="fas fa-edit mr-1"></i> Edit Request
                    </button>
                    <button type="button" class="btn btn-light font-weight-bold px-4" data-dismiss="modal" style="border-radius: 10px; border: 1px solid #E2E8F0; color: #334155;">
                        Close
                    </button>
                </div>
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
        z-index: 1060 !important;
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
        padding: 16px 22px;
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
        padding: 16px 22px;
        background: #F8FAFC;
        max-height: 72vh;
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
        align-items: center;
        gap: 10px;
    }
    .wfh-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        background: rgba(255, 255, 255, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.38);
        color: #ffffff;
    }
    .wfh-day-tile {
        position: relative;
        overflow: hidden;
        border-top: 3px solid #94A3B8;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .wfh-day-tile.wfh-day-accent {
        border-top-color: var(--orb-primary, #4B00E8);
    }
    .wfh-day-tile.wfh-day-warn {
        border-color: rgba(217, 119, 6, 0.22);
        border-top: 3px solid #D97706;
        background: linear-gradient(180deg, #FFFBEB 0%, #FFFFFF 100%);
    }
    .wfh-day-tile.wfh-day-warn .wfh-day-val {
        color: #B45309;
    }
    .wfh-day-tile.wfh-day-info {
        border-color: rgba(2, 132, 199, 0.22);
        border-top: 3px solid #0284C7;
        background: linear-gradient(180deg, #F0F9FF 0%, #FFFFFF 100%);
    }
    .wfh-day-tile.wfh-day-info .wfh-day-val {
        color: #0369A1;
    }
    .wfh-timeline-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .wfh-tl-note {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 11px 13px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        line-height: 1.45;
    }
    #wfhDetailsModal .modal-dialog {
        max-width: 880px !important;
        margin: 2rem auto !important;
        min-height: calc(100% - 4rem) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #wfhDetailsModal .modal-content {
        width: 100% !important;
    }
    .wfh-details-columns {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 14px;
        align-items: stretch;
    }
    .wfh-date-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: linear-gradient(135deg, #F8FAFF 0%, #F5F3FF 100%);
        border: 1px solid rgba(75, 0, 232, 0.14);
        border-radius: 12px;
        padding: 11px 16px;
    }
    .wfh-date-col strong {
        font-size: 14px;
        font-weight: 800;
        color: #0F172A;
    }
    .wfh-date-arrow {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 1px solid rgba(75, 0, 232, 0.18);
        color: var(--orb-primary, #4B00E8);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(75, 0, 232, 0.08);
    }
    @media (max-width: 767px) {
        .wfh-details-columns {
            grid-template-columns: 1fr;
        }
    }
    .wfh-ov-tile {
        background: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 12px;
        padding: 10px 13px;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .wfh-ov-tile:hover {
        border-color: #CBD5E1;
        background: #FFFFFF;
    }
    .wfh-reason-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-left: 3px solid var(--orb-primary, #4B00E8);
        border-radius: 10px;
        padding: 11px 14px;
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
        line-height: 1.55;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .wfh-timeline {
        display: flex;
        flex-direction: column;
        gap: 16px;
        position: relative;
        padding-left: 0;
    }
    .wfh-tl-step {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        position: relative;
    }
    .wfh-tl-step:not(:last-child)::after {
        content: '';
        position: absolute;
        left: 15px;
        top: 32px;
        bottom: -16px;
        width: 2px;
        background: #E2E8F0;
    }
    .wfh-tl-step.is-done:not(:last-child)::after {
        background: linear-gradient(180deg, var(--orb-primary, #4B00E8), #CBD5E1);
    }
    .wfh-tl-dot {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #F1F5F9;
        border: 2px solid #CBD5E1;
        color: #64748B;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .wfh-tl-step.is-done .wfh-tl-dot {
        background: #EEF2FF;
        border-color: var(--orb-primary, #4B00E8);
        color: var(--orb-primary, #4B00E8);
    }
    .wfh-tl-step.is-rejected .wfh-tl-dot {
        background: #FEF2F2;
        border-color: #EF4444;
        color: #DC2626;
    }
    .wfh-tl-title {
        font-size: 13px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.25;
    }
    .wfh-tl-meta {
        font-size: 12px;
        font-weight: 600;
        color: #64748B;
        margin-top: 2px;
    }
    .wfh-rejection-box {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 12px;
        padding: 12px 14px;
    }
    .wfh-details-body::-webkit-scrollbar {
        width: 6px;
    }
    .wfh-details-body::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 999px;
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
        var currentDetailsRow = null;
        var titleCase = function(s) {
            return String(s || '')
                .replaceAll('_', ' ')
                .replace(/\b\w/g, function(l) { return l.toUpperCase(); })
                .replace(/\bWfh\b/g, 'WFH')
                .replace(/\bLwp\b/g, 'LWP');
        };
        var formatDateTime = function(val) {
            if (!val) return '';
            var d = new Date(val);
            if (isNaN(d.getTime())) return String(val);
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' +
                   d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
        };
        var dayText = function(n) {
            var num = parseInt(n || 0, 10);
            return num + (num === 1 ? ' Day' : ' Days');
        };

        document.querySelectorAll('.js-view-details').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var row = JSON.parse(this.getAttribute('data-row') || '{}');
                currentDetailsRow = row;
                var fmt = function(v) { return (v !== null && v !== undefined && String(v).trim() !== '') ? String(v) : '-'; };

                var fromLbl = fmt(row.from_date_formatted || row.request_date);
                var toLbl = fmt(row.to_date_formatted || row.from_date_formatted || row.request_date);
                document.getElementById('d_from_date').textContent = fromLbl;
                document.getElementById('d_to_date').textContent = toLbl;
                document.getElementById('d_header_range').textContent = (fromLbl === toLbl) ? fromLbl : (fromLbl + ' – ' + toLbl);

                var statusRaw = String(row.status || 'pending').toLowerCase();
                var statusLabel = titleCase(statusRaw);
                document.getElementById('d_header_status').textContent = statusLabel;

                var badgeEl = document.getElementById('d_status_badge');
                badgeEl.textContent = statusLabel;
                badgeEl.className = 'ep-badge ' + (
                    statusRaw === 'approved' ? 'ep-badge-success' :
                    (['pending', 'manager_approved', 'hr_approved'].indexOf(statusRaw) !== -1 ? 'ep-badge-warning' : 'ep-badge-danger')
                );

                document.getElementById('d_total_days').textContent = dayText(row.total_days || 1);
                document.getElementById('d_working_days').textContent = dayText(row.working_days || 1);
                document.getElementById('d_weekoff_days').textContent = dayText(row.weekoff_days || 0);
                document.getElementById('d_holiday_days').textContent = dayText(row.holiday_days || 0);
                document.getElementById('d_type').textContent = fmt(titleCase(row.request_type));
                document.getElementById('d_reason_cat').textContent = fmt(titleCase(row.reason_category));
                document.getElementById('d_reason').textContent = fmt(row.reason);

                document.getElementById('d_quota').innerHTML = row.counts_in_monthly_quota
                    ? '<span class="ep-badge ep-badge-warning">Counts in Quota</span>'
                    : '<span class="ep-badge ep-badge-primary">Non-Quota</span>';

                var isLwp = String(row.payroll_impact || 'none').toLowerCase() === 'lwp';
                document.getElementById('d_payroll').innerHTML = isLwp
                    ? '<span class="ep-badge ep-badge-danger">LWP</span>'
                    : '<span class="ep-badge ep-badge-success">None (Paid)</span>';

                var assignedWrap = document.getElementById('d_assigned_by_wrap');
                if (row.assigned_by_label && row.assigned_by_label !== '-') {
                    document.getElementById('d_assigned_by').textContent = row.assigned_by_label;
                    assignedWrap.classList.remove('d-none');
                } else {
                    assignedWrap.classList.add('d-none');
                }

                var lwpWrap = document.getElementById('d_lwp_reason_wrap');
                if (row.lwp_reason && String(row.lwp_reason).trim() !== '') {
                    document.getElementById('d_lwp_reason').textContent = row.lwp_reason;
                    lwpWrap.classList.remove('d-none');
                } else {
                    lwpWrap.classList.add('d-none');
                }

                var remarksWrap = document.getElementById('d_remarks_wrap');
                if (row.remarks && String(row.remarks).trim() !== '') {
                    document.getElementById('d_remarks').textContent = row.remarks;
                    remarksWrap.classList.remove('d-none');
                } else {
                    remarksWrap.classList.add('d-none');
                }

                document.getElementById('d_applied_at').textContent = formatDateTime(row.created_at) || '-';

                var mgrStep = document.getElementById('d_tl_manager');
                var hrStep = document.getElementById('d_tl_hr');
                mgrStep.className = 'wfh-tl-step';
                hrStep.className = 'wfh-tl-step';

                if (row.manager_approved_at) {
                    mgrStep.classList.add('is-done');
                    document.getElementById('d_mgr_at').textContent = 'Approved on ' + formatDateTime(row.manager_approved_at);
                } else if (statusRaw === 'rejected' || statusRaw === 'cancelled') {
                    mgrStep.classList.add('is-rejected');
                    document.getElementById('d_mgr_at').textContent = statusLabel;
                } else {
                    document.getElementById('d_mgr_at').textContent = 'Pending manager review';
                }

                if (row.hr_approved_at) {
                    hrStep.classList.add('is-done');
                    document.getElementById('d_hr_at').textContent = 'Approved on ' + formatDateTime(row.hr_approved_at);
                } else if (statusRaw === 'rejected' || statusRaw === 'cancelled') {
                    hrStep.classList.add('is-rejected');
                    document.getElementById('d_hr_at').textContent = statusLabel;
                } else {
                    document.getElementById('d_hr_at').textContent = 'Pending HR approval';
                }

                var rejBox = document.getElementById('d_rejection_box');
                if (row.rejected_at || (row.rejection_reason && String(row.rejection_reason).trim() !== '')) {
                    document.getElementById('d_rej_at').textContent = formatDateTime(row.rejected_at) || '-';
                    document.getElementById('d_rej_reason').textContent = fmt(row.rejection_reason);
                    rejBox.classList.remove('d-none');
                } else {
                    rejBox.classList.add('d-none');
                }

                var editShortcut = document.getElementById('d_edit_shortcut_btn');
                if (editShortcut) {
                    editShortcut.classList.toggle('d-none', statusRaw !== 'pending');
                }

                var tlNoteText = document.getElementById('d_tl_note_text');
                var footerHint = document.getElementById('d_footer_hint_text');
                if (statusRaw === 'pending') {
                    if (tlNoteText) tlNoteText.textContent = 'Pending approval. You can edit or cancel this request anytime before it is approved.';
                    if (footerHint) footerHint.textContent = 'Editable while status is Pending';
                } else if (statusRaw === 'approved') {
                    if (tlNoteText) tlNoteText.textContent = 'This WFH request has been approved and synced with attendance.';
                    if (footerHint) footerHint.textContent = 'Approved request (read-only)';
                } else if (statusRaw === 'rejected') {
                    if (tlNoteText) tlNoteText.textContent = 'This WFH request was rejected. Please review the rejection reason above.';
                    if (footerHint) footerHint.textContent = 'Rejected request (read-only)';
                } else if (statusRaw === 'cancelled') {
                    if (tlNoteText) tlNoteText.textContent = 'This WFH request was cancelled.';
                    if (footerHint) footerHint.textContent = 'Cancelled request (read-only)';
                } else {
                    if (tlNoteText) tlNoteText.textContent = 'Request is currently in review (' + statusLabel + ').';
                    if (footerHint) footerHint.textContent = 'Status: ' + statusLabel;
                }

                $('#wfhDetailsModal').modal('show');
            });
        });

        var editShortcutBtn = document.getElementById('d_edit_shortcut_btn');
        if (editShortcutBtn) {
            editShortcutBtn.addEventListener('click', function() {
                if (!currentDetailsRow) return;
                $('#wfhDetailsModal').modal('hide');
                var targetBtn = document.querySelector('.js-edit-my-wfh[data-row]') ? Array.prototype.find.call(
                    document.querySelectorAll('.js-edit-my-wfh'),
                    function(el) {
                        try { return JSON.parse(el.getAttribute('data-row') || '{}').id === currentDetailsRow.id; }
                        catch (e) { return false; }
                    }
                ) : null;
                if (targetBtn) {
                    setTimeout(function() { targetBtn.click(); }, 180);
                }
            });
        }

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

        var editCalcAbort = null;
        var calcEditWfhDays = function() {
            var fromEl = document.getElementById('edit_wfh_from_date');
            var toEl = document.getElementById('edit_wfh_to_date');
            var boxEl = document.getElementById('edit_wfh_calc_box');
            var loadingEl = document.getElementById('edit_wfh_calc_loading');
            var contentEl = document.getElementById('edit_wfh_calc_content');
            var errorEl = document.getElementById('edit_wfh_calc_error');
            if (!fromEl || !toEl || !boxEl) return;
            var from = fromEl.value;
            var to = toEl.value;
            if (!from || !to) return;

            if (editCalcAbort) {
                editCalcAbort.abort();
            }
            editCalcAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;

            boxEl.classList.remove('d-none');
            if (loadingEl) loadingEl.classList.remove('d-none');
            if (contentEl) contentEl.classList.add('d-none');
            if (errorEl) {
                errorEl.classList.add('d-none');
                errorEl.textContent = '';
            }

            fetch("{{ route('hrms.attendance.my-wfh.calculate-days') }}?from_date=" + encodeURIComponent(from) + "&to_date=" + encodeURIComponent(to), {
                signal: editCalcAbort ? editCalcAbort.signal : undefined
            })
                .then(function(res) { return res.json(); })
                .then(function(res) {
                    if (loadingEl) loadingEl.classList.add('d-none');
                    if (res.status && res.data) {
                        var d = res.data;
                        document.getElementById('edit_wfh_calc_period').textContent = d.period_label;
                        document.getElementById('edit_wfh_calc_total').textContent = d.total_days + ' Total Days';
                        document.getElementById('edit_wfh_calc_working').textContent = d.working_days;
                        document.getElementById('edit_wfh_calc_weekoff').textContent = d.weekoff_days;
                        document.getElementById('edit_wfh_calc_holiday').textContent = d.holiday_days;
                        document.getElementById('edit_wfh_calc_actual').textContent = d.actual_wfh_days;
                        if (contentEl) contentEl.classList.remove('d-none');
                    } else if (errorEl) {
                        errorEl.textContent = res.message || 'Unable to calculate days for selected range.';
                        errorEl.classList.remove('d-none');
                    }
                })
                .catch(function(e) {
                    if (e && e.name === 'AbortError') return;
                    if (loadingEl) loadingEl.classList.add('d-none');
                    if (errorEl) {
                        errorEl.textContent = 'Unable to calculate days right now.';
                        errorEl.classList.remove('d-none');
                    }
                    console.error(e);
                });
        };

        var editFromInput = document.getElementById('edit_wfh_from_date');
        var editToInput = document.getElementById('edit_wfh_to_date');
        if (editFromInput && editToInput) {
            editFromInput.addEventListener('change', calcEditWfhDays);
            editToInput.addEventListener('change', calcEditWfhDays);
        }

        var editForm = document.getElementById('editMyWfhForm');
        document.querySelectorAll('.js-edit-my-wfh').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (!editForm) return;
                var row = JSON.parse(this.getAttribute('data-row') || '{}');
                editForm.action = "{{ route('hrms.attendance.my-wfh.update', ['id' => '__ID__']) }}".replace('__ID__', row.id);

                var fromDate = (row.from_date_iso || row.from_date || row.request_date || '').toString().slice(0, 10);
                var toDate = (row.to_date_iso || row.to_date || fromDate || '').toString().slice(0, 10);

                if (editFromInput) {
                    editFromInput.value = fromDate;
                    if (editFromInput._flatpickr) editFromInput._flatpickr.setDate(fromDate, false);
                }
                if (editToInput) {
                    editToInput.value = toDate;
                    if (editToInput._flatpickr) editToInput._flatpickr.setDate(toDate, false);
                }

                var catSelect = document.getElementById('edit_wfh_reason_category');
                if (catSelect) {
                    var catVal = row.reason_category || '';
                    if (catVal && !catSelect.querySelector('option[value="' + catVal + '"]')) {
                        var opt = document.createElement('option');
                        opt.value = catVal;
                        opt.textContent = catVal.replaceAll('_', ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); });
                        catSelect.appendChild(opt);
                    }
                    catSelect.value = catVal;
                    $(catSelect).trigger('change');
                }

                var reasonInput = document.getElementById('edit_wfh_reason');
                if (reasonInput) {
                    reasonInput.value = row.reason || '';
                }

                calcEditWfhDays();
                $('#editMyWfhModal').modal('show');
            });
        });

        $('#editMyWfhModal form').on('submit', function(e) {
            var $cat = $(this).find('select[name="reason_category"]');
            if ($cat.length && !$cat.val()) {
                e.preventDefault();
                var $container = $cat.next('.select2-container');
                $container.addClass('select2-invalid');
                if (typeof $.fn.select2 !== 'undefined') {
                    $cat.select2('open');
                }
                return false;
            }
            var submitBtn = document.getElementById('editWfhSubmitBtn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Updating...';
            }
        });

        $('#editMyWfhModal select[name="reason_category"]').on('change.select2 change', function() {
            if ($(this).val()) {
                $(this).next('.select2-container').removeClass('select2-invalid');
            }
        });

        // Prevent action dropdown menu from being clipped by .ep-table-wrap overflow
        $(document).on('shown.bs.dropdown', '.wfh-action-dropdown', function() {
            var $dropdown = $(this);
            var $btn = $dropdown.find('.wfh-action-btn');
            var $menu = $dropdown.find('.wfh-action-menu');
            if (!$btn.length || !$menu.length) return;

            $menu.data('orig-parent', $dropdown);
            $dropdown.data('detached-menu', $menu);
            $('body').append($menu);

            var rect = $btn[0].getBoundingClientRect();
            var menuEl = $menu[0];
            menuEl.style.setProperty('position', 'fixed', 'important');
            menuEl.style.setProperty('top', '0px', 'important');
            menuEl.style.setProperty('left', '0px', 'important');
            menuEl.style.setProperty('right', 'auto', 'important');
            menuEl.style.setProperty('bottom', 'auto', 'important');
            menuEl.style.setProperty('transform', 'none', 'important');
            menuEl.style.setProperty('margin', '0', 'important');
            menuEl.style.setProperty('z-index', '9999', 'important');

            var menuW = $menu.outerWidth() || 180;
            var menuH = $menu.outerHeight() || 140;
            var spaceBelow = window.innerHeight - rect.bottom;
            var topPos = (spaceBelow >= menuH + 10 || spaceBelow >= rect.top)
                ? (rect.bottom + 6)
                : Math.max(8, rect.top - menuH - 6);
            var leftPos = Math.max(8, Math.min(rect.right - menuW, window.innerWidth - menuW - 8));

            menuEl.style.setProperty('top', topPos + 'px', 'important');
            menuEl.style.setProperty('left', leftPos + 'px', 'important');
        });

        $(document).on('hide.bs.dropdown', '.wfh-action-dropdown', function() {
            var $dropdown = $(this);
            var $menu = $dropdown.data('detached-menu') || $dropdown.find('.wfh-action-menu');
            if (!$menu.length) return;

            var menuEl = $menu[0];
            menuEl.style.removeProperty('position');
            menuEl.style.removeProperty('top');
            menuEl.style.removeProperty('left');
            menuEl.style.removeProperty('right');
            menuEl.style.removeProperty('bottom');
            menuEl.style.removeProperty('transform');
            menuEl.style.removeProperty('margin');
            menuEl.style.removeProperty('z-index');

            $dropdown.append($menu);
            $dropdown.removeData('detached-menu');
        });

        $('.ep-table-wrap').on('scroll', function() {
            $('.wfh-action-dropdown.show .wfh-action-btn').dropdown('hide');
        });
    })();
</script>
@endsection
