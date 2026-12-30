<?php

namespace App\Console\Commands\LeadManagement;

use App\Models\Core\NotificationM;
use App\Models\LeadManagement\LeadFollowUp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchLeadFollowUpReminders extends Command
{
    protected $signature = 'lead-management:dispatch-follow-up-reminders';

    protected $description = 'Dispatch idempotent in-app reminders for due and overdue lead follow-ups';

    public function handle(): int
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $now = now($timezone);
        $windowEnd = $now->copy()->addMinutes(30);
        $sent = 0;

        $candidateIds = LeadFollowUp::query()
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereHas('lead', fn ($q) => $q->whereNull('archived_at')->where('stage', '!=', 'won'))
            ->where(function ($q) use ($now, $windowEnd) {
                $q->where(function ($sub) use ($windowEnd) {
                    $sub->where('due_at', '<=', $windowEnd)
                        ->whereNull('reminder_sent_at');
                })->orWhere(function ($sub) use ($now) {
                    $sub->where('due_at', '<', $now)
                        ->whereNull('overdue_notified_at');
                });
            })
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit(200)
            ->pluck('id');

        foreach ($candidateIds as $followUpId) {
            try {
                $dispatched = DB::transaction(function () use ($followUpId, $now, $windowEnd, $timezone): bool {
                    $fu = LeadFollowUp::with(['lead:id,lead_code,company_name,owner_employee_id,stage,archived_at'])
                        ->whereKey($followUpId)
                        ->lockForUpdate()
                        ->first();

                    if (! $fu || ! $fu->lead || $fu->lead->archived_at !== null || $fu->lead->stage === 'won') {
                        return false;
                    }

                    if (in_array($fu->status, ['completed', 'cancelled'], true)) {
                        return false;
                    }

                    $isOverdue = $fu->due_at && $fu->due_at->lt($now);
                    $needsDueReminder = $fu->due_at && $fu->due_at->lte($windowEnd) && $fu->reminder_sent_at === null;
                    $needsOverdueReminder = $isOverdue && $fu->overdue_notified_at === null;

                    if (! $needsDueReminder && ! $needsOverdueReminder) {
                        return false;
                    }

                    $assigneeEmpId = $fu->assignee_employee_id ?: $fu->lead->owner_employee_id;
                    $userId = $assigneeEmpId
                        ? DB::table('employees_new')->where('id', $assigneeEmpId)->value('user_id')
                        : null;

                    if (! $userId) {
                        return false;
                    }

                    $title = $isOverdue
                        ? "Overdue Follow-up: {$fu->lead->lead_code}"
                        : "Follow-up Due Soon: {$fu->lead->lead_code}";

                    $message = "{$fu->title} for {$fu->lead->company_name} is "
                        . ($isOverdue ? 'overdue' : 'due at ' . $fu->due_at->timezone($timezone)->format('d M Y, h:i A'))
                        . '.';

                    NotificationM::create([
                        'user_id' => (int) $userId,
                        'title' => $title,
                        'message' => $message,
                        'type' => $isOverdue ? 'lead_follow_up_overdue' : 'lead_follow_up_reminder',
                        'route_name' => 'lead_management.leads.show',
                        'route_params' => ['lead' => $fu->lead->id],
                        'data' => [
                            'lead_id' => $fu->lead->id,
                            'follow_up_id' => $fu->id,
                        ],
                        'is_read' => false,
                    ]);

                    if ($needsDueReminder) {
                        $fu->reminder_sent_at = $now;
                    }
                    if ($needsOverdueReminder) {
                        $fu->overdue_notified_at = $now;
                    }
                    $fu->save();

                    return true;
                });

                if ($dispatched) {
                    $sent++;
                }
            } catch (Throwable $e) {
                Log::warning('Failed to dispatch lead follow-up reminder.', [
                    'follow_up_id' => $followUpId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Dispatched {$sent} lead follow-up reminder(s).");

        return self::SUCCESS;
    }
}
