<?php

namespace App\Services\LeadManagement;

use App\Models\Core\NotificationM;
use App\Models\Core\UserM;
use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Models\LeadManagement\LeadFollowUp;
use App\Models\LeadManagement\LeadProjectConversion;
use App\Models\ProjectManagement\ProjectM;
use App\Services\ProjectManagement\ProjectManagementS;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeadService
{
    public const SORTABLE_COLUMNS = [
        'lead_code' => 'lead_code',
        'company_name' => 'company_name',
        'full_name' => 'full_name',
        'stage' => 'stage',
        'estimated_value' => 'estimated_value',
        'expected_close_date' => 'expected_close_date',
        'next_follow_up_at' => 'next_follow_up_at',
        'updated_at' => 'updated_at',
        'created_at' => 'created_at',
    ];

    public const PER_PAGE_OPTIONS = [15, 25, 50, 100];
    public function __construct(
        private LeadDuplicateService $duplicateService,
        private LeadAuditService $auditService,
        private LeadAccessScopeService $scopeService
    ) {
    }

    public function generateLeadCode(): string
    {
        $year = date('Y');
        $prefix = "LD-{$year}-";
        $lastCode = Lead::withTrashed()
            ->where('lead_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('lead_code');

        $nextNum = 1;
        if ($lastCode && preg_match('/^LD-\d{4}-(\d+)$/', $lastCode, $m)) {
            $nextNum = ((int) $m[1]) + 1;
        }

        $code = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        while (Lead::withTrashed()->where('lead_code', $code)->exists()) {
            $nextNum++;
            $code = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    private function parseAppDateTime(string $value): Carbon
    {
        $tz = (string) config('app.timezone', 'Asia/Kolkata');

        return Carbon::parse($value, $tz)->timezone($tz);
    }

    private function normalizeServiceInterests(array $interests, ?string $otherInterest = null): array
    {
        $serviceInterests = array_values($interests);
        if (in_array('other', $serviceInterests, true)) {
            $serviceInterests = array_values(array_filter($serviceInterests, fn ($interest) => $interest !== 'other'));
            $serviceInterests[] = 'other: ' . trim((string) $otherInterest);
        }

        return $serviceInterests;
    }

    public function buildRegisterQuery(array $filters, UserM $actor, bool $myLeadsOnly = false): Builder
    {
        $query = Lead::query()
            ->notArchived()
            ->with([
                'owner' => function ($q) {
                    $q->without(['department', 'designation', 'position', 'systemRole', 'profile'])
                        ->select(['id', 'user_id', 'employee_code']);
                },
                'owner.user:id,name',
            ])
            ->withCount([
                'followUps as overdue_follow_ups_count' => function (Builder $fq) {
                    $fq->whereNotIn('status', ['completed', 'cancelled'])
                        ->where('due_at', '<', now());
                },
            ]);

        $this->scopeService->scopeLeadsQuery($query, $actor);

        if ($myLeadsOnly) {
            $ownId = $this->scopeService->getOwnEmployeeId($actor);
            if ($ownId !== null) {
                $query->where('owner_employee_id', $ownId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $emailNorm = $this->duplicateService->normalizeEmail($search);
            $phoneNorm = $this->duplicateService->normalizePhone($search);

            $query->where(function (Builder $q) use ($like, $emailNorm, $phoneNorm) {
                $q->where('lead_code', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);

                if ($emailNorm !== null) {
                    $q->orWhere('email_normalized', 'like', '%' . $emailNorm . '%');
                }
                if ($phoneNorm !== null) {
                    $q->orWhere('phone_normalized', 'like', '%' . $phoneNorm . '%');
                }
            });
        }

        $stage = (string) ($filters['stage'] ?? '');
        if ($stage !== '' && array_key_exists($stage, Lead::STAGES)) {
            $query->where('stage', $stage);
        }

        $ownerId = (int) ($filters['owner_employee_id'] ?? 0);
        if ($ownerId > 0) {
            $query->where('owner_employee_id', $ownerId);
        }

        $source = (string) ($filters['source'] ?? '');
        if ($source !== '' && array_key_exists($source, Lead::SOURCES)) {
            $query->where('source', $source);
        }

        $serviceInterest = (string) ($filters['service_interest'] ?? '');
        if ($serviceInterest !== '' && array_key_exists($serviceInterest, Lead::SERVICE_INTERESTS)) {
            $query->where(function (Builder $q) use ($serviceInterest) {
                $q->whereJsonContains('service_interests', $serviceInterest);
                if ($serviceInterest === 'other') {
                    $q->orWhere('service_interests', 'like', '%"other:%');
                }
            });
        }

        if (! empty($filters['created_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }
        if (! empty($filters['created_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }

        if (! empty($filters['follow_up_from'])) {
            $query->whereDate('next_follow_up_at', '>=', $filters['follow_up_from']);
        }
        if (! empty($filters['follow_up_to'])) {
            $query->whereDate('next_follow_up_at', '<=', $filters['follow_up_to']);
        }

        $outcome = (string) ($filters['outcome'] ?? '');
        if ($outcome === 'open') {
            $query->whereNotIn('stage', ['won', 'lost', 'on_hold']);
        } elseif (in_array($outcome, ['won', 'lost', 'on_hold'], true)) {
            $query->where('stage', $outcome);
        }

        $conversionStatus = (string) ($filters['conversion_status'] ?? '');
        if (in_array($conversionStatus, ['not_converted', 'converted', 'failed'], true)) {
            $query->where('conversion_status', $conversionStatus);
        }

        if (! empty($filters['overdue_follow_up'])) {
            $query->whereNotIn('stage', ['won', 'lost'])
                ->whereHas('followUps', function (Builder $fq) {
                    $fq->whereNotIn('status', ['completed', 'cancelled'])
                        ->where('due_at', '<', now());
                });
        }

        $sortKey = (string) ($filters['sort'] ?? 'updated_at');
        $column = self::SORTABLE_COLUMNS[$sortKey] ?? 'updated_at';
        $direction = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column, $direction)->orderBy('id', $direction);
    }

    public function createLead(array $data, UserM $actor): Lead
    {
        $idempotencyKey = ! empty($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;
        if ($idempotencyKey !== null) {
            $existing = Lead::where('created_by', $actor->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing->load(['owner.user', 'auditLogs', 'followUps']);
            }
        }

        $serviceInterests = $this->normalizeServiceInterests(
            $data['service_interests'],
            $data['other_service_interest'] ?? null
        );

        $emailNorm = $this->duplicateService->normalizeEmail($data['email'] ?? null);
        $phoneNorm = $this->duplicateService->normalizePhone($data['phone'] ?? null);

        $duplicates = $this->duplicateService->findPotentialDuplicates(
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['company_name'] ?? null,
            $data['website'] ?? null
        );
        if ($duplicates->isNotEmpty()) {
            $confirmed = ! empty($data['confirm_duplicate_override']);
            $reason = trim((string) ($data['duplicate_override_reason'] ?? ''));

            if (! $this->scopeService->canOverrideDuplicate($actor)) {
                throw ValidationException::withMessages([
                    'email' => ['Potential duplicate lead found, and your role does not have duplicate override permission.'],
                ]);
            }

            if (! $confirmed || $reason === '') {
                throw ValidationException::withMessages([
                    'duplicate_override_reason' => ['Potential duplicate lead found. Confirm duplicate override and provide a reason to proceed.'],
                ]);
            }
        }

        return DB::transaction(function () use ($data, $actor, $emailNorm, $phoneNorm, $duplicates, $serviceInterests, $idempotencyKey) {
            $nextFollowUpAt = ! empty($data['next_follow_up_at'])
                ? $this->parseAppDateTime((string) $data['next_follow_up_at'])
                : null;

            $lead = null;
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $leadCode = $this->generateLeadCode();
                try {
                    $lead = Lead::create([
                        'lead_code' => $leadCode,
                        'full_name' => trim($data['full_name']),
                        'company_name' => trim($data['company_name']),
                        'designation' => ! empty($data['designation']) ? trim($data['designation']) : null,
                        'email' => ! empty($data['email']) ? trim($data['email']) : null,
                        'email_normalized' => $emailNorm,
                        'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
                        'phone_normalized' => $phoneNorm,
                        'alternate_phone' => ! empty($data['alternate_phone']) ? trim($data['alternate_phone']) : null,
                        'website' => ! empty($data['website']) ? trim($data['website']) : null,
                        'industry' => ! empty($data['industry']) ? trim($data['industry']) : null,
                        'city' => ! empty($data['city']) ? trim($data['city']) : null,
                        'state' => ! empty($data['state']) ? trim($data['state']) : null,
                        'country' => ! empty($data['country']) ? trim($data['country']) : 'India',
                        'source' => $data['source'],
                        'source_detail' => ! empty($data['source_detail']) ? trim($data['source_detail']) : null,
                        'creation_method' => $data['creation_method'] ?? 'manual',
                        'service_interests' => $serviceInterests,
                        'stage' => 'new',
                        'priority' => $data['priority'] ?? 'medium',
                        'estimated_value' => $data['estimated_value'] ?? null,
                        'currency' => ! empty($data['currency']) ? $data['currency'] : Lead::defaultCurrency(),
                        'expected_close_date' => $data['expected_close_date'] ?? null,
                        'owner_employee_id' => (int) $data['owner_employee_id'],
                        'assigned_at' => now(),
                        'next_follow_up_at' => $nextFollowUpAt,
                        'requirement_summary' => ! empty($data['requirement_summary']) ? trim($data['requirement_summary']) : null,
                        'conversion_status' => 'not_converted',
                        'version' => 1,
                        'created_by' => $actor->id,
                        'idempotency_key' => $idempotencyKey,
                        'updated_by' => $actor->id,
                    ]);
                    break;
                } catch (QueryException $e) {
                    if ($idempotencyKey !== null && (string) $e->getCode() === '23000') {
                        $existing = Lead::where('created_by', $actor->id)
                            ->where('idempotency_key', $idempotencyKey)
                            ->lockForUpdate()
                            ->first();
                        if ($existing) {
                            return $existing->load(['owner.user', 'auditLogs', 'followUps']);
                        }
                    }
                    if ((string) $e->getCode() !== '23000' || $attempt === 2) {
                        throw $e;
                    }
                }
            }

            $this->auditService->log($lead, 'created', [
                'to_stage' => 'new',
                'to_owner_employee_id' => $lead->owner_employee_id,
                'new_values' => [
                    'lead_code' => $lead->lead_code,
                    'company_name' => $lead->company_name,
                    'source' => $lead->source,
                    'service_interests' => $lead->service_interests,
                ],
            ], $actor);

            if ($duplicates->isNotEmpty()) {
                $this->auditService->log($lead, 'duplicate_override', [
                    'reason' => trim((string) $data['duplicate_override_reason']),
                    'new_values' => [
                        'matched_lead_ids' => $duplicates->pluck('id')->all(),
                        'matched_lead_codes' => $duplicates->pluck('lead_code')->all(),
                    ],
                ], $actor);
            }

            if ($nextFollowUpAt !== null) {
                $followUp = LeadFollowUp::create([
                    'lead_id' => $lead->id,
                    'title' => ! empty($data['initial_follow_up_title'])
                        ? trim($data['initial_follow_up_title'])
                        : 'Initial Follow-up: ' . $lead->company_name,
                    'follow_up_type' => $data['initial_follow_up_type'] ?? 'call',
                    'notes' => ! empty($data['initial_follow_up_notes']) ? trim($data['initial_follow_up_notes']) : null,
                    'due_at' => $nextFollowUpAt,
                    'priority' => $lead->priority,
                    'status' => 'pending',
                    'assignee_employee_id' => $lead->owner_employee_id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->auditService->log($lead, 'follow_up_created', [
                    'new_values' => [
                        'follow_up_id' => $followUp->id,
                        'due_at' => $followUp->due_at?->toDateTimeString(),
                    ],
                ], $actor);
            }

            return $lead->fresh(['owner.user', 'auditLogs', 'followUps']);
        });
    }

    public function updateLead(Lead $lead, array $data, UserM $actor): Lead
    {
        $serviceInterests = $this->normalizeServiceInterests(
            $data['service_interests'],
            $data['other_service_interest'] ?? null
        );

        $emailNorm = $this->duplicateService->normalizeEmail($data['email'] ?? null);
        $phoneNorm = $this->duplicateService->normalizePhone($data['phone'] ?? null);
        $newCompany = trim($data['company_name']);
        $newWebsite = ! empty($data['website']) ? trim($data['website']) : null;

        return DB::transaction(function () use ($lead, $data, $actor, $serviceInterests, $emailNorm, $phoneNorm, $newCompany, $newWebsite) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->version !== (int) ($data['version'] ?? 0)) {
                throw ValidationException::withMessages([
                    'version' => ['This lead was updated by another user while you were editing. Please reload the latest lead details and reconcile your changes before saving.'],
                ]);
            }

            $identityChanged = $emailNorm !== $locked->email_normalized
                || $phoneNorm !== $locked->phone_normalized
                || $this->duplicateService->normalizeCompanyName($newCompany) !== $this->duplicateService->normalizeCompanyName($locked->company_name)
                || $this->duplicateService->normalizeWebsiteHost($newWebsite) !== $this->duplicateService->normalizeWebsiteHost($locked->website);

            $duplicates = collect();
            if ($identityChanged) {
                $duplicates = $this->duplicateService->findPotentialDuplicates(
                    $data['email'] ?? null,
                    $data['phone'] ?? null,
                    $newCompany,
                    $newWebsite,
                    $locked->id
                );

                if ($duplicates->isNotEmpty()) {
                    $confirmed = ! empty($data['confirm_duplicate_override']);
                    $reason = trim((string) ($data['duplicate_override_reason'] ?? ''));

                    if (! $this->scopeService->canOverrideDuplicateForEdit($locked, $actor)) {
                        throw ValidationException::withMessages([
                            'email' => ['Potential duplicate lead found, and your role does not have duplicate override permission.'],
                        ]);
                    }

                    if (! $confirmed || $reason === '') {
                        throw ValidationException::withMessages([
                            'duplicate_override_reason' => ['Potential duplicate lead found. Confirm duplicate override and provide a reason to proceed.'],
                        ]);
                    }
                }
            }

            $candidateValues = [
                'full_name' => trim($data['full_name']),
                'company_name' => $newCompany,
                'designation' => ! empty($data['designation']) ? trim($data['designation']) : null,
                'email' => ! empty($data['email']) ? trim($data['email']) : null,
                'email_normalized' => $emailNorm,
                'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
                'phone_normalized' => $phoneNorm,
                'alternate_phone' => ! empty($data['alternate_phone']) ? trim($data['alternate_phone']) : null,
                'website' => $newWebsite,
                'industry' => ! empty($data['industry']) ? trim($data['industry']) : null,
                'city' => ! empty($data['city']) ? trim($data['city']) : null,
                'state' => ! empty($data['state']) ? trim($data['state']) : null,
                'country' => ! empty($data['country']) ? trim($data['country']) : 'India',
                'source' => $data['source'],
                'source_detail' => $data['source'] === 'other' && ! empty($data['source_detail'])
                    ? trim($data['source_detail'])
                    : null,
                'service_interests' => $serviceInterests,
                'priority' => $data['priority'] ?? $locked->priority,
                'estimated_value' => isset($data['estimated_value']) && $data['estimated_value'] !== ''
                    ? number_format((float) $data['estimated_value'], 2, '.', '')
                    : null,
                'currency' => ! empty($data['currency']) ? strtoupper(trim($data['currency'])) : ($locked->currency ?? 'INR'),
                'expected_close_date' => ! empty($data['expected_close_date']) ? $data['expected_close_date'] : null,
                'requirement_summary' => ! empty($data['requirement_summary']) ? trim($data['requirement_summary']) : null,
            ];

            $auditedFields = [
                'full_name',
                'company_name',
                'designation',
                'email',
                'phone',
                'alternate_phone',
                'website',
                'industry',
                'city',
                'state',
                'country',
                'source',
                'source_detail',
                'service_interests',
                'priority',
                'estimated_value',
                'currency',
                'expected_close_date',
                'requirement_summary',
            ];

            $oldValues = [];
            $newValues = [];

            foreach ($auditedFields as $field) {
                $oldVal = $locked->{$field};
                if ($field === 'expected_close_date' && $oldVal !== null) {
                    $oldVal = $oldVal->format('Y-m-d');
                }
                if ($field === 'estimated_value' && $oldVal !== null) {
                    $oldVal = number_format((float) $oldVal, 2, '.', '');
                }

                $newVal = $candidateValues[$field];
                if ($oldVal !== $newVal) {
                    $oldValues[$field] = $oldVal;
                    $newValues[$field] = $newVal;
                }
            }

            if ($oldValues !== [] || $duplicates->isNotEmpty()) {
                $locked->fill($candidateValues);
                $locked->version = ((int) $locked->version) + 1;
                $locked->updated_by = $actor->id;
                $locked->save();

                if ($oldValues !== []) {
                    $this->auditService->log($locked, 'updated', [
                        'old_values' => $oldValues,
                        'new_values' => $newValues,
                    ], $actor);
                }

                if ($duplicates->isNotEmpty()) {
                    $this->auditService->log($locked, 'duplicate_override', [
                        'reason' => trim((string) $data['duplicate_override_reason']),
                        'new_values' => [
                            'matched_lead_ids' => $duplicates->pluck('id')->all(),
                            'matched_lead_codes' => $duplicates->pluck('lead_code')->all(),
                        ],
                    ], $actor);
                }
            }

            return $locked->fresh(['owner.user', 'auditLogs', 'followUps']);
        });
    }

    public function archiveLead(Lead $lead, UserM $actor): void
    {
        DB::transaction(function () use ($lead, $actor) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            $locked->archived_at = now();
            $locked->archived_by = $actor->id;
            $locked->updated_by = $actor->id;
            $locked->version = ((int) $locked->version) + 1;
            $locked->save();
            $locked->delete();

            $this->auditService->log($locked, 'archived', [
                'old_values' => ['archived_at' => null],
                'new_values' => ['archived_at' => $locked->archived_at?->toDateTimeString()],
            ], $actor);
        });
    }

    public function assignLead(Lead $lead, array $data, UserM $actor): Lead
    {
        $newOwnerId = (int) $data['owner_employee_id'];
        $handoverNote = trim((string) ($data['handover_note'] ?? ''));

        if (! $this->scopeService->canAssignToOwnerEmployee($newOwnerId, $actor)) {
            throw ValidationException::withMessages([
                'owner_employee_id' => ['You are not authorized to assign this lead to the selected employee, or the employee is inactive/unapproved.'],
            ]);
        }

        $changed = false;

        $updatedLead = DB::transaction(function () use ($lead, $data, $actor, $newOwnerId, $handoverNote, &$changed) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['version']) && (int) $locked->version !== (int) $data['version']) {
                throw ValidationException::withMessages([
                    'version' => ['This lead was updated by another user. Please reload the latest lead details before reassigning.'],
                ]);
            }

            $oldOwnerId = $locked->owner_employee_id ? (int) $locked->owner_employee_id : null;
            if ($oldOwnerId === $newOwnerId) {
                return $locked;
            }

            $ownerNames = DB::table('employees_new')
                ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
                ->whereIn('employees_new.id', array_filter([$oldOwnerId, $newOwnerId]))
                ->select([
                    'employees_new.id',
                    DB::raw("COALESCE(users.name, employees_new.employee_code, 'Unknown') as display_name"),
                ])
                ->pluck('display_name', 'id');

            $locked->owner_employee_id = $newOwnerId;
            $locked->assigned_at = now();
            $locked->updated_by = $actor->id;
            $locked->version = ((int) $locked->version) + 1;
            $locked->save();

            $eventType = $oldOwnerId !== null ? 'reassigned' : 'assigned';

            $this->auditService->log($locked, $eventType, [
                'from_owner_employee_id' => $oldOwnerId,
                'to_owner_employee_id' => $newOwnerId,
                'reason' => $handoverNote !== '' ? $handoverNote : null,
                'old_values' => [
                    'owner_employee_id' => $oldOwnerId,
                    'owner_name' => $oldOwnerId !== null ? ($ownerNames[$oldOwnerId] ?? 'Unknown') : null,
                ],
                'new_values' => [
                    'owner_employee_id' => $newOwnerId,
                    'owner_name' => $ownerNames[$newOwnerId] ?? 'Unknown',
                ],
            ], $actor);

            $changed = true;

            return $locked->fresh(['owner.user', 'auditLogs', 'followUps']);
        });

        if ($changed) {
            $this->notifyOwnerAssigned($updatedLead, $newOwnerId, $handoverNote, $actor);
        }

        return $updatedLead;
    }

    public function changeStage(Lead $lead, array $data, UserM $actor): Lead
    {
        $toStage = (string) $data['stage'];
        if (! array_key_exists($toStage, Lead::STAGES)) {
            throw ValidationException::withMessages([
                'stage' => ['The selected stage is invalid.'],
            ]);
        }

        $closedStages = ['won', 'lost', 'on_hold'];

        return DB::transaction(function () use ($lead, $data, $actor, $toStage, $closedStages) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['version']) && (int) $locked->version !== (int) $data['version']) {
                throw ValidationException::withMessages([
                    'version' => ['This lead was updated by another user. Please reload the latest lead details before changing the stage.'],
                ]);
            }

            if ($locked->conversion_status === 'converted') {
                throw ValidationException::withMessages([
                    'stage' => ['Stage cannot be changed after a lead has been converted to a project.'],
                ]);
            }

            $fromStage = (string) $locked->stage;
            if ($fromStage === $toStage) {
                return $locked;
            }

            $isFromClosed = in_array($fromStage, $closedStages, true);
            $isToClosed = in_array($toStage, $closedStages, true);

            if ($isFromClosed && $isToClosed) {
                throw ValidationException::withMessages([
                    'stage' => ['Closed or on-hold leads must be reopened to an active stage before transitioning to another outcome.'],
                ]);
            }

            if ($isFromClosed && ! $isToClosed) {
                if (! $this->scopeService->canReopenLead($locked, $actor)) {
                    throw ValidationException::withMessages([
                        'stage' => ['You do not have permission to reopen closed or on-hold leads.'],
                    ]);
                }
            } elseif ($isToClosed) {
                if (! $this->scopeService->canCloseLead($locked, $actor)) {
                    throw ValidationException::withMessages([
                        'stage' => ['You do not have permission to mark leads as Won, Lost, or On Hold.'],
                    ]);
                }
            } elseif (! $this->scopeService->canChangeStage($locked, $actor)) {
                throw ValidationException::withMessages([
                    'stage' => ['You do not have permission to change the pipeline stage for this lead.'],
                ]);
            }

            $oldValues = array_filter([
                'stage' => $fromStage,
                'won_at' => $locked->won_at?->toDateTimeString(),
                'won_remarks' => $locked->won_remarks,
                'contract_reference' => $locked->contract_reference,
                'lost_reason' => $locked->lost_reason,
                'lost_remarks' => $locked->lost_remarks,
                'on_hold_reason' => $locked->on_hold_reason,
                'on_hold_until' => $locked->on_hold_until?->format('Y-m-d'),
            ], fn ($v) => $v !== null);

            $newValues = ['stage' => $toStage];
            $auditReason = ! empty($data['reason']) ? trim((string) $data['reason']) : null;

            $locked->stage = $toStage;

            if ($toStage === 'won') {
                $locked->won_at = now();
                $locked->won_remarks = ! empty($data['won_remarks']) ? trim((string) $data['won_remarks']) : null;
                $locked->contract_reference = ! empty($data['contract_reference']) ? trim((string) $data['contract_reference']) : null;
                $newValues['won_remarks'] = $locked->won_remarks;
                $newValues['contract_reference'] = $locked->contract_reference;
                $auditReason = $auditReason ?? $locked->won_remarks;
            } elseif ($toStage === 'lost') {
                $locked->lost_reason = $data['lost_reason'] ?? null;
                $locked->lost_remarks = ! empty($data['lost_remarks']) ? trim((string) $data['lost_remarks']) : null;
                $newValues['lost_reason'] = $locked->lost_reason;
                $newValues['lost_remarks'] = $locked->lost_remarks;
                $auditReason = $auditReason ?? ($locked->lost_remarks ?: (Lead::LOST_REASONS[$locked->lost_reason] ?? $locked->lost_reason));
            } elseif ($toStage === 'on_hold') {
                $locked->on_hold_reason = trim((string) ($data['on_hold_reason'] ?? ''));
                $locked->on_hold_until = ! empty($data['on_hold_until']) ? $data['on_hold_until'] : null;
                $newValues['on_hold_reason'] = $locked->on_hold_reason;
                $newValues['on_hold_until'] = $locked->on_hold_until?->format('Y-m-d');
                $auditReason = $auditReason ?? $locked->on_hold_reason;
            } elseif ($toStage === 'proposal_sent' && ! empty($data['proposal_reference'])) {
                $newValues['proposal_reference'] = trim((string) $data['proposal_reference']);
            } elseif ($isFromClosed && ! $isToClosed) {
                $locked->won_at = null;
                $locked->won_remarks = null;
                $locked->contract_reference = null;
                $locked->lost_reason = null;
                $locked->lost_remarks = null;
                $locked->on_hold_reason = null;
                $locked->on_hold_until = null;
            }

            $locked->updated_by = $actor->id;
            $locked->version = ((int) $locked->version) + 1;
            $locked->save();

            if ($toStage === 'lost') {
                $openFollowUpIds = LeadFollowUp::where('lead_id', $locked->id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->pluck('id')
                    ->all();

                if ($openFollowUpIds !== []) {
                    if (! array_key_exists('cancel_open_follow_ups', $data) || $data['cancel_open_follow_ups'] === null) {
                        throw ValidationException::withMessages([
                            'cancel_open_follow_ups' => ['Please choose whether to cancel or retain open follow-ups when marking this lead Lost.'],
                        ]);
                    }

                    if (! empty($data['cancel_open_follow_ups'])) {
                        LeadFollowUp::whereIn('id', $openFollowUpIds)->update([
                            'status' => 'cancelled',
                            'completion_notes' => 'Cancelled automatically when lead was marked Lost.',
                            'updated_by' => $actor->id,
                        ]);
                        $this->syncNextFollowUpAt($locked, $actor);

                        $this->auditService->log($locked, 'follow_up_cancelled', [
                            'reason' => 'Cancelled automatically when lead was marked Lost.',
                            'new_values' => ['cancelled_follow_up_ids' => $openFollowUpIds],
                        ], $actor);
                    }
                }
            }

            if ($toStage === 'proposal_sent') {
                $hasProposalActivity = LeadActivity::where('lead_id', $locked->id)
                    ->where('activity_type', 'proposal_shared')
                    ->exists();

                if (! $hasProposalActivity) {
                    $propRef = trim((string) ($data['proposal_reference'] ?? ''));
                    $propAt = ! empty($data['proposal_sent_at'])
                        ? $this->parseAppDateTime((string) $data['proposal_sent_at'])
                        : null;

                    if ($propRef === '' && $propAt === null) {
                        throw ValidationException::withMessages([
                            'proposal_reference' => ['Please provide a Proposal Reference or Proposal Sent Date when moving to Proposal Sent.'],
                        ]);
                    }

                    $proposalAt = $propAt ?? now(config('app.timezone', 'Asia/Kolkata'));
                    $activity = LeadActivity::create([
                        'lead_id' => $locked->id,
                        'activity_type' => 'proposal_shared',
                        'subject' => $propRef !== '' ? "Proposal Shared ({$propRef})" : 'Proposal Shared',
                        'description' => $auditReason,
                        'activity_at' => $proposalAt,
                        'employee_id' => $this->scopeService->getOwnEmployeeId($actor),
                        'created_by' => $actor->id,
                    ]);
                    if ($locked->last_activity_at === null || $proposalAt->greaterThan($locked->last_activity_at)) {
                        $locked->last_activity_at = $proposalAt;
                        $locked->save();
                    }
                    $newValues['proposal_activity_id'] = $activity->id;
                }
            }

            $eventType = match (true) {
                $toStage === 'won' => 'won',
                $toStage === 'lost' => 'lost',
                $toStage === 'on_hold' => 'on_hold',
                $isFromClosed && ! $isToClosed => 'reopened',
                default => 'stage_changed',
            };

            $this->auditService->log($locked, $eventType, [
                'from_stage' => $fromStage,
                'to_stage' => $toStage,
                'reason' => $auditReason,
                'old_values' => $oldValues,
                'new_values' => $newValues,
            ], $actor);

            return $locked->fresh(['owner.user', 'auditLogs', 'followUps']);
        });
    }

    public function logActivity(Lead $lead, array $data, UserM $actor): LeadActivity
    {
        $activityType = (string) $data['activity_type'];
        if (! array_key_exists($activityType, LeadActivity::TYPES)) {
            throw ValidationException::withMessages([
                'activity_type' => ['The selected activity type is invalid.'],
            ]);
        }

        return DB::transaction(function () use ($lead, $data, $actor, $activityType) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageActivities($locked, $actor)) {
                throw ValidationException::withMessages([
                    'activity_type' => ['You do not have permission to log activities on this lead.'],
                ]);
            }

            $activityAt = $this->parseAppDateTime((string) $data['activity_at']);
            $employeeId = $this->scopeService->getOwnEmployeeId($actor);
            $idempotencyKey = isset($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = LeadActivity::query()
                    ->where('lead_id', $locked->id)
                    ->where('created_by', $actor->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing->load(['employee.user', 'creator']);
                }
            }

            $activity = LeadActivity::create([
                'lead_id' => $locked->id,
                'activity_type' => $activityType,
                'subject' => trim((string) $data['subject']),
                'description' => ! empty($data['description']) ? trim((string) $data['description']) : null,
                'outcome' => ! empty($data['outcome']) ? trim((string) $data['outcome']) : null,
                'next_action' => ! empty($data['next_action']) ? trim((string) $data['next_action']) : null,
                'activity_at' => $activityAt,
                'duration_minutes' => ! empty($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
                'employee_id' => $employeeId,
                'created_by' => $actor->id,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            if ($locked->last_activity_at === null || $activityAt->greaterThan($locked->last_activity_at)) {
                $locked->last_activity_at = $activityAt;
            }
            $locked->updated_by = $actor->id;
            $locked->save();

            $this->auditService->log($locked, 'activity_logged', [
                'new_values' => [
                    'activity_id' => $activity->id,
                    'activity_type' => $activity->activity_type,
                    'subject' => $activity->subject,
                    'activity_at' => $activityAt->toDateTimeString(),
                ],
            ], $actor);

            if (! empty($data['create_follow_up']) && ! empty($data['next_follow_up_at'])) {
                $nextDueAt = $this->parseAppDateTime((string) $data['next_follow_up_at']);
                $fuTitle = ! empty($data['next_follow_up_title'])
                    ? trim((string) $data['next_follow_up_title'])
                    : 'Follow-up: ' . $activity->subject;

                $followUp = LeadFollowUp::create([
                    'lead_id' => $locked->id,
                    'title' => $fuTitle,
                    'follow_up_type' => $data['next_follow_up_type'] ?? 'call',
                    'notes' => $activity->next_action ?: $activity->description,
                    'due_at' => $nextDueAt,
                    'priority' => $locked->priority ?? 'medium',
                    'status' => 'pending',
                    'reschedule_count' => 0,
                    'assignee_employee_id' => $locked->owner_employee_id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->syncNextFollowUpAt($locked, $actor);

                $this->auditService->log($locked, 'follow_up_created', [
                    'new_values' => [
                        'follow_up_id' => $followUp->id,
                        'title' => $followUp->title,
                        'due_at' => $nextDueAt->toDateTimeString(),
                    ],
                ], $actor);
            }

            return $activity->fresh(['employee.user', 'creator']);
        });
    }

    public function convertToProject(Lead $lead, array $data, UserM $actor): ProjectM
    {
        try {
            return DB::transaction(function () use ($lead, $data, $actor) {
                $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

                if (! $this->scopeService->canConvertLead($locked, $actor)) {
                    throw new AuthorizationException('You are not allowed to convert this lead.');
                }
                if ($locked->archived_at || $locked->stage !== 'won') {
                    throw ValidationException::withMessages([
                        'stage' => ['Only active Won leads can be converted to a project.'],
                    ]);
                }

                $existingProject = ProjectM::query()->where('source_lead_id', $locked->id)->first();
                if ($locked->conversion_status === 'converted' || $locked->converted_project_id || $existingProject) {
                    $project = $existingProject ?: ProjectM::find($locked->converted_project_id);
                    if (! $project) {
                        throw new \RuntimeException('Lead conversion references a project that no longer exists.');
                    }

                    $locked->converted_project_id = $project->id;
                    $locked->conversion_status = 'converted';
                    $locked->converted_at = $locked->converted_at ?: $project->created_at ?: now(config('app.timezone', 'Asia/Kolkata'));
                    $locked->updated_by = $actor->id;
                    $locked->save();

                    $conversion ??= LeadProjectConversion::where('lead_id', $locked->id)->first();
                    LeadProjectConversion::updateOrCreate(
                        ['lead_id' => $locked->id],
                        [
                            'project_id' => $project->id,
                            'client_name_snapshot' => $project->client_name ?: $locked->company_name,
                            'delivery_head_employee_id' => $project->delivery_head_employee_id,
                            'scope_summary_snapshot' => $project->description,
                            'conversion_status' => 'converted',
                            'attempt_count' => max(1, (int) ($conversion?->attempt_count ?? 1)),
                            'failure_reason' => null,
                            'converted_by' => $actor->id,
                            'converted_at' => $locked->converted_at,
                        ]
                    );

                    return $project;
                }

                $conversion = LeadProjectConversion::where('lead_id', $locked->id)->lockForUpdate()->first();
                $attempt = (int) ($conversion?->attempt_count ?? 0) + 1;
                $project = app(ProjectManagementS::class)->createProject([
                    'name' => trim((string) $data['project_name']),
                    'client_name' => trim((string) $data['client_name']),
                    'description' => isset($data['scope_summary']) ? trim((string) $data['scope_summary']) : null,
                    'delivery_head_employee_id' => (int) $data['delivery_head_employee_id'],
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                    'status' => $data['status'] ?? 'active',
                    'source_lead_id' => $locked->id,
                    'created_by' => $actor->id,
                ]);

                $locked->converted_project_id = $project->id;
                $locked->conversion_status = 'converted';
                $locked->converted_at = now(config('app.timezone', 'Asia/Kolkata'));
                $locked->updated_by = $actor->id;
                $locked->version = (int) $locked->version + 1;
                $locked->save();

                LeadProjectConversion::updateOrCreate(
                    ['lead_id' => $locked->id],
                    [
                        'project_id' => $project->id,
                        'client_name_snapshot' => trim((string) $data['client_name']),
                        'delivery_head_employee_id' => (int) $data['delivery_head_employee_id'],
                        'scope_summary_snapshot' => isset($data['scope_summary']) ? trim((string) $data['scope_summary']) : null,
                        'conversion_status' => 'converted',
                        'attempt_count' => $attempt,
                        'failure_reason' => null,
                        'converted_by' => $actor->id,
                        'converted_at' => $locked->converted_at,
                    ]
                );

                $this->auditService->log($locked, 'project_converted', [
                    'new_values' => [
                        'project_id' => $project->id,
                        'project_code' => $project->project_code,
                        'conversion_status' => 'converted',
                        'attempt_count' => $attempt,
                    ],
                ], $actor);

                return $project;
            });
        } catch (ValidationException|\Illuminate\Auth\Access\AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            try {
                DB::transaction(function () use ($lead, $data, $actor, $e) {
                    $locked = Lead::whereKey($lead->id)->lockForUpdate()->first();
                    if (! $locked || $locked->stage !== 'won' || $locked->converted_project_id) {
                        return;
                    }

                    $conversion = LeadProjectConversion::where('lead_id', $locked->id)->lockForUpdate()->first();
                    $attempt = (int) ($conversion?->attempt_count ?? 0) + 1;
                    $failure = mb_substr($e->getMessage(), 0, 5000);
                    $locked->conversion_status = 'failed';
                    $locked->updated_by = $actor->id;
                    $locked->version = (int) $locked->version + 1;
                    $locked->save();

                    LeadProjectConversion::updateOrCreate(
                        ['lead_id' => $locked->id],
                        [
                            'project_id' => null,
                            'client_name_snapshot' => trim((string) $data['client_name']),
                            'delivery_head_employee_id' => (int) $data['delivery_head_employee_id'],
                            'scope_summary_snapshot' => isset($data['scope_summary']) ? trim((string) $data['scope_summary']) : null,
                            'conversion_status' => 'failed',
                            'attempt_count' => $attempt,
                            'failure_reason' => $failure,
                            'converted_by' => $actor->id,
                            'converted_at' => null,
                        ]
                    );

                    $this->auditService->log($locked, 'conversion_failed', [
                        'reason' => 'Project conversion failed; retry is available.',
                        'new_values' => ['conversion_status' => 'failed', 'attempt_count' => $attempt],
                    ], $actor);
                });
            } catch (Throwable $logError) {
                Log::error('Failed to persist lead project conversion failure.', [
                    'lead_id' => $lead->id,
                    'actor_user_id' => $actor->id,
                    'error' => $logError->getMessage(),
                ]);
            }

            Log::error('Lead-to-project conversion failed.', [
                'lead_id' => $lead->id,
                'actor_user_id' => $actor->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function updateActivity(Lead $lead, LeadActivity $activity, array $data, UserM $actor): LeadActivity
    {
        if ((int) $activity->lead_id !== (int) $lead->id) {
            abort(404);
        }

        return DB::transaction(function () use ($lead, $activity, $data, $actor) {
            $lockedLead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $lockedAct = LeadActivity::whereKey($activity->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageActivities($lockedLead, $actor)) {
                throw ValidationException::withMessages([
                    'activity_type' => ['You do not have permission to edit activities on this lead.'],
                ]);
            }

            $oldValues = [
                'activity_type' => $lockedAct->activity_type,
                'subject' => $lockedAct->subject,
                'description' => $lockedAct->description,
                'outcome' => $lockedAct->outcome,
                'next_action' => $lockedAct->next_action,
                'activity_at' => $lockedAct->activity_at?->toDateTimeString(),
                'duration_minutes' => $lockedAct->duration_minutes,
            ];

            $newActivityAt = $this->parseAppDateTime((string) $data['activity_at']);

            $lockedAct->activity_type = (string) $data['activity_type'];
            $lockedAct->subject = trim((string) $data['subject']);
            $lockedAct->description = ! empty($data['description']) ? trim((string) $data['description']) : null;
            $lockedAct->outcome = ! empty($data['outcome']) ? trim((string) $data['outcome']) : null;
            $lockedAct->next_action = ! empty($data['next_action']) ? trim((string) $data['next_action']) : null;
            $lockedAct->activity_at = $newActivityAt;
            $lockedAct->duration_minutes = ! empty($data['duration_minutes']) ? (int) $data['duration_minutes'] : null;
            $lockedAct->save();

            $latestActivityAt = LeadActivity::where('lead_id', $lockedLead->id)->max('activity_at');
            $lockedLead->last_activity_at = $latestActivityAt;
            $lockedLead->updated_by = $actor->id;
            $lockedLead->save();

            $this->auditService->log($lockedLead, 'activity_corrected', [
                'reason' => trim((string) $data['correction_reason']),
                'old_values' => $oldValues,
                'new_values' => [
                    'activity_id' => $lockedAct->id,
                    'activity_type' => $lockedAct->activity_type,
                    'subject' => $lockedAct->subject,
                    'description' => $lockedAct->description,
                    'outcome' => $lockedAct->outcome,
                    'next_action' => $lockedAct->next_action,
                    'activity_at' => $newActivityAt->toDateTimeString(),
                    'duration_minutes' => $lockedAct->duration_minutes,
                ],
            ], $actor);

            return $lockedAct->fresh(['employee.user', 'creator']);
        });
    }

    private function syncNextFollowUpAt(Lead $lead, UserM $actor): void
    {
        $earliestDueAt = LeadFollowUp::where('lead_id', $lead->id)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderBy('due_at')
            ->value('due_at');

        $lead->next_follow_up_at = $earliestDueAt;
        $lead->updated_by = $actor->id;
        $lead->save();
    }

    public function scheduleFollowUp(Lead $lead, array $data, UserM $actor): LeadFollowUp
    {
        return DB::transaction(function () use ($lead, $data, $actor) {
            $locked = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageFollowUps($locked, $actor)) {
                throw ValidationException::withMessages([
                    'title' => ['You do not have permission to schedule follow-ups on this lead.'],
                ]);
            }

            $assigneeId = ! empty($data['assignee_employee_id'])
                ? (int) $data['assignee_employee_id']
                : (int) $locked->owner_employee_id;

            if (! $this->scopeService->canAssignToOwnerEmployee($assigneeId, $actor)) {
                throw ValidationException::withMessages([
                    'assignee_employee_id' => ['You are not authorized to assign this follow-up to the selected employee.'],
                ]);
            }

            $dueAt = $this->parseAppDateTime((string) $data['due_at']);

            $followUp = LeadFollowUp::create([
                'lead_id' => $locked->id,
                'title' => trim((string) $data['title']),
                'follow_up_type' => $data['follow_up_type'],
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
                'due_at' => $dueAt,
                'priority' => $data['priority'] ?? ($locked->priority ?? 'medium'),
                'status' => 'pending',
                'reschedule_count' => 0,
                'assignee_employee_id' => $assigneeId,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncNextFollowUpAt($locked, $actor);

            $this->auditService->log($locked, 'follow_up_created', [
                'new_values' => [
                    'follow_up_id' => $followUp->id,
                    'title' => $followUp->title,
                    'due_at' => $dueAt->toDateTimeString(),
                    'assignee_employee_id' => $assigneeId,
                ],
            ], $actor);

            return $followUp->fresh(['assignee.user']);
        });
    }

    public function rescheduleFollowUp(Lead $lead, LeadFollowUp $followUp, array $data, UserM $actor): LeadFollowUp
    {
        if ((int) $followUp->lead_id !== (int) $lead->id) {
            abort(404);
        }

        return DB::transaction(function () use ($lead, $followUp, $data, $actor) {
            $lockedLead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $lockedFu = LeadFollowUp::whereKey($followUp->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageFollowUps($lockedLead, $actor)) {
                throw ValidationException::withMessages([
                    'due_at' => ['You do not have permission to reschedule follow-ups on this lead.'],
                ]);
            }

            if (in_array($lockedFu->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'due_at' => ['Completed or cancelled follow-ups cannot be rescheduled.'],
                ]);
            }

            $oldDueAt = $lockedFu->due_at?->toDateTimeString();
            $newDueAt = $this->parseAppDateTime((string) $data['due_at']);
            $reason = trim((string) $data['reason']);

            $lockedFu->due_at = $newDueAt;
            $lockedFu->reschedule_count = ((int) $lockedFu->reschedule_count) + 1;
            $lockedFu->last_rescheduled_at = now();
            $lockedFu->status = 'pending';
            $lockedFu->updated_by = $actor->id;
            $lockedFu->save();

            $this->syncNextFollowUpAt($lockedLead, $actor);

            $this->auditService->log($lockedLead, 'follow_up_rescheduled', [
                'reason' => $reason,
                'old_values' => [
                    'follow_up_id' => $lockedFu->id,
                    'due_at' => $oldDueAt,
                ],
                'new_values' => [
                    'follow_up_id' => $lockedFu->id,
                    'due_at' => $newDueAt->toDateTimeString(),
                    'reschedule_count' => $lockedFu->reschedule_count,
                ],
            ], $actor);

            return $lockedFu->fresh(['assignee.user']);
        });
    }

    public function completeFollowUp(Lead $lead, LeadFollowUp $followUp, array $data, UserM $actor): LeadFollowUp
    {
        if ((int) $followUp->lead_id !== (int) $lead->id) {
            abort(404);
        }

        return DB::transaction(function () use ($lead, $followUp, $data, $actor) {
            $lockedLead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $lockedFu = LeadFollowUp::whereKey($followUp->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageFollowUps($lockedLead, $actor)) {
                throw ValidationException::withMessages([
                    'completion_notes' => ['You do not have permission to complete follow-ups on this lead.'],
                ]);
            }

            if (in_array($lockedFu->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'completion_notes' => ['This follow-up is already closed.'],
                ]);
            }

            $notes = ! empty($data['completion_notes']) ? trim((string) $data['completion_notes']) : null;

            $lockedFu->status = 'completed';
            $lockedFu->completed_at = now();
            $lockedFu->completed_by = $actor->id;
            $lockedFu->completion_notes = $notes;
            $lockedFu->updated_by = $actor->id;
            $lockedFu->save();

            $this->syncNextFollowUpAt($lockedLead, $actor);

            $this->auditService->log($lockedLead, 'follow_up_completed', [
                'reason' => $notes,
                'new_values' => [
                    'follow_up_id' => $lockedFu->id,
                    'title' => $lockedFu->title,
                    'completed_at' => $lockedFu->completed_at?->toDateTimeString(),
                ],
            ], $actor);

            return $lockedFu->fresh(['assignee.user', 'completer']);
        });
    }

    public function cancelFollowUp(Lead $lead, LeadFollowUp $followUp, array $data, UserM $actor): LeadFollowUp
    {
        if ((int) $followUp->lead_id !== (int) $lead->id) {
            abort(404);
        }

        return DB::transaction(function () use ($lead, $followUp, $data, $actor) {
            $lockedLead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $lockedFu = LeadFollowUp::whereKey($followUp->id)->lockForUpdate()->firstOrFail();

            if (! $this->scopeService->canManageFollowUps($lockedLead, $actor)) {
                throw ValidationException::withMessages([
                    'reason' => ['You do not have permission to cancel follow-ups on this lead.'],
                ]);
            }

            if (in_array($lockedFu->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'reason' => ['This follow-up is already closed.'],
                ]);
            }

            $reason = trim((string) $data['reason']);

            $lockedFu->status = 'cancelled';
            $lockedFu->completion_notes = $reason;
            $lockedFu->updated_by = $actor->id;
            $lockedFu->save();

            $this->syncNextFollowUpAt($lockedLead, $actor);

            $this->auditService->log($lockedLead, 'follow_up_cancelled', [
                'reason' => $reason,
                'new_values' => [
                    'follow_up_id' => $lockedFu->id,
                    'title' => $lockedFu->title,
                ],
            ], $actor);

            return $lockedFu->fresh(['assignee.user']);
        });
    }

    protected function notifyOwnerAssigned(Lead $lead, int $newOwnerEmployeeId, string $handoverNote, UserM $actor): void
    {
        try {
            $recipientUserId = DB::table('employees_new')
                ->where('id', $newOwnerEmployeeId)
                ->value('user_id');

            if (! $recipientUserId) {
                return;
            }

            $actorName = trim((string) ($actor->name ?? $actor->email ?? 'System'));
            $message = "{$actorName} assigned lead {$lead->lead_code} ({$lead->company_name}) to you.";
            if ($handoverNote !== '') {
                $message .= " Handover note: {$handoverNote}";
            }

            NotificationM::create([
                'user_id' => (int) $recipientUserId,
                'title' => "Lead Assigned: {$lead->lead_code}",
                'message' => $message,
                'type' => 'lead_assigned',
                'route_name' => 'lead_management.leads.show',
                'route_params' => ['lead' => $lead->id],
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_code' => $lead->lead_code,
                    'company_name' => $lead->company_name,
                    'handover_note' => $handoverNote !== '' ? $handoverNote : null,
                ],
                'is_read' => false,
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to send lead assignment in-app notification.', [
                'lead_id' => $lead->id,
                'new_owner_employee_id' => $newOwnerEmployeeId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

