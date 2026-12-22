<?php

namespace App\Models\ProjectManagement;

use App\Models\Core\UserM as User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMilestoneM extends Model
{
    use HasFactory;

    protected $table = 'project_milestones';

    protected $fillable = [
        'project_id',
        'title',
        'type',
        'description',
        'start_date',
        'due_date',
        'status',
        'weightage',
        'sort_order',
        'completed_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'weightage' => 'integer',
        'sort_order' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(ProjectM::class, 'project_id');
    }

    public function tasks()
    {
        return $this->hasMany(ProjectTaskM::class, 'milestone_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getProgressPercentageAttribute(): int
    {
        $activeTasks = $this->tasks->where('status', '!=', 'cancelled');
        if ($activeTasks->isEmpty()) {
            return $this->status === 'completed' ? 100 : 0;
        }

        $totalWeight = 0.0;
        $weightedSum = 0.0;
        foreach ($activeTasks as $task) {
            $weight = ($task->estimated_hours && $task->estimated_hours > 0) ? (float) $task->estimated_hours : 1.0;
            $totalWeight += $weight;
            $weightedSum += $weight * (int) $task->progress_percentage;
        }

        return $totalWeight > 0 ? (int) round($weightedSum / $totalWeight) : 0;
    }
}

