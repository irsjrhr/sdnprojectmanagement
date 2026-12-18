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
                                <option value="GET">GET</option>
                                <option value="POST">POST</option>
                                <option value="PUT">PUT</option>
                                <option value="DELETE">DELETE</option>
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

<!-- Modal: Test API Endpoint Request -->
<div class="modal fade" id="testTrafficModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-paper-plane text-primary me-2"></i>Test API Endpoint Request</h5>
                    <div class="mt-1 d-flex align-items-center gap-2">
                        <span id="testTrfMethodBadge" class="badge bg-primary-subtle text-primary border font-monospace">GET</span>
                        <span id="testTrfTargetUrl" class="fs-8 font-monospace text-muted">-</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="testTrafficForm" method="POST">
                @csrf
                <input type="hidden" name="headers_json" id="testTrfHeadersJson">
                <input type="hidden" name="payload_json" id="testTrfPayloadJson">
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fs-7 fw-semibold mb-0">Headers</label>
                            <button type="button" id="btnAddTestHeaderRow" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1 fs-8">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Header
                            </button>
                        </div>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm align-middle mb-0 fs-8" id="testTrfHeadersTable">
                                <thead class="table-light text-muted">
                                    <tr>
                                        <th style="width: 42%;">Key</th>
                                        <th style="width: 48%;">Value</th>
                                        <th style="width: 10%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div id="testTrfPayloadGroup">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fs-7 fw-semibold mb-0">Request Payload / Body</label>
                            <button type="button" id="btnAddTestPayloadRow" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1 fs-8">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Field
                            </button>
                        </div>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm align-middle mb-0 fs-8" id="testTrfPayloadTable">
                                <thead class="table-light text-muted">
                                    <tr>
                                        <th style="width: 42%;">Key</th>
                                        <th style="width: 48%;">Value</th>
                                        <th style="width: 10%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div id="testTrfResultBox" class="d-none border rounded-3 p-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold fs-8 text-uppercase text-muted">Response Output</span>
                            <span id="testTrfResultStatus" class="badge font-monospace">-</span>
                        </div>
                        <pre id="testTrfResultBody" class="mb-0 fs-8 font-monospace" style="max-height: 220px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" id="btnSubmitTestTraffic" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-play me-1"></i> Kirim Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Detail Latency Endpoint -->
<div class="modal fade" id="trafficLatencyDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-gauge-high text-info me-2"></i>Detail Latency Endpoint</h5>
                    <div class="mt-1 d-flex align-items-center gap-2">
                        <span id="latDetMethod" class="badge bg-primary-subtle text-primary border font-monospace">GET</span>
                        <span id="latDetTarget" class="fs-8 font-monospace text-muted">-</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 d-flex flex-column gap-3">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="fs-8 text-muted text-uppercase fw-bold">Avg Latency</div>
                            <div class="h4 fw-extrabold mb-1 font-monospace" id="latDetAvg">0 ms</div>
                            <span id="latDetTier" class="badge fs-9">-</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="fs-8 text-muted text-uppercase fw-bold">Traffic (24h)</div>
                            <div class="h5 fw-extrabold mb-1 font-monospace" id="latDetReq">0</div>
                            <div class="fs-9 text-muted">Bandwidth: <span id="latDetBw">0</span> GB</div>
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3">
                    <div class="fs-8 fw-bold text-uppercase text-muted mb-2">Estimasi Breakdown Latency</div>
                    <div class="d-flex justify-content-between fs-8 mb-1"><span>DNS &amp; TCP Handshake (~15%)</span><span class="font-monospace fw-semibold" id="latDetDns">0 ms</span></div>
                    <div class="d-flex justify-content-between fs-8 mb-1"><span>TLS Negotiation (~20%)</span><span class="font-monospace fw-semibold" id="latDetTls">0 ms</span></div>
                    <div class="d-flex justify-content-between fs-8"><span>Server Processing / TTFB (~65%)</span><span class="font-monospace fw-semibold" id="latDetTtfb">0 ms</span></div>
                </div>

                <div class="border rounded-3 p-3">
                    <div class="fs-8 fw-bold text-uppercase text-muted mb-2">Distribusi Status HTTP</div>
                    <div class="d-flex justify-content-between fs-8">
                        <span class="text-success fw-semibold">2xx: <span id="latDet2xx">0%</span></span>
                        <span class="text-warning fw-semibold">4xx: <span id="latDet4xx">0%</span></span>
                        <span class="text-danger fw-semibold">5xx: <span id="latDet5xx">0%</span></span>
                    </div>
                </div>

                <div class="fs-9 text-muted text-end">Terakhir diperbarui: <span id="latDetUpdated">-</span></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function() {
        const asyncUrl = "{{ route('monitoring.traffic.async') }}";

        function loadTrafficAsync() {
            const slug = $('#projectDomainSelect').val() || 'all';
            const label = $('#projectDomainSelect option:selected').text().trim();
            $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
            AppApi.loadHtml(asyncUrl, {
                domain_slug: slug
            }, '#monitoringTrafficAsyncContainer');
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

        $(document).on('click', '.btn-edit-traffic', function() {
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

        $(document).on('submit', '.form-monitoring-action', function(e) {
            e.preventDefault();
            const form = $(this);
            const msg = form.data('confirm') || 'Lanjutkan aksi ini?';
            const exec = () => $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: (res) => {
                    loadTrafficAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Berhasil.', 'success');
                },
                error: (xhr) => {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal.', 'danger');
                }
            });
            if (typeof window.appConfirm === 'function') {
                window.appConfirm(msg, {
                    title: form.data('title') || 'Konfirmasi',
                    confirmText: form.data('confirm-text') || 'Ya'
                }).then((ok) => {
                    if (ok) exec();
                });
            } else if (confirm(msg)) {
                exec();
            }
        });

        function appendKvRow(tableSelector, key = '', val = '') {
            const safeKey = $('<div>').text(key).html();
            const safeVal = $('<div>').text(val).html();
            $(tableSelector + ' tbody').append(
                `<tr>
                    <td><input type="text" class="form-control form-control-sm font-monospace kv-key" placeholder="Key" value="${safeKey}"></td>
                    <td><input type="text" class="form-control form-control-sm font-monospace kv-val" placeholder="Value" value="${safeVal}"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-light text-danger border btn-remove-kv-row" title="Hapus"><i class="fa-solid fa-xmark"></i></button></td>
                </tr>`
            );
        }

        function serializeKvTable(tableSelector) {
            const obj = {};
            $(tableSelector + ' tbody tr').each(function () {
                const k = $(this).find('.kv-key').val().trim();
                const v = $(this).find('.kv-val').val();
                if (k !== '') obj[k] = v;
            });
            return JSON.stringify(obj);
        }

        $('#btnAddTestHeaderRow').on('click', () => appendKvRow('#testTrfHeadersTable'));
        $('#btnAddTestPayloadRow').on('click', () => appendKvRow('#testTrfPayloadTable'));
        $(document).on('click', '.btn-remove-kv-row', function () {
            $(this).closest('tr').remove();
        });

        $(document).on('click', '.btn-test-traffic', function() {
            const btn = $(this);
            const id = btn.data('id');
            const method = String(btn.data('method') || 'GET').toUpperCase();
            const fqdn = btn.data('fqdn') || '';
            const path = '/' + String(btn.data('path') || '').replace(/^\/+/, '');

            $('#testTrafficForm').attr('action', "{{ url('monitoring/api-data/traffic') }}/" + id + "/test-request");
            $('#testTrfMethodBadge').text(method);
            $('#testTrfTargetUrl').text('https://' + fqdn + path);

            $('#testTrfHeadersTable tbody').empty();
            const lastHeaders = btn.data('last-headers');
            if (lastHeaders && typeof lastHeaders === 'object' && Object.keys(lastHeaders).length > 0) {
                Object.entries(lastHeaders).forEach(([k, v]) => appendKvRow('#testTrfHeadersTable', k, String(v ?? '')));
            } else {
                appendKvRow('#testTrfHeadersTable', 'Accept', 'application/json');
                appendKvRow('#testTrfHeadersTable', 'Content-Type', 'application/json');
            }

            $('#testTrfPayloadTable tbody').empty();
            const lastPayload = btn.data('last-payload');
            if (lastPayload && typeof lastPayload === 'object' && Object.keys(lastPayload).length > 0) {
                Object.entries(lastPayload).forEach(([k, v]) => appendKvRow('#testTrfPayloadTable', k, typeof v === 'object' ? JSON.stringify(v) : String(v ?? '')));
            } else {
                appendKvRow('#testTrfPayloadTable', '', '');
            }

            const lastBody = btn.data('last-body');
            const lastStatus = btn.data('last-status');
            const lastTested = btn.data('last-tested');
            if (lastBody || lastTested) {
                $('#testTrfResultBox').removeClass('d-none');
                if (Number(lastStatus) >= 200 && Number(lastStatus) < 300) {
                    $('#testTrfResultStatus').attr('class', 'badge bg-success-subtle text-success border font-monospace')
                        .text('Last HTTP ' + lastStatus + (lastTested ? ' • ' + lastTested : ''));
                } else {
                    $('#testTrfResultStatus').attr('class', 'badge bg-danger-subtle text-danger border font-monospace')
                        .text((Number(lastStatus) > 0 ? 'Last HTTP ' + lastStatus : 'Last FAILED') + (lastTested ? ' • ' + lastTested : ''));
                }
                let formatted = String(lastBody || '');
                try { formatted = JSON.stringify(JSON.parse(formatted), null, 2); } catch (_) {}
                $('#testTrfResultBody').text(formatted);
            } else {
                $('#testTrfResultBox').addClass('d-none');
            }

            if (method === 'GET') {
                $('#testTrfPayloadGroup').addClass('d-none');
            } else {
                $('#testTrfPayloadGroup').removeClass('d-none');
            }
        });

        $(document).on('submit', '#testTrafficForm', function(e) {
            e.preventDefault();
            const form = $(this);
            $('#testTrfHeadersJson').val(serializeKvTable('#testTrfHeadersTable'));
            $('#testTrfPayloadJson').val(serializeKvTable('#testTrfPayloadTable'));
            const submitBtn = $('#btnSubmitTestTraffic');
            submitBtn.prop('disabled', true);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: (res) => {
                    loadTrafficAsync();
                    const d = res.data || {};
                    $('#testTrfResultBox').removeClass('d-none');
                    $('#testTrfResultStatus').attr('class', 'badge bg-success-subtle text-success border font-monospace')
                        .text('HTTP ' + (d.http_status || 200) + ' (' + (d.latency_ms || 0) + ' ms)');
                    let bodyText = d.response_body || res.message || '';
                    try {
                        bodyText = JSON.stringify(JSON.parse(bodyText), null, 2);
                    } catch (_) {}
                    $('#testTrfResultBody').text(bodyText);
                    if (window.showAppToast) window.showAppToast(res.message || 'Test request berhasil.', 'success');
                },
                error: (xhr) => {
                    loadTrafficAsync();
                    const msg = xhr.responseJSON?.message || 'Test request gagal.';
                    $('#testTrfResultBox').removeClass('d-none');
                    $('#testTrfResultStatus').attr('class', 'badge bg-danger-subtle text-danger border font-monospace').text('FAILED');
                    $('#testTrfResultBody').text(msg);
                    if (window.showAppToast) window.showAppToast(msg, 'danger');
                },
                complete: () => submitBtn.prop('disabled', false)
            });
        });

        $(document).on('click', '.btn-detail-traffic-latency', function() {
            const btn = $(this);
            const lat = Number(btn.data('lat') || 0);
            const method = String(btn.data('method') || 'GET').toUpperCase();
            const fqdn = btn.data('fqdn') || '-';
            const path = '/' + String(btn.data('path') || '').replace(/^\/+/, '');

            $('#latDetMethod').text(method);
            $('#latDetTarget').text(fqdn + path);
            $('#latDetAvg').text(lat + ' ms');
            $('#latDetReq').text(Number(btn.data('req') || 0).toLocaleString());
            $('#latDetBw').text(btn.data('bw') || '0.00');
            $('#latDet2xx').text((btn.data('s2xx') || '0.00') + '%');
            $('#latDet4xx').text((btn.data('s4xx') || '0.00') + '%');
            $('#latDet5xx').text((btn.data('s5xx') || '0.00') + '%');
            $('#latDetUpdated').text(btn.data('updated') || '-');

            $('#latDetDns').text(Math.max(1, Math.round(lat * 0.15)) + ' ms');
            $('#latDetTls').text(Math.max(1, Math.round(lat * 0.20)) + ' ms');
            $('#latDetTtfb').text(Math.max(1, Math.round(lat * 0.65)) + ' ms');

            const tierEl = $('#latDetTier');
            if (lat <= 100) {
                tierEl.attr('class', 'badge bg-success-subtle text-success border fs-9').text('Fast (< 100 ms)');
            } else if (lat <= 300) {
                tierEl.attr('class', 'badge bg-warning-subtle text-warning-emphasis border fs-9').text('Moderate (100 - 300 ms)');
            } else {
                tierEl.attr('class', 'badge bg-danger-subtle text-danger border fs-9').text('Slow (> 300 ms)');
            }
        });
    });
</script>
@endpush