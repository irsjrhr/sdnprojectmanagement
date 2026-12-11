@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">Permission Name</th>
                    <th>Module</th>
                    <th>Guard</th>
                    <th>Assigned Roles</th>
                    <th class="pe-4 text-end" style="width: 140px;">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($permissions as $perm)
                    @php
                        $module = $perm->module?->name ?? ucfirst(explode('.', $perm->name)[0] ?? 'General');
                        $assignedRoles = $perm->roles->map(fn ($r) => [
                            'name' => $r->name,
                            'url' => route('master.role.createrolepermission', Crypt::encrypt($r->id)),
                        ])->values();
                    @endphp
                    <tr>
                        <td class="ps-4 fw-bold text-dark font-monospace fs-8">{{ $perm->name }}</td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ $module }}</span></td>
                        <td><code>{{ $perm->guard_name }}</code></td>
                        <td>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-info btn-view-roles"
                                data-name="{{ $perm->name }}"
                                data-roles='@json($assignedRoles)'
                                data-bs-toggle="modal"
                                data-bs-target="#viewRolesModal"
                            >
                                <i class="fa-solid fa-user-shield me-1"></i>
                                {{ $assignedRoles->count() }} {{ Str::plural('Role', $assignedRoles->count()) }}
                            </button>
                        </td>
                        <td class="pe-4 text-end">
                            @can('master.permission.update')
                            <button
                                type="button"
                                class="btn btn-sm btn-light border btn-edit-perm"
                                data-id="{{ $perm->id }}"
                                data-name="{{ $perm->name }}"
                                data-module-id="{{ $perm->module_id ?? '' }}"
                                data-bs-toggle="modal"
                                data-bs-target="#editPermissionModal"
                                title="Edit Permission"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('master.permission.delete')
                            <form method="POST" action="{{ route('master.permission.destroy', $perm) }}" class="d-inline form-delete-async" data-confirm="Hapus permission {{ $perm->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light text-danger border" title="Hapus Permission">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada data permission yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($permissions instanceof \Illuminate\Pagination\LengthAwarePaginator && $permissions->total() > 0)
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8 text-muted">
            <div>Menampilkan {{ $permissions->firstItem() }}–{{ $permissions->lastItem() }} dari {{ $permissions->total() }} permission</div>
            <div>{{ $permissions->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
