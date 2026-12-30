@extends('layouts.panel', ['active' => 'projects'])

@section('page_title', 'Team Daily Work Reports')

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
:root {
    --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
    --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
    --orb-bg: #F8FAFC;
    --orb-card: #FFFFFF;
    --orb-border: #E2E8F0;
    --orb-text: #0F172A;
    --orb-muted: #64748B;
    --orb-soft: rgba(75, 0, 232, 0.08);
    --orb-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
}

.prj-page {
    padding: 14px 16px 36px;
    background: var(--orb-bg);
    min-height: calc(100vh - 90px);
    font-family: 'Outfit', sans-serif;
}

.prj-container {
    max-width: 100% !important;
    width: 100%;
    margin: 0 auto;
}

.prj-card-head {
    padding: 16px 22px;
    background: linear-gradient(180deg, #FFFFFF, #FAFBFF);
    border-bottom: 1px solid var(--orb-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.prj-card-title {
    font-size: 16.5px;
    font-weight: 850;
    color: var(--orb-text);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.prj-card-sub {
    font-size: 12px;
    color: var(--orb-muted);
    font-weight: 550;
    margin-top: 2px;
}

.prj-filter-body {
    padding: 18px 22px;
    background: #FAFBFF;
    border-bottom: 1px solid var(--orb-border);
}

.prj-filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    align-items: end;
}

.prj-filter-group label {
    font-size: 11px;
    font-weight: 850;
    text-transform: uppercase;
    color: #667085;
    margin-bottom: 6px;
    display: block;
    letter-spacing: .04em;
}

.prj-filter-group .form-control,
.prj-filter-group .orbo-date-picker-display {
    height: 42px !important;
    border: 1px solid #E4E7EC !important;
    border-radius: 12px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #101828 !important;
    background-color: #FFFFFF !important;
    box-shadow: none !important;
}

.prj-entries-select-wrap .select2-container {
    width: 82px !important;
}

.prj-entries-select-wrap .select2-container--default .select2-selection--single {
    height: 36px !important;
    border-radius: 10px !important;
    border: 1px solid #E4E7EC !important;
}

.prj-entries-select-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 34px !important;
    padding-left: 12px !important;
    font-size: 13px !important;
    font-weight: 700 !important;
}

.prj-entries-select-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 34px !important;
}

.prj-tool-btn {
    height: 36px;
    padding: 0 14px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    color: #1E293B !important;
    font-size: 12.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: all 0.15s ease;
    text-decoration: none !important;
}

.prj-tool-btn:hover {
    background: #F8FAFC;
    border-color: #CBD5E1;
    transform: translateY(-1px);
}

.prj-hero {
    background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);
    border-radius: 20px;
    padding: 24px 28px;
    margin-bottom: 24px;
    color: #ffffff;
    box-shadow: 0 14px 34px rgba(75, 0, 232, 0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.prj-card {
    background: var(--orb-card);
    border: 1px solid var(--orb-border);
    border-radius: 16px;
    box-shadow: var(--orb-shadow);
    margin-bottom: 24px;
    overflow: hidden;
}

.field-kv-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 14px 18px;
    height: 100%;
}

.field-kv-label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    color: #64748B;
    letter-spacing: 0.05em;
    margin-bottom: 4px;
}

.field-kv-val {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    word-break: break-word;
}

.status-pill-completed { background: #DCFCE7; color: #15803D; border: 1px solid #86EFAC; }
.status-pill-testing { background: #E0E7FF; color: #3730A3; border: 1px solid #A5B4FC; }
.status-pill-in_progress { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
.status-pill-blocked { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }

/* Select2 Standard Filter Skin */
.select2-container--default .select2-selection--single {
    height: 42px !important;
    border: 1px solid #E4E7EC !important;
    border-radius: 12px !important;
    display: flex !important;
    align-items: center !important;
    padding: 0 10px !important;
    background-color: #fff !important;
}

.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: var(--orb-primary) !important;
    box-shadow: 0 0 0 3px rgba(75, 0, 232, 0.1) !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #101828 !important;
    padding-left: 0 !important;
}
</style>
@endsection

@section('_content')
<div class="prj-page">
    <div class="prj-container">
        <!-- Hero Header -->
        <div class="prj-hero">
            <div>
                <h2 class="text-white font-weight-bold mb-1"><i class="fas fa-file-alt mr-2"></i>Team Daily Work Reports</h2>
                <p class="mb-0 opacity-90">Daily work log submissions of project team members and team leads.</p>
            </div>
            <div>
                <a href="{{ route('projects.index') }}" class="btn text-white font-weight-bold px-4 py-2" style="background: rgba(255, 255, 255, 0.18); border: 1px solid rgba(255, 255, 255, 0.38); border-radius: 999px;">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Projects
                </a>
            </div>
        </div>

        <!-- Unified Work Reports Card -->
        <div class="prj-card">
            <div class="prj-card-head">
                <div>
                    <h5 class="prj-card-title"><i class="fas fa-file-alt text-primary"></i> Team Daily Work Reports ({{ $workLogs->total() }})</h5>
                    <div class="prj-card-sub">Filter daily work log submissions by employee, project, or date range.</div>
                </div>
            </div>

            <div class="prj-filter-body">
                <form method="GET" action="{{ route('projects.team.work_reports') }}">
                    <input type="hidden" name="per_page" value="{{ $perPage ?? 25 }}">
                    <div class="prj-filter-grid">
                        <div class="prj-filter-group">
                            <label><i class="fas fa-search text-primary mr-1"></i> Search</label>
                            <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Employee or work summary...">
                        </div>
                        <div class="prj-filter-group">
                            <label><i class="fas fa-project-diagram text-primary mr-1"></i> Project Scope</label>
                            <select name="project_id" class="form-control select2-searchable">
                                <option value="">-- All Projects --</option>
                                @foreach($projects as $prj)
                                    <option value="{{ $prj->id }}" {{ request('project_id') == $prj->id ? 'selected' : '' }}>{{ $prj->name }} ({{ $prj->project_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="prj-filter-group" id="wrYearGroup" style="{{ ($isCustomRange ?? false) ? 'display: none;' : '' }}">
                            <label><i class="fas fa-calendar text-primary mr-1"></i> Year</label>
                            <select name="year" class="form-control select2-searchable" data-allow-clear="false">
                                @foreach($availableYears ?? [date('Y')] as $yr)
                                    <option value="{{ $yr }}" {{ (int) ($selectedYear ?? date('Y')) === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="prj-filter-group">
                            <label><i class="fas fa-calendar-alt text-primary mr-1"></i> Month</label>
                            <select name="month" id="wrMonthSelect" class="form-control select2-searchable" data-allow-clear="false">
                                <option value="custom" {{ ($isCustomRange ?? false) ? 'selected' : '' }}>Custom Date Range</option>
                                @for($m = 1; $m <= 12; $m++)
                                    @php $mName = \Carbon\Carbon::createFromDate(2026, $m, 1)->format('F'); @endphp
                                    <option value="{{ $m }}" {{ !($isCustomRange ?? false) && (int) ($selectedMonth ?? date('n')) === $m ? 'selected' : '' }}>{{ $mName }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="prj-filter-group wr-custom-range {{ ($isCustomRange ?? false) ? '' : 'd-none' }}">
                            <label><i class="fas fa-calendar-day text-primary mr-1"></i> From Date</label>
                            <x-form.date-picker name="from" :value="request('from')" placeholder="Select from date" />
                        </div>
                        <div class="prj-filter-group wr-custom-range {{ ($isCustomRange ?? false) ? '' : 'd-none' }}">
                            <label><i class="fas fa-calendar-check text-primary mr-1"></i> To Date</label>
                            <x-form.date-picker name="to" :value="request('to')" placeholder="Select to date" />
                        </div>
                        <div class="prj-filter-group d-flex align-items-end" style="gap: 8px;">
                            <button type="submit" class="btn font-weight-bold text-white shadow-sm" style="height: 42px; border-radius: 12px; background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%); border: none; flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <a href="{{ route('projects.team.work_reports') }}" class="btn btn-light" style="height: 42px; width: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-weight: 750; border: 1px solid #E4E7EC; background: #fff; color: #344054; flex-shrink: 0;" title="Reset Filters">
                                <i class="fas fa-undo"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Show Entries & Export Toolbar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center px-3 px-md-4 py-3 bg-white border-bottom" style="gap: 12px;">
                <form method="GET" action="{{ route('projects.team.work_reports') }}" class="d-flex align-items-center m-0 prj-entries-select-wrap" style="gap: 8px;">
                    <input type="hidden" name="project_id" value="{{ request('project_id') }}">
                    <input type="hidden" name="year" value="{{ $selectedYear ?? date('Y') }}">
                    <input type="hidden" name="month" value="{{ $selectedMonth ?? date('n') }}">
                    <input type="hidden" name="from" value="{{ request('from') }}">
                    <input type="hidden" name="to" value="{{ request('to') }}">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <span class="small font-weight-bold text-muted">Show</span>
                    <select name="per_page" class="form-control form-control-sm select2-searchable" data-minimum-results-for-search="-1" data-allow-clear="false" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" {{ ($perPage ?? 25) == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                    <span class="small font-weight-bold text-muted">entries</span>
                </form>
                <div id="teamWorkReportsExportButtons" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <x-ui.export-buttons table="teamWorkReportsTable" />
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0" id="teamWorkReportsTable">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-3 pl-4 pr-2" style="width: 55px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">#</th>
                            <th class="py-3" style="font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Employee</th>
                            <th class="py-3 px-3" style="width: 140px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Date</th>
                            <th class="py-3" style="width: 110px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Mode</th>
                            <th class="py-3" style="font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Shift Context</th>
                            <th class="py-3" style="width: 150px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Gross Work</th>
                            <th class="py-3" style="font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Work Summary Description</th>
                            <th class="py-3" style="min-width: 200px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Structured Tasks</th>
                            <th class="py-3 px-4 text-right no-export" style="width: 130px; font-size: 11px; text-transform: uppercase; color: #475467; font-weight: 800;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($workLogs as $log)
                        @php
                            $jsonPayload = is_array($log->work_summary_json)
                                ? $log->work_summary_json
                                : json_decode($log->work_summary_json ?? '[]', true);
                            $workMode = strtolower(optional($log->attendance)->work_mode ?? 'wfo');
                            $shiftName = optional($log->attendance)->shift_name ?? 'General Shift';
                            $grossMins = (int) (optional($log->attendance)->total_work_minutes ?? $log->duration_minutes ?? 0);
                            $hrs = intdiv($grossMins, 60);
                            $mins = $grossMins % 60;
                            $grossLabel = $grossMins > 0
                                ? (($hrs > 0 ? $hrs . ' ' . ($hrs === 1 ? 'hour' : 'hours') . ' ' : '') . $mins . ' mins')
                                : 'N/A';

                            $projectLabel = $log->project_id ? optional($projects->firstWhere('id', $log->project_id))->name : null;
                            $jsonProjects = (is_array($jsonPayload) && !empty($jsonPayload['projects']) && is_array($jsonPayload['projects']))
                                ? $jsonPayload['projects']
                                : [];

                            $totalTasksCount = 0;
                            $doneTasksCount = 0;
                            $structuredExportLines = [];
                            $summaryProjects = [];

                            foreach ($jsonProjects as $jp) {
                                $jpName = $jp['project_name'] ?? ($jp['custom_project_name'] ?? 'Project');
                                $summaryProjects[] = $jpName;
                                $jpTasks = is_array($jp['tasks'] ?? null) ? $jp['tasks'] : [];
                                foreach ($jpTasks as $jt) {
                                    $totalTasksCount++;
                                    $isDone = !empty($jt['completed']) || !empty($jt['is_completed']);
                                    if ($isDone) {
                                        $doneTasksCount++;
                                    }
                                    $tName = trim(preg_replace('/[\x{2610}-\x{2612}\x{25A0}-\x{25FF}]/u', '', (string) ($jt['task_name'] ?? $jt['description'] ?? 'Task')));
                                    $structuredExportLines[] = ($isDone ? '[Done] ' : '[Pending] ') . $tName;
                                }
                            }

                            $cleanSummaryRaw = trim(preg_replace('/[\x{2610}-\x{2612}\x{25A0}-\x{25FF}]/u', '', (string) ($log->work_summary ?? '')));
                            $summaryExport = !empty($summaryProjects)
                                ? implode(', ', $summaryProjects) . ' (' . $totalTasksCount . ' ' . ($totalTasksCount === 1 ? 'task' : 'tasks') . ' • ' . $doneTasksCount . '/' . $totalTasksCount . ' Done)'
                                : (($projectLabel ? $projectLabel . ': ' : '') . ($cleanSummaryRaw ?: 'Work Log Entry'));
                            $structuredExport = !empty($structuredExportLines)
                                ? implode("\n", $structuredExportLines)
                                : ($cleanSummaryRaw ?: 'N/A');
                            $summaryText = !empty($summaryProjects)
                                ? implode(', ', $summaryProjects)
                                : Str::limit($cleanSummaryRaw ?: 'Work Log Entry', 55);
                        @endphp
                        <tr>
                            <td class="py-3 pl-4 pr-2 align-middle font-weight-bold text-muted">{{ ($workLogs->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="py-3 align-middle" data-export="{{ optional($log->employee)->display_name }} ({{ optional($log->employee)->employee_code }})">
                                <strong class="text-dark font-weight-bold d-block" style="font-size: 13.5px;">{{ optional($log->employee)->display_name }}</strong>
                                <small class="text-muted">({{ optional($log->employee)->employee_code }}) &bull; {{ optional(optional($log->employee)->department)->name ?? optional(optional($log->employee)->designation)->name ?? 'N/A' }}</small>
                            </td>
                            <td class="py-3 px-3 align-middle text-nowrap" data-export="{{ $log->work_date ? $log->work_date->format('d M Y') : 'N/A' }}">
                                <strong class="text-dark d-block" style="font-size: 13px;">{{ $log->work_date ? $log->work_date->format('d M Y') : 'N/A' }}</strong>
                                <small class="text-muted">{{ $log->work_date ? $log->work_date->format('l') : '' }}</small>
                            </td>
                            <td class="py-3 align-middle text-nowrap" data-export="{{ strtoupper($workMode) }}">
                                @if($workMode === 'wfh')
                                    <span class="badge font-weight-bold px-2 py-1" style="background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; border-radius: 8px; font-size: 11px;">
                                        <i class="fas fa-home mr-1"></i> WFH
                                    </span>
                                @else
                                    <span class="badge font-weight-bold px-2 py-1" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 8px; font-size: 11px;">
                                        <i class="fas fa-building mr-1"></i> WFO
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 align-middle"><span class="small font-weight-bold text-dark">{{ $shiftName }}</span></td>
                            <td class="py-3 align-middle text-nowrap" data-export="{{ $grossLabel }}">
                                <span class="badge font-weight-bold px-3 py-1" style="background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; border-radius: 999px; font-size: 11.5px;">
                                    <i class="fas fa-clock mr-1"></i> {{ $grossLabel }}
                                </span>
                            </td>
                            <td class="py-3 align-middle" data-export="{{ $summaryExport }}">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    @if($projectLabel)
                                        <span class="badge badge-light border font-weight-bold px-2 py-1" style="border-radius: 8px; font-size: 11.5px;">
                                            <i class="fas fa-folder text-primary mr-1"></i> {{ $projectLabel }}
                                        </span>
                                    @endif
                                    <span class="small font-weight-bold text-dark">{{ $summaryText }}</span>
                                    @if($totalTasksCount > 0)
                                        <span class="badge font-weight-bold px-2 py-1" style="background: #F4F2FF; color: var(--orb-primary); border-radius: 999px; font-size: 10.5px;">{{ $totalTasksCount }} tasks &bull; {{ $doneTasksCount }}/{{ $totalTasksCount }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 align-middle" data-export="{{ $structuredExport }}" style="max-width: 280px;">
                                @if(!empty($structuredExportLines))
                                    @foreach(array_slice($structuredExportLines, 0, 3) as $line)
                                        @php $isLineDone = str_starts_with($line, '[Done]'); @endphp
                                        <div class="small text-truncate" title="{{ $line }}">
                                            <span class="font-weight-bold {{ $isLineDone ? 'text-success' : 'text-dark' }}">{{ $isLineDone ? '[Done]' : '[Pending]' }}</span>
                                            <span class="text-muted">{{ Str::after($line, '] ') }}</span>
                                        </div>
                                    @endforeach
                                    @if(count($structuredExportLines) > 3)
                                        <small class="text-primary font-weight-bold">+{{ count($structuredExportLines) - 3 }} more...</small>
                                    @endif
                                @else
                                    <span class="small text-muted">{{ Str::limit($cleanSummaryRaw ?: 'N/A', 65) }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 align-middle text-right text-nowrap no-export">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1.5 view-report-btn text-nowrap"
                                    style="border-radius: 8px; white-space: nowrap;"
                                    data-employee="{{ optional($log->employee)->display_name }}"
                                    data-code="{{ optional($log->employee)->employee_code }}"
                                    data-department="{{ optional(optional($log->employee)->department)->name ?? 'N/A' }}"
                                    data-designation="{{ optional(optional($log->employee)->designation)->name ?? 'N/A' }}"
                                    data-date="{{ $log->work_date ? $log->work_date->format('d M Y') : 'N/A' }}"
                                    data-shift="{{ $shiftName }}"
                                    data-mode="{{ strtoupper($workMode) }}"
                                    data-submitted="{{ $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('h:i A') : 'N/A' }}"
                                    data-att-status="{{ optional($log->attendance)->punch_in_time ? 'PRESENT' : ($log->attendance ? strtoupper($log->attendance->status_name ?? 'LOGGED') : 'LOGGED') }}"
                                    data-duration="{{ $grossLabel }}"
                                    data-summary="{{ $log->work_summary }}"
                                    data-json='@json($jsonPayload)'
                                    data-toggle="modal" data-target="#viewReportModal">
                                    <i class="fas fa-eye mr-1"></i> View Report
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fas fa-folder-open fa-3x mb-3 text-muted"></i>
                                <h5 class="font-weight-bold text-dark">No Daily Work Reports Found</h5>
                                <p class="small mb-0">Try adjusting your date range or project scope filter.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-3 bg-white border-top">
                {{ $workLogs->links('vendor.pagination.orbo') }}
            </div>
        </div>
    </div>
</div>

<!-- Detailed Work Report Preview Modal -->
<div class="modal fade" id="viewReportModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header text-white px-4 py-3 flex-column align-items-stretch" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%); border-bottom: none;">
                <div class="d-flex justify-content-between align-items-center w-100 mb-2">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <span id="modalEmpInitials" style="width: 42px; height: 42px; border-radius: 12px; background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.35); color: #fff; font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; justify-content: center;">U</span>
                        <div>
                            <h5 class="modal-title font-weight-bold mb-0" id="modalEmpName" style="font-size: 16.5px;">Employee</h5>
                            <small id="modalEmpMeta" class="text-white" style="opacity: 0.9; font-size: 12px;"></small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span id="modalAttStatusBadge" class="badge font-weight-bold px-3 py-1" style="background: #ECFDF5; color: #047857; border-radius: 8px; font-size: 11px;">PRESENT</span>
                        <button type="button" class="close text-white m-0" data-dismiss="modal" style="opacity: 0.9;"><span>&times;</span></button>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center pt-2 border-top small text-white" style="border-color: rgba(255,255,255,0.2) !important; gap: 14px; opacity: 0.95; font-size: 12px;">
                    <span><i class="far fa-calendar-alt mr-1"></i> <span id="modalReportDate"></span></span>
                    <span><i class="far fa-clock mr-1"></i> Shift: <strong id="modalReportShift"></strong></span>
                    <span><i class="fas fa-laptop-house mr-1"></i> Mode: <strong id="modalReportMode"></strong></span>
                    <span><i class="far fa-check-circle mr-1"></i> Submitted: <strong id="modalReportSubmitted"></strong></span>
                    <span><i class="fas fa-hourglass-half mr-1"></i> Duration: <strong id="modalReportDuration"></strong></span>
                </div>
            </div>
            <div class="modal-body p-4" style="overflow-y: auto; max-height: calc(100vh - 220px); background: #FFFFFF;">
                <div id="modalStructuredFieldsContainer">
                    <!-- Populated dynamically via JavaScript -->
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-3">
                <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('_script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script>
$(document).ready(function() {
    if ($.fn.select2) {
        $('.select2-searchable').select2({
            width: '100%'
        });
    }

    function toggleWorkReportDateRange() {
        var isCustom = $('#wrMonthSelect').val() === 'custom';
        if (isCustom) {
            $('.wr-custom-range').removeClass('d-none');
            $('#wrYearGroup').hide();
        } else {
            $('.wr-custom-range').addClass('d-none');
            $('#wrYearGroup').show();
        }
    }
    $('#wrMonthSelect').on('change', toggleWorkReportDateRange);
    toggleWorkReportDateRange();

    if ($.fn.DataTable && $('#teamWorkReportsTable tbody tr').length > 0 && $('#teamWorkReportsTable tbody tr td[colspan]').length === 0) {
        var exportFormat = {
            body: function(data, row, column, node) {
                if (node && node.hasAttribute('data-export')) {
                    return node.getAttribute('data-export');
                }
                return typeof data === 'string' ? data.replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim() : data;
            }
        };
        var dt = $('#teamWorkReportsTable').DataTable({
            destroy: true,
            paging: false,
            searching: false,
            info: false,
            lengthChange: false,
            responsive: false,
            autoWidth: false,
            order: [],
            dom: "<'d-none'B><'row'<'col-12'tr>>",
            buttons: [
                { extend: 'csvHtml5', className: 'buttons-csv d-none', title: 'Team Daily Work Reports', exportOptions: { columns: ':not(.no-export)', format: exportFormat } },
                { extend: 'excelHtml5', className: 'buttons-excel d-none', title: 'Team Daily Work Reports', sheetName: 'Work Reports', exportOptions: { columns: ':not(.no-export)', format: exportFormat } },
                {
                    extend: 'pdfHtml5',
                    className: 'buttons-pdf d-none',
                    orientation: 'landscape',
                    pageSize: 'A4',
                    title: 'Team Daily Work Reports',
                    exportOptions: { columns: ':not(.no-export)', format: exportFormat },
                    customize: function(doc) {
                        doc.defaultStyle.fontSize = 8;
                        doc.styles.tableHeader.fontSize = 9;
                        doc.styles.tableHeader.fillColor = '#4B00E8';
                        doc.styles.tableHeader.color = '#FFFFFF';
                        doc.styles.tableHeader.alignment = 'left';
                        doc.pageMargins = [15, 20, 15, 20];
                        if (doc.content && doc.content[1] && doc.content[1].table) {
                            doc.content[1].table.widths = ['4%', '15%', '10%', '7%', '11%', '10%', '19%', '24%'];
                        }
                    }
                },
                { extend: 'print', className: 'buttons-print d-none', title: 'Team Daily Work Reports', exportOptions: { columns: ':not(.no-export)', format: exportFormat } }
            ]
        });

        $('#teamWorkReportsExportButtons [data-export]').on('click', function(e) {
            e.preventDefault();
            var t = $(this).data('export');
            if (t === 'csv') dt.button('.buttons-csv').trigger();
            else if (t === 'excel') dt.button('.buttons-excel').trigger();
            else if (t === 'pdf') dt.button('.buttons-pdf').trigger();
            else if (t === 'print') dt.button('.buttons-print').trigger();
        });
    }

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    $('.view-report-btn').on('click', function() {
        var btn = $(this);
        var emp = btn.data('employee') || 'Employee';
        var code = btn.data('code') || '';
        var dept = btn.data('department') || '';
        var designation = btn.data('designation') || '';
        var date = btn.data('date') || '';
        var shift = btn.data('shift') || 'General Shift';
        var mode = btn.data('mode') || 'WFO';
        var submitted = btn.data('submitted') || 'N/A';
        var attStatus = btn.data('att-status') || 'LOGGED';
        var duration = btn.data('duration') || 'N/A';
        var summary = btn.data('summary') || '';
        var payload = btn.data('json');

        var initials = emp.trim().split(/\s+/).map(function(p){ return p.charAt(0).toUpperCase(); }).slice(0, 2).join('') || 'U';
        $('#modalEmpInitials').text(initials);
        $('#modalEmpName').text(emp);
        $('#modalEmpMeta').text([code, dept, designation].filter(Boolean).join(' • '));
        $('#modalAttStatusBadge').text(attStatus);
        $('#modalReportDate').text(date);
        $('#modalReportShift').text(shift);
        $('#modalReportMode').text(mode);
        $('#modalReportSubmitted').text(submitted);
        $('#modalReportDuration').text(duration);

        var container = $('#modalStructuredFieldsContainer');
        container.empty();

        var projectsList = (payload && Array.isArray(payload.projects)) ? payload.projects : [];
        var workStatus = (payload && (payload.today_work_status || payload.current_status || payload.status)) || '';
        var blockerText = (payload && (payload.issues || payload.blockers || payload.blocker)) || '';

        if (projectsList.length > 0) {
            var totalTasks = 0, completedTasks = 0;
            var projectNames = [];
            projectsList.forEach(function(p) {
                var pName = p.project_name || p.custom_project_name || 'Project';
                projectNames.push(pName);
                var tasks = Array.isArray(p.tasks) ? p.tasks : [];
                totalTasks += tasks.length;
                tasks.forEach(function(t) {
                    if (t.completed || t.is_completed) completedTasks++;
                });
            });
            var pendingTasks = totalTasks - completedTasks;

            var statusPill = workStatus
                ? '<span class="badge font-weight-bold text-uppercase px-3 py-1" style="background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; border-radius: 999px; font-size: 11px;"><i class="fas fa-spinner mr-1"></i> ' + escHtml(workStatus.replace(/_/g, ' ')) + '</span>'
                : '';

            var html = `
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <span style="width: 38px; height: 38px; border-radius: 10px; background: #F4F2FF; color: var(--orb-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 16px;">
                            <i class="fas fa-project-diagram"></i>
                        </span>
                        <div>
                            <div class="text-muted font-weight-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.05em;">Project &amp; Module Wise Report</div>
                            <strong class="text-dark" style="font-size: 16px;">${escHtml(projectNames.join(', '))}</strong>
                        </div>
                    </div>
                    ${statusPill}
                </div>
                <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
                    <span class="badge badge-light border px-3 py-1 font-weight-bold" style="border-radius: 999px; font-size: 11.5px;"><i class="fas fa-folder text-primary mr-1"></i> ${projectsList.length} Project${projectsList.length > 1 ? 's' : ''}</span>
                    <span class="badge badge-light border px-3 py-1 font-weight-bold" style="border-radius: 999px; font-size: 11.5px;"><i class="fas fa-tasks text-primary mr-1"></i> ${totalTasks} Tasks Total</span>
                    <span class="badge px-3 py-1 font-weight-bold" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 999px; font-size: 11.5px;"><i class="fas fa-check-circle mr-1"></i> ${completedTasks} Completed, ${pendingTasks} Pending</span>
                </div>
            `;

            projectsList.forEach(function(p) {
                var pName = p.project_name || p.custom_project_name || 'Project';
                var tasks = Array.isArray(p.tasks) ? p.tasks : [];
                var pDone = tasks.filter(function(t){ return t.completed || t.is_completed; }).length;

                html += `
                    <div class="mb-3" style="border: 1px solid #E2E8F0; border-left: 3px solid var(--orb-primary); border-radius: 14px; overflow: hidden;">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom">
                            <strong class="text-dark small"><i class="fas fa-folder text-primary mr-2"></i>${escHtml(pName)}</strong>
                            <span class="badge badge-light border font-weight-bold" style="font-size: 11px;">${tasks.length} tasks &bull; <span class="text-success">${pDone}/${tasks.length} Done</span></span>
                        </div>
                        <div class="p-2 bg-white">
                `;

                if (tasks.length === 0) {
                    html += '<div class="text-muted small p-2">No tasks listed under this project.</div>';
                } else {
                    tasks.forEach(function(t) {
                        var isDone = Boolean(t.completed || t.is_completed);
                        var tText = t.task_name || t.description || 'Task';
                        html += `
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 mb-1" style="background: ${isDone ? '#F0FDF4' : '#FFFBEB'}; border: 1px solid ${isDone ? '#BBF7D0' : '#FDE68A'}; border-radius: 10px; gap: 10px;">
                                <div class="small text-dark font-weight-semibold" style="min-width: 0;">
                                    <i class="far ${isDone ? 'fa-check-circle text-success' : 'fa-clock text-warning'} mr-2"></i>${escHtml(tText)}
                                </div>
                                <span class="badge font-weight-bold text-uppercase px-2 py-1 text-nowrap" style="background: ${isDone ? '#DCFCE7' : '#FEF3C7'}; color: ${isDone ? '#15803D' : '#B45309'}; border: 1px solid ${isDone ? '#86EFAC' : '#FCD34D'}; border-radius: 6px; font-size: 10px; flex-shrink: 0;">
                                    ${isDone ? 'DONE' : 'PENDING'}
                                </span>
                            </div>
                        `;
                    });
                }
                html += '</div></div>';
            });

            html += `
                <div class="mt-3">
                    <div class="text-muted font-weight-bold text-uppercase mb-2" style="font-size: 10.5px; letter-spacing: 0.05em;"><i class="fas fa-exclamation-circle text-primary mr-1"></i> Issues &amp; Blockers</div>
                    <div class="p-3 text-center font-weight-bold small" style="border: 1.5px dashed ${blockerText ? '#FCA5A5' : '#86EFAC'}; background: ${blockerText ? '#FEF2F2' : '#F0FDF4'}; color: ${blockerText ? '#B91C1C' : '#047857'}; border-radius: 12px;">
                        ${blockerText ? escHtml(blockerText) : '<i class="fas fa-check-circle mr-1"></i> NO ISSUES REPORTED'}
                    </div>
                </div>
            `;

            container.html(html);
        } else if (payload && typeof payload === 'object' && Object.keys(payload).length > 0) {
            var rowHtml = '<div class="row">';
            $.each(payload, function(key, val) {
                if (val === null || val === '') return;
                var formattedKey = key.replace(/_/g, ' ').toUpperCase();
                var formattedVal = (typeof val === 'object') ? escHtml(JSON.stringify(val)) : escHtml(val);
                rowHtml += `<div class="col-md-6 mb-3"><div class="field-kv-box"><div class="field-kv-label">${escHtml(formattedKey)}</div><div class="field-kv-val">${formattedVal}</div></div></div>`;
            });
            rowHtml += '</div>';
            container.html(rowHtml);
        } else {
            container.html('<div class="field-kv-box"><div class="field-kv-label">WORK SUMMARY</div><div class="field-kv-val">' + escHtml(summary || 'No report details available.') + '</div></div>');
        }
    });
});
</script>
@endsection
