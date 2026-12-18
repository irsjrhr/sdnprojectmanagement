@php
    $sourcesByDomainChart = $sources
        ->groupBy(fn ($s) => $s->domain->fqdn ?? 'Tanpa Domain')
        ->map(fn ($items, $label) => ['label' => (string) $label, 'total' => $items->count()])
        ->sortByDesc('total')
        ->values();
    $sourcesByServerChart = $sources
        ->groupBy(fn ($s) => $s->server->name ?? 'SQL Server (Default)')
        ->map(fn ($items, $label) => ['label' => (string) $label, 'total' => $items->count()])
        ->sortByDesc('total')
        ->values();
@endphp

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-success me-2"></i>Distribusi Database per Domain</h6>
            <div style="height: 220px;"><canvas id="sourcesByDomainChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-primary me-2"></i>Jumlah Database Terdaftar per Server</h6>
            <div style="height: 220px;"><canvas id="sourcesByServerChart"></canvas></div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-database text-primary me-2"></i>Daftar Database Terdaftar</h2>
        <span class="fs-8 text-muted">{{ $sources->count() }} database</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Database Name</th>
                    <th>Label / Alias</th>
                    <th>Server &amp; Koneksi</th>
                    <th>Domain Terkait</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $src)
                    @php
                        $srv = $src->server;
                        $connTarget = $src->db_host
                            ? ($src->db_host . ($src->db_port ? ':' . $src->db_port : ''))
                            : ($srv && $srv->db_host ? ($srv->db_host . ($srv->db_port ? ':' . $srv->db_port : '')) : ($srv?->connection_name ?: 'Default Server'));
                    @endphp
                    <tr>
                        <td class="ps-4 py-2">
                            <span class="fw-bold font-monospace text-dark">{{ $src->database_name }}</span>
                        </td>
                        <td class="fs-8 text-muted">{{ $src->label ?: '-' }}</td>
                        <td>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $srv->name ?? 'SQL Server (Default)' }}</span>
                            <div class="fs-9 font-monospace text-muted mt-1">{{ strtoupper($srv->driver ?? 'sqlsrv') }} &bull; {{ $connTarget }}</div>
                        </td>
                        <td class="fs-8">{{ $src->domain->fqdn ?? '-' }}</td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('monitoring.database.update')
                                    <button type="button" class="btn btn-sm btn-light border btn-edit-source"
                                        data-bs-toggle="modal" data-bs-target="#editSourceModal"
                                        data-id="{{ $src->id }}" data-server-id="{{ $src->database_server_id }}"
                                        data-db-name="{{ $src->database_name }}" data-label="{{ $src->label }}"
                                        data-domain-id="{{ $src->domain_id }}" data-host="{{ $src->db_host }}"
                                        data-port="{{ $src->db_port }}" data-user="{{ $src->db_username }}"
                                        title="Edit Konfigurasi Database">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('monitoring.database.delete')
                                    <form action="{{ route('monitoring.database.sources.destroy', $src->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus Database" data-confirm-text="Ya, Hapus" data-confirm="Hapus database {{ $src->database_name }} dari daftar?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Database"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada database terdaftar. Klik <strong>Tambah Database</strong> untuk menambahkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byDomain = @json($sourcesByDomainChart ?? []);
    const bySrvData = @json($sourcesByServerChart ?? []);

    const elDom = document.getElementById('sourcesByDomainChart');
    if (elDom) {
        Chart.getChart(elDom)?.destroy();
        new Chart(elDom, {
            type: 'doughnut',
            data: {
                labels: byDomain.map(i => i.label),
                datasets: [{ data: byDomain.map(i => Number(i.total || 0)), backgroundColor: ['#16a34a', '#2563eb', '#f59e0b', '#6366f1', '#64748b'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elSrv = document.getElementById('sourcesByServerChart');
    if (elSrv) {
        Chart.getChart(elSrv)?.destroy();
        new Chart(elSrv, {
            type: 'bar',
            data: {
                labels: bySrvData.map(i => i.label),
                datasets: [{ label: 'Jumlah Database', data: bySrvData.map(i => Number(i.total || 0)), backgroundColor: '#2563eb', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
</script>
