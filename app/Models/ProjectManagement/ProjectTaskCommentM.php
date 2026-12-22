<?php

namespace App\Models\ProjectManagement;

use App\Models\Core\UserM as User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectTaskCommentM extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_task_comments';

    protected $fillable = [
        'project_task_id',
        'user_id',
        'body',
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

