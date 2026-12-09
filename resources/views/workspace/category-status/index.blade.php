@extends('layouts.app')

@php
$pageTitle = 'Category Status - Workspace - Syncboard';
$currentPage = 'category-status';
$currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-warning">
            <i class="fa-solid fa-tags fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Category Status</h1>
            <span class="text-muted fs-7">Pemantauan seluruh tugas lintas proyek berdasarkan status &amp; prioritas</span>
        </div>
    </div>

    <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 195px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari task / kode...">
        </div>
        <select class="form-select fs-7" id="filterStatus" style="width: 150px;">
            <option value="all" @selected($activeStatus==='all' )>Semua Status</option>
            <option value="todo" @selected($activeStatus==='todo' )>To Do</option>
            <option value="in-progress" @selected($activeStatus==='in-progress' )>In Progress</option>
            <option value="review" @selected($activeStatus==='review' )>Review</option>
            <option value="completed" @selected($activeStatus==='completed' )>Completed</option>
        </select>
        <select class="form-select fs-7" id="filterProject" style="width: 180px;">
            <option value="">Semua Proyek</option>
            @foreach ($projects as $prj)
            <option value="{{ $prj->id }}">{{ $prj->title }}</option>
            @endforeach
        </select>
        <select class="form-select fs-7" id="filterPriority" style="width: 140px;">
            <option value="">Semua Prioritas</option>
            <option value="Urgent">Urgent</option>
            <option value="High">High</option>
            <option value="Medium">Medium</option>
            <option value="Normal">Normal</option>
        </select>
        <button type="submit" class="btn btn-outline-primary fs-7 fw-semibold">
            <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
        </button>
        <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
    </form>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="asyncTableContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar status task...</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).ready(function() {
        function loadStatusAsync() {
            AppApi.loadHtml("{{ route('workspace.category-status.async') }}", {
                search: $('#filterSearch').val() || '',
                status: $('#filterStatus').val() || 'all',
                project_id: $('#filterProject').val() || '',
                priority: $('#filterPriority').val() || ''
            }, '#asyncTableContainer', {
                button: $('#filterForm button[type="submit"]'),
                errorMessage: 'Gagal memuat data status task.'
            });
        }

        $(document).on('submit', '#filterForm', function(e) {
            e.preventDefault();
            loadStatusAsync();
        });

        $(document).on('click', '#btnResetFilter', function() {
            $('#filterSearch').val('');
            $('#filterStatus').val('all');
            $('#filterProject').val('');
            $('#filterPriority').val('');
            loadStatusAsync();
        });

        loadStatusAsync();
    });
</script>
@endpush
@endsection