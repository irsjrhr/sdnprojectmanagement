@php
    $spByDriverChart = $spTemplates
        ->groupBy(fn ($sp) => strtoupper($sp->databaseSource?->server?->driver ?? $sp->server?->driver ?? $sp->driver ?? 'sqlsrv'))
        ->map(fn ($items, $label) => ['label' => (string) $label, 'total' => $items->count()])
        ->values();
    $spByDbChart = $spTemplates
        ->groupBy(fn ($sp) => $sp->databaseSource?->database_name ?? $sp->sp_database ?? 'Belum Ditautkan')
        ->map(fn ($items, $label) => ['label' => (string) $label, 'total' => $items->count()])
        ->sortByDesc('total')
        ->values();
@endphp

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-warning me-2"></i>Distribusi SP Berdasarkan Driver</h6>
            <div style="height: 220px;"><canvas id="spByDriverChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-primary me-2"></i>Jumlah SP per Database Terdaftar</h6>
            <div style="height: 220px;"><canvas id="spByDbChart"></canvas></div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-code text-warning me-2"></i>Master Stored Procedure &amp; Parameter</h2>
        <span class="fs-8 text-muted">{{ $spTemplates->count() }} SP terdaftar</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Kode</th>
                    <th>Nama SP</th>
                    <th>Database Terdaftar (Server &amp; Driver)</th>
                    <th>Stored Procedure</th>
                    <th>Parameter</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($spTemplates as $sp)
                    @php
                        $dbSrc = $sp->databaseSource;
                        $srv = $dbSrc?->server ?? $sp->server;
                        $drv = strtoupper($srv?->driver ?? $sp->driver ?? 'sqlsrv');
                    @endphp
                    <tr>
                        <td class="ps-4 font-monospace fw-bold text-primary">{{ $sp->code }}</td>
                        <td class="fw-semibold text-dark">{{ $sp->name }}</td>
                        <td>
                            <span class="fw-bold font-monospace text-dark">{{ $dbSrc?->database_name ?? ($sp->sp_database ?: '-') }}</span>
                            <div class="fs-9 text-muted mt-1">
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $srv?->name ?? 'Default Server' }}</span>
                                <span class="badge bg-light text-dark border font-monospace ms-1">{{ $drv }}</span>
                            </div>
                        </td>
                        <td class="font-monospace fs-8">{{ $sp->sp_name }}</td>
                        <td class="font-monospace fs-8 text-success">{{ $sp->sp_params ?: '(positional)' }}</td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('monitoring.database.update')
                                    <button type="button" class="btn btn-sm btn-light border btn-edit-sp-tpl"
                                        data-bs-toggle="modal" data-bs-target="#editSpTemplateModal"
                                        data-id="{{ $sp->id }}" data-source-id="{{ $sp->database_source_id }}"
                                        data-code="{{ $sp->code }}" data-name="{{ $sp->name }}"
                                        data-sp="{{ $sp->sp_name }}" data-params="{{ $sp->sp_params }}" data-description="{{ $sp->description }}" title="Edit SP">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('monitoring.database.delete')
                                    <form action="{{ route('monitoring.database.sp-templates.destroy', $sp->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus SP" data-confirm-text="Ya, Hapus" data-confirm="Hapus SP {{ $sp->name }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus SP"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada Stored Procedure terdaftar. Klik <strong>Tambah SP</strong> untuk menambahkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byDriver = @json($spByDriverChart ?? []);
    const byDb = @json($spByDbChart ?? []);

    const elDrv = document.getElementById('spByDriverChart');
    if (elDrv) {
        Chart.getChart(elDrv)?.destroy();
        new Chart(elDrv, {
            type: 'doughnut',
            data: {
                labels: byDriver.map(i => i.label),
                datasets: [{ data: byDriver.map(i => Number(i.total || 0)), backgroundColor: ['#f59e0b', '#0ea5e9', '#6366f1', '#10b981'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elDb = document.getElementById('spByDbChart');
    if (elDb) {
        Chart.getChart(elDb)?.destroy();
        new Chart(elDb, {
            type: 'bar',
            data: {
                labels: byDb.map(i => i.label),
                datasets: [{ label: 'Jumlah SP', data: byDb.map(i => Number(i.total || 0)), backgroundColor: '#6366f1', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
</script>
