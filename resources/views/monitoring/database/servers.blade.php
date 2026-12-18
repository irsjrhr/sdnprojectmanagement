@php
    $serversByDriverChart = $servers
        ->groupBy(fn ($s) => strtoupper($s->driver ?? 'sqlsrv'))
        ->map(fn ($items, $label) => ['label' => (string) $label, 'total' => $items->count()])
        ->values();
    $serversDbCountChart = $servers
        ->map(fn ($s) => ['label' => (string) $s->name, 'total' => (int) ($s->sources_count ?? 0)])
        ->sortByDesc('total')
        ->values();
@endphp

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-info me-2"></i>Distribusi Server Berdasarkan Driver</h6>
            <div style="height: 220px;"><canvas id="serversByDriverChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-bar text-primary me-2"></i>Jumlah Database Terhubung per Server</h6>
            <div style="height: 220px;"><canvas id="serversDbCountChart"></canvas></div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-server text-info me-2"></i>Master Server &amp; Koneksi Database</h2>
        <span class="fs-8 text-muted">{{ $servers->count() }} server</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Kode</th>
                    <th>Nama Server</th>
                    <th>Driver PDO</th>
                    <th>Host &amp; Port</th>
                    <th>Username / Fallback</th>
                    <th class="text-end">Database Terhubung</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($servers as $srv)
                    <tr>
                        <td class="ps-4 font-monospace fw-bold text-primary">{{ $srv->code }}</td>
                        <td class="fw-semibold text-dark">{{ $srv->name }}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">{{ strtoupper($srv->driver ?? 'sqlsrv') }}</span></td>
                        <td class="font-monospace fs-8">
                            @if ($srv->db_host)
                                <span class="text-dark">{{ $srv->db_host }}{{ $srv->db_port ? ':' . $srv->db_port : '' }}</span>
                            @else
                                <span class="text-muted">Default Server ({{ $srv->db_port ?? 'auto' }})</span>
                            @endif
                        </td>
                        <td class="font-monospace fs-8 text-muted">
                            {{ $srv->db_username ?: ($srv->connection_name ?: 'db_sdnprojectmanagement') }}
                        </td>
                        <td class="text-end font-monospace fw-bold">{{ (int) ($srv->sources_count ?? 0) }} DB</td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('monitoring.database.update')
                                    <button type="button" class="btn btn-sm btn-light border btn-edit-server"
                                        data-bs-toggle="modal" data-bs-target="#editServerModal"
                                        data-id="{{ $srv->id }}" data-code="{{ $srv->code }}"
                                        data-name="{{ $srv->name }}" data-driver="{{ $srv->driver ?? 'sqlsrv' }}"
                                        data-conn="{{ $srv->connection_name }}" data-host="{{ $srv->db_host }}"
                                        data-port="{{ $srv->db_port }}" data-user="{{ $srv->db_username }}" title="Edit Server">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('monitoring.database.delete')
                                    <form action="{{ route('monitoring.database.servers.destroy', $srv->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus Server" data-confirm-text="Ya, Hapus" data-confirm="Hapus server {{ $srv->name }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Server"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada server database. Klik <strong>Tambah Server</strong> untuk membuat konfigurasi koneksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byDriver = @json($serversByDriverChart ?? []);
    const dbCounts = @json($serversDbCountChart ?? []);

    const elDrv = document.getElementById('serversByDriverChart');
    if (elDrv) {
        Chart.getChart(elDrv)?.destroy();
        new Chart(elDrv, {
            type: 'doughnut',
            data: {
                labels: byDriver.map(i => i.label),
                datasets: [{ data: byDriver.map(i => Number(i.total || 0)), backgroundColor: ['#0ea5e9', '#f59e0b', '#6366f1', '#10b981'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elCnt = document.getElementById('serversDbCountChart');
    if (elCnt) {
        Chart.getChart(elCnt)?.destroy();
        new Chart(elCnt, {
            type: 'bar',
            data: {
                labels: dbCounts.map(i => i.label),
                datasets: [{ label: 'Database Terhubung', data: dbCounts.map(i => Number(i.total || 0)), backgroundColor: '#0ea5e9', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
</script>
