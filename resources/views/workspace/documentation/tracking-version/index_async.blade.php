@if (!empty($dbError))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm d-flex align-items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>{{ $dbError }}</span>
    </div>
@elseif ($viewMode === 'tree')
    @if ($versions->isEmpty())
        <div class="card shadow-sm border rounded-4 bg-white p-5 text-center">
            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 56px; height: 56px;">
                <i class="fa-solid fa-timeline fs-4 text-muted"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">Belum ada riwayat revisi ditemukan</h6>
            <p class="text-muted fs-8 mb-0">Coba ubah filter atau rilis versi baru untuk dokumen proyek.</p>
        </div>
    @else
        <div class="card shadow-sm border rounded-4 bg-white p-4">
            <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                <div>
                    <h2 class="h5 fw-bold mb-1 text-dark">Chronological Revision Tree</h2>
                    <span class="text-muted fs-8">Unified timeline across all technical specs, ERDs, and architecture blueprints</span>
                </div>
                <span class="badge bg-light text-muted border fs-8">{{ $versions->total() }} Revisions</span>
            </div>

            <div class="timeline-version-tree" id="timelineTreeContainer">
                @foreach ($versions as $ver)
                    @php
                        $doc = $ver->document;
                        $docTypeSlug = $doc ? $doc->resolveDocTypeSlug() : 'doc';
                        $docType = strtoupper($docTypeSlug ?: 'DOC');
                        $isLatest = $doc && $doc->latest_version === $ver->version;
                        $pillClass = match ($docTypeSlug) {
                            'brd' => 'bg-danger-subtle text-danger',
                            'fsd' => 'bg-primary-subtle text-primary',
                            'prd' => 'bg-info-subtle text-info',
                            'erd' => 'bg-success-subtle text-success',
                            'blueprint' => 'bg-warning-subtle text-warning',
                            default => 'bg-secondary-subtle text-secondary',
                        };
                        $releasedDate = $ver->released_at ?? $ver->created_at;
                        $dateLabel = $releasedDate ? \Carbon\Carbon::parse($releasedDate)->format('d M Y, H:i') : '-';
                    @endphp
                    <div class="timeline-version-node {{ $isLatest ? 'node-latest' : '' }}">
                        <div class="card border rounded-4 p-3 bg-white shadow-sm">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="doc-type-pill {{ $pillClass }}">{{ $docType }}</span>
                                    <span class="badge bg-dark font-mono fs-8">{{ $ver->version }}</span>
                                    @if ($isLatest)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fs-9">Latest Active</span>
                                    @endif
                                    <span class="fw-bold text-dark fs-7">{{ $doc->title ?? 'Dokumen' }}</span>
                                    @if ($doc?->doc_code)
                                        <span class="badge bg-light text-muted border font-monospace fs-9">{{ $doc->doc_code }}</span>
                                    @endif
                                </div>
                                <span class="text-muted fs-8"><i class="fa-regular fa-clock me-1"></i>{{ $dateLabel }}</span>
                            </div>

                            <div class="changelog-box mb-2">
                                <p class="fs-8 text-dark mb-0 font-mono" style="white-space: pre-line;">{{ $ver->changelog ?: 'Pembaruan versi dokumen.' }}</p>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                                <div class="d-flex align-items-center gap-3 fs-8 text-muted">
                                    <span><i class="fa-regular fa-folder me-1"></i>{{ $doc?->project?->title ?? 'Workspace Global (Tidak Terikat Project)' }}</span>
                                    <span><i class="fa-regular fa-user me-1"></i>{{ $ver->releaser->name ?? 'System' }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button"
                                        class="btn btn-sm btn-light border fs-8 rounded-3 btn-view-version-detail"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVersionDetails"
                                        data-version="{{ $ver->version }}"
                                        data-latest="{{ $isLatest ? '1' : '0' }}"
                                        data-date="{{ $dateLabel }}"
                                        data-title="{{ $doc->title ?? 'Dokumen' }}"
                                        data-code="{{ $doc->doc_code ?? '-' }}"
                                        data-project="{{ $doc?->project?->title ?? 'Workspace Global (Tidak Terikat Project)' }}"
                                        data-changelog="{{ $ver->changelog ?: 'Pembaruan versi dokumen.' }}"
                                        data-author="{{ $ver->releaser->name ?? 'System' }}"
                                        data-download="{{ $doc ? route('workspace.kanban-task.documents.download', $doc->id) : '' }}">
                                        <i class="fa-regular fa-eye me-1 text-primary"></i> View Details
                                    </button>
                                    @if ($doc)
                                        <button type="button"
                                            class="btn btn-sm btn-light border text-secondary fs-8 rounded-3 btn-open-doc-comments"
                                            data-target-type="document"
                                            data-target-id="{{ $doc->id }}"
                                            data-title="{{ $doc->doc_code }} — {{ $doc->title }}"
                                            data-version="{{ $ver->version }}">
                                            <i class="fa-regular fa-comments me-1"></i> Comments
                                            <span class="badge bg-primary ms-1 doc-comment-count" data-comment-target="document:{{ $doc->id }}">{{ (int) ($doc->comments_count ?? 0) }}</span>
                                        </button>
                                        <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}"
                                           class="btn btn-sm btn-outline-primary fs-8 rounded-3">
                                            <i class="fa-solid fa-download me-1"></i> Download
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($versions->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top mt-2">
                    <div class="fs-8 text-muted">
                        Menampilkan {{ $versions->firstItem() ?? 0 }} - {{ $versions->lastItem() ?? 0 }} dari {{ $versions->total() }} revisi
                    </div>
                    <div>
                        {!! $versions->links('pagination::bootstrap-5') !!}
                    </div>
                </div>
            @endif
        </div>
    @endif
@else
    @if ($matrixDocs->isEmpty())
        <div class="card shadow-sm border rounded-4 bg-white p-5 text-center">
            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 56px; height: 56px;">
                <i class="fa-solid fa-code-compare fs-4 text-muted"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">Belum ada dokumen terlacak ditemukan</h6>
            <p class="text-muted fs-8 mb-0">Coba ubah filter kategori, proyek, atau kata kunci pencarian.</p>
        </div>
    @else
        <div class="d-flex flex-column gap-4" id="docCardsContainer">
            @php
                $projAuth = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class);
                $currentUser = auth()->user();
                $groupedMatrix = $matrixDocs->getCollection()
                    ->groupBy(fn ($d) => (int) ($d->project_id ?? 0))
                    ->sortBy(fn ($items, $pid) => (int) $pid === 0 ? 1 : 0);
            @endphp
            @foreach ($groupedMatrix as $pid => $projectDocs)
                @php
                    $pid = (int) $pid;
                    $firstDoc = $projectDocs->first();
                    $projCode = $firstDoc?->project?->code ?? 'GLOBAL';
                    $projTitle = $firstDoc?->project?->title ?? 'Workspace Global (Tidak Terikat Project)';
                    $canBumpDoc = $pid > 0 ? $projAuth->canPermissionInProject($currentUser, $pid, 'documentation.upload') : $projAuth->isSuperAdmin($currentUser);
                    $roleInfo = $pid > 0
                        ? $projAuth->getUserProjectRoleInfo($currentUser, $pid)
                        : ['name' => $projAuth->isSuperAdmin($currentUser) ? 'Super Admin' : 'Global', 'badge_class' => 'bg-secondary-subtle text-secondary border'];
                @endphp
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2.5 rounded-3" style="background-color: #eef2ff; border: 1px solid #c7d2fe; border-left: 4px solid #4f46e5;">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <i class="fa-solid fa-folder-open text-primary"></i>
                            <span class="badge bg-primary text-white font-monospace fs-9">{{ $projCode }}</span>
                            <span class="fw-bold text-dark fs-7">{{ $projTitle }}</span>
                            <span class="badge {{ $roleInfo['badge_class'] }} fs-9">{{ $roleInfo['name'] }}</span>
                            @if (! $canBumpDoc)
                                <span class="badge bg-secondary-subtle text-secondary border fs-9"><i class="fa-solid fa-lock me-1"></i>Read-Only</span>
                            @endif
                        </div>
                        <span class="badge bg-white text-primary border border-primary-subtle fw-semibold fs-9">{{ $projectDocs->count() }} Dokumen</span>
                    </div>
                    @foreach ($projectDocs as $doc)
                @php
                    $docTypeSlug = $doc->resolveDocTypeSlug();
                    $docType = strtoupper($docTypeSlug);
                    $pillClass = match ($docTypeSlug) {
                        'brd' => 'bg-danger-subtle text-danger',
                        'fsd' => 'bg-primary-subtle text-primary',
                        'prd' => 'bg-info-subtle text-info',
                        'erd' => 'bg-success-subtle text-success',
                        'blueprint' => 'bg-warning-subtle text-warning',
                        default => 'bg-secondary-subtle text-secondary',
                    };
                    $meta = is_array($doc->content_json) ? $doc->content_json : [];
                    $filename = $meta['filename'] ?? ($doc->doc_code . '.pdf');
                    $revisions = $doc->versions ?? collect();
                    $latestVer = $revisions->first();
                @endphp
                <div class="card card-doc-track rounded-4 bg-white shadow-sm overflow-hidden">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="doc-type-pill {{ $pillClass }}">{{ $docType }}</span>
                                    <span class="badge bg-light text-muted border font-mono fs-8">{{ $doc->doc_code }}</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle font-mono fs-8">{{ $doc->latest_version }}</span>
                                    <span class="badge bg-light text-dark border fs-8">{{ $doc->project->title ?? 'Workspace Global (Tidak Terikat Project)' }}</span>
                                </div>
                                <h5 class="fw-bold text-dark mb-1">{{ $doc->title }}</h5>
                                <div class="fs-8 text-muted d-flex flex-wrap align-items-center gap-3">
                                    <span><i class="fa-regular fa-file me-1"></i><span class="font-mono">{{ $filename }}</span></span>
                                    <span><i class="fa-regular fa-user me-1"></i>{{ $doc->author->name ?? 'System' }}</span>
                                    <span><i class="fa-solid fa-code-commit me-1"></i>{{ $revisions->count() }} Revisions</span>
                                    <span><i class="fa-regular fa-clock me-1"></i>Updated {{ $doc->updated_at ? $doc->updated_at->format('d M Y') : '-' }}</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                @if ($canBumpDoc)
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-3 fs-8 fw-semibold btn-quick-bump"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalNewVersion"
                                        data-doc-id="{{ $doc->id }}">
                                        <i class="fa-solid fa-code-branch me-1"></i> Bump Version
                                    </button>
                                @endif
                                <button type="button"
                                    class="btn btn-sm btn-light border text-secondary rounded-3 fs-8 fw-semibold btn-open-doc-comments"
                                    data-target-type="document"
                                    data-target-id="{{ $doc->id }}"
                                    data-title="{{ $doc->doc_code }} — {{ $doc->title }}"
                                    data-version="{{ $doc->latest_version }}"
                                    title="Komentar & Diskusi">
                                    <i class="fa-regular fa-comments me-1"></i> Comments
                                    <span class="badge bg-primary ms-1 doc-comment-count" data-comment-target="document:{{ $doc->id }}">{{ (int) ($doc->comments_count ?? 0) }}</span>
                                </button>
                                <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}"
                                   class="btn btn-sm btn-light border text-primary rounded-3 fs-8 fw-semibold"
                                   title="Unduh Dokumen">
                                    <i class="fa-solid fa-download me-1"></i> Download
                                </a>
                            </div>
                        </div>

                        @if ($revisions->isNotEmpty())
                            <div class="border-top pt-3">
                                <div class="fs-8 fw-bold text-uppercase text-muted mb-2">
                                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Revision History
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0 fs-8">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="ps-3 py-2 text-muted fw-semibold">Version</th>
                                                <th class="py-2 text-muted fw-semibold">Changelog / Release Notes</th>
                                                <th class="py-2 text-muted fw-semibold">Released By</th>
                                                <th class="py-2 text-muted fw-semibold">Date</th>
                                                <th class="pe-3 py-2 text-end text-muted fw-semibold">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($revisions->take(5) as $rev)
                                                @php
                                                    $isLatest = $doc->latest_version === $rev->version;
                                                    $revDate = $rev->released_at ?? $rev->created_at;
                                                    $revDateLabel = $revDate ? \Carbon\Carbon::parse($revDate)->format('d M Y, H:i') : '-';
                                                @endphp
                                                <tr>
                                                    <td class="ps-3 py-2">
                                                        <span class="badge {{ $isLatest ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-dark border' }} font-mono">
                                                            {{ $rev->version }}
                                                        </span>
                                                        @if ($isLatest)
                                                            <span class="badge bg-dark fs-9 ms-1">Current</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-2 text-dark">{{ \Illuminate\Support\Str::limit($rev->changelog ?: 'Pembaruan versi dokumen.', 110) }}</td>
                                                    <td class="py-2 text-secondary">{{ $rev->releaser->name ?? 'System' }}</td>
                                                    <td class="py-2 text-muted">{{ $revDateLabel }}</td>
                                                    <td class="pe-3 py-2 text-end">
                                                        <button type="button"
                                                            class="btn btn-sm btn-light border fs-9 py-0 px-2 btn-view-version-detail"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalVersionDetails"
                                                            data-version="{{ $rev->version }}"
                                                            data-latest="{{ $isLatest ? '1' : '0' }}"
                                                            data-date="{{ $revDateLabel }}"
                                                            data-title="{{ $doc->title }}"
                                                            data-code="{{ $doc->doc_code }}"
                                                            data-project="{{ $doc->project->title ?? 'Workspace Global (Tidak Terikat Project)' }}"
                                                            data-changelog="{{ $rev->changelog ?: 'Pembaruan versi dokumen.' }}"
                                                            data-author="{{ $rev->releaser->name ?? 'System' }}"
                                                            data-download="{{ route('workspace.kanban-task.documents.download', $doc->id) }}">
                                                            <i class="fa-regular fa-eye text-primary me-1"></i> Details
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="border-top pt-3 fs-8 text-muted">
                                <i class="fa-regular fa-circle-info me-1"></i> Belum ada riwayat revisi tercatat untuk dokumen ini.
                            </div>
                        @endif
                    </div>
                </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        @if ($matrixDocs->hasPages())
            <div class="card border-0 shadow-sm rounded-4 bg-white mt-3">
                <div class="card-body px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="fs-8 text-muted">
                        Menampilkan {{ $matrixDocs->firstItem() ?? 0 }} - {{ $matrixDocs->lastItem() ?? 0 }} dari {{ $matrixDocs->total() }} dokumen
                    </div>
                    <div>
                        {!! $matrixDocs->links('pagination::bootstrap-5') !!}
                    </div>
                </div>
            </div>
        @endif
    @endif
@endif
