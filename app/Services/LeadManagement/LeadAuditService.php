<?php

namespace App\Services\LeadManagement;

use App\Models\Core\UserM;
use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadAuditLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeadAuditService
{
    public function log(Lead $lead, string $eventType, array $context = [], ?UserM $actor = null): LeadAuditLog
    {
        if (! in_array($eventType, LeadAuditLog::EVENTS, true)) {
            throw new InvalidArgumentException("Unsupported lead audit event: {$eventType}");
        }

        $actorUserId = $actor ? (int) $actor->id : null;
        $actorEmployeeId = null;
        $actorName = 'System Scheduler';

        if ($actor) {
            $empId = DB::table('employees_new')->where('user_id', $actor->id)->value('id');
            $actorEmployeeId = $empId ? (int) $empId : null;
            $actorName = trim((string) ($actor->name ?? $actor->email ?? "User #{$actor->id}"));
        } elseif (! empty($context['actor_name_snapshot'])) {
            $actorName = trim((string) $context['actor_name_snapshot']);
        }

        return LeadAuditLog::create([
            'lead_id' => $lead->id,
            'event_type' => $eventType,
            'from_stage' => $context['from_stage'] ?? null,
            'to_stage' => $context['to_stage'] ?? null,
            'from_owner_employee_id' => $context['from_owner_employee_id'] ?? null,
            'to_owner_employee_id' => $context['to_owner_employee_id'] ?? null,
            'reason' => $context['reason'] ?? null,
            'old_values' => $context['old_values'] ?? null,
            'new_values' => $context['new_values'] ?? null,
            'actor_user_id' => $actorUserId,
            'actor_employee_id' => $actorEmployeeId,
            'actor_name_snapshot' => $actorName,
            'created_at' => now(),
        ]);
    }
}

