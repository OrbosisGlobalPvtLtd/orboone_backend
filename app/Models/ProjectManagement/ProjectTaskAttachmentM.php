<?php

namespace App\Models\ProjectManagement;

use App\Models\Core\UserM as User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectTaskAttachmentM extends Model
{
    use HasFactory;

    protected $table = 'project_task_attachments';

    protected $fillable = [
        'project_task_id',
        'uploaded_by',
        'original_name',
        'storage_path',
        'mime_type',
        'size_bytes',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];

    public function task()
    {
        return $this->belongsTo(ProjectTaskM::class, 'project_task_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

