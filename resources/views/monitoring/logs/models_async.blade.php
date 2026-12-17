@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Distribusi Event CRUD</h6>
                <div style="height: 220px;"><canvas id="logModelsByEventChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-success me-2"></i>Top Tabel Terubah (Audit Observer)</h6>
                <div style="height: 220px;"><canvas id="logModelsByTableChart"></canvas></div>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="p-2 bg-primary-subtle text-primary rounded-3"><i class="fa-solid fa-clock-rotate-left"></i></span>
            <div>
                <h5 class="h6 fw-bold mb-0 text-dark">Riwayat Perubahan Model</h5>
                <span class="fs-8 text-muted">
                    @if ($logs instanceof \Illuminate\Pagination\AbstractPaginator)
                        Total {{ number_format($logs->total()) }} catatan audit tercatat
                    @else
                        0 catatan
                    @endif
                </span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4" style="width: 175px;">Event &amp; Waktu</th>
                    <th>Tabel &amp; Model</th>
                    <th>Aktor &amp; IP</th>
                    <th>Transaction ID</th>
                    <th class="pe-4 text-end" style="width: 110px;">Payload</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        [$evBadge, $evIcon] = match ($log->event) {
                            'CREATE' => ['bg-success-subtle text-success border-success-subtle', 'fa-plus'],
                            'UPDATE' => ['bg-primary-subtle text-primary border-primary-subtle', 'fa-pen'],
                            'DELETE', 'FORCE_DELETE' => ['bg-danger-subtle text-danger border-danger-subtle', 'fa-trash'],
                            'RESTORE' => ['bg-info-subtle text-info border-info-subtle', 'fa-rotate-left'],
                            default => ['bg-secondary-subtle text-secondary border-secondary-subtle', 'fa-circle-dot'],
                        };
                        $shortModel = class_basename((string) $log->model_type);
                        $changedKeys = is_array($log->new_values) ? array_keys($log->new_values) : (is_array($log->old_values) ? array_keys($log->old_values) : []);
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="badge {{ $evBadge }} border px-2 py-1 fw-semibold">
                                <i class="fa-solid {{ $evIcon }} me-1"></i>{{ $log->event }}
                            </span>
                            <div class="fs-9 text-muted mt-1" title="{{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}">
                                {{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}
                            </div>
                        </td>
                        <td class="py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light text-dark border font-monospace">{{ $log->table_name }}</span>
                                <span class="font-monospace fw-bold text-dark">#{{ $log->model_id ?? '-' }}</span>
                            </div>
                            <div class="fs-8 text-muted mt-1">
                                <span class="font-monospace" title="{{ $log->model_type }}">{{ $shortModel }}</span>
                                @if (!empty($changedKeys))
                                    &bull; <span class="text-secondary">{{ count($changedKeys) }} field</span>
                                @endif
                            </div>
                        </td>
                        <td class="fs-8 py-3">
                            <div class="fw-semibold text-dark">{{ $log->user_login ?: 'System' }}</div>
                            <div class="text-muted font-monospace fs-9">{{ $log->ip_address ?: '-' }}</div>
                        </td>
                        <td class="py-3">
                            @if ($log->transaction_id)
                                <span class="badge bg-light text-secondary border font-monospace fs-9" title="{{ $log->transaction_id }}">
                                    {{ \Illuminate\Support\Str::limit($log->transaction_id, 18) }}
                                </span>
                            @else
                                <span class="text-muted fs-8">-</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end py-3">
                            <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fs-8 fw-semibold btn-log-model-detail"
                                data-bs-toggle="modal"
                                data-bs-target="#logModelDetailModal"
                                data-meta="{{ $log->event }} | {{ $log->table_name }} #{{ $log->model_id }} | {{ $log->user_login ?: 'System' }} | {{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}"
                                data-old='@json($log->old_values)'
                                data-new='@json($log->new_values)'>
                                <i class="fa-solid fa-code me-1"></i> Diff
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-inbox fs-3 d-block mb-2 opacity-50"></i>
                            Belum ada data Log Model yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs instanceof \Illuminate\Pagination\AbstractPaginator && $logs->hasPages())
        <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fs-8 text-muted">
                Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ number_format($logs->total()) }} log
            </div>
            <div>{{ $logs->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const byEvent = @json($charts['byEvent'] ?? []);
    const byTable = @json($charts['byTable'] ?? []);

    const elEvent = document.getElementById('logModelsByEventChart');
    if (elEvent) {
        Chart.getChart(elEvent)?.destroy();
        new Chart(elEvent, {
            type: 'doughnut',
            data: {
                labels: byEvent.map(i => i.label),
                datasets: [{
                    data: byEvent.map(i => Number(i.total || 0)),
                    backgroundColor: ['#16a34a', '#2563eb', '#dc2626', '#0284c7', '#64748b']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elTable = document.getElementById('logModelsByTableChart');
    if (elTable) {
        Chart.getChart(elTable)?.destroy();
        new Chart(elTable, {
            type: 'bar',
            data: {
                labels: byTable.map(i => i.label),
                datasets: [{
                    label: 'Perubahan',
                    data: byTable.map(i => Number(i.total || 0)),
                    backgroundColor: '#4f46e5',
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
