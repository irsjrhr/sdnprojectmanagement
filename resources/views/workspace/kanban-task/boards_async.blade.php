@if (!empty($dbError))
    <div class="alert alert-danger border-0 rounded-3 fs-8 mb-0 d-flex align-items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>{{ $dbError }}</span>
    </div>
@elseif ($boards instanceof \Illuminate\Pagination\AbstractPaginator ? $boards->isEmpty() : $boards->isEmpty())
    <div class="text-center py-4 border rounded-4 bg-light-subtle">
        <div class="rounded-circle bg-white border d-inline-flex align-items-center justify-content-center mb-2" style="width: 44px; height: 44px;">
            <i class="fa-solid fa-chalkboard text-muted"></i>
        </div>
        <div class="fw-semibold text-dark fs-7">Belum ada board whiteboard pada proyek ini</div>
        <p class="text-muted fs-8 mb-0">Klik <strong>+ New Project Board</strong> untuk membuat papan kolaborasi baru yang terhubung ke proyek ini.</p>
    </div>
@else
    <div class="row g-3">
        @foreach ($boards as $board)
            @php
                $isDark = str_contains((string) $board->bg_pattern, 'dark');
                $notesCount = is_array($board->sticky_notes_json) ? count($board->sticky_notes_json) : 0;
                $linkedTasks = collect($board->links ?? [])->pluck('task')->filter();
            @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100 border rounded-4 shadow-sm bg-white overflow-hidden">
                    <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fs-9">{{ $board->code }}</span>
                                    <span class="badge {{ $isDark ? 'bg-dark text-white' : 'bg-light text-dark border' }} fs-9">
                                        <i class="fa-solid {{ $isDark ? 'fa-moon' : 'fa-sun text-warning' }} me-1"></i>{{ $isDark ? 'Darkboard' : 'Grid White' }}
                                    </span>
                                </div>
                                <span class="fs-9 text-muted">
                                    <i class="fa-regular fa-note-sticky me-1"></i>{{ $notesCount }} Notes
                                </span>
                            </div>

                            <h6 class="fw-bold text-dark mb-1">{{ $board->name }}</h6>
                            @if ($board->description)
                                <p class="text-muted fs-8 mb-2">{{ \Illuminate\Support\Str::limit($board->description, 90) }}</p>
                            @endif

                            @if ($linkedTasks->isNotEmpty())
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach ($linkedTasks->take(2) as $linkedTask)
                                        <span class="badge bg-info-subtle text-info border border-info-subtle fs-9">
                                            <i class="fa-solid fa-link me-1"></i>{{ $linkedTask->task_code }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="border-top pt-2 mt-1 d-flex align-items-center justify-content-between gap-2">
                            <div class="fs-9 text-muted text-truncate">
                                <i class="fa-regular fa-user me-1"></i>{{ $board->creator->name ?? 'System' }}
                                &bull; {{ $board->updated_at ? $board->updated_at->format('d M Y') : '-' }}
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button"
                                   class="btn btn-sm btn-primary rounded-3 fs-9 py-1 px-2.5 fw-semibold btn-open-project-board"
                                   data-id="{{ $board->id }}"
                                   data-code="{{ $board->code }}"
                                   data-name="{{ $board->name }}"
                                   data-bg-pattern="{{ $board->bg_pattern ?: 'bg-grid-dots' }}"
                                   data-drawings='@json($board->drawings_json ?? [])'
                                   title="Buka di Whiteboard ini">
                                    <i class="fa-solid fa-chalkboard me-1"></i> Buka
                                </button>
                                <a href="{{ route('workspace.board', ['board_id' => $board->id]) }}"
                                   class="btn btn-sm btn-light border text-primary rounded-3 fs-9 py-1 px-2"
                                   title="Buka di Full Studio">
                                    <i class="fa-solid fa-up-right-from-square"></i>
                                </a>
                                @canPermissionInProject('board-whiteboard.manage', request()->query('project_id'))
                                    <form action="{{ route('workspace.board.destroy', $board->id) }}" method="POST" class="d-inline form-delete-project-board-async">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger rounded-3 fs-9 py-1 px-2" title="Hapus Board">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                @endcanPermissionInProject
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($boards instanceof \Illuminate\Pagination\AbstractPaginator && $boards->hasPages())
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
            <div class="fs-8 text-muted">
                Menampilkan {{ $boards->firstItem() ?? 0 }} - {{ $boards->lastItem() ?? 0 }} dari {{ $boards->total() }} board
            </div>
            <div>
                {!! $boards->links('pagination::bootstrap-5') !!}
            </div>
        </div>
    @endif
@endif
