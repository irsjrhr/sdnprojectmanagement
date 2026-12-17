@extends('layouts.app')

@php
    $pageTitle = 'Project Domain Database Tables - Syncboard';
    $currentPage = 'monitoring-database';
    $currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-database fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Project Domain Database &amp; Table Metrics</h1>
            <span class="text-muted fs-7">Real-time table sizes, row counts, storage engine, indexes, and IOPS per project domain</span>
        </div>
    </div>
    @can('monitoring.database.create')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addDbModal">
            <i class="fa-solid fa-plus"></i> Tambah Inventory Tabel
        </button>
    @endcan
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    <div id="monitoringDbAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat inventory database...</div>
        </div>
    </div>
</div>

@can('monitoring.database.create')
    <div class="modal fade" id="addDbModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Tambah Inventory Tabel Database</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addDbForm" action="{{ route('monitoring.database.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain <span class="text-danger">*</span></label>
                            <select name="domain_id" class="form-select fs-7" required>
                                @foreach ($domains as $dom)<option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Schema</label><input type="text" name="schema_name" class="form-control fs-7 font-monospace" value="dbo" required></div>
                            <div class="col-md-8"><label class="form-label fs-7 fw-semibold">Table Name <span class="text-danger">*</span></label><input type="text" name="table_name" class="form-control fs-7 font-monospace" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Engine</label><input type="text" name="engine" class="form-control fs-7" value="SQL Server" required></div>
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Row Count</label><input type="number" name="row_count" class="form-control fs-7" value="1000" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Data (MB)</label><input type="number" step="0.1" name="data_size_mb" class="form-control fs-7" value="50" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Index (MB)</label><input type="number" step="0.1" name="index_size_mb" class="form-control fs-7" value="10" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">IOPS</label><input type="number" name="iops" class="form-control fs-7" value="150" required></div>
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

@can('monitoring.database.update')
    <div class="modal fade" id="editDbModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Edit Inventory Tabel Database</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editDbForm" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Domain</label>
                            <select name="domain_id" id="editDbDomainId" class="form-select fs-7" required>
                                @foreach ($domains as $dom)<option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Schema</label><input type="text" name="schema_name" id="editDbSchema" class="form-control fs-7 font-monospace" required></div>
                            <div class="col-md-8"><label class="form-label fs-7 fw-semibold">Table Name</label><input type="text" name="table_name" id="editDbTable" class="form-control fs-7 font-monospace" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Engine</label><input type="text" name="engine" id="editDbEngine" class="form-control fs-7" required></div>
                            <div class="col-md-6"><label class="form-label fs-7 fw-semibold">Row Count</label><input type="number" name="row_count" id="editDbRows" class="form-control fs-7" required></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Data (MB)</label><input type="number" step="0.1" name="data_size_mb" id="editDbDataMb" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">Index (MB)</label><input type="number" step="0.1" name="index_size_mb" id="editDbIdxMb" class="form-control fs-7" required></div>
                            <div class="col-md-4"><label class="form-label fs-7 fw-semibold">IOPS</label><input type="number" name="iops" id="editDbIops" class="form-control fs-7" required></div>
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
    const asyncUrl = "{{ route('monitoring.database.async') }}";

    function loadDbAsync() {
        const slug = $('#projectDomainSelect').val() || 'all';
        const label = $('#projectDomainSelect option:selected').text().trim();
        $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
        AppApi.loadHtml(asyncUrl, { domain_slug: slug }, '#monitoringDbAsyncContainer');
    }

    loadDbAsync();
    $('#projectDomainSelect').on('change', loadDbAsync);

    AppApi.bindCrud({
        addForm: '#addDbForm',
        addModal: '#addDbModal',
        editForm: '#editDbForm',
        editModal: '#editDbModal',
        onReload: loadDbAsync
    });

    $(document).on('click', '.btn-edit-db', function () {
        const btn = $(this);
        $('#editDbForm').attr('action', "{{ url('monitoring/api-data/database') }}/" + btn.data('id'));
        $('#editDbDomainId').val(btn.data('domain-id'));
        $('#editDbSchema').val(btn.data('schema'));
        $('#editDbTable').val(btn.data('table'));
        $('#editDbEngine').val(btn.data('engine'));
        $('#editDbRows').val(btn.data('rows'));
        $('#editDbDataMb').val(btn.data('data-mb'));
        $('#editDbIdxMb').val(btn.data('idx-mb'));
        $('#editDbIops').val(btn.data('iops'));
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
            success: (res) => { loadDbAsync(); if (window.showAppToast) window.showAppToast(res.message || 'Berhasil.', 'success'); },
            error: (xhr) => { if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal.', 'danger'); }
        });
        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: form.data('title') || 'Konfirmasi', confirmText: form.data('confirm-text') || 'Ya' }).then((ok) => { if (ok) exec(); });
        } else if (confirm(msg)) { exec(); }
    });
});
</script>
@endpush
