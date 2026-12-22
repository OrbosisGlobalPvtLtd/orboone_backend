<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');
        if (! $lead instanceof Lead) {
            return false;
        }

        return app(LeadAccessScopeService::class)->canEditLead($lead, $this->user());
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'company_name' => ['required', 'string', 'min:2', 'max:200'],
            'designation' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:191', 'required_without:phone'],
            'phone' => StoreLeadRequest::phoneRules(requiredWithoutEmail: true),
            'alternate_phone' => StoreLeadRequest::phoneRules(requiredWithoutEmail: false),
            'website' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', Rule::in(array_keys(Lead::configuredIndustries()))],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'source' => ['required', 'string', Rule::in(array_keys(Lead::SOURCES))],
            'source_detail' => ['nullable', 'string', 'max:180', 'required_if:source,other'],
            'service_interests' => ['required', 'array', 'min:1'],
            'service_interests.*' => ['required', 'string', Rule::in(array_keys(Lead::SERVICE_INTERESTS))],
            'other_service_interest' => ['nullable', 'string', 'max:120'],
            'priority' => ['nullable', 'string', Rule::in(array_keys(Lead::PRIORITIES))],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', Rule::in(array_keys(Lead::configuredCurrencies()))],
            'expected_close_date' => ['nullable', 'date'],
            'requirement_summary' => ['nullable', 'string', 'max:5000'],
            'confirm_duplicate_override' => ['nullable', 'boolean'],
            'duplicate_override_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $serviceInterests = (array) $this->input('service_interests', []);
            if (in_array('other', $serviceInterests, true) && trim((string) $this->input('other_service_interest')) === '') {
                $validator->errors()->add('other_service_interest', 'Please enter the service when Other is selected.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Either an Email address or a Phone number is required.',
            'phone.required_without' => 'Either a Phone number or an Email address is required.',
            'source_detail.required_if' => 'Source details are required when Source is Other.',
            'service_interests.required' => 'Please select at least one Service Interest.',
            'service_interests.min' => 'Please select at least one Service Interest.',
        ];
    }
}

