@extends('layouts.app')

@php
    $pageTitle = 'Teams Master List - Syncboard';
    $currentPage = 'teams';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-users fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Teams Master List</h1>
            <span class="text-muted fs-7">Manage team members, roles, project assignments, and workload</span>
        </div>
    </div>

    <div class="project-actions-area d-flex align-items-center gap-2 flex-wrap">
        <button type="button" id="btnOpenRolePermModal" class="btn btn-outline-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#rolePermissionsModal">
            <i class="fa-solid fa-shield-halved"></i> Project Role Permissions
        </button>
        <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="fa-solid fa-user-plus"></i> Add Team Member
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <!-- Filters Toolbar -->
    <div class="card shadow-sm border rounded-4 p-3 bg-white mb-4">
        <form id="teamsFilterForm" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" class="form-control border-start-0 fs-7" id="filterSearch" placeholder="Cari nama, email, peran, atau proyek...">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="filterProject">
                    <option value="">All Projects</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="filterRole">
                    <option value="">All Roles</option>
                    @foreach ($projectRoles as $pRole)
                        <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="filterStatus">
                    <option value="">All Statuses</option>
                    <option value="online">Online</option>
                    <option value="busy">Busy</option>
                    <option value="offline">Offline</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex align-items-center justify-content-end gap-1">
                <select class="form-select form-select-sm fs-7" id="filterPerPage" style="width: 90px;">
                    <option value="10">10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold">
                    <i class="fa-solid fa-magnifying-glass"></i> Cari
                </button>
                <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetFilter" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Async Table Container -->
    <div id="asyncTeamsContainer"></div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Add Team Member to Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addMemberForm" action="{{ route('workspace.teams.store') }}" method="POST">
                @csrf
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project <span class="text-danger">*</span></label>
                        <select name="project_id" class="form-select fs-7" required>
                            <option value="">-- Pilih Proyek --</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->code }} — {{ $proj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Team Member <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select fs-7" required>
                            <option value="">-- Pilih User --</option>
                            @foreach ($users as $usr)
                                <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label fs-7 fw-semibold">Project Role <span class="text-danger">*</span></label>
                            <select name="project_role" class="form-select fs-7" required>
                                <option value="">-- Pilih Role --</option>
                                @foreach ($projectRoles as $pRole)
                                    <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fs-7 fw-semibold">Availability <span class="text-danger">*</span></label>
                            <select name="availability_status" class="form-select fs-7" required>
                                <option value="online">Online</option>
                                <option value="busy">Busy</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Simpan Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Team Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editMemberForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project <span class="text-danger">*</span></label>
                        <select name="project_id" id="editProjectId" class="form-select fs-7" required>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->code }} — {{ $proj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Team Member <span class="text-danger">*</span></label>
                        <select name="user_id" id="editUserId" class="form-select fs-7" required>
                            @foreach ($users as $usr)
                                <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label fs-7 fw-semibold">Project Role <span class="text-danger">*</span></label>
                            <select name="project_role" id="editProjectRole" class="form-select fs-7" required>
                                @foreach ($projectRoles as $pRole)
                                    <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fs-7 fw-semibold">Availability <span class="text-danger">*</span></label>
                            <select name="availability_status" id="editAvailabilityStatus" class="form-select fs-7" required>
                                <option value="online">Online</option>
                                <option value="busy">Busy</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Update Member</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.teams.async') }}";

    function loadTeamsAsync(pageUrl) {
        const params = {
            search: $('#filterSearch').val(),
            project_id: $('#filterProject').val(),
            project_role: $('#filterRole').val(),
            availability_status: $('#filterStatus').val(),
            per_page: $('#filterPerPage').val()
        };

        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : params,
            '#asyncTeamsContainer'
        );
    }

    $('#teamsFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadTeamsAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#teamsFilterForm')[0].reset();
        loadTeamsAsync();
    });

    $(document).on('click', '#asyncTeamsContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadTeamsAsync(href);
    });

    $(document).on('click', '.btn-edit-member', function () {
        const btn = $(this);
        $('#editMemberForm').attr('action', "{{ url('workspace/api-data/teams') }}/" + btn.data('id'));
        $('#editProjectId').val(btn.data('project-id'));
        $('#editUserId').val(btn.data('user-id'));
        $('#editProjectRole').val(btn.data('project-role'));
        $('#editAvailabilityStatus').val(btn.data('status'));
    });

    AppApi.bindCrud({
        addForm: '#addMemberForm',
        editForm: '#editMemberForm',
        onReload: function () { loadTeamsAsync(); }
    });

    loadTeamsAsync();

    $('#rolePermissionsModal').on('show.bs.modal', function () {
        AppApi.loadHtml("{{ route('workspace.teams.role-permissions.async') }}", {}, '#asyncRolePermissionsContainer');
    });

    $(document).on('submit', '.form-sync-project-role-perm', function (e) {
        e.preventDefault();
        const formEl = this;
        const $btn = $(formEl).find('button[type="submit"]').first();
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: $(formEl).serialize(),
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                if (window.showAppToast) window.showAppToast(res.message || 'Permission role proyek diperbarui.', 'success');
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal memperbarui permission role proyek.';
                if (window.showAppToast) window.showAppToast(msg, 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });
});
</script>

<!-- Modal: Project Role Permissions -->
<div class="modal fade" id="rolePermissionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-shield-halved text-primary me-2"></i>Project Role Permissions</h5>
                    <span class="text-muted fs-8">Atur hak akses aksi di dalam proyek untuk setiap Project Role</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="asyncRolePermissionsContainer">
                <div class="text-center py-4 text-muted fs-8">
                    <span class="spinner-border spinner-border-sm me-2"></span> Memuat daftar role proyek...
                </div>
            </div>
        </div>
    </div>
</div>
@endpush
