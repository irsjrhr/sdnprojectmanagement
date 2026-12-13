@if (! $selectedProject)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-users text-primary me-2"></i>Project Team Members</h5>
            <span class="text-muted fs-8">Daftar kolaborator dan assignee aktif pada proyek {{ $selectedProject->title }}.</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @canPermissionInProject('teams.manage', $selectedProject->id)
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7 shadow-sm" data-bs-toggle="modal" data-bs-target="#addKanbanTeamModal">
                <i class="fa-solid fa-user-plus"></i> Add Team Member
            </button>
            @endcanPermissionInProject
            <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 fs-7">
                <i class="fa-solid fa-users"></i> Full Teams Hub
            </a>
        </div>
    </div>

    <div class="card shadow-sm border rounded-4 p-3 bg-white mb-4">
        <form id="kanbanTeamsFilterForm" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" class="form-control border-start-0 fs-7" id="kanbanTeamsSearch" placeholder="Cari nama, email, atau peran...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select form-select-sm fs-7" id="kanbanTeamsRole">
                    <option value="">All Roles</option>
                    @foreach ($projectRoles as $pRole)
                        <option value="{{ $pRole->name }}">{{ $pRole->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select form-select-sm fs-7" id="kanbanTeamsStatus">
                    <option value="">All Statuses</option>
                    <option value="online">Online</option>
                    <option value="busy">Busy</option>
                    <option value="offline">Offline</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex justify-content-end gap-1.5">
                <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold px-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                </button>
                <button type="button" class="btn btn-light border btn-sm fs-7" id="btnResetKanbanTeamsFilter" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </form>
    </div>

    <div id="asyncKanbanTeamsContainer">
        <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
            <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status"></div>
            <div class="fs-7">Memuat daftar anggota tim proyek...</div>
        </div>
    </div>
@endif
