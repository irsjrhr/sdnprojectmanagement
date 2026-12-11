@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">User</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th class="pe-4 text-end" style="width: 240px;">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($users as $u)
                    @php
                        $primaryRole = $u->roles->first();
                        $initials = collect(explode(' ', trim($u->name ?? 'U')))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                            ->implode('');
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; font-size: 0.75rem;">
                                    {{ $initials ?: 'U' }}
                                </div>
                                <div>
                                    <div class="fw-bold text-dark lh-sm">{{ $u->name }}</div>
                                    <small class="text-muted fs-9">ID #{{ $u->id }}</small>
                                </div>
                            </div>
                        </td>
                        <td class="text-muted font-monospace fs-8">{{ $u->username ?? '-' }}</td>
                        <td class="text-secondary">{{ $u->email }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @forelse ($u->roles as $r)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $r->name }}</span>
                                @empty
                                    <span class="badge bg-light text-muted border">No Role</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @can('master.role.permission')
                                @if ($primaryRole)
                                    <a
                                        href="{{ route('master.role.createrolepermission', Crypt::encrypt($primaryRole->id)) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Edit Permission Role ({{ $primaryRole->name }})"
                                    >
                                        <i class="fa-solid fa-key me-1"></i> Edit Permission
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        disabled
                                        title="User belum memiliki role"
                                    >
                                        <i class="fa-solid fa-key me-1"></i> Edit Permission
                                    </button>
                                @endif
                                @endcan

                                @can('master.users.update')
                                <button
                                    type="button"
                                    class="btn btn-sm btn-light border btn-edit-user"
                                    data-id="{{ $u->id }}"
                                    data-name="{{ $u->name }}"
                                    data-username="{{ $u->username ?? '' }}"
                                    data-email="{{ $u->email }}"
                                    data-roles='@json($u->roles->pluck("name"))'
                                    data-bs-toggle="modal"
                                    data-bs-target="#editUserModal"
                                    title="Edit User"
                                >
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                @endcan

                                @can('master.users.delete')
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('master.users.destroy', $u) }}" class="d-inline form-delete-async" data-confirm="Hapus user {{ $u->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light text-danger border" title="Hapus User">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada data user yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users instanceof \Illuminate\Pagination\LengthAwarePaginator && $users->total() > 0)
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8 text-muted">
            <div>Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} user</div>
            <div>{{ $users->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
