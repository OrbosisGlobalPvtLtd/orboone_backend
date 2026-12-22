<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lead Operational Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; margin: 20px; }
        .header { background: #4B00E8; color: #fff; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header p { margin: 4px 0 0; font-size: 10px; opacity: 0.9; }
        .kpi-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi-grid td { width: 25%; border: 1px solid #CBD5E1; padding: 10px; background: #F8FAFC; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #64748B; font-weight: bold; }
        .kpi-val { font-size: 15px; font-weight: bold; color: #0F172A; margin-top: 3px; }
        h3 { font-size: 13px; margin: 14px 0 6px; color: #4B00E8; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #F1F5F9; text-align: left; padding: 6px 8px; border: 1px solid #CBD5E1; font-size: 10px; }
        table.data td { padding: 6px 8px; border: 1px solid #E2E8F0; font-size: 10.5px; }
        .text-right { text-align: right !important; }
    </style>
</head>
<body>
@php
    $totals = $report['totals'];
    $period = (! empty($filters['created_from']) || ! empty($filters['created_to']))
        ? trim(($filters['created_from'] ?? 'Start') . ' to ' . ($filters['created_to'] ?? 'Today'))
        : 'All Time';
    $pipeByCurr = collect($totals['active_pipeline_value_by_currency'] ?? [])->filter(fn ($v) => $v > 0);
    $pipeDisplay = $pipeByCurr->isNotEmpty()
        ? $pipeByCurr->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' / ')
        : ($defaultCurrency . ' ' . number_format((float) ($totals['active_pipeline_value'] ?? 0), 2));
@endphp

    <div class="header">
        <h1>Lead Management — Operational Report</h1>
        <p>Period: {{ $period }} | Generated: {{ now(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }} ({{ config('app.timezone', 'Asia/Kolkata') }})</p>
    </div>

    <table class="kpi-grid">
        <tr>
            <td><div class="kpi-label">Total Leads</div><div class="kpi-val">{{ $totals['total_leads'] }}</div></td>
            <td><div class="kpi-label">Win Rate (Closed)</div><div class="kpi-val">{{ $totals['win_rate_closed_pct'] }}% ({{ $totals['won_count'] }}/{{ $totals['closed_denominator'] }})</div></td>
            <td><div class="kpi-label">Active Pipeline Value</div><div class="kpi-val">{{ $pipeDisplay }}</div></td>
            <td><div class="kpi-label">Overdue Follow-ups</div><div class="kpi-val">{{ $totals['overdue_follow_ups'] }}</div></td>
        </tr>
    </table>

    <h3>By Stage</h3>
    <table class="data">
        <thead><tr><th>Stage</th><th class="text-right">Leads</th><th class="text-right">Value</th></tr></thead>
        <tbody>
            @foreach($stages as $sKey => $sLabel)
                @php
                    $stEntry = $report['by_stage'][$sKey] ?? null;
                    $stCount = (int) ($stEntry->lead_count ?? 0);
                    $stVal = $stEntry ? collect($stEntry->value_by_currency ?? [])->filter(fn ($v) => $v > 0)->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' / ') : '';
                @endphp
                <tr><td>{{ $sLabel }}</td><td class="text-right">{{ $stCount }}</td><td class="text-right">{{ $stVal ?: '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h3>By Source</h3>
    <table class="data">
        <thead><tr><th>Source</th><th class="text-right">Leads</th><th class="text-right">Won</th><th class="text-right">Lost</th><th class="text-right">Win %</th></tr></thead>
        <tbody>
            @forelse($report['by_source'] as $row)
                @php
                    $closed = (int) $row->won_count + (int) $row->lost_count;
                    $winPct = $closed > 0 ? round(((int) $row->won_count / $closed) * 100, 1) : 0;
                @endphp
                <tr>
                    <td>{{ $sources[$row->source] ?? $row->source }}</td>
                    <td class="text-right">{{ $row->lead_count }}</td>
                    <td class="text-right">{{ $row->won_count }}</td>
                    <td class="text-right">{{ $row->lost_count }}</td>
                    <td class="text-right">{{ $winPct }}%</td>
                </tr>
            @empty
                <tr><td colspan="5">No data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>By Owner</h3>
    <table class="data">
        <thead><tr><th>Owner</th><th class="text-right">Leads</th><th class="text-right">Won</th><th class="text-right">Lost</th><th class="text-right">Active Value</th></tr></thead>
        <tbody>
            @forelse($report['by_owner'] as $row)
                @php $ownerVal = collect($row->active_value_by_currency ?? [])->filter(fn ($v) => $v > 0)->map(fn ($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' / '); @endphp
                <tr>
                    <td>{{ $row->owner_name }}</td>
                    <td class="text-right">{{ $row->lead_count }}</td>
                    <td class="text-right">{{ $row->won_count }}</td>
                    <td class="text-right">{{ $row->lost_count }}</td>
                    <td class="text-right">{{ $ownerVal ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

