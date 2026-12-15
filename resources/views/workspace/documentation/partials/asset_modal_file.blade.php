@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/asset-modal-file.css') }}">
@endpush

<!-- Asset Modal File Explorer (Adapted from ASSET MODAL FILE) -->
<div class="modal fade" id="modal_select_file" tabindex="-1" aria-hidden="true"
    data-endpoint="{{ route('workspace.documentation.asset-modal-files') }}"
    data-default-category="{{ $defaultCategory ?? '' }}">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg position-relative overflow-hidden">
            <div class="load_ajax_data">
                <div class="spinner-border text-primary" role="status"></div>
                <span class="text_caption fs-7 fw-semibold text-dark">Memuat dokumen...</span>
            </div>

            <div class="modal-header border-bottom px-4 py-3 bg-white">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="p-2 bg-primary-subtle text-primary rounded-3">
                        <i class="fa-solid fa-folder-tree fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Asset Modal File Explorer</h5>
                        <span class="text-muted fs-8">Jelajahi dan pratinjau seluruh dokumen BRD, FSD, PRD, ERD, Blueprints &amp; Assets</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 bg-light-subtle">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-12 col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" id="assetModalSearchInput" class="form-control border-start-0 fs-7" placeholder="Cari judul, kode, atau nama berkas...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="assetModalFilterCategory" class="form-select form-select-sm fs-7">
                            <option value="">Semua Kategori (BRD/FSD/ERD/...)</option>
                            <option value="brd">BRD</option>
                            <option value="fsd">FSD</option>
                            <option value="prd">PRD</option>
                            <option value="erd">ERD</option>
                            <option value="blueprint">Blueprints</option>
                            <option value="assets">Assets / Media</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="assetModalFilterProject" class="form-select form-select-sm fs-7">
                            <option value="">Semua Proyek</option>
                            @foreach (($projects ?? collect()) as $prj)
                                <option value="{{ $prj->id }}" {{ isset($selectedProjectId) && (int) $selectedProjectId === (int) $prj->id ? 'selected' : '' }}>
                                    {{ $prj->code }} — {{ $prj->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-primary btn-sm w-100 fs-7 fw-semibold btn_refresh_select">
                            <i class="fa-solid fa-rotate me-1"></i> Refresh
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="fs-8 text-muted fw-semibold" id="assetModalCountLabel">Memuat...</span>
                    <span class="fs-8 text-muted">Klik kartu untuk memilih, klik 2x atau tekan <strong>Buka Preview</strong> untuk melihat isi dokumen.</span>
                </div>

                <div class="row row_col_file"></div>

                <div class="row file_empty d-none">
                    <div class="col-12 text-center py-5">
                        <div class="rounded-circle bg-white border d-inline-flex align-items-center justify-content-center mb-3" style="width: 58px; height: 58px;">
                            <i class="fa-regular fa-folder-open fs-4 text-muted"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum ada dokumen ditemukan</h6>
                        <p class="text-muted fs-8 mb-0">Ubah filter kategori/pencarian atau unggah dokumen baru terlebih dahulu.</p>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top bg-white px-4 py-3">
                <button type="button" class="btn btn-light border fs-7" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary fs-7 fw-semibold px-4 btn_submit_select">
                    <i class="fa-regular fa-eye me-1"></i> Buka Preview
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Universal Document Preview Modal -->
<div class="modal fade" id="modal_preview_document" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="previewModalDocTitle">Preview Dokumen</h5>
                    <small class="text-muted fs-8" id="previewModalDocSubtitle">-</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8" id="previewModalDocCategory">DOC</span>
                    <span class="badge bg-light text-dark border font-monospace fs-8" id="previewModalDocVersion">v1.0.0</span>
                    <span class="badge bg-light text-muted border font-monospace fs-8" id="previewModalDocFilename">-</span>
                    <span class="badge bg-light text-muted border font-monospace fs-8" id="previewModalDocSize">-</span>
                </div>

                <div class="doc-viewer-stage mb-3" id="previewModalDocStage"></div>

                <div class="p-3 rounded-3 bg-light border fs-8">
                    <span class="fw-bold text-dark d-block mb-1">Catatan / Changelog:</span>
                    <span class="text-secondary" id="previewModalDocNotes">-</span>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border fs-7" data-bs-dismiss="modal">Tutup</button>
                <a href="#" target="_blank" rel="noopener" id="previewModalOpenTabBtn" class="btn btn-outline-primary fs-7 fw-semibold d-none">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Tab Baru
                </a>
                <a href="#" id="previewModalDownloadBtn" class="btn btn-primary fs-7 fw-semibold d-none">
                    <i class="fa-solid fa-download me-1"></i> Unduh Berkas
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('assets/js/asset-modal-file.js') }}"></script>
@endpush
