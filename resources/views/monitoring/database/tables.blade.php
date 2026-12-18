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

{{-- TABEL PRODUCTION TABLES INVENTORY --}}
<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-table text-primary me-2"></i>Production Tables Inventory ({{ number_format($totalRowsBadge) }} Tabel)</h2>
            @if ($databases instanceof \Illuminate\Pagination\AbstractPaginator && $databases->total() > 0)
                <span class="fs-8 text-muted">Menampilkan {{ $databases->firstItem() }}–{{ $databases->lastItem() }} dari {{ number_format($databases->total()) }} tabel</span>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <select id="filterDbPerPage" class="form-select form-select-sm fs-8" style="width: 120px;">
                @foreach ([15, 25, 50, 100] as $pp)
                    <option value="{{ $pp }}" @selected((int) ($perPage ?? 25) === $pp)>{{ $pp }} baris</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4"><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="database_name">Database <i class="fa-solid {{ $sortIcon('database_name') }}"></i></a></th>
                    <th><a href="#" class="text-decoration-none text-muted sort-db-col d-inline-flex align-items-center gap-1" data-sort="engine">Server / Engine <i class="fa-solid {{ $sortIcon('engine') }}"></i></a></th>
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
                        $serverLabel = $db->source?->server?->name ?? $db->engine ?? 'SQL Server';
                        $lowerEngine = strtolower($serverLabel);
                        $engineBadge = match (true) {
                            str_contains($lowerEngine, 'mysql') || str_contains($lowerEngine, 'maria') => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                            str_contains($lowerEngine, 'postgre') || str_contains($lowerEngine, 'pgsql') => 'bg-primary-subtle text-primary border-primary-subtle',
                            str_contains($lowerEngine, 'sql server') || str_contains($lowerEngine, 'sqlsrv') => 'bg-info-subtle text-info-emphasis border-info-subtle',
                            default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 fs-8 font-monospace text-primary fw-semibold">{{ $db->database_name ?: ($db->domain->fqdn ?? '-') }}</td>
                        <td><span class="badge {{ $engineBadge }} border px-2 py-1">{{ $serverLabel }}</span></td>
                        <td class="py-2"><span class="fw-bold text-dark font-monospace">{{ $db->schema_name }}.{{ $db->table_name }}</span></td>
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
                    <tr><td colspan="10" class="text-center py-5 text-muted">Belum ada data tabel. Klik <strong>Sinkronisasi SP</strong> di atas untuk memuat statistik.</td></tr>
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
