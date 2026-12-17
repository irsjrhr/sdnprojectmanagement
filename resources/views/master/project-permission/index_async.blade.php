@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Module</th>
                    <th>Slug Permission</th>
                    <th>Nama Tampilan</th>
                    <th>Deskripsi</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($permissions as $perm)
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                <i class="{{ $perm->module->icon ?? 'fa-solid fa-cube' }} me-1"></i>
                                {{ $perm->module->name ?? ($perm->group_name ?: '-') }}
                            </span>
                        </td>
                        <td><code class="fs-8 fw-semibold">{{ $perm->slug }}</code></td>
                        <td class="fw-semibold text-dark">{{ $perm->name }}</td>
                        <td class="fs-8 text-secondary">{{ $perm->description ?: '-' }}</td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('master.project-permission.update')
                                    <button type="button"
                                        class="btn btn-sm btn-light border btn-edit-project-permission d-inline-flex align-items-center justify-content-center"
                                        style="width: 32px; height: 32px; padding: 0;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editProjectPermissionModal"
                                        data-id="{{ $perm->id }}"
                                        data-module-id="{{ $perm->project_module_id }}"
                                        data-slug="{{ $perm->slug }}"
                                        data-name="{{ $perm->name }}"
                                        data-description="{{ $perm->description }}"
                                        title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('master.project-permission.delete')
                                    <form action="{{ route('master.project-permission.destroy', $perm->id) }}" method="POST" class="d-inline-flex m-0 form-delete-async" data-confirm="Hapus permission {{ $perm->slug }}?">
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
                        <td colspan="5" class="text-center py-5 text-muted">Belum ada data Project Permission.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($permissions instanceof \Illuminate\Pagination\AbstractPaginator && $permissions->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <span class="fs-8 text-muted">Menampilkan {{ $permissions->firstItem() }}–{{ $permissions->lastItem() }} dari {{ $permissions->total() }} permission</span>
            <div>{{ $permissions->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
