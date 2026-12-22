@extends('layouts.panel', ['active' => 'project_tasks'])

@section('page_title', ($task->task_code ? $task->task_code . ' - ' : '') . $task->title)

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    :root {
        --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
        --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
        --orb-soft: #F4F2FF;
    }
    .tsk-page { background: #F4F6FB; min-height: calc(100vh - 60px); padding: 14px 16px 36px; font-family: 'Outfit', sans-serif; }
    .tsk-container { max-width: 100% !important; width: 100%; margin: 0 auto; padding: 0; }
    .tsk-hero {
        background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        border-radius: 20px; padding: 26px 30px; color: #fff; margin-bottom: 24px;
        box-shadow: 0 12px 30px rgba(75, 0, 232, 0.16);
        display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;
    }
    .tsk-hero h1 { font-size: 22px; font-weight: 800; margin: 8px 0 6px; color: #fff; }
    .tsk-badge { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: #fff; border-radius: 999px; padding: 4px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; display: inline-flex; align-items: center; gap: 5px; }
    .tsk-hero-btn { background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.32); color: #fff !important; border-radius: 10px; padding: 8px 15px; font-weight: 700; font-size: 12.5px; text-decoration: none !important; transition: 0.15s; }
    .tsk-hero-btn:hover { background: rgba(255,255,255,0.28); }
    .tsk-card { background: #fff; border-radius: 18px; border: 1px solid #EAECF0; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04); margin-bottom: 20px; overflow: hidden; }
    .tsk-card-header { padding: 16px 22px; border-bottom: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; }
    .tsk-card-title { font-size: 15px; font-weight: 800; color: #0F172A; margin: 0; display: flex; align-items: center; gap: 8px; }
    .tsk-card-title i { color: var(--orb-primary); }
    .tsk-card-body { padding: 20px 22px; }
    .tsk-meta-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #F1F5F9; font-size: 13px; }
    .tsk-meta-row:last-child { border-bottom: none; }
    .orbo-file-input {
        height: auto !important;
        padding: 5px 12px 5px 5px !important;
        border-radius: 12px !important;
        border: 1px solid #D0D5DD !important;
        background: #fff !important;
        font-size: 13px;
        color: #475467;
        cursor: pointer;
    }
    .orbo-file-input::file-selector-button {
        background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%);
        color: #fff;
        border: none;
        border-radius: 9px;
        padding: 7px 16px;
        margin-right: 12px;
        font-weight: 700;
        font-size: 12.5px;
        cursor: pointer;
        transition: opacity 0.15s ease;
    }
    .tsk-drawer-backdrop {
        position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
        z-index: 1055; display: none; backdrop-filter: blur(2px);
    }
    .tsk-drawer {
        position: fixed; top: 0; right: -480px; width: 460px; max-width: 94vw; height: 100vh;
        background: #fff; z-index: 1060; box-shadow: -10px 0 35px rgba(15, 23, 42, 0.18);
        display: flex; flex-direction: column; transition: right 0.25s ease;
    }
    .tsk-drawer.open { right: 0; }
    .tsk-drawer-header {
        background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        color: #fff; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center;
    }
    .tsk-drawer-body { padding: 18px 22px; overflow-y: auto; flex: 1; }
</style>
@endsection

@section('_content')
<div class="tsk-page">
    <div class="tsk-container">
        <!-- Hero -->
        <div class="tsk-hero">
            <div>
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    @if($task->task_code)
                        <span class="tsk-badge"><i class="fas fa-hashtag"></i> {{ $task->task_code }}</span>
                    @endif
                    <span class="tsk-badge">{{ str_replace('_', ' ', $task->status) }}</span>
                    <span class="tsk-badge">{{ $task->priority }} Priority</span>
                    @if($task->is_overdue)
                        <span class="tsk-badge" style="background: #DC2626; border-color: #FCA5A5;"><i class="fas fa-exclamation-circle"></i> Overdue</span>
                    @endif
                </div>
                <h1>{{ $task->title }}</h1>
                <div class="small" style="opacity: 0.9;">
                    @if($task->project)
                        <i class="fas fa-project-diagram mr-1"></i>
                        <a href="{{ route('projects.show', $task->project->id) }}" class="text-white font-weight-bold">{{ $task->project->name }} ({{ $task->project->project_code }})</a>
                    @else
                        <i class="fas fa-layer-group mr-1"></i> <strong>Standalone / General Task</strong>
                    @endif
                    <span class="mx-2">&bull;</span>
                    <i class="fas fa-user mr-1"></i> Assignee: <strong>{{ optional(optional($task->assignedEmployee)->user)->name ?? 'Unassigned' }}</strong>
                </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <a href="{{ route('projects.tasks.index') }}" class="tsk-hero-btn">
                    <i class="fas fa-arrow-left mr-1"></i> All Tasks
                </a>
                <button type="button" class="tsk-hero-btn" data-toggle="modal" data-target="#editTaskModal">
                    <i class="fas fa-edit mr-1"></i> Edit Task
                </button>
                <form action="{{ route('projects.tasks.destroy', $task->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Archive this task?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tsk-hero-btn" style="background: rgba(220, 38, 38, 0.28); border-color: rgba(254, 202, 202, 0.5);">
                        <i class="fas fa-trash-alt mr-1"></i> Archive
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" style="border-radius: 14px;" role="alert">
                <i class="fas fa-check-circle mr-2"></i><strong>{{ session('success') }}</strong>
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" style="border-radius: 14px;" role="alert">
                <ul class="mb-0 pl-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
            </div>
        @endif

        <!-- Row 1: Task Overview & Details (Left 8) + Quick Status Update (Right 4) -->
        <div class="row">
            <div class="col-lg-8 d-flex">
                <div class="tsk-card w-100">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-info-circle"></i> Task Overview &amp; Details</h5>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-light border px-2 py-1">{{ ucfirst($task->task_type ?? 'feature') }}</span>
                            <span class="badge badge-light border font-weight-bold px-2 py-1">{{ $task->task_code ?? ('#' . $task->id) }}</span>
                        </div>
                    </div>
                    <div class="tsk-card-body">
                        <div class="mb-3 p-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-left: 3px solid var(--orb-primary); border-radius: 12px;">
                            <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 10.5px; letter-spacing: 0.05em;">Description</div>
                            <p class="mb-0 text-dark" style="white-space: pre-line; line-height: 1.6; font-size: 13.5px;">{{ $task->description ?: 'No description provided for this task.' }}</p>
                        </div>

                        @php
                            $prioBg = '#EDE9FE'; $prioColor = '#5B21B6';
                            if ($task->priority === 'urgent') { $prioBg = '#FEF2F2'; $prioColor = '#DC2626'; }
                            elseif ($task->priority === 'high') { $prioBg = '#FFFBEB'; $prioColor = '#B45309'; }
                            elseif ($task->priority === 'low') { $prioBg = '#F1F5F9'; $prioColor = '#475569'; }
                        @endphp

                        <div class="row">
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-project-diagram mr-2 text-primary opacity-75"></i>Project</span>
                                    @if($task->project)
                                        <a href="{{ route('projects.show', $task->project->id) }}" class="badge font-weight-bold text-decoration-none" style="background: #F4F2FF; color: var(--orb-primary); border: 1px solid #DDD6FE; padding: 5px 10px; border-radius: 8px;">{{ $task->project->name }}</a>
                                    @else
                                        <span class="badge badge-light border font-weight-bold" style="padding: 5px 10px; border-radius: 8px;">Standalone</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-flag-checkered mr-2 text-primary opacity-75"></i>Milestone</span>
                                    <span class="badge badge-light border font-weight-bold" style="padding: 5px 10px; border-radius: 8px;">{{ optional($task->milestone)->title ?? 'None' }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-user mr-2 text-primary opacity-75"></i>Assignee</span>
                                    <strong class="text-dark">{{ optional(optional($task->assignedEmployee)->user)->name ?? 'Unassigned' }}</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-exclamation-triangle mr-2 text-primary opacity-75"></i>Priority</span>
                                    <span class="badge font-weight-bold text-uppercase" style="background: {{ $prioBg }}; color: {{ $prioColor }}; padding: 5px 10px; border-radius: 8px; font-size: 11px;">{{ $task->priority }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="far fa-calendar-plus mr-2 text-primary opacity-75"></i>Start Date</span>
                                    <strong class="text-dark">{{ $task->start_date ? $task->start_date->format('d M Y') : 'N/A' }}</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="far fa-calendar-check mr-2 text-primary opacity-75"></i>Due Date</span>
                                    <strong class="{{ $task->is_overdue ? 'text-danger' : 'text-dark' }}">
                                        {{ $task->due_date ? $task->due_date->format('d M Y') : 'N/A' }}
                                        @if($task->is_overdue)
                                            <span class="badge badge-danger ml-1" style="font-size: 10px;">Overdue</span>
                                        @endif
                                    </strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-hourglass-half mr-2 text-primary opacity-75"></i>Estimated Hours</span>
                                    <strong class="text-dark">{{ $task->estimated_hours !== null ? $task->estimated_hours . ' hrs' : 'N/A' }}</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row">
                                    <span class="text-muted"><i class="fas fa-clock mr-2 text-primary opacity-75"></i>Logged Work</span>
                                    <strong class="text-dark">{{ number_format($loggedMinutes / 60, 2) }} hrs ({{ $loggedMinutes }}m)</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row border-bottom-0">
                                    <span class="text-muted"><i class="fas fa-user-edit mr-2 text-primary opacity-75"></i>Created By</span>
                                    <strong class="text-dark">{{ optional($task->creator)->name ?? 'N/A' }}</strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="tsk-meta-row border-bottom-0">
                                    <span class="text-muted"><i class="far fa-calendar mr-2 text-primary opacity-75"></i>Created At</span>
                                    <strong class="text-dark">{{ $task->created_at ? $task->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : 'N/A' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 d-flex">
                <!-- Quick Status Update -->
                <div class="tsk-card w-100">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-sliders-h"></i> Quick Status Update</h5>
                    </div>
                    <div class="tsk-card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="mb-3 p-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small font-weight-bold text-uppercase" style="font-size: 10.5px;">Completion Progress</span>
                                    <strong class="text-dark small">{{ $task->progress_percentage }}%</strong>
                                </div>
                                <div class="progress" style="height: 8px; border-radius: 999px; background: #E2E8F0;">
                                    <div class="progress-bar bg-success" style="width: {{ $task->progress_percentage }}%; border-radius: 999px;"></div>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('projects.tasks.update_status', $task->id) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <label class="font-weight-bold small">Status</label>
                                <select name="status" class="form-control select2-searchable">
                                    @foreach(['todo' => 'Todo', 'in_progress' => 'In Progress', 'in_review' => 'In Review', 'blocked' => 'Blocked', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $val => $lbl)
                                        <option value="{{ $val }}" {{ $task->status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold small">Progress ({{ $task->progress_percentage }}%)</label>
                                <input type="number" name="progress_percentage" class="form-control" min="0" max="100" value="{{ $task->progress_percentage }}">
                            </div>
                            <button type="submit" class="btn btn-block text-white font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;">
                                <i class="fas fa-check mr-1"></i> Update Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Balanced 2-Column Updation Containers -->
        <div class="row">
            <!-- Left Column: Subtasks + Attachments -->
            <div class="col-lg-6">
                <!-- Subtasks Checklist -->
                <div class="tsk-card">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-check-square"></i> Subtasks Checklist ({{ $task->subtasks->where('is_completed', true)->count() }}/{{ $task->subtasks->count() }})</h5>
                        @if($task->subtasks->count() > 3)
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 open-drawer-btn" style="border-radius: 8px;" data-drawer-title="All Subtasks ({{ $task->subtasks->count() }})" data-drawer-source="#drawerSubtasksContent">
                                <i class="fas fa-list mr-1"></i> View All ({{ $task->subtasks->count() }})
                            </button>
                        @endif
                    </div>
                    <div class="tsk-card-body">
                        <form action="{{ route('projects.tasks.subtasks.store', $task->id) }}" method="POST" class="mb-3">
                            @csrf
                            <div class="d-flex align-items-center" style="gap: 10px;">
                                <input type="text" name="title" class="form-control" style="border-radius: 12px; height: 42px;" placeholder="Add a subtask item..." required>
                                <button type="submit" class="btn text-white font-weight-bold px-4 text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 12px; height: 42px; flex-shrink: 0;">
                                    <i class="fas fa-plus mr-1"></i> Add
                                </button>
                            </div>
                        </form>

                        @php
                            $subTotal = $task->subtasks->count();
                            $subDone = $task->subtasks->where('is_completed', true)->count();
                            $subPct = $subTotal > 0 ? (int) round(($subDone / $subTotal) * 100) : 0;
                        @endphp
                        @if($subTotal > 0)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted font-weight-bold">{{ $subDone }} of {{ $subTotal }} completed ({{ $subPct }}%)</small>
                                    <small class="text-muted font-weight-bold">{{ $subTotal - $subDone }} pending</small>
                                </div>
                                <div class="progress" style="height: 6px; border-radius: 999px; background: #EEF2F6;">
                                    <div class="progress-bar bg-success" style="width: {{ $subPct }}%; border-radius: 999px;"></div>
                                </div>
                            </div>
                        @endif

                        @forelse($task->subtasks->take(3) as $sub)
                            <div class="d-flex justify-content-between align-items-center mb-2 px-3 py-2" style="background: {{ $sub->is_completed ? '#F0FDF4' : '#F8FAFC' }}; border: 1px solid {{ $sub->is_completed ? '#BBF7D0' : '#E2E8F0' }}; border-radius: 12px;">
                                <form action="{{ route('projects.tasks.subtasks.toggle', $sub->id) }}" method="POST" class="d-flex align-items-center m-0 flex-fill" style="gap: 10px; min-width: 0;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm p-0 d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; border-radius: 7px; flex-shrink: 0; {{ $sub->is_completed ? 'background: #10B981; border: 2px solid #10B981; color: #fff;' : 'background: #fff; border: 2px solid #CBD5E1; color: transparent;' }}" title="{{ $sub->is_completed ? 'Mark Pending' : 'Mark Completed' }}">
                                        <i class="fas fa-check" style="font-size: 11px;"></i>
                                    </button>
                                    <span class="{{ $sub->is_completed ? 'text-muted' : 'text-dark font-weight-bold' }} text-truncate" style="font-size: 13.5px; {{ $sub->is_completed ? 'text-decoration: line-through;' : '' }}">
                                        {{ $sub->title }}
                                    </span>
                                </form>
                                <div class="d-flex align-items-center ml-2" style="gap: 10px; flex-shrink: 0;">
                                    @if($sub->is_completed)
                                        <span class="badge font-weight-bold px-2 py-1" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 999px; font-size: 10.5px;">Completed</span>
                                    @else
                                        <span class="badge font-weight-bold px-2 py-1" style="background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; border-radius: 999px; font-size: 10.5px;">Pending</span>
                                    @endif
                                    <form action="{{ route('projects.tasks.subtasks.destroy', $sub->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove"><i class="fas fa-times"></i></button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No subtasks added yet.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Attachments -->
                <div class="tsk-card">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-paperclip"></i> Attachments ({{ $task->attachments->count() }})</h5>
                        @if($task->attachments->count() > 3)
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 open-drawer-btn" style="border-radius: 8px;" data-drawer-title="All Attachments ({{ $task->attachments->count() }})" data-drawer-source="#drawerAttachmentsContent">
                                <i class="fas fa-folder-open mr-1"></i> View All ({{ $task->attachments->count() }})
                            </button>
                        @endif
                    </div>
                    <div class="tsk-card-body">
                        <form action="{{ route('projects.tasks.attachments.store', $task->id) }}" method="POST" enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <div class="d-flex flex-wrap flex-sm-nowrap align-items-center" style="gap: 10px;">
                                <input type="file" name="attachment" class="form-control orbo-file-input" style="flex: 1 1 220px;" required>
                                <button type="submit" class="btn text-white font-weight-bold px-4 text-nowrap" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 12px; height: 44px; flex-shrink: 0;">
                                    <i class="fas fa-upload mr-1"></i> Upload
                                </button>
                            </div>
                            <small class="text-muted d-block mt-1">Max 5 MB per file.</small>
                        </form>

                        @forelse($task->attachments->take(3) as $att)
                            @php
                                $ext = strtolower(pathinfo($att->original_name, PATHINFO_EXTENSION));
                                $fIcon = 'fa-file-alt'; $fBg = '#F1F5F9'; $fColor = '#475569';
                                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) { $fIcon = 'fa-file-image'; $fBg = '#F3E8FF'; $fColor = '#7C3AED'; }
                                elseif ($ext === 'pdf') { $fIcon = 'fa-file-pdf'; $fBg = '#FEF2F2'; $fColor = '#DC2626'; }
                                elseif (in_array($ext, ['doc', 'docx'], true)) { $fIcon = 'fa-file-word'; $fBg = '#EFF6FF'; $fColor = '#2563EB'; }
                                elseif (in_array($ext, ['xls', 'xlsx', 'csv'], true)) { $fIcon = 'fa-file-excel'; $fBg = '#ECFDF5'; $fColor = '#059669'; }
                                elseif (in_array($ext, ['zip', 'rar', '7z'], true)) { $fIcon = 'fa-file-archive'; $fBg = '#FFFBEB'; $fColor = '#D97706'; }
                                $attTime = $att->created_at ? $att->created_at->timezone('Asia/Kolkata')->format('d M, h:i A') : '';
                            @endphp
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 px-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; gap: 12px;">
                                <div class="d-flex align-items-center" style="gap: 12px; min-width: 0; flex: 1;">
                                    <span style="width: 38px; height: 38px; border-radius: 10px; background: {{ $fBg }}; color: {{ $fColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 16px;">
                                        <i class="fas {{ $fIcon }}"></i>
                                    </span>
                                    <div style="min-width: 0; flex: 1;">
                                        <strong class="text-dark small d-block text-truncate" title="{{ $att->original_name }}">{{ $att->original_name }}</strong>
                                        <small class="text-muted d-block text-truncate" style="font-size: 11px;">
                                            {{ optional($att->uploader)->name ?? 'User' }} &bull; {{ number_format($att->size_bytes / 1024, 1) }} KB{{ $attTime ? ' • ' . $attTime : '' }}
                                        </small>
                                    </div>
                                </div>
                                <a href="{{ route('projects.tasks.attachments.download', $att->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold text-nowrap px-3" style="border-radius: 9px; flex-shrink: 0;">
                                    <i class="fas fa-download mr-1"></i> Download
                                </a>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No files attached yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Column: Comments + Activity Timeline -->
            <div class="col-lg-6">
                <!-- Comments -->
                <div class="tsk-card">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-comments"></i> Comments ({{ $task->comments->count() }})</h5>
                        @if($task->comments->count() > 4)
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 open-drawer-btn" style="border-radius: 8px;" data-drawer-title="All Comments ({{ $task->comments->count() }})" data-drawer-source="#drawerCommentsContent">
                                <i class="fas fa-comments mr-1"></i> View All ({{ $task->comments->count() }})
                            </button>
                        @endif
                    </div>
                    <div class="tsk-card-body">
                        <form action="{{ route('projects.tasks.comments.store', $task->id) }}" method="POST" class="mb-4">
                            @csrf
                            <div style="border: 1px solid #D0D5DD; border-radius: 14px; background: #FAFBFF; padding: 10px 12px;">
                                <textarea name="body" class="form-control border-0 bg-transparent p-1" rows="2" placeholder="Write a comment or update..." style="box-shadow: none; resize: vertical;" required></textarea>
                                <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top" style="border-color: #EAECF0 !important;">
                                    <small class="text-muted"><i class="far fa-comment-dots mr-1"></i>Updates notify team members</small>
                                    <button type="submit" class="btn btn-sm text-white font-weight-bold px-3 py-1" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 9px;">
                                        <i class="fas fa-paper-plane mr-1"></i> Post Comment
                                    </button>
                                </div>
                            </div>
                        </form>

                        @forelse($task->comments->take(4) as $comment)
                            @php
                                $authorName = optional($comment->user)->name ?? 'User';
                                $initials = collect(explode(' ', trim($authorName)))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'U';
                                $cTime = $comment->created_at ? $comment->created_at->timezone('Asia/Kolkata') : null;
                            @endphp
                            <div class="p-3 mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <span style="width: 32px; height: 32px; border-radius: 50%; background: #F4F2FF; color: var(--orb-primary); border: 1px solid #DDD6FE; font-weight: 800; font-size: 12px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            {{ $initials }}
                                        </span>
                                        <strong class="text-dark" style="font-size: 13.5px;">{{ $authorName }}</strong>
                                    </div>
                                    @if($cTime)
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <i class="far fa-clock mr-1"></i>{{ $cTime->format('d M Y, h:i A') }} &bull; {{ $cTime->diffForHumans() }}
                                        </small>
                                    @endif
                                </div>
                                <p class="mb-0 text-dark" style="font-size: 13.5px; line-height: 1.55; white-space: pre-line; padding-left: 42px;">{{ $comment->body }}</p>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No comments yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Full-Width Activity Timeline -->
        <div class="row">
            <div class="col-12">
                <!-- Activity History -->
                <div class="tsk-card">
                    <div class="tsk-card-header">
                        <h5 class="tsk-card-title"><i class="fas fa-history"></i> Activity Timeline ({{ $task->activities->count() }})</h5>
                        @if($task->activities->count() > 4)
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 open-drawer-btn" style="border-radius: 8px;" data-drawer-title="Full Activity History ({{ $task->activities->count() }})" data-drawer-source="#drawerActivitiesContent">
                                <i class="fas fa-history mr-1"></i> View History ({{ $task->activities->count() }})
                            </button>
                        @endif
                    </div>
                    <div class="tsk-card-body">
                        @forelse($task->activities->take(4) as $act)
                            @php
                                $actIcon = 'fa-circle';
                                $actBg = '#F1F5F9';
                                $actColor = '#475569';
                                switch ($act->event_type) {
                                    case 'created':
                                        $actIcon = 'fa-plus'; $actBg = '#ECFDF5'; $actColor = '#059669'; break;
                                    case 'status_changed':
                                        $actIcon = 'fa-exchange-alt'; $actBg = '#EFF6FF'; $actColor = '#2563EB'; break;
                                    case 'updated':
                                        $actIcon = 'fa-edit'; $actBg = '#F3E8FF'; $actColor = '#7C3AED'; break;
                                    case 'comment_added':
                                        $actIcon = 'fa-comment'; $actBg = '#FEF3C7'; $actColor = '#D97706'; break;
                                    case 'attachment_added':
                                        $actIcon = 'fa-paperclip'; $actBg = '#E0F2FE'; $actColor = '#0284C7'; break;
                                    case 'subtask_added':
                                    case 'subtask_toggled':
                                        $actIcon = 'fa-check-square'; $actBg = '#ECFDF5'; $actColor = '#047857'; break;
                                    case 'deleted':
                                        $actIcon = 'fa-trash'; $actBg = '#FEF2F2'; $actColor = '#DC2626'; break;
                                }
                                $actTime = $act->created_at ? $act->created_at->timezone('Asia/Kolkata') : null;
                            @endphp
                            <div class="d-flex align-items-start py-3 border-bottom" style="gap: 12px;">
                                <span style="width: 32px; height: 32px; border-radius: 10px; background: {{ $actBg }}; color: {{ $actColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 13px;">
                                    <i class="fas {{ $actIcon }}"></i>
                                </span>
                                <div class="flex-fill" style="min-width: 0;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                        <div class="small">
                                            <strong class="text-dark">{{ optional($act->user)->name ?? 'System' }}</strong>
                                            <span class="text-muted ml-1">{{ $act->description }}</span>
                                        </div>
                                        @if($actTime)
                                            <span class="text-muted text-nowrap" style="font-size: 11.5px;" title="{{ $actTime->format('d M Y, h:i:s A') }}">
                                                <i class="far fa-clock mr-1"></i>{{ $actTime->format('d M Y, h:i A') }}
                                                <span class="ml-1 text-secondary">({{ $actTime->diffForHumans() }})</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if(!empty($act->new_values_json) && is_array($act->new_values_json))
                                        <div class="d-flex flex-wrap mt-1" style="gap: 6px;">
                                            @foreach($act->new_values_json as $field => $newVal)
                                                @php $oldVal = $act->old_values_json[$field] ?? null; @endphp
                                                <span class="badge badge-light border text-muted" style="font-size: 10.5px; font-weight: 600;">
                                                    {{ str_replace('_', ' ', $field) }}:
                                                    @if($oldVal !== null && $oldVal !== '')
                                                        <span class="text-danger">{{ is_array($oldVal) ? json_encode($oldVal) : $oldVal }}</span> &rarr;
                                                    @endif
                                                    <span class="text-success">{{ is_array($newVal) ? json_encode($newVal) : ($newVal ?? 'None') }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No activity recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <form action="{{ route('projects.tasks.update', $task->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, {{ $branding['primary_color'] ?? '#4B00E8' }} 0%, {{ $branding['secondary_color'] ?? '#FF5252' }} 100%);">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Edit Task</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Task Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $task->title) }}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Project (Optional for Standalone)</label>
                            <select name="project_id" class="form-control select2-searchable">
                                <option value="">-- Standalone / General Task --</option>
                                @foreach($projects as $prj)
                                    <option value="{{ $prj->id }}" {{ (string) old('project_id', $task->project_id) === (string) $prj->id ? 'selected' : '' }}>
                                        {{ $prj->name }} ({{ $prj->project_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Assigned Employee</label>
                            <select name="assigned_employee_id" class="form-control select2-searchable">
                                <option value="">-- Unassigned --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ (string) old('assigned_employee_id', $task->assigned_employee_id) === (string) $emp->id ? 'selected' : '' }}>
                                        {{ $emp->display_name }} ({{ $emp->employee_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @if($task->project && $task->project->milestones->count() > 0)
                    <div class="form-group">
                        <label class="font-weight-bold">Milestone / Sprint</label>
                        <select name="milestone_id" class="form-control select2-searchable">
                            <option value="">-- No Milestone --</option>
                            @foreach($task->project->milestones as $ms)
                                <option value="{{ $ms->id }}" {{ (string) old('milestone_id', $task->milestone_id) === (string) $ms->id ? 'selected' : '' }}>
                                    [{{ strtoupper($ms->type) }}] {{ $ms->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Priority</label>
                            <select name="priority" class="form-control select2-searchable">
                                @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('priority', $task->priority) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Status</label>
                            <select name="status" class="form-control select2-searchable">
                                @foreach(['todo' => 'Todo', 'in_progress' => 'In Progress', 'in_review' => 'In Review', 'blocked' => 'Blocked', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('status', $task->status) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Progress (%)</label>
                            <input type="number" name="progress_percentage" class="form-control" min="0" max="100" value="{{ old('progress_percentage', $task->progress_percentage) }}">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Estimated Hours</label>
                            <input type="number" step="0.25" min="0" name="estimated_hours" class="form-control" value="{{ old('estimated_hours', $task->estimated_hours) }}" placeholder="e.g. 4.5">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Start Date</label>
                            <x-form.date-picker name="start_date" id="editTaskStartDate" :value="old('start_date', $task->start_date ? $task->start_date->format('Y-m-d') : '')" placeholder="Start Date" />
                        </div>
                        <div class="form-group col-md-4">
                            <label class="font-weight-bold">Due Date</label>
                            <x-form.date-picker name="due_date" id="editTaskDueDate" :value="old('due_date', $task->due_date ? $task->due_date->format('Y-m-d') : '')" placeholder="Due Date" />
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $task->description) }}</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn text-white px-4 font-weight-bold" style="background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%); border: none; border-radius: 10px;"><i class="fas fa-save mr-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Right-Side Slide-Over Drawer -->
<div class="tsk-drawer-backdrop" id="tskDrawerBackdrop"></div>
<div class="tsk-drawer" id="tskDrawer" aria-hidden="true">
    <div class="tsk-drawer-header">
        <h5 class="mb-0 font-weight-bold" id="tskDrawerTitle" style="font-size: 16px;">Details</h5>
        <button type="button" class="close text-white" id="tskDrawerClose" style="opacity: 0.9;"><span>&times;</span></button>
    </div>
    <div class="tsk-drawer-body" id="tskDrawerBody"></div>
</div>

<!-- Hidden Full Lists for Drawer -->
<div class="d-none" id="drawerSubtasksContent">
    @foreach($task->subtasks as $sub)
        <div class="d-flex justify-content-between align-items-center mb-2 px-3 py-2" style="background: {{ $sub->is_completed ? '#F0FDF4' : '#F8FAFC' }}; border: 1px solid {{ $sub->is_completed ? '#BBF7D0' : '#E2E8F0' }}; border-radius: 12px;">
            <form action="{{ route('projects.tasks.subtasks.toggle', $sub->id) }}" method="POST" class="d-flex align-items-center m-0 flex-fill" style="gap: 10px; min-width: 0;">
                @csrf
                <button type="submit" class="btn btn-sm p-0 d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px; border-radius: 6px; flex-shrink: 0; {{ $sub->is_completed ? 'background: #10B981; border: 2px solid #10B981; color: #fff;' : 'background: #fff; border: 2px solid #CBD5E1; color: transparent;' }}">
                    <i class="fas fa-check" style="font-size: 10px;"></i>
                </button>
                <span class="{{ $sub->is_completed ? 'text-muted' : 'text-dark font-weight-bold' }} small text-truncate" style="{{ $sub->is_completed ? 'text-decoration: line-through;' : '' }}">{{ $sub->title }}</span>
            </form>
            <div class="d-flex align-items-center ml-2" style="gap: 8px; flex-shrink: 0;">
                @if($sub->is_completed)
                    <span class="badge font-weight-bold px-2 py-1" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 999px; font-size: 10px;">Completed</span>
                @else
                    <span class="badge font-weight-bold px-2 py-1" style="background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; border-radius: 999px; font-size: 10px;">Pending</span>
                @endif
                <form action="{{ route('projects.tasks.subtasks.destroy', $sub->id) }}" method="POST" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove"><i class="fas fa-times"></i></button>
                </form>
            </div>
        </div>
    @endforeach
</div>

<div class="d-none" id="drawerAttachmentsContent">
    @foreach($task->attachments as $att)
        @php
            $ext = strtolower(pathinfo($att->original_name, PATHINFO_EXTENSION));
            $fIcon = 'fa-file-alt'; $fBg = '#F1F5F9'; $fColor = '#475569';
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) { $fIcon = 'fa-file-image'; $fBg = '#F3E8FF'; $fColor = '#7C3AED'; }
            elseif ($ext === 'pdf') { $fIcon = 'fa-file-pdf'; $fBg = '#FEF2F2'; $fColor = '#DC2626'; }
            elseif (in_array($ext, ['doc', 'docx'], true)) { $fIcon = 'fa-file-word'; $fBg = '#EFF6FF'; $fColor = '#2563EB'; }
            elseif (in_array($ext, ['xls', 'xlsx', 'csv'], true)) { $fIcon = 'fa-file-excel'; $fBg = '#ECFDF5'; $fColor = '#059669'; }
            elseif (in_array($ext, ['zip', 'rar', '7z'], true)) { $fIcon = 'fa-file-archive'; $fBg = '#FFFBEB'; $fColor = '#D97706'; }
            $attTime = $att->created_at ? $att->created_at->timezone('Asia/Kolkata')->format('d M, h:i A') : '';
        @endphp
        <div class="d-flex justify-content-between align-items-center mb-2 p-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; gap: 10px;">
            <div class="d-flex align-items-center" style="gap: 10px; min-width: 0; flex: 1;">
                <span style="width: 36px; height: 36px; border-radius: 10px; background: {{ $fBg }}; color: {{ $fColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px;">
                    <i class="fas {{ $fIcon }}"></i>
                </span>
                <div style="min-width: 0; flex: 1;">
                    <strong class="text-dark small d-block text-truncate" title="{{ $att->original_name }}">{{ $att->original_name }}</strong>
                    <small class="text-muted d-block text-truncate" style="font-size: 11px;">
                        {{ optional($att->uploader)->name ?? 'User' }} &bull; {{ number_format($att->size_bytes / 1024, 1) }} KB{{ $attTime ? ' • ' . $attTime : '' }}
                    </small>
                </div>
            </div>
            <a href="{{ route('projects.tasks.attachments.download', $att->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold text-nowrap px-3" style="border-radius: 9px; flex-shrink: 0;">
                <i class="fas fa-download mr-1"></i> Download
            </a>
        </div>
    @endforeach
</div>

<div class="d-none" id="drawerCommentsContent">
    @foreach($task->comments as $comment)
        @php
            $authorName = optional($comment->user)->name ?? 'User';
            $initials = collect(explode(' ', trim($authorName)))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'U';
            $cTime = $comment->created_at ? $comment->created_at->timezone('Asia/Kolkata') : null;
        @endphp
        <div class="p-3 mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 6px;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span style="width: 30px; height: 30px; border-radius: 50%; background: #F4F2FF; color: var(--orb-primary); border: 1px solid #DDD6FE; font-weight: 800; font-size: 11.5px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        {{ $initials }}
                    </span>
                    <strong class="text-dark small">{{ $authorName }}</strong>
                </div>
                @if($cTime)
                    <small class="text-muted" style="font-size: 11px;">{{ $cTime->format('d M Y, h:i A') }}</small>
                @endif
            </div>
            <p class="mb-0 text-dark small" style="line-height: 1.5; white-space: pre-line; padding-left: 38px;">{{ $comment->body }}</p>
        </div>
    @endforeach
</div>

<div class="d-none" id="drawerActivitiesContent">
    @foreach($task->activities as $act)
        @php
            $actIcon = 'fa-circle'; $actBg = '#F1F5F9'; $actColor = '#475569';
            if ($act->event_type === 'created') { $actIcon = 'fa-plus'; $actBg = '#ECFDF5'; $actColor = '#059669'; }
            elseif ($act->event_type === 'status_changed') { $actIcon = 'fa-exchange-alt'; $actBg = '#EFF6FF'; $actColor = '#2563EB'; }
            elseif ($act->event_type === 'updated') { $actIcon = 'fa-edit'; $actBg = '#F3E8FF'; $actColor = '#7C3AED'; }
            elseif ($act->event_type === 'comment_added') { $actIcon = 'fa-comment'; $actBg = '#FEF3C7'; $actColor = '#D97706'; }
            elseif ($act->event_type === 'attachment_added') { $actIcon = 'fa-paperclip'; $actBg = '#E0F2FE'; $actColor = '#0284C7'; }
            elseif (in_array($act->event_type, ['subtask_added', 'subtask_toggled'], true)) { $actIcon = 'fa-check-square'; $actBg = '#ECFDF5'; $actColor = '#047857'; }
            elseif ($act->event_type === 'deleted') { $actIcon = 'fa-trash'; $actBg = '#FEF2F2'; $actColor = '#DC2626'; }
            $actTime = $act->created_at ? $act->created_at->timezone('Asia/Kolkata') : null;
        @endphp
        <div class="d-flex align-items-start py-3 border-bottom" style="gap: 12px;">
            <span style="width: 30px; height: 30px; border-radius: 9px; background: {{ $actBg }}; color: {{ $actColor }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 12px;">
                <i class="fas {{ $actIcon }}"></i>
            </span>
            <div class="flex-fill" style="min-width: 0;">
                <div class="small">
                    <strong class="text-dark">{{ optional($act->user)->name ?? 'System' }}</strong>
                    <span class="text-muted ml-1">{{ $act->description }}</span>
                </div>
                @if($actTime)
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        <i class="far fa-clock mr-1"></i>{{ $actTime->format('d M Y, h:i A') }} ({{ $actTime->diffForHumans() }})
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection

@section('_script')
<script>
$(function () {
    function closeDrawer() {
        $('#tskDrawer').removeClass('open').attr('aria-hidden', 'true');
        $('#tskDrawerBackdrop').fadeOut(180);
    }

    $(document).on('click', '.open-drawer-btn', function () {
        var title = $(this).data('drawer-title');
        var source = $(this).data('drawer-source');
        $('#tskDrawerTitle').text(title);
        $('#tskDrawerBody').html($(source).html());
        $('#tskDrawerBackdrop').fadeIn(180);
        $('#tskDrawer').addClass('open').attr('aria-hidden', 'false');
    });

    $('#tskDrawerClose, #tskDrawerBackdrop').on('click', closeDrawer);
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') closeDrawer();
    });
});
</script>
@endsection

