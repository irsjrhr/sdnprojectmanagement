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
                    <th class="ps-4">Template &amp; Deskripsi</th>
                    <th>Jenis Dokumen</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="pe-4 text-end">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($templates as $tpl)
                    @php
                        $mappedTypes = ! empty($tpl->doc_types) ? (array) $tpl->doc_types : [(string) $tpl->doc_type];
                        $typeUpper = strtoupper((string) $tpl->doc_type);
                        $typeBadge = match ($tpl->doc_type) {
                            'brd' => 'bg-primary-subtle text-primary border-primary-subtle',
                            'fsd' => 'bg-success-subtle text-success border-success-subtle',
                            'prd' => 'bg-info-subtle text-info border-info-subtle',
                            'erd' => 'bg-warning-subtle text-warning border-warning-subtle',
                            'blueprint' => 'bg-danger-subtle text-danger border-danger-subtle',
                            default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-3 border {{ $typeBadge }}" style="width: 36px; height: 36px;">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">
                                        {{ $tpl->title }}
                                        <span class="badge bg-light text-muted border font-monospace ms-1 fs-9">{{ $tpl->template_code }}</span>
                                        @if ($tpl->is_default)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 fs-9">Default</span>
                                        @endif
                                    </div>
                                    <div class="fs-8 text-muted">{{ Str::limit($tpl->description ?: '-', 95) }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge border {{ $typeBadge }} fs-8">{{ $typeUpper }}</span>
                        </td>
                        <td>
                            @if ($tpl->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle fs-8">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fs-8">Nonaktif</span>
                            @endif
                        </td>
                        <td class="fs-8 text-muted">
                            {{ $tpl->updated_at ? $tpl->updated_at->format('d M Y') : '-' }}
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                <button type="button"
                                    class="btn btn-sm btn-light border text-secondary position-relative btn-open-doc-comments d-inline-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; padding: 0;"
                                    title="Komentar Template"
                                    data-target-type="template"
                                    data-target-id="{{ $tpl->id }}"
                                    data-title="{{ $tpl->template_code }} — {{ $tpl->title }}">
                                    <i class="fa-regular fa-comments"></i>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary doc-comment-count" style="font-size: 0.6rem;" data-comment-target="template:{{ $tpl->id }}">{{ (int) ($tpl->comments_count ?? 0) }}</span>
                                </button>
                                @can('workspace.documentation.templates.manage')
                                    <a href="{{ route('workspace.cms.editor', ['doc_source' => 'templates', 'doc_type' => $tpl->doc_type, 'id' => $tpl->id]) }}" class="btn btn-sm btn-light border text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Editor Konten CMS Template">
                                        <i class="fa-solid fa-file-pen"></i>
                                    </a>
                                    <form action="{{ route('workspace.documentation.document-templates.clone', $tpl->id) }}" method="POST" class="d-inline-flex m-0 form-tpl-action-async">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-info d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Duplikasi Template">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </form>
                                    <button type="button"
                                        class="btn btn-sm btn-light border btn-edit-template d-inline-flex align-items-center justify-content-center"
                                        style="width: 32px; height: 32px; padding: 0;"
                                        title="Edit Metadata"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editTemplateModal"
                                        data-id="{{ $tpl->id }}"
                                        data-doc-type="{{ $tpl->doc_type }}"
                                        data-doc-types="{{ implode(',', $mappedTypes) }}"
                                        data-code="{{ $tpl->template_code }}"
                                        data-title="{{ $tpl->title }}"
                                        data-description="{{ $tpl->description }}"
                                        data-sort-order="{{ $tpl->sort_order }}"
                                        data-is-default="{{ $tpl->is_default ? 1 : 0 }}"
                                        data-is-active="{{ $tpl->is_active ? 1 : 0 }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('workspace.documentation.document-templates.destroy', $tpl->id) }}" method="POST" class="d-inline-flex m-0 form-delete-async" data-confirm="Hapus template {{ $tpl->title }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-wand-magic-sparkles fs-2 mb-2 d-block opacity-50"></i>
                            Belum ada template dokumen tersimpan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($templates instanceof \Illuminate\Pagination\AbstractPaginator && $templates->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="fs-8 text-muted">
                Menampilkan {{ $templates->firstItem() }}–{{ $templates->lastItem() }} dari {{ $templates->total() }} template
            </span>
            <div>
                {{ $templates->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
