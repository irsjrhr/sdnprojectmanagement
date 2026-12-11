@if (!empty($dbError))
<div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-4">
    <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
</div>
@endif

<!-- Summary Distinct: App, Role, dan Permission Aktif -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-layer-group text-primary me-2"></i>App Aktif Digunakan
                </span>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">{{ $activeApps->count() }}</span>
            </div>
            <div class="card-body p-3" style="max-height: 220px; overflow-y: auto;">
                @if ($activeApps->isEmpty())
                <span class="text-muted fs-8">Tidak ada App aktif.</span>
                @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($activeApps as $appName)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fs-8 fw-semibold">
                        <i class="fa-solid fa-cube me-1"></i>{{ $appName }}
                    </span>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-user-shield text-success me-2"></i>Role Aktif Digunakan
                </span>
                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">{{ $activeRoles->count() }}</span>
            </div>
            <div class="card-body p-3" style="max-height: 220px; overflow-y: auto;">
                @if ($activeRoles->isEmpty())
                <span class="text-muted fs-8">Tidak ada Role aktif.</span>
                @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($activeRoles as $roleName)
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fs-8 fw-semibold">
                        <i class="fa-solid fa-shield-halved me-1"></i>{{ $roleName }}
                    </span>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-key text-warning me-2"></i>Permission Aktif Digunakan
                </span>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">{{ $activePermissions->count() }}</span>
            </div>
            <div class="card-body p-3" style="max-height: 220px; overflow-y: auto;">
                @if ($activePermissions->isEmpty())
                <span class="text-muted fs-8">Tidak ada Permission aktif.</span>
                @else
                @php
                $groupedPermissions = $activePermissions->groupBy(function ($perm) {
                return strtoupper(explode('.', (string) $perm)[0] ?? 'OTHER');
                });
                @endphp
                <div class="d-flex flex-column gap-3">
                    @foreach ($groupedPermissions as $prefix => $perms)
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">{{ $prefix }}</span>
                            <span class="text-muted" style="font-size: 0.7rem;">{{ $perms->count() }}</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($perms as $permName)
                            <span class="badge bg-light text-dark border rounded-2 font-monospace px-2 py-1 fs-9">{{ $permName }}</span>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Grafik Chart.js Matriks Autorisasi Aktif -->
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-chart-pie text-primary me-2"></i>Permission Aktif per App
                </span>
                <span class="text-muted fs-8">Distribusi</span>
            </div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center" style="height: 250px;">
                <canvas id="chartAuthByApp"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-chart-column text-success me-2"></i>User &amp; Permission per Role
                </span>
                <span class="text-muted fs-8">Per Role</span>
            </div>
            <div class="card-body p-3" style="height: 250px;">
                <canvas id="chartAuthByRole"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
                <span class="fw-bold fs-7 text-dark">
                    <i class="fa-solid fa-chart-bar text-warning me-2"></i>Top Module (Permission Aktif)
                </span>
                <span class="text-muted fs-8">Top 10</span>
            </div>
            <div class="card-body p-3" style="height: 250px;">
                <canvas id="chartAuthByModule"></canvas>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="activeAuthChartsPayload">
    @json($charts ?? [])
</script>

<!-- Matriks Detail User -> Role -> App -> Module -> Permission -->
<div class="card shadow-sm border rounded-4 bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="fw-bold text-dark mb-0">Matriks Detail Autorisasi Aktif</h6>
            <span class="text-muted fs-8">Relasi langsung <code>users &rarr; model_has_roles &rarr; roles_has_permission &rarr; roles &rarr; permissions &rarr; module &rarr; app</code></span>
        </div>
        @if (method_exists($matrix, 'total'))
        <span class="badge bg-light text-dark border fs-8">Total Baris: {{ $matrix->total() }}</span>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light text-muted fs-8 text-uppercase">
                <tr>
                    <th class="ps-4" style="width: 60px;">#</th>
                    <th>User Name</th>
                    <th>Role Name</th>
                    <th>App Name</th>
                    <th>Module</th>
                    <th class="pe-4">Permission Name</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matrix as $idx => $row)
                @php
                $rowNum = method_exists($matrix, 'firstItem') && $matrix->firstItem()
                ? $matrix->firstItem() + $idx
                : $idx + 1;
                @endphp
                <tr>
                    <td class="ps-4 text-muted">{{ $rowNum }}</td>
                    <td>
                        <div class="fw-bold text-dark">{{ $row->user_name }}</div>
                        <div class="fs-8 text-muted">{{ $row->user_email }}</div>
                    </td>
                    <td>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fs-8">{{ $row->role_name }}</span>
                    </td>
                    <td>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fs-8">{{ $row->app_name }}</span>
                    </td>
                    <td class="text-secondary fw-semibold">{{ $row->module_name }}</td>
                    <td class="pe-4">
                        <span class="badge bg-light text-dark border font-monospace fs-8">{{ $row->permission_name }}</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-table-cells fs-3 d-block mb-2 opacity-50"></i>
                        Tidak ada data matriks autorisasi aktif yang sesuai dengan filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (method_exists($matrix, 'hasPages') && $matrix->hasPages())
    <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="text-muted fs-8">
            Menampilkan {{ $matrix->firstItem() }}–{{ $matrix->lastItem() }} dari {{ $matrix->total() }} entri
        </div>
        <div>
            {{ $matrix->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
    @endif
</div>