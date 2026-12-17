@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">Active Schemas</span><h3 class="fw-bold my-1 text-dark">{{ (int) ($metrics['schemaCount'] ?? 0) }} Schemas</h3></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">Total Monitored Tables</span><h3 class="fw-bold my-1 text-primary">{{ (int) ($metrics['tableCount'] ?? 0) }} Tables</h3></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">Total Size</span><h3 class="fw-bold my-1 text-warning">{{ number_format((float) ($metrics['totalSizeGb'] ?? 0), 2) }} GB</h3></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">Combined IOPS</span><h3 class="fw-bold my-1 text-success">{{ number_format((int) ($metrics['totalIops'] ?? 0)) }} IOPS</h3></div></div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3">
        <h2 class="h6 fw-bold mb-0">Production Tables Inventory by Project Domain</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Production Table Name</th>
                    <th>Domain</th>
                    <th class="text-end">Rows</th>
                    <th class="text-end">Size (Data + Idx)</th>
                    <th class="text-center">IOPS</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($databases as $db)
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="fw-bold text-dark font-monospace">{{ $db->schema_name }}.{{ $db->table_name }}</span>
                            <div class="fs-9 text-muted">{{ $db->engine }}</div>
                        </td>
                        <td class="fs-8">{{ $db->domain->fqdn ?? '-' }}</td>
                        <td class="text-end font-monospace">{{ number_format((int) $db->row_count) }}</td>
                        <td class="text-end font-monospace fs-8">{{ number_format((float) $db->data_size_mb + (float) $db->index_size_mb, 1) }} MB</td>
                        <td class="text-center font-monospace">{{ (int) $db->iops }}</td>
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
                    <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada data inventory database.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
