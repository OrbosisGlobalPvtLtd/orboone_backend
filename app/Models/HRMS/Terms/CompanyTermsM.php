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

    public function scopeFullTime($query)
    {
        return $query->where('policy_type', 'full_time');
    }

    public function scopeIntern($query)
    {
        return $query->where('policy_type', 'intern');
    }
}
