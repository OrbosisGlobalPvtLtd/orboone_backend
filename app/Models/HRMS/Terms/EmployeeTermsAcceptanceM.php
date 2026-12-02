<?php

namespace App\Models\HRMS\Terms;

use Illuminate\Database\Eloquent\Model;

class EmployeeTermsAcceptanceM extends Model
{
    protected $table = 'employee_terms_acceptances';
    protected $guarded = [];

    protected $casts = [
        'accepted_at' => 'datetime',
    ];

    public function terms()
    {
        return $this->belongsTo(CompanyTermsM::class, 'terms_id');
    }
}
