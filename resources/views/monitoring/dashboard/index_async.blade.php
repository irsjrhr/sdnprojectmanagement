@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="fs-8 fw-bold text-uppercase text-muted mb-1">Active Domains</div>
            <h3 class="h4 fw-extrabold text-dark mb-1">{{ (int) ($metrics['activeDomains'] ?? 0) }} <small class="fs-7 text-muted fw-normal">Active FQDNs</small></h3>
            <span class="fs-9 text-muted">Avg Latency: {{ (int) ($metrics['avgLatencyMs'] ?? 0) }} ms</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="fs-8 fw-bold text-uppercase text-muted mb-1">Traffic Volume (24h)</div>
            <h3 class="h4 fw-extrabold text-primary mb-1">{{ number_format((int) ($metrics['totalTraffic24h'] ?? 0)) }} <small class="fs-7 text-muted fw-normal">req/day</small></h3>
            <span class="fs-9 text-muted">Monitored Tables: {{ (int) ($metrics['monitoredTables'] ?? 0) }}</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="fs-8 fw-bold text-uppercase text-muted mb-1">SSL Certificates</div>
            <h3 class="h4 fw-extrabold text-success mb-1">{{ (int) ($metrics['validSslCount'] ?? 0) }} Valid</h3>
            <span class="fs-9 text-muted">TLS 1.3 &amp; Auto-Renewal Guard</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="fs-8 fw-bold text-uppercase text-muted mb-1">Infrastructure Nodes</div>
            <h3 class="h4 fw-extrabold text-primary mb-1">{{ (int) ($metrics['onlineNodes'] ?? 0) }} Nodes Online</h3>
            <span class="fs-9 text-muted">Live database telemetry</span>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0">Live Project Domain Telemetry &amp; Health Matrix</h2>
        <span class="badge bg-success-subtle text-success border border-success-subtle fs-8">Live DB</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Domain &amp; Project</th>
                    <th>Gateway / WAF</th>
                    <th class="text-center">Nodes / Tables / API</th>
                    <th class="text-center">Latency</th>
                    <th class="text-center">SSL Status</th>
                    <th class="text-center">Node Status</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($domains as $dom)
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="fw-bold text-dark">{{ $dom->fqdn }}</div>
                            <div class="fs-8 text-muted">
                                {{ $dom->app_label ?: '-' }}
                                @if ($dom->source_project_code)
                                    &bull; <span class="text-primary font-monospace">{{ $dom->source_project_code }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="fs-8">
                            <div>{{ $dom->gateway_type ?: '-' }}</div>
                            <span class="badge {{ $dom->waf_enabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} fs-9">
                                WAF {{ $dom->waf_enabled ? 'ON' : 'OFF' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->servers_count ?? 0) }} node</span>
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->databases_count ?? 0) }} tbl</span>
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->traffic_endpoints_count ?? 0) }} api</span>
                        </td>
                        <td class="text-center font-monospace fw-semibold">{{ (int) $dom->latency_ms }} ms</td>
                        <td class="text-center">
                            <span class="badge {{ $dom->ssl_status === 'valid' ? 'bg-success-subtle text-success' : ($dom->ssl_status === 'expiring' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') }} border">
                                {{ strtoupper($dom->ssl_status) }} ({{ $dom->tls_version }})
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $dom->node_status === 'online' ? 'bg-success-subtle text-success' : ($dom->node_status === 'degraded' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') }} border">
                                {{ ucfirst($dom->node_status) }}
                            </span>
                        </td>
                        <td class="pe-4 text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-ping-domain rounded-2 px-2 py-1 fs-8" data-id="{{ $dom->id }}" title="Send Live Ping">
                                <i class="fa-solid fa-satellite-dish me-1"></i> Ping
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">Belum ada data domain monitoring.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
