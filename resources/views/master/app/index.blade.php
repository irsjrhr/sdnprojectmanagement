@extends('layouts.app')

@php
    $pageTitle = 'App Management - Master - Syncboard';
    $currentPage = 'app';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-grid-2 fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">App Management</h1>
            <span class="text-muted fs-7">Kelola daftar aplikasi induk yang menaungi module &amp; RBAC</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari app / slug...">
            </div>
            <select class="form-select fs-7" id="filterStatus" style="width: 140px;">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
            <select class="form-select fs-7" id="filterPerPage" style="width: 110px;">
                <option value="10">10 / hal</option>
                <option value="25">25 / hal</option>
                <option value="50">50 / hal</option>
                <option value="100">100 / hal</option>
            </select>
            <button type="submit" class="btn btn-outline-primary fs-7 fw-semibold" title="Terapkan Filter">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
            </button>
            <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
                <i class="fa-solid fa-rotate-left"></i>
            </button>
        </form>
        @can('master.app.create')
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addAppModal">
            <i class="fa-solid fa-plus"></i> Add App
        </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data app...</div>
        </div>
    </div>
</div>

<!-- Add App Modal -->
<div class="modal fade" id="addAppModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.app.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add App</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">App Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. SDN Project Management" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Slug (Optional)</label>
                    <input type="text" name="slug" class="form-control" placeholder="otomatis dari nama jika dikosongkan">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Description (Optional)</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat aplikasi..."></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addAppIsActive" checked>
                    <label class="form-check-label fs-7 fw-semibold" for="addAppIsActive">Aplikasi Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save App</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit App Modal -->
<div class="modal fade" id="editAppModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editAppForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit App</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">App Name</label>
                    <input type="text" name="name" id="editAppName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Slug</label>
                    <input type="text" name="slug" id="editAppSlug" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Description</label>
                    <textarea name="description" id="editAppDescription" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editAppIsActive">
                    <label class="form-check-label fs-7 fw-semibold" for="editAppIsActive">Aplikasi Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update App</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    function loadAppsAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.app.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
            status: $('#filterStatus').val() || '',
            per_page: $('#filterPerPage').val() || 10
        };

        AppApi.loadHtml(url, params, '#asyncTableContainer', {
            errorMessage: 'Gagal memuat data app.'
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadAppsAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterStatus').val('');
        $('#filterPerPage').val('10');
        loadAppsAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadAppsAsync(href);
    });

    $(document).on('click', '.btn-edit-app', function () {
        $('#editAppForm').attr('action', "{{ url('master/api-data/app') }}/" + $(this).data('id'));
        $('#editAppName').val($(this).data('name'));
        $('#editAppSlug').val($(this).data('slug'));
        $('#editAppDescription').val($(this).data('description'));
        $('#editAppIsActive').prop('checked', Boolean($(this).data('active')));
    });

    AppApi.bindCrud({
        addForm: '#addAppModal form',
        editForm: '#editAppForm',
        onReload: function () { loadAppsAsync(); }
    });

    loadAppsAsync();
});
</script>
@endpush
@endsection
