@extends('layouts.app')

@php
    $pageTitle = 'SLA Management & Service Level Tracking';
    $currentPage = 'sla';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <div class="p-3 bg-danger-subtle text-danger rounded-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 52px; height: 52px;">
            <i class="fa-solid fa-stopwatch-20 fs-3"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h4 fw-extrabold text-dark mb-0">SLA Governance &amp; Performance Tracking</h1>
                <span class="badge bg-success-subtle text-success border border-success-subtle fs-8 px-2 py-0.5 rounded-2 fw-semibold">
                    <i class="fa-solid fa-shield-check me-1"></i> Live Database Guard
                </span>
            </div>
            <p class="text-muted fs-8 mb-0 mt-0.5">
                Pemantauan Service Level Agreement (SLA), target batas penyelesaian (MTTR), deteksi risiko keterlambatan, dan kebijakan per proyek.
            </p>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-1.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSlaPolicyModal">
            <i class="fa-solid fa-sliders"></i>
            <span>Add SLA Policy</span>
        </button>
    </div>
</section>

<div class="p-4 bg-light-subtle flex-grow-1">
    <!-- Filter Toolbar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form id="slaFilterForm" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" class="form-control border-start-0 fs-7" id="filterSlaSearch" placeholder="Cari kode task, judul task, atau proyek...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select form-select-sm fs-7" id="filterSlaProject">
                    <option value="">All Projects</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="filterSlaPriority">
                    <option value="">All Priorities</option>
                    @foreach ($tiers as $tier)
                        <option value="{{ $tier->name }}">{{ $tier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="filterSlaState">
                    <option value="">All SLA States</option>
                    <option value="breached">Breached</option>
                    <option value="at_risk">At Risk</option>
                    <option value="on_track">On Track</option>
                    <option value="met">Met / Completed</option>
                </select>
            </div>
            <div class="col-6 col-md-1 d-flex justify-content-end gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetSlaFilter" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Async SLA Dashboard & Watchlist Container -->
    <div id="asyncSlaContainer"></div>
</div>

<!-- Add SLA Policy Modal -->
<div class="modal fade" id="addSlaPolicyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Add Project SLA Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addSlaPolicyForm" action="{{ route('workspace.sla.store') }}" method="POST">
                @csrf
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project <span class="text-danger">*</span></label>
                        <select name="project_id" class="form-select fs-7" required>
                            <option value="">-- Pilih Proyek --</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->code }} — {{ $proj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Master SLA Tier <span class="text-danger">*</span></label>
                        <select name="sla_tier_id" id="addSlaTierId" class="form-select fs-7" required>
                            @foreach ($tiers as $tier)
                                <option value="{{ $tier->id }}"
                                    data-target="{{ (int) $tier->default_target_hours }}"
                                    data-risk="{{ (int) $tier->default_at_risk_hours }}"
                                    data-pct="{{ (float) $tier->default_compliance_pct }}">
                                    {{ $tier->name }} ({{ $tier->code }}) — Default {{ (int) $tier->default_target_hours }}h
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Target (Hours)</label>
                            <input type="number" name="target_hours" id="addSlaTargetHours" class="form-control fs-7" value="{{ (int) ($tiers->first()->default_target_hours ?? 24) }}" min="1" max="8760" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">At-Risk (Hours)</label>
                            <input type="number" name="at_risk_threshold_hours" id="addSlaAtRiskHours" class="form-control fs-7" value="{{ (int) ($tiers->first()->default_at_risk_hours ?? 6) }}" min="1" max="720" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Target (%)</label>
                            <input type="number" step="0.1" name="target_compliance_pct" id="addSlaCompliance" class="form-control fs-7" value="{{ (float) ($tiers->first()->default_compliance_pct ?? 95.0) }}" min="1" max="100" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Simpan Policy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit SLA Policy Modal -->
<div class="modal fade" id="editSlaPolicyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Project SLA Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSlaPolicyForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Project <span class="text-danger">*</span></label>
                        <select name="project_id" id="editSlaProjectId" class="form-select fs-7" required>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->code }} — {{ $proj->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Master SLA Tier <span class="text-danger">*</span></label>
                        <select name="sla_tier_id" id="editSlaTierId" class="form-select fs-7" required>
                            @foreach ($tiers as $tier)
                                <option value="{{ $tier->id }}">{{ $tier->name }} ({{ $tier->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Target (Hours)</label>
                            <input type="number" name="target_hours" id="editSlaTargetHours" class="form-control fs-7" min="1" max="8760" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">At-Risk (Hours)</label>
                            <input type="number" name="at_risk_threshold_hours" id="editSlaAtRiskHours" class="form-control fs-7" min="1" max="720" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Target (%)</label>
                            <input type="number" step="0.1" name="target_compliance_pct" id="editSlaCompliance" class="form-control fs-7" min="1" max="100" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 fw-semibold px-4">Update Policy</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.sla.async') }}";

    function loadSlaAsync() {
        AppApi.loadHtml(
            asyncUrl,
            {
                search: $('#filterSlaSearch').val(),
                project_id: $('#filterSlaProject').val(),
                priority: $('#filterSlaPriority').val(),
                sla_state: $('#filterSlaState').val()
            },
            '#asyncSlaContainer'
        );
    }

    $('#slaFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadSlaAsync();
    });

    $('#btnResetSlaFilter').on('click', function () {
        $('#slaFilterForm')[0].reset();
        loadSlaAsync();
    });

    $('#addSlaTierId').on('change', function () {
        const opt = $(this).find('option:selected');
        if (opt.length) {
            $('#addSlaTargetHours').val(opt.data('target'));
            $('#addSlaAtRiskHours').val(opt.data('risk'));
            $('#addSlaCompliance').val(opt.data('pct'));
        }
    });

    $(document).on('click', '.btn-edit-sla-policy', function () {
        const btn = $(this);
        $('#editSlaPolicyForm').attr('action', "{{ url('workspace/api-data/sla') }}/" + btn.data('id'));
        $('#editSlaProjectId').val(btn.data('project-id'));
        $('#editSlaTierId').val(btn.data('tier-id'));
        $('#editSlaTargetHours').val(btn.data('target-hours'));
        $('#editSlaAtRiskHours').val(btn.data('at-risk-hours'));
        $('#editSlaCompliance').val(btn.data('compliance'));
    });

    $(document).on('submit', '.form-restore-sla-async', function (e) {
        e.preventDefault();
        const form = $(this);
        const msg = form.data('confirm') || 'Pulihkan kebijakan SLA ini?';
        const execRestore = () => $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: (res) => {
                loadSlaAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Berhasil dipulihkan.', 'success');
            },
            error: (xhr) => {
                if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal memulihkan.', 'danger');
            }
        });

        if (typeof window.appConfirm === 'function') {
            window.appConfirm(msg, { title: 'Konfirmasi Restore', confirmText: 'Ya, Pulihkan' }).then((ok) => { if (ok) execRestore(); });
        } else if (confirm(msg)) {
            execRestore();
        }
    });

    AppApi.bindCrud({
        addForm: '#addSlaPolicyForm',
        editForm: '#editSlaPolicyForm',
        onReload: function () { loadSlaAsync(); }
    });

    loadSlaAsync();
});
</script>
@endpush
