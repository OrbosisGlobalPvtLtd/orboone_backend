<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;

class CompleteLeadFollowUpRequest extends FormRequest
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
            'completion_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

