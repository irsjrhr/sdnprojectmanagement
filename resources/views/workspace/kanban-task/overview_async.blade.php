@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <link rel="stylesheet" href="{{ asset('assets/css/editor-template.css') }}?v={{ file_exists(public_path('assets/css/editor-template.css')) ? filemtime(public_path('assets/css/editor-template.css')) : '1' }}">

    <div class="card shadow-sm border rounded-4 bg-white overflow-hidden mb-3">
        <!-- Project Summary Header -->
        <div class="p-4 border-bottom bg-light bg-opacity-50">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">{{ $project->code }}</span>
                        <span class="badge {{ $project->badge_class ?: 'bg-secondary bg-opacity-10 text-secondary' }}">{{ strtoupper((string) $project->status) }}</span>
                        @if ($project->category)
                            <span class="badge bg-light text-secondary border">{{ $project->category }}</span>
                        @endif
                    </div>
                    <h5 class="fw-bold text-dark mb-1">{{ $project->title }}</h5>
                    <div class="d-flex flex-wrap gap-3 fs-8 text-muted">
                        <span><i class="fa-solid fa-user-tie me-1 text-primary"></i>Lead: <strong class="text-dark">{{ $project->lead->name ?? '-' }}</strong></span>
                        <span><i class="fa-solid fa-calendar-day me-1 text-success"></i>Mulai: <strong class="text-dark">{{ $project->start_date ? $project->start_date->format('d M Y') : '-' }}</strong></span>
                        <span><i class="fa-solid fa-flag-checkered me-1 text-danger"></i>Target: <strong class="text-dark">{{ $project->due_date ? $project->due_date->format('d M Y') : '-' }}</strong></span>
                        <span><i class="fa-solid fa-chart-line me-1 text-info"></i>Progress: <strong class="text-dark">{{ (int) $project->progress }}%</strong></span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($canManageOverview && $hasOverviewColumn)
                        <button type="button" id="btnToggleOverviewCms" class="btn btn-sm btn-primary rounded-pill px-3">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Overview (CMS)
                        </button>
                        <a href="{{ $cmsStandaloneUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Buka CMS Editor di tab baru">
                            <i class="fa-solid fa-up-right-from-square me-1"></i> Tab Baru
                        </a>
                    @elseif ($canManageOverview && ! $hasOverviewColumn)
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2">
                            <i class="fa-solid fa-database me-1"></i> Jalankan DDL <code>overview_body</code> untuk mengaktifkan CMS
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Read-Only Rich CMS Content Pane -->
        <div id="overviewReadPane" class="p-4 p-md-5">
            @if (trim($overviewBody) !== '')
                <div class="brd-content-prose" id="projectOverviewContent">
                    {!! $overviewBody !!}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-file-lines fs-1 text-secondary opacity-50 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark mb-1">Belum Ada Konten Overview CMS</h6>
                    <p class="fs-7 mb-3">Tambahkan ringkasan eksekutif, arsitektur, atau dokumentasi proyek menggunakan Unified CMS Studio.</p>
                    @if ($canManageOverview && $hasOverviewColumn)
                        <button type="button" id="btnEmptyCreateOverviewCms" class="btn btn-sm btn-primary rounded-pill px-4">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Buat Overview (CMS)
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <!-- Inline Unified CMS Studio Iframe Pane -->
        @if ($canManageOverview && $hasOverviewColumn)
            <div id="overviewCmsEditPane" class="d-none">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-2 bg-primary bg-opacity-10 border-bottom">
                    <span class="fs-7 fw-semibold text-primary">
                        <i class="fa-solid fa-layer-group me-1"></i> Unified CMS Studio — Mode Edit Overview Proyek
                    </span>
                    <button type="button" id="btnCloseOverviewCms" class="btn btn-sm btn-success rounded-pill px-3">
                        <i class="fa-solid fa-check me-1"></i> Selesai &amp; Muat Ulang View
                    </button>
                </div>
                <iframe
                    id="overviewCmsIframe"
                    src="about:blank"
                    data-src="{{ $cmsEditorUrl }}"
                    title="CMS Editor Project Overview"
                    style="width: 100%; height: 760px; border: 0; display: block;">
                </iframe>
            </div>
        @endif
    </div>

    @if ($canManageOverview && $hasOverviewColumn)
        <script>
            (function () {
                const readPane = document.getElementById('overviewReadPane');
                const editPane = document.getElementById('overviewCmsEditPane');
                const iframe = document.getElementById('overviewCmsIframe');
                const btnToggle = document.getElementById('btnToggleOverviewCms');
                const btnEmptyCreate = document.getElementById('btnEmptyCreateOverviewCms');
                const btnClose = document.getElementById('btnCloseOverviewCms');

                function openCmsEditor() {
                    if (!readPane || !editPane || !iframe) return;
                    if (!iframe.getAttribute('src') || iframe.getAttribute('src') === 'about:blank') {
                        iframe.setAttribute('src', iframe.getAttribute('data-src'));
                    }
                    readPane.classList.add('d-none');
                    editPane.classList.remove('d-none');
                    if (btnToggle) {
                        btnToggle.innerHTML = '<i class="fa-solid fa-eye me-1"></i> Kembali ke View';
                    }
                }

                function closeAndRefreshOverview() {
                    if (typeof loadProjectOverviewAsync === 'function') {
                        loadProjectOverviewAsync();
                    } else if (readPane && editPane) {
                        editPane.classList.add('d-none');
                        readPane.classList.remove('d-none');
                    }
                }

                if (btnToggle) {
                    btnToggle.addEventListener('click', function () {
                        const isEditing = editPane && !editPane.classList.contains('d-none');
                        if (isEditing) {
                            closeAndRefreshOverview();
                        } else {
                            openCmsEditor();
                        }
                    });
                }

                if (btnEmptyCreate) {
                    btnEmptyCreate.addEventListener('click', openCmsEditor);
                }

                if (btnClose) {
                    btnClose.addEventListener('click', closeAndRefreshOverview);
                }
            })();
        </script>
    @endif
@endif
