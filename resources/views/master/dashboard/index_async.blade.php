@if (!empty($dbError))
    <div class="alert alert-warning rounded-3 fs-7 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $dbError }}
    </div>
@endif

{{-- Row 1: KPI Ringkasan Master Data --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Users</span>
                    <h3 class="h4 fw-extrabold mb-0">{{ $kpis['totalUsers'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-users-gear fs-4"></i>
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-between fs-8">
                <span class="text-muted">{{ $kpis['assignedUsers'] ?? 0 }} Punya Role &bull; {{ $kpis['unassignedUsers'] ?? 0 }} Tanpa Role</span>
                <a href="{{ route('master.users') }}" class="text-primary text-decoration-none fw-semibold">Users &rarr;</a>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Roles</span>
                    <h3 class="h4 fw-extrabold text-primary mb-0">{{ $kpis['totalRoles'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-info-subtle text-info rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-user-shield fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.role') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Roles &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Total Permissions</span>
                    <h3 class="h4 fw-extrabold text-success mb-0">{{ $kpis['totalPermissions'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-success-subtle text-success rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-key fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.permission') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Permissions &rarr;</a>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <span class="fs-8 text-uppercase fw-bold text-muted d-block mb-1">Permission Modules</span>
                    <h3 class="h4 fw-extrabold text-warning mb-0">{{ $kpis['totalModules'] ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning rounded-3 p-3 d-flex align-items-center justify-content-center">
                    <i class="fa-solid fa-layer-group fs-4"></i>
                </div>
            </div>
            <a href="{{ route('master.permission-module') }}" class="fs-8 text-primary text-decoration-none fw-semibold">Kelola Modules &rarr;</a>
        </div>
    </div>
</div>

{{-- Row 2: Grafik User per Role & Komposisi Akun User --}}
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Distribusi User per Role</h6>
                    <span class="text-muted fs-8">Jumlah user aktif yang terhubung ke masing-masing role</span>
                </div>
                <a href="{{ route('master.role') }}" class="btn btn-sm btn-light border fs-8">Manage Roles</a>
            </div>
            <div class="card-body p-4" style="height: 290px;">
                <canvas id="chartUsersPerRole"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Komposisi Tipe Akun</h6>
                    <span class="text-muted fs-8">Perbandingan akun Lokal dan SSO (@sdn.id)</span>
                </div>
                <a href="{{ route('master.users') }}" class="btn btn-sm btn-light border fs-8">Manage Users</a>
            </div>
            <div class="card-body p-4 d-flex align-items-center justify-content-center" style="height: 290px;">
                <canvas id="chartUserComposition"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Row 3: Grafik Permission per Module & Cakupan Permission per Role --}}
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Permission per Module</h6>
                    <span class="text-muted fs-8">Sebaran jumlah hak akses pada setiap modul aplikasi</span>
                </div>
                <a href="{{ route('master.permission-module') }}" class="btn btn-sm btn-light border fs-8">Manage Modules</a>
            </div>
            <div class="card-body p-4" style="height: 300px;">
                <canvas id="chartPermissionsPerModule"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Cakupan Permission per Role</h6>
                    <span class="text-muted fs-8">Total permission yang dimiliki setiap role</span>
                </div>
                <a href="{{ route('master.permission') }}" class="btn btn-sm btn-light border fs-8">Permissions</a>
            </div>
            <div class="card-body p-4" style="height: 300px;">
                <canvas id="chartPermissionsPerRole"></canvas>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="masterDashboardChartData">@json($charts)</script>
