@extends('layouts.app')

@php
    $pageTitle = 'Documents Tracking Version - Documentation - Syncboard';
    $currentPage = 'tracking-version';
    $currentModule = 'workspace';

    $totalDocs = $kpis['totalDocs'] ?? $documents->count();
    $totalRevisions = $kpis['totalRevisions'] ?? 0;
    $activeProjects = $kpis['activeProjects'] ?? $projects->count();
    $latestRelease = $kpis['latestRelease'] ?? null;
    $latestVersionLabel = $latestRelease?->version ?? 'v1.0.0';
    $latestReleaser = $latestRelease?->releaser?->name ?? 'System';
    $latestTime = $latestRelease?->released_at
        ? \Carbon\Carbon::parse($latestRelease->released_at)->diffForHumans()
        : 'Synced';
@endphp

@section('content')
<style>
    .font-mono { font-family: 'Fira Code', monospace; }
    .timeline-version-tree { position: relative; padding-left: 28px; }
    .timeline-version-tree::before { content: ''; position: absolute; top: 14px; bottom: 14px; left: 10px; width: 2px; background: #e2e8f0; }
    .timeline-version-node { position: relative; margin-bottom: 24px; }
    .timeline-version-node::before { content: ''; position: absolute; left: -24px; top: 6px; width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 3px solid var(--primary-color, #4f46e5); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15); z-index: 1; }
    .timeline-version-node.node-latest::before { background: #10b981; border-color: #059669; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2); }
    .doc-type-pill { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 3px 8px; border-radius: 6px; }
    .card-doc-track { transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid #e2e8f0; }
    .card-doc-track:hover { border-color: #cbd5e1; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03); transform: translateY(-2px); }
    .changelog-box { background-color: #f8fafc; border-left: 3px solid #6366f1; padding: 10px 14px; border-radius: 6px; }
</style>

<!-- Page Header Banner -->
<div class="px-4 pt-4 pb-2">
    <section class="project-header rounded-4 p-4 d-flex flex-wrap align-items-center justify-content-between gap-3 shadow-sm text-white"
             style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #7c3aed 100%);">
        <div class="project-title-area d-flex align-items-center gap-3">
            <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white shadow-sm"
                 style="background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(6px); width: 48px; height: 48px; border: 1px solid rgba(255, 255, 255, 0.28);">
                <i class="fa-solid fa-code-compare fs-4"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="project-title h3 fw-extrabold mb-0 text-white">Documents Tracking Version</h1>
                    <span class="badge fs-8" style="background: rgba(255, 255, 255, 0.2); color: #fff; border: 1px solid rgba(255, 255, 255, 0.3);">Semantic Versioning</span>
                </div>
                <span class="fs-7" style="color: rgba(255, 255, 255, 0.85);">Track technical specifications, changelogs, file attachments, and version release history</span>
            </div>
        </div>

        <div class="project-actions-area d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-light btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm text-dark" id="btnExportVersionCsv">
                <i class="fa-solid fa-file-export text-primary"></i> Export Version List (CSV)
            </button>
            <button type="button" class="btn btn-warning btn-sm px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-sm text-dark" data-bs-toggle="modal" data-bs-target="#modalNewVersion">
                <i class="fa-solid fa-plus"></i> Release New Version
            </button>
        </div>
    </section>
</div>

<!-- KPI Metric Summary Cards -->
<div class="px-4 pb-2">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border rounded-4 bg-white p-3 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted fs-8 fw-bold text-uppercase d-block">Tracked Documents</span>
                    <h3 class="h4 fw-bold mb-0 text-dark" id="kpiTotalDocs">{{ $totalDocs }} Files</h3>
                    <span class="fs-8 text-success"><i class="fa-solid fa-circle-check me-1"></i>All Types Synced</span>
                </div>
                <div class="rounded-3 bg-primary-subtle text-primary p-3">
                    <i class="fa-regular fa-folder-open fs-4"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border rounded-4 bg-white p-3 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted fs-8 fw-bold text-uppercase d-block">Total Revisions</span>
                    <h3 class="h4 fw-bold mb-0 text-dark">{{ $totalRevisions }} Commits</h3>
                    <span class="fs-8 text-primary"><i class="fa-solid fa-code-commit me-1"></i>Database Synced</span>
                </div>
                <div class="rounded-3 p-3" style="background-color: #ede9fe; color: #6d28d9;">
                    <i class="fa-solid fa-timeline fs-4"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border rounded-4 bg-white p-3 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted fs-8 fw-bold text-uppercase d-block">Active Projects</span>
                    <h3 class="h4 fw-bold mb-0 text-dark">{{ $activeProjects }} Projects</h3>
                    <span class="fs-8 text-muted"><i class="fa-solid fa-layer-group me-1"></i>Covered in Workspace</span>
                </div>
                <div class="rounded-3 bg-info-subtle text-info p-3">
                    <i class="fa-solid fa-folder-tree fs-4"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border rounded-4 bg-white p-3 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted fs-8 fw-bold text-uppercase d-block">Latest Release</span>
                    <h3 class="h4 fw-bold mb-0 text-success font-mono">{{ $latestVersionLabel }}</h3>
                    <span class="fs-8 text-muted">{{ $latestTime }} by {{ $latestReleaser }}</span>
                </div>
                <div class="rounded-3 bg-success-subtle text-success p-3">
                    <i class="fa-solid fa-tag fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toolbar Filters & View Switcher -->
<form id="versionFilterForm" class="toolbar-container px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <input type="hidden" name="doc_type" id="versionTypeFilter" value="all">
    <input type="hidden" name="view" id="versionViewMode" value="matrix">

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Doc Type Filter Pills -->
        <div class="btn-group btn-group-sm bg-white p-1 rounded-3 border shadow-sm" id="docTypeFilterGroup">
            <button type="button" class="btn btn-sm btn-primary rounded-2 active" data-filter="all">All Docs ({{ $totalDocs }})</button>
            <button type="button" class="btn btn-sm btn-light rounded-2 text-muted" data-filter="brd">BRD ({{ $typeCounts['brd'] ?? 0 }})</button>
            <button type="button" class="btn btn-sm btn-light rounded-2 text-muted" data-filter="fsd">FSD ({{ $typeCounts['fsd'] ?? 0 }})</button>
            <button type="button" class="btn btn-sm btn-light rounded-2 text-muted" data-filter="prd">PRD ({{ $typeCounts['prd'] ?? 0 }})</button>
            <button type="button" class="btn btn-sm btn-light rounded-2 text-muted" data-filter="erd">ERD ({{ $typeCounts['erd'] ?? 0 }})</button>
            <button type="button" class="btn btn-sm btn-light rounded-2 text-muted" data-filter="blueprint">Blueprint ({{ $typeCounts['blueprint'] ?? 0 }})</button>
        </div>

        <!-- Project Scope Dropdown -->
        <select name="project_id" class="form-select form-select-sm fs-8 fw-semibold rounded-3 shadow-sm" id="versionProjectFilter" style="width: auto;">
            <option value="">All Projects</option>
            @foreach ($projects as $prj)
                <option value="{{ $prj->id }}">{{ $prj->title }}</option>
            @endforeach
        </select>

        <!-- Specific Document Dropdown -->
        <select name="doc" class="form-select form-select-sm fs-8 fw-semibold rounded-3 shadow-sm" id="versionDocFilter" style="max-width: 220px;">
            <option value="">All Documents</option>
            @foreach ($documents as $docItem)
                <option value="{{ $docItem->doc_code }}" {{ $selectedDocCode === $docItem->doc_code ? 'selected' : '' }}>
                    {{ $docItem->doc_code }} — {{ \Illuminate\Support\Str::limit($docItem->title, 28) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Search Input + Cari Button -->
        <div class="input-group input-group-sm shadow-sm" style="width: 280px;">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" name="search" class="form-control border-start-0 fs-8" id="versionSearchInput" placeholder="Search doc, code, title...">
            <button type="submit" class="btn btn-primary fs-8 fw-semibold px-3">Cari</button>
        </div>

        <button type="button" id="btnResetVersionFilter" class="btn btn-sm btn-light border rounded-3 shadow-sm" title="Reset Filter">
            <i class="fa-solid fa-rotate-left"></i>
        </button>

        <!-- View Switcher Tabs -->
        <div class="nav nav-pills view-tabs gap-1 p-1 bg-white border rounded-3 shadow-sm" id="viewModeTabs">
            <button type="button" class="nav-link active tab-btn py-1 px-2 fs-8 rounded-2" data-view="matrix" title="Matrix View">
                <i class="fa-solid fa-list-check me-1"></i> Matrix
            </button>
            <button type="button" class="nav-link tab-btn py-1 px-2 fs-8 rounded-2" data-view="tree" title="Tree Timeline View">
                <i class="fa-solid fa-timeline me-1"></i> Tree
            </button>
        </div>
    </div>
</form>

<!-- Content Area (Async Loaded) -->
<div class="view-wrapper flex-grow-1 px-4 pb-4">
    <div id="asyncVersionContainer">
        <div class="card shadow-sm border rounded-4 bg-white p-5 text-center text-muted">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat data pelacakan versi dokumen...
        </div>
    </div>
</div>

<!-- MODAL 1: RELEASE NEW VERSION -->
<div class="modal fade" id="modalNewVersion" tabindex="-1" aria-labelledby="modalNewVersionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary text-white p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="fa-solid fa-code-branch"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalNewVersionLabel">Release / Register New Version</h5>
                        <span class="text-muted fs-8">Create a new tracked revision with semantic version bump</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formNewVersion" action="{{ route('workspace.documentation.tracking-version.bump') }}" method="POST">
                @csrf
                <div class="modal-body px-4 py-3">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fs-7 fw-bold">Select Target Document <span class="text-danger">*</span></label>
                            <select class="form-select fs-7 rounded-3" name="document_id" id="inputTargetDoc" required>
                                <option value="" disabled {{ $selectedDocCode === '' ? 'selected' : '' }}>-- Choose Document --</option>
                                @foreach ($documents as $docItem)
                                    <option value="{{ $docItem->id }}"
                                            data-cur="{{ $docItem->latest_version }}"
                                            {{ $selectedDocCode === $docItem->doc_code ? 'selected' : '' }}>
                                        [{{ strtoupper($docItem->resolveDocTypeSlug()) }}] {{ $docItem->doc_code }}: {{ $docItem->title }} (Current: {{ $docItem->latest_version }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fs-7 fw-bold">Semantic Version Bump <span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <div class="form-check form-check-inline flex-grow-1 p-2 border rounded-3 text-center bg-light m-0">
                                    <input class="form-check-input float-none me-1" type="radio" name="bump_type" id="bumpPatch" value="patch" checked>
                                    <label class="form-check-label fs-8 fw-bold d-block" for="bumpPatch" id="labelBumpPatch">Patch</label>
                                    <span class="fs-9 text-muted d-block">Bugfix / Minor Edit</span>
                                </div>
                                <div class="form-check form-check-inline flex-grow-1 p-2 border rounded-3 text-center bg-light m-0">
                                    <input class="form-check-input float-none me-1" type="radio" name="bump_type" id="bumpMinor" value="minor">
                                    <label class="form-check-label fs-8 fw-bold d-block" for="bumpMinor" id="labelBumpMinor">Minor</label>
                                    <span class="fs-9 text-muted d-block">New Features / Specs</span>
                                </div>
                                <div class="form-check form-check-inline flex-grow-1 p-2 border rounded-3 text-center bg-light m-0">
                                    <input class="form-check-input float-none me-1" type="radio" name="bump_type" id="bumpMajor" value="major">
                                    <label class="form-check-label fs-8 fw-bold d-block" for="bumpMajor" id="labelBumpMajor">Major</label>
                                    <span class="fs-9 text-muted d-block">Major Rewrite</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fs-7 fw-bold">Custom Version Override (Opsional)</label>
                            <input type="text" class="form-control fs-7 font-mono rounded-3" name="version" id="inputCustomVersion" placeholder="Kosongkan untuk auto-bump (cth: v2.5.0)">
                        </div>

                        <div class="col-12">
                            <label class="form-label fs-7 fw-bold">Changelog & Key Modifications <span class="text-danger">*</span></label>
                            <textarea class="form-control fs-7 font-mono rounded-3" rows="4" name="changelog" id="inputChangelog" placeholder="- Added section 4.2 Rate Limiter Redis configuration&#10;- Updated schema & acceptance criteria" required></textarea>
                            <span class="text-muted fs-8">Provide a clear summary of what changed in this version release.</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border fs-7 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fs-7 rounded-3 px-4">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Publish Version
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: VERSION RELEASE DETAILS & CHANGELOG VIEWER -->
<div class="modal fade" id="modalVersionDetails" tabindex="-1" aria-labelledby="modalVersionDetailsLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary text-white p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="fa-regular fa-file-lines"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalVersionDetailsLabel">Version Release Details</h5>
                        <span class="text-muted fs-8">Release info & changelog notes</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 bg-light rounded-4 border mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-dark font-mono fs-7" id="detailVersionTag">v1.0.0</span>
                            <span id="detailStatusBadge"></span>
                        </div>
                        <span class="text-muted fs-8"><i class="fa-regular fa-calendar me-1"></i><span id="detailReleaseDate">-</span></span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1" id="detailReleaseTitle">Document Title</h5>
                    <p class="text-muted fs-8 mb-0" id="detailDocContext">DOC-001 &bull; Project</p>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold fs-7 text-dark mb-2"><i class="fa-solid fa-list-check text-primary me-2"></i>Release Changelog & Notes</h6>
                    <div class="changelog-box">
                        <p class="fs-8 text-dark mb-0 font-mono" id="detailChangelogContent" style="white-space: pre-line;"></p>
                    </div>
                </div>

                <div class="p-3 border rounded-3 bg-light-subtle">
                    <span class="text-muted fs-8 fw-bold d-block text-uppercase">Author / Released By</span>
                    <span class="fs-7 fw-bold text-dark d-block" id="detailAuthorName">System</span>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-outline-secondary fs-7 rounded-3" data-bs-dismiss="modal">Close</button>
                <a href="#" class="btn btn-primary fs-7 rounded-3" id="btnDownloadFromModal">
                    <i class="fa-solid fa-download me-1"></i> Download Document File
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.documentation.tracking-version.async') }}";

    function loadVersionAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : {
                doc: $('#versionDocFilter').val() || '',
                doc_type: $('#versionTypeFilter').val() || 'all',
                project_id: $('#versionProjectFilter').val() || '',
                search: $('#versionSearchInput').val() || '',
                view: $('#versionViewMode').val() || 'matrix',
                per_page: 10
            },
            '#asyncVersionContainer'
        );
    }

    function updateBumpLabels() {
        const cur = $('#inputTargetDoc option:selected').data('cur') || 'v1.0.0';
        const parts = String(cur).replace(/^v/i, '').split('.').map(n => parseInt(n, 10) || 0);
        while (parts.length < 3) parts.push(0);
        $('#labelBumpPatch').text(`Patch (v${parts[0]}.${parts[1]}.${parts[2] + 1})`);
        $('#labelBumpMinor').text(`Minor (v${parts[0]}.${parts[1] + 1}.0)`);
        $('#labelBumpMajor').text(`Major (v${parts[0] + 1}.0.0)`);
    }

    $('#inputTargetDoc').on('change', updateBumpLabels);
    updateBumpLabels();

    $('#docTypeFilterGroup button').on('click', function () {
        $('#docTypeFilterGroup button').removeClass('btn-primary active').addClass('btn-light text-muted');
        $(this).removeClass('btn-light text-muted').addClass('btn-primary active');
        $('#versionTypeFilter').val($(this).data('filter') || 'all');
        loadVersionAsync();
    });

    $('#viewModeTabs button').on('click', function () {
        $('#viewModeTabs button').removeClass('active');
        $(this).addClass('active');
        $('#versionViewMode').val($(this).data('view') || 'matrix');
        loadVersionAsync();
    });

    $('#versionProjectFilter, #versionDocFilter').on('change', function () {
        loadVersionAsync();
    });

    $('#versionFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadVersionAsync();
    });

    $('#btnResetVersionFilter').on('click', function () {
        $('#versionSearchInput').val('');
        $('#versionProjectFilter').val('');
        $('#versionDocFilter').val('');
        $('#versionTypeFilter').val('all');
        $('#docTypeFilterGroup button').removeClass('btn-primary active').addClass('btn-light text-muted');
        $('#docTypeFilterGroup button[data-filter="all"]').removeClass('btn-light text-muted').addClass('btn-primary active');
        loadVersionAsync();
    });

    $(document).on('click', '#asyncVersionContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadVersionAsync(href);
    });

    $(document).on('click', '.btn-quick-bump', function () {
        const docId = $(this).data('doc-id');
        if (docId) {
            $('#inputTargetDoc').val(docId).trigger('change');
        }
    });

    $(document).on('click', '.btn-view-version-detail', function () {
        const btn = $(this);
        $('#detailVersionTag').text(btn.data('version') || 'v1.0.0');
        $('#detailStatusBadge').html(btn.data('latest') == '1'
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle fs-8">Latest Active</span>'
            : '<span class="badge bg-light text-muted border fs-8">Historical</span>');
        $('#detailReleaseDate').text(btn.data('date') || '-');
        $('#detailReleaseTitle').text(btn.data('title') || '-');
        $('#detailDocContext').text((btn.data('code') || '-') + ' • ' + (btn.data('project') || 'Workspace Global'));
        $('#detailChangelogContent').text(btn.data('changelog') || '-');
        $('#detailAuthorName').text(btn.data('author') || 'System');
        const dl = btn.data('download');
        if (dl) {
            $('#btnDownloadFromModal').attr('href', dl).show();
        } else {
            $('#btnDownloadFromModal').hide();
        }
    });

    $('#formNewVersion').on('submit', function (e) {
        e.preventDefault();
        const formEl = this;
        const $btn = $(formEl).find('button[type="submit"]').first();
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Publishing...');

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: $(formEl).serialize(),
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNewVersion')).hide();
                formEl.reset();
                loadVersionAsync();
                if (window.showAppToast) window.showAppToast(res.message || 'Versi baru berhasil dirilis.', 'success');
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal merilis versi baru.';
                if (window.showAppToast) window.showAppToast(msg, 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    $('#btnExportVersionCsv').on('click', function () {
        const rows = [['Doc Code', 'Title', 'Type', 'Latest Version']];
        @foreach ($documents as $docItem)
            rows.push([
                @json($docItem->doc_code),
                @json($docItem->title),
                @json(strtoupper($docItem->resolveDocTypeSlug())),
                @json($docItem->latest_version)
            ]);
        @endforeach
        const csv = rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'tracking-versions.csv';
        a.click();
        URL.revokeObjectURL(url);
    });

    loadVersionAsync();
});
</script>
@endpush
