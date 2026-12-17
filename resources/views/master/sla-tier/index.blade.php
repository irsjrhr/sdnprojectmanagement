@extends('layouts.app')

@php
    $pageTitle = 'Master SLA Tier - Syncboard';
    $currentPage = 'master-sla-tier';
    $currentModule = 'master';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid fa-stopwatch-20 fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Master SLA Tier</h1>
            <span class="text-muted fs-7">Standar global tingkat prioritas, target jam, dan ambang batas At Risk</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="width: 220px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
            <input type="text" id="filterSlaTierSearch" class="form-control fs-7" placeholder="Cari kode / nama tier...">
        </div>
        <select id="filterSlaTierStatus" class="form-select fs-7" style="width: 145px;">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
            <option value="deleted">Terhapus</option>
        </select>
        <select id="filterSlaTierPerPage" class="form-select fs-7" style="width: 110px;">
            <option value="10">10 / hal</option>
            <option value="25">25 / hal</option>
            <option value="50">50 / hal</option>
        </select>
        <button type="button" id="btnResetSlaTierFilter" class="btn btn-light border fs-7" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>
        @can('master.sla-tier.create')
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSlaTierModal">
                <i class="fa-solid fa-plus"></i> Tambah SLA Tier
            </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div id="slaTierAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar Master SLA Tier...</div>
        </div>
    </div>
</div>

@can('master.sla-tier.create')
    <div class="modal fade" id="addSlaTierModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Tambah Master SLA Tier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addSlaTierForm" action="{{ route('master.sla-tier.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="form-label fs-7 fw-semibold">Kode Tier <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control fs-7 font-monospace text-uppercase" placeholder="mis. CRITICAL" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fs-7 fw-semibold">Nama Tier <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control fs-7" placeholder="mis. Critical" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Target (Jam) <span class="text-danger">*</span></label>
                                <input type="number" name="default_target_hours" class="form-control fs-7" value="24" min="1" max="8760" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">At Risk (Jam) <span class="text-danger">*</span></label>
                                <input type="number" name="default_at_risk_hours" class="form-control fs-7" value="6" min="1" max="720" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Target % <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="default_compliance_pct" class="form-control fs-7" value="95.00" min="1" max="100" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Warna Hex</label>
                                <input type="color" name="color_hex" class="form-control form-control-color w-100" value="#2563eb">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" class="form-control fs-7" value="5" min="0" max="999">
                            </div>
                            <div class="col-md-4 d-flex align-items-end pb-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addSlaTierActive" checked>
                                    <label class="form-check-label fs-7 fw-semibold" for="addSlaTierActive">Aktif</label>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fs-7 fw-semibold">Badge Class (Bootstrap)</label>
                            <input type="text" name="badge_class" class="form-control fs-7 font-monospace" value="bg-primary-subtle text-primary border border-primary-subtle">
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

@can('master.sla-tier.update')
    <div class="modal fade" id="editSlaTierModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold mb-0">Edit Master SLA Tier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editSlaTierForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4 d-flex flex-column gap-3">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="form-label fs-7 fw-semibold">Kode Tier <span class="text-danger">*</span></label>
                                <input type="text" name="code" id="editSlaTierCode" class="form-control fs-7 font-monospace text-uppercase" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fs-7 fw-semibold">Nama Tier <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="editSlaTierName" class="form-control fs-7" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Target (Jam) <span class="text-danger">*</span></label>
                                <input type="number" name="default_target_hours" id="editSlaTierTarget" class="form-control fs-7" min="1" max="8760" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">At Risk (Jam) <span class="text-danger">*</span></label>
                                <input type="number" name="default_at_risk_hours" id="editSlaTierRisk" class="form-control fs-7" min="1" max="720" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Target % <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="default_compliance_pct" id="editSlaTierPct" class="form-control fs-7" min="1" max="100" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Warna Hex</label>
                                <input type="color" name="color_hex" id="editSlaTierColor" class="form-control form-control-color w-100">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" id="editSlaTierSort" class="form-control fs-7" min="0" max="999">
                            </div>
                            <div class="col-md-4 d-flex align-items-end pb-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editSlaTierActive">
                                    <label class="form-check-label fs-7 fw-semibold" for="editSlaTierActive">Aktif</label>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fs-7 fw-semibold">Badge Class (Bootstrap)</label>
                            <input type="text" name="badge_class" id="editSlaTierBadge" class="form-control fs-7 font-monospace">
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
    const asyncUrl = "{{ route('master.sla-tier.async') }}";

    function loadSlaTiersAsync(page = 1) {
        AppApi.loadHtml(asyncUrl, {
            search: $('#filterSlaTierSearch').val() || '',
            status: $('#filterSlaTierStatus').val() || '',
            per_page: $('#filterSlaTierPerPage').val() || 10,
            page: page
        }, '#slaTierAsyncContainer');
    }

    loadSlaTiersAsync();

    let searchTimer = null;
    $('#filterSlaTierSearch').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadSlaTiersAsync(1), 300);
    });
    $('#filterSlaTierStatus, #filterSlaTierPerPage').on('change', () => loadSlaTiersAsync(1));
    $('#btnResetSlaTierFilter').on('click', function () {
        $('#filterSlaTierSearch').val('');
        $('#filterSlaTierStatus').val('');
        $('#filterSlaTierPerPage').val('10');
        loadSlaTiersAsync(1);
    });

    $(document).on('click', '#slaTierAsyncContainer .pagination a', function (e) {
        e.preventDefault();
        const url = new URL($(this).attr('href'), window.location.origin);
        loadSlaTiersAsync(url.searchParams.get('page') || 1);
    });

    $(document).on('click', '.btn-edit-sla-tier', function () {
        const btn = $(this);
        $('#editSlaTierForm').attr('action', "{{ url('master/api-data/sla-tier') }}/" + btn.data('id'));
        $('#editSlaTierCode').val(btn.data('code'));
        $('#editSlaTierName').val(btn.data('name'));
        $('#editSlaTierTarget').val(btn.data('target'));
        $('#editSlaTierRisk').val(btn.data('risk'));
        $('#editSlaTierPct').val(btn.data('pct'));
        $('#editSlaTierColor').val(btn.data('color') || '#64748b');
        $('#editSlaTierSort').val(btn.data('sort'));
        $('#editSlaTierBadge').val(btn.data('badge'));
        $('#editSlaTierActive').prop('checked', Boolean(Number(btn.data('active'))));
    });

    AppApi.bindCrud('#addSlaTierForm', '#addSlaTierModal', () => loadSlaTiersAsync(1));
    AppApi.bindCrud('#editSlaTierForm', '#editSlaTierModal', () => loadSlaTiersAsync(1));

    $(document).on('submit', '.form-sla-tier-action', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm') || 'Lanjutkan aksi ini?';
        const title = form.data('title') || 'Konfirmasi';
        const confirmText = form.data('confirm-text') || 'Ya, Lanjutkan';

        const execAction = () => $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadSlaTiersAsync(1);
                if (window.showAppToast) window.showAppToast(res.message || 'Berhasil diproses.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal memproses data.', 'danger');
            }
        });

        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: title, confirmText: confirmText }).then((ok) => { if (ok) execAction(); });
        } else if (confirm(msg)) {
            execAction();
        }
    });
});
</script>
@endpush
