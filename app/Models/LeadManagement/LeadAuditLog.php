<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use Illuminate\Database\Eloquent\Model;

class LeadAuditLog extends Model
{
    protected $table = 'lead_audit_logs';

    public const UPDATED_AT = null;

    public const EVENTS = [
        'created',
        'updated',
        'assigned',
        'reassigned',
        'stage_changed',
        'won',
        'lost',
        'on_hold',
        'reopened',
        'duplicate_override',
        'activity_logged',
        'activity_corrected',
        'follow_up_created',
        'follow_up_rescheduled',
        'follow_up_completed',
        'follow_up_cancelled',
        'archived',
        'restored',
        'project_converted',
        'conversion_failed',
    ];

    protected $fillable = [
        'lead_id',
        'event_type',
        'from_stage',
        'to_stage',
        'from_owner_employee_id',
        'to_owner_employee_id',
        'reason',
        'old_values',
        'new_values',
        'actor_user_id',
        'actor_employee_id',
        'actor_name_snapshot',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function fromOwner()
    {
        return $this->belongsTo(EmployeeM::class, 'from_owner_employee_id');
    }

    public function toOwner()
    {
        return $this->belongsTo(EmployeeM::class, 'to_owner_employee_id');
    }

    public function actorEmployee()
    {
        return $this->belongsTo(EmployeeM::class, 'actor_employee_id');
    }

    public function actorUser()
    {
        return $this->belongsTo(UserM::class, 'actor_user_id');
    }
}

