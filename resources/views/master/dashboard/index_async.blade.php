@if (!empty($dbError))
    <div class="alert alert-warning rounded-3 fs-7 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $dbError }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Users</span>
                    <h3 class="h4 fw-extrabold mb-0">{{ $totalUsers }}</h3>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-users-gear fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.users') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Users &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Roles</span>
                    <h3 class="h4 fw-extrabold text-primary mb-0">{{ $totalRoles }}</h3>
                </div>
                <div class="stat-icon bg-info-subtle text-info rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-user-shield fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.role') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Roles &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Permissions</span>
                    <h3 class="h4 fw-extrabold text-success mb-0">{{ $totalPermissions }}</h3>
                </div>
                <div class="stat-icon bg-success-subtle text-success rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-key fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.permission') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Permissions &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Auth Connection</span>
                    <h3 class="h6 fw-extrabold text-success mb-0">db_sdnprojectmanagement</h3>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-shield-halved fs-4"></i>
                </div>
            </div>
            <span class="fs-8 text-muted fw-semibold">LDAP (@sdn.id) &amp; Local RBAC</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0">Recent Users</h6>
                <a href="{{ route('master.users') }}" class="btn btn-sm btn-light border fs-8">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-7">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted">
                            <th class="ps-4">Name</th>
                            <th>Email</th>
                            <th class="pe-4">Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentUsers as $u)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $u->name }}</td>
                                <td class="text-secondary">{{ $u->email }}</td>
                                <td class="pe-4">
                                    @forelse ($u->roles as $r)
                                        <span class="badge bg-primary-subtle text-primary">{{ $r->name }}</span>
                                    @empty
                                        <span class="text-muted fs-8">-</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Tidak ada user yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0">Roles Distribution</h6>
                <a href="{{ route('master.role') }}" class="btn btn-sm btn-light border fs-8">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-7">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted">
                            <th class="ps-4">Role</th>
                            <th class="pe-4 text-end">Users</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $role->name }}</td>
                                <td class="pe-4 text-end"><span class="badge bg-light text-dark border">{{ $role->users_count }} Users</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">Belum ada data role.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
