@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Module</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Urutan</th>
                    <th class="text-center">Permission</th>
                    <th class="text-center">Status</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($modules as $mod)
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-3">
                                    <i class="{{ $mod->icon ?: 'fa-solid fa-cube' }}"></i>
                                </span>
                                <span class="fw-bold text-dark">{{ $mod->name }}</span>
                            </div>
                        </td>
                        <td><code class="fs-8">{{ $mod->slug }}</code></td>
                        <td class="fs-8 text-secondary">{{ $mod->description ?: '-' }}</td>
                        <td class="text-center font-monospace">{{ (int) $mod->sort_order }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($mod->permissions_count ?? 0) }}</span>
                        </td>
                        <td class="text-center">
                            @if ($mod->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Nonaktif</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('master.project-module.update')
                                    <button type="button"
                                        class="btn btn-sm btn-light border btn-edit-project-module d-inline-flex align-items-center justify-content-center"
                                        style="width: 32px; height: 32px; padding: 0;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editProjectModuleModal"
                                        data-id="{{ $mod->id }}"
                                        data-name="{{ $mod->name }}"
                                        data-slug="{{ $mod->slug }}"
                                        data-icon="{{ $mod->icon }}"
                                        data-sort="{{ $mod->sort_order }}"
                                        data-description="{{ $mod->description }}"
                                        data-active="{{ $mod->is_active ? 1 : 0 }}"
                                        title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('master.project-module.delete')
                                    <form action="{{ route('master.project-module.destroy', $mod->id) }}" method="POST" class="d-inline-flex m-0 form-delete-async" data-confirm="Hapus Project Module {{ $mod->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">Belum ada data Project Module.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($modules instanceof \Illuminate\Pagination\AbstractPaginator && $modules->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <span class="fs-8 text-muted">Menampilkan {{ $modules->firstItem() }}–{{ $modules->lastItem() }} dari {{ $modules->total() }} module</span>
            <div>{{ $modules->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
