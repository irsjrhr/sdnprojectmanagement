@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">Role Name</th>
                    <th>Guard</th>
                    <th>Permissions</th>
                    <th>Users Count</th>
                    <th class="pe-4 text-end">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($roles as $role)
                    <tr>
                        <td class="ps-4 fw-bold text-dark">
                            @if (strtolower($role->name) === 'super admin')
                                <i class="fa-solid fa-crown text-warning me-2"></i>
                            @else
                                <i class="fa-solid fa-user-shield text-primary me-2"></i>
                            @endif
                            {{ $role->name }}
                        </td>
                        <td><code>{{ $role->guard_name }}</code></td>
                        <td><span class="badge bg-info-subtle text-info">{{ $role->permissions_count }} Permissions</span></td>
                        <td><span class="badge bg-light text-dark border">{{ $role->users_count }} Users</span></td>
                        <td class="pe-4 text-end">
                            @can('master.role.permission')
                            <a
                                href="{{ route('master.role.createrolepermission', Crypt::encrypt($role->id)) }}"
                                class="btn btn-sm btn-outline-primary me-1"
                                title="Set Permissions"
                            >
                                <i class="fa-solid fa-key me-1"></i> Permissions
                            </a>
                            @endcan
                            @if (strtolower($role->name) !== 'super admin')
                                @can('master.role.update')
                                <button
                                    type="button"
                                    class="btn btn-sm btn-light border btn-edit-role"
                                    data-id="{{ $role->id }}"
                                    data-name="{{ $role->name }}"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editRoleModal"
                                    title="Edit Role Name"
                                >
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                @endcan
                                @can('master.role.delete')
                                <form method="POST" action="{{ route('master.role.destroy', $role) }}" class="d-inline form-delete-async" data-confirm="Hapus role {{ $role->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light text-danger border" title="Delete Role"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada data role yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($roles instanceof \Illuminate\Pagination\LengthAwarePaginator && $roles->total() > 0)
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8 text-muted">
            <div>Menampilkan {{ $roles->firstItem() }}–{{ $roles->lastItem() }} dari {{ $roles->total() }} role</div>
            <div>{{ $roles->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
