@extends('layouts.app')

@php
    $pageTitle = 'Project Domains & SSL Certificates - Syncboard';
    $currentPage = 'monitoring-domains';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-globe fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Domains &amp; SSL Certificates</h1>
            <span class="text-muted fs-7">Kelola registry FQDN, relasi proyek workspace, status ping, dan masa berlaku sertifikat TLS/SSL</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterDomainSearch" class="form-control fs-7" placeholder="Cari FQDN / label...">
        </div>
        <button type="button" id="btnSyncWorkspaceDomains" class="btn btn-outline-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2">
            <i class="fa-solid fa-arrows-rotate"></i> Sync dari Workspace
        </button>
        @can('monitoring.domains.create')
            <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addDomainModal">
                <i class="fa-solid fa-plus"></i> Tambah Domain
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains, 'showScanSsl' => true])

    <div id="monitoringDomainsAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar Domain &amp; SSL...</div>
        </div>
    </div>
</div>

<!-- Modal: View SSL Certificate Details -->
<div class="modal fade" id="certDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-shield-halved text-success me-2"></i>SSL Certificate Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 d-flex flex-column gap-2 fs-7">
                <div class="d-flex justify-content-between"><span class="text-muted">FQDN</span><span class="fw-bold font-monospace" id="certFqdn">-</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Issuer</span><span class="fw-semibold" id="certIssuer">-</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">TLS Version</span><span class="badge bg-success-subtle text-success" id="certTls">-</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Expires At</span><span class="font-monospace" id="certExpires">-</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Gateway / WAF</span><span id="certGateway">-</span></div>
            </div>
        </div>
    </div>
</div>

@can('monitoring.domains.create')
    <div class="modal fade" id="addDomainModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Tambah Project Domain</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addDomainForm" action="{{ route('monitoring.domains.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">FQDN <span class="text-danger">*</span></label>
                            <input type="text" name="fqdn" class="form-control fs-7 font-monospace" placeholder="api.sdn.internal" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Label Aplikasi</label>
                                <input type="text" name="app_label" class="form-control fs-7" placeholder="Portal SDN">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Source Project Code (Opsional)</label>
                                <input type="text" name="source_project_code" class="form-control fs-7 font-monospace" placeholder="mis. PRJ-KBP">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Environment</label>
                                <select name="environment" class="form-select fs-7">
                                    <option value="Production">Production</option>
                                    <option value="Staging">Staging</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">TLS Version</label>
                                <input type="text" name="tls_version" class="form-control fs-7" value="TLS 1.3">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">SSL Expired</label>
                                <input type="date" name="ssl_expires_at" class="form-control fs-7" value="{{ now()->addDays(90)->toDateString() }}">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Gateway</label>
                                <input type="text" name="gateway_type" class="form-control fs-7" value="Nginx Ingress">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">SSL Issuer</label>
                                <input type="text" name="ssl_issuer" class="form-control fs-7" value="Let's Encrypt R3">
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="waf_enabled" value="1" id="addDomWaf" checked>
                            <label class="form-check-label fs-7 fw-semibold" for="addDomWaf">WAF Aktif</label>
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

@can('monitoring.domains.update')
    <div class="modal fade" id="editDomainModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Edit Project Domain</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editDomainForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">FQDN <span class="text-danger">*</span></label>
                            <input type="text" name="fqdn" id="editDomFqdn" class="form-control fs-7 font-monospace" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Label Aplikasi</label>
                                <input type="text" name="app_label" id="editDomLabel" class="form-control fs-7">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Source Project Code</label>
                                <input type="text" name="source_project_code" id="editDomSourceCode" class="form-control fs-7 font-monospace">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Status Node</label>
                                <select name="node_status" id="editDomStatus" class="form-select fs-7">
                                    <option value="online">Online</option>
                                    <option value="degraded">Degraded</option>
                                    <option value="offline">Offline</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">TLS Version</label>
                                <input type="text" name="tls_version" id="editDomTls" class="form-control fs-7">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">SSL Expired</label>
                                <input type="date" name="ssl_expires_at" id="editDomExpires" class="form-control fs-7">
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="waf_enabled" value="1" id="editDomWaf">
                            <label class="form-check-label fs-7 fw-semibold" for="editDomWaf">WAF Aktif</label>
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

<!-- Modal: Delete Domain Impact Analysis -->
<div class="modal fade" id="deleteDomainImpactModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3 bg-danger-subtle">
                <h5 class="modal-title fw-bold mb-0 text-danger">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Analisis Resiko Hapus Domain
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="fs-7 text-dark mb-3">
                    Menghapus domain <strong id="delDomImpactFqdn" class="font-monospace"></strong> akan ikut menghapus seluruh resource terkait di bawah ini:
                </p>
                <ul class="list-group list-group-flush border rounded-3 fs-7 mb-3">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-server text-primary me-2"></i>Server Nodes (<code>monitoring_servers</code>)</span>
                        <span class="badge bg-danger rounded-pill font-monospace" id="delDomImpServers">0</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-database text-warning me-2"></i>Database Tables (<code>monitoring_databases</code>)</span>
                        <span class="badge bg-danger rounded-pill font-monospace" id="delDomImpDatabases">0</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-wave-square text-info me-2"></i>Traffic Endpoints (<code>monitoring_traffic_endpoints</code>)</span>
                        <span class="badge bg-danger rounded-pill font-monospace" id="delDomImpEndpoints">0</span>
                    </li>
                </ul>
                <div class="alert alert-warning rounded-3 fs-8 mb-0 py-2">
                    <i class="fa-solid fa-circle-info me-1"></i> Penghapusan bersifat permanen (Hard Delete) dan tetap tercatat di <code>log_models</code>.
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                <form id="confirmDeleteDomainForm" method="POST" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-trash me-1"></i> Ya, Hapus Domain &amp; Child
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('monitoring.domains.async') }}";

    function loadDomainsAsync() {
        const slug = $('#projectDomainSelect').val() || 'all';
        const label = $('#projectDomainSelect option:selected').text().trim();
        $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
        AppApi.loadHtml(asyncUrl, {
            domain_slug: slug,
            search: $('#filterDomainSearch').val() || ''
        }, '#monitoringDomainsAsyncContainer');
    }

    loadDomainsAsync();

    let timer = null;
    $('#filterDomainSearch').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(loadDomainsAsync, 300);
    });
    $('#projectDomainSelect').on('change', loadDomainsAsync);

    AppApi.bindCrud({
        addForm: '#addDomainForm',
        addModal: '#addDomainModal',
        editForm: '#editDomainForm',
        editModal: '#editDomainModal',
        onReload: loadDomainsAsync
    });

    $(document).on('click', '.btn-edit-domain', function () {
        const btn = $(this);
        $('#editDomainForm').attr('action', "{{ url('monitoring/api-data/domains') }}/" + btn.data('id'));
        $('#editDomFqdn').val(btn.data('fqdn'));
        $('#editDomLabel').val(btn.data('label') || '');
        $('#editDomSourceCode').val(btn.data('source-code') || '');
        $('#editDomStatus').val(btn.data('status'));
        $('#editDomTls').val(btn.data('tls'));
        $('#editDomExpires').val(btn.data('expires') || '');
        $('#editDomWaf').prop('checked', Boolean(Number(btn.data('waf'))));
    });

    $(document).on('click', '.btn-view-cert', function () {
        const btn = $(this);
        $('#certFqdn').text(btn.data('fqdn'));
        $('#certIssuer').text(btn.data('issuer') || '-');
        $('#certTls').text(btn.data('tls') || 'TLS 1.3');
        $('#certExpires').text(btn.data('expires') || '-');
        $('#certGateway').text((btn.data('gateway') || '-') + (Number(btn.data('waf')) ? ' (WAF ON)' : ''));
    });

    $(document).on('click', '.btn-ping-domain', function () {
        const id = $(this).data('id');
        $.ajax({
            url: "{{ url('monitoring/api-data/domains') }}/" + id + "/ping",
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadDomainsAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Ping selesai.', 'success');
            },
            error: (xhr) => {
                loadDomainsAsync();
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
                loadDomainsAsync();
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
                loadDomainsAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Sinkronisasi berhasil.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Sinkronisasi gagal.', 'danger');
            }
        });
    });

    $(document).on('click', '.btn-delete-domain-impact', function () {
        const btn = $(this);
        const id = btn.data('id');
        const fqdn = btn.data('fqdn');

        $('#delDomImpactFqdn').text(fqdn || '-');
        $('#delDomImpServers').text('...');
        $('#delDomImpDatabases').text('...');
        $('#delDomImpEndpoints').text('...');
        $('#confirmDeleteDomainForm').attr('action', "{{ url('monitoring/api-data/domains') }}/" + id);

        const modalEl = document.getElementById('deleteDomainImpactModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        $.get("{{ url('monitoring/api-data/domains') }}/" + id + "/delete-impact")
            .done((res) => {
                const imp = res?.data?.impact || {};
                $('#delDomImpServers').text(imp.servers ?? 0);
                $('#delDomImpDatabases').text(imp.databases ?? 0);
                $('#delDomImpEndpoints').text(imp.traffic_endpoints ?? 0);
            });
    });

    $(document).on('submit', '#confirmDeleteDomainForm', function (e) {
        e.preventDefault();
        const form = $(this);
        if (form.data('submitting')) {
            return;
        }
        form.data('submitting', true);
        const submitBtn = form.find('button[type="submit"]');
        submitBtn.prop('disabled', true);

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteDomainImpactModal')).hide();
                $('#projectDomainSelect').val('all');
                loadDomainsAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Domain dan child resource berhasil dihapus.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menghapus domain.', 'danger');
            },
            complete: () => {
                form.data('submitting', false);
                submitBtn.prop('disabled', false);
            }
        });
    });

    $(document).on('submit', '.form-monitoring-action', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm') || 'Lanjutkan aksi ini?';
        const title = form.data('title') || 'Konfirmasi';
        const confirmText = form.data('confirm-text') || 'Ya, Lanjutkan';

        const exec = () => $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadDomainsAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Berhasil diproses.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal memproses.', 'danger');
            }
        });

        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: title, confirmText: confirmText }).then((ok) => { if (ok) exec(); });
        } else if (confirm(msg)) {
            exec();
        }
    });
});
</script>
@endpush
