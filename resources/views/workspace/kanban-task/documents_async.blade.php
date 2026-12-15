@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

@php
    $catMap = [
        'brd' => ['bg-primary-subtle text-primary border-primary-subtle', 'BRD'],
        'fsd' => ['bg-success-subtle text-success border-success-subtle', 'FSD'],
        'prd' => ['bg-info-subtle text-info border-info-subtle', 'PRD'],
        'erd' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'ERD'],
        'blueprint' => ['bg-danger-subtle text-danger border-danger-subtle', 'Blueprint'],
        'assets' => ['bg-secondary-subtle text-dark border-secondary-subtle', 'Assets'],
        'other' => ['bg-light text-muted border', 'Other'],
    ];

    $specBoxes = [
        'brd' => [
            'title' => 'Business Requirements Document (BRD)',
            'desc' => 'Kebutuhan bisnis, scope baseline, dan kepatuhan enterprise',
            'icon' => 'fa-file-invoice',
            'iconClass' => 'bg-primary-subtle text-primary',
            'btnClass' => 'btn-outline-primary',
            'btnLabel' => 'Buka Master BRD',
            'route' => route('workspace.documentation.brd'),
        ],
        'fsd' => [
            'title' => 'Functional Specification Document (FSD)',
            'desc' => 'Spesifikasi logika teknis, arsitektur event, dan state machine',
            'icon' => 'fa-file-code',
            'iconClass' => 'bg-success-subtle text-success',
            'btnClass' => 'btn-outline-success',
            'btnLabel' => 'Buka Master FSD',
            'route' => route('workspace.documentation.fsd'),
        ],
        'prd' => [
            'title' => 'Product Requirements Document (PRD)',
            'desc' => 'Fitur produk, user journey, acceptance criteria, dan roadmap',
            'icon' => 'fa-rectangle-list',
            'iconClass' => 'bg-info-subtle text-info',
            'btnClass' => 'btn-outline-info',
            'btnLabel' => 'Buka Master PRD',
            'route' => route('workspace.documentation.prd'),
        ],
        'erd' => [
            'title' => 'Entity Relationship Diagram (ERD)',
            'desc' => 'Struktur relasi tabel database, foreign keys, dan indeks skema',
            'icon' => 'fa-diagram-project',
            'iconClass' => 'bg-warning-subtle text-warning',
            'btnClass' => 'btn-outline-warning',
            'btnLabel' => 'Buka Master ERD',
            'route' => route('workspace.documentation.erd'),
        ],
        'blueprint' => [
            'title' => 'Architecture & System Blueprints',
            'desc' => 'Diagram infrastruktur cloud, CI/CD pipeline, dan topologi jaringan',
            'icon' => 'fa-cubes-stacked',
            'iconClass' => 'bg-danger-subtle text-danger',
            'btnClass' => 'btn-outline-danger',
            'btnLabel' => 'Buka Master Blueprints',
            'route' => route('workspace.documentation.blueprints'),
        ],
    ];
@endphp

<!-- Master Documentation Files Repository Table -->
<div class="card shadow-sm border rounded-4 bg-white overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4 py-3" style="min-width: 280px;">Nama Berkas &amp; Judul Dokumen</th>
                    <th class="py-3" style="width: 140px;">Kategori</th>
                    <th class="py-3" style="width: 110px;">Versi</th>
                    <th class="py-3" style="width: 180px;">Uploader &amp; Tanggal</th>
                    <th class="py-3" style="width: 100px;">Ukuran</th>
                    <th class="pe-4 py-3 text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($documents as $doc)
                    @php
                        $content = is_array($doc->content_json) ? $doc->content_json : [];
                        $typeKey = strtolower((string) $doc->doc_type);
                        $cb = $catMap[$typeKey] ?? $catMap['other'];
                        $filename = $content['filename'] ?? ($doc->doc_code . '.pdf');
                        $sizeLabel = $content['size_label'] ?? '-';
                        $notes = $content['notes'] ?? '';
                        $hasFile = !empty($content['file_path']);
                        $revisions = max(1, (int) ($doc->versions_count ?? 1));
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="p-2 bg-light border rounded-3 text-primary"><i class="fa-solid fa-file-lines"></i></div>
                                <div>
                                    <div class="fw-bold text-dark">
                                        {{ $doc->title }}
                                        <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $doc->doc_code }}</span>
                                    </div>
                                    <div class="fs-8 text-muted font-monospace">{{ $filename }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge {{ $cb[0] }} border fs-8">{{ $cb[1] }}</span></td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace">{{ $doc->latest_version }}</span>
                            <a href="{{ route('workspace.documentation.tracking-version', ['doc' => $doc->doc_code]) }}" class="d-block fs-9 text-primary text-decoration-none mt-0.5">
                                {{ $revisions }} Revisions
                            </a>
                        </td>
                        <td class="fs-8 text-muted">
                            <strong class="text-dark d-block">{{ $doc->project->title ?? ($doc->author->name ?? 'Workspace') }}</strong>
                            Updated {{ $doc->updated_at ? $doc->updated_at->format('d M Y') : '-' }}
                        </td>
                        <td class="fs-8 font-monospace text-muted">{{ $sizeLabel }}</td>
                        <td class="pe-4 text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button"
                                    class="btn btn-light border text-secondary btn-open-doc-comments"
                                    title="Komentar & Diskusi"
                                    data-target-type="document"
                                    data-target-id="{{ $doc->id }}"
                                    data-title="{{ $doc->doc_code }} — {{ $doc->title }}"
                                    data-version="{{ $doc->latest_version }}">
                                    <i class="fa-regular fa-comments"></i>
                                </button>
                                @if ($hasFile)
                                    <a href="{{ route('workspace.kanban-task.documents.download', $doc->id) }}" class="btn btn-light border text-primary" title="Unduh Berkas">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                @endif
                                <button type="button"
                                    class="btn btn-light border btn-preview-doc"
                                    title="Detail Dokumen"
                                    data-code="{{ $doc->doc_code }}"
                                    data-title="{{ $doc->title }}"
                                    data-filename="{{ $filename }}"
                                    data-size="{{ $sizeLabel }}"
                                    data-category="{{ $cb[1] }}"
                                    data-version="{{ $doc->latest_version }}"
                                    data-uploader="{{ $doc->project->title ?? ($doc->author->name ?? 'Workspace') }}"
                                    data-notes="{{ $notes }}">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                                <form action="{{ route('workspace.kanban-task.documents.destroy', $doc->id) }}" method="POST" class="d-inline form-delete-doc-async" data-confirm="Hapus dokumen {{ $doc->doc_code }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light text-danger border" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            Belum ada dokumen tersimpan di database untuk proyek/filter ini. Silakan unggah berkas di atas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Master Spec Boxes (BRD, FSD, PRD, ERD, Blueprints) -->
<div class="d-flex flex-column gap-4">
    @foreach ($specBoxes as $key => $box)
        @php $items = $grouped[$key] ?? collect(); @endphp
        <div class="card shadow-sm border rounded-4 bg-white overflow-hidden" id="doc-{{ $key }}">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2.5 {{ $box['iconClass'] }} rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                        <i class="fa-solid {{ $box['icon'] }} fs-5"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fs-6 fw-bold text-dark">{{ $box['title'] }}</h5>
                        <span class="fs-8 text-muted">{{ $box['desc'] }}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-muted border font-monospace fs-8">{{ $items->count() }} Items</span>
                    <a href="{{ $box['route'] }}" class="btn btn-sm {{ $box['btnClass'] }} rounded-3 fs-8 fw-semibold">
                        {{ $box['btnLabel'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
            <div class="list-group list-group-flush border-0">
                @forelse ($items as $item)
                    @php
                        $ic = is_array($item->content_json) ? $item->content_json : [];
                        $itemRevs = max(1, (int) ($item->versions_count ?? 1));
                    @endphp
                    <div class="list-group-item px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="fw-semibold text-dark fs-7">
                                {{ $item->title }}
                                <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $item->doc_code }}</span>
                            </div>
                            <div class="fs-8 text-muted font-monospace">
                                {{ $ic['filename'] ?? ($item->doc_code . '.pdf') }} &bull; {{ $item->project->title ?? 'Workspace' }} &bull; Updated {{ $item->updated_at ? $item->updated_at->format('d M Y') : '-' }}
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border font-monospace">{{ $item->latest_version }}</span>
                            <a href="{{ route('workspace.documentation.tracking-version', ['doc' => $item->doc_code]) }}" class="btn btn-xs btn-outline-primary rounded-pill fs-8 px-2.5 py-0.5">
                                {{ $itemRevs }} Revisions
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted fs-8 py-3 px-4">Belum ada dokumen pada kategori ini.</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>

<script>
    if (window.jQuery) {
        $('#taskDocTotalCountBadge').text(@json($documents->count() . ' Total Files'));
    }
</script>
