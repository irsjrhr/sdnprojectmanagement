@extends('layouts.app')

@php
    $pageTitle = 'Log Model Observer - Syncboard';
    $currentPage = 'monitoring-logs-models';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-cubes-stacked fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="project-title h4 fw-extrabold mb-0">Log Model Observer</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8">log_models</span>
            </div>
            <span class="text-muted fs-7">Audit trail perubahan data CRUD otomatis dari seluruh Model Observer</span>
        </div>
    </div>

    <button type="button" id="btnRefreshLogModels" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2">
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
                    <input type="text" id="filterLogModelSearch" class="form-control border-start-0 fs-7" placeholder="Cari nama tabel, model, user, atau transaction ID...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select id="filterLogModelEvent" class="form-select form-select-sm fs-7">
                    <option value="">Semua Event</option>
                    <option value="CREATE">CREATE</option>
                    <option value="UPDATE">UPDATE</option>
                    <option value="DELETE">DELETE</option>
                    <option value="RESTORE">RESTORE</option>
                    <option value="FORCE_DELETE">FORCE_DELETE</option>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <select id="filterLogModelPerPage" class="form-select form-select-sm fs-7">
                    <option value="15">15 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                    <option value="100">100 / hal</option>
                </select>
            </div>
            <div class="col-2 col-md-2 d-flex justify-content-end">
                <button type="button" id="btnResetLogModelFilter" class="btn btn-light border btn-sm fs-7 w-100" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <div id="logModelsAsyncContainer">
        <div class="card shadow-sm border-0 rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data Log Model...</div>
        </div>
    </div>
</div>

<!-- Modal Detail Diff -->
<div class="modal fade" id="logModelDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-code-compare text-primary me-2"></i>Detail Perubahan Model</h5>
                    <span id="logModelDetailMeta" class="fs-8 text-muted font-monospace">-</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-8 fw-bold">OLD VALUES</span>
                        </div>
                        <pre id="logModelOldJson" class="bg-light border rounded-3 p-3 fs-8 mb-0 font-monospace" style="max-height: 380px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle fs-8 fw-bold">NEW VALUES</span>
                        </div>
                        <pre id="logModelNewJson" class="bg-light border rounded-3 p-3 fs-8 mb-0 font-monospace" style="max-height: 380px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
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
    const asyncUrl = "{{ route('monitoring.logs.models.async') }}";

    function loadModelLogs(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterLogModelSearch').val() || '',
            event: $('#filterLogModelEvent').val() || '',
            per_page: $('#filterLogModelPerPage').val() || 15,
            page: page
        }, '#logModelsAsyncContainer');
    }

    loadModelLogs();

    let timer = null;
    $('#filterLogModelSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadModelLogs(1), 300);
    });
    $('#filterLogModelEvent, #filterLogModelPerPage').on('change', () => loadModelLogs(1));
    $('#btnRefreshLogModels').on('click', () => loadModelLogs(1));
    $('#btnResetLogModelFilter').on('click', function () {
        $('#filterLogModelSearch').val('');
        $('#filterLogModelEvent').val('');
        $('#filterLogModelPerPage').val('15');
        loadModelLogs(1);
    });

    $(document).on('click', '#logModelsAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadModelLogs(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-log-model-detail', function () {
        const btn = $(this);
        $('#logModelDetailMeta').text(btn.data('meta') || '-');
        $('#logModelOldJson').text(JSON.stringify(btn.data('old') || {}, null, 2));
        $('#logModelNewJson').text(JSON.stringify(btn.data('new') || {}, null, 2));
    });
});
</script>
@endpush
