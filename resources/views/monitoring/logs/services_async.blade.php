@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Status Eksekusi Services</h6>
                <div style="height: 220px;"><canvas id="logServicesByStatusChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold fs-7 text-dark mb-3"><i class="fa-solid fa-chart-column text-info me-2"></i>Top Services Paling Aktif</h6>
                <div style="height: 220px;"><canvas id="logServicesByNameChart"></canvas></div>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="p-2 bg-primary-subtle text-primary rounded-3"><i class="fa-solid fa-gears"></i></span>
            <div>
                <h5 class="h6 fw-bold mb-0 text-dark">Riwayat Eksekusi Services</h5>
                <span class="fs-8 text-muted">
                    @if ($logs instanceof \Illuminate\Pagination\AbstractPaginator)
                        Total {{ number_format($logs->total()) }} eksekusi service tercatat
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
                    <th class="ps-4" style="width: 170px;">Status &amp; Waktu</th>
                    <th>Service &amp; Method</th>
                    <th style="width: 150px;">HTTP &amp; Durasi</th>
                    <th>Aktor &amp; Transaction ID</th>
                    <th class="pe-4 text-end" style="width: 110px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        [$stBadge, $stIcon] = match ($log->status) {
                            'SUCCESS' => ['bg-success-subtle text-success border-success-subtle', 'fa-circle-check'],
                            'FAILED' => ['bg-danger-subtle text-danger border-danger-subtle', 'fa-circle-xmark'],
                            default => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'fa-spinner'],
                        };
                        $shortService = class_basename((string) $log->service_name);
                    @endphp
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="badge {{ $stBadge }} border px-2 py-1 fw-semibold">
                                <i class="fa-solid {{ $stIcon }} me-1"></i>{{ $log->status }}
                            </span>
                            <div class="fs-9 text-muted mt-1">{{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}</div>
                        </td>
                        <td class="py-3">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-light text-dark border font-monospace">{{ $shortService }}::{{ $log->method_active }}</span>
                                <span class="badge bg-info-subtle text-info border border-info-subtle fs-9">{{ $log->execution_type_algorithme ?: 'SYNC' }}</span>
                            </div>
                            <div class="fs-8 text-muted font-monospace mt-1" title="{{ $log->endpoint_url }}">
                                {{ \Illuminate\Support\Str::limit((string) ($log->endpoint_url ?: '-'), 55) }}
                            </div>
                        </td>
                        <td class="font-monospace fs-8 py-3">
                            <div>
                                <span class="badge bg-light text-dark border">{{ $log->http_method ?: '-' }}</span>
                                <span class="ms-1 fw-semibold">{{ $log->http_status ?: '-' }}</span>
                            </div>
                            <div class="text-muted fs-9 mt-1">{{ number_format((float) ($log->execution_time_seconds ?? 0), 4) }}s</div>
                        </td>
                        <td class="fs-8 py-3">
                            <div class="fw-semibold text-dark">{{ $log->user_login ?: 'System' }}</div>
                            @if ($log->transaction_id)
                                <span class="badge bg-light text-secondary border font-monospace fs-9 mt-1" title="{{ $log->transaction_id }}">
                                    {{ \Illuminate\Support\Str::limit($log->transaction_id, 18) }}
                                </span>
                            @endif
                        </td>
                        <td class="pe-4 text-end py-3">
                            <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fs-8 fw-semibold btn-log-service-detail"
                                data-bs-toggle="modal"
                                data-bs-target="#logServiceDetailModal"
                                data-meta="{{ $log->status }} | {{ $shortService }}::{{ $log->method_active }} | {{ $log->user_login ?: 'System' }} | {{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}"
                                data-payload='@json($log->payload)'
                                data-response='@json($log->response_payload)'
                                data-error='@json($log->error_trace)'>
                                <i class="fa-solid fa-code me-1"></i> JSON
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-inbox fs-3 d-block mb-2 opacity-50"></i>
                            Belum ada data Log Services yang sesuai filter.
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
    const byStatus = @json($charts['byStatus'] ?? []);
    const byService = @json($charts['byService'] ?? []);

    const elStatus = document.getElementById('logServicesByStatusChart');
    if (elStatus) {
        Chart.getChart(elStatus)?.destroy();
        new Chart(elStatus, {
            type: 'doughnut',
            data: {
                labels: byStatus.map(i => i.label),
                datasets: [{
                    data: byStatus.map(i => Number(i.total || 0)),
                    backgroundColor: ['#16a34a', '#dc2626', '#f59e0b', '#64748b']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const elService = document.getElementById('logServicesByNameChart');
    if (elService) {
        Chart.getChart(elService)?.destroy();
        new Chart(elService, {
            type: 'bar',
            data: {
                labels: byService.map(i => i.label),
                datasets: [{
                    label: 'Eksekusi',
                    data: byService.map(i => Number(i.total || 0)),
                    backgroundColor: '#0284c7',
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
