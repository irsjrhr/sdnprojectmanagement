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
            <span class="text-muted fs-7">Statistik kapasitas tabel produksi via Stored Procedure &amp; koneksi database dinamis</span>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @can('monitoring.database.create')
        <form action="{{ route('monitoring.database.sources.sync') }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Sinkronisasi Semua Database" data-confirm-text="Ya, Jalankan SP" data-confirm="Jalankan SP statistik untuk seluruh database terdaftar?">
            @csrf
            <button type="submit" class="btn btn-light border fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2">
                <i class="fa-solid fa-rotate text-success"></i> Sync Semua SP
            </button>
        </form>
        <button type="button" class="btn btn-primary fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSourceModal">
            <i class="fa-solid fa-plus"></i> Tambah Database (SP)
        </button>
        <button type="button" class="btn btn-light border fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addDbTypeModal">
            <i class="fa-solid fa-layer-group text-info"></i> Tambah Jenis DB &amp; SP
        </button>
        <button type="button" class="btn btn-light border fs-7 rounded-3 fw-semibold px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addDbModal">
            <i class="fa-solid fa-table"></i> Tambah Tabel Manual
        </button>
        @endcan
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    @include('monitoring.partials.domain-selector', ['domains' => $domains])

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="filterDatabaseType" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Jenis/Koneksi SP Database </label>
                <select id="filterDatabaseType" class="form-select fs-7">
                    <option value="all">Semua Jenis ({{ ($databaseTypes ?? collect())->count() }})</option>
                    @foreach (($databaseTypes ?? collect()) as $dbt)
                    <option value="{{ $dbt->id }}">{{ $dbt->name }} ({{ $dbt->sp_name }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="filterDatabaseName" class="form-label fs-8 fw-bold text-uppercase text-muted mb-1">Database Terdaftar</label>
                <select id="filterDatabaseName" class="form-select fs-7">
                    <option value="all">Semua Database ({{ ($sources ?? collect())->count() }})</option>
                    @foreach (($sources ?? collect()) as $src)
                    <option value="{{ $src->database_name }}" data-type-id="{{ $src->database_type_id }}">{{ $src->database_name }} @if($src->label && $src->label !== $src->database_name) ({{ $src->label }}) @endif</option>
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
            <div class="fs-7">Memuat inventory &amp; grafik kapasitas database...</div>
        </div>
    </div>
</div>

@can('monitoring.database.create')
<div class="modal fade" id="addSourceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-database text-primary me-2"></i>Tambah Database Monitoring (SP)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addSourceForm" action="{{ route('monitoring.database.sources.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Jenis Database &amp; SP <span class="text-danger">*</span></label>
                        <select name="database_type_id" class="form-select fs-7" required>
                            @foreach (($databaseTypes ?? collect()) as $dbt)
                            <option value="{{ $dbt->id }}">{{ $dbt->name }} — {{ $dbt->sp_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Database <span class="text-danger">*</span></label>
                        <textarea name="database_name" rows="4" class="form-control fs-7 font-monospace" placeholder="Isi 1 database atau paste banyak sekaligus (pisahkan per baris / koma), contoh:&#10;BOSNET1&#10;core_dev&#10;core_prod" required></textarea>
                        <div class="form-text fs-8">Bisa isi 1 nama database atau banyak sekaligus (pisahkan dengan baris baru / Enter atau koma).</div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Label / Alias (Opsional)</label>
                        <input type="text" name="label" class="form-control fs-7" placeholder="contoh: SDN Project Management DB">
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
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-primary me-1"></i>Koneksi Server Dinamis (Opsional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" class="form-control form-control-sm font-monospace" placeholder="kosongkan untuk server default">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" class="form-control form-control-sm font-monospace" placeholder="1433 / 3306">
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
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-play me-1"></i> Simpan &amp; Jalankan SP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addDbTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-layer-group text-info me-2"></i>Tambah Jenis Database &amp; SP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addDbTypeForm" action="{{ route('monitoring.database.types.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control fs-7 font-monospace" placeholder="sqlsrv_bi" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Jenis Database <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fs-7" placeholder="SQL Server BI" required>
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
                            <label class="form-label fs-7 fw-semibold">Default Port</label>
                            <input type="number" name="default_port" class="form-control fs-7 font-monospace" value="1433">
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Laravel Connection Name (Fallback Opsional)</label>
                        <input type="text" name="connection_name" class="form-control fs-7 font-monospace" placeholder="kosongkan jika pakai koneksi dinamis">
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Stored Procedure <span class="text-danger">*</span></label>
                        <input type="text" name="sp_name" class="form-control fs-7 font-monospace" placeholder="dbo.SP_Get_DatabaseTableStatistics" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Template Eksekusi SQL <span class="text-danger">*</span></label>
                        <input type="text" name="exec_template" class="form-control fs-7 font-monospace" value="EXEC {sp_name} @DatabaseName = ?" required>
                        <div class="form-text fs-8">Gunakan <code>{sp_name}</code> untuk nama SP dan <code>?</code> untuk parameter nama database (mis. <code>CALL {sp_name}(?)</code>).</div>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-info me-1"></i>Koneksi Server Dinamis (Opsional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" class="form-control form-control-sm font-monospace" placeholder="mis. 10.16.8.10 (kosongkan = default)">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" class="form-control form-control-sm font-monospace" placeholder="1433 / 3306">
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
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan Jenis DB</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addDbModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Tambah Inventory Tabel Database (Manual)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addDbForm" action="{{ route('monitoring.database.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Domain</label>
                        <select name="domain_id" class="form-select fs-7">
                            <option value="">-- Opsional --</option>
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
<div class="modal fade" id="editSourceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-server text-primary me-2"></i>Edit Koneksi Database (SP)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editSourceForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Jenis Database &amp; SP <span class="text-danger">*</span></label>
                        <select name="database_type_id" id="editSourceTypeId" class="form-select fs-7" required>
                            @foreach (($databaseTypes ?? collect()) as $dbt)
                            <option value="{{ $dbt->id }}">{{ $dbt->name }} — {{ $dbt->sp_name }}</option>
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
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-primary me-1"></i>Koneksi Server Dinamis (Opsional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" id="editSourceHost" class="form-control form-control-sm font-monospace" placeholder="kosongkan untuk server default">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" id="editSourcePort" class="form-control form-control-sm font-monospace">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Username</label>
                                <input type="text" name="db_username" id="editSourceUser" class="form-control form-control-sm font-monospace" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Password Baru</label>
                                <input type="password" name="db_password" id="editSourcePass" class="form-control form-control-sm" placeholder="kosongkan jika tidak diubah" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">
                        <i class="fa-solid fa-play me-1"></i> Update &amp; Jalankan SP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editDbTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0">Edit Jenis Database &amp; SP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editDbTypeForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-7 fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editDbTypeCode" class="form-control fs-7 font-monospace" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-7 fw-semibold">Nama Jenis Database <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editDbTypeName" class="form-control fs-7" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Driver PDO <span class="text-danger">*</span></label>
                            <select name="driver" id="editDbTypeDriver" class="form-select fs-7" required>
                                <option value="sqlsrv">sqlsrv (SQL Server)</option>
                                <option value="mysql">mysql (MySQL / MariaDB)</option>
                                <option value="pgsql">pgsql (PostgreSQL)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Default Port</label>
                            <input type="number" name="default_port" id="editDbTypePort" class="form-control fs-7 font-monospace">
                        </div>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Laravel Connection Name (Fallback Opsional)</label>
                        <input type="text" name="connection_name" id="editDbTypeConn" class="form-control fs-7 font-monospace">
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Stored Procedure <span class="text-danger">*</span></label>
                        <input type="text" name="sp_name" id="editDbTypeSp" class="form-control fs-7 font-monospace" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Template Eksekusi SQL <span class="text-danger">*</span></label>
                        <input type="text" name="exec_template" id="editDbTypeTpl" class="form-control fs-7 font-monospace" required>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fs-8 fw-bold text-uppercase text-muted mb-2"><i class="fa-solid fa-plug text-info me-1"></i>Koneksi Server Dinamis (Opsional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label fs-8 fw-semibold mb-1">Host / IP Server</label>
                                <input type="text" name="db_host" id="editDbTypeHost" class="form-control form-control-sm font-monospace" placeholder="kosongkan untuk server default">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-8 fw-semibold mb-1">Port</label>
                                <input type="number" name="db_port" id="editDbTypeDbPort" class="form-control form-control-sm font-monospace">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Username</label>
                                <input type="text" name="db_username" id="editDbTypeUser" class="form-control form-control-sm font-monospace" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-8 fw-semibold mb-1">Password Baru</label>
                                <input type="password" name="db_password" id="editDbTypePass" class="form-control form-control-sm" placeholder="kosongkan jika tidak diubah" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Update Jenis DB</button>
                </div>
            </form>
        </div>
    </div>
</div>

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
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    $(function() {
        const asyncUrl = "{{ route('monitoring.database.async') }}";
        let currentSortBy = 'total_space_mb';
        let currentSortDir = 'desc';
        let currentSearch = '';
        let currentPerPage = '25';

        function loadDbAsync(page = 1) {
            const slug = $('#projectDomainSelect').val() || 'all';
            const dbName = $('#filterDatabaseName').val() || 'all';
            const dbTypeId = $('#filterDatabaseType').val() || 'all';
            const label = $('#projectDomainSelect option:selected').text().trim();
            $('#currentActiveDomainBadge').html('<i class="fa-solid fa-globe text-primary me-1"></i> ' + label);
            AppApi.loadHtml(asyncUrl, {
                domain_slug: slug,
                database_name: dbName,
                database_type_id: dbTypeId,
                search: currentSearch,
                sort_by: currentSortBy,
                sort_dir: currentSortDir,
                per_page: currentPerPage,
                page: page
            }, '#monitoringDbAsyncContainer');
        }

        const allSourceOptions = $('#filterDatabaseName option[value!="all"]').map(function() {
            return {
                value: $(this).val(),
                text: $(this).text().trim(),
                typeId: String($(this).attr('data-type-id') || '')
            };
        }).get();

        function syncDatabaseDropdownByType() {
            const selectedType = String($('#filterDatabaseType').val() || 'all');
            const prevDb = $('#filterDatabaseName').val() || 'all';
            const filtered = selectedType === 'all' ?
                allSourceOptions :
                allSourceOptions.filter(opt => opt.typeId === selectedType);

            const $select = $('#filterDatabaseName');
            $select.empty().append(new Option('Semua Database (' + filtered.length + ')', 'all'));
            filtered.forEach(opt => $select.append(new Option(opt.text, opt.value)));

            const stillExists = filtered.some(opt => opt.value === prevDb);
            $select.val(stillExists ? prevDb : 'all');
        }

        syncDatabaseDropdownByType();
        loadDbAsync(1);
        $('#filterDatabaseType').on('change', function() {
            syncDatabaseDropdownByType();
            loadDbAsync(1);
        });
        $('#projectDomainSelect, #filterDatabaseName').on('change', () => loadDbAsync(1));

        let searchTimer = null;
        $(document).on('input', '#filterDbSearch', function() {
            currentSearch = $(this).val() || '';
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => loadDbAsync(1), 350);
        });

        $(document).on('change', '#filterDbPerPage', function() {
            currentPerPage = $(this).val() || '25';
            loadDbAsync(1);
        });

        $('#btnResetDbFilter').on('click', function() {
            $('#filterDatabaseType').val('all');
            syncDatabaseDropdownByType();
            $('#filterDatabaseName').val('all');
            currentSearch = '';
            currentPerPage = '25';
            currentSortBy = 'total_space_mb';
            currentSortDir = 'desc';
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
            loadDbAsync(1);
        });

        $(document).on('click', '#monitoringDbAsyncContainer .pagination a', function(e) {
            e.preventDefault();
            const url = new URL($(this).attr('href'), window.location.origin);
            loadDbAsync(url.searchParams.get('page') || 1);
        });

        $(document).on('click', '#btnExportDbInventory', function() {
            const params = new URLSearchParams({
                domain_slug: $('#projectDomainSelect').val() || 'all',
                database_name: $('#filterDatabaseName').val() || 'all',
                database_type_id: $('#filterDatabaseType').val() || 'all',
                search: currentSearch,
                sort_by: currentSortBy,
                sort_dir: currentSortDir
            });
            window.location.href = "{{ route('monitoring.database.export') }}?" + params.toString();
        });

        AppApi.bindCrud({
            addForm: '#addDbForm',
            addModal: '#addDbModal',
            editForm: '#editDbForm',
            editModal: '#editDbModal',
            onReload: loadDbAsync
        });

        AppApi.bindCrud({
            addForm: '#addDbTypeForm',
            addModal: '#addDbTypeModal',
            editForm: '#editDbTypeForm',
            editModal: '#editDbTypeModal',
            onReload: loadDbAsync
        });

        AppApi.bindCrud({
            editForm: '#editSourceForm',
            editModal: '#editSourceModal',
            onReload: loadDbAsync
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
                            if (src && !allSourceOptions.some(o => o.value === src.database_name)) {
                                allSourceOptions.push({
                                    value: src.database_name,
                                    text: src.label && src.label !== src.database_name ?
                                        src.database_name + ' (' + src.label + ')' : src.database_name,
                                    typeId: String(src.database_type_id ?? '')
                                });
                            }
                        });
                        syncDatabaseDropdownByType();
                    }
                    loadDbAsync();
                    if (window.showAppToast) window.showAppToast(res.message || 'Database ditambahkan.', 'success');
                },
                error: (xhr) => {
                    if (window.showAppToast) window.showAppToast(xhr.responseJSON?.message || 'Gagal menambahkan database.', 'danger');
                },
                complete: () => {
                    submitBtn.prop('disabled', false).html(origHtml);
                }
            });
        });

        $(document).on('click', '.btn-edit-source', function() {
            const btn = $(this);
            $('#editSourceForm').attr('action', "{{ url('monitoring/api-data/database/sources') }}/" + btn.data('id'));
            $('#editSourceTypeId').val(btn.data('type-id'));
            $('#editSourceDbName').val(btn.data('db-name'));
            $('#editSourceLabel').val(btn.data('label'));
            $('#editSourceDomainId').val(btn.data('domain-id'));
            $('#editSourceHost').val(btn.data('host'));
            $('#editSourcePort').val(btn.data('port'));
            $('#editSourceUser').val(btn.data('user'));
            $('#editSourcePass').val('');
        });

        $(document).on('click', '.btn-edit-db-type', function() {
            const btn = $(this);
            $('#editDbTypeForm').attr('action', "{{ url('monitoring/api-data/database/types') }}/" + btn.data('id'));
            $('#editDbTypeCode').val(btn.data('code'));
            $('#editDbTypeName').val(btn.data('name'));
            $('#editDbTypeDriver').val(btn.data('driver') || 'sqlsrv');
            $('#editDbTypePort').val(btn.data('port'));
            $('#editDbTypeHost').val(btn.data('host'));
            $('#editDbTypeDbPort').val(btn.data('db-port'));
            $('#editDbTypeUser').val(btn.data('user'));
            $('#editDbTypePass').val('');
            $('#editDbTypeConn').val(btn.data('conn'));
            $('#editDbTypeSp').val(btn.data('sp'));
            $('#editDbTypeTpl').val(btn.data('tpl'));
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
                    loadDbAsync();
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