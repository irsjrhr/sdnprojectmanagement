@extends('layouts.app')

@php
    $pageTitle = 'Project Domain Telemetry & Monitoring - Syncboard';
    $currentPage = 'monitoring-dashboard';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-heart-pulse fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Domain Telemetry &amp; Monitoring</h1>
            <span class="text-muted fs-7">Ringkasan kesehatan infrastruktur, latensi domain, node server, traffic 24 jam, dan status SSL</span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" id="btnSyncWorkspaceDomains" class="btn btn-outline-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
            <i class="fa-solid fa-arrows-rotate"></i> Sync dari Workspace
        </button>
        <button type="button" id="btnRefreshMonitoringDashboard" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
            <i class="fa-solid fa-rotate"></i> Refresh
        </button>
        @can('monitoring.domains.view')
            <a href="{{ route('monitoring.domains') }}" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
                <i class="fa-solid fa-globe"></i> Manage Domains
            </a>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    <div id="monitoringDashboardAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat telemetri infrastruktur Monitoring...</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('monitoring.dashboard.async') }}";

    function loadDashboardAsync() {
        const slug = $('#projectDomainSelect').val() || 'all';
        const label = $('#projectDomainSelect option:selected').text().trim();
        $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
        AppApi.loadHtml(asyncUrl, { domain_slug: slug }, '#monitoringDashboardAsyncContainer');
    }

    loadDashboardAsync();

    $('#projectDomainSelect').on('change', loadDashboardAsync);
    $('#btnRefreshMonitoringDashboard').on('click', loadDashboardAsync);

    $(document).on('click', '.btn-ping-domain', function () {
        const btn = $(this);
        const id = btn.data('id');
        $.ajax({
            url: "{{ url('monitoring/api-data/domains') }}/" + id + "/ping",
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadDashboardAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Ping selesai.', 'success');
            },
            error: (xhr) => {
                loadDashboardAsync();
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Ping gagal.', 'danger');
            }
        });
    });

    $('#btnScanAllSsl').on('click', function () {
        $.ajax({
            url: "{{ route('monitoring.domains.scan-ssl') }}",
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadDashboardAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Scan SSL selesai.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Scan SSL gagal.', 'danger');
            }
        });
    });

    $('#btnSyncWorkspaceDomains').on('click', function () {
        $.ajax({
            url: "{{ route('monitoring.sync-workspace') }}",
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadDashboardAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Sinkronisasi berhasil.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Sinkronisasi gagal.', 'danger');
            }
        });
    });
});
</script>
@endpush
