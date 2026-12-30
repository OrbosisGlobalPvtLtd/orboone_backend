<?php

namespace App\Http\Controllers\Web\LeadManagement;

use App\Http\Controllers\Concerns\ModuleCrudPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\LeadManagement\AssignLeadRequest;
use App\Http\Requests\LeadManagement\CancelLeadFollowUpRequest;
use App\Http\Requests\LeadManagement\ChangeLeadStageRequest;
use App\Http\Requests\LeadManagement\CompleteLeadFollowUpRequest;
use App\Http\Requests\LeadManagement\ConvertLeadToProjectRequest;
use App\Http\Requests\LeadManagement\RescheduleLeadFollowUpRequest;
use App\Http\Requests\LeadManagement\StoreLeadActivityRequest;
use App\Http\Requests\LeadManagement\StoreLeadFollowUpRequest;
use App\Http\Requests\LeadManagement\StoreLeadRequest;
use App\Http\Requests\LeadManagement\UpdateLeadActivityRequest;
use App\Http\Requests\LeadManagement\UpdateLeadRequest;
use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Models\LeadManagement\LeadFollowUp;
use App\Services\LeadManagement\LeadAccessScopeService;
use App\Services\LeadManagement\LeadAnalyticsService;
use App\Services\LeadManagement\LeadDuplicateService;
use App\Services\LeadManagement\LeadService;
use App\Services\ProjectManagement\ProjectAccessScopeS;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeadController extends Controller
{
    use ModuleCrudPage;

    public function __construct(
        private LeadService $leadService,
        private LeadDuplicateService $duplicateService,
        private LeadAccessScopeService $scopeService,
        private LeadAnalyticsService $analyticsService,
        private ProjectAccessScopeS $projectScope
    ) {}

    public function index(Request $request)
    {
        return $this->renderRegister($request, false);
    }

    public function myLeads(Request $request)
    {
        return $this->renderRegister($request, true);
    }

    public function followUps(Request $request)
    {
        abort_unless($this->scopeService->canViewAnyLeads(), 403);

        $actor = Auth::user();
        $statusFilter = (string) $request->query('status', 'open');
        $assigneeId = (int) $request->query('assignee_employee_id', 0);
        $myOnly = $request->boolean('my_only');
        $perPage = in_array((int) $request->query('per_page', 15), LeadService::PER_PAGE_OPTIONS, true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $query = LeadFollowUp::query()
            ->with([
                'lead' => fn($q) => $q->select(['id', 'lead_code', 'company_name', 'full_name', 'stage', 'owner_employee_id']),
                'assignee.user:id,name',
            ])
            ->whereHas('lead', function ($lq) use ($actor) {
                $lq->whereNull('archived_at');
                $this->scopeService->scopeLeadsQuery($lq, $actor);
            });

        if ($myOnly) {
            $ownId = $this->scopeService->getOwnEmployeeId($actor);
            $query->where('assignee_employee_id', $ownId ?: 0);
        } elseif ($assigneeId > 0) {
            $query->where('assignee_employee_id', $assigneeId);
        }

        $now = now(config('app.timezone', 'Asia/Kolkata'));
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        match ($statusFilter) {
            'overdue' => $query->whereNotIn('status', ['completed', 'cancelled'])->where('due_at', '<', $now),
            'due_today' => $query->whereNotIn('status', ['completed', 'cancelled'])->whereBetween('due_at', [$todayStart, $todayEnd]),
            'upcoming' => $query->whereNotIn('status', ['completed', 'cancelled'])->where('due_at', '>=', $now),
            'completed' => $query->where('status', 'completed'),
            'cancelled' => $query->where('status', 'cancelled'),
            'all' => null,
            default => $query->whereNotIn('status', ['completed', 'cancelled']),
        };

        $followUps = $query->orderBy('due_at')->paginate($perPage)->withQueryString();

        $assigneeQuery = $this->eligibleEmployeesQuery();
        if (! $this->scopeService->isGlobalViewScope($actor)) {
            $visibleIds = $this->userHasPermission('leads.view_team')
                ? $this->scopeService->getTeamEmployeeIds($actor)
                : array_filter([$this->scopeService->getOwnEmployeeId($actor)]);
            $assigneeQuery->whereIn('employees_new.id', ! empty($visibleIds) ? $visibleIds : [0]);
        }

        return view('lead_management.leads.follow_ups', [
            'followUps' => $followUps,
            'statusFilter' => $statusFilter,
            'assigneeId' => $assigneeId,
            'myOnly' => $myOnly,
            'perPage' => $perPage,
            'perPageOptions' => LeadService::PER_PAGE_OPTIONS,
            'assigneeOptions' => $assigneeQuery->orderBy('display_name')->get(),
        ]);
    }

    private function renderRegister(Request $request, bool $myLeadsOnly)
    {
        abort_unless($this->scopeService->canViewAnyLeads(), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'stage' => ['nullable', 'string', Rule::in(array_keys(Lead::STAGES))],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'service_interest' => ['nullable', 'string', Rule::in(array_keys(Lead::SERVICE_INTERESTS))],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'follow_up_from' => ['nullable', 'date'],
            'follow_up_to' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
            'conversion_status' => ['nullable', 'string', Rule::in(['not_converted', 'converted', 'failed'])],
            'overdue_follow_up' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(array_keys(LeadService::SORTABLE_COLUMNS))],
            'dir' => ['nullable', 'string', Rule::in(['asc', 'desc', 'ASC', 'DESC'])],
            'per_page' => ['nullable', 'integer', Rule::in(LeadService::PER_PAGE_OPTIONS)],
        ]);

        $filters = [
            'search' => $validated['search'] ?? '',
            'stage' => $validated['stage'] ?? '',
            'owner_employee_id' => $validated['owner_employee_id'] ?? '',
            'source' => $validated['source'] ?? '',
            'service_interest' => $validated['service_interest'] ?? '',
            'created_from' => $validated['created_from'] ?? '',
            'created_to' => $validated['created_to'] ?? '',
            'follow_up_from' => $validated['follow_up_from'] ?? '',
            'follow_up_to' => $validated['follow_up_to'] ?? '',
            'outcome' => $validated['outcome'] ?? '',
            'conversion_status' => $validated['conversion_status'] ?? '',
            'overdue_follow_up' => ! empty($validated['overdue_follow_up']),
            'sort' => $validated['sort'] ?? 'updated_at',
            'dir' => strtolower((string) ($validated['dir'] ?? 'desc')),
        ];

        $perPage = (int) ($validated['per_page'] ?? 15);
        $actor = Auth::user();

        $leads = $this->leadService
            ->buildRegisterQuery($filters, $actor, $myLeadsOnly)
            ->paginate($perPage)
            ->withQueryString();

        $leadActions = [];
        foreach ($leads->items() as $item) {
            $leadActions[$item->id] = [
                'edit' => $this->scopeService->canEditLead($item, $actor),
                'delete' => $this->scopeService->canArchiveLead($item, $actor),
            ];
        }

        $ownerQuery = $this->eligibleEmployeesQuery();

        if (! $this->scopeService->isGlobalViewScope($actor)) {
            $visibleIds = $this->userHasPermission('leads.view_team')
                ? $this->scopeService->getTeamEmployeeIds($actor)
                : array_filter([$this->scopeService->getOwnEmployeeId($actor)]);

            $ownerQuery->whereIn('employees_new.id', ! empty($visibleIds) ? $visibleIds : [0]);
        }

        $ownerOptions = $ownerQuery->orderBy('display_name')->get();

        return view('lead_management.leads.index', [
            'leads' => $leads,
            'leadActions' => $leadActions,
            'myLeadsOnly' => $myLeadsOnly,
            'filters' => $filters,
            'perPage' => $perPage,
            'perPageOptions' => LeadService::PER_PAGE_OPTIONS,
            'stages' => Lead::STAGES,
            'sources' => Lead::SOURCES,
            'serviceInterests' => Lead::SERVICE_INTERESTS,
            'ownerOptions' => $ownerOptions,
            'sortableColumns' => array_keys(LeadService::SORTABLE_COLUMNS),
            'canCreate' => $this->scopeService->canCreateLead($actor),
        ]);
    }

    private function eligibleEmployeesQuery()
    {
        return $this->scopeService->activeEligibleEmployeesQuery();
    }

    public function create()
    {
        abort_unless($this->scopeService->canCreateLead(), 403);

        $employees = $this->eligibleEmployeesQuery()
            ->orderBy('display_name')
            ->get();

        $ownEmployeeId = $this->scopeService->getOwnEmployeeId();
        $allowedOwnerIds = $this->scopeService->getAssignableOwnerEmployeeIds();

        if ($allowedOwnerIds !== null) {
            $employees = $employees->whereIn('id', $allowedOwnerIds)->values();
        }

        return view('lead_management.leads.create', [
            'employees' => $employees,
            'ownEmployeeId' => $ownEmployeeId,
            'canAssignAny' => $allowedOwnerIds === null,
            'canOverrideDuplicate' => $this->scopeService->canOverrideDuplicate(),
            'sources' => Lead::SOURCES,
            'serviceInterests' => Lead::SERVICE_INTERESTS,
            'priorities' => Lead::PRIORITIES,
            'industries' => Lead::configuredIndustries(),
            'currencies' => Lead::configuredCurrencies(),
            'defaultCurrency' => Lead::defaultCurrency(),
        ]);
    }

    public function checkDuplicates(Request $request): JsonResponse
    {
        $ignoreLeadId = $request->filled('ignore_lead_id') ? (int) $request->input('ignore_lead_id') : null;
        $canOverride = false;

        if ($ignoreLeadId !== null) {
            $editingLead = Lead::findOrFail($ignoreLeadId);
            abort_unless($this->scopeService->canEditLead($editingLead), 403);
            $canOverride = $this->scopeService->canOverrideDuplicateForEdit($editingLead);
        } else {
            abort_unless($this->scopeService->canCreateLead(), 403);
            $canOverride = $this->scopeService->canOverrideDuplicate();
        }

        $duplicates = $this->duplicateService->findPotentialDuplicates(
            $request->input('email'),
            $request->input('phone'),
            $request->input('company_name'),
            $request->input('website'),
            $ignoreLeadId
        );

        $visibleDuplicates = [];
        $hasRestrictedDuplicates = false;

        foreach ($duplicates as $lead) {
            if ($this->scopeService->canViewLead($lead)) {
                $visibleDuplicates[] = [
                    'id' => $lead->id,
                    'lead_code' => $lead->lead_code,
                    'full_name' => $lead->full_name,
                    'company_name' => $lead->company_name,
                    'email' => $lead->email,
                    'phone' => $lead->phone,
                    'stage' => Lead::STAGES[$lead->stage] ?? $lead->stage,
                    'owner_name' => optional(optional($lead->owner)->user)->name ?? 'Unassigned',
                ];
            } else {
                $hasRestrictedDuplicates = true;
            }
        }

        return response()->json([
            'success' => true,
            'has_duplicates' => $duplicates->isNotEmpty(),
            'has_restricted_duplicates' => $hasRestrictedDuplicates,
            'can_override' => $canOverride,
            'duplicates' => $visibleDuplicates,
        ]);
    }

    public function store(StoreLeadRequest $request)
    {
        $data = $request->validated();

        try {
            $lead = $this->leadService->createLead($data, Auth::user());

            return redirect()
                ->route('lead_management.leads.show', $lead->id)
                ->with('success', "Lead {$lead->lead_code} created successfully.");
        } catch (ValidationException $e) {
            throw $e;
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Lead creation failed', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Unable to save the lead right now. Please try again.');
        }
    }

    public function show(Request $request, Lead $lead)
    {
        abort_unless($this->scopeService->canViewLead($lead), 403);

        $stagePrompt = $request->validate([
            'target_stage' => ['nullable', 'string', Rule::in(array_keys(Lead::STAGES))],
        ])['target_stage'] ?? null;

        $activityLimit = min(max((int) $request->query('activity_limit', 15), 5), 100);
        $auditLimit = min(max((int) $request->query('audit_limit', 15), 5), 100);
        $followUpLimit = min(max((int) $request->query('follow_up_limit', 15), 5), 100);

        $lead->loadCount(['activities', 'auditLogs', 'followUps']);
        $lead->load([
            'owner.user:id,name,email',
            'creator:id,name',
            'convertedProject:id,project_code,name,client_name,status,delivery_head_employee_id,start_date,end_date,created_by,source_lead_id',
            'convertedProject.deliveryHead.user:id,name',
            'projectConversion.converter:id,name',
            'auditLogs' => fn($q) => $q->orderByDesc('created_at')->orderByDesc('id')->limit($auditLimit),
            'followUps' => fn($q) => $q->with(['assignee.user:id,name', 'completer:id,name'])->orderBy('due_at')->limit($followUpLimit),
            'activities' => fn($q) => $q->with(['employee.user:id,name', 'creator:id,name'])->orderByDesc('activity_at')->limit($activityLimit),
        ]);

        $returnUrl = (string) $request->query('return_url', '');
        $returnUrl = str_starts_with($returnUrl, '/lead-management/') ? $returnUrl : null;
        $backUrl = $returnUrl ?? route('lead_management.leads.index');

        $canAssign = $this->scopeService->canAssignLead($lead);
        $canManageFollowUps = $this->scopeService->canManageFollowUps($lead);
        $assignableEmployees = collect();
        if ($canAssign || $canManageFollowUps) {
            $assignQuery = $this->eligibleEmployeesQuery();
            $allowedOwnerIds = $this->scopeService->getAssignableOwnerEmployeeIds();
            if ($allowedOwnerIds !== null) {
                $assignQuery->whereIn('employees_new.id', ! empty($allowedOwnerIds) ? $allowedOwnerIds : [0]);
            }
            $assignableEmployees = $assignQuery->orderBy('display_name')->get();
        }

        $conversionEmployees = $this->scopeService->canConvertLead($lead)
            ? $this->scopeService->activeEligibleEmployeesQuery()->orderBy('display_name')->get()
            : collect();

        return view('lead_management.leads.show', [
            'lead' => $lead,
            'backUrl' => $backUrl,
            'returnUrl' => $returnUrl,
            'stagePrompt' => $stagePrompt,
            'limits' => [
                'activity' => $activityLimit,
                'audit' => $auditLimit,
                'follow_up' => $followUpLimit,
            ],
            'assignableEmployees' => $assignableEmployees,
            'conversionEmployees' => $conversionEmployees,
            'canViewConvertedProject' => $lead->converted_project_id
                ? $this->projectScope->canAccessProject((int) $lead->converted_project_id)
                : false,
            'stages' => Lead::STAGES,
            'lostReasons' => Lead::LOST_REASONS,
            'activityTypes' => LeadActivity::TYPES,
            'sources' => Lead::SOURCES,
            'serviceInterests' => Lead::SERVICE_INTERESTS,
            'priorities' => Lead::PRIORITIES,
            'capabilities' => [
                'edit' => $this->scopeService->canEditLead($lead),
                'assign' => $canAssign,
                'stage_change' => $this->scopeService->canChangeStage($lead),
                'activity_manage' => $this->scopeService->canManageActivities($lead),
                'followup_manage' => $canManageFollowUps,
                'close' => $this->scopeService->canCloseLead($lead),
                'reopen' => $this->scopeService->canReopenLead($lead),
                'archive' => $this->scopeService->canArchiveLead($lead),
                'convert' => $this->scopeService->canConvertLead($lead),
            ],
        ]);
    }

    public function edit(Lead $lead)
    {
        abort_unless($this->scopeService->canEditLead($lead), 403);

        $lead->load(['owner.user:id,name', 'creator:id,name']);

        $selectedInterests = [];
        $otherServiceInterest = '';
        foreach ((array) $lead->service_interests as $interest) {
            if (is_string($interest) && str_starts_with($interest, 'other: ')) {
                $selectedInterests[] = 'other';
                $otherServiceInterest = substr($interest, 7);
            } else {
                $selectedInterests[] = $interest;
            }
        }

        return view('lead_management.leads.edit', [
            'lead' => $lead,
            'selectedInterests' => $selectedInterests,
            'otherServiceInterest' => $otherServiceInterest,
            'canOverrideDuplicate' => $this->scopeService->canOverrideDuplicateForEdit($lead),
            'stages' => Lead::STAGES,
            'sources' => Lead::SOURCES,
            'serviceInterests' => Lead::SERVICE_INTERESTS,
            'priorities' => Lead::PRIORITIES,
            'industries' => Lead::configuredIndustries(),
            'currencies' => Lead::configuredCurrencies(),
            'defaultCurrency' => Lead::defaultCurrency(),
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead)
    {
        $updated = $this->leadService->updateLead($lead, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $updated->id)
            ->with('success', "Lead {$updated->lead_code} updated successfully.");
    }

    public function destroy(Lead $lead)
    {
        abort_unless($this->scopeService->canArchiveLead($lead), 403);

        $leadCode = $lead->lead_code;
        $this->leadService->archiveLead($lead, Auth::user());

        return redirect()
            ->back(fallback: route('lead_management.leads.index'))
            ->with('success', "Lead {$leadCode} deleted successfully.");
    }

    public function assign(AssignLeadRequest $request, Lead $lead)
    {
        $updated = $this->leadService->assignLead($lead, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $updated->id)
            ->with('success', "Lead {$updated->lead_code} ownership updated successfully.");
    }

    public function changeStage(ChangeLeadStageRequest $request, Lead $lead)
    {
        $updated = $this->leadService->changeStage($lead, $request->validated(), Auth::user());

        $stageLabel = Lead::STAGES[$updated->stage] ?? ucfirst($updated->stage);
        $returnUrl = $request->input('return_url');
        if (is_string($returnUrl) && str_starts_with($returnUrl, '/lead-management/')) {
            return redirect()->to($returnUrl)->with('success', "Lead {$updated->lead_code} stage updated to {$stageLabel}.");
        }

        return redirect()
            ->route('lead_management.leads.show', $updated->id)
            ->with('success', "Lead {$updated->lead_code} stage updated to {$stageLabel}.");
    }

    public function storeActivity(StoreLeadActivityRequest $request, Lead $lead)
    {
        $this->leadService->logActivity($lead, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', "Activity logged for {$lead->lead_code}.");
    }

    public function convertToProject(ConvertLeadToProjectRequest $request, Lead $lead)
    {
        try {
            $project = $this->leadService->convertToProject($lead, $request->validated(), Auth::user());
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return redirect()
                ->route('lead_management.leads.show', $lead->id)
                ->withInput()
                ->with('error', 'Project conversion could not be completed. The Won lead is safe; you can retry.');
        }

        if ($this->projectScope->canAccessProject((int) $project->id)) {
            return redirect()->route('projects.show', $project->id)
                ->with('success', "Lead {$lead->lead_code} converted to project {$project->project_code}.");
        }

        return redirect()->route('lead_management.leads.show', $lead->id)
            ->with('success', "Lead {$lead->lead_code} converted to project {$project->project_code}.");
    }

    public function updateActivity(UpdateLeadActivityRequest $request, Lead $lead, LeadActivity $activity)
    {
        $this->leadService->updateActivity($lead, $activity, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', "Activity corrected for {$lead->lead_code}.");
    }

    public function storeFollowUp(StoreLeadFollowUpRequest $request, Lead $lead)
    {
        $this->leadService->scheduleFollowUp($lead, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', "Follow-up scheduled for {$lead->lead_code}.");
    }

    public function rescheduleFollowUp(RescheduleLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp)
    {
        $this->leadService->rescheduleFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', 'Follow-up rescheduled successfully.');
    }

    public function completeFollowUp(CompleteLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp)
    {
        $this->leadService->completeFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', 'Follow-up marked as completed.');
    }

    public function cancelFollowUp(CancelLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp)
    {
        $this->leadService->cancelFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return redirect()
            ->route('lead_management.leads.show', $lead->id)
            ->with('success', "Follow-up cancelled.");
    }

    public function dashboard(Request $request)
    {
        abort_unless($this->scopeService->canViewAnyLeads(), 403);

        $validated = $request->validate([
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'view' => ['nullable', 'string', Rule::in(['personal', 'management'])],
        ]);

        $filters = [
            'created_from' => $validated['created_from'] ?? '',
            'created_to' => $validated['created_to'] ?? '',
        ];

        $actor = Auth::user();
        $data = $this->analyticsService->getDashboardData($filters, $actor);
        $activeView = ($validated['view'] ?? null) === 'management' && $data['has_management_scope']
            ? 'management'
            : ($data['has_management_scope'] && empty($validated['view']) ? 'management' : 'personal');

        return view('lead_management.leads.dashboard', [
            'dashboard' => $data,
            'activeView' => $activeView,
            'filters' => $filters,
            'defaultCurrency' => Lead::defaultCurrency(),
            'canCreate' => $this->scopeService->canCreateLead($actor),
            'canViewReports' => $this->scopeService->canViewReports($actor),
        ]);
    }

    public function pipeline(Request $request)
    {
        abort_unless($this->scopeService->canViewAnyLeads(), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
            'include_won' => ['nullable', 'boolean'],
            'include_lost' => ['nullable', 'boolean'],
            'include_on_hold' => ['nullable', 'boolean'],
        ]);

        $filters = [
            'search' => $validated['search'] ?? '',
            'owner_employee_id' => $validated['owner_employee_id'] ?? '',
            'source' => $validated['source'] ?? '',
            'created_from' => $validated['created_from'] ?? '',
            'created_to' => $validated['created_to'] ?? '',
            'outcome' => $validated['outcome'] ?? '',
            'include_won' => ! empty($validated['include_won']),
            'include_lost' => ! empty($validated['include_lost']),
            'include_on_hold' => ! empty($validated['include_on_hold']),
        ];

        $actor = Auth::user();
        $columns = $this->analyticsService->getPipelineBoard($filters, $actor, 15);
        $canChangeStageMap = [];
        $canCloseMap = [];
        foreach ($columns as $col) {
            foreach ($col['leads'] as $leadItem) {
                $canChangeStageMap[$leadItem->id] = $this->scopeService->canChangeStage($leadItem);
                $canCloseMap[$leadItem->id] = $this->scopeService->canCloseLead($leadItem);
            }
        }

        $ownerQuery = $this->eligibleEmployeesQuery();
        if (! $this->scopeService->isGlobalViewScope($actor)) {
            $visibleIds = $this->userHasPermission('leads.view_team')
                ? $this->scopeService->getTeamEmployeeIds($actor)
                : array_filter([$this->scopeService->getOwnEmployeeId($actor)]);
            $ownerQuery->whereIn('employees_new.id', ! empty($visibleIds) ? $visibleIds : [0]);
        }

        return view('lead_management.leads.pipeline', [
            'columns' => $columns,
            'canChangeStageMap' => $canChangeStageMap,
            'canCloseMap' => $canCloseMap,
            'filters' => $filters,
            'stages' => Lead::STAGES,
            'lostReasons' => Lead::LOST_REASONS,
            'sources' => Lead::SOURCES,
            'ownerOptions' => $ownerQuery->orderBy('display_name')->get(),
            'canCreate' => $this->scopeService->canCreateLead($actor),
        ]);
    }

    public function pipelineColumn(Request $request, string $stage): JsonResponse
    {
        abort_unless($this->scopeService->canViewAnyLeads(), 403);
        abort_unless(array_key_exists($stage, Lead::STAGES), 404);

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'search' => ['nullable', 'string', 'max:150'],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
            'include_won' => ['nullable', 'boolean'],
            'include_lost' => ['nullable', 'boolean'],
            'include_on_hold' => ['nullable', 'boolean'],
        ]);

        $page = max((int) ($validated['page'] ?? 1), 1);
        $filters = collect($validated)->except('page')->all();

        $column = $this->analyticsService->getPipelineColumn($stage, $filters, Auth::user(), $page, 15);

        $cards = collect($column['leads'])->map(fn(Lead $lead) => [
            'id' => $lead->id,
            'lead_code' => $lead->lead_code,
            'company_name' => $lead->company_name,
            'full_name' => $lead->full_name,
            'owner_name' => optional(optional($lead->owner)->user)->name ?? 'Unassigned',
            'estimated_value' => $lead->estimated_value !== null ? ($lead->currency ?? 'INR') . ' ' . number_format((float) $lead->estimated_value, 2) : null,
            'expected_close_date' => $lead->expected_close_date?->format('d M Y'),
            'next_follow_up_at' => $lead->next_follow_up_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A'),
            'is_overdue' => ($lead->overdue_follow_ups_count ?? 0) > 0 && ! in_array($lead->stage, ['won', 'lost'], true),
            'conversion_status' => $lead->conversion_status,
            'stage' => $lead->stage,
            'version' => $lead->version,
            'can_change_stage' => $this->scopeService->canChangeStage($lead),
            'can_close' => $this->scopeService->canCloseLead($lead),
            'show_url' => route('lead_management.leads.show', array_filter([
                'lead' => $lead->id,
                'return_url' => is_string($request->query('return_url')) && str_starts_with($request->query('return_url'), '/lead-management/')
                    ? $request->query('return_url')
                    : null,
            ])),
            'stage_url' => route('lead_management.leads.stage', $lead->id),
        ])->values();

        return response()->json([
            'success' => true,
            'stage' => $column['stage'],
            'total_count' => $column['total_count'],
            'current_page' => $column['current_page'],
            'has_more' => $column['has_more'],
            'cards' => $cards,
        ]);
    }

    public function reports(Request $request)
    {
        abort_unless($this->scopeService->canViewReports(), 403);

        $validated = $request->validate([
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'stage' => ['nullable', 'string', Rule::in(array_keys(Lead::STAGES))],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
        ]);

        $filters = [
            'created_from' => $validated['created_from'] ?? '',
            'created_to' => $validated['created_to'] ?? '',
            'owner_employee_id' => $validated['owner_employee_id'] ?? '',
            'source' => $validated['source'] ?? '',
            'stage' => $validated['stage'] ?? '',
            'outcome' => $validated['outcome'] ?? '',
        ];

        $actor = Auth::user();
        $report = $this->analyticsService->getReportsData($filters, $actor);

        $ownerQuery = $this->eligibleEmployeesQuery();
        if (! $this->scopeService->isGlobalViewScope($actor)) {
            $visibleIds = $this->userHasPermission('leads.view_team')
                ? $this->scopeService->getTeamEmployeeIds($actor)
                : array_filter([$this->scopeService->getOwnEmployeeId($actor)]);
            $ownerQuery->whereIn('employees_new.id', ! empty($visibleIds) ? $visibleIds : [0]);
        }

        return view('lead_management.leads.reports', [
            'report' => $report,
            'filters' => $filters,
            'stages' => Lead::STAGES,
            'sources' => Lead::SOURCES,
            'lostReasons' => Lead::LOST_REASONS,
            'defaultCurrency' => Lead::defaultCurrency(),
            'ownerOptions' => $ownerQuery->orderBy('display_name')->get(),
            'canExport' => $this->scopeService->canExportLeads($actor),
        ]);
    }

    public function exportReport(Request $request)
    {
        abort_unless($this->scopeService->canViewReports() && $this->scopeService->canExportLeads(), 403);

        $filters = $request->only(['created_from', 'created_to', 'owner_employee_id', 'source', 'stage', 'outcome']);
        $actor = Auth::user();
        $report = $this->analyticsService->getReportsData($filters, $actor);
        $totals = $report['totals'];
        $filename = 'lead_operational_report_' . now(config('app.timezone', 'Asia/Kolkata'))->format('Ymd_His') . '.csv';

        $sanitizeCsv = static function ($value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($report, $totals, $filters, $sanitizeCsv) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $period = (! empty($filters['created_from']) || ! empty($filters['created_to']))
                ? trim(($filters['created_from'] ?? 'Start') . ' to ' . ($filters['created_to'] ?? 'Today'))
                : 'All Time';

            fputcsv($handle, ['OrboOne HRMS — Lead Operational Report']);
            fputcsv($handle, ['Generated At (' . config('app.timezone', 'Asia/Kolkata') . ')', now(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A')]);
            fputcsv($handle, ['Period', $period]);
            fputcsv($handle, []);

            fputcsv($handle, ['EXECUTIVE SUMMARY']);
            fputcsv($handle, ['Total Leads', $totals['total_leads']]);
            fputcsv($handle, ['Won Leads', $totals['won_count']]);
            fputcsv($handle, ['Lost Leads', $totals['lost_count']]);
            fputcsv($handle, ['Win Rate (Won / Won+Lost)', $totals['win_rate_closed_pct'] . '%']);
            fputcsv($handle, ['Win Rate (Won / Total)', $totals['win_rate_total_pct'] . '%']);
            fputcsv($handle, ['Overdue Open Follow-ups', $totals['overdue_follow_ups']]);
            $pipeCurr = collect($totals['active_pipeline_value_by_currency'] ?? [])->filter(fn($v) => $v > 0);
            fputcsv($handle, ['Active Pipeline Value', $pipeCurr->isNotEmpty()
                ? $pipeCurr->map(fn($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' | ')
                : (Lead::defaultCurrency() . ' ' . number_format((float) ($totals['active_pipeline_value'] ?? 0), 2))]);
            fputcsv($handle, []);

            fputcsv($handle, ['BY STAGE']);
            fputcsv($handle, ['Stage', 'Leads', 'Value']);
            foreach (Lead::STAGES as $sKey => $sLabel) {
                $stEntry = $report['by_stage'][$sKey] ?? null;
                $stCount = (int) ($stEntry->lead_count ?? 0);
                $stVal = $stEntry
                    ? collect($stEntry->value_by_currency ?? [])->filter(fn($v) => $v > 0)->map(fn($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' | ')
                    : '';
                fputcsv($handle, [$sLabel, $stCount, $stVal ?: '0.00']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['BY SOURCE']);
            fputcsv($handle, ['Source', 'Leads', 'Won', 'Lost', 'Win %']);
            foreach ($report['by_source'] as $row) {
                $closed = (int) $row->won_count + (int) $row->lost_count;
                $winPct = $closed > 0 ? round(((int) $row->won_count / $closed) * 100, 1) : 0;
                fputcsv($handle, [$sanitizeCsv(Lead::SOURCES[$row->source] ?? $row->source), $row->lead_count, $row->won_count, $row->lost_count, $winPct . '%']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['BY OWNER']);
            fputcsv($handle, ['Owner', 'Leads', 'Won', 'Lost', 'Active Value']);
            foreach ($report['by_owner'] as $row) {
                $ownerVal = collect($row->active_value_by_currency ?? [])->filter(fn($v) => $v > 0)->map(fn($v, $c) => $c . ' ' . number_format((float) $v, 2))->implode(' | ');
                fputcsv($handle, [$sanitizeCsv($row->owner_name), $row->lead_count, $row->won_count, $row->lost_count, $ownerVal ?: '0.00']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['LOST REASONS']);
            fputcsv($handle, ['Reason', 'Count']);
            foreach ($report['lost_reasons'] as $lr) {
                fputcsv($handle, [$sanitizeCsv(Lead::LOST_REASONS[$lr->lost_reason] ?? ($lr->lost_reason ?: 'Unspecified')), $lr->lead_count]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['CREATED BY PERIOD']);
            fputcsv($handle, ['Month', 'Created Leads']);
            foreach ($report['created_by_period'] as $cp) {
                fputcsv($handle, [$cp->period, $cp->lead_count]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportReportPdf(Request $request)
    {
        abort_unless($this->scopeService->canViewReports() && $this->scopeService->canExportLeads(), 403);

        $filters = $request->only(['created_from', 'created_to', 'owner_employee_id', 'source', 'stage', 'outcome']);
        $report = $this->analyticsService->getReportsData($filters, Auth::user());

        $pdf = Pdf::loadView('lead_management.leads.reports_pdf', [
            'report' => $report,
            'filters' => $filters,
            'stages' => Lead::STAGES,
            'sources' => Lead::SOURCES,
            'lostReasons' => Lead::LOST_REASONS,
            'defaultCurrency' => Lead::defaultCurrency(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('lead_operational_report_' . now(config('app.timezone', 'Asia/Kolkata'))->format('Ymd_His') . '.pdf');
    }

    public function export(Request $request)
    {
        abort_unless($this->scopeService->canExportLeads(), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'stage' => ['nullable', 'string', Rule::in(array_keys(Lead::STAGES))],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'service_interest' => ['nullable', 'string', Rule::in(array_keys(Lead::SERVICE_INTERESTS))],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'follow_up_from' => ['nullable', 'date'],
            'follow_up_to' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
            'conversion_status' => ['nullable', 'string', Rule::in(['not_converted', 'converted', 'failed'])],
            'overdue_follow_up' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(array_keys(LeadService::SORTABLE_COLUMNS))],
            'dir' => ['nullable', 'string', Rule::in(['asc', 'desc', 'ASC', 'DESC'])],
            'my_leads' => ['nullable', 'boolean'],
        ]);
        $myLeadsOnly = ! empty($filters['my_leads']);
        unset($filters['my_leads']);
        $actor = Auth::user();

        $query = $this->leadService->buildRegisterQuery($filters, $actor, $myLeadsOnly);
        $filename = 'leads_export_' . now(config('app.timezone', 'Asia/Kolkata'))->format('Ymd_His') . '.csv';

        $sanitizeCsv = static function ($value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && preg_match('/^[\s\x00-\x1F]*[=+@-]/u', $str) === 1) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($query, $sanitizeCsv) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Lead ID',
                'Company',
                'Contact Person',
                'Email',
                'Phone',
                'Owner',
                'Source',
                'Service Interests',
                'Stage',
                'Priority',
                'Estimated Value',
                'Currency',
                'Expected Close Date',
                'Next Follow-up',
                'Conversion Status',
                'Created Date',
            ]);

            // Eloquent cursor() skips eager loading, so use bounded chunks to avoid
            // one owner/user query per exported row while keeping memory predictable.
            $query->reorder()->chunkById(500, function ($leads) use ($handle, $sanitizeCsv): void {
                foreach ($leads as $lead) {
                    $interests = implode(', ', (array) $lead->service_interests);
                    fputcsv($handle, [
                        $sanitizeCsv($lead->lead_code),
                        $sanitizeCsv($lead->company_name),
                        $sanitizeCsv($lead->full_name),
                        $sanitizeCsv($lead->email),
                        $sanitizeCsv($lead->phone),
                        $sanitizeCsv(optional(optional($lead->owner)->user)->name ?? 'Unassigned'),
                        $sanitizeCsv(Lead::SOURCES[$lead->source] ?? $lead->source),
                        $sanitizeCsv($interests),
                        $sanitizeCsv(Lead::STAGES[$lead->stage] ?? $lead->stage),
                        $sanitizeCsv(Lead::PRIORITIES[$lead->priority] ?? $lead->priority),
                        $lead->estimated_value !== null ? (string) $lead->estimated_value : '',
                        $sanitizeCsv($lead->currency ?? Lead::defaultCurrency()),
                        $lead->expected_close_date?->format('Y-m-d') ?? '',
                        $lead->next_follow_up_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d H:i') ?? '',
                        $sanitizeCsv($lead->conversion_status),
                        $lead->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d H:i') ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
