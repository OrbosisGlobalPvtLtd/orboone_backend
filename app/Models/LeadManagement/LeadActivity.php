<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadActivity extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lead_activities';

    public const TYPES = [
        'call' => 'Call',
        'email' => 'Email',
        'meeting' => 'Meeting',
        'whatsapp' => 'WhatsApp',
        'proposal_shared' => 'Proposal Shared',
        'follow_up' => 'Follow-up',
        'internal_note' => 'Internal Note',
        'demo' => 'Demo',
        'other' => 'Other',
    ];

    protected $fillable = [
        'lead_id',
        'activity_type',
        'subject',
        'description',
        'outcome',
        'next_action',
        'activity_at',
        'duration_minutes',
        'employee_id',
        'created_by',
        'idempotency_key',
    ];

    protected $casts = [
        'activity_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function employee()
    {
        return $this->belongsTo(EmployeeM::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(UserM::class, 'created_by');
    }
}

