@extends('layouts.app')

@php
    $pageTitle = 'Users - Master - Syncboard';
    $currentPage = 'users';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-success">
            <i class="fa-solid fa-users-gear fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Users Directory</h1>
            <span class="text-muted fs-7">Manage active user accounts, role memberships, and role permissions</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 220px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari nama / username / email...">
            </div>
            <select class="form-select fs-7" id="filterRole" style="width: 170px;">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->name }}">{{ $r->name }}</option>
                @endforeach
                <option value="no_role">No Role</option>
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
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fa-solid fa-user-plus"></i> Add User
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @if (session('success'))
        <div class="alert alert-success fs-7 rounded-3 mb-3">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger fs-7 rounded-3 mb-3">
            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger fs-7 rounded-3 mb-3">
            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
        </div>
    @endif

    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data user...</div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.users.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Username (Optional)</label>
                    <input type="text" name="username" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Password</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <label class="form-label fw-semibold fs-7 mb-0">Role (1 User = 1 Role)</label>
                    <input type="text" class="form-control form-control-sm" id="searchAddUserRole" placeholder="Cari role..." style="width: 170px;">
                </div>
                <div class="border rounded-3 p-2 bg-light" style="max-height: 180px; overflow-y: auto;">
                    <div class="row g-2" id="addUserRolesList">
                        @foreach ($roles as $r)
                            <div class="col-6 role-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" value="{{ $r->name }}" id="add_user_role_{{ $r->id }}">
                                    <label class="form-check-label fs-8" for="add_user_role_{{ $r->id }}">{{ $r->name }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editUserForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Name</label>
                    <input type="text" name="name" id="editUserName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Username</label>
                    <input type="text" name="username" id="editUserUsername" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Email</label>
                    <input type="email" name="email" id="editUserEmail" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">New Password (Optional)</label>
                    <input type="password" name="password" class="form-control" minlength="8" placeholder="Kosongkan jika tidak diubah">
                </div>
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <label class="form-label fw-semibold fs-7 mb-0">Role (1 User = 1 Role)</label>
                    <input type="text" class="form-control form-control-sm" id="searchEditUserRole" placeholder="Cari role..." style="width: 170px;">
                </div>
                <div class="border rounded-3 p-2 bg-light" style="max-height: 180px; overflow-y: auto;">
                    <div class="row g-2" id="editUserRolesList">
                        @foreach ($roles as $r)
                            <div class="col-6 role-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input edit-user-role" type="radio" name="role" value="{{ $r->name }}" id="edit_user_role_{{ $r->id }}">
                                    <label class="form-check-label fs-8" for="edit_user_role_{{ $r->id }}">{{ $r->name }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update User</button>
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

    function loadUsersAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.users.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
            role: $('#filterRole').val() || '',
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
                $('#asyncTableContainer').html('<div class="alert alert-danger fs-7 rounded-3">Gagal memuat data user.</div>');
            }
        });
    }

    function filterRoleItems(containerSelector, keyword) {
        const q = keyword.toLowerCase();
        $(containerSelector + ' .role-checkbox-item').each(function () {
            $(this).toggle($(this).text().toLowerCase().includes(q));
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadUsersAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterRole').val('');
        $('#filterPerPage').val('10');
        loadUsersAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadUsersAsync(href);
    });

    $(document).on('click', '.btn-edit-user', function () {
        $('#editUserForm').attr('action', "{{ url('master/users') }}/" + $(this).data('id'));
        $('#editUserName').val($(this).data('name'));
        $('#editUserUsername').val($(this).data('username'));
        $('#editUserEmail').val($(this).data('email'));

        const roles = $(this).data('roles') || [];
        const activeRole = roles.length ? roles[0] : '';
        $('.edit-user-role').each(function () {
            $(this).prop('checked', $(this).val() === activeRole);
        });

        $('#searchEditUserRole').val('');
        filterRoleItems('#editUserRolesList', '');
    });

    $('#searchAddUserRole').on('input', function () {
        filterRoleItems('#addUserRolesList', $(this).val());
    });

    $('#searchEditUserRole').on('input', function () {
        filterRoleItems('#editUserRolesList', $(this).val());
    });

    loadUsersAsync();
});
</script>
@endpush
@endsection
