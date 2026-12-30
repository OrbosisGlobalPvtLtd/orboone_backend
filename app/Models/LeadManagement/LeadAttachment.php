<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadAttachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lead_attachments';

    protected $fillable = [
        'lead_id',
        'document_type',
        'title',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function uploader()
    {
        return $this->belongsTo(UserM::class, 'uploaded_by');
    }
}

