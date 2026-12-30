@extends('layouts.panel', ['active' => 'project_tasks'])

@section('page_title', 'Tasks Kanban Board')

@section('_head')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    :root {
        --orb-primary: {{ $branding['primary_color'] ?? '#4B00E8' }};
        --orb-secondary: {{ $branding['secondary_color'] ?? '#FF5252' }};
    }
    .kb-page { background: #F4F6FB; min-height: calc(100vh - 60px); padding: 14px 16px 36px; font-family: 'Outfit', sans-serif; }
    .kb-container { max-width: 100% !important; width: 100%; margin: 0 auto; padding: 0; }
    .kb-hero {
        background: linear-gradient(135deg, var(--orb-primary) 0%, var(--orb-secondary) 100%);
        border-radius: 20px; padding: 22px 28px; color: #fff; margin-bottom: 20px;
        box-shadow: 0 12px 30px rgba(75, 0, 232, 0.16);
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
    }
    .kb-hero h1 { font-size: 24px; font-weight: 800; margin: 0 0 4px; color: #fff; }
    .kb-btn-glass { background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.32); color: #fff !important; border-radius: 999px; padding: 9px 18px; font-weight: 700; font-size: 13px; text-decoration: none !important; }
    .kb-btn-glass:hover { background: rgba(255,255,255,0.28); }
    .kb-filter-bar { background: #fff; border-radius: 16px; border: 1px solid #EAECF0; padding: 14px 18px; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(15,23,42,0.03); }
    .kb-board { display: grid; grid-template-columns: repeat(5, minmax(220px, 1fr)); gap: 14px; overflow-x: auto; padding-bottom: 14px; align-items: start; }
    .kb-col {
        min-width: 220px;
        background: #EEF2F7; border-radius: 16px; border: 1px solid #E2E8F0;
        display: flex; flex-direction: column; max-height: calc(100vh - 280px);
    }
    .kb-col-header {
        padding: 13px 16px; background: #fff; border-bottom: 1px solid #E2E8F0;
        border-radius: 16px 16px 0 0; display: flex; justify-content: space-between; align-items: center;
    }
    .kb-col-title { font-weight: 800; font-size: 13.5px; color: #0F172A; display: flex; align-items: center; gap: 8px; }
    .kb-col-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
    .kb-col-body { padding: 12px; overflow-y: auto; flex: 1; min-height: 140px; transition: background 0.15s; }
    .kb-col-body.kb-drag-over { background: #E0E7FF; }
    .kb-card {
        background: #fff; border-radius: 12px; border: 1px solid #E2E8F0; padding: 13px 14px;
        margin-bottom: 10px; box-shadow: 0 2px 6px rgba(15,23,42,0.04); cursor: grab;
        transition: transform 0.12s, box-shadow 0.12s;
    }
    .kb-card:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(15,23,42,0.08); }
    .kb-card.kb-dragging { opacity: 0.5; }
    .kb-card-title { font-weight: 700; font-size: 13.5px; color: #0F172A; display: block; margin: 6px 0; text-decoration: none !important; }
    .kb-card-title:hover { color: var(--orb-primary); }
</style>
@endsection

@section('_content')
<div class="kb-page">
    <div class="kb-container">
        <div class="kb-hero">
            <div>
                <h1><i class="fas fa-columns mr-2"></i>Tasks Kanban Board</h1>
                <p class="mb-0 small" style="opacity: 0.9;">Drag and drop tasks across stages to update status in real time.</p>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <a href="{{ route('projects.tasks.index', request()->query()) }}" class="kb-btn-glass">
                    <i class="fas fa-list mr-1"></i> List View
                </a>
                <a href="{{ route('projects.index') }}" class="kb-btn-glass">
                    <i class="fas fa-layer-group mr-1"></i> Projects
                </a>
            </div>
        </div>

        <div class="kb-filter-bar">
            <form method="GET" action="{{ route('projects.tasks.board') }}" class="form-row align-items-end">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">Project</label>
                    <select name="project_id" class="form-control select2-searchable">
                        <option value="">-- All Projects --</option>
                        <option value="standalone" {{ request('project_id') === 'standalone' ? 'selected' : '' }}>Standalone / General Tasks</option>
                        @foreach($projects as $prj)
                            <option value="{{ $prj->id }}" {{ request('project_id') == $prj->id ? 'selected' : '' }}>{{ $prj->name }} ({{ $prj->project_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">Priority</label>
                    <select name="priority" class="form-control select2-searchable">
                        <option value="">-- All Priorities --</option>
                        @foreach(['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $val => $lbl)
                            <option value="{{ $val }}" {{ request('priority') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2 mb-md-0 d-flex align-items-center" style="height: 42px;">
                    <div class="custom-control custom-checkbox mb-0">
                        <input type="checkbox" class="custom-control-input" id="myTasksFilter" name="my_tasks" value="1" {{ request('my_tasks') ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-bold small" for="myTasksFilter">My Tasks Only</label>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-end" style="gap: 8px;">
                    <button type="submit" class="btn font-weight-bold text-white shadow-sm" style="height: 42px; border-radius: 12px; background: linear-gradient(135deg, var(--orb-primary, #4B00E8) 0%, var(--orb-secondary, #FF5252) 100%); border: none; flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('projects.tasks.board') }}" class="btn btn-light" style="height: 42px; width: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; border: 1px solid #E4E7EC; background: #fff; color: #344054; flex-shrink: 0;" title="Reset Filters">
                        <i class="fas fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>

        <div id="kbToast" class="alert d-none mb-3" style="border-radius: 12px;"></div>

        <div class="kb-board">
            @foreach($columns as $statusKey => $col)
                <div class="kb-col" data-status="{{ $statusKey }}">
                    <div class="kb-col-header">
                        <span class="kb-col-title">
                            <span class="kb-col-dot" style="background: {{ $col['color'] }};"></span>
                            {{ $col['label'] }}
                        </span>
                        <span class="badge badge-light border font-weight-bold kb-col-count">{{ $col['tasks']->count() }}</span>
                    </div>
                    <div class="kb-col-body" data-status="{{ $statusKey }}">
                        @foreach($col['tasks'] as $task)
                            @php
                                $prioColor = match($task->priority) {
                                    'urgent' => '#DC2626',
                                    'high' => '#D97706',
                                    'medium' => '#4F46E5',
                                    default => '#64748B',
                                };
                            @endphp
                            <div class="kb-card" draggable="true" data-task-id="{{ $task->id }}" data-move-url="{{ route('projects.tasks.move', $task->id) }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge badge-light border" style="font-size: 10.5px;">{{ $task->task_code ?? ('#' . $task->id) }}</span>
                                    <span class="badge font-weight-bold text-uppercase" style="font-size: 10px; color: {{ $prioColor }}; background: #F8FAFC; border: 1px solid #E2E8F0;">{{ $task->priority }}</span>
                                </div>
                                <a href="{{ route('projects.tasks.show', $task->id) }}" class="kb-card-title">{{ $task->title }}</a>
                                <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 6px;">
                                    <span class="badge badge-light border" style="font-size: 10.5px;">{{ optional($task->project)->project_code ?? 'Standalone' }}</span>
                                    @if($task->milestone)
                                        <span class="badge" style="background: #F4F2FF; color: var(--orb-primary); font-size: 10.5px;">{{ Str::limit($task->milestone->title, 18) }}</span>
                                    @endif
                                </div>
                                <div class="progress mb-2" style="height: 5px; border-radius: 999px; background: #EEF2F6;">
                                    <div class="progress-bar bg-success kb-card-progress" style="width: {{ $task->progress_percentage }}%;"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small text-muted" style="font-size: 11.5px;">
                                    <span><i class="fas fa-user mr-1"></i>{{ Str::limit(optional(optional($task->assignedEmployee)->user)->name ?? 'Unassigned', 14) }}</span>
                                    <span class="{{ $task->is_overdue ? 'text-danger font-weight-bold' : '' }}">
                                        @if($task->due_date)
                                            <i class="far fa-calendar-alt mr-1"></i>{{ $task->due_date->format('d M') }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@section('_script')
<script>
$(function () {
    let draggedCard = null;
    let originBody = null;

    function refreshCounts() {
        $('.kb-col').each(function () {
            const count = $(this).find('.kb-card').length;
            $(this).find('.kb-col-count').text(count);
        });
    }

    function showToast(msg, isError) {
        const el = $('#kbToast');
        el.removeClass('d-none alert-success alert-danger')
          .addClass(isError ? 'alert-danger' : 'alert-success')
          .text(msg);
        setTimeout(() => el.addClass('d-none'), 3000);
    }

    $(document).on('dragstart', '.kb-card', function (e) {
        draggedCard = this;
        originBody = this.parentElement;
        $(this).addClass('kb-dragging');
        e.originalEvent.dataTransfer.effectAllowed = 'move';
        e.originalEvent.dataTransfer.setData('text/plain', $(this).data('task-id'));
    });

    $(document).on('dragend', '.kb-card', function () {
        $(this).removeClass('kb-dragging');
        $('.kb-col-body').removeClass('kb-drag-over');
    });

    $('.kb-col-body').on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('kb-drag-over');
    }).on('dragleave', function () {
        $(this).removeClass('kb-drag-over');
    }).on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('kb-drag-over');
        if (!draggedCard || this === originBody) return;

        const targetBody = this;
        const newStatus = $(targetBody).data('status');
        const moveUrl = $(draggedCard).data('move-url');
        const card = draggedCard;

        targetBody.appendChild(card);
        refreshCounts();

        fetch(moveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                originBody.appendChild(card);
                refreshCounts();
                showToast(data.message || 'Could not move task.', true);
                return;
            }
            $(card).find('.kb-card-progress').css('width', data.data.progress_percentage + '%');
            showToast('Task status updated.', false);
        })
        .catch(() => {
            originBody.appendChild(card);
            refreshCounts();
            showToast('Network error while updating task.', true);
        });
    });
});
</script>
@endsection

