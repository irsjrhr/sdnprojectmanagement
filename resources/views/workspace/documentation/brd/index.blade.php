@extends('layouts.app')

@php
    $pageTitle = 'BRD List - Documentation - Syncboard';
    $currentPage = 'brd';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-regular fa-file-code fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">BRD Master List</h1>
            <span class="text-muted fs-7">Business Requirement Documents &amp; Scope Specifications</span>
        </div>
    </div>

    <div class="project-actions-area d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-1.5 fs-7" data-bs-toggle="modal" data-bs-target="#modal_select_file">
            <i class="fa-solid fa-folder-tree text-primary"></i> Asset Modal File
        </button>
        <a href="{{ route('workspace.documentation.tracking-version') }}" class="btn btn-outline-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-1.5 fs-7">
            <i class="fa-solid fa-timeline"></i> Track Versioning
        </a>
        @php
            $projAuth = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class);
            $currentUser = auth()->user();
            $uploadableProjects = $projects->filter(fn ($p) => $projAuth->canPermissionInProject($currentUser, (int) $p->id, 'documentation.upload'));
            $canUploadAny = $projAuth->isSuperAdmin($currentUser) || $uploadableProjects->isNotEmpty();
        @endphp
        @if ($canUploadAny)
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm fs-7" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
                <i class="fa-solid fa-plus"></i> Buat BRD
            </button>
        @endif
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <!-- Filters & Search Toolbar -->
    <div class="card shadow-sm border rounded-4 p-3 bg-white mb-4">
        <form id="brdFilterForm" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="docSearchInput" class="form-control border-start-0 fs-7" placeholder="Cari judul, kode BRD, atau nama file...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select id="docProjectFilter" class="form-select form-select-sm fs-7">
                    <option value="">All Projects</option>
                    @foreach ($projects as $prj)
                        <option value="{{ $prj->id }}">{{ $prj->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select id="docSortFilter" class="form-select form-select-sm fs-7">
                    <option value="newest">Sort: Newest</option>
                    <option value="oldest">Sort: Oldest</option>
                    <option value="title">Sort: Title A-Z</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex align-items-center justify-content-end gap-1.5">
                <select id="docPerPage" class="form-select form-select-sm fs-7" style="width: 90px;">
                    <option value="10" selected>10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold px-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                </button>
                <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetBrdFilter" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Async Table Container -->
    <div id="asyncBrdContainer"></div>
</div>

<!-- Create BRD Modal (Metadata Only) -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Buat Dokumen BRD</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadBrdForm" action="{{ route('workspace.documentation.brd.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project</label>
                        <select name="project_id" class="form-select fs-7">
                            <option value="">-- Workspace Global --</option>
                            @foreach ($projects as $prj)
                                <option value="{{ $prj->id }}">{{ $prj->code }} — {{ $prj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Document Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control fs-7" placeholder="e.g. BRD - Core Syncboard Platform" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label fs-7 fw-semibold">Template Awal <span class="text-muted fw-normal fs-8">(Opsional)</span></label>
                            <select name="template_id" id="addBrdTemplateId" class="form-select fs-7 doc-template-select" data-doc-type="brd">
                                <option value="">-- Kosong / Tanpa Template --</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fs-7 fw-semibold">Version</label>
                            <input type="text" name="latest_version" class="form-control fs-7 font-monospace" value="v1.0.0">
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Description / Scope Summary</label>
                        <textarea name="notes" class="form-control fs-7" rows="2" placeholder="Ringkasan ruang lingkup kebutuhan bisnis..."></textarea>
                    </div>
                    <div class="alert alert-light border fs-8 text-muted mb-0 py-2 px-3">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i> Konten CMS dan unggah berkas dikelola terpisah setelah dokumen dibuat melalui tombol <strong>Buka Dokumen</strong>.
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan BRD</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit BRD Modal (Metadata Only) -->
<div class="modal fade" id="editBrdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Edit Metadata BRD</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editBrdForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project</label>
                        <select name="project_id" id="editBrdProjectId" class="form-select fs-7">
                            <option value="">-- Workspace Global --</option>
                            @foreach ($projects as $prj)
                                <option value="{{ $prj->id }}">{{ $prj->code }} — {{ $prj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Document Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="editBrdTitle" class="form-control fs-7" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Version</label>
                            <input type="text" name="latest_version" id="editBrdVersion" class="form-control fs-7 font-monospace">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Status</label>
                            <select name="status" id="editBrdStatus" class="form-select fs-7">
                                <option value="Draft">Draft</option>
                                <option value="Published">Published</option>
                                <option value="Archived">Archived</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Notes / Changelog</label>
                        <textarea name="notes" id="editBrdNotes" class="form-control fs-7" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update BRD</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('workspace.documentation.partials.asset_modal_file', [
    'projects' => $projects,
    'defaultCategory' => 'brd',
])
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.documentation.brd.async') }}";

    function loadBrdAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : {
                search: $('#docSearchInput').val() || '',
                project_id: $('#docProjectFilter').val() || '',
                sort: $('#docSortFilter').val() || 'newest',
                per_page: $('#docPerPage').val() || 10
            },
            '#asyncBrdContainer'
        );
    }

    $('#brdFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadBrdAsync();
    });

    $('#btnResetBrdFilter').on('click', function () {
        $('#brdFilterForm')[0].reset();
        loadBrdAsync();
    });

    $(document).on('click', '#asyncBrdContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadBrdAsync(href);
    });

    $(document).on('click', '.btn-edit-brd', function () {
        const btn = $(this);
        $('#editBrdForm').attr('action', "{{ url('workspace/documentation/api-data/brd') }}/" + btn.data('id'));
        $('#editBrdProjectId').val(btn.data('project-id') || '');
        $('#editBrdTitle').val(btn.data('title'));
        $('#editBrdVersion').val(btn.data('version'));
        $('#editBrdStatus').val(btn.data('status') || 'Published');
        $('#editBrdNotes').val(btn.data('notes') || '');
    });

    function loadTemplateSelect($select) {
        const docType = $select.data('doc-type') || 'brd';
        $.get("{{ route('workspace.documentation.templates') }}", { doc_type: docType }, function (res) {
            const list = Array.isArray(res?.data) ? res.data : [];
            let html = '<option value="">-- Kosong / Tanpa Template --</option>';
            list.forEach(function (tpl) {
                const defTag = tpl.is_default ? ' (Default)' : '';
                html += `<option value="${tpl.id}">${tpl.template_code ? tpl.template_code + ' — ' : ''}${tpl.title}${defTag}</option>`;
            });
            $select.html(html);
        });
    }

    $('#uploadDocModal').on('shown.bs.modal', function () {
        const $sel = $(this).find('.doc-template-select');
        if ($sel.length && !$sel.data('loaded')) {
            $sel.data('loaded', true);
            loadTemplateSelect($sel);
        }
    });

    function submitMultipartForm(formSelector, modalId, defaultMsg) {
        $(formSelector).on('submit', function (e) {
            e.preventDefault();
            const formEl = this;
            const formData = new FormData(formEl);
            const $btn = $(formEl).find('button[type="submit"]').first();
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: $(formEl).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById(modalId)).hide();
                    formEl.reset();
                    if (modalId === 'uploadDocModal' && window.DocCmsEditor) {
                        window.DocCmsEditor.resetAdd();
                    }
                    loadBrdAsync();
                    if (window.showAppToast) window.showAppToast('success', res.message || defaultMsg);
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Gagal menyimpan dokumen BRD.';
                    if (window.showAppToast) window.showAppToast('danger', msg);
                },
                complete: function () {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });
    }

    submitMultipartForm('#uploadBrdForm', 'uploadDocModal', 'Dokumen BRD berhasil diunggah.');
    submitMultipartForm('#editBrdForm', 'editBrdModal', 'Dokumen BRD berhasil diperbarui.');

    AppApi.bindCrud({
        onReload: function () { loadBrdAsync(); }
    });

    loadBrdAsync();
});
</script>
@endpush
