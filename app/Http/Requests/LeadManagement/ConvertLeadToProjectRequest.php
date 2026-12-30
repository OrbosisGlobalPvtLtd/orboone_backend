<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class ConvertLeadToProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead
            && app(LeadAccessScopeService::class)->canConvertLead($lead, $this->user());
    }

    public function rules(): array
    {
        return [
            'project_name' => ['required', 'string', 'min:2', 'max:191'],
            // The conversion snapshot column is currently VARCHAR(180).
            'client_name' => ['required', 'string', 'min:2', 'max:180'],
            'delivery_head_employee_id' => ['required', 'integer', 'exists:employees_new,id'],
            'scope_summary' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'in:planning,active'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $employeeId = (int) $this->input('delivery_head_employee_id', 0);
            if ($employeeId > 0 && ! app(LeadAccessScopeService::class)
                ->activeEligibleEmployeesQuery()
                ->where('employees_new.id', $employeeId)
                ->exists()) {
                $validator->errors()->add('delivery_head_employee_id', 'Select an active employee with an approved profile.');
            }
        });
    }
}
