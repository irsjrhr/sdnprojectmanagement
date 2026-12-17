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
                    @forelse ($items as $prj)
                        <div class="card border rounded-3 shadow-sm bg-white p-3 kanban-draggable-card" draggable="true" data-id="{{ $prj->id }}" data-status="{{ $prj->status }}" style="cursor: grab;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-light text-dark border fs-8">{{ $prj->code }}</span>
                                <span class="badge bg-{{ $prj->priority === 'Urgent' ? 'danger' : ($prj->priority === 'High' ? 'warning' : 'info') }}-subtle text-{{ $prj->priority === 'Urgent' ? 'danger' : ($prj->priority === 'High' ? 'warning' : 'info') }} fs-8">
                                    {{ $prj->priority }}
                                </span>
                            </div>

                            <h6 class="fw-bold text-dark mb-1">
                                <a href="{{ route('workspace.kanban-task', ['project_id' => $prj->id]) }}" class="text-decoration-none text-dark">
                                    {{ $prj->title }}
                                </a>
                            </h6>
                            <p class="text-muted fs-8 mb-2">{{ Str::limit($prj->description ?? '-', 80) }}</p>

                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                                    <span>{{ $prj->done_tasks_count ?? 0 }}/{{ $prj->tasks_count ?? 0 }} Tasks</span>
                                    <span class="fw-bold text-dark">{{ $prj->progress }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-{{ $col['color'] }}" style="width: {{ $prj->progress }}%"></div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between fs-8 text-muted mb-2">
                                <span><i class="fa-regular fa-user me-1"></i>{{ $prj->lead->name ?? '-' }}</span>
                                <span><i class="fa-regular fa-calendar me-1"></i>{{ $prj->due_date?->format('d M Y') ?? '-' }}</span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                <select class="form-select form-select-sm fs-8 select-project-status" data-id="{{ $prj->id }}" style="width: 120px;">
                                    @foreach ($columns as $optKey => $optVal)
                                        <option value="{{ $optKey }}" @selected($prj->status === $optKey)>{{ $optVal['title'] }}</option>
                                    @endforeach
                                </select>
                                <div class="d-flex gap-1">
                                    @if (auth()->user()?->can('workspace.kanban-project.update') && app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class)->canPermissionInProject(auth()->user(), (int) $prj->id, 'setting.manage'))
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light border btn-edit-project"
                                        data-id="{{ $prj->id }}"
                                        data-title="{{ $prj->title }}"
                                        data-progress="{{ $prj->progress }}"
                                        data-category="{{ $prj->category ?? '' }}"
                                        data-domain="{{ $prj->domain ?? '' }}"
                                        data-status="{{ $prj->status }}"
                                        data-priority="{{ $prj->priority }}"
                                        data-lead-id="{{ $prj->lead_user_id ?? '' }}"
                                        data-start-date="{{ $prj->start_date?->format('Y-m-d') ?? '' }}"
                                        data-due-date="{{ $prj->due_date?->format('Y-m-d') ?? '' }}"
                                        data-description="{{ $prj->description ?? '' }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editProjectModal"
                                        title="Edit Project"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    @endif
                                    @can('workspace.kanban-project.delete')
                                    <button type="button"
                                        class="btn btn-sm btn-light text-danger border btn-delete-project-impact"
                                        data-id="{{ $prj->id }}"
                                        data-code="{{ $prj->code }}"
                                        data-title="{{ $prj->title }}"
                                        data-impact-url="{{ route('workspace.kanban-project.delete-impact', $prj) }}"
                                        data-delete-url="{{ route('workspace.kanban-project.destroy', $prj) }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteProjectImpactModal"
                                        title="Hapus Project">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted fs-8 py-4">Belum ada proyek di kolom ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>

@php
    $projAuthSvc = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class);
    $authUser = auth()->user();
    $canAppUpdate = (bool) $authUser?->can('workspace.kanban-project.update');
    $canAppDelete = (bool) $authUser?->can('workspace.kanban-project.delete');

    $projectsPayload = $projects->map(function ($prj) use ($projAuthSvc, $authUser, $canAppUpdate, $canAppDelete) {
        return [
            'id' => $prj->id,
            'code' => $prj->code,
            'title' => $prj->title,
            'category' => $prj->category ?? 'General',
            'domain' => $prj->domain ?? '-',
            'status' => $prj->status,
            'priority' => $prj->priority,
            'progress' => (int) ($prj->progress ?? 0),
            'lead_user_id' => $prj->lead_user_id,
            'lead_name' => $prj->lead->name ?? '-',
            'start_date' => $prj->start_date?->format('Y-m-d'),
            'due_date' => $prj->due_date?->format('Y-m-d'),
            'tasks_count' => (int) ($prj->tasks_count ?? 0),
            'done_tasks_count' => (int) ($prj->done_tasks_count ?? 0),
            'description' => $prj->description ?? '-',
            'url' => route('workspace.kanban-task', ['project_id' => $prj->id]),
            'can_edit' => $canAppUpdate && $projAuthSvc->canPermissionInProject($authUser, (int) $prj->id, 'setting.manage'),
            'can_delete' => $canAppDelete,
            'impact_url' => route('workspace.kanban-project.delete-impact', $prj),
            'delete_url' => route('workspace.kanban-project.destroy', $prj),
        ];
    })->values();
@endphp
<script type="application/json" id="projectsPayloadJson">@json($projectsPayload)</script>
