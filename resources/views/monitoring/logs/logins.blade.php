@extends('layouts.app')

@php
    $pageTitle = 'Log Login & Autentikasi - Syncboard';
    $currentPage = 'monitoring-logs-logins';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-right-to-bracket fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Log Login &amp; Autentikasi</h1>
            <span class="text-muted fs-7">Riwayat login berhasil, gagal, rate-limit lockout, dan logout (<code>log_logins</code>)</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterLogLoginSearch" class="form-control fs-7" placeholder="Cari email / username / IP...">
        </div>
        <select id="filterLogLoginEvent" class="form-select fs-7" style="width: 155px;">
            <option value="">Semua Event</option>
            <option value="LOGIN_SUCCESS">LOGIN_SUCCESS</option>
            <option value="LOGIN_FAILED">LOGIN_FAILED</option>
            <option value="LOCKED">LOCKED</option>
            <option value="LOGOUT">LOGOUT</option>
        </select>
        <select id="filterLogLoginProvider" class="form-select fs-7" style="width: 130px;">
            <option value="">Provider</option>
            <option value="LOCAL">LOCAL</option>
            <option value="LDAP">LDAP</option>
        </select>
        <select id="filterLogLoginPerPage" class="form-select fs-7" style="width: 110px;">
            <option value="15">15 / hal</option>
            <option value="25">25 / hal</option>
            <option value="50">50 / hal</option>
        </select>
        <button type="button" id="btnResetLogLoginFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="logLoginsAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data Log Login...</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const asyncUrl = "{{ route('monitoring.logs.logins.async') }}";

    function loadLoginLogs(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterLogLoginSearch').val() || '',
            event: $('#filterLogLoginEvent').val() || '',
            auth_provider: $('#filterLogLoginProvider').val() || '',
            per_page: $('#filterLogLoginPerPage').val() || 15,
            page: page
        }, '#logLoginsAsyncContainer');
    }

    loadLoginLogs();

    let timer = null;
    $('#filterLogLoginSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadLoginLogs(1), 300);
    });
    $('#filterLogLoginEvent, #filterLogLoginProvider, #filterLogLoginPerPage').on('change', () => loadLoginLogs(1));
    $('#btnResetLogLoginFilter').on('click', function () {
        $('#filterLogLoginSearch').val('');
        $('#filterLogLoginEvent').val('');
        $('#filterLogLoginProvider').val('');
        $('#filterLogLoginPerPage').val('15');
        loadLoginLogs(1);
    });

    $(document).on('click', '#logLoginsAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadLoginLogs(url.searchParams.get('page') || 1);
    });
});
</script>
@endpush
