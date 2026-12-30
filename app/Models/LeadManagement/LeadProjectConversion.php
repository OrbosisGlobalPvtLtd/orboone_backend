<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\ProjectManagement\ProjectM;
use Illuminate\Database\Eloquent\Model;

class LeadProjectConversion extends Model
{
    protected $table = 'lead_project_conversions';

    protected $fillable = [
        'lead_id',
        'project_id',
        'client_name_snapshot',
        'delivery_head_employee_id',
        'scope_summary_snapshot',
        'conversion_status',
        'attempt_count',
        'failure_reason',
        'converted_by',
        'converted_at',
    ];

    protected $casts = [
        'attempt_count' => 'integer',
        'converted_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function project()
    {
        return $this->belongsTo(ProjectM::class, 'project_id');
    }

    public function deliveryHead()
    {
        return $this->belongsTo(EmployeeM::class, 'delivery_head_employee_id');
    }

    public function converter()
    {
        return $this->belongsTo(UserM::class, 'converted_by');
    }
}

