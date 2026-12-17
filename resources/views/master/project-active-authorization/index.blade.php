@extends('layouts.app')

@php
    $pageTitle = 'Project Active Auth Matrix - Syncboard';
    $currentPage = 'master-project-active-authorization';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-success">
            <i class="fa-solid fa-diagram-project fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Active Authorization Matrix</h1>
            <span class="text-muted fs-7">Monitoring hak akses aktif per proyek (<code>workspace_project_model_has_role</code> → <code>workspace_project_roles</code> → <code>workspace_project_permissions</code>)</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 210px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterPrjAuthSearch" class="form-control fs-7" placeholder="Cari user / proyek / role...">
        </div>
        <select id="filterPrjAuthProject" class="form-select fs-7" style="width: 170px;">
            <option value="">Semua Proyek</option>
            @foreach ($projects as $prj)
                <option value="{{ $prj->id }}">{{ $prj->code }} — {{ $prj->title }}</option>
            @endforeach
        </select>
        <select id="filterPrjAuthRole" class="form-select fs-7" style="width: 145px;">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->id }}">{{ $r->name }}</option>
            @endforeach
        </select>
        <select id="filterPrjAuthModule" class="form-select fs-7" style="width: 145px;">
            <option value="">Semua Modul</option>
            @foreach ($modules as $m)
                <option value="{{ $m->id }}">{{ $m->name }}</option>
            @endforeach
        </select>
        <button type="button" id="btnResetPrjAuthFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="projectActiveAuthAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat Project Auth Matrix...</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const asyncUrl = "{{ route('master.project-active-authorization.async') }}";

    function loadProjectAuthMatrix(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterPrjAuthSearch').val() || '',
            project_id: $('#filterPrjAuthProject').val() || '',
            project_role_id: $('#filterPrjAuthRole').val() || '',
            project_module_id: $('#filterPrjAuthModule').val() || '',
            page: page
        }, '#projectActiveAuthAsyncContainer');
    }

    loadProjectAuthMatrix();

    let timer = null;
    $('#filterPrjAuthSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadProjectAuthMatrix(1), 300);
    });
    $('#filterPrjAuthProject, #filterPrjAuthRole, #filterPrjAuthModule').on('change', () => loadProjectAuthMatrix(1));
    $('#btnResetPrjAuthFilter').on('click', function () {
        $('#filterPrjAuthSearch').val('');
        $('#filterPrjAuthProject, #filterPrjAuthRole, #filterPrjAuthModule').val('');
        loadProjectAuthMatrix(1);
    });

    $(document).on('click', '#projectActiveAuthAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadProjectAuthMatrix(url.searchParams.get('page') || 1);
    });
});
</script>
@endpush
