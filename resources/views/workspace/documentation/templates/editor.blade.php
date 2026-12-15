@extends('layouts.app')

@php
    $pageTitle = 'Editor Template ' . $template->template_code . ' - Syncboard';
    $currentPage = 'document-templates';
    $currentModule = 'workspace';
    $typeUpper = strtoupper((string) $template->doc_type);
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/editor-template.css') }}">
<style>
    .tox-tinymce-aux { z-index: 1080 !important; }
    .tpl-preview-box .brd-table-document table,
    .tpl-preview-box .fsd-table-document table { font-size: 0.85rem; }
</style>
@endpush

@section('content')
<div class="view-wrapper flex-grow-1 p-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <a href="{{ route('workspace.documentation.document-templates') }}" class="btn btn-light border rounded-3 px-3 py-2 fs-7 fw-semibold">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Document Templates
        </a>
        <div class="d-flex align-items-center gap-2">
            <button type="button"
                class="btn btn-sm btn-light border rounded-3 px-3 py-1.5 fs-8 fw-semibold btn-open-doc-comments"
                data-target-type="template"
                data-target-id="{{ $template->id }}"
                data-title="{{ $template->template_code }} — {{ $template->title }}">
                <i class="fa-regular fa-comments text-primary me-1"></i> Komentar
                <span class="badge bg-primary ms-1 doc-comment-count" data-comment-target="template:{{ $template->id }}">{{ (int) ($template->comments_count ?? 0) }}</span>
            </button>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8">{{ $typeUpper }}</span>
            <span class="badge bg-light text-dark border font-monospace fs-8">{{ $template->template_code }}</span>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h1 class="h5 fw-bold mb-0 text-dark">{{ $template->title }}</h1>
                <span class="fs-8 text-muted">{{ $template->description ?: 'Editor layout HTML untuk template dokumen ' . $typeUpper }}</span>
            </div>
            <ul class="nav nav-pills gap-1 fs-8 fw-semibold" id="tplStudioTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active px-3 py-1.5" id="btnEditorTplTab" data-bs-toggle="pill" data-bs-target="#paneTplEditor" type="button" role="tab" aria-controls="paneTplEditor" aria-selected="true">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Editor TinyMCE
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link px-3 py-1.5" id="btnPreviewTplTab" data-bs-toggle="pill" data-bs-target="#paneTplPreview" type="button" role="tab" aria-controls="paneTplPreview" aria-selected="false">
                        <i class="fa-regular fa-eye me-1"></i> Live Preview
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="paneTplEditor" role="tabpanel">
                    <form id="tplContentForm" action="{{ route('workspace.documentation.document-templates.update-content', $template->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <textarea id="tplTinyMceEditor" class="form-control">{{ $template->content_body }}</textarea>
                            <input type="hidden" name="content_body" id="tplContentBodyInput" value="{{ $template->content_body }}">
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold rounded-3">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Konten Template
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="paneTplPreview" role="tabpanel">
                    <div class="p-4 border rounded-3 bg-white tpl-preview-box" id="tplLivePreviewContainer">
                        {!! $template->content_body !!}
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
    function initTemplateTinyMce() {
        if (typeof tinymce === 'undefined' || !document.getElementById('tplTinyMceEditor')) return;
        if (tinymce.get('tplTinyMceEditor')) return;

        tinymce.init({
            selector: '#tplTinyMceEditor',
            height: 560,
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
                    $('#tplContentBodyInput').val(editor.getContent());
                });
            }
        });
    }

    if (typeof tinymce !== 'undefined') {
        initTemplateTinyMce();
    } else {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js';
        s.onload = initTemplateTinyMce;
        document.head.appendChild(s);
    }

    $(document).on('click', '#btnEditorTplTab, #btnPreviewTplTab', function (e) {
        e.preventDefault();
        if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(this).show();
        }
        if (this.id === 'btnPreviewTplTab') {
            const ed = typeof tinymce !== 'undefined' ? tinymce.get('tplTinyMceEditor') : null;
            if (ed) {
                $('#tplLivePreviewContainer').html(ed.getContent());
            } else {
                $('#tplLivePreviewContainer').html($('#tplTinyMceEditor').val() || '');
            }
        }
    });

    $('#tplContentForm').on('submit', function (e) {
        e.preventDefault();
        const ed = typeof tinymce !== 'undefined' ? tinymce.get('tplTinyMceEditor') : null;
        if (ed) {
            $('#tplContentBodyInput').val(ed.getContent());
        } else {
            $('#tplContentBodyInput').val($('#tplTinyMceEditor').val() || '');
        }

        const formEl = this;
        const $btn = $(formEl).find('button[type="submit"]').first();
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
                if (window.showAppToast) window.showAppToast(res.message || 'Konten template berhasil disimpan.', 'success');
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal menyimpan konten template.';
                if (window.showAppToast) window.showAppToast(msg, 'danger');
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });
});
</script>
@endpush
