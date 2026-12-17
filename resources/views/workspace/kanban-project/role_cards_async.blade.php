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
        $totalAllPerms = $permissionGroups->flatten()->count();
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 bg-light-subtle border rounded-4">
        <div class="input-group input-group-sm" style="max-width: 340px;">
            <span class="input-group-text bg-white border-end-0 text-muted">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="searchProjectRoleCardDom" class="form-control border-start-0 fs-8" placeholder="Cari Project Role...">
        </div>
        <span class="fs-8 text-muted">
            Klik kartu role untuk mengatur permission modul proyek &bull;
            <strong class="text-dark" id="projectRoleCardsVisibleCount">{{ $roles->count() }}</strong> Role
        </span>
    </div>

    <div class="row g-3" id="projectRoleCardsGrid">
        @foreach ($roles as $role)
            @php
                $assignedCount = $role->permissions->count();
                $pct = $totalAllPerms > 0 ? (int) round(($assignedCount / $totalAllPerms) * 100) : 0;
            @endphp
            <div class="col-xl-4 col-md-6 col-12 project-role-card-col"
                 data-role-search="{{ strtolower($role->name . ' ' . $role->code . ' ' . ($role->description ?? '')) }}">
                <div class="card h-100 border rounded-4 shadow-xs bg-white project-role-card"
                     role="button"
                     data-role-id="{{ $role->id }}"
                     style="cursor: pointer; transition: transform 0.15s ease, box-shadow 0.15s ease;">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                                        <i class="fa-solid fa-user-shield"></i>
                                    </div>
                                    <div>
                                        <span class="badge {{ $role->badge_class ?: 'bg-primary-subtle text-primary' }} px-2.5 py-1 fs-8 fw-bold rounded-pill">
                                            {{ $role->name }}
                                        </span>
                                        <div class="fs-9 text-muted font-monospace mt-1">{{ $role->code }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark border font-monospace fs-8">
                                    {{ $assignedCount }}/{{ $totalAllPerms }}
                                </span>
                            </div>
                            <p class="fs-8 text-muted mb-0">
                                {{ $role->description ?: 'Atur hak akses fitur di dalam proyek untuk role ' . $role->name . '.' }}
                            </p>
                        </div>

                        <div>
                            <div class="d-flex justify-content-between align-items-center fs-9 text-muted mb-1">
                                <span>Cakupan Permission</span>
                                <span class="fw-semibold text-dark">{{ $pct }}%</span>
                            </div>
                            <div class="progress mb-3" style="height: 6px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="fs-8 text-primary fw-semibold">
                                    <i class="fa-solid fa-sliders me-1"></i> Kelola Permission
                                </span>
                                <i class="fa-solid fa-arrow-right text-primary fs-8"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div id="projectRoleCardsEmpty" class="text-center py-5 border rounded-4 bg-light-subtle d-none mt-3">
        <i class="fa-solid fa-filter-circle-xmark fs-3 text-muted mb-2"></i>
        <div class="fw-semibold text-dark fs-7">Project Role tidak ditemukan</div>
    </div>
@endif
