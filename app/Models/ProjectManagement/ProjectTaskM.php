<?php

namespace App\Models\ProjectManagement;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\HRMS\Employee\EmployeeM as Employee;
use App\Models\HRMS\Attendance\AttendanceWorkLogM;
use App\Models\Core\UserM as User;

class ProjectTaskM extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_tasks';

    protected $fillable = [
        'task_code',
        'project_id',
        'project_team_id',
        'milestone_id',
        'assigned_employee_id',
        'title',
        'description',
        'task_type',
        'priority',
        'status',
        'progress_percentage',
        'estimated_hours',
        'board_order',
        'start_date',
        'due_date',
        'completed_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'progress_percentage' => 'integer',
        'estimated_hours' => 'float',
        'board_order' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(ProjectM::class, 'project_id');
    }

    public function team()
    {
        return $this->belongsTo(ProjectTeamM::class, 'project_team_id');
    }

    public function milestone()
    {
        return $this->belongsTo(ProjectMilestoneM::class, 'milestone_id');
    }

    public function assignedEmployee()
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function subtasks()
    {
        return $this->hasMany(ProjectTaskSubtaskM::class, 'project_task_id')->orderBy('sort_order')->orderBy('id');
    }

    public function comments()
    {
        return $this->hasMany(ProjectTaskCommentM::class, 'project_task_id')->orderByDesc('id');
    }

    public function attachments()
    {
        return $this->hasMany(ProjectTaskAttachmentM::class, 'project_task_id')->orderByDesc('id');
    }

    public function activities()
    {
        return $this->hasMany(ProjectTaskActivityM::class, 'project_task_id')->orderByDesc('id');
    }

    public function workLogs()
    {
        return $this->hasMany(AttendanceWorkLogM::class, 'project_task_id');
    }

    public function getIsOverdueAttribute(): bool
    {
        if (!$this->due_date || in_array($this->status, ['completed', 'cancelled'], true)) {
            return false;
        }
        return $this->due_date->lt(now('Asia/Kolkata')->startOfDay());
    }
}
