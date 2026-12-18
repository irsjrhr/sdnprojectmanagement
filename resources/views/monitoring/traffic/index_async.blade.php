@if (!empty($dbError))
<div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">HTTP 2xx Success</span>
            <h3 class="h4 fw-extrabold text-success mb-0">{{ number_format((float) ($metrics['avg2xxPct'] ?? 100), 2) }}%</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">HTTP 4xx Client Err</span>
            <h3 class="h4 fw-extrabold text-warning mb-0">{{ number_format((float) ($metrics['avg4xxPct'] ?? 0), 2) }}%</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">HTTP 5xx Server Err</span>
            <h3 class="h4 fw-extrabold text-danger mb-0">{{ number_format((float) ($metrics['avg5xxPct'] ?? 0), 2) }}%</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white"><span class="fs-8 fw-bold text-uppercase text-muted">Bandwidth (24h)</span>
            <h3 class="h4 fw-extrabold text-primary mb-0">{{ number_format((float) ($metrics['bandwidthGb24h'] ?? 0), 2) }} GB / 24h</h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3">
        <h2 class="h6 fw-bold mb-0">Top Active Endpoints &amp; Routes per Project Domain</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Endpoint &amp; Domain</th>
                    <th class="text-end">Req (24h)</th>
                    <th class="text-center">Latency</th>
                    <th class="text-center">2xx / 4xx / 5xx</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($endpoints as $ep)
                <tr>
                    <td class="ps-4 py-3">
                        <div>
                            <span class="badge bg-primary-subtle text-primary border me-1 font-monospace">{{ $ep->method }}</span>
                            <span class="fw-bold text-dark font-monospace">{{ $ep->endpoint_path }}</span>
                        </div>
                        <div class="fs-8 text-muted mt-1">{{ $ep->domain->fqdn ?? '-' }} &bull; {{ number_format((float) $ep->bandwidth_gb_24h, 2) }} GB</div>
                    </td>
                    <td class="text-end font-monospace fw-semibold">{{ number_format((int) $ep->requests_24h) }}</td>
                    <td class="text-center font-monospace">{{ (int) $ep->avg_latency_ms }} ms</td>
                    <td class="text-center font-monospace fs-8">
                        <span class="text-success">{{ number_format((float) $ep->status_2xx_pct, 2) }}%</span> /
                        <span class="text-warning">{{ number_format((float) $ep->status_4xx_pct, 2) }}%</span> /
                        <span class="text-danger">{{ number_format((float) $ep->status_5xx_pct, 2) }}%</span>
                    </td>
                    <td class="pe-4 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            <button type="button"
                                class="btn btn-sm btn-light border text-info btn-detail-traffic-latency"
                                data-bs-toggle="modal"
                                data-bs-target="#trafficLatencyDetailModal"
                                data-method="{{ $ep->method }}"
                                data-fqdn="{{ $ep->domain->fqdn ?? '-' }}"
                                data-path="{{ $ep->endpoint_path }}"
                                data-lat="{{ (int) $ep->avg_latency_ms }}"
                                data-req="{{ (int) $ep->requests_24h }}"
                                data-bw="{{ number_format((float) $ep->bandwidth_gb_24h, 2) }}"
                                data-s2xx="{{ number_format((float) $ep->status_2xx_pct, 2) }}"
                                data-s4xx="{{ number_format((float) $ep->status_4xx_pct, 2) }}"
                                data-s5xx="{{ number_format((float) $ep->status_5xx_pct, 2) }}"
                                data-updated="{{ $ep->updated_at ? $ep->updated_at->format('d M Y H:i:s') : '-' }}"
                                title="Detail Latency">
                                <i class="fa-solid fa-gauge-high"></i>
                            </button>
                            <button type="button"
                                class="btn btn-sm btn-light border text-primary btn-test-traffic"
                                data-bs-toggle="modal"
                                data-bs-target="#testTrafficModal"
                                data-id="{{ $ep->id }}"
                                data-method="{{ $ep->method }}"
                                data-fqdn="{{ $ep->domain->fqdn ?? '' }}"
                                data-path="{{ $ep->endpoint_path }}"
                                data-last-headers="{{ json_encode($ep->last_request_headers) }}"
                                data-last-payload="{{ json_encode($ep->last_request_payload) }}"
                                data-last-status="{{ $ep->last_response_status }}"
                                data-last-body="{{ $ep->last_response_body }}"
                                data-last-tested="{{ $ep->last_tested_at ? $ep->last_tested_at->format('d M Y H:i:s') : '' }}"
                                title="{{ $ep->last_tested_at ? 'Terakhir ditest: ' . $ep->last_tested_at->format('d M Y H:i:s') . ' (HTTP ' . ($ep->last_response_status ?? 0) . ')' : 'Test Request' }}">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                            @can('monitoring.traffic.update')
                            <button type="button" class="btn btn-sm btn-light border btn-edit-traffic"
                                data-bs-toggle="modal" data-bs-target="#editTrafficModal"
                                data-id="{{ $ep->id }}" data-domain-id="{{ $ep->domain_id }}"
                                data-method="{{ $ep->method }}" data-path="{{ $ep->endpoint_path }}"
                                data-req="{{ $ep->requests_24h }}" data-lat="{{ $ep->avg_latency_ms }}"
                                data-bw="{{ $ep->bandwidth_gb_24h }}" data-s2xx="{{ $ep->status_2xx_pct }}"
                                data-s4xx="{{ $ep->status_4xx_pct }}" data-s5xx="{{ $ep->status_5xx_pct }}" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('monitoring.traffic.delete')
                            <form action="{{ route('monitoring.traffic.destroy', $ep->id) }}" method="POST" class="d-inline-flex m-0 form-monitoring-action" data-title="Konfirmasi Hapus" data-confirm-text="Ya, Hapus" data-confirm="Hapus endpoint {{ $ep->endpoint_path }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5 text-muted">Belum ada data traffic endpoint.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>