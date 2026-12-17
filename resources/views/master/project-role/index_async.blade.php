@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Kode &amp; Nama Role</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Permission</th>
                    <th class="text-center">Anggota Proyek</th>
                    <th class="text-center">Status</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($roles as $role)
                    @php
                        $encId = \Illuminate\Support\Facades\Crypt::encrypt($role->id);
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="badge {{ $role->badge_class ?: 'bg-primary-subtle text-primary border border-primary-subtle' }} px-2.5 py-1 fw-bold rounded-pill">
                                {{ $role->name }}
                            </span>
                            <div class="fs-9 font-monospace text-muted mt-1">{{ $role->code }}</div>
                        </td>
                        <td class="fs-8 text-secondary">{{ $role->description ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($role->permissions_count ?? 0) }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($role->model_roles_count ?? 0) }}</span>
                        </td>
                        <td class="text-center">
                            @if ($role->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Nonaktif</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('master.project-role.permission')
                                    <a href="{{ route('master.project-role.createrolepermission', $encId) }}"
                                       class="btn btn-sm btn-light border text-primary rounded-3 px-2.5 fs-8 fw-semibold"
                                       title="Atur Permission Project Role">
                                        <i class="fa-solid fa-key me-1"></i> Permission
                                    </a>
                                @endcan
                                @can('master.project-role.update')
                                    <button type="button"
                                        class="btn btn-sm btn-light border btn-edit-project-role d-inline-flex align-items-center justify-content-center"
                                        style="width: 32px; height: 32px; padding: 0;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editProjectRoleModal"
                                        data-id="{{ $role->id }}"
                                        data-code="{{ $role->code }}"
                                        data-name="{{ $role->name }}"
                                        data-badge="{{ $role->badge_class }}"
                                        data-description="{{ $role->description }}"
                                        data-active="{{ $role->is_active ? 1 : 0 }}"
                                        title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcan
                                @can('master.project-role.delete')
                                    <form action="{{ route('master.project-role.destroy', $role->id) }}" method="POST" class="d-inline-flex m-0 form-delete-async" data-confirm="Hapus Project Role {{ $role->name }}?">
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
                        <td colspan="6" class="text-center py-5 text-muted">Belum ada data Project Role.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($roles instanceof \Illuminate\Pagination\AbstractPaginator && $roles->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <span class="fs-8 text-muted">Menampilkan {{ $roles->firstItem() }}–{{ $roles->lastItem() }} dari {{ $roles->total() }} role</span>
            <div>{{ $roles->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
