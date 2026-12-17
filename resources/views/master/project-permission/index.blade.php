@extends('layouts.app')

@php
    $pageTitle = 'Master Project Permission - Syncboard';
    $currentPage = 'master-project-permission';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-warning">
            <i class="fa-solid fa-key fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Permissions Directory</h1>
            <span class="text-muted fs-7">Kelola izin aksi per modul proyek dengan standar format <code>&lt;module&gt;.{action}</code> &amp; <code>&lt;module&gt;.&lt;feature&gt;.{action}</code></span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 210px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterPrjPermSearch" class="form-control fs-7" placeholder="Cari slug / nama...">
        </div>
        <select id="filterPrjPermModule" class="form-select fs-7" style="width: 175px;">
            <option value="">Semua Project Module</option>
            @foreach ($modules as $mod)
                <option value="{{ $mod->id }}">{{ $mod->name }} ({{ $mod->slug }})</option>
            @endforeach
        </select>
        <select id="filterPrjPermPerPage" class="form-select fs-7" style="width: 110px;">
            <option value="10">10 / hal</option>
            <option value="25">25 / hal</option>
            <option value="50">50 / hal</option>
        </select>
        <button type="button" id="btnResetPrjPermFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
        @can('master.project-permission.create')
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectPermissionModal">
                <i class="fa-solid fa-plus"></i> Tambah Project Permission
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="projectPermissionAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar Project Permission...</div>
        </div>
    </div>
</div>

    @can('master.project-permission.create')
        <div class="modal fade" id="addProjectPermissionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Tambah Project Permission</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="addProjectPermissionForm" action="{{ route('master.project-permission.store') }}" method="POST">
                        @csrf
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div>
                                <label class="form-label fs-7 fw-semibold">Project Module <span class="text-danger">*</span></label>
                                <select name="project_module_id" class="form-select fs-7 prj-perm-module-select" data-mode="add" required>
                                    <option value="">-- Pilih Module --</option>
                                    @foreach ($modules as $mod)
                                        <option value="{{ $mod->id }}" data-slug="{{ $mod->slug }}">{{ $mod->name }} ({{ $mod->slug }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="p-3 bg-light rounded-3 border d-flex flex-column gap-2">
                                <div class="fs-8 fw-bold text-primary"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Permission Format Builder</div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fs-8 fw-semibold mb-1">Feature (Opsional)</label>
                                        <input type="text" class="form-control form-control-sm fs-8 prj-perm-feature" data-mode="add" placeholder="mis. comment">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-8 fw-semibold mb-1">Action</label>
                                        <select class="form-select form-select-sm fs-8 prj-perm-action" data-mode="add">
                                            <option value="view">view</option>
                                            <option value="create">create</option>
                                            <option value="update">update</option>
                                            <option value="delete">delete</option>
                                            <option value="manage">manage</option>
                                            <option value="upload">upload</option>
                                            <option value="sync">sync</option>
                                            <option value="schedule">schedule</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Slug Permission <span class="text-danger">*</span></label>
                                <input type="text" name="slug" id="addPrjPermSlug" class="form-control fs-7 font-monospace" placeholder="mis. documentation.view" required>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Nama Tampilan <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control fs-7" placeholder="mis. Lihat Dokumen Proyek" required>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" class="form-control fs-7" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-3">
                            <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    @can('master.project-permission.update')
        <div class="modal fade" id="editProjectPermissionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Edit Project Permission</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="editProjectPermissionForm" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div>
                                <label class="form-label fs-7 fw-semibold">Project Module <span class="text-danger">*</span></label>
                                <select name="project_module_id" id="editPrjPermModuleId" class="form-select fs-7 prj-perm-module-select" data-mode="edit" required>
                                    @foreach ($modules as $mod)
                                        <option value="{{ $mod->id }}" data-slug="{{ $mod->slug }}">{{ $mod->name }} ({{ $mod->slug }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="p-3 bg-light rounded-3 border d-flex flex-column gap-2">
                                <div class="fs-8 fw-bold text-primary"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Permission Format Builder</div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fs-8 fw-semibold mb-1">Feature (Opsional)</label>
                                        <input type="text" class="form-control form-control-sm fs-8 prj-perm-feature" data-mode="edit" placeholder="mis. comment">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-8 fw-semibold mb-1">Action</label>
                                        <select class="form-select form-select-sm fs-8 prj-perm-action" data-mode="edit">
                                            <option value="view">view</option>
                                            <option value="create">create</option>
                                            <option value="update">update</option>
                                            <option value="delete">delete</option>
                                            <option value="manage">manage</option>
                                            <option value="upload">upload</option>
                                            <option value="sync">sync</option>
                                            <option value="schedule">schedule</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Slug Permission <span class="text-danger">*</span></label>
                                <input type="text" name="slug" id="editPrjPermSlug" class="form-control fs-7 font-monospace" required>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Nama Tampilan <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="editPrjPermName" class="form-control fs-7" required>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" id="editPrjPermDesc" class="form-control fs-7" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-3">
                            <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('master.project-permission.async') }}";

    function loadProjectPermissionsAsync(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterPrjPermSearch').val() || '',
            project_module_id: $('#filterPrjPermModule').val() || '',
            per_page: $('#filterPrjPermPerPage').val() || 10,
            page: page
        }, '#projectPermissionAsyncContainer');
    }

    loadProjectPermissionsAsync();

    function buildSlug(mode) {
        const modSlug = $('.prj-perm-module-select[data-mode="' + mode + '"] option:selected').data('slug') || '';
        const feat = ($('.prj-perm-feature[data-mode="' + mode + '"]').val() || '').trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
        const act = ($('.prj-perm-action[data-mode="' + mode + '"]').val() || 'view').trim().toLowerCase();
        if (!modSlug) return;
        const target = mode === 'add' ? '#addPrjPermSlug' : '#editPrjPermSlug';
        $(target).val(feat ? `${modSlug}.${feat}.${act}` : `${modSlug}.${act}`);
    }

    $(document).on('change input', '.prj-perm-module-select, .prj-perm-feature, .prj-perm-action', function () {
        buildSlug($(this).data('mode'));
    });

    let timer = null;
    $('#filterPrjPermSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadProjectPermissionsAsync(1), 300);
    });
    $('#filterPrjPermModule, #filterPrjPermPerPage').on('change', () => loadProjectPermissionsAsync(1));
    $('#btnResetPrjPermFilter').on('click', function () {
        $('#filterPrjPermSearch').val('');
        $('#filterPrjPermModule').val('');
        $('#filterPrjPermPerPage').val('10');
        loadProjectPermissionsAsync(1);
    });

    $(document).on('click', '#projectPermissionAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadProjectPermissionsAsync(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-edit-project-permission', function () {
        const btn = $(this);
        $('#editProjectPermissionForm').attr('action', "{{ url('master/api-data/project-permission') }}/" + btn.data('id'));
        $('#editPrjPermModuleId').val(btn.data('module-id'));
        $('#editPrjPermSlug').val(btn.data('slug'));
        $('#editPrjPermName').val(btn.data('name'));
        $('#editPrjPermDesc').val(btn.data('description') || '');
    });

    AppApi.bindCrud('#addProjectPermissionForm', '#addProjectPermissionModal', () => loadProjectPermissionsAsync(1));
    AppApi.bindCrud('#editProjectPermissionForm', '#editProjectPermissionModal', () => loadProjectPermissionsAsync(1));
    $(document).on('submit', '.form-delete-async', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm') || 'Hapus data ini?';
        const execDel = () => $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadProjectPermissionsAsync(1);
                if (window.showAppToast) window.showAppToast(res.message || 'Berhasil dihapus.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menghapus.', 'danger');
            }
        });
        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: 'Konfirmasi Hapus', confirmText: 'Ya, Hapus' }).then((ok) => { if (ok) execDel(); });
        } else if (confirm(msg)) {
            execDel();
        }
    });
});
</script>
@endpush
