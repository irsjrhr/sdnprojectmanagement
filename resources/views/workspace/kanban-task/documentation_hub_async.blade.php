@if (! $selectedProject)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <!-- Documentation Header Card -->
    <div class="card shadow-sm border rounded-4 p-4 bg-white mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 bg-warning-subtle text-warning rounded-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 52px; height: 52px;">
                    <i class="fa-solid fa-folder-open fs-3 text-warning"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="h5 fw-bold mb-0 text-dark">Project Documentation &amp; Asset Repository</h2>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 px-2 py-0.5 rounded-2 fw-semibold">Synchronized Hub</span>
                    </div>
                    <span class="fs-8 text-muted mt-0.5 d-block">Pusat master spesifikasi BRD, FSD, PRD, ERD, Blueprint, UI/UX asset, serta arsip file dokumen terintegrasi langsung dengan Track Versioning.</span>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 d-flex align-items-center gap-1.5 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modal_select_file">
                    <i class="fa-solid fa-folder-tree text-primary"></i> Asset Modal File
                </button>
                @canPermissionInProject('documentation.upload', $selectedProject->id)
                <button type="button" class="btn btn-sm btn-primary rounded-3 d-flex align-items-center gap-2 px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadTaskDocModal">
                    <i class="fa-solid fa-cloud-arrow-up fs-6"></i>
                    <span>Upload File Dokumentasi</span>
                </button>
                @endcanPermissionInProject
                <a href="{{ route('workspace.documentation.tracking-version') }}" class="btn btn-sm btn-outline-secondary rounded-3 d-flex align-items-center gap-1.5 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-timeline"></i> Track Versioning
                </a>
            </div>
        </div>

        <!-- Quick Jump Module Pills -->
        <div class="d-flex flex-wrap align-items-center gap-2 pt-3 mt-3 border-top">
            <span class="fs-8 text-muted fw-bold text-uppercase me-1"><i class="fa-solid fa-bolt me-1 text-primary"></i> Master Specs:</span>
            <a href="{{ route('workspace.documentation.brd') }}" class="btn btn-xs btn-outline-primary rounded-pill fs-8 px-3 py-1 fw-semibold">
                <i class="fa-solid fa-file-invoice me-1"></i> BRD
            </a>
            <a href="{{ route('workspace.documentation.fsd') }}" class="btn btn-xs btn-outline-success rounded-pill fs-8 px-3 py-1 fw-semibold">
                <i class="fa-solid fa-file-code me-1"></i> FSD
            </a>
            <a href="{{ route('workspace.documentation.prd') }}" class="btn btn-xs btn-outline-info rounded-pill fs-8 px-3 py-1 fw-semibold">
                <i class="fa-solid fa-rectangle-list me-1"></i> PRD
            </a>
            <a href="{{ route('workspace.documentation.erd') }}" class="btn btn-xs btn-outline-warning rounded-pill fs-8 px-3 py-1 fw-semibold">
                <i class="fa-solid fa-diagram-project me-1"></i> ERD
            </a>
            <a href="{{ route('workspace.documentation.blueprints') }}" class="btn btn-xs btn-outline-danger rounded-pill fs-8 px-3 py-1 fw-semibold">
                <i class="fa-solid fa-cubes-stacked me-1"></i> Blueprints
            </a>
        </div>
    </div>

    @canPermissionInProject('documentation.upload', $selectedProject->id)
    <!-- Drag & Drop Upload Quick Zone -->
    <div class="card shadow-sm border rounded-4 p-4 bg-white mb-4">
        <div class="p-4 border-2 border-dashed rounded-4 text-center bg-light-subtle cursor-pointer doc-dropzone" id="quickTaskDocDropzone" style="border-style: dashed !important; border-color: #cbd5e1 !important;">
            <div class="d-flex flex-column align-items-center justify-content-center py-2">
                <div class="p-3 bg-primary-subtle text-primary rounded-circle mb-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-cloud-arrow-up fs-3"></i>
                </div>
                <h5 class="fw-bold text-dark fs-6 mb-1">Drag &amp; drop berkas dokumentasi Anda ke sini</h5>
                <p class="text-muted fs-8 mb-3">Mendukung semua format berkas: PDF, DOCX, XLSX, PPTX, PNG, JPG, SVG, ZIP, RAR, TXT, MD, DRAWIO, SQL (Maks. 100MB per file)</p>
                <button type="button" class="btn btn-sm btn-primary rounded-3 px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadTaskDocModal">
                    <i class="fa-solid fa-folder-open me-1.5"></i> Pilih Berkas untuk Diunggah
                </button>
            </div>
        </div>
    </div>
    @endcanPermissionInProject

    @php
    $docCategories = [
        'brd' => [
            'title' => 'Business Requirements Document (BRD)',
            'desc' => 'Kebutuhan bisnis, scope baseline, dan kepatuhan enterprise',
            'icon' => 'fa-file-invoice',
            'iconClass' => 'bg-primary-subtle text-primary',
            'btnClass' => 'btn-outline-primary',
            'btnLabel' => 'Buka Master BRD',
            'route' => route('workspace.documentation.brd'),
        ],
        'fsd' => [
            'title' => 'Functional Specification Document (FSD)',
            'desc' => 'Spesifikasi logika teknis, arsitektur event, dan state machine',
            'icon' => 'fa-file-code',
            'iconClass' => 'bg-success-subtle text-success',
            'btnClass' => 'btn-outline-success',
            'btnLabel' => 'Buka Master FSD',
            'route' => route('workspace.documentation.fsd'),
        ],
        'prd' => [
            'title' => 'Product Requirements Document (PRD)',
            'desc' => 'Fitur produk, user journey, acceptance criteria, dan roadmap',
            'icon' => 'fa-rectangle-list',
            'iconClass' => 'bg-info-subtle text-info',
            'btnClass' => 'btn-outline-info',
            'btnLabel' => 'Buka Master PRD',
            'route' => route('workspace.documentation.prd'),
        ],
        'erd' => [
            'title' => 'Entity Relationship Diagram (ERD)',
            'desc' => 'Struktur relasi tabel database, foreign keys, dan indeks skema',
            'icon' => 'fa-diagram-project',
            'iconClass' => 'bg-warning-subtle text-warning',
            'btnClass' => 'btn-outline-warning',
            'btnLabel' => 'Buka Master ERD',
            'route' => route('workspace.documentation.erd'),
        ],
        'blueprint' => [
            'title' => 'Architecture & System Blueprints',
            'desc' => 'Diagram infrastruktur cloud, CI/CD pipeline, dan topologi jaringan',
            'icon' => 'fa-cubes-stacked',
            'iconClass' => 'bg-danger-subtle text-danger',
            'btnClass' => 'btn-outline-danger',
            'btnLabel' => 'Buka Master Blueprints',
            'route' => route('workspace.documentation.blueprints'),
        ],
        'assets' => [
            'title' => 'UI/UX Assets & Source Packages',
            'desc' => 'Paket desain UI/UX, komponen token, gambar, dan arsip source code',
            'icon' => 'fa-file-zipper',
            'iconClass' => 'bg-secondary-subtle text-dark',
            'btnClass' => 'btn-outline-secondary',
            'btnLabel' => 'Track Versioning',
            'route' => route('workspace.documentation.tracking-version'),
        ],
        'other' => [
            'title' => 'General & Other Documentation',
            'desc' => 'Dokumen QA checklist, SOP operasional, dan arsip pendukung lainnya',
            'icon' => 'fa-folder-open',
            'iconClass' => 'bg-light text-secondary border',
            'btnClass' => 'btn-outline-secondary',
            'btnLabel' => 'Track Versioning',
            'route' => route('workspace.documentation.tracking-version'),
        ],
    ];
    @endphp

    <!-- Category Boxes (Async Search & Pagination per Category) -->
    <div class="d-flex flex-column gap-4" id="docCategoryBoxesWrapper">
        @foreach ($docCategories as $catKey => $catBox)
        <div class="card shadow-sm border rounded-4 bg-white overflow-hidden" id="doc-{{ $catKey }}">
            <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2.5 {{ $catBox['iconClass'] }} rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                        <i class="fa-solid {{ $catBox['icon'] }} fs-5"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="mb-0 fs-6 fw-bold text-dark">{{ $catBox['title'] }}</h5>
                            <span class="badge bg-light text-muted border font-monospace fs-8" id="docCount_{{ $catKey }}">0 Items</span>
                        </div>
                        <span class="fs-8 text-muted">{{ $catBox['desc'] }}</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form class="d-flex flex-wrap align-items-center gap-1.5 doc-cat-filter-form" data-doc-type="{{ $catKey }}">
                        <div class="input-group input-group-sm" style="width: 195px;">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass fs-8"></i></span>
                            <input type="text" class="form-control border-start-0 fs-8 doc-cat-search" data-doc-type="{{ $catKey }}" id="docSearch_{{ $catKey }}" placeholder="Cari di {{ strtoupper($catKey) }}...">
                        </div>
                        <select class="form-select form-select-sm fs-8 w-auto doc-cat-per-page" data-doc-type="{{ $catKey }}" id="docPerPage_{{ $catKey }}">
                            <option value="5" selected>5 / hal</option>
                            <option value="10">10 / hal</option>
                            <option value="25">25 / hal</option>
                        </select>
                        <button type="submit" class="btn btn-outline-primary btn-sm fs-8 fw-semibold">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                        </button>
                        <button type="button" class="btn btn-light border btn-sm fs-8 btn-reset-doc-cat" data-doc-type="{{ $catKey }}" title="Reset Filter">
                            <i class="fa-solid fa-rotate-left"></i>
                        </button>
                    </form>
                    <a href="{{ $catBox['route'] }}" class="btn btn-sm {{ $catBox['btnClass'] }} rounded-3 fs-8 fw-semibold">
                        {{ $catBox['btnLabel'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <div id="docCategoryContainer_{{ $catKey }}" class="doc-category-async-container" data-doc-type="{{ $catKey }}">
                <div class="p-4 text-center text-muted fs-8">
                    <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                    Memuat dokumen {{ strtoupper($catKey) }}...
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
