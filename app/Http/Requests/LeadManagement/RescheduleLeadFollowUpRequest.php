<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleLeadFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');
        if (! $lead instanceof Lead) {
            return false;
        }

        return app(LeadAccessScopeService::class)->canManageFollowUps($lead, $this->user());
    }

    public function rules(): array
    {
        return [
            'due_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}

