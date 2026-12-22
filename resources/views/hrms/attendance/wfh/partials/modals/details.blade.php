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
                        <p class="mb-0 text-white-50 mt-1" id="d_header_range" style="font-size: 12.5px; font-weight: 500;">Complete breakdown of dates, quota impact, and approval history.</p>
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
                        <div class="wfh-info-head justify-content-between">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <i class="fas fa-file-alt text-primary"></i>
                                <span>Application Overview</span>
                            </div>
                            <span class="text-muted font-weight-bold" id="d_emp_chip" style="font-size: 12px;">-</span>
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
                                <span id="d_status_badge" class="orb-badge orb-badge-warning">Pending</span>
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
                            <span id="d_tl_note_text">Pending review.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wfh-details-footer justify-content-between">
                <div class="text-muted small font-weight-bold d-none d-sm-flex align-items-center" id="d_footer_hint" style="gap: 6px; font-size: 12px;">
                    <i class="fas fa-shield-alt text-primary"></i>
                    <span id="d_footer_hint_text">WFH Request Audit Summary</span>
                </div>
                <div class="d-flex align-items-center ml-auto flex-wrap" style="gap: 10px;">
                    <button type="button" id="d_reject_btn" class="btn btn-danger font-weight-bold px-3 d-none" style="border-radius: 10px; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);">
                        <i class="fas fa-times-circle mr-1"></i> Reject
                    </button>
                    <button type="button" id="d_approve_btn" class="btn btn-success font-weight-bold px-3 d-none" style="border-radius: 10px; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.22);">
                        <i class="fas fa-check-circle mr-1"></i> Approve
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
    .wfh-details-body {
        padding: 16px 22px;
        background: #F8FAFC;
        max-height: 72vh;
        overflow-y: auto;
    }
    .wfh-details-body::-webkit-scrollbar {
        width: 6px;
    }
    .wfh-details-body::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 999px;
    }
    .wfh-days-strip {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }
    .wfh-day-tile {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-top: 3px solid #94A3B8;
        border-radius: 14px;
        padding: 12px 14px;
        text-align: center;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .wfh-day-tile.wfh-day-accent {
        border-color: rgba(75, 0, 232, 0.25);
        border-top: 3px solid var(--orb-primary, #4B00E8);
        background: linear-gradient(180deg, #F5F3FF 0%, #FFFFFF 100%);
    }
    .wfh-day-tile.wfh-day-warn {
        border-color: rgba(217, 119, 6, 0.22);
        border-top: 3px solid #D97706;
        background: linear-gradient(180deg, #FFFBEB 0%, #FFFFFF 100%);
    }
    .wfh-day-tile.wfh-day-info {
        border-color: rgba(2, 132, 199, 0.22);
        border-top: 3px solid #0284C7;
        background: linear-gradient(180deg, #F0F9FF 0%, #FFFFFF 100%);
    }
    .wfh-day-lbl {
        display: block;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748B;
        margin-bottom: 4px;
    }
    .wfh-day-val {
        font-size: 18px;
        font-weight: 800;
        color: #0F172A;
    }
    .wfh-day-tile.wfh-day-accent .wfh-day-val { color: var(--orb-primary, #4B00E8); }
    .wfh-day-tile.wfh-day-warn .wfh-day-val { color: #B45309; }
    .wfh-day-tile.wfh-day-info .wfh-day-val { color: #0369A1; }
    .wfh-details-columns {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 14px;
        align-items: stretch;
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
    .wfh-info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px 12px;
    }
    .wfh-info-item { min-width: 0; }
    .wfh-info-item.wfh-span-2 { grid-column: 1 / -1; }
    .wfh-info-lbl {
        display: block;
        font-size: 10.5px;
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
    .wfh-timeline-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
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
    .wfh-rejection-box {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 12px;
        padding: 12px 14px;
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
    @media (max-width: 767px) {
        .wfh-details-columns { grid-template-columns: 1fr; }
    }
    @media (max-width: 575px) {
        .wfh-days-strip { grid-template-columns: repeat(2, 1fr); }
        .wfh-info-grid { grid-template-columns: 1fr; }
        .wfh-info-item.wfh-span-2 { grid-column: auto; }
    }
</style>
