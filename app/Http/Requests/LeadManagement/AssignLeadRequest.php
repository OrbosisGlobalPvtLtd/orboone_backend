<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');
        if (! $lead instanceof Lead) {
            return false;
        }

        return app(LeadAccessScopeService::class)->canAssignLead($lead, $this->user());
    }

    public function rules(): array
    {
        return [
            'owner_employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'handover_note' => ['nullable', 'string', 'max:1000'],
            'version' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $ownerId = (int) $this->input('owner_employee_id');
            if ($ownerId <= 0) {
                return;
            }

            $scopeService = app(LeadAccessScopeService::class);
            if (! $scopeService->canAssignToOwnerEmployee($ownerId, $this->user())) {
                $validator->errors()->add(
                    'owner_employee_id',
                    'You are not authorized to assign this lead to the selected employee, or the employee is inactive/unapproved.'
                );
            }
        });
    }
}

