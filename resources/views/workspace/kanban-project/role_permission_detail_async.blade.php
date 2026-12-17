@if (!empty($dbError))
    <div class="alert alert-warning border-0 rounded-4 shadow-sm fs-8 mb-0 d-flex align-items-center gap-2 p-3">
        <i class="fa-solid fa-triangle-exclamation fs-5"></i>
        <span>{{ $dbError }}</span>
    </div>
@elseif (empty($selectedRole))
    <div class="alert alert-danger border-0 rounded-4 fs-8 mb-0">
        Project Role tidak ditemukan.
        <button type="button" class="btn btn-sm btn-light border ms-2 btn-back-to-role-cards">Kembali ke Daftar Role</button>
    </div>
@else
    @php
        $assignedIds = $selectedRole->permissions->pluck('id')->all();
        $assignedCount = count($assignedIds);
        $totalAllPerms = $permissionGroups->flatten()->count();
        $canManageProjectPerms = auth()->user()?->can('workspace.kanban-project.role-permission.manage')
            || auth()->user()?->can('workspace.teams.manage');
    @endphp

    <form action="{{ route('workspace.teams.role-permissions.sync') }}" method="POST"
          class="form-sync-project-role-perm"
          id="singleProjectRolePermForm"
          data-role-id="{{ $selectedRole->id }}">
        @csrf
        <input type="hidden" name="project_role_id" value="{{ $selectedRole->id }}">

        {{-- Top Drill-Down Action Bar --}}
        <div class="p-3 bg-light-subtle border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <button type="button" class="btn btn-sm btn-light border rounded-3 fw-semibold fs-8 px-3 btn-back-to-role-cards">
                    <i class="fa-solid fa-arrow-left me-1"></i> Daftar Role
                </button>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $selectedRole->badge_class ?: 'bg-primary-subtle text-primary' }} px-3 py-1.5 fs-8 fw-bold rounded-pill">
                        {{ $selectedRole->name }}
                    </span>
                    <span class="badge bg-white text-dark border font-monospace fs-8" id="singleRoleAssignedCounter">
                        {{ $assignedCount }}/{{ $totalAllPerms }} aktif
                    </span>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: 230px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass fs-9"></i></span>
                    <input type="text" id="searchSingleRoleModulesDom" class="form-control border-start-0 fs-8" placeholder="Cari modul / permission...">
                </div>
                @if ($canManageProjectPerms)
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fs-8" id="btnSelectAllSingleRolePerms">
                        <i class="fa-solid fa-check-double me-1"></i> Pilih Semua
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fs-8" id="btnClearAllSingleRolePerms">
                        Kosongkan
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold fs-8">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Permission Role
                    </button>
                @endif
            </div>
        </div>

        {{-- Module Cards Grid --}}
        <div class="row g-4" id="singleRoleModuleCardsGrid">
            @foreach ($permissionGroups as $groupName => $groupPerms)
                @php
                    $groupKey = \Illuminate\Support\Str::slug($groupName);
                @endphp
                <div class="col-lg-4 col-md-6 col-12 single-role-module-col" data-module-name="{{ strtolower($groupName) }}">
                    <div class="card border rounded-4 shadow-xs bg-white d-flex flex-column h-100 overflow-hidden">
                        <div class="card-header bg-primary text-white py-3 px-4 d-flex align-items-center justify-content-between gap-2 flex-shrink-0" style="min-height: 60px;">
                            <span class="fw-bold fs-7" style="word-break: break-word;">{{ $groupName }}</span>
                            @if ($canManageProjectPerms)
                                <div class="form-check form-switch mb-0 flex-shrink-0">
                                    <input class="form-check-input single-role-module-toggle"
                                           type="checkbox"
                                           role="switch"
                                           data-module-key="{{ $groupKey }}"
                                           title="Pilih semua {{ $groupName }}">
                                </div>
                            @endif
                        </div>

                        <div class="px-3 py-2 bg-light border-bottom flex-shrink-0">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted fs-9"></i></span>
                                <input type="text" class="form-control border-start-0 fs-8 single-role-card-perm-search" placeholder="Cari di modul ini...">
                            </div>
                        </div>

                        <div class="card-body p-3" style="height: 260px; overflow-y: auto; overflow-x: hidden;">
                            @foreach ($groupPerms as $perm)
                                @php
                                    $isChecked = in_array($perm->id, $assignedIds, true);
                                @endphp
                                <div class="form-check form-switch d-flex justify-content-between align-items-center gap-2 ps-0 py-2 border-bottom border-light single-role-perm-row"
                                     data-perm-search="{{ strtolower(($perm->slug ?? '') . ' ' . ($perm->name ?? '')) }}">
                                    <label class="form-check-label fs-8 text-dark text-break" style="min-width: 0; cursor: pointer;" for="sr_perm_{{ $perm->id }}">
                                        <span class="fw-semibold d-block">{{ $perm->name }}</span>
                                        <span class="fs-9 text-muted font-monospace">{{ $perm->slug }}</span>
                                    </label>
                                    <input class="form-check-input single-role-perm-chk ms-2 flex-shrink-0"
                                           type="checkbox"
                                           role="switch"
                                           name="permission_ids[]"
                                           value="{{ $perm->id }}"
                                           id="sr_perm_{{ $perm->id }}"
                                           data-module-key="{{ $groupKey }}"
                                           {{ $isChecked ? 'checked' : '' }}
                                           {{ $canManageProjectPerms ? '' : 'disabled' }}>
                                </div>
                            @endforeach
                            <div class="text-center text-muted fs-8 py-4 d-none single-role-card-empty">
                                Permission tidak ditemukan.
                            </div>
                        </div>

                        @if ($canManageProjectPerms)
                            <div class="card-footer bg-white border-top p-3 flex-shrink-0">
                                <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3 fw-semibold fs-8">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> Update Permission
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </form>
@endif
