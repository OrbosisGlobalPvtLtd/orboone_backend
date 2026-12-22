<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadFollowUp extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lead_follow_ups';

    protected $fillable = [
        'lead_id',
        'title',
        'follow_up_type',
        'notes',
        'due_at',
        'priority',
        'status',
        'reschedule_count',
        'last_rescheduled_at',
        'assignee_employee_id',
        'completed_at',
        'completed_by',
        'completion_notes',
        'reminder_sent_at',
        'overdue_notified_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'last_rescheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'overdue_notified_at' => 'datetime',
        'reschedule_count' => 'integer',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function assignee()
    {
        return $this->belongsTo(EmployeeM::class, 'assignee_employee_id');
    }

    public function completer()
    {
        return $this->belongsTo(UserM::class, 'completed_by');
    }

    public function creator()
    {
        return $this->belongsTo(UserM::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(UserM::class, 'updated_by');
    }
}

