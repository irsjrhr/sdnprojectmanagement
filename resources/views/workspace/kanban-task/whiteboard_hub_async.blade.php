@if (! $selectedProject)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <div class="board-container embedded-mode mb-4" id="projWhiteboardContainer">
        <div class="board-header-bar">
            <div class="board-header-info">
                <div class="board-header-icon">
                    <i class="fa-solid fa-chalkboard"></i>
                </div>
                <span class="fw-bold text-dark fs-7 text-truncate" id="activeBoardTitle">{{ $selectedProject->title }} — Whiteboard</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-9 fw-semibold rounded-pill d-none d-xl-inline-flex align-items-center gap-1" id="activeBoardCodeBadge">
                    <i class="fa-solid fa-diagram-project"></i> New Board
                </span>
            </div>

            <div class="board-header-controls">
                <div class="board-theme-toggle-group shadow-2xs" role="group" aria-label="Warna Board">
                    <button type="button" class="btn-board-quick-theme active" data-pattern="bg-grid-dots" title="Papan Putih">
                        <i class="fa-regular fa-sun text-warning"></i>
                        <span class="d-none d-lg-inline">Putih</span>
                    </button>
                    <button type="button" class="btn-board-quick-theme" data-pattern="bg-darkboard" title="Papan Hitam">
                        <i class="fa-solid fa-moon text-dark"></i>
                        <span class="d-none d-lg-inline">Hitam</span>
                    </button>
                </div>

                @canPermissionInProject('board-whiteboard.manage', $selectedProject->id)
                <button type="button" id="btnNewTaskWhiteboard" class="btn btn-outline-primary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1 px-2.5"
                    title="Kanvas Board Baru">
                    <i class="fa-solid fa-plus"></i>
                    <span class="d-none d-xl-inline">Baru</span>
                </button>

                <button type="button" id="btnSaveTaskWhiteboard" class="btn btn-primary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1.5 px-3 shadow-sm" title="Simpan Whiteboard">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan</span>
                </button>
                @endcanPermissionInProject

                <a href="{{ route('workspace.board') }}" class="btn btn-outline-secondary btn-sm rounded-3 fs-8 fw-semibold d-inline-flex align-items-center gap-1.5 px-2.5" title="Buka Full Whiteboard Studio">
                    <i class="fa-solid fa-up-right-from-square"></i>
                    <span class="d-none d-xl-inline">Studio</span>
                </a>
            </div>
        </div>

        <div class="board-canvas-wrapper bg-grid-dots" id="projBoardCanvasWrapper" style="min-height: 460px;">
            <canvas id="projTaskWhiteboardCanvas" style="width: 100%; height: 460px; display: block; cursor: crosshair;"></canvas>

            <div class="board-floating-toolbar">
                <button type="button" class="board-tool-btn active" data-tool="pen" title="Freehand Pen">
                    <i class="fa-solid fa-pen"></i>
                </button>
                <button type="button" class="board-tool-btn" data-tool="eraser" title="Penghapus">
                    <i class="fa-solid fa-eraser"></i>
                </button>
                <div class="board-tool-divider"></div>
                <button type="button" class="color-swatch-btn active" data-color="#4f46e5" style="background-color: #4f46e5;" title="Indigo"></button>
                <button type="button" class="color-swatch-btn" data-color="#0284c7" style="background-color: #0284c7;" title="Sky Blue"></button>
                <button type="button" class="color-swatch-btn" data-color="#059669" style="background-color: #059669;" title="Emerald Green"></button>
                <button type="button" class="color-swatch-btn" data-color="#dc2626" style="background-color: #dc2626;" title="Rose Red"></button>
                <button type="button" class="color-swatch-btn" data-color="#ffffff" style="background-color: #ffffff; border: 1px solid #cbd5e1;" title="White"></button>
                <div class="board-tool-divider"></div>
                <button type="button" class="board-tool-btn text-danger" id="btnClearTaskWhiteboard" title="Clear Canvas">
                    <i class="fa-regular fa-trash-can"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Project Linked Whiteboards List -->
    <div class="card shadow-sm border rounded-4 bg-white p-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3 border-bottom">
            <div>
                <h5 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Daftar Board — {{ $selectedProject->title }}
                </h5>
                <p class="text-muted fs-8 mb-0">Whiteboard kolaboratif yang terhubung dengan proyek ini</p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <form id="projBoardFilterForm" class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <input type="text" id="projBoardSearchInput" class="form-control fs-8" placeholder="Cari kode atau nama board...">
                        <button type="submit" class="btn btn-primary fs-8 fw-semibold px-3">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </div>
                </form>

                <a href="{{ route('workspace.board') }}" class="btn btn-outline-secondary btn-sm rounded-3 fs-8 fw-semibold px-3">
                    <i class="fa-solid fa-up-right-from-square me-1"></i> Full Studio
                </a>
            </div>
        </div>

        <div id="asyncProjectBoardsContainer">
            <div class="text-center py-4 text-muted fs-8">
                <span class="spinner-border spinner-border-sm me-2"></span> Memuat daftar board proyek...
            </div>
        </div>
    </div>

    <!-- Modal New Project Board -->
    <div class="modal fade" id="modalNewProjectBoard" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg p-2">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Buat Board Proyek Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formNewProjectBoard" action="{{ route('workspace.board.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label class="form-label fs-7 fw-semibold">Nama Board <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fs-7" placeholder="cth: Architecture & Flow Diagram" required>
                        </div>
                        <div>
                            <label class="form-label fs-7 fw-semibold">Pola Latar</label>
                            <select name="bg_pattern" class="form-select fs-7">
                                <option value="bg-grid-dots">Grid Putih (Dots)</option>
                                <option value="bg-darkboard">Darkboard</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                            <textarea name="description" class="form-control fs-7" rows="2" placeholder="Catatan singkat tujuan whiteboard..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fs-7 fw-semibold rounded-3">Simpan Board</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
