<?php

namespace App\Http\Controllers\Api\V1\LeadManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\LeadManagement\AssignLeadRequest;
use App\Http\Requests\LeadManagement\CancelLeadFollowUpRequest;
use App\Http\Requests\LeadManagement\ChangeLeadStageRequest;
use App\Http\Requests\LeadManagement\CompleteLeadFollowUpRequest;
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
use App\Services\LeadManagement\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeadApiController extends Controller
{
    public function __construct(
        private LeadService $leadService,
        private LeadAccessScopeService $scopeService,
        private LeadAnalyticsService $analyticsService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        if (! $this->scopeService->canViewAnyLeads()) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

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
            'my_leads' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(array_keys(LeadService::SORTABLE_COLUMNS))],
            'dir' => ['nullable', 'string', Rule::in(['asc', 'desc', 'ASC', 'DESC'])],
            'per_page' => ['nullable', 'integer', Rule::in(LeadService::PER_PAGE_OPTIONS)],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $myLeadsOnly = ! empty($validated['my_leads']);

        $leads = $this->leadService
            ->buildRegisterQuery($validated, Auth::user(), $myLeadsOnly)
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Leads retrieved successfully.',
            'data' => $leads,
        ]);
    }

    public function store(StoreLeadRequest $request): JsonResponse
    {
        $lead = $this->leadService->createLead($request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => "Lead {$lead->lead_code} created successfully.",
            'data' => $lead,
        ], 201);
    }

    public function show(Lead $lead): JsonResponse
    {
        if (! $this->scopeService->canViewLead($lead)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $lead->loadCount(['activities', 'auditLogs', 'followUps']);
        $lead->load([
            'owner.user:id,name,email',
            'creator:id,name',
            'activities' => fn ($q) => $q->orderByDesc('activity_at')->limit(15),
            'followUps' => fn ($q) => $q->orderBy('due_at')->limit(15),
            'auditLogs' => fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id')->limit(15),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead details retrieved successfully.',
            'data' => $lead,
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead): JsonResponse
    {
        try {
            $updated = $this->leadService->updateLead($lead, $request->validated(), Auth::user());
        } catch (ValidationException $e) {
            if (array_key_exists('version', $e->errors())) {
                return response()->json([
                    'success' => false,
                    'message' => $e->errors()['version'][0],
                    'errors' => $e->errors(),
                ], 409);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => "Lead {$updated->lead_code} updated successfully.",
            'data' => $updated,
        ]);
    }

    public function assign(AssignLeadRequest $request, Lead $lead): JsonResponse
    {
        $updated = $this->leadService->assignLead($lead, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => "Lead {$updated->lead_code} ownership updated successfully.",
            'data' => $updated,
        ]);
    }

    public function changeStage(ChangeLeadStageRequest $request, Lead $lead): JsonResponse
    {
        $updated = $this->leadService->changeStage($lead, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => "Lead {$updated->lead_code} stage updated successfully.",
            'data' => $updated,
        ]);
    }

    public function storeActivity(StoreLeadActivityRequest $request, Lead $lead): JsonResponse
    {
        $activity = $this->leadService->logActivity($lead, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Activity logged successfully.',
            'data' => $activity,
        ], 201);
    }

    public function updateActivity(UpdateLeadActivityRequest $request, Lead $lead, LeadActivity $activity): JsonResponse
    {
        $updated = $this->leadService->updateActivity($lead, $activity, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Activity corrected successfully.',
            'data' => $updated,
        ]);
    }

    public function storeFollowUp(StoreLeadFollowUpRequest $request, Lead $lead): JsonResponse
    {
        $followUp = $this->leadService->scheduleFollowUp($lead, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Follow-up scheduled successfully.',
            'data' => $followUp,
        ], 201);
    }

    public function rescheduleFollowUp(RescheduleLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp): JsonResponse
    {
        $updated = $this->leadService->rescheduleFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Follow-up rescheduled successfully.',
            'data' => $updated,
        ]);
    }

    public function completeFollowUp(CompleteLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp): JsonResponse
    {
        $updated = $this->leadService->completeFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Follow-up marked as completed.',
            'data' => $updated,
        ]);
    }

    public function cancelFollowUp(CancelLeadFollowUpRequest $request, Lead $lead, LeadFollowUp $followUp): JsonResponse
    {
        $updated = $this->leadService->cancelFollowUp($lead, $followUp, $request->validated(), Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Follow-up cancelled.',
            'data' => $updated,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (! $this->scopeService->canViewAnyLeads()) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $filters = $request->validate([
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead dashboard retrieved successfully.',
            'data' => $this->analyticsService->getDashboardData($filters, Auth::user()),
        ]);
    }

    public function pipeline(Request $request): JsonResponse
    {
        if (! $this->scopeService->canViewAnyLeads()) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $filters = $request->validate([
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

        return response()->json([
            'success' => true,
            'message' => 'Pipeline board retrieved successfully.',
            'data' => $this->analyticsService->getPipelineBoard($filters, Auth::user(), 15),
        ]);
    }

    public function reports(Request $request): JsonResponse
    {
        if (! $this->scopeService->canViewReports()) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $filters = $request->validate([
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date'],
            'owner_employee_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'stage' => ['nullable', 'string', Rule::in(array_keys(Lead::STAGES))],
            'outcome' => ['nullable', 'string', Rule::in(['open', 'won', 'lost', 'on_hold'])],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead reports retrieved successfully.',
            'data' => $this->analyticsService->getReportsData($filters, Auth::user()),
        ]);
    }
}

