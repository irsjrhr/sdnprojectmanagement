@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@else
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Distribusi Event Autentikasi</h6>
                <div style="height: 220px;"><canvas id="logLoginsByEventChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-success me-2"></i>Aktivitas per Auth Provider</h6>
                <div style="height: 220px;"><canvas id="logLoginsByProviderChart"></canvas></div>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Event &amp; Waktu</th>
                    <th>User / Identifier</th>
                    <th>Provider</th>
                    <th>IP Address</th>
                    <th class="pe-4">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $evBadge = match ($log->event) {
                            'LOGIN_SUCCESS' => 'bg-success-subtle text-success border-success-subtle',
                            'LOGOUT' => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            'LOCKED' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                            default => 'bg-danger-subtle text-danger border-danger-subtle',
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 py-2.5">
                            <span class="badge {{ $evBadge }} border">{{ $log->event }}</span>
                            <div class="fs-9 text-muted mt-1">{{ $log->logged_at ? $log->logged_at->format('d M Y H:i:s') : '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $log->user->name ?? $log->login_identifier }}</div>
                            <div class="fs-9 font-monospace text-muted">{{ $log->login_identifier }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace">{{ $log->auth_provider }}</span>
                        </td>
                        <td class="font-monospace fs-8">{{ $log->ip_address ?: '-' }}</td>
                        <td class="pe-4 fs-8 text-secondary">{{ $log->message ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada data Log Login.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs instanceof \Illuminate\Pagination\AbstractPaginator && $logs->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <div class="fs-8 text-muted">Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} log</div>
            <div>{{ $logs->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byEvent = @json($charts['byEvent'] ?? []);
    const byProvider = @json($charts['byProvider'] ?? []);

    const elEvent = document.getElementById('logLoginsByEventChart');
    if (elEvent) {
        Chart.getChart(elEvent)?.destroy();
        new Chart(elEvent, {
            type: 'doughnut',
            data: {
                labels: byEvent.map(i => i.label),
                datasets: [{
                    data: byEvent.map(i => Number(i.total || 0)),
                    backgroundColor: ['#16a34a', '#dc2626', '#f59e0b', '#64748b']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elProv = document.getElementById('logLoginsByProviderChart');
    if (elProv) {
        Chart.getChart(elProv)?.destroy();
        new Chart(elProv, {
            type: 'bar',
            data: {
                labels: byProvider.map(i => i.label),
                datasets: [{
                    label: 'Aktivitas',
                    data: byProvider.map(i => Number(i.total || 0)),
                    backgroundColor: ['#059669', '#2563eb'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
})();
</script>
