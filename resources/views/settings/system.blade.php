@extends('layouts.panel', ['active' => 'settings'])

@section('page_title', 'System Settings')

@section('_head')
@include('settings.partials.styles')
<style>
    .sys-input-wrap {
        position: relative;
    }

    .sys-input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .sys-control-icon {
        padding-left: 38px !important;
    }

    .sys-hint {
        margin-top: 5px;
        font-size: 11.5px;
        color: #64748b;
    }

    .sys-badge-readonly {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }

    .sys-env-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        height: 100%;
    }

    .sys-env-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .sys-env-value {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        word-break: break-all;
    }

    .sys-save-bar {
        background: #ffffff;
        border: 1px solid #e7eaf3;
        border-radius: 16px;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        box-shadow: 0 4px 18px rgba(16, 24, 40, 0.04);
    }
</style>
@endsection

@section('_content')
<div class="set-page">
    <div class="set-container">
        <!-- Premium Purple Gradient Hero -->
        <div class="set-header">
            <div>
                <div class="set-kicker">
                    <i class="fas fa-sliders-h"></i> HRMS &bull; SETTINGS
                </div>
                <h1 class="set-title">System Settings</h1>
                <p class="set-subtitle">Configure application identity, localization, default shift timings, and environment mail status.</p>
            </div>
            <!-- Glassmorphic Info Badge -->
            <div class="set-glass-badge">
                <div style="font-size: 24px; font-weight: 900; line-height: 1;"><i class="fas fa-cog"></i></div>
                <div style="font-size: 9px; font-weight: 850; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; opacity: 0.9;">System Core</div>
            </div>
        </div>

        @include('settings.partials.hub-tabs', ['hub' => 'general'])

        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 16px; font-weight: 800; font-size: 13px;">
                <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 16px; font-weight: 800; font-size: 13px;">
                <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('settings.system.update') }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Application & Localization Section -->
            <div class="set-card">
                <div class="set-card-header">
                    <div class="set-head-left">
                        <div class="set-icon-box"><i class="fas fa-globe"></i></div>
                        <div>
                            <h5 class="set-card-title">Application &amp; Localization</h5>
                            <p class="set-card-subtitle">Set primary application title, timezone, date display format, and support contact.</p>
                        </div>
                    </div>
                </div>
                <div class="set-card-body">
                    <div class="set-grid">
                        <div>
                            <label class="set-label">App Name <span class="text-danger">*</span></label>
                            <div class="sys-input-wrap">
                                <i class="fas fa-cube sys-input-icon"></i>
                                <input type="text" name="app_name" class="set-control sys-control-icon" value="{{ old('app_name', $settings['app_name']) }}" placeholder="e.g. {{ branding_name() }}" required>
                            </div>
                        </div>
                        <div>
                            <label class="set-label">Timezone <span class="text-danger">*</span></label>
                            <div class="sys-input-wrap">
                                <i class="fas fa-clock sys-input-icon"></i>
                                <input type="text" name="timezone" class="set-control sys-control-icon" value="{{ old('timezone', $settings['timezone']) }}" placeholder="e.g. Asia/Kolkata" required>
                            </div>
                            <div class="sys-hint">Example: <code>Asia/Kolkata</code>, <code>Asia/Dubai</code>, <code>UTC</code></div>
                        </div>
                        <div>
                            <label class="set-label">Date Format <span class="text-danger">*</span></label>
                            <div class="sys-input-wrap">
                                <i class="fas fa-calendar-alt sys-input-icon"></i>
                                <input type="text" name="date_format" class="set-control sys-control-icon" value="{{ old('date_format', $settings['date_format']) }}" placeholder="e.g. d M Y" required>
                            </div>
                            <div class="sys-hint">Preview: <strong>{{ now()->format($settings['date_format'] ?: 'd M Y') }}</strong> (<code>d M Y</code>, <code>Y-m-d</code>)</div>
                        </div>
                        <div>
                            <label class="set-label">HRMS Support Email</label>
                            <div class="sys-input-wrap">
                                <i class="fas fa-envelope sys-input-icon"></i>
                                <input type="email" name="hrms_support_email" class="set-control sys-control-icon" value="{{ old('hrms_support_email', $settings['hrms_support_email']) }}" placeholder="e.g. support@company.com">
                            </div>
                            <div class="sys-hint">Shown to employees for HR/portal helpdesk queries.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mail SMTP Settings Section -->
            <div class="set-card">
                <div class="set-card-header">
                    <div class="set-head-left">
                        <div class="set-icon-box"><i class="fas fa-paper-plane"></i></div>
                        <div>
                            <h5 class="set-card-title">Mail &amp; SMTP Configurations</h5>
                            <p class="set-card-subtitle">Active environment mailer settings configured via server <code>.env</code>.</p>
                        </div>
                    </div>
                    <span class="sys-badge-readonly">
                        <i class="fas fa-lock"></i> Read-Only (.env)
                    </span>
                </div>
                <div class="set-card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="sys-env-tile">
                                <div class="sys-env-label"><span>Mailer Driver</span><i class="fas fa-server"></i></div>
                                <div class="sys-env-value">{{ $mailSettings['mailer'] ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="sys-env-tile">
                                <div class="sys-env-label"><span>SMTP Host</span><i class="fas fa-network-wired"></i></div>
                                <div class="sys-env-value">{{ $mailSettings['host'] ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="sys-env-tile">
                                <div class="sys-env-label"><span>SMTP Port</span><i class="fas fa-plug"></i></div>
                                <div class="sys-env-value">{{ $mailSettings['port'] ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="sys-env-tile">
                                <div class="sys-env-label"><span>Sender Email</span><i class="fas fa-at"></i></div>
                                <div class="sys-env-value">{{ $mailSettings['from'] ?: '—' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Save Control Panel -->
            <div class="sys-save-bar">
                <div class="text-muted small">
                    <i class="fas fa-info-circle me-1 text-primary"></i>
                    Changes saved here apply immediately across the HRMS portal.
                </div>
                <button type="submit" class="set-btn">
                    <i class="fas fa-save"></i> Save Configuration Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
