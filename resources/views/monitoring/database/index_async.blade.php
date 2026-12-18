@if (!empty($dbError))
<div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <span class="fs-8 fw-bold text-uppercase text-muted">Monitored Databases</span>
            <h3 class="fw-bold my-1 text-dark">{{ (int) ($metrics['databaseCount'] ?? 0) }} DB</h3>
            <span class="fs-8 text-muted">{{ (int) ($metrics['schemaCount'] ?? 0) }} schema aktif</span>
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

@if (($databaseTypes ?? collect())->isNotEmpty())
<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white mb-4">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-layer-group text-info me-2"></i>Skema Jenis Database &amp; Template Koneksi Eksekusi SP</h2>
        <span class="fs-8 text-muted">{{ $databaseTypes->count() }} jenis database</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Kode</th>
                    <th>Jenis Database</th>
                    <th>Driver / Port</th>
                    <th>Stored Procedure</th>
                    <th>Template Eksekusi</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($databaseTypes as $dbt)
                <tr>
                    <td class="ps-4 font-monospace fw-bold text-primary">{{ $dbt->code }}</td>
                    <td class="fw-semibold text-dark">{{ $dbt->name }}</td>
                    <td class="font-monospace fs-8">
                        <span class="badge bg-light text-dark border">{{ $dbt->driver ?? 'sqlsrv' }}</span>
                        <span class="text-muted ms-1">:{{ $dbt->default_port ?? '-' }}</span>
                        @if ($dbt->db_host)
                        <div class="fs-9 text-primary mt-1">{{ $dbt->db_host }}{{ $dbt->db_port ? ':' . $dbt->db_port : '' }}</div>
                        @endif
                    </td>
                    <td class="font-monospace fs-8">{{ $dbt->sp_name }}</td>
                    <td class="font-monospace fs-8 text-muted">{{ $dbt->exec_template }}</td>
                    <td class="pe-4 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            @can('monitoring.database.update')
                            <button type="button" class="btn btn-sm btn-light border btn-edit-db-type"
                                data-bs-toggle="modal" data-bs-target="#editDbTypeModal"
                                data-id="{{ $dbt->id }}" data-code="{{ $dbt->code }}"
                                data-name="{{ $dbt->name }}" data-driver="{{ $dbt->driver ?? 'sqlsrv' }}"
                                data-port="{{ $dbt->default_port }}" data-host="{{ $dbt->db_host }}"
                                data-db-port="{{ $dbt->db_port }}" data-user="{{ $dbt->db_username }}"
                                data-conn="{{ $dbt->connection_name }}"
                                data-sp="{{ $dbt->sp_name }}" data-tpl="{{ $dbt->exec_template }}" title="Edit Jenis DB">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('monitoring.database.delete')
                            <form action="{{ route('monitoring.database.types.destroy', $dbt->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus Jenis Database" data-confirm-text="Ya, Hapus" data-confirm="Hapus jenis database {{ $dbt->name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Jenis DB"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if (($sources ?? collect())->isNotEmpty())
<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white mb-4">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-server text-primary me-2"></i>Daftar Database Terdaftar</h2>
        <span class="fs-8 text-muted">{{ $sources->count() }} database</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Database Name</th>
                    <th>Jenis Database &amp; SP</th>
                    <th>Host Koneksi</th>
                    <th>Status Sync SP</th>
                    <th>Terakhir Sync</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sources as $src)
                @php
                $syncBadge = match ($src->last_sync_status) {
                'synced' => 'bg-success-subtle text-success border-success-subtle',
                'failed' => 'bg-danger-subtle text-danger border-danger-subtle',
                default => 'bg-warning-subtle text-warning border-warning-subtle',
                };
                @endphp
                <tr>
                    <td class="ps-4 py-2">
                        <span class="fw-bold font-monospace text-dark">{{ $src->database_name }}</span>
                        @if ($src->label && $src->label !== $src->database_name)
                        <div class="fs-8 text-muted">{{ $src->label }}</div>
                        @endif
                        @if ($src->domain)
                        <div class="fs-9 text-primary">{{ $src->domain->fqdn }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $src->databaseType->name ?? 'SQL Server' }}</span>
                        <div class="fs-9 font-monospace text-muted mt-1">{{ $src->databaseType->sp_name ?? 'dbo.SP_Get_DatabaseTableStatistics' }}</div>
                    </td>
                    <td class="fs-8 font-monospace">
                        @if ($src->db_host)
                        <span class="text-dark">{{ $src->db_host }}{{ $src->db_port ? ':' . $src->db_port : '' }}</span>
                        <div class="fs-9 text-muted">{{ $src->db_username ?: '-' }}</div>
                        @else
                        <span class="text-muted">Default Server</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $syncBadge }} border text-uppercase px-2 py-1">{{ $src->last_sync_status }}</span>
                        @if ($src->last_sync_message)
                        <div class="fs-9 text-muted mt-1 text-truncate" style="max-width: 320px;" title="{{ $src->last_sync_message }}">{{ $src->last_sync_message }}</div>
                        @endif
                    </td>
                    <td class="fs-8 text-muted">{{ $src->last_synced_at ? $src->last_synced_at->format('d M Y H:i:s') : '-' }}</td>
                    <td class="pe-4 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            @can('monitoring.database.create')
                            <form action="{{ route('monitoring.database.sources.sync', $src->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Jalankan SP" data-confirm-text="Ya, Jalankan" data-confirm="Jalankan SP_Get_DatabaseTableStatistics untuk {{ $src->database_name }}?">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-light border text-success" title="Jalankan SP Ulang">
                                    <i class="fa-solid fa-play me-1"></i>Sync SP
                                </button>
                            </form>
                            @endcan
                            @can('monitoring.database.update')
                            <button type="button" class="btn btn-sm btn-light border btn-edit-source"
                                data-bs-toggle="modal" data-bs-target="#editSourceModal"
                                data-id="{{ $src->id }}" data-type-id="{{ $src->database_type_id }}"
                                data-db-name="{{ $src->database_name }}" data-label="{{ $src->label }}"
                                data-domain-id="{{ $src->domain_id }}" data-host="{{ $src->db_host }}"
                                data-port="{{ $src->db_port }}" data-user="{{ $src->db_username }}" title="Edit Koneksi">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('monitoring.database.delete')
                            <form action="{{ route('monitoring.database.sources.destroy', $src->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus Database" data-confirm-text="Ya, Hapus" data-confirm="Hapus database {{ $src->database_name }} beserta seluruh statistik tabelnya?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Database"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-database text-success me-2"></i>Perbandingan Kapasitas Antar Database (Total vs Used - MB)</h6>
            <div style="height: 260px;"><canvas id="dbByDatabaseChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-layer-group text-info me-2"></i>Distribusi Kapasitas per Jenis Database (MB)</h6>
            <div style="height: 260px;"><canvas id="dbByTypeChart"></canvas></div>
        </div>
    </div>
</div>

@if (($databaseStats ?? collect())->isNotEmpty())
<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white mb-4">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-chart-simple text-primary me-2"></i>Statistik Kapasitas per Database</h2>
        <span class="fs-8 text-muted">{{ $databaseStats->count() }} database</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Database</th>
                    <th>Jenis</th>
                    <th class="text-end">Schema</th>
                    <th class="text-end">Tabel</th>
                    <th class="text-end">Total Rows</th>
                    <th class="text-end">Data (MB)</th>
                    <th class="text-end">Index (MB)</th>
                    <th class="text-end">Used (MB)</th>
                    <th class="text-end">Unused (MB)</th>
                    <th class="text-end">Total Space</th>
                    <th class="pe-4" style="width: 140px;">Utilisasi</th>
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

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-bar text-primary me-2"></i>Top 10 Tabel Terbesar (Data, Index, Unused Space - MB)</h6>
            <div style="height: 280px;"><canvas id="dbTopTablesChart"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-warning me-2"></i>Komposisi Kapasitas Storage (MB)</h6>
            <div style="height: 280px;"><canvas id="dbSpaceBreakdownChart"></canvas></div>
        </div>
    </div>
</div>

@php
$activeSortBy = $sortBy ?? 'total_space_mb';
$activeSortDir = $sortDir ?? 'desc';
$sortIcon = function (string $col) use ($activeSortBy, $activeSortDir): string {
if ($activeSortBy !== $col) {
return 'fa-sort text-muted opacity-50';
}
return $activeSortDir === 'asc' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary';
};
$totalRowsBadge = $databases instanceof \Illuminate\Pagination\AbstractPaginator ? $databases->total() : $databases->count();
@endphp

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">Production Tables Inventory ({{ number_format($totalRowsBadge) }} Tabel)</h2>
            @if ($databases instanceof \Illuminate\Pagination\AbstractPaginator && $databases->total() > 0)
            <span class="fs-8 text-muted">Menampilkan {{ $databases->firstItem() }}–{{ $databases->lastItem() }} dari {{ number_format($databases->total()) }} tabel</span>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 240px;">
                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="filterDbSearch" class="form-control border-start-0 fs-8" value="{{ $search ?? '' }}" placeholder="Cari tabel / schema / DB...">
            </div>
            <select id="filterDbPerPage" class="form-select form-select-sm fs-8" style="width: 120px;">
                @foreach ([15, 25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) ($perPage ?? 25)===$pp)>{{ $pp }} baris</option>
                @endforeach
            </select>
            <button type="button" id="btnExportDbInventory" class="btn btn-sm btn-success fw-semibold fs-8 d-inline-flex align-items-center gap-1" title="Export hasil filter ke Excel (.xlsx)">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="database_name">Database <i class="fa-solid {{ $sortIcon('database_name') }}"></i></a></th>
                    <th><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="engine">Jenis Database <i class="fa-solid {{ $sortIcon('engine') }}"></i></a></th>
                    <th><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="table_name">Production Table Name <i class="fa-solid {{ $sortIcon('table_name') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="row_count">Total Rows <i class="fa-solid {{ $sortIcon('row_count') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="data_size_mb">Data (MB) <i class="fa-solid {{ $sortIcon('data_size_mb') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="index_size_mb">Index (MB) <i class="fa-solid {{ $sortIcon('index_size_mb') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="used_space_mb">Used (MB) <i class="fa-solid {{ $sortIcon('used_space_mb') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="unused_space_mb">Unused (MB) <i class="fa-solid {{ $sortIcon('unused_space_mb') }}"></i></a></th>
                    <th class="text-end"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="total_space_mb">Total Space (MB) <i class="fa-solid {{ $sortIcon('total_space_mb') }}"></i></a></th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($databases as $db)
                @php
                $usedMb = (float) ($db->used_space_mb > 0 ? $db->used_space_mb : ((float) $db->data_size_mb + (float) $db->index_size_mb));
                $totalMb = (float) ($db->total_space_mb > 0 ? $db->total_space_mb : ((float) $db->data_size_mb + (float) $db->index_size_mb));
                $dbTypeName = $db->source->databaseType->name ?? $db->engine ?? 'SQL Server';
                $lowerEngine = strtolower($dbTypeName);
                $engineBadge = match (true) {
                str_contains($lowerEngine, 'mysql') || str_contains($lowerEngine, 'maria') => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                str_contains($lowerEngine, 'postgre') || str_contains($lowerEngine, 'pgsql') => 'bg-primary-subtle text-primary border-primary-subtle',
                str_contains($lowerEngine, 'sql server') || str_contains($lowerEngine, 'sqlsrv') => 'bg-info-subtle text-info-emphasis border-info-subtle',
                default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                };
                @endphp
                <tr>
                    <td class="ps-4 fs-8 font-monospace text-primary fw-semibold">{{ $db->database_name ?: ($db->domain->fqdn ?? '-') }}</td>
                    <td>
                        <span class="badge {{ $engineBadge }} border px-2 py-1">{{ $dbTypeName }}</span>
                    </td>
                    <td class="py-2">
                        <span class="fw-bold text-dark font-monospace">{{ $db->schema_name }}.{{ $db->table_name }}</span>
                    </td>
                    <td class="text-end font-monospace">{{ number_format((int) $db->row_count) }}</td>
                    <td class="text-end font-monospace fs-8">{{ number_format((float) $db->data_size_mb, 2) }}</td>
                    <td class="text-end font-monospace fs-8">{{ number_format((float) $db->index_size_mb, 2) }}</td>
                    <td class="text-end font-monospace fs-8">{{ number_format($usedMb, 2) }}</td>
                    <td class="text-end font-monospace fs-8 text-muted">{{ number_format((float) ($db->unused_space_mb ?? 0), 2) }}</td>
                    <td class="text-end font-monospace fw-bold text-dark">{{ number_format($totalMb, 2) }} MB</td>
                    <td class="pe-4 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            @can('monitoring.database.update')
                            <button type="button" class="btn btn-sm btn-light border btn-edit-db"
                                data-bs-toggle="modal" data-bs-target="#editDbModal"
                                data-id="{{ $db->id }}" data-domain-id="{{ $db->domain_id }}"
                                data-schema="{{ $db->schema_name }}" data-table="{{ $db->table_name }}"
                                data-engine="{{ $db->engine }}" data-rows="{{ $db->row_count }}"
                                data-data-mb="{{ $db->data_size_mb }}" data-idx-mb="{{ $db->index_size_mb }}"
                                data-iops="{{ $db->iops }}" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('monitoring.database.delete')
                            <form action="{{ route('monitoring.database.destroy', $db->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Konfirmasi Hapus" data-confirm-text="Ya, Hapus" data-confirm="Hapus inventory {{ $db->table_name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">Belum ada data tabel. Klik <strong>Tambah Database (SP)</strong> untuk memuat statistik via <code>SP_Get_DatabaseTableStatistics</code>.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($databases instanceof \Illuminate\Pagination\AbstractPaginator && $databases->hasPages())
    <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="fs-8 text-muted">Halaman {{ $databases->currentPage() }} dari {{ $databases->lastPage() }}</div>
        <div>{{ $databases->links('pagination::bootstrap-5') }}</div>
    </div>
    @endif
</div>

<script>
    (function() {
        if (typeof Chart === 'undefined') return;

        const topTables = @json($charts['topTables'] ?? []);
        const spaceBreakdown = @json($charts['spaceBreakdown'] ?? []);
        const byDatabase = @json($charts['byDatabase'] ?? []);
        const byType = @json($charts['byType'] ?? []);

        const elByDb = document.getElementById('dbByDatabaseChart');
        if (elByDb) {
            Chart.getChart(elByDb)?.destroy();
            new Chart(elByDb, {
                type: 'bar',
                data: {
                    labels: byDatabase.map(d => d.label + ' (' + d.table_count + ' tbl)'),
                    datasets: [{
                            label: 'Total Space (MB)',
                            data: byDatabase.map(d => Number(d.total_space_mb || 0)),
                            backgroundColor: '#1e3a8a',
                            borderRadius: 6
                        },
                        {
                            label: 'Used Space (MB)',
                            data: byDatabase.map(d => Number(d.used_space_mb || 0)),
                            backgroundColor: '#10b981',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'MB'
                            }
                        }
                    }
                }
            });
        }

        const elByType = document.getElementById('dbByTypeChart');
        if (elByType) {
            Chart.getChart(elByType)?.destroy();
            new Chart(elByType, {
                type: 'doughnut',
                data: {
                    labels: byType.map(t => t.label + ' (' + t.table_count + ' tbl)'),
                    datasets: [{
                        data: byType.map(t => Number(t.total_space_mb || 0)),
                        backgroundColor: ['#0ea5e9', '#f59e0b', '#6366f1', '#10b981', '#ef4444']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        const elTop = document.getElementById('dbTopTablesChart');
        if (elTop) {
            Chart.getChart(elTop)?.destroy();
            new Chart(elTop, {
                type: 'bar',
                data: {
                    labels: topTables.map(t => t.label),
                    datasets: [{
                            label: 'Data (MB)',
                            data: topTables.map(t => Number(t.data_space_mb || 0)),
                            backgroundColor: '#2563eb',
                            borderRadius: 4
                        },
                        {
                            label: 'Index (MB)',
                            data: topTables.map(t => Number(t.index_space_mb || 0)),
                            backgroundColor: '#f59e0b',
                            borderRadius: 4
                        },
                        {
                            label: 'Unused (MB)',
                            data: topTables.map(t => Number(t.unused_space_mb || 0)),
                            backgroundColor: '#cbd5e1',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            ticks: {
                                maxRotation: 35,
                                minRotation: 0
                            }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'MB'
                            }
                        }
                    }
                }
            });
        }

        const elBreak = document.getElementById('dbSpaceBreakdownChart');
        if (elBreak) {
            Chart.getChart(elBreak)?.destroy();
            new Chart(elBreak, {
                type: 'doughnut',
                data: {
                    labels: spaceBreakdown.map(i => i.label),
                    datasets: [{
                        data: spaceBreakdown.map(i => Number(i.total || 0)),
                        backgroundColor: ['#2563eb', '#f59e0b', '#cbd5e1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    })();
</script>