@extends('layouts.app')

@php
    $pageTitle = 'Role Management - Master - Syncboard';
    $currentPage = 'role';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-user-shield fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Role Management</h1>
            <span class="text-muted fs-7">Define user access levels and system permissions</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 220px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari nama role...">
            </div>
            <select class="form-select fs-7" id="filterGuard" style="width: 130px;">
                <option value="">All Guard</option>
                <option value="web">web</option>
                <option value="api">api</option>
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
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addRoleModal">
            <i class="fa-solid fa-plus"></i> Add New Role
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @if (session('success'))
        <div class="alert alert-success fs-7 rounded-3 mb-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $errors->first() }}</div>
    @endif

    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data role...</div>
        </div>
    </div>
</div>

<!-- Add Role Modal (Name Only) -->
<div class="modal fade" id="addRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.role.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold fs-7">Role Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Project Manager" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Role</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Role Modal (Name Only) -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editRoleForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Role Name</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold fs-7">Role Name</label>
                    <input type="text" name="name" id="editRoleName" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Role</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    let debounceTimer = null;

    function showAsyncLoading() {
        const $container = $('#asyncTableContainer');
        $container.addClass('position-relative');
        if (!$container.find('.async-loading-overlay').length) {
            $container.append(
                '<div class="async-loading-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded-4" style="background: rgba(255,255,255,0.7); backdrop-filter: blur(1px); z-index: 10;">' +
                    '<div class="bg-white border shadow-sm rounded-3 px-3 py-2 d-flex align-items-center gap-2 fs-7 fw-semibold text-primary">' +
                        '<span class="spinner-border spinner-border-sm" role="status"></span>' +
                        '<span>Memuat data...</span>' +
                    '</div>' +
                '</div>'
            );
        }
    }

    function loadRolesAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.role.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
            guard: $('#filterGuard').val() || '',
            per_page: $('#filterPerPage').val() || 10
        };

        showAsyncLoading();

        $.ajax({
            url: url,
            method: 'GET',
            data: params,
            success: function (html) {
                $('#asyncTableContainer').html(html);
            },
            error: function () {
                $('#asyncTableContainer').html('<div class="alert alert-danger fs-7 rounded-3">Gagal memuat data role.</div>');
            }
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadRolesAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterGuard').val('');
        $('#filterPerPage').val('10');
        loadRolesAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadRolesAsync(href);
    });

    $(document).on('click', '.btn-edit-role', function () {
        $('#editRoleForm').attr('action', "{{ url('master/role') }}/" + $(this).data('id'));
        $('#editRoleName').val($(this).data('name'));
    });

    loadRolesAsync();
});
</script>
@endpush
@endsection
