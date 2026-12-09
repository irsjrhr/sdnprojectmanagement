@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

<div class="row g-3">
    @forelse ($boards as $board)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border shadow-sm rounded-4 bg-white h-100 d-flex flex-column justify-content-between p-3">
                <div>
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary font-monospace fs-8">{{ $board->code }}</span>
                        <span class="badge bg-light text-muted border fs-9">{{ $board->bg_pattern }}</span>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ $board->name }}</h6>
                    <p class="text-muted fs-8 mb-2">{{ $board->description ?: 'Tanpa deskripsi.' }}</p>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        @foreach ($board->links as $link)
                            @if ($link->project)
                                <span class="badge bg-light text-dark border fs-9"><i class="fa-solid fa-folder text-primary me-1"></i>{{ $link->project->title }}</span>
                            @endif
                            @if ($link->task)
                                <span class="badge bg-light text-dark border fs-9"><i class="fa-solid fa-check text-success me-1"></i>{{ $link->task->task_code }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top fs-8 text-muted">
                    <span><i class="fa-regular fa-user me-1"></i>{{ $board->creator->name ?? 'System' }}</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button"
                            class="btn btn-light border btn-open-board-canvas"
                            title="Buka di Kanvas"
                            data-id="{{ $board->id }}"
                            data-name="{{ $board->name }}"
                            data-pattern="{{ $board->bg_pattern }}"
                            data-drawings='@json($board->drawings_json ?? [])'>
                            <i class="fa-solid fa-pen-ruler text-primary"></i>
                        </button>
                        <form action="{{ route('workspace.board.destroy', $board->id) }}" method="POST" class="d-inline form-delete-async" data-confirm="Hapus whiteboard {{ $board->name }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light text-danger border" title="Hapus">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card border rounded-4 p-4 text-center text-muted bg-white">
                Belum ada whiteboard tersimpan di database. Klik <strong>Board Baru</strong> untuk membuat.
            </div>
        </div>
    @endforelse
</div>

@if ($boards instanceof \Illuminate\Pagination\AbstractPaginator && $boards->hasPages())
    <div class="mt-3">
        {{ $boards->links('pagination::bootstrap-5') }}
    </div>
@endif
