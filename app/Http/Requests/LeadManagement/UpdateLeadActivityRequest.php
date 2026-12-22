<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');
        if (! $lead instanceof Lead) {
            return false;
        }

        return app(LeadAccessScopeService::class)->canManageActivities($lead, $this->user());
    }

    public function rules(): array
    {
        return [
            'activity_type' => ['required', 'string', Rule::in(array_keys(LeadActivity::TYPES))],
            'subject' => ['required', 'string', 'max:200'],
            'activity_at' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'outcome' => ['nullable', 'string', 'max:80'],
            'next_action' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'correction_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}

