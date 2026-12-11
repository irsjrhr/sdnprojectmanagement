@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <div class="card shadow-sm border rounded-4 p-4 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="p-3 bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fa-solid fa-gear fs-4"></i>
                        </div>
                        <div>
                            <h2 class="h5 fw-bold mb-0 text-dark">Project Preferences</h2>
                            <span class="text-muted fs-7">Ringkasan informasi &amp; konfigurasi proyek aktif</span>
                        </div>
                    </div>
                    <span class="badge bg-light text-dark border fs-8 px-2.5 py-1.5 rounded-3 font-monospace">{{ $project->code }}</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-8">
                        <label class="form-label fs-7 fw-semibold text-dark">Project Name</label>
                        <input type="text" class="form-control fs-7 bg-light" value="{{ $project->title }}" readonly>
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label fs-7 fw-semibold text-dark">Project Key</label>
                        <input type="text" class="form-control fs-7 font-monospace bg-light" value="{{ $project->code }}" readonly>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label fs-7 fw-semibold text-dark">Category</label>
                        <input type="text" class="form-control fs-7 bg-light" value="{{ $project->category ?? '-' }}" readonly>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label fs-7 fw-semibold text-dark">Project Lead</label>
                        <input type="text" class="form-control fs-7 bg-light" value="{{ $project->lead->name ?? '-' }}" readonly>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fs-7 fw-semibold text-dark">Description</label>
                    <textarea class="form-control fs-7 bg-light" rows="3" readonly>{{ $project->description ?? 'Belum ada deskripsi proyek.' }}</textarea>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-2 border-top pt-3 mt-auto">
                    <a href="{{ route('workspace.kanban-project') }}" class="btn btn-outline-primary px-3.5 fs-7 rounded-3 fw-semibold">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Kelola di Kanban Project
                    </a>
                    <a href="{{ route('workspace.setting') }}" class="btn btn-primary px-3.5 fs-7 rounded-3 fw-semibold">
                        <i class="fa-solid fa-sliders me-1"></i> Workspace Setting
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card shadow-sm border rounded-4 p-4 bg-white h-100">
                <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
                    <div class="p-3 bg-dark text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-shield-halved fs-4"></i>
                    </div>
                    <div>
                        <h2 class="h5 fw-bold mb-0 text-dark">Domain &amp; Governance Links</h2>
                        <span class="text-muted fs-7">Integrasi domain produksi, SLA policy, dan pengaturan workspace</span>
                    </div>
                </div>

                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="fs-8 text-muted mb-1">Production Domain</div>
                    <div class="fw-bold text-dark font-monospace fs-7">{{ $project->domain ?: 'Belum ditautkan' }}</div>
                </div>

                <div class="p-3 bg-light rounded-3 border mb-4">
                    <div class="fs-8 text-muted mb-1">Status &amp; Progress</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $project->status }}</span>
                        <span class="fw-bold text-dark fs-7">{{ $project->progress }}% Completed</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-auto border-top pt-3">
                    <a href="{{ route('workspace.sla') }}" class="btn btn-outline-danger btn-sm px-3 rounded-3 fw-semibold">
                        <i class="fa-solid fa-stopwatch-20 me-1"></i> SLA Policies
                    </a>
                    <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-3 fw-semibold">
                        <i class="fa-solid fa-users me-1"></i> Project Members
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
