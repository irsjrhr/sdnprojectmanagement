<div class="card shadow-sm border-0 rounded-4 bg-white mb-4 overflow-hidden">
    <div class="p-3 bg-light-subtle d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 p-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-network-wired fs-5"></i>
            </div>
            <div>
                <span class="fs-8 text-uppercase fw-bold text-muted d-block lh-sm mb-1">Target Scope &amp; Domain Context</span>
                <span id="currentActiveDomainBadge" class="fs-7 fw-bold text-dark d-inline-flex align-items-center gap-1">
                    <i class="fa-solid fa-globe text-primary"></i>
                    <span>All Project Domains (Aggregate)</span>
                </span>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 ms-lg-auto">
            <label for="projectDomainSelect" class="fs-8 fw-bold text-muted mb-0 d-none d-md-inline">Select Project Domain:</label>
            <div class="input-group input-group-sm" style="min-width: 260px; max-width: 380px;">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-link"></i></span>
                <select id="projectDomainSelect" class="form-select form-select-sm border-start-0 ps-0 fw-semibold">
                    <option value="all" selected>All Project Domains (Aggregate View)</option>
                    @foreach ($domains ?? [] as $dom)
                        <option value="{{ $dom->slug }}">
                            {{ $dom->fqdn }}{{ $dom->app_label ? ' (' . $dom->app_label . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if (!empty($showScanSsl))
                <button type="button" id="btnScanAllSsl" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-shield-halved"></i> Scan All SSL
                </button>
            @endif
        </div>
    </div>
</div>
