<?php

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\ProjectTaskActivityM;
use App\Models\ProjectManagement\ProjectTaskAttachmentM;
use App\Models\ProjectManagement\ProjectTaskCommentM;
use App\Models\ProjectManagement\ProjectTaskM;
use App\Models\ProjectManagement\ProjectTaskSubtaskM;
use App\Services\HRMS\Notification\NotificationS;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectTaskService
{
    public function generateTaskCode(): string
    {
        $last = ProjectTaskM::withTrashed()->latest('id')->first();
        $next = $last ? ($last->id + 1) : 1;
        $code = 'TSK-' . str_pad($next, 5, '0', STR_PAD_LEFT);

        while (ProjectTaskM::withTrashed()->where('task_code', $code)->exists()) {
            $next++;
            $code = 'TSK-' . str_pad($next, 5, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    public function createTask(array $data): ProjectTaskM
    {
        $task = DB::transaction(function () use ($data) {
            $payload = $this->normalizeStatusPayload($data);
            $payload['task_code'] = $this->generateTaskCode();
            $payload['created_by'] = $data['created_by'] ?? Auth::id();

            $task = ProjectTaskM::create($payload);

            $this->logActivity($task->id, 'created', 'Task created', null, [
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
                'assigned_employee_id' => $task->assigned_employee_id,
            ]);

            return $task;
        });

        $this->notifyAssigneeIfChanged($task, null);

        return $task;
    }

    public function updateTask(ProjectTaskM $task, array $data): ProjectTaskM
    {
        $oldAssignee = $task->assigned_employee_id;
        $oldValues = $task->only(['title', 'project_id', 'assigned_employee_id', 'priority', 'status', 'progress_percentage', 'due_date', 'estimated_hours']);

        $updated = DB::transaction(function () use ($task, $data, $oldValues) {
            $payload = $this->normalizeStatusPayload($data);
            $payload['updated_by'] = Auth::id();

            $task->update($payload);
            $newValues = $task->only(array_keys($oldValues));

            $changedOld = [];
            $changedNew = [];
            foreach ($oldValues as $k => $v) {
                $nv = $newValues[$k] ?? null;
                if ((string) $v !== (string) $nv) {
                    $changedOld[$k] = $v;
                    $changedNew[$k] = $nv;
                }
            }

            if (!empty($changedNew)) {
                $this->logActivity($task->id, 'updated', 'Task details updated', $changedOld, $changedNew);
            }

            return $task->fresh();
        });

        $this->notifyAssigneeIfChanged($updated, $oldAssignee);

        return $updated;
    }

    public function updateStatus(ProjectTaskM $task, string $status, int $progress): ProjectTaskM
    {
        $oldStatus = $task->status;
        $oldProgress = $task->progress_percentage;

        return DB::transaction(function () use ($task, $status, $progress, $oldStatus, $oldProgress) {
            $payload = $this->normalizeStatusPayload([
                'status' => $status,
                'progress_percentage' => $progress,
            ]);
            $payload['updated_by'] = Auth::id();

            $task->update($payload);

            $fromLabel = ucwords(str_replace('_', ' ', $oldStatus));
            $toLabel = ucwords(str_replace('_', ' ', $task->status));
            $desc = ($oldStatus === $task->status)
                ? "Progress updated from {$oldProgress}% to {$task->progress_percentage}% ({$toLabel})"
                : "Status changed from {$fromLabel} ({$oldProgress}%) to {$toLabel} ({$task->progress_percentage}%)";

            $this->logActivity(
                $task->id,
                'status_changed',
                $desc,
                ['status' => $oldStatus, 'progress_percentage' => $oldProgress],
                ['status' => $task->status, 'progress_percentage' => $task->progress_percentage]
            );

            return $task->fresh();
        });
    }

    public function addSubtask(ProjectTaskM $task, string $title): ProjectTaskSubtaskM
    {
        return DB::transaction(function () use ($task, $title) {
            $maxOrder = (int) $task->subtasks()->max('sort_order');
            $subtask = ProjectTaskSubtaskM::create([
                'project_task_id' => $task->id,
                'title' => trim($title),
                'is_completed' => false,
                'sort_order' => $maxOrder + 1,
            ]);

            $this->logActivity($task->id, 'subtask_added', "Subtask added: {$subtask->title}");

            return $subtask;
        });
    }

    public function toggleSubtask(ProjectTaskSubtaskM $subtask): ProjectTaskSubtaskM
    {
        return DB::transaction(function () use ($subtask) {
            $nextState = !$subtask->is_completed;
            $subtask->update([
                'is_completed' => $nextState,
                'completed_by' => $nextState ? Auth::id() : null,
                'completed_at' => $nextState ? now() : null,
            ]);

            $stateLabel = $nextState ? 'completed' : 'reopened';
            $this->logActivity($subtask->project_task_id, 'subtask_toggled', "Subtask {$stateLabel}: {$subtask->title}");

            return $subtask->fresh();
        });
    }

    public function addComment(ProjectTaskM $task, string $body): ProjectTaskCommentM
    {
        return DB::transaction(function () use ($task, $body) {
            $comment = ProjectTaskCommentM::create([
                'project_task_id' => $task->id,
                'user_id' => Auth::id(),
                'body' => trim($body),
            ]);

            $this->logActivity($task->id, 'comment_added', 'Added a comment');

            return $comment;
        });
    }

    public function addAttachment(ProjectTaskM $task, UploadedFile $file): ProjectTaskAttachmentM
    {
        $path = $file->store("project_tasks/{$task->id}", 'private');

        return DB::transaction(function () use ($task, $file, $path) {
            $attachment = ProjectTaskAttachmentM::create([
                'project_task_id' => $task->id,
                'uploaded_by' => Auth::id(),
                'original_name' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize() ?: 0,
            ]);

            $this->logActivity($task->id, 'attachment_added', "Uploaded file: {$attachment->original_name}");

            return $attachment;
        });
    }

    public function deleteTask(ProjectTaskM $task): void
    {
        DB::transaction(function () use ($task) {
            $this->logActivity($task->id, 'deleted', 'Task moved to archive/trash');
            $task->delete();
        });
    }

    private function normalizeStatusPayload(array $data): array
    {
        if (($data['status'] ?? null) === 'completed') {
            $data['completed_at'] = now();
            $data['progress_percentage'] = 100;
        } elseif (isset($data['status'])) {
            $data['completed_at'] = null;
        }

        return $data;
    }

    private function logActivity(int $taskId, string $eventType, string $description, ?array $old = null, ?array $new = null): void
    {
        ProjectTaskActivityM::create([
            'project_task_id' => $taskId,
            'user_id' => Auth::id(),
            'event_type' => $eventType,
            'description' => $description,
            'old_values_json' => $old,
            'new_values_json' => $new,
            'created_at' => now(),
        ]);
    }

    private function notifyAssigneeIfChanged(ProjectTaskM $task, ?int $oldAssigneeId): void
    {
        if (!$task->assigned_employee_id || (int) $task->assigned_employee_id === (int) $oldAssigneeId) {
            return;
        }

        try {
            $userId = DB::table('employees_new')->where('id', $task->assigned_employee_id)->value('user_id');
            if ($userId && (int) $userId !== (int) Auth::id()) {
                app(NotificationS::class)->createNotification([
                    'user_id' => (int) $userId,
                    'title' => 'New Task Assigned',
                    'message' => ($task->task_code ? "[{$task->task_code}] " : '') . $task->title,
                    'type' => 'task_assigned',
                    'route_name' => 'projects.tasks.show',
                    'route_params' => ['id' => $task->id],
                ]);
            }
        } catch (\Throwable $e) {
            // Do not fail task save if notification fails
        }
    }
}

