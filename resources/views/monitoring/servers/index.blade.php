@extends('layouts.app')

@php
    $pageTitle = 'Project Domain Server & Node Specs - Syncboard';
    $currentPage = 'monitoring-servers';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-server fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Domain Server &amp; Node Specs</h1>
            <span class="text-muted fs-7">Alokasi vCPU, RAM, Storage, utilisasi resource, dan status node per domain proyek</span>
        </div>
    </div>
    @can('monitoring.servers.create')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addServerModal">
            <i class="fa-solid fa-plus"></i> Tambah Server Node
        </button>
    @endcan
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    <div id="monitoringServersAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat inventory node server...</div>
        </div>
    </div>
</div>

@can('monitoring.servers.create')
    <div class="modal fade" id="addServerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Tambah Server Node</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addServerForm" action="{{ route('monitoring.servers.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain <span class="text-danger">*</span></label>
                            <select name="domain_id" class="form-select fs-7" required>
                                @foreach ($domains as $dom)
                                    <option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Node Name <span class="text-danger">*</span></label>
                                <input type="text" name="node_name" class="form-control fs-7 font-monospace" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Host IP</label>
                                <input type="text" name="host_ip" class="form-control fs-7 font-monospace" placeholder="10.16.8.30">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">Region</label>
                                <input type="text" name="region" class="form-control fs-7" value="JKT-DC1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-semibold">OS / Stack</label>
                                <input type="text" name="os_stack" class="form-control fs-7" value="Ubuntu 24.04 / PHP 8.3">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">vCPU</label><input type="number" name="vcpu" class="form-control fs-7" value="8" min="1" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">RAM (GB)</label><input type="number" name="ram_gb" class="form-control fs-7" value="32" min="1" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Storage (TB)</label><input type="number" step="0.1" name="storage_tb" class="form-control fs-7" value="0.5" min="0.1" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">CPU %</label><input type="number" step="0.1" name="cpu_usage_pct" class="form-control fs-7" value="25"></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">RAM %</label><input type="number" step="0.1" name="ram_usage_pct" class="form-control fs-7" value="40"></div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Status</label>
                                <select name="status" class="form-select fs-7">
                                    <option value="online">Online</option>
                                    <option value="warning">Warning</option>
                                    <option value="offline">Offline</option>
                                </select>
                            </div>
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

@can('monitoring.servers.update')
    <div class="modal fade" id="editServerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Edit Server Node</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editServerForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain <span class="text-danger">*</span></label>
                            <select name="domain_id" id="editSrvDomainId" class="form-select fs-7" required>
                                @foreach ($domains as $dom)
                                    <option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Node Name</label><input type="text" name="node_name" id="editSrvName" class="form-control fs-7 font-monospace" required></div>
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Host IP</label><input type="text" name="host_ip" id="editSrvIp" class="form-control fs-7 font-monospace"></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">vCPU</label><input type="number" name="vcpu" id="editSrvVcpu" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">RAM (GB)</label><input type="number" name="ram_gb" id="editSrvRam" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Storage (TB)</label><input type="number" step="0.1" name="storage_tb" id="editSrvDisk" class="form-control fs-7" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">CPU %</label><input type="number" step="0.1" name="cpu_usage_pct" id="editSrvCpuUse" class="form-control fs-7"></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">RAM %</label><input type="number" step="0.1" name="ram_usage_pct" id="editSrvRamUse" class="form-control fs-7"></div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Status</label>
                                <select name="status" id="editSrvStatus" class="form-select fs-7">
                                    <option value="online">Online</option>
                                    <option value="warning">Warning</option>
                                    <option value="offline">Offline</option>
                                </select>
                            </div>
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
    const asyncUrl = "{{ route('monitoring.servers.async') }}";

    function loadServersAsync() {
        const slug = $('#projectDomainSelect').val() || 'all';
        const label = $('#projectDomainSelect option:selected').text().trim();
        $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
        AppApi.loadHtml(asyncUrl, { domain_slug: slug }, '#monitoringServersAsyncContainer');
    }

    loadServersAsync();
    $('#projectDomainSelect').on('change', loadServersAsync);

    AppApi.bindCrud({
        addForm: '#addServerForm',
        addModal: '#addServerModal',
        editForm: '#editServerForm',
        editModal: '#editServerModal',
        onReload: loadServersAsync
    });

    $(document).on('click', '.btn-edit-server', function () {
        const btn = $(this);
        $('#editServerForm').attr('action', "{{ url('monitoring/api-data/servers') }}/" + btn.data('id'));
        $('#editSrvDomainId').val(btn.data('domain-id'));
        $('#editSrvName').val(btn.data('name'));
        $('#editSrvIp').val(btn.data('ip'));
        $('#editSrvVcpu').val(btn.data('vcpu'));
        $('#editSrvRam').val(btn.data('ram'));
        $('#editSrvDisk').val(btn.data('disk'));
        $('#editSrvCpuUse').val(btn.data('cpu-use'));
        $('#editSrvRamUse').val(btn.data('ram-use'));
        $('#editSrvStatus').val(btn.data('status'));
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
            success: (res) => {
                loadServersAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Berhasil.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal.', 'danger');
            }
        });
        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: form.data('title') || 'Konfirmasi', confirmText: form.data('confirm-text') || 'Ya' }).then((ok) => { if (ok) exec(); });
        } else if (confirm(msg)) {
            exec();
        }
    });
});
</script>
@endpush
