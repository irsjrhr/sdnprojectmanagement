@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3">
            <div class="fs-8 text-muted fw-semibold">Proyek Aktif (Ter-assign)</div>
            <div class="fs-3 fw-bold text-primary font-monospace">{{ (int) ($summary['active_projects'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3">
            <div class="fs-8 text-muted fw-semibold">Project Role Aktif</div>
            <div class="fs-3 fw-bold text-success font-monospace">{{ (int) ($summary['active_roles'] ?? 0) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3">
            <div class="fs-8 text-muted fw-semibold">Permission Proyek Aktif</div>
            <div class="fs-3 fw-bold text-info font-monospace">{{ (int) ($summary['active_permissions'] ?? 0) }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3 h-100">
            <h6 class="fw-bold fs-8 text-dark mb-2">Anggota Unik per Proyek</h6>
            <canvas id="prjAuthByProjectChart" height="180"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3 h-100">
            <h6 class="fw-bold fs-8 text-dark mb-2">Distribusi Project Role</h6>
            <canvas id="prjAuthByRoleChart" height="180"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border rounded-4 shadow-xs bg-white p-3 h-100">
            <h6 class="fw-bold fs-8 text-dark mb-2">Permission Aktif per Modul</h6>
            <canvas id="prjAuthByModuleChart" height="180"></canvas>
        </div>
    </div>
</div>

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Proyek</th>
                    <th>User</th>
                    <th>Project Role</th>
                    <th>Modul</th>
                    <th class="pe-4">Permission Proyek</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($rows as $row)
                    <tr>
                        <td class="ps-4 py-2.5">
                            <span class="badge bg-primary bg-opacity-10 text-primary font-monospace fs-9">{{ $row->project_code }}</span>
                            <span class="fw-semibold text-dark ms-1">{{ $row->project_title }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $row->user_name }}</div>
                            <div class="fs-9 text-muted">{{ $row->user_email }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $row->role_badge ?: 'bg-info-subtle text-info border border-info-subtle' }} rounded-pill">{{ $row->role_name }}</span>
                        </td>
                        <td class="fs-8 text-secondary">{{ $row->module_name }}</td>
                        <td class="pe-4">
                            <code class="fs-8">{{ $row->permission_slug }}</code>
                            <div class="fs-9 text-muted">{{ $row->permission_name }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">Belum ada data matriks otorisasi proyek aktif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows instanceof \Illuminate\Pagination\AbstractPaginator && $rows->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <span class="fs-8 text-muted">Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ $rows->total() }} entri</span>
            <div>{{ $rows->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byProject = @json($charts['byProject'] ?? []);
    const byRole = @json($charts['byRole'] ?? []);
    const byModule = @json($charts['byModule'] ?? []);

    function renderBar(canvasId, items, labelKey, valKey, color) {
        const el = document.getElementById(canvasId);
        if (!el) return;
        new Chart(el, {
            type: 'bar',
            data: {
                labels: items.map(i => i[labelKey]),
                datasets: [{ data: items.map(i => Number(i[valKey] || 0)), backgroundColor: color, borderRadius: 6 }]
            },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    renderBar('prjAuthByProjectChart', byProject, 'label', 'total_users', '#4f46e5');
    renderBar('prjAuthByRoleChart', byRole, 'label', 'total_assignments', '#059669');
    renderBar('prjAuthByModuleChart', byModule, 'label', 'total_permissions', '#0284c7');
})();
</script>
