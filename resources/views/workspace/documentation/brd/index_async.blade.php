@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4"><i class="fa-regular fa-file-lines text-primary me-1.5 opacity-75"></i> Document &amp; File Name</th>
                    <th><i class="fa-solid fa-folder-tree text-secondary me-1.5 opacity-75"></i> Project</th>
                    <th><i class="fa-solid fa-code-branch text-primary me-1.5 opacity-75"></i> Version</th>
                    <th><i class="fa-regular fa-user text-secondary me-1.5 opacity-75"></i> Author</th>
                    <th><i class="fa-solid fa-hard-drive text-secondary me-1.5 opacity-75"></i> File Size</th>
                    <th><i class="fa-regular fa-clock text-secondary me-1.5 opacity-75"></i> Last Updated</th>
                    <th class="pe-4 text-end"><i class="fa-solid fa-sliders text-secondary me-1.5 opacity-75"></i> Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @php
                    $projAuth = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class);
                    $currentUser = auth()->user();
                    $docPermCache = [];
                @endphp
                @forelse ($documents as $doc)
                    @php
                        $pid = (int) ($doc->project_id ?? 0);
                        if (! isset($docPermCache[$pid])) {
                            $docPermCache[$pid] = [
                                'upload' => $pid > 0 ? $projAuth->canPermissionInProject($currentUser, $pid, 'documentation.upload') : $projAuth->isSuperAdmin($currentUser),
                                'delete' => $pid > 0 ? $projAuth->canPermissionInProject($currentUser, $pid, 'documentation.delete') : $projAuth->isSuperAdmin($currentUser),
                            ];
                        }
                        $canEditDoc = $docPermCache[$pid]['upload'];
                        $canDeleteDoc = $docPermCache[$pid]['delete'];
                    @endphp
                    @php
                        $content = is_array($doc->content_json) ? $doc->content_json : [];
                        $filename = $content['filename'] ?? ($doc->doc_code . '.pdf');
                        $sizeLabel = $content['size_label'] ?? '-';
                        $notes = $content['notes'] ?? '';
                        $revisions = max(1, (int) ($doc->versions_count ?? 1));
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="p-2 bg-primary-subtle text-primary rounded-3">
                                    <i class="fa-solid fa-file-invoice"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">
                                        {{ $doc->title }}
                                        <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $doc->doc_code }}</span>
                                    </div>
                                    <div class="fs-8 text-muted font-monospace">{{ $filename }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border fs-8">{{ $doc->project->title ?? 'Workspace' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace">{{ $doc->latest_version }}</span>
                            <a href="{{ route('workspace.documentation.tracking-version', ['doc' => $doc->doc_code]) }}" class="d-block fs-9 text-primary text-decoration-none mt-0.5">
                                {{ $revisions }} Revisions
                            </a>
                        </td>
                        <td class="fs-8 text-secondary">{{ $doc->author->name ?? 'System' }}</td>
                        <td class="fs-8 font-monospace text-muted">{{ $sizeLabel }}</td>
                        <td class="fs-8 text-muted">{{ $doc->updated_at ? $doc->updated_at->format('d M Y') : '-' }}</td>
                        <td class="pe-4 text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}" class="btn btn-light border text-primary" title="Unduh Berkas">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                                <button type="button" class="btn btn-light border text-secondary" title="Lihat Dokumen">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                                @if ($canEditDoc)
                                    <button type="button"
                                        class="btn btn-light border btn-edit-brd"
                                        title="Edit BRD"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editBrdModal"
                                        data-id="{{ $doc->id }}"
                                        data-project-id="{{ $doc->project_id ?? '' }}"
                                        data-title="{{ $doc->title }}"
                                        data-version="{{ $doc->latest_version }}"
                                        data-status="{{ $doc->status }}"
                                        data-notes="{{ $notes }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endif
                                @if ($canDeleteDoc)
                                    <form action="{{ route('workspace.documentation.brd.destroy', $doc->id) }}" method="POST" class="d-inline form-delete-async" data-confirm="Hapus dokumen {{ $doc->doc_code }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light text-danger border" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa-regular fa-folder-open fs-2 mb-2 d-block opacity-50"></i>
                            Belum ada dokumen BRD tersimpan di database.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($documents instanceof \Illuminate\Pagination\AbstractPaginator && $documents->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="text-muted fs-7">
                Showing <strong>{{ $documents->firstItem() }}–{{ $documents->lastItem() }}</strong> of <strong>{{ $documents->total() }}</strong> BRD Documents
            </span>
            <div>
                {{ $documents->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
