<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeadFollowUpRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'follow_up_type' => ['required', 'string', 'in:call,email,meeting,demo,proposal_review,other'],
            'due_at' => ['required', 'date'],
            'priority' => ['nullable', 'string', Rule::in(array_keys(Lead::PRIORITIES))],
            'assignee_employee_id' => ['nullable', 'integer', 'exists:employees_new,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('assignee_employee_id')) {
                return;
            }

            $assigneeId = (int) $this->input('assignee_employee_id');
            $scope = app(LeadAccessScopeService::class);
            if (! $scope->canAssignToOwnerEmployee($assigneeId, $this->user())) {
                $validator->errors()->add(
                    'assignee_employee_id',
                    'You are not authorized to assign this follow-up to the selected employee.'
                );
            }
        });
    }
}

