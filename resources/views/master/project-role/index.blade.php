@extends('layouts.app')

@php
    $pageTitle = 'Master Project Role - Syncboard';
    $currentPage = 'master-project-role';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-user-shield fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Role Management</h1>
            <span class="text-muted fs-7">Kelola daftar peran proyek dan atur permission per modul workspace proyek</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterPrjRoleSearch" class="form-control fs-7" placeholder="Cari kode / nama role...">
        </div>
        <select id="filterPrjRoleStatus" class="form-select fs-7" style="width: 135px;">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
        <select id="filterPrjRolePerPage" class="form-select fs-7" style="width: 110px;">
            <option value="10">10 / hal</option>
            <option value="25">25 / hal</option>
            <option value="50">50 / hal</option>
        </select>
        <button type="button" id="btnResetPrjRoleFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
        @can('master.project-role.create')
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectRoleModal">
                <i class="fa-solid fa-plus"></i> Tambah Project Role
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="projectRoleAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar Project Role...</div>
        </div>
    </div>
</div>

    @can('master.project-role.create')
        <div class="modal fade" id="addProjectRoleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Tambah Project Role</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="addProjectRoleForm" action="{{ route('master.project-role.store') }}" method="POST">
                        @csrf
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label class="form-label fs-7 fw-semibold">Kode Role <span class="text-danger">*</span></label>
                                    <input type="text" name="code" class="form-control fs-7 font-monospace text-uppercase" placeholder="mis. QA-LEAD" required>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label fs-7 fw-semibold">Nama Role <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control fs-7" placeholder="mis. QA Engineer" required>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Badge Class (Bootstrap)</label>
                                <input type="text" name="badge_class" class="form-control fs-7 font-monospace" value="bg-primary-subtle text-primary border border-primary-subtle">
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" class="form-control fs-7" rows="2"></textarea>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addPrjRoleActive" checked>
                                <label class="form-check-label fs-7 fw-semibold" for="addPrjRoleActive">Aktif</label>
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

    @can('master.project-role.update')
        <div class="modal fade" id="editProjectRoleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Edit Project Role</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="editProjectRoleForm" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label class="form-label fs-7 fw-semibold">Kode Role <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="editPrjRoleCode" class="form-control fs-7 font-monospace text-uppercase" required>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label fs-7 fw-semibold">Nama Role <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="editPrjRoleName" class="form-control fs-7" required>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Badge Class (Bootstrap)</label>
                                <input type="text" name="badge_class" id="editPrjRoleBadge" class="form-control fs-7 font-monospace">
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" id="editPrjRoleDesc" class="form-control fs-7" rows="2"></textarea>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editPrjRoleActive">
                                <label class="form-check-label fs-7 fw-semibold" for="editPrjRoleActive">Aktif</label>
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
    const asyncUrl = "{{ route('master.project-role.async') }}";

    function loadProjectRolesAsync(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterPrjRoleSearch').val() || '',
            status: $('#filterPrjRoleStatus').val() || '',
            per_page: $('#filterPrjRolePerPage').val() || 10,
            page: page
        }, '#projectRoleAsyncContainer');
    }

    loadProjectRolesAsync();

    let searchTimer = null;
    $('#filterPrjRoleSearch').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadProjectRolesAsync(1), 300);
    });
    $('#filterPrjRoleStatus, #filterPrjRolePerPage').on('change', () => loadProjectRolesAsync(1));
    $('#btnResetPrjRoleFilter').on('click', function () {
        $('#filterPrjRoleSearch').val('');
        $('#filterPrjRoleStatus').val('');
        $('#filterPrjRolePerPage').val('10');
        loadProjectRolesAsync(1);
    });

    $(document).on('click', '#projectRoleAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadProjectRolesAsync(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-edit-project-role', function () {
        const btn = $(this);
        $('#editProjectRoleForm').attr('action', "{{ url('master/api-data/project-role') }}/" + btn.data('id'));
        $('#editPrjRoleCode').val(btn.data('code'));
        $('#editPrjRoleName').val(btn.data('name'));
        $('#editPrjRoleBadge').val(btn.data('badge'));
        $('#editPrjRoleDesc').val(btn.data('description') || '');
        $('#editPrjRoleActive').prop('checked', Boolean(Number(btn.data('active'))));
    });

    AppApi.bindCrud('#addProjectRoleForm', '#addProjectRoleModal', () => loadProjectRolesAsync(1));
    AppApi.bindCrud('#editProjectRoleForm', '#editProjectRoleModal', () => loadProjectRolesAsync(1));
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
                loadProjectRolesAsync(1);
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
