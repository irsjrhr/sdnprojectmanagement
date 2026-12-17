/**
 * ==============================================================================
 * SDN PROJECT MANAGEMENT - GENERIC JQUERY AJAX API CLIENT
 * Location: /public/assets/js/api-client.js
 * ==============================================================================
 * Standar tunggal untuk seluruh request AJAX (GET, POST, PUT, PATCH, DELETE,
 * dan loadHtml partial) dengan fitur:
 * - Toggle console debug terpusat via window.APP_API_CONFIG.debug
 * - Masking otomatis field sensitif pada console log
 * - Otomatisasi header X-CSRF-TOKEN
 * - Loading overlay untuk container & spinner untuk tombol submit
 * - Ekstraksi pesan error Laravel (422/401/403/419/429/500) + Bootstrap Toast
 */

window.APP_API_CONFIG = Object.assign({
    debug: true // Set false untuk mematikan seluruh log request AJAX di console
}, window.APP_API_CONFIG || {});

(function ($) {
    'use strict';

    const SENSITIVE_KEYS = ['password', 'password_confirmation', 'current_password', '_token', 'token'];

    function maskSensitive(input) {
        if (input === null || input === undefined) {
            return input;
        }
        if (typeof input === 'string') {
            return input;
        }
        if (Array.isArray(input)) {
            return input.map(maskSensitive);
        }
        if (typeof input === 'object') {
            const cloned = {};
            Object.keys(input).forEach(function (key) {
                if (SENSITIVE_KEYS.includes(key.toLowerCase())) {
                    cloned[key] = '***REDACTED***';
                } else {
                    cloned[key] = maskSensitive(input[key]);
                }
            });
            return cloned;
        }
        return input;
    }

    function logToConsole(meta) {
        if (!window.APP_API_CONFIG || !window.APP_API_CONFIG.debug) {
            return;
        }

        const badge = meta.ok ? 'OK' : 'ERR';
        const label = `[AppApi][${badge}] ${meta.method} ${meta.url} (${meta.status}) - ${meta.durationMs}ms`;

        if (console.groupCollapsed) {
            console.groupCollapsed(label);
            console.log('Payload  :', maskSensitive(meta.payload));
            console.log('Response :', meta.response);
            console.groupEnd();
        } else {
            console.log(label, { payload: maskSensitive(meta.payload), response: meta.response });
        }
    }

    function extractErrorMessage(xhr, fallback) {
        let jsonBody = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (!jsonBody && xhr && xhr.responseText) {
            try {
                const parsed = JSON.parse(xhr.responseText);
                if (parsed && typeof parsed === 'object') {
                    jsonBody = parsed;
                }
            } catch (e) { }
        }

        if (jsonBody) {
            if (jsonBody.errors) {
                const firstKey = Object.keys(jsonBody.errors)[0];
                if (firstKey && jsonBody.errors[firstKey].length) {
                    return jsonBody.errors[firstKey][0];
                }
            }
            if (jsonBody.message) {
                return jsonBody.message;
            }
        }
        if (xhr && xhr.status === 419) {
            return 'Sesi CSRF telah berakhir. Silakan muat ulang halaman.';
        }
        if (xhr && xhr.status === 403) {
            const rawText = (xhr.responseText || '').trim();
            if (rawText && !rawText.startsWith('<') && !rawText.startsWith('{') && (rawText.includes('[Autorisasi Aplikasi]') || rawText.includes('[Autorisasi Project]'))) {
                return rawText;
            }
            return 'Anda tidak memiliki hak akses untuk tindakan ini.';
        }
        return fallback || 'Terjadi kesalahan saat memproses permintaan.';
    }

    function showContainerLoading($container) {
        if (!$container || !$container.length) {
            return;
        }
        $container.addClass('position-relative');
        if (!$container.find('.async-loading-overlay').length) {
            $container.append(
                '<div class="async-loading-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded-4" style="background: rgba(255,255,255,0.7); backdrop-filter: blur(1px); z-index: 10;">' +
                '<div class="bg-white border shadow-sm rounded-3 px-3 py-2 d-flex align-items-center gap-2 fs-7 fw-semibold text-primary">' +
                '<span class="spinner-border spinner-border-sm" role="status"></span>' +
                '<span>Memuat data...</span>' +
                '</div>' +
                '</div>'
            );
        }
    }

    function hideContainerLoading($container) {
        if ($container && $container.length) {
            $container.find('.async-loading-overlay').remove();
        }
    }

    const AppApi = {
        /**
         * Generic AJAX request wrapper
         * @param {Object} options - { url, method, data, dataType, container, button, loadingText, showToast, successToast, errorMessage, onSuccess, onError }
         */
        request: function (options) {
            const opts = Object.assign({
                method: 'GET',
                data: {},
                dataType: 'json',
                container: null,
                button: null,
                loadingText: null,
                showToast: true,
                successToast: false,
                errorMessage: null,
                onSuccess: null,
                onError: null
            }, options || {});

            const method = String(opts.method || 'GET').toUpperCase();
            const startedAt = performance.now();
            const $container = opts.container ? $(opts.container) : null;
            const $button = opts.button ? $(opts.button) : null;
            let originalBtnHtml = null;

            if ($container && $container.length) {
                showContainerLoading($container);
            }

            if ($button && $button.length) {
                originalBtnHtml = $button.html();
                const spinnerHtml = opts.loadingText
                    ? `<span class="spinner-border spinner-border-sm me-1" role="status"></span> ${opts.loadingText}`
                    : '<span class="spinner-border spinner-border-sm" role="status"></span>';
                $button.prop('disabled', true).html(spinnerHtml);
            }

            const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';
            const headers = Object.assign({
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }, opts.dataType === 'json' ? { 'Accept': 'application/json' } : {});

            return $.ajax({
                url: opts.url,
                method: method,
                data: opts.data,
                dataType: opts.dataType,
                headers: headers
            }).done(function (response, _textStatus, xhr) {
                const durationMs = Math.round(performance.now() - startedAt);
                logToConsole({
                    ok: true,
                    method: method,
                    url: opts.url,
                    status: xhr ? xhr.status : 200,
                    durationMs: durationMs,
                    payload: opts.data,
                    response: opts.dataType === 'html' ? '[HTML Partial]' : response
                });

                if (opts.dataType === 'html' && $container && $container.length) {
                    $container.html(response);
                } else {
                    hideContainerLoading($container);
                }

                if (opts.successToast && typeof window.showAppToast === 'function') {
                    const msg = (response && response.message) ? response.message : 'Operasi berhasil.';
                    window.showAppToast(msg, 'success');
                }

                if (typeof opts.onSuccess === 'function') {
                    opts.onSuccess(response, xhr);
                }
            }).fail(function (xhr) {
                const durationMs = Math.round(performance.now() - startedAt);
                const msg = extractErrorMessage(xhr, opts.errorMessage);

                logToConsole({
                    ok: false,
                    method: method,
                    url: opts.url,
                    status: xhr ? xhr.status : 500,
                    durationMs: durationMs,
                    payload: opts.data,
                    response: xhr && xhr.responseJSON ? xhr.responseJSON : (xhr ? xhr.statusText : 'Error')
                });

                hideContainerLoading($container);

                if (opts.dataType === 'html' && $container && $container.length) {
                    $container.html(`<div class="alert alert-danger fs-7 rounded-3">${msg}</div>`);
                }

                if (opts.showToast && typeof window.showAppToast === 'function') {
                    window.showAppToast(msg, 'error');
                }

                if (typeof opts.onError === 'function') {
                    opts.onError(xhr, msg);
                }
            }).always(function () {
                if ($button && $button.length && originalBtnHtml !== null) {
                    $button.prop('disabled', false).html(originalBtnHtml);
                }
            });
        },

        get: function (url, data = {}, options = {}) {
            return this.request(Object.assign({}, options, { url: url, method: 'GET', data: data }));
        },

        post: function (url, data = {}, options = {}) {
            return this.request(Object.assign({ successToast: true }, options, { url: url, method: 'POST', data: data }));
        },

        put: function (url, data = {}, options = {}) {
            return this.request(Object.assign({ successToast: true }, options, { url: url, method: 'PUT', data: data }));
        },

        patch: function (url, data = {}, options = {}) {
            return this.request(Object.assign({ successToast: true }, options, { url: url, method: 'PATCH', data: data }));
        },

        delete: function (url, data = {}, options = {}) {
            return this.request(Object.assign({ successToast: true }, options, { url: url, method: 'DELETE', data: data }));
        },

        loadHtml: function (url, data = {}, container = '#asyncTableContainer', options = {}) {
            return this.request(Object.assign({
                url: url,
                method: 'GET',
                data: data,
                dataType: 'html',
                container: container,
                showToast: false
            }, options));
        },

        /**
         * Mengikat form Tambah, Edit (modal), dan Hapus (.form-delete-async) agar seluruh operasi CRUD berjalan via AJAX.
         */
        bindCrud: function (config = {}) {
            const self = this;
            const onReload = typeof config.onReload === 'function' ? config.onReload : function () { };

            function hideParentModal($form) {
                const $modal = $form.closest('.modal');
                if ($modal.length && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance($modal[0]).hide();
                }
            }

            if (config.addForm) {
                $(document).on('submit', config.addForm, function (e) {
                    e.preventDefault();
                    const $form = $(this);
                    const $btn = $form.find('button[type="submit"]').first();
                    self.post($form.attr('action'), $form.serialize(), {
                        button: $btn,
                        loadingText: 'Menyimpan...',
                        errorMessage: config.addErrorMessage || 'Gagal menambah data.',
                        onSuccess: function () {
                            hideParentModal($form);
                            $form[0].reset();
                            onReload();
                        }
                    });
                });
            }

            if (config.editForm) {
                $(document).on('submit', config.editForm, function (e) {
                    e.preventDefault();
                    const $form = $(this);
                    const $btn = $form.find('button[type="submit"]').first();
                    self.put($form.attr('action'), $form.serialize(), {
                        button: $btn,
                        loadingText: 'Menyimpan...',
                        errorMessage: config.editErrorMessage || 'Gagal memperbarui data.',
                        onSuccess: function () {
                            hideParentModal($form);
                            onReload();
                        }
                    });
                });
            }

            const deleteSelector = config.deleteForm || '.form-delete-async';
            $(document).on('submit', deleteSelector, function (e) {
                e.preventDefault();
                const $form = $(this);
                const confirmMsg = $form.data('confirm') || 'Yakin ingin menghapus data ini?';
                const $btn = $form.find('button[type="submit"]').first();
                const runDelete = function () {
                    self.delete($form.attr('action'), $form.serialize(), {
                        button: $btn,
                        loadingText: '',
                        errorMessage: config.deleteErrorMessage || 'Gagal menghapus data.',
                        onSuccess: function () {
                            onReload();
                        }
                    });
                };

                if (typeof window.appConfirm === 'function') {
                    window.appConfirm(confirmMsg, { title: 'Konfirmasi Hapus', confirmText: 'Ya, Hapus' }).then(function (ok) {
                        if (ok) runDelete();
                    });
                } else if (window.confirm(confirmMsg)) {
                    runDelete();
                }
            });
        },

        /**
         * Mengikat HTML5 Drag & Drop pada kartu Kanban (.kanban-draggable-card) dan kolom (.kanban-dropzone).
         */
        bindKanbanDragDrop: function (config = {}) {
            const self = this;
            const statusUrlPrefix = config.statusUrlPrefix || '';
            const errorMessage = config.errorMessage || 'Gagal memindahkan kartu Kanban.';
            const onReload = typeof config.onReload === 'function' ? config.onReload : function () { };

            let draggedId = null;
            let sourceStatus = null;

            $(document).on('dragstart', '.kanban-draggable-card', function (e) {
                draggedId = $(this).data('id');
                sourceStatus = $(this).data('status');
                $(this).addClass('opacity-50');
                if (e.originalEvent && e.originalEvent.dataTransfer) {
                    e.originalEvent.dataTransfer.effectAllowed = 'move';
                    e.originalEvent.dataTransfer.setData('text/plain', String(draggedId));
                }
            });

            $(document).on('dragend', '.kanban-draggable-card', function () {
                $(this).removeClass('opacity-50');
                $('.kanban-dropzone').removeClass('bg-primary-subtle border border-2 border-primary rounded-3');
            });

            $(document).on('dragover dragenter', '.kanban-dropzone', function (e) {
                e.preventDefault();
                if (e.originalEvent && e.originalEvent.dataTransfer) {
                    e.originalEvent.dataTransfer.dropEffect = 'move';
                }
                $(this).addClass('bg-primary-subtle border border-2 border-primary rounded-3');
            });

            $(document).on('dragleave', '.kanban-dropzone', function (e) {
                if (e.target === this) {
                    $(this).removeClass('bg-primary-subtle border border-2 border-primary rounded-3');
                }
            });

            $(document).on('drop', '.kanban-dropzone', function (e) {
                e.preventDefault();
                $(this).removeClass('bg-primary-subtle border border-2 border-primary rounded-3');

                const targetStatus = $(this).data('status');
                if (!draggedId || !targetStatus || targetStatus === sourceStatus) {
                    return;
                }

                const idToMove = draggedId;
                const $card = $(`.kanban-draggable-card[data-id="${idToMove}"]`).first();
                if ($card.length) {
                    $card.detach().appendTo($(this));
                }
                draggedId = null;
                sourceStatus = null;

                self.patch(statusUrlPrefix + '/' + idToMove + '/status', {
                    status: targetStatus
                }, {
                    container: config.container || '#asyncTableContainer',
                    errorMessage: errorMessage,
                    onSuccess: function () {
                        onReload();
                    },
                    onError: function () {
                        onReload();
                    }
                });
            });
        }
    };

    window.AppApi = AppApi;

})(typeof jQuery !== 'undefined' ? jQuery : window.$);
