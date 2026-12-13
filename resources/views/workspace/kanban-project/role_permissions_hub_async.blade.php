<div class="card shadow-sm border rounded-4 p-4 bg-white">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                <i class="fa-solid fa-shield-halved fs-5"></i>
            </div>
            <div>
                <h2 class="h5 fw-bold mb-0 text-dark">Role &amp; Permission Project Workspace</h2>
                <span class="text-muted fs-7">Atur hak akses aksi di dalam proyek untuk setiap Project Role (terpisah dari RBAC level aplikasi)</span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btnRefreshProjectRolePerms" class="btn btn-outline-primary btn-sm rounded-3 fs-8 fw-semibold px-3">
                <i class="fa-solid fa-arrows-rotate me-1"></i> Muat Ulang
            </button>
            <a href="{{ route('workspace.teams') }}" class="btn btn-outline-secondary btn-sm rounded-3 fs-8 fw-semibold px-3">
                <i class="fa-solid fa-users me-1"></i> Kelola Anggota Tim
            </a>
        </div>
    </div>

    <div id="kanbanProjectRolePermissionsContainer">
        <div class="text-center py-5 text-muted fs-8">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat daftar role &amp; permission project...
        </div>
    </div>
</div>
