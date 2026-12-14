@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

@php
    $columns = [
        'todo' => ['title' => 'To Do', 'color' => 'secondary'],
        'in-progress' => ['title' => 'In Progress', 'color' => 'primary'],
        'review' => ['title' => 'Review', 'color' => 'warning'],
        'completed' => ['title' => 'Completed', 'color' => 'success'],
    ];
@endphp

<div class="d-flex flex-nowrap gap-3 pb-3" style="width: 100%; overflow-x: auto;">
    @foreach ($columns as $key => $col)
        @php $items = $grouped[$key] ?? collect(); @endphp
        <div style="min-width: 340px; flex: 1 0 340px;">
            <div class="card border rounded-4 shadow-sm bg-light-subtle h-100">
                <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                    <span class="fw-bold fs-7 text-{{ $col['color'] }}">
                        <i class="fa-solid fa-circle fs-8 me-1"></i> {{ $col['title'] }}
                    </span>
                    <span class="badge bg-{{ $col['color'] }}-subtle text-{{ $col['color'] }}">{{ $items->count() }}</span>
                </div>
                <div class="card-body p-3 d-flex flex-column gap-3 kanban-dropzone" data-status="{{ $key }}" style="min-height: 240px; transition: background-color 0.15s ease;">
                    @forelse ($items as $task)
                        @php
                            $pid = (int) ($task->project_id ?? 0);
                            $canMoveTask = auth()->user()?->canPermissionInProject($pid, 'kanban-board.move_status') ?? false;
                            $canUpdateTask = auth()->user()?->canPermissionInProject($pid, 'kanban-board.update') ?? false;
                            $canDeleteTask = auth()->user()?->canPermissionInProject($pid, 'kanban-board.delete') ?? false;
                        @endphp
                        <div class="card border rounded-3 shadow-sm bg-white p-3 {{ $canMoveTask ? 'kanban-draggable-card' : '' }}" draggable="{{ $canMoveTask ? 'true' : 'false' }}" data-id="{{ $task->id }}" data-status="{{ $task->status }}" style="cursor: {{ $canMoveTask ? 'grab' : 'default' }};">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-light text-dark border fs-8">{{ $task->task_code }}</span>
                                <span class="badge bg-{{ $task->priority === 'Urgent' ? 'danger' : ($task->priority === 'High' ? 'warning' : 'info') }}-subtle text-{{ $task->priority === 'Urgent' ? 'danger' : ($task->priority === 'High' ? 'warning' : 'info') }} fs-8">
                                    {{ $task->priority }}
                                </span>
                            </div>

                            <h6 class="fw-bold text-dark mb-1">{{ $task->title }}</h6>
                            <div class="text-primary fs-8 fw-semibold mb-1">{{ $task->project->title ?? '-' }}</div>
                            <p class="text-muted fs-8 mb-2">{{ Str::limit($task->description ?? '-', 75) }}</p>

                            @php
                                $cardSubtasks = is_array($task->subtasks_json) ? $task->subtasks_json : [];
                                $cardSubDone = count(array_filter($cardSubtasks, fn ($s) => ! empty($s['done'])));
                            @endphp
                            <div class="d-flex align-items-center justify-content-between fs-8 text-muted mb-2">
                                <span><i class="fa-regular fa-user me-1"></i>{{ $task->assignee->name ?? '-' }}</span>
                                <span>
                                    @if (count($cardSubtasks) > 0)
                                        <i class="fa-regular fa-square-check text-primary me-1"></i>{{ $cardSubDone }}/{{ count($cardSubtasks) }} &bull;
                                    @endif
                                    <i class="fa-regular fa-clock me-1"></i>{{ $task->estimate_hours }}h &bull; {{ $task->due_date?->format('d M') ?? '-' }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                <select class="form-select form-select-sm fs-8 select-task-status" data-id="{{ $task->id }}" style="width: 120px;" @disabled(! $canMoveTask)>
                                    @foreach ($columns as $optKey => $optVal)
                                        <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optVal['title'] }}</option>
                                    @endforeach
                                </select>
                                <div class="d-flex gap-1">
                                    @if ($canUpdateTask)
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-light border btn-edit-task"
                                            data-id="{{ $task->id }}"
                                            data-project-id="{{ $task->project_id }}"
                                            data-title="{{ $task->title }}"
                                            data-progress="{{ $task->progress }}"
                                            data-status="{{ $task->status }}"
                                            data-priority="{{ $task->priority }}"
                                            data-assignee-id="{{ $task->assignee_id ?? '' }}"
                                            data-estimate="{{ $task->estimate_hours }}"
                                            data-start-date="{{ $task->start_date?->format('Y-m-d') ?? '' }}"
                                            data-due-date="{{ $task->due_date?->format('Y-m-d') ?? '' }}"
                                            data-tags="{{ $task->tags ?? '' }}"
                                            data-subtasks='@json($cardSubtasks)'
                                            data-description="{{ $task->description ?? '' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editTaskModal"
                                            title="Edit Task"
                                        >
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endif
                                    @if ($canDeleteTask)
                                        <form method="POST" action="{{ route('workspace.kanban-task.destroy', $task) }}" class="d-inline form-delete-async" data-confirm="Hapus task {{ $task->title }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light text-danger border" title="Hapus Task">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted fs-8 py-4">Belum ada task di kolom ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>

@php
    $tasksJsonData = $tasks->map(function ($t) {
        return [
            'id' => $t->id,
            'project_id' => $t->project_id,
            'task_code' => $t->task_code,
            'title' => $t->title,
            'description' => $t->description ?? '',
            'status' => $t->status,
            'priority' => $t->priority,
            'assignee_id' => $t->assignee_id,
            'assignee_name' => $t->assignee->name ?? '-',
            'estimate_hours' => $t->estimate_hours,
            'progress' => $t->progress,
            'tags' => $t->tags ?? '',
            'subtasks' => is_array($t->subtasks_json) ? $t->subtasks_json : [],
            'start_date' => $t->start_date
                ? $t->start_date->format('Y-m-d')
                : ($t->due_date
                    ? $t->due_date->copy()->subDays(max(1, (int) ceil(((float) $t->estimate_hours) / 8)) - 1)->format('Y-m-d')
                    : $t->created_at?->format('Y-m-d')),
            'due_date' => $t->due_date?->format('Y-m-d'),
        ];
    })->values();
@endphp

<script type="application/json" id="kanbanTasksJson">@json($tasksJsonData)</script>
