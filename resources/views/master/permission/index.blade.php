@extends('layouts.app')

@php
    $pageTitle = 'Permissions - Master - Syncboard';
    $currentPage = 'permission';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-warning">
            <i class="fa-solid fa-key fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Permissions Directory</h1>
            <span class="text-muted fs-7">Manage system capabilities and inspect assigned roles</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari permission...">
            </div>
            <select class="form-select fs-7" id="filterModule" style="width: 165px;">
                <option value="">Semua Module</option>
                @foreach ($modules as $mod)
                    <option value="{{ $mod->id }}">{{ $mod->name }}</option>
                @endforeach
                <option value="unassigned">Unassigned</option>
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
        <a href="{{ route('master.module') }}" class="btn btn-light border px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2">
            <i class="fa-solid fa-cubes text-info"></i> Modules
        </a>
        @can('master.permission.create')
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addPermissionModal">
            <i class="fa-solid fa-plus"></i> Add Permission
        </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data permission...</div>
        </div>
    </div>
</div>

<!-- View Assigned Roles Modal -->
<div class="modal fade" id="viewRolesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Roles Terkait</h5>
                    <small class="text-muted font-monospace fs-8" id="viewRolesPermName"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewRolesBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Permission Modal -->
<div class="modal fade" id="addPermissionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.permission.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Permission</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Module</label>
                    <select name="module_id" id="addPermissionModuleId" class="form-select">
                        <option value="" data-prefix="">-- Pilih Module --</option>
                        @foreach ($modules as $mod)
                            @php
                                $prefix = $mod->app
                                    ? strtolower($mod->app->slug . '.' . $mod->slug . '.')
                                    : strtolower($mod->slug . '.');
                            @endphp
                            <option value="{{ $mod->id }}" data-prefix="{{ $prefix }}">
                                {{ $mod->app ? $mod->app->name . ' — ' : '' }}{{ $mod->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Permission Name <span class="text-muted fw-normal fs-8">(format: app.module.fiture)</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-primary fw-semibold fs-7 d-none" id="addPermissionPrefix"></span>
                        <input type="text" id="addPermissionFeature" class="form-control" placeholder="fiture.action (e.g. kanban-project.manage)" required>
                    </div>
                    <input type="hidden" name="name" id="addPermissionFullName">
                    <small class="text-muted fs-8 mt-1 d-block">Preview: <code id="addPermissionPreview">-</code></small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Permission</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Permission Modal -->
<div class="modal fade" id="editPermissionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editPermissionForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Permission</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Module</label>
                    <select name="module_id" id="editPermissionModuleId" class="form-select">
                        <option value="" data-prefix="">-- Pilih Module --</option>
                        @foreach ($modules as $mod)
                            @php
                                $prefix = $mod->app
                                    ? strtolower($mod->app->slug . '.' . $mod->slug . '.')
                                    : strtolower($mod->slug . '.');
                            @endphp
                            <option value="{{ $mod->id }}" data-prefix="{{ $prefix }}">
                                {{ $mod->app ? $mod->app->name . ' — ' : '' }}{{ $mod->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Permission Name <span class="text-muted fw-normal fs-8">(format: app.module.fiture)</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-primary fw-semibold fs-7 d-none" id="editPermissionPrefix"></span>
                        <input type="text" id="editPermissionFeature" class="form-control" placeholder="fiture.action" required>
                    </div>
                    <input type="hidden" name="name" id="editPermissionFullName">
                    <small class="text-muted fs-8 mt-1 d-block">Preview: <code id="editPermissionPreview">-</code></small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Permission</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    function loadPermissionsAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.permission.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
            module_id: $('#filterModule').val() || '',
            per_page: $('#filterPerPage').val() || 10
        };

        AppApi.loadHtml(url, params, '#asyncTableContainer', {
            errorMessage: 'Gagal memuat data permission.'
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadPermissionsAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterModule').val('');
        $('#filterPerPage').val('10');
        loadPermissionsAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadPermissionsAsync(href);
    });

    function syncPermissionPrefix(selectSel, prefixSel, featureSel, hiddenSel, previewSel) {
        const prefix = $(selectSel).find('option:selected').data('prefix') || '';
        let feature = ($(featureSel).val() || '').trim();

        if (prefix && feature.toLowerCase().startsWith(prefix.toLowerCase())) {
            feature = feature.slice(prefix.length);
            $(featureSel).val(feature);
        }

        if (prefix) {
            $(prefixSel).text(prefix).removeClass('d-none');
        } else {
            $(prefixSel).text('').addClass('d-none');
        }

        const fullName = prefix + feature;
        $(hiddenSel).val(fullName);
        $(previewSel).text(fullName || '-');
    }

    $('#addPermissionModuleId, #addPermissionFeature').on('change input', function () {
        syncPermissionPrefix('#addPermissionModuleId', '#addPermissionPrefix', '#addPermissionFeature', '#addPermissionFullName', '#addPermissionPreview');
    });

    $('#editPermissionModuleId, #editPermissionFeature').on('change input', function () {
        syncPermissionPrefix('#editPermissionModuleId', '#editPermissionPrefix', '#editPermissionFeature', '#editPermissionFullName', '#editPermissionPreview');
    });

    $('#addPermissionModal').on('shown.bs.modal', function () {
        syncPermissionPrefix('#addPermissionModuleId', '#addPermissionPrefix', '#addPermissionFeature', '#addPermissionFullName', '#addPermissionPreview');
    });

    $(document).on('click', '.btn-edit-perm', function () {
        $('#editPermissionForm').attr('action', "{{ url('master/api-data/permission') }}/" + $(this).data('id'));
        $('#editPermissionModuleId').val($(this).data('module-id') || '');
        $('#editPermissionFeature').val($(this).data('name') || '');
        syncPermissionPrefix('#editPermissionModuleId', '#editPermissionPrefix', '#editPermissionFeature', '#editPermissionFullName', '#editPermissionPreview');
    });

    $(document).on('click', '.btn-view-roles', function () {
        const permName = $(this).data('name');
        const roles = $(this).data('roles') || [];
        $('#viewRolesPermName').text(permName);

        if (!roles.length) {
            $('#viewRolesBody').html('<div class="text-center text-muted fs-7 py-3">Belum ada role yang dipetakan secara eksplisit ke permission ini.</div>');
            return;
        }

        const html = '<div class="list-group list-group-flush">' + roles.map(r => `
            <div class="list-group-item d-flex align-items-center justify-content-between px-0">
                <span class="fw-semibold text-dark fs-7">
                    <i class="fa-solid fa-user-shield text-primary me-2"></i>${r.name}
                </span>
                <a href="${r.url}" class="btn btn-sm btn-outline-primary fs-8">
                    <i class="fa-solid fa-key me-1"></i> Kelola
                </a>
            </div>
        `).join('') + '</div>';
        $('#viewRolesBody').html(html);
    });

    AppApi.bindCrud({
        addForm: '#addPermissionModal form',
        editForm: '#editPermissionForm',
        onReload: function () { loadPermissionsAsync(); }
    });

    loadPermissionsAsync();
});
</script>
@endpush
@endsection
