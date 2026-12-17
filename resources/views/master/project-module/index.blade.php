@extends('layouts.app')

@php
    $pageTitle = 'Master Project Module - Syncboard';
    $currentPage = 'master-project-module';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-info">
            <i class="fa-solid fa-cubes fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Module Management</h1>
            <span class="text-muted fs-7">Kelola daftar modul pada lingkup Workspace Project (1:N terhadap Project Permission)</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterPrjModSearch" class="form-control fs-7" placeholder="Cari nama / slug module...">
        </div>
        <select id="filterPrjModStatus" class="form-select fs-7" style="width: 135px;">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
        <select id="filterPrjModPerPage" class="form-select fs-7" style="width: 110px;">
            <option value="10">10 / hal</option>
            <option value="25">25 / hal</option>
            <option value="50">50 / hal</option>
        </select>
        <button type="button" id="btnResetPrjModFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
        @can('master.project-module.create')
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectModuleModal">
                <i class="fa-solid fa-plus"></i> Tambah Project Module
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="projectModuleAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar Project Module...</div>
        </div>
    </div>
</div>

    @can('master.project-module.create')
        <div class="modal fade" id="addProjectModuleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Tambah Project Module</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="addProjectModuleForm" action="{{ route('master.project-module.store') }}" method="POST">
                        @csrf
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label fs-7 fw-semibold">Nama Module <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control fs-7" placeholder="mis. Documentation" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-7 fw-semibold">Slug <span class="text-muted fs-8">(Opsional)</span></label>
                                    <input type="text" name="slug" class="form-control fs-7 font-monospace" placeholder="Auto dari nama">
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-8">
                                    <label class="form-label fs-7 fw-semibold">Icon Class (FontAwesome)</label>
                                    <input type="text" name="icon" class="form-control fs-7 font-monospace" value="fa-solid fa-cube">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-7 fw-semibold">Urutan</label>
                                    <input type="number" name="sort_order" class="form-control fs-7" value="0" min="0">
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" class="form-control fs-7" rows="2"></textarea>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addPrjModActive" checked>
                                <label class="form-check-label fs-7 fw-semibold" for="addPrjModActive">Aktif</label>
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

    @can('master.project-module.update')
        <div class="modal fade" id="editProjectModuleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold mb-0">Edit Project Module</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="editProjectModuleForm" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body p-4 d-flex flex-column gap-3">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label fs-7 fw-semibold">Nama Module <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="editPrjModName" class="form-control fs-7" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-7 fw-semibold">Slug <span class="text-danger">*</span></label>
                                    <input type="text" name="slug" id="editPrjModSlug" class="form-control fs-7 font-monospace" required>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-8">
                                    <label class="form-label fs-7 fw-semibold">Icon Class (FontAwesome)</label>
                                    <input type="text" name="icon" id="editPrjModIcon" class="form-control fs-7 font-monospace">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-7 fw-semibold">Urutan</label>
                                    <input type="number" name="sort_order" id="editPrjModSort" class="form-control fs-7" min="0">
                                </div>
                            </div>
                            <div>
                                <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                                <textarea name="description" id="editPrjModDesc" class="form-control fs-7" rows="2"></textarea>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editPrjModActive">
                                <label class="form-check-label fs-7 fw-semibold" for="editPrjModActive">Aktif</label>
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
    const asyncUrl = "{{ route('master.project-module.async') }}";

    function loadProjectModulesAsync(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterPrjModSearch').val() || '',
            status: $('#filterPrjModStatus').val() || '',
            per_page: $('#filterPrjModPerPage').val() || 10,
            page: page
        }, '#projectModuleAsyncContainer');
    }

    loadProjectModulesAsync();

    let timer = null;
    $('#filterPrjModSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadProjectModulesAsync(1), 300);
    });
    $('#filterPrjModStatus, #filterPrjModPerPage').on('change', () => loadProjectModulesAsync(1));
    $('#btnResetPrjModFilter').on('click', function () {
        $('#filterPrjModSearch').val('');
        $('#filterPrjModStatus').val('');
        $('#filterPrjModPerPage').val('10');
        loadProjectModulesAsync(1);
    });

    $(document).on('click', '#projectModuleAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadProjectModulesAsync(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-edit-project-module', function () {
        const btn = $(this);
        $('#editProjectModuleForm').attr('action', "{{ url('master/api-data/project-module') }}/" + btn.data('id'));
        $('#editPrjModName').val(btn.data('name'));
        $('#editPrjModSlug').val(btn.data('slug'));
        $('#editPrjModIcon').val(btn.data('icon'));
        $('#editPrjModSort').val(btn.data('sort'));
        $('#editPrjModDesc').val(btn.data('description') || '');
        $('#editPrjModActive').prop('checked', Boolean(Number(btn.data('active'))));
    });

    AppApi.bindCrud('#addProjectModuleForm', '#addProjectModuleModal', () => loadProjectModulesAsync(1));
    AppApi.bindCrud('#editProjectModuleForm', '#editProjectModuleModal', () => loadProjectModulesAsync(1));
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
                loadProjectModulesAsync(1);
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
