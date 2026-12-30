<?php

namespace App\Models\ProjectManagement;

use App\Models\Core\UserM as User;
use Illuminate\Database\Eloquent\Model;

class ProjectTaskActivityM extends Model
{
    protected $table = 'project_task_activities';

    public $timestamps = false;

    protected $fillable = [
        'project_task_id',
        'user_id',
        'event_type',
        'description',
        'old_values_json',
        'new_values_json',
        'created_at',
    ];

    protected $casts = [
        'old_values_json' => 'array',
        'new_values_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function task()
    {
        return $this->belongsTo(ProjectTaskM::class, 'project_task_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

