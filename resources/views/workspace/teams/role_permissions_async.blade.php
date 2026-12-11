@if (!empty($dbError))
    <div class="alert alert-warning border-0 rounded-4 shadow-sm fs-8 mb-0 d-flex align-items-center gap-2 p-3">
        <i class="fa-solid fa-triangle-exclamation fs-5"></i>
        <span>{{ $dbError }}</span>
    </div>
@elseif ($roles->isEmpty())
    <div class="text-center py-5 border rounded-4 bg-light-subtle">
        <div class="rounded-circle bg-white border d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">
            <i class="fa-solid fa-shield-halved text-muted"></i>
        </div>
        <div class="fw-semibold text-dark fs-7">Belum ada Project Role aktif yang ditemukan</div>
    </div>
@else
    @php
        $useModules = isset($permissionModules) && $permissionModules->isNotEmpty();
        $totalAllPerms = $useModules
            ? $permissionModules->sum(fn ($m) => $m->permissions->count())
            : $permissionGroups->flatten()->count();
    @endphp

    <!-- DOM-Based Live Search & Checkbox Filter Toolbar -->
    <div class="p-3 bg-light-subtle border rounded-4 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text"
                           id="searchProjectRolePermDom"
                           class="form-control border-start-0 border-end-0 fs-8"
                           placeholder="Cari role, modul, atau permission...">
                    <button type="button" id="btnClearRolePermDomSearch" class="btn btn-white bg-white border border-start-0 text-muted d-none" title="Bersihkan Pencarian">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <!-- Checkbox Dropdown: Filter by Role -->
            <div class="col-6 col-lg-2">
                <div class="dropdown">
                    <button class="btn btn-white bg-white border btn-sm w-100 d-flex align-items-center justify-content-between fs-8 rounded-3"
                            type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate"><i class="fa-solid fa-user-tag text-primary me-1"></i> Role</span>
                        <span class="badge bg-primary-subtle text-primary fs-9 ms-1" id="badgeDomRoleFilter">Semua</span>
                    </button>
                    <div class="dropdown-menu p-2 shadow-sm border rounded-4" style="min-width: 240px; max-height: 280px; overflow-y: auto;">
                        <div class="d-flex align-items-center justify-content-between px-2 pb-1 mb-1 border-bottom">
                            <span class="fs-9 fw-bold text-uppercase text-muted">Filter Project Role</span>
                            <button type="button" class="btn btn-link btn-sm p-0 fs-9 text-decoration-none" id="btnClearDomRoleChk">Reset</button>
                        </div>
                        @foreach ($roles as $rOpt)
                            <label class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-1.5 px-2 fs-8" style="cursor: pointer;">
                                <input class="form-check-input mt-0 chk-dom-filter-role" type="checkbox" value="{{ $rOpt->id }}">
                                <span class="text-truncate">{{ $rOpt->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Checkbox Dropdown: Filter by Permission -->
            <div class="col-6 col-lg-3">
                <div class="dropdown">
                    <button class="btn btn-white bg-white border btn-sm w-100 d-flex align-items-center justify-content-between fs-8 rounded-3"
                            type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate"><i class="fa-solid fa-key text-success me-1"></i> Permission</span>
                        <span class="badge bg-success-subtle text-success fs-9 ms-1" id="badgeDomPermFilter">Semua</span>
                    </button>
                    <div class="dropdown-menu p-2 shadow-sm border rounded-4" style="min-width: 280px; max-height: 320px; overflow-y: auto;">
                        <div class="d-flex align-items-center justify-content-between px-2 pb-1 mb-1 border-bottom">
                            <span class="fs-9 fw-bold text-uppercase text-muted">Filter Permission</span>
                            <button type="button" class="btn btn-link btn-sm p-0 fs-9 text-decoration-none" id="btnClearDomPermChk">Reset</button>
                        </div>
                        @if ($useModules)
                            @foreach ($permissionModules as $mOpt)
                                <div class="px-2 pt-2 pb-1 fs-9 fw-bold text-uppercase text-muted">{{ $mOpt->name }}</div>
                                @foreach ($mOpt->permissions as $pOpt)
                                    <label class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-1 px-2 fs-8" style="cursor: pointer;">
                                        <input class="form-check-input mt-0 chk-dom-filter-perm" type="checkbox" value="{{ $pOpt->slug }}">
                                        <span class="text-truncate">{{ $pOpt->name }}</span>
                                    </label>
                                @endforeach
                            @endforeach
                        @else
                            @foreach ($permissionGroups as $gName => $gPerms)
                                <div class="px-2 pt-2 pb-1 fs-9 fw-bold text-uppercase text-muted">{{ $gName }}</div>
                                @foreach ($gPerms as $pOpt)
                                    <label class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-1 px-2 fs-8" style="cursor: pointer;">
                                        <input class="form-check-input mt-0 chk-dom-filter-perm" type="checkbox" value="{{ $pOpt->slug }}">
                                        <span class="text-truncate">{{ $pOpt->name }}</span>
                                    </label>
                                @endforeach
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-2 d-flex align-items-center justify-content-lg-end gap-2">
                <button type="button" id="btnResetRolePermDomFilters" class="btn btn-light border btn-sm fs-8 px-2.5" title="Reset Filter DOM">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </button>
                <span class="fs-8 text-muted text-nowrap">
                    <strong id="rolePermDomVisibleCount" class="text-dark">{{ $roles->count() }}</strong>/{{ $roles->count() }}
                </span>
            </div>
        </div>
    </div>

    <div id="rolePermDomEmptyState" class="text-center py-5 border rounded-4 bg-light-subtle d-none">
        <i class="fa-solid fa-filter-circle-xmark fs-3 text-muted mb-2"></i>
        <div class="fw-semibold text-dark fs-7">Tidak ada role, modul, atau permission yang cocok</div>
        <div class="fs-8 text-muted">Coba kata kunci lain atau bersihkan kotak pencarian.</div>
    </div>

    <div class="d-flex flex-column gap-4" id="rolePermDomList">
        @foreach ($roles as $role)
            @php
                $assignedIds = $role->permissions->pluck('id')->all();
                $assignedCount = count($assignedIds);
            @endphp
            <form action="{{ route('workspace.teams.role-permissions.sync') }}" method="POST"
                  class="card border rounded-4 shadow-sm bg-white overflow-hidden form-sync-project-role-perm"
                  data-role-id="{{ $role->id }}"
                  data-role-search="{{ strtolower($role->name . ' ' . $role->code . ' ' . ($role->description ?? '')) }}">
                @csrf
                <input type="hidden" name="project_role_id" value="{{ $role->id }}">

                <!-- Card Header -->
                <div class="card-header bg-light-subtle border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge {{ $role->badge_class ?: 'bg-primary-subtle text-primary' }} px-2.5 py-1 fs-8 fw-bold rounded-pill">
                                    {{ $role->name }}
                                </span>
                                <span class="badge bg-white text-muted border font-monospace fs-9">{{ $role->code }}</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle fs-9">
                                    {{ $assignedCount }} / {{ $totalAllPerms }} Izin Aktif
                                </span>
                            </div>
                            @if ($role->description)
                                <p class="fs-8 text-muted mb-0 mt-1">{{ $role->description }}</p>
                            @endif
                        </div>
                    </div>

                    @if (auth()->user()?->can('workspace.kanban-project.role-permission.manage') || auth()->user()?->can('workspace.teams.manage'))
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button"
                                class="btn btn-light border btn-sm rounded-3 fs-8 px-2.5"
                                onclick="this.closest('form').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true)">
                            <i class="fa-solid fa-check-double text-success me-1"></i> Pilih Semua
                        </button>
                        <button type="button"
                                class="btn btn-light border btn-sm rounded-3 fs-8 px-2.5"
                                onclick="this.closest('form').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false)">
                            <i class="fa-regular fa-square text-muted me-1"></i> Kosongkan
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 fs-8 px-3 fw-semibold shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Izin
                        </button>
                    </div>
                    @endif
                </div>

                <!-- Card Body: Permission Modules Grid -->
                <div class="card-body p-4">
                    <div class="row g-3">
                        @if (isset($permissionModules) && $permissionModules->isNotEmpty())
                            @foreach ($permissionModules as $mod)
                                @php $perms = $mod->permissions; @endphp
                                <div class="col-12 col-md-6 col-xl-4 project-module-col"
                                     data-module-search="{{ strtolower($mod->name . ' ' . $mod->slug) }}">
                                    <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                                        <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                                            <span class="fs-8 fw-bold text-uppercase text-dark d-flex align-items-center gap-2">
                                                <i class="{{ $mod->icon ?: 'fa-solid fa-shield-halved text-secondary' }}"></i>
                                                {{ $mod->name }}
                                            </span>
                                            <span class="badge bg-white text-muted border fs-9">{{ $perms->count() }}</span>
                                        </div>

                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($perms as $perm)
                                                @php $chkId = 'prp_' . $role->id . '_' . $perm->id; @endphp
                                                <label class="d-flex align-items-start gap-2.5 p-2 rounded-3 bg-white border mb-0 project-perm-item"
                                                       for="{{ $chkId }}"
                                                       style="cursor: pointer;"
                                                       data-perm-slug="{{ $perm->slug }}"
                                                       data-perm-search="{{ strtolower($perm->name . ' ' . $perm->slug . ' ' . $mod->name . ' ' . $mod->slug) }}"
                                                       title="{{ $perm->description }}">
                                                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox"
                                                           name="permission_ids[]"
                                                           value="{{ $perm->id }}"
                                                           id="{{ $chkId }}"
                                                           {{ in_array($perm->id, $assignedIds, true) ? 'checked' : '' }}>
                                                    <span class="flex-grow-1 min-w-0">
                                                        <span class="d-block fw-semibold text-dark fs-8 lh-sm">{{ $perm->name }}</span>
                                                        <span class="d-inline-block fs-9 font-monospace text-muted mt-0.5">{{ $perm->slug }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            @foreach ($permissionGroups as $groupName => $perms)
                                @php
                                    $groupIcon = match (strtolower((string) $groupName)) {
                                        'project' => 'fa-folder-open text-primary',
                                        'task' => 'fa-list-check text-success',
                                        'documentation' => 'fa-file-lines text-info',
                                        'whiteboard' => 'fa-chalkboard text-warning',
                                        'teams' => 'fa-users text-indigo',
                                        default => 'fa-shield-halved text-secondary',
                                    };
                                @endphp
                                <div class="col-12 col-md-6 col-xl-4 project-module-col"
                                     data-module-search="{{ strtolower((string) $groupName) }}">
                                    <div class="border rounded-4 p-3 h-100 bg-light-subtle">
                                        <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                                            <span class="fs-8 fw-bold text-uppercase text-dark d-flex align-items-center gap-2">
                                                <i class="fa-solid {{ $groupIcon }}"></i>
                                                {{ $groupName }}
                                            </span>
                                            <span class="badge bg-white text-muted border fs-9">{{ $perms->count() }}</span>
                                        </div>

                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($perms as $perm)
                                                @php $chkId = 'prp_' . $role->id . '_' . $perm->id; @endphp
                                                <label class="d-flex align-items-start gap-2.5 p-2 rounded-3 bg-white border mb-0 project-perm-item"
                                                       for="{{ $chkId }}"
                                                       style="cursor: pointer;"
                                                       data-perm-slug="{{ $perm->slug }}"
                                                       data-perm-search="{{ strtolower($perm->name . ' ' . $perm->slug . ' ' . $groupName) }}"
                                                       title="{{ $perm->description }}">
                                                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox"
                                                           name="permission_ids[]"
                                                           value="{{ $perm->id }}"
                                                           id="{{ $chkId }}"
                                                           {{ in_array($perm->id, $assignedIds, true) ? 'checked' : '' }}>
                                                    <span class="flex-grow-1 min-w-0">
                                                        <span class="d-block fw-semibold text-dark fs-8 lh-sm">{{ $perm->name }}</span>
                                                        <span class="d-inline-block fs-9 font-monospace text-muted mt-0.5">{{ $perm->slug }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </form>
        @endforeach
    </div>

    <script>
    (function () {
        const input = document.getElementById('searchProjectRolePermDom');
        const roleChks = document.querySelectorAll('.chk-dom-filter-role');
        const permChks = document.querySelectorAll('.chk-dom-filter-perm');
        const badgeRole = document.getElementById('badgeDomRoleFilter');
        const badgePerm = document.getElementById('badgeDomPermFilter');
        const clearRoleChkBtn = document.getElementById('btnClearDomRoleChk');
        const clearPermChkBtn = document.getElementById('btnClearDomPermChk');
        const clearBtn = document.getElementById('btnClearRolePermDomSearch');
        const resetBtn = document.getElementById('btnResetRolePermDomFilters');
        const countEl = document.getElementById('rolePermDomVisibleCount');
        const emptyEl = document.getElementById('rolePermDomEmptyState');
        const listEl = document.getElementById('rolePermDomList');
        if (!listEl) return;

        function filterRolePermDom() {
            const q = ((input && input.value) || '').trim().toLowerCase();
            const selectedRoleIds = Array.from(roleChks).filter(c => c.checked).map(c => c.value);
            const selectedPermSlugs = Array.from(permChks).filter(c => c.checked).map(c => c.value);

            if (clearBtn) clearBtn.classList.toggle('d-none', q === '');
            if (badgeRole) badgeRole.textContent = selectedRoleIds.length > 0 ? selectedRoleIds.length + ' dipilih' : 'Semua';
            if (badgePerm) badgePerm.textContent = selectedPermSlugs.length > 0 ? selectedPermSlugs.length + ' dipilih' : 'Semua';

            let visibleRoles = 0;
            const roleCards = listEl.querySelectorAll('.form-sync-project-role-perm');

            roleCards.forEach(function (card) {
                const roleId = card.getAttribute('data-role-id') || '';
                if (selectedRoleIds.length > 0 && !selectedRoleIds.includes(roleId)) {
                    card.classList.add('d-none');
                    return;
                }

                const roleText = card.getAttribute('data-role-search') || '';
                const roleMatchesQuery = q === '' || roleText.includes(q);
                const moduleCols = card.querySelectorAll('.project-module-col');
                let visibleModulesInCard = 0;

                moduleCols.forEach(function (col) {
                    const modText = col.getAttribute('data-module-search') || '';
                    const modMatchesQuery = roleMatchesQuery || modText.includes(q);
                    const permItems = col.querySelectorAll('.project-perm-item');
                    let visiblePermsInMod = 0;

                    permItems.forEach(function (item) {
                        const permSlug = item.getAttribute('data-perm-slug') || '';
                        const permText = item.getAttribute('data-perm-search') || '';
                        const matchesPermChk = selectedPermSlugs.length === 0 || selectedPermSlugs.includes(permSlug);
                        const matchesText = modMatchesQuery || permText.includes(q);
                        const showItem = matchesPermChk && matchesText;
                        item.classList.toggle('d-none', !showItem);
                        if (showItem) visiblePermsInMod++;
                    });

                    const showCol = visiblePermsInMod > 0;
                    col.classList.toggle('d-none', !showCol);
                    if (showCol) visibleModulesInCard++;
                });

                const showCard = (selectedPermSlugs.length === 0 && roleMatchesQuery) || visibleModulesInCard > 0;
                card.classList.toggle('d-none', !showCard);
                if (showCard) visibleRoles++;
            });

            if (countEl) countEl.textContent = visibleRoles;
            if (emptyEl) emptyEl.classList.toggle('d-none', visibleRoles > 0);
        }

        if (input) input.addEventListener('input', filterRolePermDom);
        roleChks.forEach(c => c.addEventListener('change', filterRolePermDom));
        permChks.forEach(c => c.addEventListener('change', filterRolePermDom));

        if (clearRoleChkBtn) {
            clearRoleChkBtn.addEventListener('click', function () {
                roleChks.forEach(c => { c.checked = false; });
                filterRolePermDom();
            });
        }

        if (clearPermChkBtn) {
            clearPermChkBtn.addEventListener('click', function () {
                permChks.forEach(c => { c.checked = false; });
                filterRolePermDom();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (input) {
                    input.value = '';
                    input.focus();
                }
                filterRolePermDom();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (input) input.value = '';
                roleChks.forEach(c => { c.checked = false; });
                permChks.forEach(c => { c.checked = false; });
                filterRolePermDom();
            });
        }
    })();
    </script>
@endif
