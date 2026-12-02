@extends('layouts.panel', ['accesses' => $accesses ?? [], 'active' => $active ?? 'enterprise_payroll'])
@php
    $isSuperAdmin = auth()->user() && method_exists(auth()->user(), 'isSuperAdmin') ? auth()->user()->isSuperAdmin() : false;
@endphp

@section('_head')
@include('hrms.enterprise-payroll.partials.styles')
<style>
    .ss-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }
    @media (max-width: 1199px) {
        .ss-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575px) {
        .ss-kpi-grid { grid-template-columns: 1fr; }
    }
    .ss-kpi-card {
        position: relative;
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 18px;
        padding: 18px 20px 16px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .ss-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
    }
    .ss-kpi-card::after {
        content: "";
        position: absolute;
        top: -22px;
        right: -22px;
        width: 82px;
        height: 82px;
        border-radius: 50%;
        background: var(--ss-accent, #4B00E8);
        opacity: 0.09;
        pointer-events: none;
    }
    .ss-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        position: relative;
        z-index: 1;
    }
    .ss-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        background: var(--ss-soft, rgba(75, 0, 232, 0.1));
        color: var(--ss-accent, #4B00E8);
        flex-shrink: 0;
    }
    .ss-kpi-value {
        font-size: 26px;
        font-weight: 800;
        line-height: 1.1;
        color: #0F172A;
        letter-spacing: -0.02em;
        text-align: right;
    }
    .ss-kpi-label {
        margin-top: 12px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748B;
        position: relative;
        z-index: 1;
    }
    .ss-kpi-bar {
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 0;
        height: 3px;
        border-radius: 999px;
        background: var(--ss-bar, var(--ss-accent, #4B00E8));
    }
</style>
@endsection

@section('_content')
<div class="ep-page">
    <div class="ep-hero">
        <div>
            <div class="ep-kicker"><i class="fas fa-layer-group"></i> Enterprise Payroll</div>
            <h1>Salary Structures</h1>
            <p>Maintain effective dated salary structures using employee records and approved CTC components.</p>
        </div>
    </div>

    @include('hrms.enterprise-payroll.partials.flash')

    <div class="ss-kpi-grid">
        <div class="ss-kpi-card" style="--ss-accent: #10B981; --ss-soft: rgba(16, 185, 129, 0.12);">
            <div class="ss-kpi-top">
                <div class="ss-kpi-icon"><i class="fas fa-check-circle"></i></div>
                <div class="ss-kpi-value">{{ number_format((int) ($stats['active'] ?? 0)) }}</div>
            </div>
            <div class="ss-kpi-label">Active Structures</div>
            <div class="ss-kpi-bar"></div>
        </div>
        <div class="ss-kpi-card" style="--ss-accent: #6D28D9; --ss-soft: rgba(109, 40, 217, 0.11);">
            <div class="ss-kpi-top">
                <div class="ss-kpi-icon"><i class="fas fa-user-tie"></i></div>
                <div class="ss-kpi-value">{{ number_format((int) ($stats['permanent'] ?? 0)) }}</div>
            </div>
            <div class="ss-kpi-label">Permanent Active</div>
            <div class="ss-kpi-bar"></div>
        </div>
        <div class="ss-kpi-card" style="--ss-accent: #64748B; --ss-soft: rgba(100, 116, 139, 0.12);">
            <div class="ss-kpi-top">
                <div class="ss-kpi-icon"><i class="fas fa-history"></i></div>
                <div class="ss-kpi-value">{{ number_format((int) ($stats['inactive'] ?? 0)) }}</div>
            </div>
            <div class="ss-kpi-label">Inactive / Revised</div>
            <div class="ss-kpi-bar"></div>
        </div>
        <div class="ss-kpi-card" style="--ss-accent: {{ $branding['primary_color'] ?? '#4B00E8' }}; --ss-soft: rgba(75, 0, 232, 0.1); --ss-bar: linear-gradient(90deg, {{ $branding['primary_color'] ?? '#4B00E8' }}, {{ $branding['secondary_color'] ?? '#EC4899' }});">
            <div class="ss-kpi-top">
                <div class="ss-kpi-icon"><i class="fas fa-rupee-sign"></i></div>
                <div class="ss-kpi-value">₹{{ number_format((float) ($stats['monthly_ctc_sum'] ?? 0), 0) }}</div>
            </div>
            <div class="ss-kpi-label">Active Monthly CTC</div>
            <div class="ss-kpi-bar"></div>
        </div>
    </div>

    <div class="ep-card">
        <!-- Table Card Header -->
        <div class="ep-table-header">
            <div class="ep-table-head-left">
                <div class="ep-icon-box"><i class="fas fa-layer-group"></i></div>
                <div>
                    <h5 class="ep-table-title">Salary Structures</h5>
                    <p class="ep-table-subtitle">Monitor and maintain effective dated salary structures assigned to employees.</p>
                </div>
            </div>
            <div class="ep-hero-actions">
                @if($canManage)
                    <button class="ep-btn ep-btn-gradient" data-toggle="modal" data-target="#salaryStructureModal"><i class="fas fa-plus"></i> Add Structure</button>
                @endif
            </div>
        </div>

        <!-- Attached Filters -->
        <div class="ep-card-filters">
            <form method="GET" action="{{ route('enterprise-payroll.salary-structures.index') }}" class="row align-items-end ep-form" id="filterForm">
                <div class="col-lg-4 col-md-6 mb-2 mb-lg-0">
                    <label>Employee</label>
                    <select name="employee_id" class="form-control select2-searchable">
                        <option value="">All Employees</option>
                        @foreach(($filterEmployees ?? $employees) as $employee)
                            <option value="{{ $employee->id }}" {{ (string) request('employee_id') === (string) $employee->id ? 'selected' : '' }}>{{ $employee->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                    <label>Stage</label>
                    <select name="stage" class="form-control select2-searchable">
                        <option value="">All Stages</option>
                        <option value="probation" {{ request('stage') == 'probation' ? 'selected' : '' }}>Probation</option>
                        <option value="permanent" {{ request('stage') == 'permanent' ? 'selected' : '' }}>Permanent</option>
                        <option value="internship" {{ request('stage') == 'internship' ? 'selected' : '' }}>Internship</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                    <label>Status</label>
                    <select name="status" class="form-control select2-searchable">
                        <option value="all" {{ in_array(($selectedStatus ?? 'active'), ['all', ''], true) ? 'selected' : '' }}>All Status</option>
                        <option value="active" {{ ($selectedStatus ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ ($selectedStatus ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive / Revised</option>
                        <option value="exited" {{ ($selectedStatus ?? 'active') === 'exited' ? 'selected' : '' }}>Exited Employees (Old / All)</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 d-flex align-items-center" style="gap: 8px;">
                    <button type="submit" class="ep-btn ep-btn-gradient flex-fill"><i class="fas fa-search"></i> Search</button>
                    <a href="{{ route('enterprise-payroll.salary-structures.index') }}" class="ep-btn ep-btn-light"><i class="fas fa-sync-alt"></i> Reset</a>
                </div>
            </form>
        </div>

        <div class="ep-card-body p-0">
            <div class="ep-table-wrap">
                <table class="table ep-table js-orb-datatable">
                    <thead>
                        <tr>
                            <th>S.No.</th>
                            <th>Employee</th>
                            <th>Stage</th>
                            <th>Source</th>
                            <th>Sync Ref</th>
                            <th class="text-right">Monthly CTC</th>
                            <th class="text-right">Annual CTC</th>
                            <th>Effective From</th>
                            <th>Effective To</th>
                            <th>Status</th>
                            <th>Revision Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(!empty($rows) && count($rows) > 0)
                            @foreach($rows as $row)
                                @php
                                    $stageKey = strtolower((string) ($row->stage ?? ''));
                                    $stageBadgeClass = $stageKey === 'permanent'
                                        ? 'ep-badge-success'
                                        : ($stageKey === 'probation' ? 'ep-badge-warning' : 'ep-badge-info');
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-weight-semibold text-dark">{{ $row->employee_display_name }}</td>
                                    <td><span class="ep-badge {{ $stageBadgeClass }}">{{ ucfirst(str_replace('_', ' ', $row->stage ?? '-')) }}</span></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $row->source ?? 'Manual')) }}</td>
                                    <td><span class="text-muted small">{{ $row->sync_reference_type ?? '-' }}</span></td>
                                    <td class="text-right font-weight-bold text-primary">₹{{ number_format((float) $row->monthly_ctc, 2) }}</td>
                                    <td class="text-right text-dark">₹{{ number_format((float) $row->annual_ctc, 2) }}</td>
                                    <td>{{ optional(\Carbon\Carbon::parse($row->effective_from))->format('d M Y') }}</td>
                                    <td>{{ $row->effective_to ? \Carbon\Carbon::parse($row->effective_to)->format('d M Y') : '-' }}</td>
                                    <td>@include('hrms.enterprise-payroll.partials.status-badge', ['status' => $row->status])</td>
                                    <td><span class="text-muted small" title="{{ $row->revision_reason ?? '' }}">{{ Str::limit($row->revision_reason ?? '-', 30) }}</span></td>
                                    <td>
                                        <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                            @if($isSuperAdmin || $canManage)
                                                <button class="ep-btn ep-btn-light" style="height: 30px; padding: 0 10px;" data-toggle="modal" data-target="#editModal{{ $row->id }}" title="Edit"><i class="fas fa-edit text-primary"></i></button>
                                                @if($isSuperAdmin && strtolower((string) $row->status) === 'active')
                                                <button class="ep-btn ep-btn-light" style="height: 30px; padding: 0 10px;" data-toggle="modal" data-target="#deactivateModal{{ $row->id }}" title="Deactivate"><i class="fas fa-ban text-danger"></i></button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if($canManage)
    <div class="modal fade" id="salaryStructureModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('enterprise-payroll.salary-structures.store') }}" class="modal-content ep-form ep-modal-content-scrollable border-0 shadow-lg">
                @csrf
                <div class="ep-modal-header">
                    <h5 class="modal-title">Add Salary Structure</h5>
                    <p>Configure employee salary breakdown and payroll settings.</p>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="ep-modal-body">
                    
                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-user-tie"></i> Employee & Salary Info</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Employee</label><select name="employee_id" class="form-control select2-searchable" required><option value="">Select Employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->display_name }}</option>@endforeach</select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Annual CTC</label><input type="number" step="0.01" name="annual_ctc" class="form-control" required></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Monthly CTC</label><input type="number" step="0.01" name="monthly_ctc" class="form-control"></div></div>
                            <div class="col-md-6 mb-3 mb-md-0"><div class="ep-form-group"><label>Effective From</label><x-form.date-picker name="effective_from" placeholder="dd-mm-yyyy" required="required" /></div></div>
                            <div class="col-md-6"><div class="ep-form-group"><label>Effective To</label><x-form.date-picker name="effective_to" placeholder="dd-mm-yyyy" /></div></div>
                        </div>
                    </div>

                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-coins"></i> DB-Driven Earnings Split</div>
                        <p class="mb-0">Components are calculated from the effective salary component rules. Current default: Basic {{ $componentRulePreview['basic'] }}%, HRA {{ $componentRulePreview['hra'] }}%, Special Allowance {{ $componentRulePreview['special_allowance'] }}%.</p>
                    </div>

                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-hand-holding-usd"></i> Deductions</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Other Deduction Monthly</label><input type="number" step="0.01" name="other_deduction_monthly" class="form-control"></div></div>
                            <div class="col-md-8"><small class="text-muted">PT, PF, ESI and TDS are calculated centrally from policy, employee eligibility and effective DB tax rules; they are not fixed in salary structure.</small></div>
                        </div>
                    </div>

                    <div class="ep-section-card mb-0">
                        <div class="ep-section-title"><i class="fas fa-cog"></i> Configuration</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Stage</label><select name="stage" class="form-control select2-searchable"><option value="permanent">Permanent</option><option value="probation">Probation</option><option value="internship">Internship</option></select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Source</label><select name="source" class="form-control select2-searchable"><option value="manual">Manual</option><option value="onboarding">Onboarding</option></select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Status</label><select name="status" class="form-control select2-searchable"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div>
                            <div class="col-md-12"><div class="ep-form-group"><label>Remarks</label><input type="text" name="remarks" class="form-control"></div></div>
                        </div>
                    </div>

                </div>
                <div class="ep-modal-footer">
                    <button type="button" class="ep-modal-btn ep-modal-btn-light" data-dismiss="modal">Cancel</button>
                    <button class="ep-modal-btn ep-modal-btn-primary"><i class="fas fa-save"></i> Save Structure</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($rows as $row)
    <div class="modal fade" id="editModal{{ $row->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('enterprise-payroll.salary-structures.update', $row->id) }}" class="modal-content ep-form ep-modal-content-scrollable border-0 shadow-lg">
                @csrf
                @method('PUT')
                <div class="ep-modal-header">
                    <h5 class="modal-title">Edit Salary Structure</h5>
                    <p>Update breakdown or status for {{ $row->employee_display_name }}.</p>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="ep-modal-body">
                    
                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-user-tie"></i> Employee & Salary Info</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Employee</label><select name="employee_id" class="form-control select2-searchable" required><option value="">Select Employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" {{ $row->employee_id == $employee->id ? 'selected' : '' }}>{{ $employee->display_name }}</option>@endforeach</select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Annual CTC</label><input type="number" step="0.01" name="annual_ctc" class="form-control" value="{{ $row->annual_ctc }}" required></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Monthly CTC</label><input type="number" step="0.01" name="monthly_ctc" class="form-control" value="{{ $row->monthly_ctc }}"></div></div>
                            <div class="col-md-6 mb-3 mb-md-0"><div class="ep-form-group"><label>Effective From</label><x-form.date-picker name="effective_from" :value="optional(\Carbon\Carbon::parse($row->effective_from))->format('Y-m-d')" placeholder="dd-mm-yyyy" required="required" /></div></div>
                            <div class="col-md-6"><div class="ep-form-group"><label>Effective To</label><x-form.date-picker name="effective_to" :value="$row->effective_to ? optional(\Carbon\Carbon::parse($row->effective_to))->format('Y-m-d') : ''" placeholder="dd-mm-yyyy" /></div></div>
                        </div>
                    </div>

                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-coins"></i> DB-Driven Earnings Split</div>
                        <p class="mb-0">Saving this salary revision recalculates Basic, HRA and Special Allowance using the component rules effective on its start date.</p>
                    </div>

                    <div class="ep-section-card mb-3">
                        <div class="ep-section-title"><i class="fas fa-hand-holding-usd"></i> Deductions</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Other Deduction Monthly</label><input type="number" step="0.01" name="other_deduction_monthly" class="form-control" value="{{ $row->other_deduction_monthly }}"></div></div>
                            <div class="col-md-8"><small class="text-muted">PT, PF, ESI and TDS are recalculated centrally; fixed statutory amounts are not stored in this structure.</small></div>
                        </div>
                    </div>

                    <div class="ep-section-card mb-0">
                        <div class="ep-section-title"><i class="fas fa-cog"></i> Configuration</div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Stage</label><select name="stage" class="form-control select2-searchable"><option value="permanent" {{ $row->stage == 'permanent' ? 'selected' : '' }}>Permanent</option><option value="probation" {{ $row->stage == 'probation' ? 'selected' : '' }}>Probation</option><option value="internship" {{ $row->stage == 'internship' ? 'selected' : '' }}>Internship</option></select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Source</label><select name="source" class="form-control select2-searchable"><option value="manual" {{ $row->source == 'manual' ? 'selected' : '' }}>Manual</option><option value="onboarding" {{ $row->source == 'onboarding' ? 'selected' : '' }}>Onboarding</option></select></div></div>
                            <div class="col-md-4 mb-3"><div class="ep-form-group"><label>Status</label><select name="status" class="form-control select2-searchable"><option value="active" {{ $row->status == 'active' ? 'selected' : '' }}>Active</option><option value="inactive" {{ $row->status == 'inactive' ? 'selected' : '' }}>Inactive</option></select></div></div>
                            <div class="col-md-12"><div class="ep-form-group"><label>Remarks</label><input type="text" name="remarks" class="form-control" placeholder="Update Reason" value="{{ $row->revision_reason }}"></div></div>
                        </div>
                    </div>

                </div>
                <div class="ep-modal-footer">
                    <button type="button" class="ep-modal-btn ep-modal-btn-light" data-dismiss="modal">Cancel</button>
                    <button class="ep-modal-btn ep-modal-btn-primary"><i class="fas fa-save"></i> Update Structure</button>
                </div>
            </form>
        </div>
    </div>
    
    @if($isSuperAdmin)
    <div class="modal fade" id="deactivateModal{{ $row->id }}" tabindex="-1">
        <div class="modal-dialog modal-xs modal-dialog-centered">
            <form method="POST" action="{{ route('enterprise-payroll.salary-structures.update', $row->id) }}" class="modal-content ep-form border-0 shadow-lg">
                @csrf
                @method('PUT')
                <div class="ep-modal-header">
                    <h5 class="modal-title">Deactivate Structure</h5>
                    <p>Disable active salary components for this user.</p>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="ep-modal-body">
                    <input type="hidden" name="status" value="inactive">
                    <p class="mb-3 text-dark font-weight-bold">Are you sure you want to deactivate this salary structure for <strong>{{ $row->employee_display_name }}</strong>?</p>
                    <div class="ep-form-group">
                        <label>Deactivate Date (Effective To)</label>
                        <x-form.date-picker name="effective_to" placeholder="dd-mm-yyyy" required="required" />
                    </div>
                </div>
                <div class="ep-modal-footer">
                    <button type="button" class="ep-modal-btn ep-modal-btn-light" data-dismiss="modal">Cancel</button>
                    <button class="ep-modal-btn ep-modal-btn-danger"><i class="fas fa-ban"></i> Deactivate</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @endforeach

    @endif
</div>
@endsection

@section('_script')
<script>
    function setMonthlyFromAnnual(annualName, monthlyName) {
        var annual = document.querySelector('[name="' + annualName + '"]');
        var monthly = document.querySelector('[name="' + monthlyName + '"]');
        if (!annual || !monthly) {
            return;
        }
        annual.addEventListener('input', function() {
            if (annual.value !== '') {
                monthly.value = (parseFloat(annual.value || 0) / 12).toFixed(2);
            }
        });
    }
    setMonthlyFromAnnual('annual_ctc', 'monthly_ctc');

    if (window.jQuery && $.fn.DataTable) {
        $('.js-orb-datatable').each(function() {
            var $table = $(this);
            var $wrap = $table.closest('.ep-table-wrap');
            if ($wrap.length) {
                $wrap.addClass('ep-table-dt-active').css({ 'overflow-x': 'visible', 'overflow': 'visible' });
            }
            $table.DataTable({
                pageLength: 25,
                order: [],
                searching: false,
                lengthChange: true,
                autoWidth: false,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                language: {
                    emptyTable: 'No salary structures found.',
                    zeroRecords: 'No matching records found.'
                },
                dom: '<"crud-dt-toolbar"<"crud-dt-left"l><"crud-dt-right"B>><"ep-table-scroll"rt><"orb-table-footer"ip>',
                buttons: [
                    { extend: 'csvHtml5', text: '<i class="fas fa-file-csv text-muted"></i> CSV', className: 'crud-export-btn' },
                    { extend: 'excelHtml5', text: '<i class="fas fa-file-excel text-success"></i> Excel', className: 'crud-export-btn' },
                    { extend: 'pdfHtml5', text: '<i class="fas fa-file-pdf text-danger"></i> PDF', className: 'crud-export-btn' },
                    { extend: 'print', text: '<i class="fas fa-print text-primary"></i> Print', className: 'crud-export-btn' }
                ]
            });
        });
    }
</script>
@endsection
