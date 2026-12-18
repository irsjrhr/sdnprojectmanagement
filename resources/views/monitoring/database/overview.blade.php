{{-- SECTION 1: RINGKASAN EKSEKUTIF --}}
<div class="d-flex align-items-center justify-content-between mb-2">
    <div>
        <h2 class="h6 fw-bold text-dark mb-0"><i class="fa-solid fa-gauge-high text-primary me-2"></i>Ringkasan Kapasitas</h2>
        <span class="fs-8 text-muted">Ikhtisar total server, database, tabel, dan ruang penyimpanan terpakai</span>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Monitored Databases</span>
            <h3 class="fw-bold my-1 text-dark">{{ (int) ($metrics['databaseCount'] ?? 0) }} DB</h3>
            <span class="fs-8 text-muted">{{ (int) ($metrics['serverCount'] ?? 0) }} server &bull; {{ (int) ($metrics['schemaCount'] ?? 0) }} schema</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total Production Tables</span>
            <h3 class="fw-bold my-1 text-primary">{{ number_format((int) ($metrics['tableCount'] ?? 0)) }} Tables</h3>
            <span class="fs-8 text-muted">{{ number_format((int) ($metrics['totalRows'] ?? 0)) }} total rows</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total Allocated Space</span>
            <h3 class="fw-bold my-1 text-warning">{{ number_format((float) ($metrics['totalSpaceMb'] ?? 0), 2) }} MB</h3>
            <span class="fs-8 text-muted">{{ number_format((float) ($metrics['totalSizeGb'] ?? 0), 2) }} GB</span>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Used vs Unused Space</span>
            <h3 class="fw-bold my-1 text-success">{{ number_format((float) ($metrics['totalUsedMb'] ?? 0), 2) }} MB</h3>
            <span class="fs-8 text-muted">Unused: {{ number_format((float) ($metrics['totalUnusedMb'] ?? 0), 2) }} MB</span>
        </div>
    </div>
</div>

{{-- SECTION 2: KONTEKS DATABASE & SERVER --}}
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-3 mb-3">
        <div>
            <span class="badge bg-success-subtle text-success border border-success-subtle fs-9 text-uppercase mb-1">Konteks Database</span>
            <h2 class="h6 fw-bold text-dark mb-0"><i class="fa-solid fa-database text-success me-2"></i>Statistik &amp; Kapasitas per Database</h2>
            <span class="fs-8 text-muted">Perbandingan kapasitas antar database, distribusi per server, dan persentase utilisasi storage</span>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="border rounded-4 p-3 bg-light-subtle h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-success me-2"></i>Perbandingan Kapasitas Antar Database (Total vs Used - MB)</h6>
                <div style="height: 260px;"><canvas id="dbByDatabaseChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="border rounded-4 p-3 bg-light-subtle h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-server text-info me-2"></i>Distribusi Kapasitas per Server Database (MB)</h6>
                <div style="height: 260px;"><canvas id="dbByServerChart"></canvas></div>
            </div>
        </div>
    </div>

    @php
        $ovSortBy = $sortBy ?? 'total_space_mb';
        $ovSortDir = $sortDir ?? 'desc';
        $ovSortIcon = function (string $col) use ($ovSortBy, $ovSortDir): string {
            if ($ovSortBy !== $col) {
                return 'fa-sort text-muted opacity-50';
            }
            return $ovSortDir === 'asc' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary';
        };
    @endphp

    @if (($databaseStats ?? collect())->isNotEmpty())
        <div class="border rounded-4 overflow-hidden">
            <div class="bg-light px-3 py-2 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark"><i class="fa-solid fa-table-list text-primary me-2"></i>Tabel Statistik Kapasitas per Database</span>
                <span class="fs-8 text-muted">{{ $databaseStats->count() }} database</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-7">
                    <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                        <tr>
                            <th class="ps-4"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="database_name">Database <i class="fa-solid {{ $ovSortIcon('database_name') }}"></i></a></th>
                            <th><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="engine">Server / Engine <i class="fa-solid {{ $ovSortIcon('engine') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="schema_count">Schema <i class="fa-solid {{ $ovSortIcon('schema_count') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="table_count">Tabel <i class="fa-solid {{ $ovSortIcon('table_count') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="row_count">Total Rows <i class="fa-solid {{ $ovSortIcon('row_count') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="data_size_mb">Data (MB) <i class="fa-solid {{ $ovSortIcon('data_size_mb') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="index_size_mb">Index (MB) <i class="fa-solid {{ $ovSortIcon('index_size_mb') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="used_space_mb">Used (MB) <i class="fa-solid {{ $ovSortIcon('used_space_mb') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="unused_space_mb">Unused (MB) <i class="fa-solid {{ $ovSortIcon('unused_space_mb') }}"></i></a></th>
                            <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="total_space_mb">Total Space <i class="fa-solid {{ $ovSortIcon('total_space_mb') }}"></i></a></th>
                            <th class="pe-4" style="width: 140px;"><a href="#" class="text-decoration-none text-muted sort-db-overview-col d-inline-flex align-items-center gap-1" data-sort="used_pct">Utilisasi <i class="fa-solid {{ $ovSortIcon('used_pct') }}"></i></a></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($databaseStats as $stat)
                            @php
                                $pct = (float) ($stat['used_pct'] ?? 0);
                                $barColor = $pct >= 90 ? 'bg-danger' : ($pct >= 75 ? 'bg-warning' : 'bg-success');
                            @endphp
                            <tr>
                                <td class="ps-4 fw-bold font-monospace text-primary">{{ $stat['label'] }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $stat['database_type'] }}</span></td>
                                <td class="text-end font-monospace">{{ number_format((int) $stat['schema_count']) }}</td>
                                <td class="text-end font-monospace fw-semibold">{{ number_format((int) $stat['table_count']) }}</td>
                                <td class="text-end font-monospace">{{ number_format((int) $stat['total_rows']) }}</td>
                                <td class="text-end font-monospace fs-8">{{ number_format((float) $stat['data_space_mb'], 2) }}</td>
                                <td class="text-end font-monospace fs-8">{{ number_format((float) $stat['index_space_mb'], 2) }}</td>
                                <td class="text-end font-monospace fs-8">{{ number_format((float) $stat['used_space_mb'], 2) }}</td>
                                <td class="text-end font-monospace fs-8 text-muted">{{ number_format((float) $stat['unused_space_mb'], 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-dark">
                                    {{ number_format((float) $stat['total_space_mb'], 2) }} MB
                                    <div class="fs-9 text-muted fw-normal">{{ number_format((float) $stat['total_space_gb'], 2) }} GB</div>
                                </td>
                                <td class="pe-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ min(100, $pct) }}%"></div>
                                        </div>
                                        <span class="fs-8 font-monospace fw-semibold">{{ number_format($pct, 1) }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byDatabase = @json($charts['byDatabase'] ?? []);
    const byServer = @json($charts['byServer'] ?? []);

    const elByDb = document.getElementById('dbByDatabaseChart');
    if (elByDb) {
        Chart.getChart(elByDb)?.destroy();
        new Chart(elByDb, {
            type: 'bar',
            data: {
                labels: byDatabase.map(d => d.label + ' (' + d.table_count + ' tbl)'),
                datasets: [
                    { label: 'Total Space (MB)', data: byDatabase.map(d => Number(d.total_space_mb || 0)), backgroundColor: '#1e3a8a', borderRadius: 6 },
                    { label: 'Used Space (MB)', data: byDatabase.map(d => Number(d.used_space_mb || 0)), backgroundColor: '#10b981', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, title: { display: true, text: 'MB' } } } }
        });
    }

    const elBySrv = document.getElementById('dbByServerChart');
    if (elBySrv) {
        Chart.getChart(elBySrv)?.destroy();
        new Chart(elBySrv, {
            type: 'doughnut',
            data: {
                labels: byServer.map(t => t.label + ' (' + t.table_count + ' tbl)'),
                datasets: [{ data: byServer.map(t => Number(t.total_space_mb || 0)), backgroundColor: ['#0ea5e9', '#f59e0b', '#6366f1', '#10b981', '#ef4444'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
})();
</script>
