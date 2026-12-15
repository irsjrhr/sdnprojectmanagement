@extends('layouts.app')

@php
    $typeUpper = strtoupper((string) $docType);
    $sourceUpper = strtoupper((string) $docSource);
    $pageTitle = 'CMS Editor ' . $code . ' - Syncboard';
    $currentModule = 'workspace';
    $currentPage = $docSource === 'templates'
        ? 'document-templates'
        : match ($docType) {
            'blueprint' => 'blueprints',
            'brd', 'fsd', 'prd', 'erd' => $docType,
            default => 'documentation',
        };
    $hideSidebar = !empty($isEmbed);
    $hideNavbar = !empty($isEmbed);
    $includeTracker = false;
    $commentTargetType = $docSource === 'templates' ? 'template' : 'document';
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/editor-template.css') }}">
<style>
    .tox-tinymce-aux { z-index: 1080 !important; }
    .tox.tox-tinymce {
        border-radius: 0.75rem !important;
        border-color: #cbd5e1 !important;
        overflow: hidden;
    }

    .cms-preview-box {
        color: #1e293b;
        font-size: 0.96rem;
        line-height: 1.8;
        overflow-x: auto;
    }
    .cms-preview-box h1 {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        margin-top: 1.5rem;
        margin-bottom: 0.75rem;
        padding-bottom: 0.4rem;
        border-bottom: 2px solid #e2e8f0;
    }
    .cms-preview-box h1:first-child,
    .cms-preview-box h2:first-child { margin-top: 0; }
    .cms-preview-box h2 {
        font-size: 1.2rem;
        font-weight: 700;
        color: #1e293b;
        margin-top: 1.4rem;
        margin-bottom: 0.6rem;
    }
    .cms-preview-box h3 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #334155;
        margin-top: 1.15rem;
        margin-bottom: 0.5rem;
    }
    .cms-preview-box table { font-size: 0.86rem; }
    .cms-preview-box .brd-table-document table,
    .cms-preview-box .fsd-table-document table { font-size: 0.85rem; }

    @if (!empty($isEmbed))
    body.bg-main { background: #ffffff !important; }
    .main-content { margin-left: 0 !important; padding-top: 0 !important; width: 100% !important; min-width: 0 !important; }
    @endif
</style>
@endpush

@section('content')
<div class="{{ !empty($isEmbed) ? 'p-1' : 'view-wrapper flex-grow-1 p-4' }}" style="min-width: 0; max-width: 100%; overflow-x: hidden;">
    @if (empty($isEmbed))
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <a href="{{ $backUrl }}" class="btn btn-light border rounded-3 px-3 py-2 fs-7 fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> {{ $backLabel }}
            </a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button"
                    class="btn btn-sm btn-light border rounded-3 px-3 py-1.5 fs-8 fw-semibold btn-open-doc-comments"
                    data-target-type="{{ $commentTargetType }}"
                    data-target-id="{{ $id }}"
                    data-title="{{ $code }} — {{ $title }}">
                    <i class="fa-regular fa-comments text-primary me-1"></i> Komentar
                </button>
                <span class="badge bg-secondary-subtle text-secondary border fs-8 px-2.5 py-1.5">{{ $sourceUpper }}</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 px-2.5 py-1.5">{{ $typeUpper }}</span>
                <span class="badge bg-light text-dark border font-monospace fs-8 px-2.5 py-1.5">{{ $code }}</span>
            </div>
        </div>
    @endif

    <div class="card {{ !empty($isEmbed) ? 'border-0' : 'border shadow-sm rounded-4' }} bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom {{ !empty($isEmbed) ? 'px-2 py-2.5' : 'px-4 py-3' }} d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div style="min-width: 0;">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="h6 fw-bold mb-0 text-dark">{{ $title }}</h1>
                    @if (!empty($isEmbed))
                        <span class="badge bg-light text-dark border font-monospace fs-9">{{ $code }}</span>
                    @endif
                </div>
                <span class="fs-8 text-muted d-block mt-0.5">{{ $subtitle }}</span>
            </div>
            <ul class="nav nav-pills gap-1 fs-8 fw-semibold flex-shrink-0" id="unifiedCmsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active px-3 py-1.5 rounded-3" id="btnCmsEditorTab" data-bs-toggle="pill" data-bs-target="#paneCmsEditor" type="button" role="tab" aria-controls="paneCmsEditor" aria-selected="true">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Editor TinyMCE
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link px-3 py-1.5 rounded-3" id="btnCmsPreviewTab" data-bs-toggle="pill" data-bs-target="#paneCmsPreview" type="button" role="tab" aria-controls="paneCmsPreview" aria-selected="false">
                        <i class="fa-regular fa-eye me-1"></i> Live Preview
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body {{ !empty($isEmbed) ? 'px-2 py-3' : 'p-4' }}">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="paneCmsEditor" role="tabpanel">
                    <form id="unifiedCmsForm" action="{{ route('workspace.cms.update-content', ['doc_source' => $docSource, 'doc_type' => $docType]) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="id" value="{{ $id }}">

                        @if (!empty($supportsTemplates))
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 bg-light rounded-3 border">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fs-8 fw-bold text-secondary text-nowrap">
                                        <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Template {{ $typeUpper }}:
                                    </span>
                                    <select id="cmsTemplateSelect" class="form-select form-select-sm fs-8 w-auto" style="min-width: 240px; max-width: 360px;">
                                        <option value="">-- Muat dari Template {{ $typeUpper }} --</option>
                                    </select>
                                    <button type="button" id="btnApplyCmsTemplate" class="btn btn-sm btn-outline-primary fs-8 fw-semibold text-nowrap">
                                        <i class="fa-solid fa-file-import me-1"></i> Terapkan Template
                                    </button>
                                </div>
                                <span class="fs-9 text-muted">Menulis dengan TinyMCE</span>
                            </div>
                        @endif

                        <div class="mb-3">
                            <textarea id="unifiedTinyMceEditor" class="form-control">{{ $contentBody }}</textarea>
                            <input type="hidden" name="content_body" id="unifiedContentBodyInput" value="{{ $contentBody }}">
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fs-8 text-muted" id="cmsSaveStatusHint"></span>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold rounded-3" id="btnSaveUnifiedCms">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Konten CMS
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="paneCmsPreview" role="tabpanel">
                    <div class="p-4 border rounded-3 bg-white cms-preview-box" id="cmsLivePreviewContainer">
                        {!! $contentBody !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="no-referrer"></script>
<script>
$(document).ready(function () {
    const isEmbed = @json(!empty($isEmbed));
    const docSource = @json($docSource);
    const docType = @json($docType);
    const docId = @json($id);
    const supportsTemplates = @json(!empty($supportsTemplates));
    const templatesUrl = @json(route('workspace.documentation.templates'));
    let loadedTemplates = [];

    function initUnifiedTinyMce() {
        if (typeof tinymce === 'undefined' || !document.getElementById('unifiedTinyMceEditor')) return;
        if (tinymce.get('unifiedTinyMceEditor')) return;

        tinymce.init({
            selector: '#unifiedTinyMceEditor',
            height: isEmbed ? 500 : 580,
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
                    $('#unifiedContentBodyInput').val(editor.getContent());
                });
            }
        });
    }

    initUnifiedTinyMce();

    if (supportsTemplates) {
        $.get(templatesUrl, { doc_type: docType }, function (res) {
            loadedTemplates = Array.isArray(res?.data) ? res.data : [];
            const $select = $('#cmsTemplateSelect');
            loadedTemplates.forEach(function (tpl, idx) {
                $select.append($('<option>').val(idx).text(tpl.title + (tpl.is_default ? ' (Default)' : '')));
            });
        });

        $('#btnApplyCmsTemplate').on('click', function () {
            const idx = $('#cmsTemplateSelect').val();
            if (idx === '' || !loadedTemplates[Number(idx)]) return;

            const tpl = loadedTemplates[Number(idx)];
            const ed = typeof tinymce !== 'undefined' ? tinymce.get('unifiedTinyMceEditor') : null;
            if (!ed) return;

            if (ed.getContent({ format: 'text' }).trim() !== '' && !confirm('Ganti isi editor saat ini dengan template "' + tpl.title + '"?')) {
                return;
            }

            ed.setContent(tpl.content_body || '');
            $('#unifiedContentBodyInput').val(ed.getContent());
        });
    }

    $('#btnCmsPreviewTab').on('shown.bs.tab', function () {
        const ed = typeof tinymce !== 'undefined' ? tinymce.get('unifiedTinyMceEditor') : null;
        if (ed) {
            const html = ed.getContent();
            $('#unifiedContentBodyInput').val(html);
            $('#cmsLivePreviewContainer').html(html);
        }
    });

    $('#unifiedCmsForm').on('submit', function (e) {
        e.preventDefault();
        const ed = typeof tinymce !== 'undefined' ? tinymce.get('unifiedTinyMceEditor') : null;
        const latestHtml = ed ? ed.getContent() : ($('#unifiedContentBodyInput').val() || '');
        if (ed) {
            $('#unifiedContentBodyInput').val(latestHtml);
        }

        const formEl = this;
        const $btn = $('#btnSaveUnifiedCms');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: $(formEl).attr('action'),
            method: 'POST',
            data: $(formEl).serialize(),
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                const msg = res.message || 'Konten CMS berhasil disimpan.';
                if (window.showAppToast) window.showAppToast(msg, 'success');
                $('#cmsSaveStatusHint').text('Tersimpan • ' + (res.data?.updated_at || 'Baru saja'));
                $('#cmsLivePreviewContainer').html(latestHtml);

                if (isEmbed && window.parent && window.parent !== window) {
                    window.parent.postMessage({
                        type: 'workspace-cms-saved',
                        docSource: docSource,
                        docType: docType,
                        id: docId,
                        contentBody: latestHtml,
                        message: msg,
                        updatedAt: res.data?.updated_at || null
                    }, window.location.origin);
                }
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal menyimpan konten CMS.';
                if (window.showAppToast) window.showAppToast(msg, 'danger');
                else alert(msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });
});
</script>
@endpush
