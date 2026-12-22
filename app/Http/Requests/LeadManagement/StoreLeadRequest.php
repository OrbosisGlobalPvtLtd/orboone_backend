<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(LeadAccessScopeService::class)->canCreateLead($this->user());
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'company_name' => ['required', 'string', 'min:2', 'max:200'],
            'designation' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:191', 'required_without:phone'],
            'phone' => self::phoneRules(requiredWithoutEmail: true),
            'alternate_phone' => self::phoneRules(requiredWithoutEmail: false),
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
            'owner_employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'requirement_summary' => ['nullable', 'string', 'max:5000'],
            'next_follow_up_at' => ['nullable', 'date'],
            'initial_follow_up_title' => ['nullable', 'string', 'max:200'],
            'initial_follow_up_type' => ['nullable', 'string', 'in:call,email,meeting,demo,proposal_review,other'],
            'initial_follow_up_notes' => ['nullable', 'string', 'max:2000', 'required_with:next_follow_up_at'],
            'confirm_duplicate_override' => ['nullable', 'boolean'],
            'duplicate_override_reason' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $serviceInterests = (array) $this->input('service_interests', []);
            if (in_array('other', $serviceInterests, true) && trim((string) $this->input('other_service_interest')) === '') {
                $validator->errors()->add('other_service_interest', 'Please enter the service when Other is selected.');
            }

            $ownerId = (int) $this->input('owner_employee_id');
            if ($ownerId <= 0) {
                return;
            }

            $scopeService = app(LeadAccessScopeService::class);
            if (! $scopeService->canAssignToOwnerEmployee($ownerId, $this->user())) {
                $validator->errors()->add(
                    'owner_employee_id',
                    'You are not authorized to assign a lead to the selected employee.'
                );
            }
        });
    }

    /**
     * Shared server-side phone validation rules (7-15 digits, optional leading + and separators).
     */
    public static function phoneRules(bool $requiredWithoutEmail = false): array
    {
        $rules = [
            'nullable',
            'string',
            'max:25',
            'regex:/^\+?[0-9\s\-\(\)]+$/',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || trim((string) $value) === '') {
                    return;
                }
                $digits = preg_replace('/\D+/', '', (string) $value);
                $len = strlen($digits);
                if ($len < 7 || $len > 15) {
                    $fail('Enter a valid phone number containing 7 to 15 digits.');
                }
            },
        ];

        if ($requiredWithoutEmail) {
            $rules[] = 'required_without:email';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Either an Email address or a Phone number is required.',
            'phone.required_without' => 'Either a Phone number or an Email address is required.',
            'source_detail.required_if' => 'Source details are required when Source is Other.',
            'service_interests.required' => 'Please select at least one Service Interest.',
            'service_interests.min' => 'Please select at least one Service Interest.',
            'other_service_interest.required_if' => 'Please enter the service when Other is selected.',
            'initial_follow_up_notes.required_with' => 'Follow-up description is required when a follow-up date & time is provided.',
        ];
    }
}

