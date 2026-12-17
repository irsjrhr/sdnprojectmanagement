@extends('layouts.app')

@php
    $pageTitle = 'Project Domain Traffic & Network IO - Syncboard';
    $currentPage = 'monitoring-traffic';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-wave-square fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Domain Traffic &amp; Network IO</h1>
            <span class="text-muted fs-7">Distribusi status HTTP (2xx/4xx/5xx), latensi endpoint, dan bandwidth per domain proyek</span>
        </div>
    </div>
    @can('monitoring.traffic.create')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addTrafficModal">
            <i class="fa-solid fa-plus"></i> Tambah Endpoint
        </button>
    @endcan
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    <div id="monitoringTrafficAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat metrik trafik endpoint...</div>
        </div>
    </div>
</div>

@can('monitoring.traffic.create')
    <div class="modal fade" id="addTrafficModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Tambah Traffic Endpoint</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addTrafficForm" action="{{ route('monitoring.traffic.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain <span class="text-danger">*</span></label>
                            <select name="domain_id" class="form-select fs-7" required>
                                @foreach ($domains as $dom)<option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Method</label>
                                <select name="method" class="form-select fs-7">
                                    <option value="GET">GET</option>
                                    <option value="POST">POST</option>
                                    <option value="PUT">PUT</option>
                                    <option value="DELETE">DELETE</option>
                                </select>
                            </div>
                            <div class="col-md-8"><label class="form-label fs-7 fw-semibold">Endpoint Path <span class="text-danger">*</span></label><input type="text" name="endpoint_path" class="form-control fs-7 font-monospace" placeholder="/api/v1/orders" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Req / 24h</label><input type="number" name="requests_24h" class="form-control fs-7" value="10000" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Avg Latency (ms)</label><input type="number" name="avg_latency_ms" class="form-control fs-7" value="25" min="1" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">BW (GB/24h)</label><input type="number" step="0.1" name="bandwidth_gb_24h" class="form-control fs-7" value="2.5" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">2xx %</label><input type="number" step="0.01" name="status_2xx_pct" class="form-control fs-7" value="99.80" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">4xx %</label><input type="number" step="0.01" name="status_4xx_pct" class="form-control fs-7" value="0.18" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">5xx %</label><input type="number" step="0.01" name="status_5xx_pct" class="form-control fs-7" value="0.02" required></div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan

@can('monitoring.traffic.update')
    <div class="modal fade" id="editTrafficModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Edit Traffic Endpoint</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editTrafficForm" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain</label>
                            <select name="domain_id" id="editTrfDomainId" class="form-select fs-7" required>
                                @foreach ($domains as $dom)<option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Method</label>
                                <select name="method" id="editTrfMethod" class="form-select fs-7">
                                    <option value="GET">GET</option><option value="POST">POST</option><option value="PUT">PUT</option><option value="DELETE">DELETE</option>
                                </select>
                            </div>
                            <div class="col-md-8"><label class="form-label fs-7 fw-semibold">Endpoint Path</label><input type="text" name="endpoint_path" id="editTrfPath" class="form-control fs-7 font-monospace" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Req / 24h</label><input type="number" name="requests_24h" id="editTrfReq" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Latency (ms)</label><input type="number" name="avg_latency_ms" id="editTrfLat" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">BW (GB/24h)</label><input type="number" step="0.1" name="bandwidth_gb_24h" id="editTrfBw" class="form-control fs-7" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">2xx %</label><input type="number" step="0.01" name="status_2xx_pct" id="editTrf2xx" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">4xx %</label><input type="number" step="0.01" name="status_4xx_pct" id="editTrf4xx" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">5xx %</label><input type="number" step="0.01" name="status_5xx_pct" id="editTrf5xx" class="form-control fs-7" required></div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('monitoring.traffic.async') }}";

    function loadTrafficAsync() {
        const slug = $('#projectDomainSelect').val() || 'all';
        const label = $('#projectDomainSelect option:selected').text().trim();
        $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
        AppApi.loadHtml(asyncUrl, { domain_slug: slug }, '#monitoringTrafficAsyncContainer');
    }

    loadTrafficAsync();
    $('#projectDomainSelect').on('change', loadTrafficAsync);

    AppApi.bindCrud({
        addForm: '#addTrafficForm',
        addModal: '#addTrafficModal',
        editForm: '#editTrafficForm',
        editModal: '#editTrafficModal',
        onReload: loadTrafficAsync
    });

    $(document).on('click', '.btn-edit-traffic', function () {
        const btn = $(this);
        $('#editTrafficForm').attr('action', "{{ url('monitoring/api-data/traffic') }}/" + btn.data('id'));
        $('#editTrfDomainId').val(btn.data('domain-id'));
        $('#editTrfMethod').val(btn.data('method'));
        $('#editTrfPath').val(btn.data('path'));
        $('#editTrfReq').val(btn.data('req'));
        $('#editTrfLat').val(btn.data('lat'));
        $('#editTrfBw').val(btn.data('bw'));
        $('#editTrf2xx').val(btn.data('s2xx'));
        $('#editTrf4xx').val(btn.data('s4xx'));
        $('#editTrf5xx').val(btn.data('s5xx'));
    });

    $(document).on('submit', '.form-monitoring-action', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm') || 'Lanjutkan aksi ini?';
        const exec = () => $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => { loadTrafficAsync(); if (window.showAppToast) window.showAppToast(res.message || 'Berhasil.', 'success'); },
            error: (xhr) => { if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal.', 'danger'); }
        });
        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: form.data('title') || 'Konfirmasi', confirmText: form.data('confirm-text') || 'Ya' }).then((ok) => { if (ok) exec(); });
        } else if (confirm(msg)) { exec(); }
    });
});
</script>
@endpush
