@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <span class="fs-8 fw-bold text-uppercase text-muted">Total Domains</span>
            <h3 class="fw-bold my-1 text-dark">{{ (int) ($metrics['totalDomains'] ?? 0) }} Domains</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <span class="fs-8 fw-bold text-uppercase text-muted">SSL Valid</span>
            <h3 class="fw-bold my-1 text-success">{{ (int) ($metrics['validSslCount'] ?? 0) }} Active Valid</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <span class="fs-8 fw-bold text-uppercase text-muted">Nearest Expiry</span>
            <h3 class="fw-bold my-1 text-primary">{{ (int) ($metrics['minSslDaysLeft'] ?? 0) }} Days</h3>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <span class="fs-8 fw-bold text-uppercase text-muted">Nodes Online</span>
            <h3 class="fw-bold my-1 text-info">{{ (int) ($metrics['onlineCount'] ?? 0) }} Online</h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white border-bottom p-3">
        <h2 class="h6 fw-bold mb-0">Project Domain Registry &amp; SSL Expiry Matrix</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fs-7">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">FQDN &amp; Aplikasi</th>
                    <th>SSL &amp; Expiry</th>
                    <th class="text-center">Resources</th>
                    <th class="text-center">Ping / Latency</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($domains as $dom)
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="fw-bold text-dark font-monospace">{{ $dom->fqdn }}</div>
                            <div class="fs-8 text-muted">
                                {{ $dom->app_label ?: '-' }}
                                @if ($dom->source_project_code)
                                    &bull; <span class="text-primary font-monospace">{{ $dom->source_project_code }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="fs-8">
                            <span class="badge {{ $dom->ssl_status === 'valid' ? 'bg-success-subtle text-success' : ($dom->ssl_status === 'expiring' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') }} border">
                                {{ strtoupper($dom->ssl_status) }} ({{ $dom->tls_version }})
                            </span>
                            <div class="text-muted mt-1">{{ $dom->ssl_expires_at ? $dom->ssl_expires_at->format('d M Y') : '-' }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->servers_count ?? 0) }} srv</span>
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->databases_count ?? 0) }} db</span>
                            <span class="badge bg-light text-dark border font-monospace">{{ (int) ($dom->traffic_endpoints_count ?? 0) }} ep</span>
                        </td>
                        <td class="text-center font-monospace">
                            <div>
                                <span class="badge {{ $dom->node_status === 'online' ? 'bg-success-subtle text-success' : ($dom->node_status === 'degraded' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') }} border me-1">{{ ucfirst($dom->node_status) }}</span>
                                {{ (int) $dom->latency_ms }} ms
                            </div>
                            <div class="fs-9 text-muted mt-1">{{ $dom->last_ping_at ? $dom->last_ping_at->format('H:i:s') . ' (' . $dom->last_ping_at->diffForHumans() . ')' : '-' }}</div>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-light border btn-ping-domain" data-id="{{ $dom->id }}" title="Ping Domain">
                                        <i class="fa-solid fa-satellite-dish"></i>
                                    </button>
                                    <button type="button"
                                        class="btn btn-sm btn-light border text-primary btn-view-cert"
                                        data-bs-toggle="modal"
                                        data-bs-target="#certDetailsModal"
                                        data-fqdn="{{ $dom->fqdn }}"
                                        data-issuer="{{ $dom->ssl_issuer }}"
                                        data-tls="{{ $dom->tls_version }}"
                                        data-expires="{{ $dom->ssl_expires_at ? $dom->ssl_expires_at->format('d M Y') : '-' }}"
                                        data-gateway="{{ $dom->gateway_type }}"
                                        data-waf="{{ $dom->waf_enabled ? 1 : 0 }}"
                                        title="View SSL Certificate">
                                        <i class="fa-solid fa-shield-halved"></i>
                                    </button>
                                    @can('monitoring.domains.update')
                                        <button type="button"
                                            class="btn btn-sm btn-light border btn-edit-domain"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editDomainModal"
                                            data-id="{{ $dom->id }}"
                                            data-fqdn="{{ $dom->fqdn }}"
                                            data-label="{{ $dom->app_label }}"
                                            data-source-code="{{ $dom->source_project_code }}"
                                            data-status="{{ $dom->node_status }}"
                                            data-tls="{{ $dom->tls_version }}"
                                            data-expires="{{ $dom->ssl_expires_at ? $dom->ssl_expires_at->toDateString() : '' }}"
                                            data-waf="{{ $dom->waf_enabled ? 1 : 0 }}"
                                            title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('monitoring.domains.delete')
                                        <button type="button"
                                            class="btn btn-sm btn-light border text-danger btn-delete-domain-impact"
                                            data-id="{{ $dom->id }}"
                                            data-fqdn="{{ $dom->fqdn }}"
                                            title="Hapus &amp; Lihat Resiko">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">Belum ada data domain monitoring.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
