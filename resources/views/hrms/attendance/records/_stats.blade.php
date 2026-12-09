@php
    $isPaginator = $attendances instanceof \Illuminate\Pagination\AbstractPaginator;
    $recordItems = $isPaginator ? collect($attendances->items()) : collect($attendances);
    $totalRecords = isset($stats['total']) ? (int) $stats['total'] : ($isPaginator ? $attendances->total() : $recordItems->count());
    $presentRecords = isset($stats['present']) ? (int) $stats['present'] : $recordItems->filter(fn($a) => optional($a->attendanceType)->code === 'present' || ($a->attendance_status ?? '') === 'present')->count();
    $lateRecords = isset($stats['late']) ? (int) $stats['late'] : $recordItems->filter(fn($a) => ($a->is_late ?? $a->late_mark ?? false))->count();
    $blockedRecords = isset($stats['blocked']) ? (int) $stats['blocked'] : $recordItems->filter(fn($a) => ($a->is_blocked ?? $a->is_punch_blocked ?? false))->count();
    $missedRecords = isset($stats['missed_punch']) ? (int) $stats['missed_punch'] : $recordItems->filter(fn($a) => ($a->missed_punch ?? $a->is_missed_punch ?? false) || ($a->attendance_status ?? '') === 'missed_punch')->count();
    $halfDayRecords = isset($stats['half_day']) ? (int) $stats['half_day'] : $recordItems->filter(fn($a) => ($a->is_half_day ?? false) || ($a->attendance_status ?? '') === 'half_day')->count();
    $wfoRecords = isset($stats['wfo']) ? (int) $stats['wfo'] : $recordItems->filter(fn($a) => strtolower($a->work_mode ?? '') === 'wfo')->count();
    $wfhRecords = isset($stats['wfh']) ? (int) $stats['wfh'] : $recordItems->filter(fn($a) => strtolower($a->work_mode ?? '') === 'wfh')->count();
@endphp

<div class="att-metric-grid">
    <div class="att-metric" style="--metric-color:#12B76A;--metric-soft:#E8F8EF;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-list"></i></div>
            <div class="att-metric-value">{{ $totalRecords }}</div>
        </div>
        <div class="att-metric-label">Total Records</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#16A34A;--metric-soft:#DCFCE7;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-check-circle"></i></div>
            <div class="att-metric-value">{{ $presentRecords }}</div>
        </div>
        <div class="att-metric-label">Present</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#F97316;--metric-soft:#FFF7ED;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-user-clock"></i></div>
            <div class="att-metric-value">{{ $lateRecords }}</div>
        </div>
        <div class="att-metric-label">Late</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#D97706;--metric-soft:#FEF3C7;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-exclamation-circle"></i></div>
            <div class="att-metric-value">{{ $missedRecords }}</div>
        </div>
        <div class="att-metric-label">Missed Punch</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#F59E0B;--metric-soft:#FEF3C7;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-business-time"></i></div>
            <div class="att-metric-value">{{ $halfDayRecords }}</div>
        </div>
        <div class="att-metric-label">Half Day</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#4F46E5;--metric-soft:#EEF2FF;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-building"></i></div>
            <div class="att-metric-value">{{ $wfoRecords }}</div>
        </div>
        <div class="att-metric-label">WFO</div>
        <div class="att-metric-line"></div>
    </div>
    <div class="att-metric" style="--metric-color:#0E7490;--metric-soft:#ECFEFF;">
        <div class="att-metric-top">
            <div class="att-metric-icon"><i class="fas fa-home"></i></div>
            <div class="att-metric-value">{{ $wfhRecords }}</div>
        </div>
        <div class="att-metric-label">WFH</div>
        <div class="att-metric-line"></div>
    </div>
</div>

