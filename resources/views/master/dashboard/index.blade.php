@extends('layouts.app')

@php
    $pageTitle = 'Master Dashboard - Syncboard';
    $currentPage = 'dashboard';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-dark">
            <i class="fa-regular fa-compass fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Master Administration</h1>
            <span class="text-muted fs-7">Control access rights, system roles, and user directory (db_sdnprojectmanagement)</span>
        </div>
    </div>

    <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari recent user...">
        </div>
        <select class="form-select fs-7" id="filterRole" style="width: 170px;">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->name }}">{{ $r->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary fs-7 fw-semibold" title="Terapkan Filter">
            <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
        </button>
        <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
    </form>
</section>

<div class="view-wrapper flex-grow-1 p-4" id="asyncContainer">
    <div class="text-center py-5 text-muted">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <div class="fs-7">Memuat data dashboard...</div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    let debounceTimer = null;

    function showAsyncLoading() {
        const $container = $('#asyncContainer');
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

    function loadDashboardAsync() {
        const params = {
            search: $('#filterSearch').val() || '',
            role: $('#filterRole').val() || ''
        };

        showAsyncLoading();

        $.ajax({
            url: "{{ route('master.dashboard.async') }}",
            method: 'GET',
            data: params,
            success: function (html) {
                $('#asyncContainer').html(html);
            },
            error: function () {
                $('#asyncContainer').html('<div class="alert alert-danger fs-7 rounded-3">Gagal memuat data dashboard secara asynchronous.</div>');
            }
        });
    }

    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        loadDashboardAsync();
    });

    $('#btnResetFilter').on('click', function () {
        $('#filterSearch').val('');
        $('#filterRole').val('');
        loadDashboardAsync();
    });

    loadDashboardAsync();
});
</script>
@endpush
@endsection
