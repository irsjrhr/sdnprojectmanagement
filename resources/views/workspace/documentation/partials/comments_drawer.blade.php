{{-- Offcanvas Drawer Komentar & Review Diskusi Dokumen / Template --}}
<div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="docCommentsOffcanvas" aria-labelledby="docCommentsOffcanvasLabel" style="width: 480px; max-width: 96vw;">
    <div class="offcanvas-header border-bottom bg-light py-3 px-4">
        <div class="pe-2 overflow-hidden">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-9 text-uppercase" id="docCommentsTypeBadge">DOCUMENT</span>
                <span class="badge bg-light text-dark border font-monospace fs-9 d-none" id="docCommentsVersionBadge"></span>
            </div>
            <h6 class="offcanvas-title fw-bold text-dark text-truncate mb-0" id="docCommentsOffcanvasLabel">
                Komentar &amp; Review Diskusi
            </h6>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="px-4 py-2.5 border-bottom bg-white d-flex align-items-center justify-content-between gap-2">
        <div class="btn-group btn-group-sm" role="group" aria-label="Filter Status Komentar" id="docCommentsFilterGroup">
            <button type="button" class="btn btn-primary active fs-8" data-status="all">Semua</button>
            <button type="button" class="btn btn-outline-secondary fs-8" data-status="open">Open</button>
            <button type="button" class="btn btn-outline-secondary fs-8" data-status="resolved">Resolved</button>
        </div>
        <button type="button" class="btn btn-sm btn-light border fs-8" id="btnRefreshDocComments" title="Muat Ulang Komentar">
            <i class="fa-solid fa-rotate-right"></i>
        </button>
    </div>

    <div class="offcanvas-body p-4 d-flex flex-column gap-3" style="background-color: #f8fafc;">
        {{-- Form Tambah Komentar Baru --}}
        <form id="docCommentNewForm" class="card border shadow-xs rounded-3 p-3 bg-white">
            <input type="hidden" name="target_type" id="docCommentTargetType" value="document">
            <input type="hidden" name="target_id" id="docCommentTargetId" value="">
            <input type="hidden" name="version_label" id="docCommentVersionLabel" value="">

            <label for="docCommentNewBody" class="form-label fs-8 fw-bold text-secondary mb-1.5">
                <i class="fa-regular fa-comment-dots text-primary me-1"></i> Tulis Komentar atau Catatan Review
            </label>
            <textarea id="docCommentNewBody" name="body" rows="3" class="form-control form-control-sm rounded-3 mb-2 fs-7" placeholder="Tambahkan catatan review, pertanyaan, atau arahan revisi..." required></textarea>
            <div class="d-flex justify-content-between align-items-center">
                <span class="fs-9 text-muted" id="docCommentVersionHint"></span>
                <button type="submit" class="btn btn-sm btn-primary px-3 fs-8 fw-semibold" id="btnSubmitDocComment">
                    <i class="fa-solid fa-paper-plane me-1"></i> Kirim Komentar
                </button>
            </div>
        </form>

        {{-- Container Async Daftar Komentar --}}
        <div id="docCommentsListContainer" class="d-flex flex-column gap-2.5">
            <div class="text-center py-5 text-muted fs-7">
                <i class="fa-regular fa-comments fa-2x mb-2 opacity-50 d-block"></i>
                Pilih dokumen untuk melihat komentar.
            </div>
        </div>
    </div>
</div>
