<script>
(function () {
    if (window.__docCommentsInitialized) return;
    window.__docCommentsInitialized = true;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const asyncUrl = @json(route('workspace.documentation.comments.async'));
    const itemAsyncBaseUrl = @json(url('/workspace/documentation/comments'));
    const storeUrl = @json(route('workspace.documentation.comments.store'));
    const baseApiUrl = @json(url('/workspace/documentation/api-data/comments'));

    const state = {
        targetType: 'document',
        targetId: '',
        versionLabel: '',
        status: 'all',
        title: 'Komentar & Review Diskusi',
    };

    function getOffcanvasEl() {
        return document.getElementById('docCommentsOffcanvas');
    }

    function updateDomCommentBadges(targetType, targetId, totalCount) {
        if (typeof totalCount !== 'number') return;
        const selector = `.doc-comment-count[data-comment-target="${targetType}:${targetId}"]`;
        document.querySelectorAll(selector).forEach((badge) => {
            badge.textContent = String(totalCount);
        });
        const totalSummary = document.getElementById('docCommentsTotalSummary');
        if (totalSummary && state.targetType === targetType && state.targetId === String(targetId)) {
            totalSummary.textContent = String(totalCount);
        }
    }

    async function refreshCommentItem(rootCommentId, triggerBtn = null) {
        const box = document.querySelector(`.doc-comment-root-box[data-comment-id="${rootCommentId}"]`);
        if (!box) {
            return loadComments();
        }

        const btn = triggerBtn || box.querySelector('.btn-refresh-comment-item');
        const icon = btn?.querySelector('i');
        if (icon) icon.classList.add('fa-spin');
        if (btn) btn.disabled = true;

        box.style.position = 'relative';
        let overlay = box.querySelector('.doc-comment-box-loading');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'doc-comment-box-loading position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded-3';
            overlay.style.cssText = 'background: rgba(255, 255, 255, 0.78); backdrop-filter: blur(1px); z-index: 5;';
            overlay.innerHTML = `
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-white border shadow-sm fs-8 text-primary fw-semibold">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Memuat box komentar...</span>
                </div>
            `;
            box.appendChild(overlay);
        }

        try {
            const res = await fetch(`${itemAsyncBaseUrl}/${rootCommentId}/async`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            const html = await res.text();
            box.outerHTML = html;
        } catch (err) {
            overlay?.remove();
            if (icon) icon.classList.remove('fa-spin');
            if (btn) btn.disabled = false;
            if (window.showAppToast) { window.showAppToast('Gagal me-refresh box komentar.', 'error'); } else { alert('Gagal me-refresh box komentar.'); }
        }
    }

    async function loadComments() {
        const container = document.getElementById('docCommentsListContainer');
        if (!container || !state.targetId) return;

        container.innerHTML = `
            <div class="text-center py-4 text-muted fs-8">
                <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                Memuat komentar...
            </div>
        `;

        const params = new URLSearchParams({
            target_type: state.targetType,
            target_id: String(state.targetId),
            status: state.status,
        });

        try {
            const res = await fetch(`${asyncUrl}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const html = await res.text();
            if (!res.ok) {
                container.innerHTML = `<div class="alert alert-danger fs-8 mb-0">Gagal memuat komentar (${res.status}).</div>`;
                return;
            }
            container.innerHTML = html;
        } catch (err) {
            container.innerHTML = `<div class="alert alert-danger fs-8 mb-0">Terjadi kesalahan jaringan saat memuat komentar.</div>`;
        }
    }

    window.openDocComments = function (opts) {
        const offcanvasEl = getOffcanvasEl();
        if (!offcanvasEl || !opts || !opts.targetId) return;

        state.targetType = (opts.targetType || 'document').toLowerCase();
        state.targetId = String(opts.targetId);
        state.versionLabel = opts.versionLabel || '';
        state.title = opts.title || 'Komentar & Review Diskusi';

        document.getElementById('docCommentTargetType').value = state.targetType;
        document.getElementById('docCommentTargetId').value = state.targetId;
        document.getElementById('docCommentVersionLabel').value = state.versionLabel;
        document.getElementById('docCommentsOffcanvasLabel').textContent = state.title;
        document.getElementById('docCommentsTypeBadge').textContent = state.targetType.toUpperCase();

        const verBadge = document.getElementById('docCommentsVersionBadge');
        const verHint = document.getElementById('docCommentVersionHint');
        if (state.versionLabel) {
            verBadge.textContent = state.versionLabel;
            verBadge.classList.remove('d-none');
            verHint.textContent = `Versi aktif: ${state.versionLabel}`;
        } else {
            verBadge.classList.add('d-none');
            verHint.textContent = '';
        }

        const instance = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
        instance.show();
        loadComments();
    };

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.btn-open-doc-comments');
        if (trigger) {
            e.preventDefault();
            window.openDocComments({
                targetType: trigger.dataset.targetType || 'document',
                targetId: trigger.dataset.targetId || '',
                title: trigger.dataset.title || 'Komentar & Review Diskusi',
                versionLabel: trigger.dataset.version || '',
            });
            return;
        }

        const filterBtn = e.target.closest('#docCommentsFilterGroup button[data-status]');
        if (filterBtn) {
            state.status = filterBtn.dataset.status || 'all';
            document.querySelectorAll('#docCommentsFilterGroup button').forEach((btn) => {
                btn.classList.remove('btn-primary', 'active');
                btn.classList.add('btn-outline-secondary');
            });
            filterBtn.classList.remove('btn-outline-secondary');
            filterBtn.classList.add('btn-primary', 'active');
            loadComments();
            return;
        }

        if (e.target.closest('#btnRefreshDocComments')) {
            loadComments();
            return;
        }

        const refreshItemBtn = e.target.closest('.btn-refresh-comment-item');
        if (refreshItemBtn) {
            const commentId = refreshItemBtn.dataset.commentId;
            if (commentId) refreshCommentItem(commentId, refreshItemBtn);
            return;
        }

        const replyBtn = e.target.closest('.btn-toggle-reply-form');
        if (replyBtn) {
            const card = replyBtn.closest('.doc-comment-item');
            const form = card?.querySelector('.doc-comment-reply-form');
            if (form) {
                form.classList.toggle('d-none');
                if (!form.classList.contains('d-none')) {
                    const ta = form.querySelector('textarea[name="body"]');
                    if (ta) {
                        ta.focus();
                        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            }
            return;
        }

        const cancelReplyBtn = e.target.closest('.btn-cancel-reply-comment');
        if (cancelReplyBtn) {
            cancelReplyBtn.closest('.doc-comment-reply-form')?.classList.add('d-none');
            return;
        }

        const editBtn = e.target.closest('.btn-edit-comment');
        if (editBtn) {
            const wrap = editBtn.closest('.doc-comment-item');
            wrap?.querySelector('.doc-comment-body')?.classList.add('d-none');
            const editForm = wrap?.querySelector('.doc-comment-edit-form');
            if (editForm) {
                editForm.classList.remove('d-none');
                editForm.querySelector('textarea[name="body"]')?.focus();
            }
            return;
        }

        const cancelEditBtn = e.target.closest('.btn-cancel-edit-comment');
        if (cancelEditBtn) {
            const wrap = cancelEditBtn.closest('.doc-comment-item');
            wrap?.querySelector('.doc-comment-edit-form')?.classList.add('d-none');
            wrap?.querySelector('.doc-comment-body')?.classList.remove('d-none');
            return;
        }

        const resolveBtn = e.target.closest('.btn-resolve-comment');
        if (resolveBtn) {
            const commentId = resolveBtn.dataset.commentId;
            if (!commentId) return;
            fetch(`${baseApiUrl}/${commentId}/resolve`, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            })
                .then((r) => r.json())
                .then((json) => {
                    if (!json.success) {
                        if (window.showAppToast) { window.showAppToast(json.message || 'Gagal memperbarui status komentar.', 'error'); } else { alert(json.message || 'Gagal memperbarui status komentar.'); }
                        return;
                    }
                    refreshCommentItem(commentId);
                })
                .catch(() => { if (window.showAppToast) { window.showAppToast('Gagal memperbarui status komentar.', 'error'); } else { alert('Gagal memperbarui status komentar.'); } });
            return;
        }

        const deleteBtn = e.target.closest('.btn-delete-comment');
        if (deleteBtn) {
            const commentId = deleteBtn.dataset.commentId;
            const rootId = deleteBtn.dataset.rootId || commentId;
            if (!commentId) return;
            const execDeleteComment = () => {
                fetch(`${baseApiUrl}/${commentId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                })
                    .then((r) => r.json())
                    .then((json) => {
                        if (!json.success) {
                            if (window.showAppToast) { window.showAppToast(json.message || 'Gagal menghapus komentar.', 'error'); } else { alert(json.message || 'Gagal menghapus komentar.'); }
                            return;
                        }
                        updateDomCommentBadges(state.targetType, state.targetId, json.data?.total_count);
                        if (String(commentId) === String(rootId)) {
                            document.querySelector(`.doc-comment-root-box[data-comment-id="${rootId}"]`)?.remove();
                        } else {
                            refreshCommentItem(rootId);
                        }
                        if (window.showAppToast) window.showAppToast('Komentar berhasil dihapus.', 'success');
                    })
                    .catch(() => { if (window.showAppToast) { window.showAppToast('Gagal menghapus komentar.', 'error'); } else { alert('Gagal menghapus komentar.'); } });
            };
            if (typeof window.appConfirm === 'function') {
                window.appConfirm('Hapus komentar ini?', { title: 'Hapus Komentar', confirmText: 'Ya, Hapus' }).then((ok) => {
                    if (ok) execDeleteComment();
                });
            } else if (confirm('Hapus komentar ini?')) {
                execDeleteComment();
            }
        }
    });

    document.addEventListener('submit', function (e) {
        if (e.target.id === 'docCommentNewForm') {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('btnSubmitDocComment');
            const bodyField = document.getElementById('docCommentNewBody');
            if (!bodyField.value.trim()) return;

            btn.disabled = true;
            fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    target_type: state.targetType,
                    target_id: Number(state.targetId),
                    version_label: state.versionLabel,
                    body: bodyField.value.trim(),
                }),
            })
                .then((r) => r.json())
                .then((json) => {
                    if (!json.success) {
                        if (window.showAppToast) { window.showAppToast(json.message || 'Gagal menyimpan komentar.', 'error'); } else { alert(json.message || 'Gagal menyimpan komentar.'); }
                        return;
                    }
                    bodyField.value = '';
                    updateDomCommentBadges(state.targetType, state.targetId, json.data?.total_count);
                    loadComments();
                })
                .catch(() => { if (window.showAppToast) { window.showAppToast('Gagal menyimpan komentar.', 'error'); } else { alert('Gagal menyimpan komentar.'); } })
                .finally(() => { btn.disabled = false; });
            return;
        }

        const replyForm = e.target.closest('.doc-comment-reply-form');
        if (replyForm) {
            e.preventDefault();
            const parentId = Number(replyForm.dataset.parentId);
            const textarea = replyForm.querySelector('textarea[name="body"]');
            const submitBtn = replyForm.querySelector('button[type="submit"]');
            if (!textarea || !textarea.value.trim()) return;

            const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...';
            }

            fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    target_type: state.targetType,
                    target_id: Number(state.targetId),
                    parent_id: parentId,
                    version_label: state.versionLabel,
                    body: textarea.value.trim(),
                }),
            })
                .then((r) => r.json())
                .then((json) => {
                    if (!json.success) {
                        if (window.showAppToast) { window.showAppToast(json.message || 'Gagal mengirim balasan.', 'error'); } else { alert(json.message || 'Gagal mengirim balasan.'); }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = origBtnHtml;
                        }
                        return;
                    }
                    updateDomCommentBadges(state.targetType, state.targetId, json.data?.total_count);
                    refreshCommentItem(parentId);
                })
                .catch(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                    if (window.showAppToast) { window.showAppToast('Gagal mengirim balasan.', 'error'); } else { alert('Gagal mengirim balasan.'); }
                });
            return;
        }

        const editForm = e.target.closest('.doc-comment-edit-form');
        if (editForm) {
            e.preventDefault();
            const commentId = editForm.dataset.commentId;
            const rootId = editForm.dataset.rootId || commentId;
            const textarea = editForm.querySelector('textarea[name="body"]');
            const submitBtn = editForm.querySelector('button[type="submit"]');
            if (!commentId || !textarea || !textarea.value.trim()) return;

            const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
            }

            fetch(`${baseApiUrl}/${commentId}`, {
                method: 'PUT',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    body: textarea.value.trim(),
                }),
            })
                .then((r) => r.json())
                .then((json) => {
                    if (!json.success) {
                        if (window.showAppToast) { window.showAppToast(json.message || 'Gagal memperbarui komentar.', 'error'); } else { alert(json.message || 'Gagal memperbarui komentar.'); }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = origBtnHtml;
                        }
                        return;
                    }
                    refreshCommentItem(rootId);
                })
                .catch(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                    if (window.showAppToast) { window.showAppToast('Gagal memperbarui komentar.', 'error'); } else { alert('Gagal memperbarui komentar.'); }
                });
        }
    });
})();
</script>
