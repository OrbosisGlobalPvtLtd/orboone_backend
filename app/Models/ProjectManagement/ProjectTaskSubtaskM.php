<?php

namespace App\Models\ProjectManagement;

use App\Models\Core\UserM as User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectTaskSubtaskM extends Model
{
    use HasFactory;

    protected $table = 'project_task_subtasks';

    protected $fillable = [
        'project_task_id',
        'title',
        'is_completed',
        'completed_by',
        'completed_at',
        'sort_order',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    public function task()
    {
        return $this->belongsTo(ProjectTaskM::class, 'project_task_id');
    }

    public function completedByUser()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}

