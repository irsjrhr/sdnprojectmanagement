@extends('layouts.app')

@php
    $pageTitle = 'Module Management - Master - Syncboard';
    $currentPage = 'module';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-info">
            <i class="fa-solid fa-cubes fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Modules</h1>
            <span class="text-muted fs-7">Kelola master pengelompokan modul &amp; relasinya terhadap App</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 210px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari module / slug...">
            </div>
            <select class="form-select fs-7" id="filterApp" style="width: 170px;">
                <option value="">Semua App</option>
                <option value="unassigned">Tanpa App</option>
                @foreach ($apps as $app)
                    <option value="{{ $app->id }}">{{ $app->name }}</option>
                @endforeach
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
        <button class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModuleModal">
            <i class="fa-solid fa-plus"></i> Add Module
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data module...</div>
        </div>
    </div>
</div>

<!-- Add Module Modal -->
<div class="modal fade" id="addModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.module.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">App (Parent Aplikasi)</label>
                    <select name="app_id" class="form-select">
                        <option value="">-- Tanpa App --</option>
                        @foreach ($apps as $app)
                            <option value="{{ $app->id }}">{{ $app->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Module Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Workspace" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Slug (Optional)</label>
                    <input type="text" name="slug" class="form-control" placeholder="otomatis dari nama jika dikosongkan">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold fs-7">Description (Optional)</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat modul..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Module</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Module Modal -->
<div class="modal fade" id="editModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editModuleForm" class="modal-content rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">App (Parent Aplikasi)</label>
                    <select name="app_id" id="editModuleAppId" class="form-select">
                        <option value="">-- Tanpa App --</option>
                        @foreach ($apps as $app)
                            <option value="{{ $app->id }}">{{ $app->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Module Name</label>
                    <input type="text" name="name" id="editModuleName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7">Slug</label>
                    <input type="text" name="slug" id="editModuleSlug" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold fs-7">Description</label>
                    <textarea name="description" id="editModuleDescription" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Module</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    function loadModulesAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.module.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
            app_id: $('#filterApp').val() || '',
            per_page: $('#filterPerPage').val() || 10
        };

        AppApi.loadHtml(url, params, '#asyncTableContainer', {
            errorMessage: 'Gagal memuat data module.'
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadModulesAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterApp').val('');
        $('#filterPerPage').val('10');
        loadModulesAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadModulesAsync(href);
    });

    $(document).on('click', '.btn-edit-module', function () {
        $('#editModuleForm').attr('action', "{{ url('master/api-data/module') }}/" + $(this).data('id'));
        $('#editModuleAppId').val($(this).data('app-id') || '');
        $('#editModuleName').val($(this).data('name'));
        $('#editModuleSlug').val($(this).data('slug'));
        $('#editModuleDescription').val($(this).data('description'));
    });

    AppApi.bindCrud({
        addForm: '#addModuleModal form',
        editForm: '#editModuleForm',
        onReload: function () { loadModulesAsync(); }
    });

    loadModulesAsync();
});
</script>
@endpush
@endsection
