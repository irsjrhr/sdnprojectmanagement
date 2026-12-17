<script>
(function () {
    if (window.__teamUserPickerBound) return;
    window.__teamUserPickerBound = true;

    const searchUsersUrl = @json(route('workspace.teams.search-users'));
    let debounceTimer = null;

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function resetPicker(wrap, clearInput) {
        if (!wrap) return;
        const input = wrap.querySelector('.team-user-picker-input');
        const idInput = wrap.querySelector('.team-user-picker-id');
        const selectedCard = wrap.querySelector('.team-user-selected-card');
        const clearBtn = wrap.querySelector('.team-user-picker-clear');

        if (clearInput && input) input.value = '';
        if (idInput) idInput.value = '';
        if (selectedCard) selectedCard.classList.add('d-none');
        if (clearBtn) clearBtn.classList.add('d-none');
    }

    function renderUserBox(wrap, users) {
        const box = wrap.querySelector('.team-user-picker-box');
        if (!box) return;

        if (!Array.isArray(users) || !users.length) {
            box.innerHTML = `
                <div class="list-group-item text-center text-muted fs-8 py-3">
                    <i class="fa-regular fa-circle-xmark me-1"></i> User tidak ditemukan di sistem.
                </div>
            `;
            box.classList.remove('d-none');
            return;
        }

        box.innerHTML = users.map(function (u) {
            const initial = (u.name || 'U').trim().charAt(0).toUpperCase();
            const subParts = [];
            if (u.username) subParts.push('@' + u.username);
            if (u.email) subParts.push(u.email);
            const subText = subParts.join(' • ');
            const disabledClass = u.already_member ? 'disabled bg-light opacity-75' : '';
            const badgeHtml = u.already_member
                ? '<span class="badge bg-secondary-subtle text-secondary border fs-9 flex-shrink-0">Sudah di proyek</span>'
                : '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-9 flex-shrink-0">Pilih</span>';

            return `
                <button type="button"
                    class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2 px-3 team-user-picker-option ${disabledClass}"
                    data-id="${u.id}"
                    data-name="${escapeHtml(u.name)}"
                    data-username="${escapeHtml(u.username)}"
                    data-email="${escapeHtml(u.email)}"
                    ${u.already_member ? 'disabled' : ''}>
                    <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0 fs-8" style="width: 32px; height: 32px;">
                            ${escapeHtml(initial)}
                        </div>
                        <div class="text-start overflow-hidden">
                            <div class="fw-bold text-dark fs-8 text-truncate">${escapeHtml(u.name)}</div>
                            <div class="fs-9 text-muted text-truncate">${escapeHtml(subText || '-')}</div>
                        </div>
                    </div>
                    ${badgeHtml}
                </button>
            `;
        }).join('');

        box.classList.remove('d-none');
    }

    function fetchUsersForWrap(wrap, query) {
        const box = wrap.querySelector('.team-user-picker-box');
        if (!box) return;

        box.innerHTML = `
            <div class="list-group-item text-center text-muted fs-8 py-2.5">
                <span class="spinner-border spinner-border-sm text-primary me-1"></span> Mencari user...
            </div>
        `;
        box.classList.remove('d-none');

        const form = wrap.closest('form');
        const projectId = form?.querySelector('[name="project_id"]')?.value || '';
        const params = new URLSearchParams({ q: query, project_id: projectId });

        fetch(`${searchUsersUrl}?${params.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (res) {
                renderUserBox(wrap, res?.data || []);
            })
            .catch(function () {
                box.innerHTML = '<div class="list-group-item text-danger fs-8 py-2.5">Gagal mencari user.</div>';
                box.classList.remove('d-none');
            });
    }

    document.addEventListener('input', function (e) {
        const input = e.target.closest('.team-user-picker-input');
        if (!input) return;

        const wrap = input.closest('.team-user-picker-wrap');
        if (!wrap) return;

        const q = (input.value || '').trim();
        resetPicker(wrap, false);

        const clearBtn = wrap.querySelector('.team-user-picker-clear');
        const box = wrap.querySelector('.team-user-picker-box');

        if (q === '') {
            if (clearBtn) clearBtn.classList.add('d-none');
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchUsersForWrap(wrap, '');
            }, 150);
            return;
        }

        if (clearBtn) clearBtn.classList.remove('d-none');
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            fetchUsersForWrap(wrap, q);
        }, 200);
    });

    document.addEventListener('focusin', function (e) {
        const input = e.target.closest('.team-user-picker-input');
        if (!input) return;

        const wrap = input.closest('.team-user-picker-wrap');
        if (!wrap) return;

        const idVal = wrap.querySelector('.team-user-picker-id')?.value || '';
        if (idVal !== '') return;

        const q = (input.value || '').trim();
        fetchUsersForWrap(wrap, q);
    });

    document.addEventListener('click', function (e) {
        const opt = e.target.closest('.team-user-picker-option');
        if (opt) {
            if (opt.disabled) return;
            const wrap = opt.closest('.team-user-picker-wrap');
            if (!wrap) return;

            const id = opt.dataset.id || '';
            const name = opt.dataset.name || '';
            const username = opt.dataset.username || '';
            const email = opt.dataset.email || '';

            const identifier = email || username || name;
            const meta = [username ? '@' + username : '', email].filter(Boolean).join(' • ');

            const input = wrap.querySelector('.team-user-picker-input');
            const idInput = wrap.querySelector('.team-user-picker-id');
            const avatarEl = wrap.querySelector('.team-user-selected-avatar');
            const nameEl = wrap.querySelector('.team-user-selected-name');
            const metaEl = wrap.querySelector('.team-user-selected-meta');
            const selectedCard = wrap.querySelector('.team-user-selected-card');
            const clearBtn = wrap.querySelector('.team-user-picker-clear');
            const box = wrap.querySelector('.team-user-picker-box');

            if (input) input.value = identifier;
            if (idInput) idInput.value = id;
            if (avatarEl) avatarEl.textContent = String(name || 'U').trim().charAt(0).toUpperCase();
            if (nameEl) nameEl.textContent = name;
            if (metaEl) metaEl.textContent = meta || identifier;
            if (selectedCard) selectedCard.classList.remove('d-none');
            if (clearBtn) clearBtn.classList.remove('d-none');
            if (box) box.classList.add('d-none');
            return;
        }

        const clearBtn = e.target.closest('.team-user-picker-clear');
        if (clearBtn) {
            const wrap = clearBtn.closest('.team-user-picker-wrap');
            if (!wrap) return;
            resetPicker(wrap, true);
            const box = wrap.querySelector('.team-user-picker-box');
            if (box) {
                box.classList.add('d-none');
                box.innerHTML = '';
            }
            wrap.querySelector('.team-user-picker-input')?.focus();
            return;
        }

        if (!e.target.closest('.team-user-picker-wrap')) {
            document.querySelectorAll('.team-user-picker-box').forEach(function (b) {
                b.classList.add('d-none');
            });
        }
    });

    document.addEventListener('hidden.bs.modal', function (e) {
        const modal = e.target;
        if (!modal || !modal.querySelectorAll) return;
        modal.querySelectorAll('.team-user-picker-wrap').forEach(function (wrap) {
            resetPicker(wrap, true);
            const box = wrap.querySelector('.team-user-picker-box');
            if (box) {
                box.classList.add('d-none');
                box.innerHTML = '';
            }
        });
    });
})();
</script>
