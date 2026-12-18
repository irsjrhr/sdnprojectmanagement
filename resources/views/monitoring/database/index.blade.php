@extends('layouts.app')

@php
$section = $activeSection ?? 'dashboard';
[$currentPage, $pageTitle, $sectionTitle, $sectionDesc, $sectionIcon] = match ($section) {
'connections' => [
'monitoring-database-connections',
'Konfig Koneksi Server - Syncboard',
'Konfig Koneksi Server Database',
'Kelola jenis server (SQL Server, MySQL, PostgreSQL) beserta kredensial koneksi dinamis terenkripsi',
'fa-server',
],
'sources' => [
'monitoring-database-sources',
'Konfig Database Terdaftar - Syncboard',
'Konfig Database Terdaftar',
'Daftarkan 1 atau banyak database sekaligus dengan relasi ke Server Koneksi dan Stored Procedure',
'fa-database',
],
'sp-templates' => [
'monitoring-database-sp-templates',
'Konfig Master SP - Syncboard',
'Konfig Master SP &amp; Parameter',
'Kelola Stored Procedure, database tempat SP, dan parameter dengan auto-klasifikasi syntax per driver',
'fa-code',
],
default => [
'monitoring-database-dashboard',
'Monitoring Dashboard Database & Tables - Syncboard',
'Monitoring Dashboard Database &amp; Tables',
'Pantau kapasitas penyimpanan per database dan rincian tabel produksi secara terstruktur',
'fa-chart-pie',
],
};
$currentModule = 'monitoring';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-primary">
            <i class="fa-solid {{ $sectionIcon }} fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">{!! $sectionTitle !!}</h1>
            <span class="text-muted fs-7">{{ $sectionDesc }}</span>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @can('monitoring.database.create')
        @if ($section === 'connections')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addServerModal">
            <i class="fa-solid fa-plus"></i> Tambah Server
        </button>
        @elseif ($section === 'sources')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSourceModal">
            <i class="fa-solid fa-plus"></i> Tambah Database
        </button>
        @elseif ($section === 'sp-templates')
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSpTemplateModal">
            <i class="fa-solid fa-plus"></i> Tambah SP
        </button>
        @else
        <form action="{{ route('monitoring.database.sources.sync') }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Sinkronisasi Semua Database" data-confirm-text="Ya, Sinkronisasi" data-confirm="Jalankan SP read-only untuk menyinkronkan ulang seluruh database terdaftar?">
            @csrf
            <button type="submit" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2">
                <i class="fa-solid fa-rotate"></i> Sinkronisasi Semua SP
            </button>
        </form>
        <button type="button" class="btn btn-light border fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSpTemplateModal">
            <i class="fa-solid fa-code text-warning"></i> Tambah Konfig SP
        </button>
        @endif
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    @if ($section === 'dashboard')
    {{-- SP Collector di luar #section_tabDatabase (menggantikan filter Server & Database global) --}}
    <div id="spCollectorContainer">
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted bg-white mb-4">
            <div class="spinner-border spinner-border-sm text-warning mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat SP Collector...</div>
        </div>
    </div>

    <div id="section_tabDatabase" class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom px-4 pt-3 pb-0">
            <ul class="nav nav-tabs border-bottom-0 gap-2" id="capacitySubTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold fs-7 px-3 py-2 d-flex align-items-center gap-2"
                        id="subtab-database-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#subtab-database-pane"
                        type="button"
                        role="tab"
                        aria-controls="subtab-database-pane"
                        aria-selected="true">
                        <i class="fa-solid fa-database text-primary"></i>
                        <span>Database Overview</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold fs-7 px-3 py-2 d-flex align-items-center gap-2"
                        id="subtab-tables-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#subtab-tables-pane"
                        type="button"
                        role="tab"
                        aria-controls="subtab-tables-pane"
                        aria-selected="false">
                        <i class="fa-solid fa-table-cells text-success"></i>
                        <span>Table Explorer</span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-3 p-md-4 bg-light-subtle">
            <div class="tab-content" id="capacitySubTabContent">
                <div class="tab-pane show active" id="subtab-database-pane" role="tabpanel" aria-labelledby="subtab-database-tab" tabindex="0">
                    {{-- Filter, Search, Sort & Export Konteks Database Overview --}}
                    <form id="formFilterDbOverview" class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label for="filterDbOverviewServer" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Server Database</label>
                                <select id="filterDbOverviewServer" class="form-select fs-7">
                                    <option value="all">Semua Server ({{ ($servers ?? collect())->count() }})</option>
                                    @foreach (($servers ?? collect()) as $srv)
                                    <option value="{{ $srv->id }}">{{ $srv->name }} ({{ strtoupper($srv->driver ?? 'sqlsrv') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filterDbOverviewSearch" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Cari Database / Engine</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="text" id="filterDbOverviewSearch" class="form-control border-start-0 fs-7" placeholder="Cari nama database...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="filterDbOverviewSort" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Urutkan</label>
                                <select id="filterDbOverviewSort" class="form-select fs-7">
                                    <option value="total_space_mb:desc">Total Space (Terbesar)</option>
                                    <option value="used_space_mb:desc">Used Space (Terbesar)</option>
                                    <option value="table_count:desc">Jumlah Tabel (Terbanyak)</option>
                                    <option value="row_count:desc">Total Rows (Terbanyak)</option>
                                    <option value="database_name:asc">Nama Database (A–Z)</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" id="btnApplyDbOverview" class="btn btn-primary fs-7 fw-semibold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1" title="Terapkan Filter">
                                    <i class="fa-solid fa-filter"></i> Apply
                                </button>
                                <button type="button" id="btnResetDbOverview" class="btn btn-light border fs-7 flex-shrink-0" title="Reset Filter">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                                <button type="button" id="btnExportDbOverview" class="btn btn-success fs-7 fw-semibold d-inline-flex align-items-center justify-content-center gap-1" title="Export Ringkasan Kapasitas Database">
                                    <i class="fa-solid fa-file-excel"></i> Export
                                </button>
                            </div>
                        </div>
                    </form>

                    <div id="monitoringDbAsyncContainer">
                        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
                            <div class="fs-7">Memuat data Database Overview...</div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane" id="subtab-tables-pane" role="tabpanel" aria-labelledby="subtab-tables-tab" tabindex="0">
                    {{-- Filter, Search, Sort & Export Konteks Table Explorer --}}
                    <form id="formFilterTableExplorer" class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label for="filterTablesServer" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Server Database</label>
                                <select id="filterTablesServer" class="form-select fs-7">
                                    <option value="all">Semua Server ({{ ($servers ?? collect())->count() }})</option>
                                    @foreach (($servers ?? collect()) as $srv)
                                    <option value="{{ $srv->id }}">{{ $srv->name }} ({{ strtoupper($srv->driver ?? 'sqlsrv') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filterDbSearch" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Cari Tabel / Schema / DB</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="text" id="filterDbSearch" class="form-control border-start-0 fs-7" placeholder="Cari tabel / database...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="filterTablesSort" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Urutkan</label>
                                <select id="filterTablesSort" class="form-select fs-7">
                                    <option value="total_space_mb:desc">Total Space (Terbesar)</option>
                                    <option value="data_size_mb:desc">Data Space (Terbesar)</option>
                                    <option value="index_size_mb:desc">Index Space (Terbesar)</option>
                                    <option value="row_count:desc">Total Rows (Terbanyak)</option>
                                    <option value="table_name:asc">Nama Tabel (A–Z)</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" id="btnApplyTablesFilter" class="btn btn-primary fs-7 fw-semibold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1" title="Terapkan Filter">
                                    <i class="fa-solid fa-filter"></i> Apply
                                </button>
                                <button type="button" id="btnResetTablesFilter" class="btn btn-light border fs-7 flex-shrink-0" title="Reset Filter">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                                <button type="button" id="btnExportTableExplorer" class="btn btn-success fs-7 fw-semibold d-inline-flex align-items-center justify-content-center gap-1" title="Export Detail Tabel Produksi">
                                    <i class="fa-solid fa-file-excel"></i> Export
                                </button>
                            </div>
                        </div>
                    </form>

                    <div id="tableExplorerChartsContainer">
                        <div class="card shadow-sm border rounded-4 p-4 text-center text-muted bg-white mb-4">
                            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
                            <div class="fs-7">Memuat ringkasan &amp; grafik Table Explorer...</div>
                        </div>
                    </div>
                    <div id="tableExplorerListContainer">
                        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                            <div class="spinner-border spinner-border-sm text-success mx-auto mb-2" role="status"></div>
                            <div class="fs-7">Memuat daftar tabel produksi...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    {{-- Filter Bar untuk Konfig Database --}}
    <div id="dbGlobalFilterBar" class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white {{ in_array($section, ['connections', 'sp-templates']) ? 'd-none' : '' }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="filterDatabaseServer" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Server Database</label>
                <select id="filterDatabaseServer" class="form-select fs-7">
                    <option value="all">Semua Server ({{ ($servers ?? collect())->count() }})</option>
                    @foreach (($servers ?? collect()) as $srv)
                    @php
                    $srvConn = $srv->db_host ? ($srv->db_host . ($srv->db_port ? ':' . $srv->db_port : '')) : ($srv->connection_name ?: 'Default Server');
                    @endphp
                    <option value="{{ $srv->id }}">{{ $srv->name }} ({{ strtoupper($srv->driver ?? 'sqlsrv') }}) | {{ $srvConn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="filterDatabaseName" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Database Terdaftar</label>
                <select id="filterDatabaseName" class="form-select fs-7">
                    <option value="all">Semua Database ({{ ($sources ?? collect())->count() }})</option>
                    @foreach (($sources ?? collect()) as $src)
                    <option value="{{ $src->database_name }}" data-server-id="{{ $src->database_server_id }}">{{ $src->database_name }}@if($src->label && $src->label !== $src->database_name) ({{ $src->label }})@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="button" id="btnResetDbFilter" class="btn btn-light border fs-7" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <div id="monitoringDbAsyncContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat data monitoring database...</div>
        </div>
    </div>
    @endif
</div>

@can('monitoring.database.create')
{{-- Modal Tambah Database (Single / Bulk) --}}
<div class="modal fade" id="addSourceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-database text-primary me-2"></i>Tambah Database Terdaftar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addSourceForm" action="{{ route('monitoring.database.sources.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Server Database &amp; Koneksi <span class="text-danger">*</span></label>
                        <select name="database_server_id" class="form-select fs-7" required>
                            @foreach (($servers ?? collect()) as $srv)
                            @php
                            $srvConn = $srv->db_host ? ($srv->db_host . ($srv->db_port ? ':' . $srv->db_port : '')) : ($srv->connection_name ?: 'Default Server');
                            @endphp
                            <option value="{{ $srv->id }}">{{ $srv->name }} ({{ strtoupper($srv->driver ?? 'sqlsrv') }}) | {{ $srvConn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Database <span class="text-danger">*</span></label>
                        <textarea name="database_name" rows="4" class="form-control fs-7 font-monospace" placeholder="Isi 1 database atau paste banyak sekaligus (pisahkan per baris / koma), contoh:&#10;BOSNET1&#10;core_dev&#10;core_prod" required></textarea>
                        <div class="form-text fs-8">Bisa isi 1 nama database atau banyak sekaligus (pisahkan dengan Enter atau koma).</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Label / Alias (Opsional)</label>
                        <input type="text" name="label" class="form-control fs-7" placeholder="contoh: Production ERP">
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Tautkan ke Domain (Opsional)</label>
                        <select name="domain_id" class="form-select fs-7">
                            <option value="">-- Tanpa Domain Spesifik --</option>
                            @foreach ($domains as $dom)
                            <option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-play me-1"></i> Simpan &amp; Jalankan SP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Master Server --}}
<div class="modal fade" id="addServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-server text-info me-2"></i>Tambah Server Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addServerForm" action="{{ route('monitoring.database.servers.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control fs-7 font-monospace" placeholder="sqlsrv_prod" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Server <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fs-7" placeholder="SQL Server Production" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Driver PDO <span class="text-danger">*</span></label>
                            <select name="driver" class="form-select fs-7" required>
                                <option value="sqlsrv">sqlsrv (SQL Server)</option>
                                <option value="mysql">mysql (MySQL / MariaDB)</option>
                                <option value="pgsql">pgsql (PostgreSQL)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Laravel Connection (Fallback)</label>
                            <input type="text" name="connection_name" class="form-control fs-7 font-monospace" placeholder="opsional">
                        </div>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-info me-1"></i>Koneksi Server Dinamis</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" class="form-control form-control-sm font-monospace" placeholder="mis. 10.16.8.10">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" class="form-control form-control-sm font-monospace" value="1433">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Username</label>
                                <input type="text" name="db_username" class="form-control form-control-sm font-monospace" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Password</label>
                                <input type="password" name="db_password" class="form-control form-control-sm" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan Server</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Master SP Template --}}
<div class="modal fade" id="addSpTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-code text-warning me-2"></i>Tambah Master SP &amp; Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addSpTemplateForm" action="{{ route('monitoring.database.sp-templates.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control fs-7 font-monospace" placeholder="sp_table_stats" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Template SP <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fs-7" placeholder="SQL Server Table Statistics" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Database Terdaftar <span class="text-danger">*</span></label>
                        <select name="database_source_id" class="form-select fs-7" required>
                            @foreach (($sources ?? collect()) as $src)
                            @php
                            $srvName = $src->server?->name ?? 'Default Server';
                            $srvDrv = strtoupper($src->server?->driver ?? 'sqlsrv');
                            @endphp
                            <option value="{{ $src->id }}">{{ $src->database_name }} ({{ $srvName }} — {{ $srvDrv }})</option>
                            @endforeach
                        </select>
                        <div class="form-text fs-8">Koneksi &amp; syntax eksekusi (<code>EXEC</code> / <code>CALL</code> / <code>SELECT * FROM</code>) otomatis mengikuti server milik database ini.</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Stored Procedure <span class="text-danger">*</span></label>
                        <input type="text" name="sp_name" class="form-control fs-7 font-monospace" placeholder="dbo.SP_Get_DatabaseTableStatistics" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Parameter SP</label>
                        <input type="text" name="sp_params" class="form-control fs-7 font-monospace" value="DatabaseName" placeholder="DatabaseName, SchemaName, MinSpaceMB (kosongkan jika positional)">
                        <div class="form-text fs-8">Isi karakter biasa saja (tanpa <code>@</code>). Jika parameter lebih dari satu, pisahkan dengan tanda koma (<code>,</code>), misal: <code>DatabaseName, SchemaName</code>. Format eksekusi otomatis disesuaikan dengan driver koneksi milik database.</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Deskripsi SP (Opsional)</label>
                        <textarea name="description" rows="3" class="form-control fs-7" placeholder="Catatan fungsi SP, aturan pengisian argumen, atau keterangan penggunaan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan SP Template</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('monitoring.database.update')
{{-- Modal Edit Database Source --}}
<div class="modal fade" id="editSourceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-database text-primary me-2"></i>Edit Relasi &amp; Koneksi Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editSourceForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Server Database <span class="text-danger">*</span></label>
                        <select name="database_server_id" id="editSourceServerId" class="form-select fs-7" required>
                            @foreach (($servers ?? collect()) as $srv)
                            @php
                            $srvConn = $srv->db_host ? ($srv->db_host . ($srv->db_port ? ':' . $srv->db_port : '')) : ($srv->connection_name ?: 'Default Server');
                            @endphp
                            <option value="{{ $srv->id }}">{{ $srv->name }} ({{ strtoupper($srv->driver ?? 'sqlsrv') }}) | {{ $srvConn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Database <span class="text-danger">*</span></label>
                        <input type="text" name="database_name" id="editSourceDbName" class="form-control fs-7 font-monospace" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Label / Alias</label>
                        <input type="text" name="label" id="editSourceLabel" class="form-control fs-7">
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Tautkan ke Domain (Opsional)</label>
                        <select name="domain_id" id="editSourceDomainId" class="form-select fs-7">
                            <option value="">-- Tanpa Domain Spesifik --</option>
                            @foreach ($domains as $dom)
                            <option value="{{ $dom->id }}">{{ $dom->fqdn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2">Override Koneksi Per-Database (Opsional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8"><input type="text" name="db_host" id="editSourceHost" class="form-control form-control-sm font-monospace" placeholder="kosongkan = ikut server"></div>
                            <div class="col-md-4"><input type="number" name="db_port" id="editSourcePort" class="form-control form-control-sm font-monospace" placeholder="Port"></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><input type="text" name="db_username" id="editSourceUser" class="form-control form-control-sm font-monospace" placeholder="Username" autocomplete="off"></div>
                            <div class="col-md-6"><input type="password" name="db_password" id="editSourcePass" class="form-control form-control-sm" placeholder="Password baru" autocomplete="new-password"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3"><i class="fa-solid fa-play me-1"></i> Update &amp; Jalankan SP</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Server --}}
<div class="modal fade" id="editServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-server text-info me-2"></i>Edit Server Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editServerForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editServerCode" class="form-control fs-7 font-monospace" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Server <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editServerName" class="form-control fs-7" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Driver PDO <span class="text-danger">*</span></label>
                            <select name="driver" id="editServerDriver" class="form-select fs-7" required>
                                <option value="sqlsrv">sqlsrv (SQL Server)</option>
                                <option value="mysql">mysql (MySQL / MariaDB)</option>
                                <option value="pgsql">pgsql (PostgreSQL)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Laravel Connection (Fallback)</label>
                            <input type="text" name="connection_name" id="editServerConn" class="form-control fs-7 font-monospace">
                        </div>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-info me-1"></i>Koneksi Server Dinamis</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" id="editServerHost" class="form-control form-control-sm font-monospace">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" id="editServerPort" class="form-control form-control-sm font-monospace">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Username</label>
                                <input type="text" name="db_username" id="editServerUser" class="form-control form-control-sm font-monospace" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Password Baru</label>
                                <input type="password" name="db_password" id="editServerPass" class="form-control form-control-sm" placeholder="kosongkan jika tidak diubah" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update Server</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit SP Template --}}
<div class="modal fade" id="editSpTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-code text-warning me-2"></i>Edit Master SP &amp; Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editSpTemplateForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editSpCode" class="form-control fs-7 font-monospace" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Template SP <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editSpName" class="form-control fs-7" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Database Terdaftar <span class="text-danger">*</span></label>
                        <select name="database_source_id" id="editSpSourceId" class="form-select fs-7" required>
                            @foreach (($sources ?? collect()) as $src)
                            @php
                            $srvName = $src->server?->name ?? 'Default Server';
                            $srvDrv = strtoupper($src->server?->driver ?? 'sqlsrv');
                            @endphp
                            <option value="{{ $src->id }}">{{ $src->database_name }} ({{ $srvName }} — {{ $srvDrv }})</option>
                            @endforeach
                        </select>
                        <div class="form-text fs-8">Syntax eksekusi otomatis diklasifikasikan berdasarkan driver server milik database ini.</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Stored Procedure <span class="text-danger">*</span></label>
                        <input type="text" name="sp_name" id="editSpProc" class="form-control fs-7 font-monospace" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Parameter SP</label>
                        <input type="text" name="sp_params" id="editSpParams" class="form-control fs-7 font-monospace" placeholder="DatabaseName, SchemaName, MinSpaceMB">
                        <div class="form-text fs-8">Isi karakter biasa saja (tanpa <code>@</code>). Jika parameter lebih dari satu, pisahkan dengan tanda koma (<code>,</code>), misal: <code>DatabaseName, SchemaName</code>. Otomatis dikonversi sesuai driver koneksi saat dijalankan.</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Deskripsi SP (Opsional)</label>
                        <textarea name="description" id="editSpDescription" rows="3" class="form-control fs-7" placeholder="Catatan fungsi SP, aturan pengisian argumen, atau keterangan penggunaan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update SP Template</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Tabel Manual --}}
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
                        <select name="domain_id" id="editDbDomainId" class="form-select fs-7">
                            <option value="">-- Opsional --</option>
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

@can('monitoring.database.create')
{{-- Modal Jalankan SP & Isi Argumen --}}
<div class="modal fade" id="runSpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-play text-success me-2"></i>Jalankan SP &amp; Isi Argumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="runSpForm" action="{{ route('monitoring.database.sources.sync') }}" method="POST">
                @csrf
                <input type="hidden" name="sp_template_id" id="runSpTemplateId">
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="rounded-3 border bg-light p-3 fs-7">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-bold text-dark" id="runSpDisplayTitle">-</div>
                                <div class="font-monospace fs-8 text-primary mt-1" id="runSpDisplayProc">-</div>
                            </div>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" id="runSpDisplayServer">-</span>
                        </div>
                        <div class="fs-8 text-muted mt-2">
                            Database SP: <span class="fw-bold font-monospace text-dark" id="runSpDisplayDb">-</span>
                            &bull; Driver: <span class="fw-bold font-monospace" id="runSpDisplayDriver">SQLSRV</span>
                        </div>
                    </div>

                    <div id="runSpDescriptionWrapper" class="rounded-3 border border-info-subtle bg-info-subtle bg-opacity-25 p-3 fs-7 d-none">
                        <div class="fs-8 fw-bold text-uppercase text-info-emphasis mb-1">
                            <i class="fa-solid fa-circle-info me-1"></i>Deskripsi SP
                        </div>
                        <div id="runSpDisplayDescription" class="text-dark" style="white-space: pre-line;"></div>
                    </div>

                    <div id="runSpArgsContainer" class="d-flex flex-column gap-3"></div>

                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="fs-8 fw-bold text-uppercase text-muted"><i class="fa-solid fa-terminal text-success me-1"></i>Preview Query Eksekusi</span>
                            <span class="badge bg-dark-subtle text-dark border font-monospace fs-9" id="runSpPreviewDriverBadge">SQLSRV</span>
                        </div>
                        <div class="rounded-3 bg-dark text-light p-3 font-monospace fs-7 shadow-sm border border-secondary-subtle" style="word-break: break-word; line-height: 1.55;">
                            <code id="runSpSqlPreview" class="text-light">-</code>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-play me-1"></i> Eksekusi SP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    $(function() {
        const asyncUrl = "{{ route('monitoring.database.async') }}";
        const section = "{{ $section ?? 'dashboard' }}";
        let currentTab = "{{ $activeTab ?? 'overview' }}";
        let currentDashboardTab = 'overview';
        let tablesLoaded = false;
        let tablesStale = true;
        let overviewStale = false;
        let currentSortBy = 'total_space_mb';
        let currentSortDir = 'desc';
        let currentSearch = '';
        let currentPerPage = '25';
        let overviewSortBy = 'total_space_mb';
        let overviewSortDir = 'desc';
        let overviewSearch = '';

        function loadSpCollectorAsync() {
            if ($('#spCollectorContainer').length === 0) return;
            AppApi.loadHtml(asyncUrl, {
                tab: 'sp-collector'
            }, '#spCollectorContainer');
        }

        function loadDbAsync(page = 1) {
            const slug = $('#projectDomainSelect').val() || 'all';
            const dbName = section === 'dashboard' ? 'all' : ($('#filterDatabaseName').val() || 'all');
            const serverId = section === 'dashboard' ? ($('#filterDbOverviewServer').val() || 'all') : ($('#filterDatabaseServer').val() || 'all');
            const label = $('#projectDomainSelect option:selected').text().trim();
            $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
            overviewStale = false;
            AppApi.loadHtml(asyncUrl, {
                tab: section === 'dashboard' ? 'overview' : currentTab,
                domain_slug: slug,
                database_name: dbName,
                server_id: serverId,
                search: section === 'dashboard' ? overviewSearch : currentSearch,
                sort_by: section === 'dashboard' ? overviewSortBy : currentSortBy,
                sort_dir: section === 'dashboard' ? overviewSortDir : currentSortDir,
                page: page
            }, '#monitoringDbAsyncContainer');
        }

        function loadDbTableChartsAsync() {
            if ($('#tableExplorerChartsContainer').length === 0) return;
            const slug = $('#projectDomainSelect').val() || 'all';
            const serverId = $('#filterTablesServer').val() || 'all';
            AppApi.loadHtml(asyncUrl, {
                tab: 'table-charts',
                domain_slug: slug,
                database_name: 'all',
                server_id: serverId,
                search: currentSearch
            }, '#tableExplorerChartsContainer');
        }

        function loadDbTablesAsync(page = 1) {
            if ($('#tableExplorerListContainer').length === 0) return;
            const slug = $('#projectDomainSelect').val() || 'all';
            const serverId = $('#filterTablesServer').val() || 'all';
            tablesLoaded = true;
            tablesStale = false;
            AppApi.loadHtml(asyncUrl, {
                tab: 'tables',
                domain_slug: slug,
                database_name: 'all',
                server_id: serverId,
                search: currentSearch,
                sort_by: currentSortBy,
                sort_dir: currentSortDir,
                per_page: currentPerPage,
                page: page
            }, '#tableExplorerListContainer');
        }

        function reloadActiveDashboardView() {
            if (section === 'dashboard') {
                loadSpCollectorAsync();
            }
            if (section === 'dashboard' && currentDashboardTab === 'tables') {
                overviewStale = true;
                loadDbTableChartsAsync();
                loadDbTablesAsync(1);
            } else {
                tablesStale = true;
                loadDbAsync(1);
            }
        }

        const allSourceOptions = $('#filterDatabaseName option[value!="all"]').map(function() {
            return {
                value: $(this).val(),
                text: $(this).text().trim(),
                serverId: String($(this).attr('data-server-id') || '')
            };
        }).get();

        function syncDatabaseDropdownByServer($srvEl = $('#filterDatabaseServer'), $dbEl = $('#filterDatabaseName')) {
            if ($srvEl.length === 0 || $dbEl.length === 0) return;
            const selectedServer = String($srvEl.val() || 'all');
            const prevDb = $dbEl.val() || 'all';
            const filtered = selectedServer === 'all' ?
                allSourceOptions :
                allSourceOptions.filter(opt => opt.serverId === selectedServer);

            $dbEl.empty().append(new Option('Semua Database (' + filtered.length + ')', 'all'));
            filtered.forEach(opt => $dbEl.append(new Option(opt.text, opt.value)));

            const stillExists = filtered.some(opt => opt.value === prevDb);
            $dbEl.val(stillExists ? prevDb : 'all');
        }

        if (section === 'dashboard') {
            loadSpCollectorAsync();
        } else {
            syncDatabaseDropdownByServer($('#filterDatabaseServer'), $('#filterDatabaseName'));
        }
        loadDbAsync(1);

        $(document).on('click', '.db-tab-link', function(e) {
            e.preventDefault();
            const tab = $(this).data('tab');
            if (!tab) return;
            currentTab = tab;
            $('.db-tab-link').removeClass('active text-primary').addClass('text-muted');
            $(this).addClass('active text-primary').removeClass('text-muted');

            if (tab === 'servers' || tab === 'sp-templates') {
                $('#dbGlobalFilterBar').addClass('d-none');
            } else {
                $('#dbGlobalFilterBar').removeClass('d-none');
            }

            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
            loadDbAsync(1);
        });

        $('#subtab-database-tab').on('shown.bs.tab', function() {
            currentDashboardTab = 'overview';
            if (overviewStale) {
                loadDbAsync(1);
            }
        });

        $('#subtab-tables-tab').on('shown.bs.tab', function() {
            currentDashboardTab = 'tables';
            if (!tablesLoaded || tablesStale) {
                loadDbTableChartsAsync();
                loadDbTablesAsync(1);
            } else if (window.__dbTableCharts) {
                try {
                    window.__dbTableCharts.top?.resize();
                } catch (e) {}
                try {
                    window.__dbTableCharts.break?.resize();
                } catch (e) {}
            }
        });

        $('#filterDatabaseServer').on('change', function() {
            syncDatabaseDropdownByServer($('#filterDatabaseServer'), $('#filterDatabaseName'));
            loadDbAsync(1);
        });
        $('#projectDomainSelect').on('change', () => reloadActiveDashboardView());
        $('#filterDatabaseName').on('change', () => loadDbAsync(1));

        // Filter, Search, Sort & Export: Tab 1 (Database Overview) — submit via Apply Filter
        $('#formFilterDbOverview').on('submit', function(e) {
            e.preventDefault();
            overviewSearch = $('#filterDbOverviewSearch').val() || '';
            const [col, dir] = String($('#filterDbOverviewSort').val() || 'total_space_mb:desc').split(':');
            overviewSortBy = col || 'total_space_mb';
            overviewSortDir = dir || 'desc';
            loadDbAsync(1);
        });
        $('#btnResetDbOverview').on('click', function() {
            $('#filterDbOverviewServer').val('all');
            $('#filterDbOverviewSearch').val('');
            $('#filterDbOverviewSort').val('total_space_mb:desc');
            overviewSearch = '';
            overviewSortBy = 'total_space_mb';
            overviewSortDir = 'desc';
            loadDbAsync(1);
        });
        $(document).on('click', '.sort-db-overview-col', function(e) {
            e.preventDefault();
            const col = $(this).data('sort');
            if (overviewSortBy === col) {
                overviewSortDir = overviewSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                overviewSortBy = col;
                overviewSortDir = (col === 'database_name' || col === 'engine') ? 'asc' : 'desc';
            }
            loadDbAsync(1);
        });
        $('#btnExportDbOverview').on('click', function() {
            const params = new URLSearchParams({
                scope: 'database',
                domain_slug: $('#projectDomainSelect').val() || 'all',
                server_id: $('#filterDbOverviewServer').val() || 'all',
                database_name: 'all',
                search: $('#filterDbOverviewSearch').val() || '',
                sort_by: overviewSortBy,
                sort_dir: overviewSortDir
            });
            window.location.href = "{{ route('monitoring.database.export') }}?" + params.toString();
        });

        // Filter, Search, Sort & Export: Tab 2 (Table Explorer) — submit via Apply Filter
        $('#formFilterTableExplorer').on('submit', function(e) {
            e.preventDefault();
            currentSearch = $('#filterDbSearch').val() || '';
            const [col, dir] = String($('#filterTablesSort').val() || 'total_space_mb:desc').split(':');
            currentSortBy = col || 'total_space_mb';
            currentSortDir = dir || 'desc';
            loadDbTableChartsAsync();
            loadDbTablesAsync(1);
        });
        $('#btnResetTablesFilter').on('click', function() {
            $('#filterTablesServer').val('all');
            $('#filterDbSearch').val('');
            $('#filterTablesSort').val('total_space_mb:desc');
            currentSearch = '';
            currentPerPage = '25';
            currentSortBy = 'total_space_mb';
            currentSortDir = 'desc';
            loadDbTableChartsAsync();
            loadDbTablesAsync(1);
        });

        $(document).on('change', '#filterDbPerPage', function() {
            currentPerPage = $(this).val() || '25';
            loadDbTablesAsync(1);
        });

        $('#btnResetDbFilter').on('click', function() {
            $('#filterDatabaseServer').val('all');
            syncDatabaseDropdownByServer($('#filterDatabaseServer'), $('#filterDatabaseName'));
            $('#filterDatabaseName').val('all');
            loadDbAsync(1);
        });

        $(document).on('click', '.sort-db-col', function(e) {
            e.preventDefault();
            const col = $(this).data('sort');
            if (currentSortBy === col) {
                currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = col;
                currentSortDir = (col === 'table_name' || col === 'database_name' || col === 'engine') ? 'asc' : 'desc';
            }
            loadDbTablesAsync(1);
        });

        $(document).on('click', '#monitoringDbAsyncContainer .pagination a', function(e) {
            e.preventDefault();
            const url = new URL($(this).attr('href'), window.location.origin);
            loadDbAsync(url.searchParams.get('page') || 1);
        });

        $(document).on('click', '#tableExplorerListContainer .pagination a', function(e) {
            e.preventDefault();
            const url = new URL($(this).attr('href'), window.location.origin);
            loadDbTablesAsync(url.searchParams.get('page') || 1);
        });

        $('#btnExportTableExplorer').on('click', function() {
            const params = new URLSearchParams({
                scope: 'tables',
                domain_slug: $('#projectDomainSelect').val() || 'all',
                database_name: 'all',
                server_id: $('#filterTablesServer').val() || 'all',
                search: currentSearch,
                sort_by: currentSortBy,
                sort_dir: currentSortDir
            });
            window.location.href = "{{ route('monitoring.database.export') }}?" + params.toString();
        });

        AppApi.bindCrud({
            editForm: '#editDbForm',
            editModal: '#editDbModal',
            onReload: reloadActiveDashboardView
        });
        AppApi.bindCrud({
            editForm: '#editSourceForm',
            editModal: '#editSourceModal',
            onReload: reloadActiveDashboardView
        });
        AppApi.bindCrud({
            addForm: '#addServerForm',
            addModal: '#addServerModal',
            editForm: '#editServerForm',
            editModal: '#editServerModal',
            onReload: reloadActiveDashboardView
        });
        AppApi.bindCrud({
            addForm: '#addSpTemplateForm',
            addModal: '#addSpTemplateModal',
            editForm: '#editSpTemplateForm',
            editModal: '#editSpTemplateModal',
            onReload: reloadActiveDashboardView
        });

        $('#addSourceForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submitBtn = form.find('button[type="submit"]');
            const origHtml = submitBtn.html();
            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menjalankan SP...');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: (res) => {
                    const modalEl = document.getElementById('addSourceModal');
                    if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    form[0].reset();
                    const addedList = [];
                    if (res?.data?.source) addedList.push(res.data.source);
                    if (Array.isArray(res?.data?.sources)) addedList.push(...res.data.sources);
                    if (addedList.length > 0) {
                        addedList.forEach(src => {
                            if (src && !allSourceOptions.some(o => o.value === src.database_name && o.serverId === String(src.database_server_id ?? ''))) {
                                allSourceOptions.push({
                                    value: src.database_name,
                                    text: src.label && src.label !== src.database_name ? src.database_name + ' (' + src.label + ')' : src.database_name,
                                    serverId: String(src.database_server_id ?? '')
                                });
                            }
                        });
                        syncDatabaseDropdownByServer();
                    }
                    loadDbAsync(1);
                    if (window.showAppToast) window.showAppToast(res.message || 'Database ditambahkan.', 'success');
                },
                error: (xhr) => {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menambahkan database.', 'danger');
                },
                complete: () => submitBtn.prop('disabled', false).html(origHtml)
            });
        });

        $(document).on('click', '.btn-edit-source', function() {
            const btn = $(this);
            $('#editSourceForm').attr('action', "{{ url('monitoring/api-data/database/sources') }}/" + btn.data('id'));
            $('#editSourceServerId').val(btn.data('server-id'));
            $('#editSourceDbName').val(btn.data('db-name'));
            $('#editSourceLabel').val(btn.data('label'));
            $('#editSourceDomainId').val(btn.data('domain-id'));
            $('#editSourceHost').val(btn.data('host'));
            $('#editSourcePort').val(btn.data('port'));
            $('#editSourceUser').val(btn.data('user'));
            $('#editSourcePass').val('');
        });

        $(document).on('click', '.btn-edit-server', function() {
            const btn = $(this);
            $('#editServerForm').attr('action', "{{ url('monitoring/api-data/database/servers') }}/" + btn.data('id'));
            $('#editServerCode').val(btn.data('code'));
            $('#editServerName').val(btn.data('name'));
            $('#editServerDriver').val(btn.data('driver') || 'sqlsrv');
            $('#editServerConn').val(btn.data('conn'));
            $('#editServerHost').val(btn.data('host'));
            $('#editServerPort').val(btn.data('port'));
            $('#editServerUser').val(btn.data('user'));
            $('#editServerPass').val('');
        });

        $(document).on('click', '.btn-edit-sp-tpl', function() {
            const btn = $(this);
            $('#editSpTemplateForm').attr('action', "{{ url('monitoring/api-data/database/sp-templates') }}/" + btn.data('id'));
            $('#editSpSourceId').val(btn.data('source-id'));
            $('#editSpCode').val(btn.data('code'));
            $('#editSpName').val(btn.data('name'));
            $('#editSpProc').val(btn.data('sp'));
            $('#editSpParams').val(btn.data('params'));
            $('#editSpDescription').val(btn.data('description') || '');
        });

        $(document).on('click', '.btn-edit-db', function() {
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

        let activeRunSpProc = '';
        let activeRunSpDriver = 'SQLSRV';
        let activeRunSpParamsList = [];

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function updateRunSpSqlPreview() {
            const drv = String(activeRunSpDriver || 'SQLSRV').toUpperCase();
            const procHtml = '<span style="color:#fde047;" class="fw-bold">' + escapeHtml(activeRunSpProc) + '</span>';
            const values = activeRunSpParamsList.map((paramName, idx) => {
                const $inp = $('#runSpArgsContainer .run-sp-arg-input').eq(idx);
                const rawVal = $inp.length ? String($inp.val() || '').trim() : '';
                if (rawVal !== '') {
                    return '<span style="color:#86efac;">\'' + escapeHtml(rawVal) + '\'</span>';
                }
                return '<span style="color:#94a3b8; font-style:italic;">' + (idx === 0 ? '&lt;auto&gt;' : 'NULL') + '</span>';
            });

            let previewHtml = '';
            if (drv === 'MYSQL') {
                const argsStr = activeRunSpParamsList.length > 0 ? values.join(', ') : '<span style="color:#94a3b8; font-style:italic;">&lt;auto&gt;</span>';
                previewHtml = '<span style="color:#38bdf8;" class="fw-bold">CALL</span> ' + procHtml + '(' + argsStr + ')';
            } else if (drv === 'PGSQL') {
                const argsStr = activeRunSpParamsList.length > 0 ? values.join(', ') : '<span style="color:#94a3b8; font-style:italic;">&lt;auto&gt;</span>';
                previewHtml = '<span style="color:#38bdf8;" class="fw-bold">SELECT * FROM</span> ' + procHtml + '(' + argsStr + ')';
            } else {
                if (activeRunSpParamsList.length > 0) {
                    const pairs = activeRunSpParamsList.map((paramName, idx) => {
                        return '<span style="color:#93c5fd;">@' + escapeHtml(paramName) + '</span> = ' + values[idx];
                    });
                    previewHtml = '<span style="color:#38bdf8;" class="fw-bold">EXEC</span> ' + procHtml + ' ' + pairs.join(', ');
                } else {
                    previewHtml = '<span style="color:#38bdf8;" class="fw-bold">EXEC</span> ' + procHtml + ' <span style="color:#94a3b8; font-style:italic;">&lt;auto&gt;</span>';
                }
            }

            $('#runSpPreviewDriverBadge').text(drv);
            $('#runSpSqlPreview').html(previewHtml);
        }

        function renderRunSpArgInputs(paramsCsv) {
            const $container = $('#runSpArgsContainer');
            $container.empty();

            const params = String(paramsCsv || '')
                .split(',')
                .map(s => s.trim().replace(/^@+/, ''))
                .filter(Boolean);
            activeRunSpParamsList = params;

            if (params.length === 0) {
                $container.append(
                    '<div class="alert alert-light border fs-8 text-muted mb-0 py-2 px-3">' +
                    '<i class="fa-solid fa-circle-info me-1 text-primary"></i>' +
                    'SP ini tidak memiliki parameter (positional). Langsung klik <strong>Eksekusi SP</strong> untuk menjalankan.' +
                    '</div>'
                );
                updateRunSpSqlPreview();
                return;
            }

            $container.append('<div class="fs-7 fw-semibold text-dark">Nilai Argumen Parameter SP</div>');

            params.forEach((paramName) => {
                const $row = $('<div class="row g-2 align-items-center"></div>');
                const $colLabel = $('<div class="col-sm-5"></div>').append(
                    $('<label class="col-form-label fs-6 fw-bold font-monospace text-success py-0 mb-0 text-break"></label>').text(paramName)
                );
                const $colInput = $('<div class="col-sm-7"></div>').append(
                    $('<input type="text" class="form-control fs-6 font-monospace run-sp-arg-input">')
                    .attr('name', 'sp_args[' + paramName + ']')
                    .attr('placeholder', 'Masukkan nilai ' + paramName)
                );
                $row.append($colLabel, $colInput);
                $container.append($row);
            });

            updateRunSpSqlPreview();
        }

        $(document).on('input', '#runSpArgsContainer .run-sp-arg-input', updateRunSpSqlPreview);

        $(document).on('click', '.btn-run-sp-modal', function() {
            const btn = $(this);
            const spId = btn.data('id');
            const spTitle = btn.data('name') || 'Stored Procedure';
            const spProc = btn.data('sp') || '-';
            const spParams = String(btn.data('params') || '');
            const spDbName = btn.data('db-name') || '-';
            const serverName = btn.data('server-name') || 'Default Server';
            const driver = String(btn.data('driver') || 'SQLSRV').toUpperCase();
            const description = String(btn.attr('data-description') || '').trim();

            activeRunSpProc = spProc;
            activeRunSpDriver = driver;

            $('#runSpTemplateId').val(spId);
            $('#runSpDisplayTitle').text(spTitle);
            $('#runSpDisplayProc').text(spProc);
            $('#runSpDisplayDb').text(spDbName);
            $('#runSpDisplayServer').text(serverName);
            $('#runSpDisplayDriver').text(driver);

            if (description !== '') {
                $('#runSpDisplayDescription').text(description);
                $('#runSpDescriptionWrapper').removeClass('d-none');
            } else {
                $('#runSpDisplayDescription').text('');
                $('#runSpDescriptionWrapper').addClass('d-none');
            }

            renderRunSpArgInputs(spParams);
        });

        $('#runSpForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submitBtn = form.find('button[type="submit"]');
            const origHtml = submitBtn.html();
            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menjalankan SP...');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: (res) => {
                    const modalEl = document.getElementById('runSpModal');
                    if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    reloadActiveDashboardView();
                    if (window.showAppToast) window.showAppToast(res.message || 'SP berhasil dijalankan.', 'success');
                },
                error: (xhr) => {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menjalankan SP.', 'danger');
                },
                complete: () => submitBtn.prop('disabled', false).html(origHtml)
            });
        });

        $(document).on('submit', '.form-monitoring-action', function(e) {
            e.preventDefault();
            const form = $(this);
            const msg = form.data('confirm') || 'Lanjutkan aksi ini?';
            const exec = () => $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: (res) => {
                    reloadActiveDashboardView();
                    if (window.showAppToast) window.showAppToast(res.message || 'Berhasil.', 'success');
                },
                error: (xhr) => {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal.', 'danger');
                }
            });
            if (typeof window.appConfirm === 'function') {
                window.appConfirm(msg, {
                    title: form.data('title') || 'Konfirmasi',
                    confirmText: form.data('confirm-text') || 'Ya'
                }).then((ok) => {
                    if (ok) exec();
                });
            } else if (confirm(msg)) {
                exec();
            }
        });
    });
</script>
@endpush