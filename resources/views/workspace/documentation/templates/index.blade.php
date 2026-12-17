@extends('layouts.app')

@php
    $pageTitle = 'Document Templates - Documentation - Syncboard';
    $currentPage = 'document-templates';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white" style="background: linear-gradient(135deg, #10b981, #059669);">
            <i class="fa-solid fa-wand-magic-sparkles fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Document Templates</h1>
            <span class="text-muted fs-7">Kelola template standar CMS untuk BRD, PRD, FSD, ERD, dan Blueprints</span>
        </div>
    </div>

    <div class="project-actions-area d-flex align-items-center gap-2">
        @can('workspace.documentation.templates.manage')
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm fs-7" data-bs-toggle="modal" data-bs-target="#addTemplateModal">
                <i class="fa-solid fa-plus"></i> Buat Template
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div class="card shadow-sm border rounded-4 p-3 bg-white mb-4">
        <form id="templateFilterForm" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="tplSearchInput" class="form-control border-start-0 fs-7" placeholder="Cari kode, judul, atau deskripsi template...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select id="tplDocTypeFilter" class="form-select form-select-sm fs-7">
                    <option value="">Semua Jenis Dokumen</option>
                    @foreach ($docTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select id="tplStatusFilter" class="form-select form-select-sm fs-7">
                    <option value="">Semua Status</option>
                    <option value="active">Active Only</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex align-items-center justify-content-end gap-1.5">
                <select id="tplPerPage" class="form-select form-select-sm fs-7" style="width: 95px;">
                    <option value="10" selected>10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold px-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                </button>
                <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetTplFilter" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </form>
    </div>

    <div id="asyncTemplateContainer"></div>
</div>

<!-- Create Template Modal (Metadata Only) -->
<div class="modal fade" id="addTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Buat Template Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addTemplateForm" action="{{ route('workspace.documentation.document-templates.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                            <div class="dropdown doc-type-multiselect" data-target="add">
                                <button type="button"
                                    class="form-select fs-7 text-start text-truncate doc-type-dropdown-btn"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                    aria-expanded="false">
                                    Pilih Jenis Dokumen...
                                </button>
                                <div class="dropdown-menu w-100 p-2 shadow-sm border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                    @foreach ($docTypes as $key => $label)
                                        <label class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-1.5 px-2 fs-7 cursor-pointer">
                                            <input class="form-check-input m-0 flex-shrink-0 doc-type-cb"
                                                type="checkbox"
                                                name="doc_types[]"
                                                value="{{ $key }}"
                                                data-label="{{ strtoupper($key) }}"
                                                {{ $loop->first ? 'checked' : '' }}>
                                            <span class="text-truncate">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Kode Template <span class="text-muted fs-8">(Opsional)</span></label>
                            <input type="text" name="template_code" class="form-control fs-7 font-monospace" placeholder="Auto (mis. TPL-BRD-02)">
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Judul Template <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control fs-7" placeholder="mis. BRD Fast-Track Change Request" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Deskripsi Singkat</label>
                        <textarea name="description" class="form-control fs-7" rows="2" placeholder="Kapan template ini digunakan..."></textarea>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Urutan</label>
                            <input type="number" name="sort_order" class="form-control fs-7" value="0" min="0">
                        </div>
                        <div class="col-md-8 pt-3 d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addTplDefault">
                                <label class="form-check-label fs-7 fw-semibold" for="addTplDefault">Jadikan Default</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addTplActive" checked>
                                <label class="form-check-label fs-7 fw-semibold" for="addTplActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan Template</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Template Metadata Modal -->
<div class="modal fade" id="editTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Edit Metadata Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTemplateForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                            <div class="dropdown doc-type-multiselect" data-target="edit" id="editTplDocTypesDropdown">
                                <button type="button"
                                    class="form-select fs-7 text-start text-truncate doc-type-dropdown-btn"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                    aria-expanded="false">
                                    Pilih Jenis Dokumen...
                                </button>
                                <div class="dropdown-menu w-100 p-2 shadow-sm border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                    @foreach ($docTypes as $key => $label)
                                        <label class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-1.5 px-2 fs-7 cursor-pointer">
                                            <input class="form-check-input m-0 flex-shrink-0 doc-type-cb"
                                                type="checkbox"
                                                name="doc_types[]"
                                                value="{{ $key }}"
                                                data-label="{{ strtoupper($key) }}">
                                            <span class="text-truncate">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Kode Template <span class="text-danger">*</span></label>
                            <input type="text" name="template_code" id="editTplCode" class="form-control fs-7 font-monospace" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Judul Template <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="editTplTitle" class="form-control fs-7" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Deskripsi Singkat</label>
                        <textarea name="description" id="editTplDescription" class="form-control fs-7" rows="2"></textarea>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Urutan</label>
                            <input type="number" name="sort_order" id="editTplSortOrder" class="form-control fs-7" value="0" min="0">
                        </div>
                        <div class="col-md-8 pt-3 d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editTplDefault">
                                <label class="form-check-label fs-7 fw-semibold" for="editTplDefault">Default</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editTplActive">
                                <label class="form-check-label fs-7 fw-semibold" for="editTplActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update Metadata</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.documentation.document-templates.async') }}";

    function loadTemplatesAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : {
                search: $('#tplSearchInput').val() || '',
                doc_type: $('#tplDocTypeFilter').val() || '',
                status: $('#tplStatusFilter').val() || '',
                per_page: $('#tplPerPage').val() || 10
            },
            '#asyncTemplateContainer'
        );
    }

    $('#templateFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadTemplatesAsync();
    });

    $('#tplDocTypeFilter, #tplStatusFilter, #tplPerPage').on('change', function () {
        loadTemplatesAsync();
    });

    $('#btnResetTplFilter').on('click', function () {
        $('#templateFilterForm')[0].reset();
        loadTemplatesAsync();
    });

    $(document).on('click', '#asyncTemplateContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadTemplatesAsync(href);
    });

    function syncDocTypeDropdownLabel(wrapper) {
        const labels = wrapper.find('.doc-type-cb:checked').map(function () {
            return $(this).data('label') || String($(this).val()).toUpperCase();
        }).get();

        const btn = wrapper.find('.doc-type-dropdown-btn');
        if (labels.length === 0) {
            btn.text('Pilih Jenis Dokumen...').addClass('text-muted');
        } else {
            btn.text(labels.join(', ')).removeClass('text-muted');
        }
    }

    $('.doc-type-multiselect').each(function () {
        syncDocTypeDropdownLabel($(this));
    });

    $(document).on('change', '.doc-type-multiselect .doc-type-cb', function () {
        syncDocTypeDropdownLabel($(this).closest('.doc-type-multiselect'));
    });

    $(document).on('click', '.btn-edit-template', function () {
        const btn = $(this);
        $('#editTemplateForm').attr('action', "{{ url('workspace/documentation/api-data/document-templates') }}/" + btn.data('id'));
        const rawTypes = String(btn.data('doc-types') || btn.data('doc-type') || '');
        const selectedTypes = rawTypes.split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
        const editWrapper = $('#editTplDocTypesDropdown');
        editWrapper.find('.doc-type-cb').each(function () {
            $(this).prop('checked', selectedTypes.includes(String($(this).val()).toLowerCase()));
        });
        syncDocTypeDropdownLabel(editWrapper);
        $('#editTplCode').val(btn.data('code'));
        $('#editTplTitle').val(btn.data('title'));
        $('#editTplDescription').val(btn.data('description') || '');
        $('#editTplSortOrder').val(btn.data('sort-order') ?? 0);
        $('#editTplDefault').prop('checked', Boolean(Number(btn.data('is-default'))));
        $('#editTplActive').prop('checked', Boolean(Number(btn.data('is-active'))));
    });

    $(document).on('submit', '.form-tpl-action-async', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm');
        const execTplAction = function () {
            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (res) {
                    loadTemplatesAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Operasi berhasil.', 'success');
                },
                error: function (xhr) {
                    const err = xhr.responseJSON?.message || 'Gagal memproses permintaan.';
                    if (window.showAppToast) window.showAppToast(err, 'danger');
                }
            });
        };

        if (msg && typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: 'Konfirmasi', confirmText: 'Ya, Lanjutkan', confirmColor: '#2563eb' }).then(function (ok) {
                if (ok) execTplAction();
            });
        } else if (!msg || confirm(msg)) {
            execTplAction();
        }
    });

    AppApi.bindCrud({
        addForm: '#addTemplateForm',
        editForm: '#editTemplateForm',
        onReload: function () { loadTemplatesAsync(); }
    });

    loadTemplatesAsync();
});
</script>
@endpush
