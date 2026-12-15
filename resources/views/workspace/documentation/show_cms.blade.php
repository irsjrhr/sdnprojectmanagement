@extends('layouts.app')

@php
    $docTypeLower = strtolower((string) $document->doc_type);
    $docTypeUpper = strtoupper($docTypeLower ?: 'DOC');
    $pageTitle = $document->doc_code . ' — ' . $document->title . ' - Syncboard';
    $currentPage = match ($docTypeLower) {
        'blueprint' => 'blueprints',
        'brd', 'fsd', 'prd', 'erd' => $docTypeLower,
        default => 'documentation',
    };
    $currentModule = 'workspace';

    $content = is_array($document->content_json) ? $document->content_json : [];
    $filename = $document->filename ?: ($content['filename'] ?? ($document->doc_code . '.pdf'));
    $sizeLabel = $document->size_label ?: ($content['size_label'] ?? '-');
    $filePath = $document->file_path ?: ($content['file_path'] ?? null);
    $notes = $content['notes'] ?? '';
    $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION)) ?: 'file';
    $wordCount = str_word_count(strip_tags((string) $cmsBody));
    $readMinutes = max(1, (int) ceil($wordCount / 180));

    $projAuth = app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class);
    $currentUser = auth()->user();
    $canEditDoc = $document->project_id
        ? $projAuth->canPermissionInProject($currentUser, (int) $document->project_id, 'documentation.upload')
        : $projAuth->isSuperAdmin($currentUser);

    $backRoute = match ($docTypeLower) {
        'brd' => route('workspace.documentation.brd'),
        'fsd' => route('workspace.documentation.fsd'),
        'prd' => route('workspace.documentation.prd'),
        'erd' => route('workspace.documentation.erd'),
        'blueprint' => route('workspace.documentation.blueprints'),
        default => route('workspace.documentation.tracking-version'),
    };

    $heroGradient = match ($docTypeLower) {
        'fsd' => 'linear-gradient(135deg, #059669 0%, #0d9488 100%)',
        'prd' => 'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)',
        'erd' => 'linear-gradient(135deg, #d97706 0%, #ea580c 100%)',
        'blueprint' => 'linear-gradient(135deg, #dc2626 0%, #be185d 100%)',
        default => 'linear-gradient(135deg, #2563eb 0%, #4f46e5 100%)',
    };

    $modeBadge = match ($contentMode) {
        'cms' => ['label' => 'CMS Document', 'class' => 'bg-white text-primary'],
        'hybrid' => ['label' => 'Hybrid (CMS + File)', 'class' => 'bg-white text-primary'],
        default => ['label' => 'File Upload', 'class' => 'bg-white text-secondary'],
    };
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/editor-template.css') }}">
<style>
    .cms-hero-banner {
        background: {{ $heroGradient }};
        color: #ffffff;
        border-radius: 1.25rem;
        padding: 1.75rem 2.25rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
    }

    .cms-document-body {
        color: #1e293b;
        font-size: 0.98rem;
        line-height: 1.85;
    }

    .cms-document-body h1 {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f172a;
        margin-top: 1.75rem;
        margin-bottom: 0.85rem;
        padding-bottom: 0.45rem;
        border-bottom: 2px solid #e2e8f0;
    }

    .cms-document-body h1:first-child,
    .cms-document-body h2:first-child {
        margin-top: 0;
    }

    .cms-document-body h2 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1e293b;
        margin-top: 1.65rem;
        margin-bottom: 0.7rem;
    }

    .cms-document-body h3 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #334155;
        margin-top: 1.35rem;
        margin-bottom: 0.55rem;
    }

    .cms-document-body h4 {
        font-size: 1.15rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: 1.5rem;
        margin-bottom: 0.85rem;
    }

    .cms-document-body p {
        margin-bottom: 1rem;
    }

    .cms-document-body ul,
    .cms-document-body ol {
        padding-left: 1.4rem;
        margin-bottom: 1rem;
    }

    .cms-document-body li {
        margin-bottom: 0.35rem;
    }

    .cms-document-body blockquote {
        margin: 1.25rem 0;
        padding: 0.95rem 1.2rem;
        border-left: 4px solid #4f46e5;
        background: #eef2ff;
        color: #312e81;
        border-radius: 0 0.75rem 0.75rem 0;
        font-size: 0.92rem;
    }

    .cms-document-body pre,
    .cms-document-body pre.ql-syntax {
        background: #0f172a;
        color: #e2e8f0;
        padding: 1rem 1.25rem;
        border-radius: 0.85rem;
        overflow-x: auto;
        font-size: 0.84rem;
        line-height: 1.6;
        margin: 1.1rem 0;
    }

    .cms-document-body code {
        background: #f1f5f9;
        color: #be123c;
        padding: 0.15rem 0.4rem;
        border-radius: 0.35rem;
        font-size: 0.85em;
    }

    .cms-document-body img {
        max-width: 100%;
        height: auto;
        border-radius: 0.85rem;
        border: 1px solid #e2e8f0;
        margin: 1rem 0;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .cms-document-body table:not(.table) {
        width: 100%;
        border-collapse: collapse;
        margin: 1.15rem 0;
        font-size: 0.86rem;
        border-radius: 0.75rem;
        overflow: hidden;
        border: 1px solid #cbd5e1;
    }

    .cms-document-body table:not(.table) thead th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 700;
        text-align: left;
        padding: 0.65rem 0.85rem;
        border: 1px solid #cbd5e1;
    }

    .cms-document-body table:not(.table) th,
    .cms-document-body table:not(.table) td {
        padding: 0.6rem 0.85rem;
        border: 1px solid #e2e8f0;
        vertical-align: top;
    }

    .cms-document-body .brd-table-document table,
    .cms-document-body .fsd-table-document table {
        font-size: 0.85rem;
    }

    .cms-toc-link {
        display: block;
        padding: 0.35rem 0.65rem;
        border-radius: 0.5rem;
        color: #475569;
        text-decoration: none;
        font-size: 0.82rem;
        transition: all 0.15s ease;
    }

    .cms-toc-link:hover {
        background: #f1f5f9;
        color: #4f46e5;
    }

    .cms-toc-link.toc-level-2 {
        padding-left: 1.15rem;
        font-size: 0.79rem;
    }

    .cms-toc-link.toc-level-3,
    .cms-toc-link.toc-level-4 {
        padding-left: 1.55rem;
        font-size: 0.76rem;
        color: #64748b;
    }

    .tox-tinymce-aux {
        z-index: 1080 !important;
    }

    @media print {
        .cms-no-print,
        aside,
        header,
        .sidebar {
            display: none !important;
        }
        .card {
            border: 0 !important;
            box-shadow: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="view-wrapper flex-grow-1 p-4">
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 cms-no-print">
        <a href="{{ $backRoute }}" class="btn btn-light border rounded-3 px-3 py-2 fs-7 fw-semibold">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Master {{ $docTypeUpper }}
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button"
                class="btn btn-light border btn-sm px-3 py-2 rounded-3 fw-semibold btn-open-doc-comments"
                data-target-type="document"
                data-target-id="{{ $document->id }}"
                data-title="{{ $document->doc_code }} — {{ $document->title }}"
                data-version="{{ $document->latest_version }}">
                <i class="fa-regular fa-comments text-primary me-1"></i> Komentar
                <span class="badge bg-primary ms-1 doc-comment-count" data-comment-target="document:{{ $document->id }}">{{ (int) ($document->comments_count ?? 0) }}</span>
            </button>
            <button type="button" onclick="window.print()" class="btn btn-light border btn-sm px-3 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-print me-1"></i> Cetak / PDF
            </button>
            @if ($filePath)
                <button type="button"
                    class="btn btn-outline-primary btn-sm px-3 py-2 rounded-3 fw-semibold btn-preview-doc"
                    data-code="{{ $document->doc_code }}"
                    data-title="{{ $document->title }}"
                    data-filename="{{ $filename }}"
                    data-ext="{{ $ext }}"
                    data-size="{{ $sizeLabel }}"
                    data-category="{{ $docTypeUpper }}"
                    data-version="{{ $document->latest_version }}"
                    data-uploader="{{ $document->project->title ?? ($document->author->name ?? 'Workspace') }}"
                    data-notes="{{ $notes }}"
                    data-preview-url="{{ route('workspace.kanban-task.documents.preview', $document->id) }}"
                    data-download-url="{{ route('workspace.kanban-task.documents.download', $document->id) }}">
                    <i class="fa-regular fa-eye me-1"></i> Preview Berkas
                </button>
                <a href="{{ route('workspace.kanban-task.documents.download', $document->id) }}" class="btn btn-primary btn-sm px-3 py-2 rounded-3 fw-semibold">
                    <i class="fa-solid fa-download me-1"></i> Unduh Berkas
                </a>
            @endif
        </div>
    </div>

    <!-- CMS Hero Banner -->
    <div class="cms-hero-banner mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-dark bg-opacity-25 text-white border border-white border-opacity-25 fs-8">{{ $docTypeUpper }}</span>
            <span class="badge bg-dark bg-opacity-25 text-white font-monospace fs-8">{{ $document->doc_code }}</span>
            <span class="badge {{ $modeBadge['class'] }} fs-8 fw-semibold">{{ $modeBadge['label'] }}</span>
            <span class="badge bg-dark bg-opacity-25 text-white font-monospace fs-8">{{ $document->latest_version }}</span>
        </div>
        <h1 class="h2 fw-extrabold mb-2 text-white">{{ $document->title }}</h1>
        <div class="d-flex flex-wrap align-items-center gap-3 fs-8 text-white text-opacity-90">
            <span><i class="fa-regular fa-folder me-1"></i> {{ $document->project->title ?? 'Workspace Global' }}</span>
            <span><i class="fa-regular fa-user me-1"></i> {{ $document->author->name ?? 'System' }}</span>
            <span><i class="fa-regular fa-clock me-1"></i> Diperbarui {{ $document->updated_at ? $document->updated_at->format('d M Y, H:i') : '-' }}</span>
            @if (trim($cmsBody) !== '')
                <span><i class="fa-solid fa-book-open-reader me-1"></i> Estimasi baca {{ $readMinutes }} menit</span>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Document Studio (Reader + Full-Width TinyMCE Editor) -->
        <div class="col-12 col-lg-9">
            <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
                @if ($canEditDoc)
                    <div class="card-header bg-white border-bottom px-4 pt-3 pb-0 cms-no-print">
                        <ul class="nav nav-tabs border-bottom-0 gap-2 fs-7 fw-semibold" id="docStudioTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active px-3 py-2" id="tabReadDocBtn" data-bs-toggle="tab" data-bs-target="#paneReadDoc" type="button" role="tab">
                                    <i class="fa-solid fa-book-open text-primary me-1"></i> Baca Dokumen
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link px-3 py-2" id="tabEditCmsBtn" data-bs-toggle="tab" data-bs-target="#paneEditCms" type="button" role="tab">
                                    <i class="fa-solid fa-pen-to-square text-success me-1"></i> Editor Konten CMS
                                </button>
                            </li>
                        </ul>
                    </div>
                @endif

                <div class="card-body p-4 p-md-5">
                    <div class="tab-content">
                        <!-- TAB 1: CMS Reader -->
                        <div class="tab-pane fade show active" id="paneReadDoc" role="tabpanel">
                            <div class="border rounded-3 p-3 bg-light mb-4">
                                <div class="row g-2 small">
                                    <div class="col-md-3 col-6">
                                        <span class="text-secondary">Dokumen ID:</span>
                                        <div class="fw-bold text-primary font-monospace">{{ $document->doc_code }}</div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <span class="text-secondary">Status Rilis:</span>
                                        <div class="fw-bold text-success">{{ $document->status }}</div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <span class="text-secondary">Proyek Terkait:</span>
                                        <div class="fw-semibold text-dark">{{ $document->project->title ?? 'Workspace Global' }}</div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <span class="text-secondary">Tanggal Diperbarui:</span>
                                        <div class="text-dark">{{ $document->updated_at ? $document->updated_at->format('d F Y') : '-' }}</div>
                                    </div>
                                </div>
                            </div>

                            @if (trim($cmsBody) !== '')
                                <div class="brd-content-prose cms-document-body" id="cmsArticleBody">
                                    {!! $cmsBody !!}
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                                        <i class="fa-regular fa-file-lines fs-4 text-muted"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1">Konten CMS Belum Diisi</h6>
                                    <p class="text-muted fs-7 mb-3">Gunakan tab <strong>Editor Konten CMS</strong> untuk menulis isi dokumen (atau pilih template), atau gunakan panel <strong>Lampiran &amp; Upload Berkas</strong> di sebelah kanan.</p>
                                    @if ($canEditDoc)
                                        <button type="button" class="btn btn-primary btn-sm px-4 rounded-3 fw-semibold" onclick="document.getElementById('tabEditCmsBtn')?.click()">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Mulai Tulis Konten CMS
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- TAB 2: Full-Width TinyMCE CMS Editor -->
                        @if ($canEditDoc)
                            <div class="tab-pane fade cms-no-print" id="paneEditCms" role="tabpanel">
                                <form id="studioCmsForm" action="{{ route('workspace.documentation.documents.update-content', $document->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 bg-light border mb-3">
                                        <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 520px;">
                                            <span class="fs-8 fw-bold text-dark text-nowrap">
                                                <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Template {{ $docTypeUpper }}:
                                            </span>
                                            <select id="studioTemplateSelect" class="form-select form-select-sm fs-8">
                                                <option value="">Memuat template...</option>
                                            </select>
                                            <button type="button" id="btnApplyStudioTemplate" class="btn btn-sm btn-outline-primary fs-8 fw-semibold text-nowrap">
                                                Terapkan
                                            </button>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold rounded-3">
                                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Konten CMS
                                        </button>
                                    </div>

                                    <div class="mb-3">
                                        <textarea id="studioTinyMceEditor" class="form-control">{{ $cmsBody }}</textarea>
                                        <input type="hidden" name="content_body" id="studioContentBodyInput" value="{{ $cmsBody }}">
                                    </div>

                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label fs-8 fw-semibold">Versi Dokumen</label>
                                            <input type="text" name="latest_version" class="form-control form-control-sm font-monospace" value="{{ $document->latest_version }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-8 fw-semibold">Catatan Perubahan / Changelog</label>
                                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Ringkasan pembaruan konten CMS...">
                                        </div>
                                        <div class="col-md-3 text-end">
                                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold rounded-3">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Konten
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Sidebar: TOC + Separate File Upload + Version History -->
        <div class="col-12 col-lg-3 d-flex flex-column gap-4 cms-no-print">
            <div class="card shadow-sm border rounded-4 bg-white p-4 d-none" id="cmsTocCard">
                <h6 class="fw-bold text-dark mb-2.5">
                    <i class="fa-solid fa-list-ul text-primary me-1.5"></i> Daftar Isi Halaman
                </h6>
                <nav id="cmsTocNav" class="d-flex flex-column gap-0.5"></nav>
            </div>

            <div class="card shadow-sm border rounded-4 bg-white p-4">
                <h6 class="fw-bold text-dark mb-3">
                    <i class="fa-solid fa-paperclip text-primary me-1.5"></i> Lampiran &amp; Upload Berkas
                </h6>
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="fw-semibold text-dark fs-7 text-break">{{ $filePath ? $filename : 'Belum ada berkas terlampir' }}</div>
                    <div class="fs-8 text-muted font-monospace mt-1">
                        Ukuran: {{ $sizeLabel }} &bull; Status: {{ $document->status }}
                    </div>
                </div>

                @if ($canEditDoc)
                    <form id="studioUploadFileForm" action="{{ route('workspace.documentation.documents.update-content', $document->id) }}" method="POST" enctype="multipart/form-data" class="mb-3 pb-3 border-bottom">
                        @csrf
                        @method('PUT')
                        <label class="form-label fs-8 fw-semibold mb-1">{{ $filePath ? 'Ganti Berkas Lampiran' : 'Upload Berkas Lampiran' }}</label>
                        <input type="file" name="document_file" class="form-control form-control-sm fs-8 mb-2" required>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload Berkas
                        </button>
                    </form>
                @endif

                <a href="{{ route('workspace.documentation.tracking-version', ['doc' => $document->doc_code]) }}" class="btn btn-light border btn-sm w-100 rounded-3 fw-semibold">
                    <i class="fa-solid fa-timeline text-primary me-1"></i> Lihat di Track Versioning
                </a>
            </div>

            <div class="card shadow-sm border rounded-4 bg-white p-4">
                <h6 class="fw-bold text-dark mb-3">
                    <i class="fa-solid fa-code-branch text-primary me-1.5"></i> Riwayat Versi ({{ $document->versions->count() }})
                </h6>
                <div class="d-flex flex-column gap-2.5">
                    @forelse ($document->versions as $ver)
                        <div class="p-2.5 rounded-3 border bg-light-subtle">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fs-8">{{ $ver->version }}</span>
                                <span class="fs-9 text-muted">{{ $ver->released_at ? $ver->released_at->format('d M Y') : '-' }}</span>
                            </div>
                            <div class="fs-8 text-dark">{{ $ver->changelog ?: 'Pembaruan dokumen.' }}</div>
                            <div class="fs-9 text-muted mt-0.5">Oleh {{ $ver->releaser->name ?? 'System' }}</div>
                        </div>
                    @empty
                        <div class="text-muted fs-8">Belum ada riwayat versi.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@include('workspace.documentation.partials.asset_modal_file', [
    'projects' => collect(),
    'defaultCategory' => $docTypeLower,
])
@endsection

@push('scripts')
@if ($canEditDoc)
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="no-referrer"></script>
@endif
<script>
$(document).ready(function () {
    // 1. Auto-generate Table of Contents
    const $article = $('#cmsArticleBody');
    const $tocCard = $('#cmsTocCard');
    const $tocNav = $('#cmsTocNav');
    if ($article.length && $tocNav.length) {
        const headings = $article.find('h1, h2, h3, h4');
        headings.each(function (idx) {
            const $h = $(this);
            const text = $h.text().trim();
            if (!text) return;

            const id = 'cms-sec-' + (idx + 1);
            $h.attr('id', id);

            const tag = this.tagName.toLowerCase();
            const levelClass = tag === 'h2' ? 'toc-level-2' : ((tag === 'h3' || tag === 'h4') ? 'toc-level-3' : '');
            $tocNav.append(`<a href="#${id}" class="cms-toc-link ${levelClass}">${text}</a>`);
        });

        if ($tocNav.children().length > 0) {
            $tocCard.removeClass('d-none');
        }
    }

    @if ($canEditDoc)
    // 2. TinyMCE Full-Width Studio Editor + Template Loader
    const docType = @json($docTypeLower);
    const templatesUrl = @json(route('workspace.documentation.templates'));
    let studioTemplates = [];
    let studioEditorReady = false;

    function initStudioTinyMce() {
        if (studioEditorReady || typeof tinymce === 'undefined' || !document.getElementById('studioTinyMceEditor')) {
            return;
        }
        studioEditorReady = true;

        tinymce.init({
            selector: '#studioTinyMceEditor',
            height: 520,
            menubar: false,
            branding: false,
            promotion: false,
            plugins: 'lists link image table code fullscreen preview wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | table blockquote link image | code fullscreen',
            valid_elements: '*[*]',
            extended_valid_elements: '*[*]',
            content_css: [
                'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
                "{{ asset('assets/css/editor-template.css') }}"
            ],
            content_style: 'body { font-family: "Plus Jakarta Sans", system-ui, sans-serif; font-size: 14px; padding: 18px; color: #1e293b; }',
            setup: function (editor) {
                editor.on('change keyup', function () {
                    $('#studioContentBodyInput').val(editor.getContent());
                });
            }
        });
    }

    function loadStudioTemplates() {
        const $sel = $('#studioTemplateSelect');
        if (!$sel.length) return;
        $.get(templatesUrl, { doc_type: docType }, function (res) {
            studioTemplates = Array.isArray(res?.data) ? res.data : [];
            let html = '<option value="">-- Pilih Template ' + docType.toUpperCase() + ' --</option>';
            studioTemplates.forEach(function (tpl, idx) {
                const defTag = tpl.is_default ? ' (Default)' : '';
                html += `<option value="${idx}">${tpl.template_code ? tpl.template_code + ' — ' : ''}${tpl.title}${defTag}</option>`;
            });
            $sel.html(html);
        }).fail(function () {
            $sel.html('<option value="">-- Template tidak tersedia --</option>');
        });
    }

    $('#tabEditCmsBtn').on('shown.bs.tab', function () {
        initStudioTinyMce();
        if (!studioTemplates.length) {
            loadStudioTemplates();
        }
    });

    function applyStudioTemplate() {
        const idx = $('#studioTemplateSelect').val();
        if (idx === '' || !studioTemplates[Number(idx)]) return;
        const tpl = studioTemplates[Number(idx)];
        const ed = typeof tinymce !== 'undefined' ? tinymce.get('studioTinyMceEditor') : null;
        if (!ed) return;

        if (ed.getContent({ format: 'text' }).trim() !== '' && !confirm('Ganti isi editor saat ini dengan "' + tpl.title + '"?')) {
            return;
        }
        ed.setContent(tpl.content_body || '');
        $('#studioContentBodyInput').val(ed.getContent());
    }

    $('#studioTemplateSelect').on('change', applyStudioTemplate);
    $('#btnApplyStudioTemplate').on('click', function () {
        if ($('#studioTemplateSelect').val() === '') {
            if (window.showAppToast) window.showAppToast('warning', 'Pilih template terlebih dahulu.');
            return;
        }
        applyStudioTemplate();
    });

    // 3. Submit CMS Content & Separate File Upload via AJAX
    $('#studioCmsForm').on('submit', function (e) {
        e.preventDefault();
        const ed = typeof tinymce !== 'undefined' ? tinymce.get('studioTinyMceEditor') : null;
        if (ed) {
            $('#studioContentBodyInput').val(ed.getContent());
        }

        const formEl = this;
        const $btn = $(formEl).find('button[type="submit"]').first();
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: new FormData(formEl),
            processData: false,
            contentType: false,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                if (window.showAppToast) window.showAppToast('success', res.message || 'Konten CMS berhasil disimpan.');
                setTimeout(function () { window.location.reload(); }, 600);
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal menyimpan konten CMS.';
                if (window.showAppToast) window.showAppToast('danger', msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    $('#studioUploadFileForm').on('submit', function (e) {
        e.preventDefault();
        const formEl = this;
        const $btn = $(formEl).find('button[type="submit"]').first();
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengunggah...');

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: new FormData(formEl),
            processData: false,
            contentType: false,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                if (window.showAppToast) window.showAppToast('success', res.message || 'Berkas lampiran berhasil diunggah.');
                setTimeout(function () { window.location.reload(); }, 600);
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal mengunggah berkas.';
                if (window.showAppToast) window.showAppToast('danger', msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });
    @endif
});
</script>
@endpush
