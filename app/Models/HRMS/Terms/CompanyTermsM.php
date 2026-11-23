<?php

namespace App\Models\HRMS\Terms;

use Illuminate\Database\Eloquent\Model;

class CompanyTermsM extends Model
{
    protected $table = 'company_terms';
    protected $guarded = [];

    protected $casts = [
        'effective_at' => 'datetime',
    ];

    public function acceptances()
    {
        return $this->hasMany(EmployeeTermsAcceptanceM::class, 'terms_id');
    }
}
