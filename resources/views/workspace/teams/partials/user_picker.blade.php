<div class="team-user-picker-wrap position-relative">
    <label class="form-label fs-7 fw-semibold">Team Member (Nama / Username / Email) <span class="text-danger">*</span></label>
    <div class="input-group input-group-sm">
        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted fs-8"></i></span>
        <input type="text" name="user_identifier" class="form-control fs-7 team-user-picker-input" placeholder="Ketik nama, username, atau email user..." autocomplete="off" required>
        <button type="button" class="btn btn-light border team-user-picker-clear d-none" title="Hapus pilihan">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <input type="hidden" name="user_id" class="team-user-picker-id" value="">

    {{-- Box Hasil Pencarian User --}}
    <div class="team-user-picker-box list-group shadow-lg border rounded-3 mt-1 d-none"
         style="position: absolute; left: 0; right: 0; z-index: 1080; max-height: 230px; overflow-y: auto; background: #ffffff;">
    </div>

    {{-- Box Preview User Terpilih --}}
    <div class="team-user-selected-card d-none mt-2">
        <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                <div class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0 fs-8 team-user-selected-avatar" style="width: 32px; height: 32px;">U</div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-dark fs-8 text-truncate team-user-selected-name">-</div>
                    <div class="fs-9 text-muted text-truncate team-user-selected-meta">-</div>
                </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle fs-9 flex-shrink-0">
                <i class="fa-solid fa-check me-1"></i>Terpilih
            </span>
        </div>
    </div>

    <div class="form-text fs-8 text-muted">Ketik atau klik kolom di atas untuk memilih dari box user (divalidasi sistem).</div>
</div>
