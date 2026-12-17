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
                    $docItems = $documents instanceof \Illuminate\Pagination\AbstractPaginator
                        ? $documents->getCollection()
                        : collect($documents);
                    $groupedByProject = $docItems
                        ->groupBy(fn ($d) => (int) ($d->project_id ?? 0))
                        ->sortBy(fn ($items, $pid) => (int) $pid === 0 ? 1 : 0);
                @endphp
                @forelse ($groupedByProject as $pid => $projectDocs)
                    @php
                        $pid = (int) $pid;
                        $firstDoc = $projectDocs->first();
                        $projCode = $firstDoc?->project?->code ?? 'GLOBAL';
                        $projTitle = $firstDoc?->project?->title ?? 'Workspace Global (Tidak Terikat Project)';
                        $canEditDoc = $pid > 0 ? $projAuth->canPermissionInProject($currentUser, $pid, 'documentation.upload') : $projAuth->isSuperAdmin($currentUser);
                        $canDeleteDoc = $pid > 0 ? $projAuth->canPermissionInProject($currentUser, $pid, 'documentation.delete') : $projAuth->isSuperAdmin($currentUser);
                        $roleInfo = $pid > 0
                            ? $projAuth->getUserProjectRoleInfo($currentUser, $pid)
                            : ['name' => $projAuth->isSuperAdmin($currentUser) ? 'Super Admin' : 'Global', 'badge_class' => 'bg-secondary-subtle text-secondary border'];
                    @endphp
                    <tr style="background-color: #eef2ff; border-top: 2px solid #c7d2fe; border-bottom: 1px solid #c7d2fe;">
                        <td colspan="7" class="ps-4 pe-4 py-2.5" style="background-color: #eef2ff; border-left: 4px solid #4f46e5;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <i class="fa-solid fa-folder-open text-primary"></i>
                                    <span class="badge bg-primary text-white font-monospace fs-9">{{ $projCode }}</span>
                                    <span class="fw-bold text-dark fs-7">{{ $projTitle }}</span>
                                    <span class="badge {{ $roleInfo['badge_class'] }} fs-9">{{ $roleInfo['name'] }}</span>
                                    @if (! $canEditDoc && ! $canDeleteDoc)
                                        <span class="badge bg-secondary-subtle text-secondary border fs-9"><i class="fa-solid fa-lock me-1"></i>Read-Only</span>
                                    @endif
                                </div>
                                <span class="badge bg-white text-primary border border-primary-subtle fw-semibold fs-9">{{ $projectDocs->count() }} BRD</span>
                            </div>
                        </td>
                    </tr>
                    @foreach ($projectDocs as $doc)
                    @php
                        $content = is_array($doc->content_json) ? $doc->content_json : [];
                        $filename = $doc->filename ?: ($content['filename'] ?? ($doc->doc_code . '.pdf'));
                        $sizeLabel = $doc->size_label ?: ($content['size_label'] ?? '-');
                        $notes = $content['notes'] ?? '';
                        $revisions = max(1, (int) ($doc->versions_count ?? 1));
                        $docMode = $doc->resolveContentMode();
                        $cmsB64 = base64_encode($doc->resolveContentBody());
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0 bg-primary-subtle text-primary rounded-3" style="width: 36px; height: 36px;">
                                    <i class="fa-solid fa-file-invoice"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">
                                        {{ $doc->title }}
                                        <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $doc->doc_code }}</span>
                                        @if ($docMode !== 'file')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle ms-1 fs-9 text-uppercase">{{ $docMode }}</span>
                                        @endif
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
                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                <a href="{{ route('workspace.documentation.documents.show', $doc->id) }}" class="btn btn-sm btn-light border text-info d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Buka & Kelola Dokumen (CMS / File)">
                                    <i class="fa-solid fa-book-open"></i>
                                </a>
                                <button type="button"
                                    class="btn btn-sm btn-light border text-secondary position-relative btn-open-doc-comments d-inline-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; padding: 0;"
                                    title="Komentar & Diskusi"
                                    data-target-type="document"
                                    data-target-id="{{ $doc->id }}"
                                    data-title="{{ $doc->doc_code }} — {{ $doc->title }}"
                                    data-version="{{ $doc->latest_version }}">
                                    <i class="fa-regular fa-comments"></i>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary doc-comment-count" style="font-size: 0.6rem;" data-comment-target="document:{{ $doc->id }}">{{ (int) ($doc->comments_count ?? 0) }}</span>
                                </button>
                                <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}" class="btn btn-sm btn-light border text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Unduh Berkas">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                                <button type="button"
                                    class="btn btn-sm btn-light border text-secondary btn-preview-doc d-inline-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; padding: 0;"
                                    title="Lihat Dokumen"
                                    data-code="{{ $doc->doc_code }}"
                                    data-title="{{ $doc->title }}"
                                    data-filename="{{ $filename }}"
                                    data-ext="{{ strtolower((string) pathinfo($filename, PATHINFO_EXTENSION)) ?: 'file' }}"
                                    data-size="{{ $sizeLabel }}"
                                    data-category="BRD"
                                    data-version="{{ $doc->latest_version }}"
                                    data-uploader="{{ $doc->project->title ?? ($doc->author->name ?? 'Workspace') }}"
                                    data-notes="{{ $notes }}"
                                    data-preview-url="{{ route('workspace.kanban-task.documents.preview', $doc->id) }}"
                                    data-download-url="{{ route('workspace.kanban-task.documents.download', $doc->id) }}">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                                @if ($canEditDoc)
                                    <button type="button"
                                        class="btn btn-sm btn-light border btn-edit-brd d-inline-flex align-items-center justify-content-center"
                                        style="width: 32px; height: 32px; padding: 0;"
                                        title="Edit BRD"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editBrdModal"
                                        data-id="{{ $doc->id }}"
                                        data-project-id="{{ $doc->project_id ?? '' }}"
                                        data-title="{{ $doc->title }}"
                                        data-version="{{ $doc->latest_version }}"
                                        data-status="{{ $doc->status }}"
                                        data-notes="{{ $notes }}"
                                        data-content-mode="{{ $docMode }}"
                                        data-cms-b64="{{ $cmsB64 }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endif
                                @if ($canDeleteDoc)
                                    <form action="{{ route('workspace.documentation.brd.destroy', $doc->id) }}" method="POST" class="d-inline-flex m-0 form-delete-async" data-confirm="Hapus dokumen {{ $doc->doc_code }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light text-danger border d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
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
