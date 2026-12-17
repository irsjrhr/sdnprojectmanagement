@extends('layouts.app')

@php
    $pageTitle = 'Log Services Pipeline - Syncboard';
    $currentPage = 'monitoring-logs-services';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-gears fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="project-title h4 fw-extrabold mb-0">Log Services Pipeline</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8">log_services</span>
            </div>
            <span class="text-muted fs-7">Pemantauan eksekusi 3-Tier Services Pipeline, waktu proses, dan payload request/response</span>
        </div>
    </div>

    <button type="button" id="btnRefreshLogServices" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2">
        <i class="fa-solid fa-rotate"></i> Refresh
    </button>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <!-- Filter Toolbar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="filterLogSrvSearch" class="form-control border-start-0 fs-7" placeholder="Cari service, method, user, atau endpoint...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select id="filterLogSrvStatus" class="form-select form-select-sm fs-7">
                    <option value="">Semua Status</option>
                    <option value="SUCCESS">SUCCESS</option>
                    <option value="FAILED">FAILED</option>
                    <option value="PROCESSING">PROCESSING</option>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <select id="filterLogSrvPerPage" class="form-select form-select-sm fs-7">
                    <option value="15">15 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                    <option value="100">100 / hal</option>
                </select>
            </div>
            <div class="col-2 col-md-2 d-flex justify-content-end">
                <button type="button" id="btnResetLogSrvFilter" class="btn btn-light border btn-sm fs-7 w-100" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <div id="logServicesAsyncContainer">
        <div class="card shadow-sm border-0 rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data Log Services...</div>
        </div>
    </div>
</div>

<!-- Modal Detail Service -->
<div class="modal fade" id="logServiceDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-gears text-primary me-2"></i>Detail Eksekusi Service</h5>
                    <span id="logSrvDetailMeta" class="fs-8 text-muted font-monospace">-</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 fw-bold">REQUEST PAYLOAD</span>
                        </div>
                        <pre id="logSrvPayloadJson" class="bg-light border rounded-3 p-3 fs-8 mb-0 font-monospace" style="max-height: 380px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle fs-8 fw-bold">RESPONSE / ERROR TRACE</span>
                        </div>
                        <pre id="logSrvResponseJson" class="bg-light border rounded-3 p-3 fs-8 mb-0 font-monospace" style="max-height: 380px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const asyncUrl = "{{ route('monitoring.logs.services.async') }}";

    function loadServiceLogs(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterLogSrvSearch').val() || '',
            status: $('#filterLogSrvStatus').val() || '',
            per_page: $('#filterLogSrvPerPage').val() || 15,
            page: page
        }, '#logServicesAsyncContainer');
    }

    loadServiceLogs();

    let timer = null;
    $('#filterLogSrvSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadServiceLogs(1), 300);
    });
    $('#filterLogSrvStatus, #filterLogSrvPerPage').on('change', () => loadServiceLogs(1));
    $('#btnRefreshLogServices').on('click', () => loadServiceLogs(1));
    $('#btnResetLogSrvFilter').on('click', function () {
        $('#filterLogSrvSearch').val('');
        $('#filterLogSrvStatus').val('');
        $('#filterLogSrvPerPage').val('15');
        loadServiceLogs(1);
    });

    $(document).on('click', '#logServicesAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadServiceLogs(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-log-service-detail', function () {
        const btn = $(this);
        $('#logSrvDetailMeta').text(btn.data('meta') || '-');
        $('#logSrvPayloadJson').text(JSON.stringify(btn.data('payload') || {}, null, 2));
        const resp = btn.data('response');
        const err = btn.data('error');
        $('#logSrvResponseJson').text(err ? String(err) : JSON.stringify(resp || {}, null, 2));
    });
});
</script>
@endpush
