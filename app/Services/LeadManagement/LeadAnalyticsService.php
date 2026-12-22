<?php

namespace App\Services\LeadManagement;

use App\Models\Core\UserM;
use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Models\LeadManagement\LeadFollowUp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LeadAnalyticsService
{
    public const ACTIVE_STAGES = [
        'new',
        'contacted',
        'qualified',
        'meeting_scheduled',
        'proposal_sent',
        'negotiation',
    ];

    public function __construct(
        private LeadService $leadService,
        private LeadAccessScopeService $scopeService
    ) {
    }

    public function getPipelineBoard(array $filters, UserM $actor, int $perColumn = 15): array
    {
        $stages = self::ACTIVE_STAGES;
        if (! empty($filters['include_on_hold'])) {
            $stages[] = 'on_hold';
        }
        if (! empty($filters['include_won'])) {
            $stages[] = 'won';
        }
        if (! empty($filters['include_lost'])) {
            $stages[] = 'lost';
        }

        $outcome = (string) ($filters['outcome'] ?? '');
        if ($outcome === 'won') {
            $stages = ['won'];
        } elseif ($outcome === 'lost') {
            $stages = ['lost'];
        } elseif ($outcome === 'on_hold') {
            $stages = ['on_hold'];
        }

        $columns = [];
        foreach ($stages as $stage) {
            $columns[$stage] = $this->getPipelineColumn($stage, $filters, $actor, 1, $perColumn);
        }

        return $columns;
    }

    public function getPipelineColumn(string $stage, array $filters, UserM $actor, int $page = 1, int $perColumn = 15): array
    {
        $perColumn = min(max($perColumn, 5), 50);
        $page = max($page, 1);

        $columnFilters = array_merge($filters, ['stage' => $stage, 'sort' => 'updated_at', 'dir' => 'desc']);
        $baseQuery = $this->leadService->buildRegisterQuery($columnFilters, $actor, false);

        $currencyRows = (clone $baseQuery)
            ->reorder()
            ->selectRaw('currency, COUNT(*) as lead_count, COALESCE(SUM(estimated_value), 0) as total_value')
            ->groupBy('currency')
            ->get();
        $currencyTotals = $currencyRows
            ->mapWithKeys(fn ($row) => [(string) ($row->currency ?: Lead::defaultCurrency()) => (float) $row->total_value])
            ->all();
        $totalCount = (int) $currencyRows->sum('lead_count');

        $paginator = (clone $baseQuery)->paginate($perColumn, ['*'], 'page', $page);

        return [
            'stage' => $stage,
            'label' => Lead::STAGES[$stage] ?? ucfirst($stage),
            'total_count' => $totalCount,
            'total_value' => count($currencyTotals) === 1 ? reset($currencyTotals) : null,
            'total_value_by_currency' => $currencyTotals,
            'leads' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'has_more' => $paginator->hasMorePages(),
        ];
    }

    public function getDashboardData(array $filters, UserM $actor): array
    {
        $ownEmployeeId = $this->scopeService->getOwnEmployeeId($actor);
        $hasManagementScope = $this->scopeService->isGlobalViewScope($actor)
            || (method_exists($actor, 'hasPermission') && $actor->hasPermission('leads.view_team'));

        $scopeLabel = match (true) {
            $this->scopeService->isGlobalViewScope($actor) => 'Organization Scope',
            method_exists($actor, 'hasPermission') && $actor->hasPermission('leads.view_team') => 'Team Scope',
            default => 'My Leads Scope',
        };

        $personal = $this->computeScopeSummary($filters, $actor, true, $ownEmployeeId);
        $management = $hasManagementScope
            ? $this->computeScopeSummary($filters, $actor, false, $ownEmployeeId)
            : null;

        return [
            'scope_label' => $scopeLabel,
            'has_management_scope' => $hasManagementScope,
            'personal' => $personal,
            'management' => $management,
        ];
    }

    private function computeScopeSummary(array $filters, UserM $actor, bool $personalOnly, ?int $ownEmployeeId): array
    {
        $now = now(config('app.timezone', 'Asia/Kolkata'));
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $baseLeads = Lead::query()->notArchived();
        $this->scopeService->scopeLeadsQuery($baseLeads, $actor);

        if ($personalOnly) {
            if ($ownEmployeeId !== null) {
                $baseLeads->where('owner_employee_id', $ownEmployeeId);
            } else {
                $baseLeads->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['created_from'])) {
            $baseLeads->whereDate('created_at', '>=', $filters['created_from']);
        }
        if (! empty($filters['created_to'])) {
            $baseLeads->whereDate('created_at', '<=', $filters['created_to']);
        }

        $stageRows = (clone $baseLeads)
            ->selectRaw('stage, currency, COUNT(*) as lead_count, COALESCE(SUM(estimated_value), 0) as total_value')
            ->groupBy('stage', 'currency')
            ->get()
            ->groupBy('stage');

        $stageCount = static fn ($rows) => (int) collect($rows)->sum('lead_count');
        $totalLeads = (int) $stageRows->sum(fn ($rows) => $stageCount($rows));
        $newLeads = $stageCount($stageRows->get('new', collect()));
        $wonLeads = $stageCount($stageRows->get('won', collect()));
        $lostLeads = $stageCount($stageRows->get('lost', collect()));
        $onHoldLeads = $stageCount($stageRows->get('on_hold', collect()));
        $activeLeads = max(0, $totalLeads - $wonLeads - $lostLeads - $onHoldLeads);

        $activePipelineValue = 0.0;
        $activePipelineByCurrency = [];
        $stageDistribution = [];
        foreach (Lead::STAGES as $key => $label) {
            $rows = $stageRows->get($key, collect());
            $count = $stageCount($rows);
            $valueByCurrency = $rows->mapWithKeys(fn ($row) => [(string) ($row->currency ?: Lead::defaultCurrency()) => (float) $row->total_value])->all();
            if (! in_array($key, ['won', 'lost', 'on_hold'], true)) {
                foreach ($valueByCurrency as $currency => $value) {
                    $activePipelineByCurrency[$currency] = ($activePipelineByCurrency[$currency] ?? 0) + $value;
                }
            }
            $stageDistribution[$key] = [
                'stage' => $key,
                'label' => $label,
                'count' => $count,
                'value_by_currency' => $valueByCurrency,
            ];
        }

        $activePipelineValue = count($activePipelineByCurrency) === 1 ? (float) reset($activePipelineByCurrency) : null;

        $followUpBase = LeadFollowUp::query()
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereHas('lead', function (Builder $lq) use ($actor, $personalOnly, $ownEmployeeId) {
                $lq->whereNull('archived_at')->whereNotIn('stage', ['won', 'lost']);
                $this->scopeService->scopeLeadsQuery($lq, $actor);
                if ($personalOnly) {
                    if ($ownEmployeeId !== null) {
                        $lq->where('owner_employee_id', $ownEmployeeId);
                    } else {
                        $lq->whereRaw('1 = 0');
                    }
                }
            });

        $dueTodayCount = (clone $followUpBase)->whereBetween('due_at', [$todayStart, $todayEnd])->count();
        $overdueCount = (clone $followUpBase)->where('due_at', '<', $now)->count();

        $dueAndOverdueList = (clone $followUpBase)
            ->with(['lead:id,lead_code,company_name,full_name', 'assignee.user:id,name'])
            ->where('due_at', '<=', $todayEnd)
            ->orderBy('due_at')
            ->limit(8)
            ->get();

        $recentActivities = LeadActivity::query()
            ->with(['lead:id,lead_code,company_name', 'employee.user:id,name', 'creator:id,name'])
            ->whereHas('lead', function (Builder $lq) use ($actor, $personalOnly, $ownEmployeeId) {
                $lq->whereNull('archived_at');
                $this->scopeService->scopeLeadsQuery($lq, $actor);
                if ($personalOnly) {
                    if ($ownEmployeeId !== null) {
                        $lq->where('owner_employee_id', $ownEmployeeId);
                    } else {
                        $lq->whereRaw('1 = 0');
                    }
                }
            })
            ->orderByDesc('activity_at')
            ->limit(8)
            ->get();

        // Monthly trend uses the configured application timezone.
        $trendMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->subMonthsNoOverflow($i);
            $trendMonths[$m->format('Y-m')] = $m->format('M Y');
        }
        $trendStart = $now->copy()->subMonthsNoOverflow(5)->startOfMonth();
        $trendRows = (clone $baseLeads)
            ->where('created_at', '>=', $trendStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as created_cnt, SUM(CASE WHEN stage = 'won' THEN 1 ELSE 0 END) as won_cnt, SUM(CASE WHEN stage = 'lost' THEN 1 ELSE 0 END) as lost_cnt")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $monthlyTrend = [
            'labels' => array_values($trendMonths),
            'created' => [],
            'won' => [],
            'lost' => [],
        ];
        foreach (array_keys($trendMonths) as $ym) {
            $monthlyTrend['created'][] = (int) ($trendRows[$ym]->created_cnt ?? 0);
            $monthlyTrend['won'][] = (int) ($trendRows[$ym]->won_cnt ?? 0);
            $monthlyTrend['lost'][] = (int) ($trendRows[$ym]->lost_cnt ?? 0);
        }

        // Source Breakdown
        $sourceRows = (clone $baseLeads)
            ->selectRaw('source, COUNT(*) as lead_count')
            ->groupBy('source')
            ->orderByDesc('lead_count')
            ->get();
        $sourceBreakdown = [
            'labels' => $sourceRows->map(fn ($r) => Lead::SOURCES[$r->source] ?? ucfirst((string) $r->source))->values()->all(),
            'counts' => $sourceRows->map(fn ($r) => (int) $r->lead_count)->values()->all(),
        ];

        // Top Owners (for Management view)
        $topOwners = ! $personalOnly
            ? (clone $baseLeads)
                ->leftJoin('employees_new as emp', 'emp.id', '=', 'leads.owner_employee_id')
                ->leftJoin('users as u', 'u.id', '=', 'emp.user_id')
                ->selectRaw("leads.owner_employee_id, COALESCE(u.name, emp.employee_code, 'Unassigned') as owner_name, COUNT(*) as lead_count, SUM(CASE WHEN leads.stage = 'won' THEN 1 ELSE 0 END) as won_count, COALESCE(SUM(CASE WHEN leads.stage NOT IN ('won','lost','on_hold') THEN leads.estimated_value ELSE 0 END), 0) as active_value")
                ->groupBy('leads.owner_employee_id', 'u.name', 'emp.employee_code')
                ->orderByDesc('lead_count')
                ->limit(6)
                ->get()
            : collect();

        $closedTotal = $wonLeads + $lostLeads;

        return [
            'kpis' => [
                'total_leads' => $totalLeads,
                'new_leads' => $newLeads,
                'active_leads' => $activeLeads,
                'due_today' => $dueTodayCount,
                'overdue_follow_ups' => $overdueCount,
                'won_leads' => $wonLeads,
                'lost_leads' => $lostLeads,
                'active_pipeline_value' => $activePipelineValue,
                'active_pipeline_value_by_currency' => $activePipelineByCurrency,
                'win_rate_pct' => $closedTotal > 0 ? round(($wonLeads / $closedTotal) * 100, 1) : 0.0,
            ],
            'stage_distribution' => $stageDistribution,
            'monthly_trend' => $monthlyTrend,
            'source_breakdown' => $sourceBreakdown,
            'top_owners' => $topOwners,
            'due_and_overdue' => $dueAndOverdueList,
            'recent_activities' => $recentActivities,
        ];
    }

    public function getReportsData(array $filters, UserM $actor): array
    {
        $baseQuery = $this->leadService->buildRegisterQuery($filters, $actor, false);

        // 1. Created by period (YYYY-MM)
        $createdByPeriod = (clone $baseQuery)
            ->reorder()
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as lead_count")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // 2. Stage summary
        $stageCurrencyRows = (clone $baseQuery)
            ->reorder()
            ->selectRaw('stage, currency, COUNT(*) as lead_count, COALESCE(SUM(estimated_value), 0) as total_value')
            ->groupBy('stage', 'currency')
            ->get()
            ->groupBy('stage');

        $byStage = $stageCurrencyRows->map(function ($rows) {
            return (object) [
                'lead_count' => (int) $rows->sum('lead_count'),
                'value_by_currency' => $rows->mapWithKeys(fn ($row) => [(string) ($row->currency ?: Lead::defaultCurrency()) => (float) $row->total_value])->all(),
            ];
        });

        // 3. Source summary
        $bySource = (clone $baseQuery)
            ->reorder()
            ->selectRaw("source, COUNT(*) as lead_count, SUM(CASE WHEN stage = 'won' THEN 1 ELSE 0 END) as won_count, SUM(CASE WHEN stage = 'lost' THEN 1 ELSE 0 END) as lost_count, COALESCE(SUM(estimated_value), 0) as total_value")
            ->groupBy('source')
            ->orderByDesc('lead_count')
            ->get();

        // 4. Owner summary
        $ownerCurrencyRows = (clone $baseQuery)
            ->reorder()
            ->leftJoin('employees_new as emp', 'emp.id', '=', 'leads.owner_employee_id')
            ->leftJoin('users as u', 'u.id', '=', 'emp.user_id')
            ->selectRaw("leads.owner_employee_id, COALESCE(u.name, emp.employee_code, 'Unassigned') as owner_name, leads.currency, COUNT(*) as lead_count, SUM(CASE WHEN leads.stage = 'won' THEN 1 ELSE 0 END) as won_count, SUM(CASE WHEN leads.stage = 'lost' THEN 1 ELSE 0 END) as lost_count, COALESCE(SUM(CASE WHEN leads.stage NOT IN ('won','lost','on_hold') THEN leads.estimated_value ELSE 0 END), 0) as active_value")
            ->groupBy('leads.owner_employee_id', 'u.name', 'emp.employee_code', 'leads.currency')
            ->orderByDesc('lead_count')
            ->get();

        $byOwner = $ownerCurrencyRows->groupBy('owner_employee_id')->map(function ($rows) {
            $first = $rows->first();
            return (object) [
                'owner_employee_id' => $first->owner_employee_id,
                'owner_name' => $first->owner_name,
                'lead_count' => (int) $rows->sum('lead_count'),
                'won_count' => (int) $rows->sum('won_count'),
                'lost_count' => (int) $rows->sum('lost_count'),
                'active_value_by_currency' => $rows->mapWithKeys(fn ($row) => [(string) ($row->currency ?: Lead::defaultCurrency()) => (float) $row->active_value])->all(),
            ];
        })->sortByDesc('lead_count')->values();

        // 5. Lost reasons breakdown
        $lostReasons = (clone $baseQuery)
            ->reorder()
            ->where('stage', 'lost')
            ->selectRaw('lost_reason, COUNT(*) as lead_count')
            ->groupBy('lost_reason')
            ->orderByDesc('lead_count')
            ->get();

        $totalLeads = (int) $byStage->sum('lead_count');
        $wonCount = (int) ($byStage['won']->lead_count ?? 0);
        $lostCount = (int) ($byStage['lost']->lead_count ?? 0);
        $closedDenominator = $wonCount + $lostCount;

        $activePipelineValue = 0.0;
        $activePipelineByCurrency = [];
        foreach ($byStage as $st => $row) {
            if (! in_array($st, ['won', 'lost', 'on_hold'], true)) {
                foreach ($row->value_by_currency as $currency => $value) {
                    $activePipelineByCurrency[$currency] = ($activePipelineByCurrency[$currency] ?? 0) + $value;
                }
            }
        }
        $activePipelineValue = count($activePipelineByCurrency) === 1 ? (float) reset($activePipelineByCurrency) : null;

        // 6. Overdue follow-ups summary within filtered leads
        $now = now(config('app.timezone', 'Asia/Kolkata'));
        $leadIdsSub = (clone $baseQuery)->reorder()->select('leads.id');
        $overdueFollowUpsCount = LeadFollowUp::query()
            ->whereIn('lead_id', $leadIdsSub)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where('due_at', '<', $now)
            ->count();

        return [
            'totals' => [
                'total_leads' => $totalLeads,
                'won_count' => $wonCount,
                'lost_count' => $lostCount,
                'closed_denominator' => $closedDenominator,
                'win_rate_closed_pct' => $closedDenominator > 0 ? round(($wonCount / $closedDenominator) * 100, 1) : 0.0,
                'win_rate_total_pct' => $totalLeads > 0 ? round(($wonCount / $totalLeads) * 100, 1) : 0.0,
                'active_pipeline_value' => $activePipelineValue,
                'active_pipeline_value_by_currency' => $activePipelineByCurrency,
                'overdue_follow_ups' => $overdueFollowUpsCount,
            ],
            'created_by_period' => $createdByPeriod,
            'by_stage' => $byStage,
            'by_source' => $bySource,
            'by_owner' => $byOwner,
            'lost_reasons' => $lostReasons,
        ];
    }
}

