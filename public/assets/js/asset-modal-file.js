/* Adapted from ASSET MODAL FILE/file.js for Syncboard Documentation & Universal Preview */
(function (window, $) {
    'use strict';

    const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp'];
    const VIDEO_EXTS = ['mp4', 'avi', 'mkv', 'mov', 'flv', 'webm'];
    const TEXT_EXTS = ['txt', 'md', 'sql', 'json', 'csv', 'xml', 'log', 'yaml', 'yml', 'html', 'css', 'js', 'php'];
    const PDF_EXTS = ['pdf'];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getFileVisualMeta(filename, docType) {
        const parts = String(filename || '').toLowerCase().split('.');
        const ext = parts.length > 1 ? parts.pop() : 'file';

        if (PDF_EXTS.includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-pdf', bg: 'bg-danger-subtle text-danger', badge: 'bg-danger' };
        }
        if (IMAGE_EXTS.includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-image', bg: 'bg-info-subtle text-info', badge: 'bg-info text-dark' };
        }
        if (VIDEO_EXTS.includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-video', bg: 'bg-warning-subtle text-warning', badge: 'bg-warning text-dark' };
        }
        if (['xls', 'xlsx', 'csv'].includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-excel', bg: 'bg-success-subtle text-success', badge: 'bg-success' };
        }
        if (['doc', 'docx'].includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-word', bg: 'bg-primary-subtle text-primary', badge: 'bg-primary' };
        }
        if (['ppt', 'pptx'].includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-powerpoint', bg: 'bg-warning-subtle text-warning', badge: 'bg-warning text-dark' };
        }
        if (['sql', 'json', 'xml', 'md', 'txt', 'log'].includes(ext)) {
            return { ext, icon: 'fa-solid fa-file-code', bg: 'bg-dark-subtle text-dark', badge: 'bg-dark' };
        }
        if (String(docType || '').toLowerCase() === 'erd') {
            return { ext, icon: 'fa-solid fa-diagram-project', bg: 'bg-warning-subtle text-warning', badge: 'bg-warning text-dark' };
        }
        if (String(docType || '').toLowerCase() === 'blueprint') {
            return { ext, icon: 'fa-solid fa-cubes-stacked', bg: 'bg-danger-subtle text-danger', badge: 'bg-danger' };
        }

        return { ext, icon: 'fa-solid fa-file-lines', bg: 'bg-primary-subtle text-primary', badge: 'bg-secondary' };
    }

    function toggleModalLoader(show, caption) {
        const $loader = $('#modal_select_file .load_ajax_data');
        if (!$loader.length) return;
        $loader.find('.text_caption').text(caption || 'Memuat dokumen...');
        if (show) {
            $loader.addClass('is-visible');
        } else {
            $loader.removeClass('is-visible');
        }
    }

    function createColFileCard(doc) {
        const visual = getFileVisualMeta(doc.filename, doc.doc_type);
        const typeUpper = String(doc.doc_type || 'DOC').toUpperCase();
        const encodedDoc = encodeURIComponent(JSON.stringify(doc));

        return `
            <div class="col-12 col-sm-6 col-md-4 col_file" data-doc="${encodedDoc}">
                <div class="card p-3 position-relative text-center">
                    <input type="radio" name="selected_asset_file" value="${escapeHtml(doc.id)}">
                    <div class="d-flex justify-content-end mb-1">
                        <span class="badge bg-light text-dark border fs-9 font-monospace">${escapeHtml(typeUpper)}</span>
                    </div>
                    <div class="col_file_icon_wrap ${visual.bg}">
                        <i class="${visual.icon}"></i>
                    </div>
                    <div class="fw-bold text-dark fs-7 text-truncate px-1" title="${escapeHtml(doc.title)}">
                        ${escapeHtml(doc.title)}
                    </div>
                    <div class="text-muted fs-8 font-monospace text-truncate mb-2" title="${escapeHtml(doc.filename)}">
                        ${escapeHtml(doc.filename)}
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-1.5 flex-wrap mt-auto pt-1">
                        <span class="badge ${visual.badge} fs-9 text-uppercase">${escapeHtml(visual.ext)}</span>
                        <span class="badge bg-light text-muted border fs-9">${escapeHtml(doc.latest_version || 'v1.0.0')}</span>
                        <span class="badge bg-light text-muted border fs-9">${escapeHtml(doc.size_label || '-')}</span>
                    </div>
                </div>
            </div>
        `;
    }

    function loadAssetModalFiles() {
        const $modal = $('#modal_select_file');
        if (!$modal.length) return;

        const endpoint = $modal.data('endpoint');
        const $row = $modal.find('.row_col_file');
        const $empty = $modal.find('.file_empty');
        if (!endpoint) return;

        $empty.addClass('d-none');
        $row.empty();
        toggleModalLoader(true, 'Mengambil daftar dokumen...');

        $.ajax({
            url: endpoint,
            type: 'GET',
            data: {
                doc_type: $('#assetModalFilterCategory').val() || '',
                project_id: $('#assetModalFilterProject').val() || '',
                search: $('#assetModalSearchInput').val() || ''
            },
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                toggleModalLoader(false);
                const items = Array.isArray(res?.data) ? res.data : [];
                $('#assetModalCountLabel').text(items.length + ' dokumen ditemukan');

                if (!items.length) {
                    $empty.removeClass('d-none');
                    return;
                }

                const html = items.map(createColFileCard).join('');
                $row.html(html);
            },
            error: function (xhr) {
                toggleModalLoader(false);
                const msg = xhr.responseJSON?.message || 'Gagal memuat daftar dokumen.';
                $row.html('<div class="col-12"><div class="alert alert-danger fs-7 mb-0">' + escapeHtml(msg) + '</div></div>');
            }
        });
    }

    function openDocumentPreview(doc) {
        const modalEl = document.getElementById('modal_preview_document');
        if (!modalEl || !doc) return;

        const title = doc.title || 'Preview Dokumen';
        const code = doc.doc_code || '-';
        const category = String(doc.doc_type || doc.category || 'DOC').toUpperCase();
        const version = doc.latest_version || doc.version || 'v1.0.0';
        const filename = doc.filename || '-';
        const size = doc.size_label || doc.size || '-';
        const uploader = doc.project_title || doc.uploader || 'Workspace';
        const notes = doc.notes || 'Tidak ada catatan tambahan.';
        const previewUrl = doc.preview_url || '';
        const downloadUrl = doc.download_url || '';
        const visual = getFileVisualMeta(filename, category);
        const ext = (doc.ext || visual.ext || '').toLowerCase();

        $('#previewModalDocTitle').text(title);
        $('#previewModalDocSubtitle').text(code + ' • ' + uploader);
        $('#previewModalDocFilename').text(filename);
        $('#previewModalDocCategory').text(category);
        $('#previewModalDocVersion').text(version);
        $('#previewModalDocSize').text(size);
        $('#previewModalDocNotes').text(notes);

        const $downloadBtn = $('#previewModalDownloadBtn');
        if (downloadUrl) {
            $downloadBtn.attr('href', downloadUrl).removeClass('d-none');
        } else {
            $downloadBtn.addClass('d-none');
        }

        const $openTabBtn = $('#previewModalOpenTabBtn');
        if (previewUrl) {
            $openTabBtn.attr('href', previewUrl).removeClass('d-none');
        } else {
            $openTabBtn.addClass('d-none');
        }

        const $stage = $('#previewModalDocStage');
        $stage.html('<div class="text-center text-muted py-5"><div class="spinner-border text-primary mb-2"></div><div class="fs-7">Menyiapkan pratinjau...</div></div>');

        if (!previewUrl) {
            $stage.html(`
                <div class="text-center p-4">
                    <div class="col_file_icon_wrap ${visual.bg}"><i class="${visual.icon}"></i></div>
                    <h6 class="fw-bold text-dark mb-1">${escapeHtml(filename)}</h6>
                    <p class="text-muted fs-7 mb-0">Berkas fisik belum diunggah. Gunakan ringkasan metadata di atas atau unduh ringkasan.</p>
                </div>
            `);
        } else if (PDF_EXTS.includes(ext)) {
            $stage.html(`<iframe src="${escapeHtml(previewUrl)}" title="${escapeHtml(title)}"></iframe>`);
        } else if (IMAGE_EXTS.includes(ext)) {
            $stage.html(`<img src="${escapeHtml(previewUrl)}" alt="${escapeHtml(title)}">`);
        } else if (VIDEO_EXTS.includes(ext)) {
            $stage.html(`<video controls preload="metadata"><source src="${escapeHtml(previewUrl)}">Browser tidak mendukung pemutar video.</video>`);
        } else if (TEXT_EXTS.includes(ext)) {
            $.ajax({
                url: previewUrl,
                type: 'GET',
                dataType: 'text',
                success: function (textContent) {
                    $stage.html('<pre><code>' + escapeHtml(textContent) + '</code></pre>');
                },
                error: function () {
                    $stage.html(`<iframe src="${escapeHtml(previewUrl)}" title="${escapeHtml(title)}"></iframe>`);
                }
            });
        } else {
            $stage.html(`
                <div class="text-center p-4">
                    <div class="col_file_icon_wrap ${visual.bg}"><i class="${visual.icon}"></i></div>
                    <h6 class="fw-bold text-dark mb-1">${escapeHtml(filename)}</h6>
                    <p class="text-muted fs-7 mb-3">Format <code>.${escapeHtml(ext)}</code> tidak dapat dirender langsung di browser. Silakan unduh atau buka di tab baru.</p>
                    ${downloadUrl ? `<a href="${escapeHtml(downloadUrl)}" class="btn btn-primary btn-sm px-3 rounded-3"><i class="fa-solid fa-download me-1"></i> Unduh Berkas</a>` : ''}
                </div>
            `);
        }

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    $(document).ready(function () {
        $('#modal_select_file').on('shown.bs.modal', function () {
            const defaultCategory = $(this).data('default-category');
            if (defaultCategory !== undefined && !$(this).data('initialized')) {
                $('#assetModalFilterCategory').val(defaultCategory);
                $(this).data('initialized', true);
            }
            loadAssetModalFiles();
        });

        $(document).on('click', '.btn_refresh_select', function () {
            loadAssetModalFiles();
        });

        $(document).on('change', '#assetModalFilterCategory, #assetModalFilterProject', function () {
            loadAssetModalFiles();
        });

        let searchDebounce = null;
        $(document).on('input', '#assetModalSearchInput', function () {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(loadAssetModalFiles, 260);
        });

        $(document).on('click', '.col_file', function () {
            $('.col_file').removeClass('active').find('input[type="radio"]').prop('checked', false);
            $(this).addClass('active').find('input[type="radio"]').prop('checked', true);
        });

        $(document).on('dblclick', '.col_file', function () {
            try {
                const doc = JSON.parse(decodeURIComponent($(this).attr('data-doc') || ''));
                openDocumentPreview(doc);
            } catch (e) {}
        });

        $(document).on('click', '#modal_select_file .btn_submit_select', function () {
            const $active = $('.col_file.active').first();
            if (!$active.length) {
                if (window.showAppToast) window.showAppToast('warning', 'Pilih salah satu dokumen terlebih dahulu.');
                return;
            }
            try {
                const doc = JSON.parse(decodeURIComponent($active.attr('data-doc') || ''));
                openDocumentPreview(doc);
            } catch (e) {}
        });

        $(document).on('click', '.btn-preview-doc', function () {
            const $btn = $(this);
            openDocumentPreview({
                doc_code: $btn.data('code'),
                title: $btn.data('title'),
                filename: $btn.data('filename'),
                size_label: $btn.data('size'),
                doc_type: $btn.data('category'),
                latest_version: $btn.data('version'),
                project_title: $btn.data('uploader'),
                notes: $btn.data('notes'),
                ext: $btn.data('ext'),
                preview_url: $btn.data('preview-url'),
                download_url: $btn.data('download-url')
            });
        });

        $('#modal_preview_document').on('hidden.bs.modal', function () {
            $('#previewModalDocStage').empty();
        });
    });

    window.AssetModalFile = {
        reload: loadAssetModalFiles,
        preview: openDocumentPreview
    };
})(window, jQuery);
