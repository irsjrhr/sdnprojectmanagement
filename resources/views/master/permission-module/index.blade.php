@extends('layouts.app')

@php
    $pageTitle = 'Permission Module - Master - Syncboard';
    $currentPage = 'permission-module';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-info">
            <i class="fa-solid fa-cubes fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Permission Modules</h1>
            <span class="text-muted fs-7">Kelola master pengelompokan modul untuk permissions</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="width: 220px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
                <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari module / slug...">
            </div>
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
            <div class="fs-7">Memuat data module...</div>
        </div>
    </div>
</div>

<!-- Add Module Modal -->
<div class="modal fade" id="addModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.permission-module.store') }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Permission Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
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
                <h5 class="modal-title fw-bold">Edit Permission Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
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

    function loadModulesAsync(pageUrl) {
        const url = pageUrl || "{{ route('master.permission-module.async') }}";
        const params = pageUrl ? {} : {
            search: $('#filterSearch').val() || '',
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
                $('#asyncTableContainer').html('<div class="alert alert-danger fs-7 rounded-3">Gagal memuat data permission module.</div>');
            }
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadModulesAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterPerPage').val('10');
        loadModulesAsync();
    });

    $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadModulesAsync(href);
    });

    $(document).on('click', '.btn-edit-module', function () {
        $('#editModuleForm').attr('action', "{{ url('master/permission-module') }}/" + $(this).data('id'));
        $('#editModuleName').val($(this).data('name'));
        $('#editModuleSlug').val($(this).data('slug'));
        $('#editModuleDescription').val($(this).data('description'));
    });

    loadModulesAsync();
});
</script>
@endpush
@endsection
