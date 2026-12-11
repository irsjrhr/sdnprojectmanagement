@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">Module Name</th>
                    <th>App</th>
                    <th>Slug</th>
                    <th>Description</th>
                    <th>Permissions</th>
                    <th class="pe-4 text-end" style="width: 140px;">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($modules as $mod)
                    <tr>
                        <td class="ps-4 fw-bold text-dark">
                            <i class="fa-solid fa-cube text-info me-2"></i>{{ $mod->name }}
                        </td>
                        <td>
                            @if ($mod->app)
                                <span class="badge bg-primary-subtle text-primary">{{ $mod->app->name }}</span>
                            @else
                                <span class="text-muted fs-8">-</span>
                            @endif
                        </td>
                        <td><code>{{ $mod->slug }}</code></td>
                        <td class="text-secondary">{{ $mod->description ?? '-' }}</td>
                        <td>
                            <button
                                type="button"
                                class="btn btn-sm bg-info-subtle text-info border-0 fw-semibold btn-view-permissions"
                                data-name="{{ $mod->name }}"
                                data-app="{{ $mod->app->name ?? '-' }}"
                                data-permissions='@json($mod->permissions->map(fn ($p) => ["id" => $p->id, "name" => $p->name, "guard_name" => $p->guard_name])->values())'
                                data-bs-toggle="modal"
                                data-bs-target="#viewModulePermissionsModal"
                                title="Lihat Daftar Permission"
                            >
                                <i class="fa-solid fa-key me-1"></i> {{ $mod->permissions_count }} {{ Str::plural('Permission', $mod->permissions_count) }}
                            </button>
                        </td>
                        <td class="pe-4 text-end">
                            @can('master.module.update')
                            <button
                                type="button"
                                class="btn btn-sm btn-light border btn-edit-module"
                                data-id="{{ $mod->id }}"
                                data-app-id="{{ $mod->app_id ?? '' }}"
                                data-name="{{ $mod->name }}"
                                data-slug="{{ $mod->slug }}"
                                data-description="{{ $mod->description ?? '' }}"
                                data-bs-toggle="modal"
                                data-bs-target="#editModuleModal"
                                title="Edit Module"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('master.module.delete')
                            <form method="POST" action="{{ route('master.module.destroy', $mod) }}" class="d-inline form-delete-async" data-confirm="Hapus module {{ $mod->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light text-danger border" title="Hapus Module">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada data module yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($modules instanceof \Illuminate\Pagination\LengthAwarePaginator && $modules->total() > 0)
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8 text-muted">
            <div>Menampilkan {{ $modules->firstItem() }}–{{ $modules->lastItem() }} dari {{ $modules->total() }} module</div>
            <div>{{ $modules->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
