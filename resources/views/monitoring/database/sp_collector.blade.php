{{-- SECTION: SP COLLECTOR (KONFIG & EKSEKUSI SP PENGUMPUL TABEL) --}}
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-3 mb-3">
        <div>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-9 text-uppercase mb-1">SP Collector</span>
            <h2 class="h6 fw-bold text-dark mb-0"><i class="fa-solid fa-code text-warning me-2"></i>Konfig &amp; Eksekusi SP Pengumpul Tabel</h2>
            <span class="fs-8 text-muted">Pilih SP yang terdaftar untuk dijalankan (read-only) guna mengkolek &amp; memperbarui statistik tabel produksi</span>
        </div>
        @can('monitoring.database.create')
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3 d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addSpTemplateModal">
                <i class="fa-solid fa-plus"></i> Tambah Konfig SP
            </button>
        @endcan
    </div>
    <div class="border rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-7">
                <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                    <tr>
                        <th class="ps-4">Nama SP</th>
                        <th>Database Tempat SP (Server &amp; Driver)</th>
                        <th>Stored Procedure</th>
                        <th>Parameter</th>
                        <th class="pe-4 text-end">Aksi Eksekusi &amp; Konfig</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse (($spTemplates ?? collect()) as $sp)
                        @php
                            $dbSrc = $sp->databaseSource;
                            $srv = $dbSrc?->server ?? $sp->server;
                            $drv = strtoupper($srv?->driver ?? $sp->driver ?? 'sqlsrv');
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark">{{ $sp->name }}</span>
                                <div class="fs-9 font-monospace text-muted">{{ $sp->code }}</div>
                                @if(!empty($sp->description))
                                    <div class="fs-8 text-muted mt-1">{{ \Illuminate\Support\Str::limit($sp->description, 90) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-bold font-monospace text-primary">{{ $dbSrc?->database_name ?? ($sp->sp_database ?: '-') }}</span>
                                <div class="fs-9 text-muted mt-1">
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $srv?->name ?? 'Default Server' }}</span>
                                    <span class="badge bg-light text-dark border font-monospace ms-1">{{ $drv }}</span>
                                </div>
                            </td>
                            <td class="font-monospace fs-8">{{ $sp->sp_name }}</td>
                            <td class="font-monospace fs-8 text-success">{{ $sp->sp_params ?: '(positional)' }}</td>
                            <td class="pe-4 text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    @can('monitoring.database.create')
                                        <button type="button" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center gap-1 btn-run-sp-modal"
                                            data-bs-toggle="modal" data-bs-target="#runSpModal"
                                            data-id="{{ $sp->id }}"
                                            data-name="{{ $sp->name }}"
                                            data-sp="{{ $sp->sp_name }}"
                                            data-params="{{ $sp->sp_params }}"
                                            data-server-id="{{ $srv?->id }}"
                                            data-server-name="{{ $srv?->name ?? 'Default Server' }}"
                                            data-driver="{{ $drv }}"
                                            data-db-name="{{ $dbSrc?->database_name ?? $sp->sp_database }}"
                                            data-description="{{ $sp->description }}"
                                            title="Jalankan SP &amp; Isi Argumen">
                                            <i class="fa-solid fa-play"></i> Jalankan SP
                                        </button>
                                    @endcan
                                    @can('monitoring.database.update')
                                        <button type="button" class="btn btn-sm btn-light border btn-edit-sp-tpl"
                                            data-bs-toggle="modal" data-bs-target="#editSpTemplateModal"
                                            data-id="{{ $sp->id }}" data-source-id="{{ $sp->database_source_id }}"
                                            data-code="{{ $sp->code }}" data-name="{{ $sp->name }}"
                                            data-sp="{{ $sp->sp_name }}" data-params="{{ $sp->sp_params }}" data-description="{{ $sp->description }}" title="Edit Konfig SP">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('monitoring.database.delete')
                                        <form action="{{ route('monitoring.database.sp-templates.destroy', $sp->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Hapus Konfig SP" data-confirm-text="Ya, Hapus" data-confirm="Hapus SP {{ $sp->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Konfig SP"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada Konfig SP. Klik <strong>Tambah Konfig SP</strong> untuk mendaftarkan SP pengumpul tabel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
