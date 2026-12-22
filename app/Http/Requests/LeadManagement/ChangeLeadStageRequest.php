<?php

namespace App\Http\Requests\LeadManagement;

use App\Models\LeadManagement\Lead;
use App\Models\LeadManagement\LeadActivity;
use App\Models\LeadManagement\LeadFollowUp;
use App\Services\LeadManagement\LeadAccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeLeadStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');
        if (! $lead instanceof Lead) {
            return false;
        }

        $scope = app(LeadAccessScopeService::class);
        $user = $this->user();
        $targetStage = (string) $this->input('stage', '');
        $closedStages = ['won', 'lost', 'on_hold'];

        if (in_array($lead->stage, $closedStages, true) && $targetStage !== '' && ! in_array($targetStage, $closedStages, true)) {
            return $scope->canReopenLead($lead, $user);
        }

        if (in_array($targetStage, $closedStages, true)) {
            return $scope->canCloseLead($lead, $user);
        }

        return $scope->canChangeStage($lead, $user)
            || $scope->canCloseLead($lead, $user)
            || $scope->canReopenLead($lead, $user);
    }

    public function rules(): array
    {
        $lead = $this->route('lead');
        $isCurrentlyClosed = $lead instanceof Lead && in_array($lead->stage, ['won', 'lost', 'on_hold'], true);
        $targetStage = (string) $this->input('stage', '');
        $isReopening = $isCurrentlyClosed && $targetStage !== '' && ! in_array($targetStage, ['won', 'lost', 'on_hold'], true);

        return [
            'stage' => ['required', 'string', Rule::in(array_keys(Lead::STAGES))],
            'version' => ['nullable', 'integer', 'min:1'],
            'reason' => [$isReopening ? 'required' : 'nullable', 'string', 'max:1000'],
            'lost_reason' => ['exclude_unless:stage,lost', 'nullable', 'required_if:stage,lost', 'string', Rule::in(array_keys(Lead::LOST_REASONS))],
            'lost_remarks' => ['exclude_unless:stage,lost', 'nullable', 'required_if:lost_reason,other', 'string', 'max:2000'],
            'cancel_open_follow_ups' => ['nullable', 'boolean'],
            'confirm_won' => ['exclude_unless:stage,won', 'required', 'accepted'],
            'won_remarks' => ['nullable', 'string', 'max:2000'],
            'contract_reference' => ['nullable', 'string', 'max:120'],
            'proposal_reference' => ['nullable', 'string', 'max:120'],
            'proposal_sent_at' => ['nullable', 'date'],
            'on_hold_reason' => ['exclude_unless:stage,on_hold', 'nullable', 'required_if:stage,on_hold', 'string', 'max:255'],
            'on_hold_until' => ['exclude_unless:stage,on_hold', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'lost_reason.required_if' => 'Please select a Lost Reason when marking a lead as Lost.',
            'lost_remarks.required_if' => 'Please provide remarks when Lost Reason is Other.',
            'confirm_won.required_if' => 'Please confirm before marking this lead as Won.',
            'confirm_won.accepted' => 'Please confirm before marking this lead as Won.',
            'on_hold_reason.required_if' => 'Please provide a reason when placing a lead On Hold.',
            'reason.required' => 'Please provide a reason when reopening a closed or on-hold lead.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $lead = $this->route('lead');
            if (! $lead instanceof Lead) {
                return;
            }

            $targetStage = (string) $this->input('stage', '');
            $closedStages = ['won', 'lost', 'on_hold'];

            if (in_array($lead->stage, $closedStages, true) && $targetStage !== $lead->stage && in_array($targetStage, $closedStages, true)) {
                $validator->errors()->add('stage', 'Closed or on-hold leads must be reopened to an active stage before transitioning to another outcome.');
            }

            if ($targetStage === 'lost' && $lead->stage !== 'lost') {
                $hasOpenFollowUps = LeadFollowUp::where('lead_id', $lead->id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->exists();

                if ($hasOpenFollowUps && ! $this->exists('cancel_open_follow_ups')) {
                    $validator->errors()->add('cancel_open_follow_ups', 'Please choose whether to cancel or retain open follow-ups when marking this lead Lost.');
                }
            }

            if ($targetStage === 'proposal_sent' && $lead->stage !== 'proposal_sent') {
                $hasProposalActivity = LeadActivity::where('lead_id', $lead->id)
                    ->where('activity_type', 'proposal_shared')
                    ->exists();

                if (! $hasProposalActivity && trim((string) $this->input('proposal_reference')) === '' && ! $this->filled('proposal_sent_at')) {
                    $validator->errors()->add('proposal_reference', 'Please provide a Proposal Reference or Proposal Sent Date when moving to Proposal Sent without an existing Proposal Shared activity.');
                }
            }
        });
    }
}

