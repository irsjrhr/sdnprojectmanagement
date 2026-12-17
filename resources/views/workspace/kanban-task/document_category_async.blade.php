@if (!empty($dbError))
    <div class="alert alert-danger m-3 rounded-3 border-0 fs-7">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

@php
    $isPaginator = $documents instanceof \Illuminate\Pagination\AbstractPaginator;
    $totalItems = $isPaginator ? $documents->total() : $documents->count();
@endphp

<div class="list-group list-group-flush border-0">
    @forelse ($documents as $doc)
        @php
            $content = is_array($doc->content_json) ? $doc->content_json : [];
            $filename = $doc->filename ?: ($content['filename'] ?? ($doc->doc_code . '.pdf'));
            $sizeLabel = $doc->size_label ?: ($content['size_label'] ?? '-');
            $notes = $content['notes'] ?? '';
            $hasFile = !empty($doc->file_path ?: ($content['file_path'] ?? null));
            $revisions = max(1, (int) ($doc->versions_count ?? 1));
            $catUpper = strtoupper($doc->resolveDocTypeSlug());
            $docMode = $doc->resolveContentMode();
        @endphp
        <div class="list-group-item px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2.5">
                <div class="p-2 bg-light border rounded-3 text-primary">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
                <div>
                    <div class="fw-semibold text-dark fs-7">
                        {{ $doc->title }}
                        <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $doc->doc_code }}</span>
                        @if ($docMode !== 'file')
                            <span class="badge bg-info-subtle text-info border border-info-subtle ms-1 fs-9 text-uppercase">{{ $docMode }}</span>
                        @endif
                    </div>
                    <div class="fs-8 text-muted font-monospace">
                        {{ $filename }} &bull; {{ $doc->project->title ?? ($doc->author->name ?? 'Workspace') }} &bull; Updated {{ $doc->updated_at ? $doc->updated_at->format('d M Y') : '-' }} &bull; {{ $sizeLabel }}
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-light text-dark border font-monospace">{{ $doc->latest_version }}</span>
                <a href="{{ route('workspace.documentation.tracking-version', ['doc' => $doc->doc_code]) }}" class="btn btn-xs btn-outline-primary rounded-pill fs-8 px-2.5 py-0.5">
                    {{ $revisions }} Revisions
                </a>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('workspace.documentation.documents.show', $doc->id) }}" class="btn btn-light border text-info" title="Buka & Kelola Dokumen (CMS / File)">
                        <i class="fa-solid fa-book-open"></i>
                    </a>
                    <button type="button"
                        class="btn btn-light border text-secondary btn-open-doc-comments"
                        title="Komentar & Diskusi"
                        data-target-type="document"
                        data-target-id="{{ $doc->id }}"
                        data-title="{{ $doc->doc_code }} — {{ $doc->title }}"
                        data-version="{{ $doc->latest_version }}">
                        <i class="fa-regular fa-comments"></i>
                    </button>
                    <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}" class="btn btn-light border text-primary" title="Unduh Berkas">
                        <i class="fa-solid fa-download"></i>
                    </a>
                    <button type="button"
                        class="btn btn-light border btn-preview-doc"
                        title="Lihat Dokumen"
                        data-code="{{ $doc->doc_code }}"
                        data-title="{{ $doc->title }}"
                        data-filename="{{ $filename }}"
                        data-ext="{{ strtolower((string) pathinfo($filename, PATHINFO_EXTENSION)) ?: 'file' }}"
                        data-size="{{ $sizeLabel }}"
                        data-category="{{ $catUpper }}"
                        data-version="{{ $doc->latest_version }}"
                        data-uploader="{{ $doc->project->title ?? ($doc->author->name ?? 'Workspace') }}"
                        data-notes="{{ $notes }}"
                        data-preview-url="{{ route('workspace.kanban-task.documents.preview', $doc->id) }}"
                        data-download-url="{{ route('workspace.kanban-task.documents.download', $doc->id) }}">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                    @canPermissionInProject('documentation.delete', $doc->project_id)
                        <form action="{{ route('workspace.kanban-task.documents.destroy', $doc->id) }}" method="POST" class="d-inline form-delete-doc-async" data-doc-type="{{ $docType }}" data-confirm="Hapus dokumen {{ $doc->doc_code }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light text-danger border" title="Hapus">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    @endcanPermissionInProject
                </div>
            </div>
        </div>
    @empty
        <div class="list-group-item text-muted fs-8 py-4 px-4 text-center">
            Belum ada dokumen pada kategori ini{{ request('search') ? ' untuk pencarian "' . e(request('search')) . '"' : '' }}.
        </div>
    @endforelse
</div>

@if ($isPaginator && $documents->hasPages())
    <div class="card-footer bg-white border-top py-2.5 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="fs-8 text-muted">
            Menampilkan {{ $documents->firstItem() }}–{{ $documents->lastItem() }} dari {{ $documents->total() }} dokumen
        </span>
        <div>
            {{ $documents->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif

<script>
    if (window.jQuery) {
        $('#docCount_{{ $docType }}').text(@json($totalItems . ' Items'));
    }
</script>
