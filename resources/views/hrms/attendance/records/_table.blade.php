<div class="att-table-wrap">
    <table class="table att-table" id="dailyAttendanceDataTable">
        <thead>
            <tr>
                <th>S.No</th>
                @if(!$isMyAttendance)
                <th>Employee</th>
                @endif
                <th>Date</th>
                <th>Mode</th>
                <th>Shift</th>
                <th>Punch In</th>
                <th>Punch Out</th>
                <th>Target Out</th>
                <th>Gross</th>
                <th>Net</th>
                <th>Status</th>
                <th>Reason</th>
                <th>Flags</th>
                <th>Work Report</th>
                <th class="no-export text-right">Action</th>
            </tr>
        </thead>

        <tbody>
            @foreach($attendances as $attendance)
            @php
            $rawStatus = strtolower($attendance->attendance_status ?? '');
            if (empty($rawStatus)) {
                $rawStatus = optional($attendance->attendanceType)->code ?? 'default';
            }
            if (($attendance->is_admin_unlocked || $attendance->unlocked_at || $attendance->unlock_type) && ($rawStatus === 'punch_blocked' || empty($rawStatus))) {
                $rawStatus = $attendance->punch_in_time ? 'present' : 'unlocked';
            }
            if ($rawStatus === 'absent') {
                $typeCode = 'absent';
                $statusName = 'ABSENT';
            } elseif ($rawStatus === 'lwp') {
                $typeCode = 'lwp';
                $statusName = 'LWP';
            } else {
                $statusMap = [
                    'present'           => ['present', 'PRESENT'],
                    'half_day'          => ['half_day', 'HALF DAY'],
                    'absent'            => ['absent', 'ABSENT'],
                    'lwp'               => ['lwp', 'LWP'],
                    'missed_punch'      => ['missed_punch', 'MISSED PUNCH'],
                    'leave'             => ['leave', 'LEAVE'],
                    'holiday'           => ['holiday', 'HOLIDAY'],
                    'week_off'          => ['week_off', 'WEEK OFF'],
                    'punch_blocked'     => ['punch_blocked', 'PUNCH BLOCKED'],
                    'unlocked'          => ['unlocked', 'UNLOCKED'],
                    'awaiting_punch_in' => ['unlocked', 'UNLOCKED'],
                ];
                $mapped = $statusMap[$rawStatus] ?? null;
                if ($mapped) {
                    $typeCode = $mapped[0];
                    $statusName = $mapped[1];
                } else {
                    $typeCode = optional($attendance->attendanceType)->code ?? ($rawStatus ?: 'default');
                    $statusName = strtoupper(optional($attendance->attendanceType)->name ?? ($attendance->attendance_status ?? 'N/A'));
                }
            }

            $modeCode = strtolower($attendance->work_mode ?? '');
            $modeLabel = $modeCode === 'wfh' ? 'WFH' : ($modeCode === 'wfo' ? 'WFO' : '-');
            $modeClass = in_array($modeCode, ['wfo','wfh']) ? 'mode-'.$modeCode : 'mode-default';

            $employeeName = optional($attendance->user)->name
            ?? optional(optional($attendance->employee)->user)->name
            ?? 'Employee';

            $employeeCode = optional($attendance->employee)->employee_code ?? 'N/A';

            $attDate = $attendance->attendance_date
            ? \Carbon\Carbon::parse($attendance->attendance_date)->format('d M Y')
            : '-';

            $punchIn = $attendance->punch_in_time ?? $attendance->punch_in ?? null;
            $punchOut = $attendance->punch_out_time ?? $attendance->punch_out ?? null;

            $gross = $attendance->gross_duration
            ?? (isset($attendance->gross_work_minutes) ? floor($attendance->gross_work_minutes / 60).'h '.($attendance->gross_work_minutes % 60).'m' : '-');

            $net = $attendance->net_duration
            ?? (isset($attendance->working_minutes) ? floor($attendance->working_minutes / 60).'h '.($attendance->working_minutes % 60).'m' : '-');

            $workSummary = optional($attendance->workLogs->first())->work_summary
            ?? $attendance->punch_out_note
            ?? '-';

            $violations = $attendance->relationLoaded('violations') ? $attendance->violations : collect();

            $isBlocked = (bool) ($attendance->is_blocked ?? $attendance->is_punch_blocked ?? false)
                || in_array(strtolower((string)($attendance->attendance_status ?? '')), ['punch_blocked', 'blocked'], true)
                || $violations->whereIn('type', ['punch_blocked', 'blocked_punch'])->whereNotIn('status', ['resolved', 'regularized'])->isNotEmpty();

            $isLate = (bool) ($attendance->is_late ?? $attendance->late_mark ?? false)
                || ((int)($attendance->late_minutes ?? 0) > 0)
                || $violations->whereIn('type', ['late', 'late_login', 'late_mark'])->whereNotIn('status', ['resolved', 'regularized'])->isNotEmpty();

            $isEarly = (bool) ($attendance->is_early_out ?? $attendance->early_leave_mark ?? false)
                && (int) ($attendance->early_out_minutes ?? 0) > 0
                && ! (bool) ($attendance->is_half_day ?? false)
                && ! (bool) ($attendance->is_lwp ?? false)
                && ! in_array(strtolower((string) ($attendance->attendance_status ?? '')), ['half_day', 'lwp', 'absent'], true);

            $isMissed = (bool) ($attendance->missed_punch ?? $attendance->is_missed_punch ?? false)
                || in_array(strtolower((string)($attendance->attendance_status ?? '')), ['missed_punch', 'missed'], true)
                || $violations->where('type', 'missed_punch')->whereNotIn('status', ['resolved', 'regularized'])->isNotEmpty();
            @endphp

            <tr>
                <td>{{ $loop->iteration }}</td>

                @if(!$isMyAttendance)
                <td>
                    <div class="att-emp">
                        <div>
                            <div class="att-emp-name" title="{{ $employeeName }}">
                                {{ $employeeName }}
                            </div>
                            <div class="att-emp-code" title="{{ $employeeCode }}">
                                {{ $employeeCode }}
                            </div>
                        </div>
                    </div>
                </td>
                @endif

                <td><strong>{{ $attDate }}</strong></td>

                <td>
                    <span class="mode-badge {{ $modeClass }}">
                        {{ $modeLabel }}
                    </span>
                </td>

                <td>{{ optional($attendance->attendanceTime)->name ?? '-' }}</td>

                <td>{{ $punchIn ? \Carbon\Carbon::parse($punchIn)->format('h:i A') : '-' }}</td>

                <td>{{ $punchOut ? \Carbon\Carbon::parse($punchOut)->format('h:i A') : '-' }}</td>

                <td>
                    {{ $attendance->target_punch_out_time
                            ? \Carbon\Carbon::parse($attendance->target_punch_out_time)->format('h:i A')
                            : '-' }}
                </td>

                <td>{{ $gross }}</td>

                <td><strong>{{ $net }}</strong></td>

                <td>
                    <span class="att-badge badge-{{ $typeCode }}">
                        {{ $statusName }}
                    </span>
                </td>

                <td>
                    @php
                        $hasApprovedReg = optional($attendance->regularizations)->where('status', 'approved')->first();
                        $isRegApproved = ($attendance->unlock_type === 'regularization_approval' || $attendance->attendance_source === 'regularization' || !empty($hasApprovedReg));

                        $reasonText = match ($typeCode) {
                            'lwp' => $attendance->lwp_reason ?: ($attendance->status_reason ?: ($attendance->remarks ?: ($attendance->half_day_reason ?: null))),
                            'half_day' => $attendance->half_day_reason ?: ($attendance->status_reason ?: ($attendance->remarks ?: ($attendance->lwp_reason ?: null))),
                            'absent' => $attendance->status_reason ?: ($attendance->remarks ?: ($attendance->lwp_reason ?: null)),
                            'punch_blocked' => $attendance->blocked_reason ?: ($attendance->block_reason ?: ($attendance->status_reason ?: ($attendance->remarks ?: null))),
                            'missed_punch' => $attendance->missed_punch_reason ?: ($attendance->lwp_reason ?: ($attendance->status_reason ?: ($attendance->remarks ?: null))),
                            'unlocked', 'awaiting_punch_in' => $attendance->unlock_remarks ?: ($attendance->approval_remarks ?: ($attendance->status_reason ?: null)),
                            default => $attendance->half_day_reason 
                                ?: ($attendance->lwp_reason 
                                ?: ($attendance->missed_punch_reason
                                ?: ($attendance->status_reason 
                                ?: ($attendance->remarks 
                                ?: ($attendance->blocked_reason
                                ?: ($attendance->block_reason
                                ?: ($attendance->unlock_remarks 
                                ?: ($attendance->approval_remarks ?: null)))))))),
                        };

                        if ($isRegApproved) {
                            if (empty($reasonText) || str_contains(strtolower((string) $reasonText), 'auto marked absent') || str_contains(strtolower((string) $reasonText), 'never punched in')) {
                                $reasonText = $attendance->hr_approval_note 
                                    ?: ($attendance->unlock_remarks 
                                    ?: (!empty($hasApprovedReg) ? ($hasApprovedReg->reason ? 'Regularization: ' . $hasApprovedReg->reason : 'Approved via Regularization') : 'Regularization Approved'));
                            }
                        }
                    @endphp
                    @if(!empty($reasonText))
                        <div style="min-width: 180px; max-width: 340px; font-size: 12px; color: #344054; font-weight: 500; line-height: 1.45; white-space: normal; word-break: break-word;" title="{{ $reasonText }}">
                            {{ $reasonText }}
                        </div>
                    @else
                        <span class="text-muted" style="font-size: 12px;">-</span>
                    @endif
                </td>

                <td style="min-width: 120px;">
                    <div style="display: flex; gap: 4px; align-items: center; flex-wrap: wrap;">
                        @if($isLate)
                        <span class="flag flag-late">Late</span>
                        @endif

                        @if($isEarly)
                        <span class="flag flag-early">Early</span>
                        @endif

                        @if($isBlocked)
                        <span class="flag flag-blocked">Blocked</span>
                        @endif

                        @if($isMissed)
                        <span class="flag flag-missed">Missed</span>
                        @endif

                        @if(!$isLate && !$isEarly && !$isBlocked && !$isMissed)
                        <span class="flag flag-clear">Clear</span>
                        @endif
                    </div>
                </td>

                <td>
                    @php
                        $firstLog = $attendance->workLogs->first();
                        $logPayload = null;
                        $repTitle = 'Work Report Submitted';
                        $repDesc = null;
                        $repStatus = 'Completed';
                        $projectsList = [];
                        $requirementsList = [];
                        $testStatus = ['tested' => false, 'completed' => false];
                        $issues = [];
                        $notes = null;

                        if ($firstLog) {
                            $tasks = $firstLog->work_summary_json;
                            if (is_string($tasks)) {
                                $tasks = json_decode($tasks, true);
                            }

                            if (is_array($tasks)) {
                                if (isset($tasks['projects']) && is_array($tasks['projects'])) {
                                    $projectsList = $tasks['projects'];
                                    foreach ($projectsList as $p) {
                                        $pName = $p['project_name'] ?? $p['name'] ?? 'Project';
                                        if (!empty($pName) && $repTitle === 'Work Report Submitted') {
                                            $repTitle = $pName;
                                        }
                                        if (isset($p['tasks']) && is_array($p['tasks'])) {
                                            foreach ($p['tasks'] as $t) {
                                                $tName = $t['task_name'] ?? $t['description'] ?? $t['task'] ?? $t['title'] ?? 'Task';
                                                $tDone = (isset($t['is_completed']) ? ($t['is_completed'] == 1 || $t['is_completed'] === true || $t['is_completed'] === 'true') : (isset($t['completed']) ? ($t['completed'] == 1 || $t['completed'] === true || $t['completed'] === 'true') : true));
                                                $requirementsList[] = [
                                                    'text' => $tName,
                                                    'done' => $tDone,
                                                    'project' => $pName
                                                ];
                                            }
                                        }
                                    }
                                }

                                if (empty($requirementsList)) {
                                    $reqItems = $tasks['requirements'] ?? ($tasks['tasks'] ?? []);
                                    if (is_array($reqItems)) {
                                        $requirementsList = $reqItems;
                                    }
                                }

                                if (isset($tasks['today_work_status']) && !empty($tasks['today_work_status'])) {
                                    $repStatus = ucfirst($tasks['today_work_status']);
                                } elseif (isset($tasks['current_status']) && !empty($tasks['current_status'])) {
                                    $repStatus = ucfirst($tasks['current_status']);
                                } elseif (isset($tasks['status']) && !empty($tasks['status'])) {
                                    $repStatus = ucfirst($tasks['status']);
                                }

                                if ($repTitle === 'Work Report Submitted' && !empty($tasks['task_name'])) {
                                    $repTitle = $tasks['task_name'];
                                } elseif ($repTitle === 'Work Report Submitted' && !empty($tasks['title'])) {
                                    $repTitle = $tasks['title'];
                                }

                                $rawDesc = $tasks['description'] ?? ($tasks['today_work_description'] ?? null);
                                if ($rawDesc && !str_contains($rawDesc, '☑') && !str_contains($rawDesc, '☐')) {
                                    $repDesc = $rawDesc;
                                } else {
                                    if ($repStatus) {
                                        $repDesc = "Today's Work Status: " . ucfirst($repStatus);
                                    } else {
                                        $repDesc = "Work report submitted with project tasks.";
                                    }
                                }

                                if (isset($tasks['test_status']) && is_array($tasks['test_status'])) {
                                    $testStatus = [
                                        'tested' => $tasks['test_status']['tested'] ?? false,
                                        'completed' => $tasks['test_status']['completed'] ?? false,
                                    ];
                                } else {
                                    $stLower = strtolower($repStatus);
                                    $isTested = in_array($stLower, ['testing', 'done', 'completed', 'tested', 'yes'], true);
                                    $isCompleted = in_array($stLower, ['done', 'completed', 'yes'], true);
                                    $testStatus = [
                                        'tested' => $isTested,
                                        'completed' => $isCompleted,
                                    ];
                                }

                                $rawIssues = $tasks['issues_blockers'] ?? ($tasks['issues'] ?? []);
                                if (is_array($rawIssues)) {
                                    $issues = $rawIssues;
                                } elseif (is_string($rawIssues) && trim($rawIssues) !== '' && strtolower(trim($rawIssues)) !== 'no issues' && strtolower(trim($rawIssues)) !== 'none') {
                                    $issues = [$rawIssues];
                                }

                                $notes = $tasks['additional_notes'] ?? ($tasks['remarks'] ?? ($tasks['notes'] ?? null));
                            } else {
                                $repDesc = $firstLog->work_summary ?? 'No summary provided.';
                            }

                            $logPayload = [
                                'id' => $firstLog->id,
                                'work_log_id' => $firstLog->id,
                                'employee_name' => $employeeName,
                                'employee_code' => $employeeCode,
                                'passport_photo_url' => null,
                                'employee_initial' => resolveEmployeeInitials($attendance->employee ?? $attendance),
                                'department' => optional(optional($attendance->employee)->department)->name ?? 'Staff',
                                'designation' => optional(optional($attendance->employee)->designation)->name ?? 'Member',
                                'work_date' => $attendance->attendance_date ? \Carbon\Carbon::parse($attendance->attendance_date)->format('d M Y') : '-',
                                'shift_name' => optional($attendance->attendanceTime)->name ?? 'Default Shift',
                                'attendance_status' => ($attendance->attendance_status ?? 'present') === 'absent' && ($attendance->is_lwp ?? false) ? '🔴 ABSENT' : ($attendance->attendance_status ?? 'present'),
                                'is_lwp' => (bool) ($attendance->is_lwp ?? false),
                                'title' => $repTitle,
                                'description' => $repDesc,
                                'status' => $repStatus,
                                'work_mode' => strtoupper($attendance->work_mode ?? 'WFO'),
                                'submitted_time' => $firstLog->created_at ? $firstLog->created_at->format('h:i A') : '-',
                                'projects' => $projectsList,
                                'requirements' => $requirementsList,
                                'test_status' => $testStatus,
                                'issues' => $issues,
                                'notes' => $notes,
                            ];
                        }
                    @endphp
                    @if($firstLog && $logPayload)
                        @php
                            $taskCount = is_array($requirementsList) ? count($requirementsList) : 0;
                            $tasksLabel = $taskCount . ' ' . \Illuminate\Support\Str::plural('Task', $taskCount);
                            $stLower = strtolower($repStatus);
                            $statusClass = ($stLower === 'completed' || $stLower === 'done') ? 'badge-present' : ($stLower === 'testing' ? 'badge-info' : 'badge-half_day');
                        @endphp
                        <div role="button" class="d-flex flex-column gap-1" style="max-width: 200px; cursor: pointer;" 
                             data-work-log="{{ json_encode($logPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                             onclick="parseAndOpenWorkReport(this)"
                             title="Click to view work report">
                            <div style="font-size: 12px; font-weight: 700; color: #1D2939; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $repTitle }}">
                                {{ $repTitle }}
                            </div>
                            <div class="d-flex align-items-center gap-1 mt-1">
                                <span class="badge-premium-pill badge-wfo" style="font-size: 9px; padding: 3px 8px; font-weight: 800; border-radius: 6px;">
                                    <i class="fas fa-list-check" style="font-size: 8px;"></i> {{ $tasksLabel }}
                                </span>
                                <span class="badge-premium-pill {{ $statusClass }}" style="font-size: 9px; padding: 3px 8px; font-weight: 800; border-radius: 6px; text-transform: uppercase;">
                                    {{ $repStatus }}
                                </span>
                            </div>
                        </div>
                    @else
                        <span class="text-muted" style="font-size: 12px; font-style: italic;">No Report</span>
                    @endif
                </td>

                <td>
                    <div class="att-action-wrap dropdown">
                        <button type="button" class="action-dot" data-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>

                        <div class="dropdown-menu dropdown-menu-right att-action-menu">
                            <button type="button"
                                class="dropdown-item"
                                data-toggle="modal"
                                data-target="#viewModal{{ $attendance->id }}">
                                <i class="fas fa-eye text-info"></i>
                                <span>View Details</span>
                            </button>

                            @if($firstLog && $logPayload)
                                <button type="button"
                                    class="dropdown-item"
                                    data-work-log="{{ json_encode($logPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                                    onclick="parseAndOpenWorkReport(this)">
                                    <i class="fas fa-clipboard-list text-primary"></i>
                                    <span>View Work Report</span>
                                </button>
                            @else
                                <button type="button" class="dropdown-item disabled" disabled>
                                    <i class="fas fa-clipboard-list text-muted"></i>
                                    <span>No Work Report</span>
                                </button>
                            @endif

                            @if(!$isMyAttendance)
                                @if(($canManageAttendance ?? false) || (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super_admin')))
                                <button type="button"
                                    class="dropdown-item"
                                    data-toggle="modal"
                                    data-target="#editModal{{ $attendance->id }}">
                                    <i class="fas fa-edit text-warning"></i>
                                    <span>Edit Attendance</span>
                                </button>
                                @endif
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if($attendances instanceof \Illuminate\Pagination\AbstractPaginator && $attendances->hasPages())
<div class="border-top bg-white att-pagination-wrap" style="border-bottom-left-radius:18px; border-bottom-right-radius:18px;">
    {{ $attendances->appends(request()->query())->links('vendor.pagination.orbo') }}
</div>
@endif

<div id="attRowModals">
    @foreach($attendances as $attendance)
        @include('hrms.attendance.partials.view-modal', ['attendance' => $attendance])

        @if(!$isMyAttendance)
            @if(($canManageAttendance ?? false) || (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super_admin')))
                @include('hrms.attendance.partials.edit-modal', ['attendance' => $attendance])
            @endif

            @include('hrms.attendance.partials.unlock-modal', ['attendance' => $attendance])
        @endif
    @endforeach
</div>

