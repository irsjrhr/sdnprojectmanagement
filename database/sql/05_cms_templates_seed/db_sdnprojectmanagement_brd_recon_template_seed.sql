-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Seed: CMS Template BRD Rekonsiliasi & Matrix 7 Seksi (TPL-BRD-RECON-01)
-- Tabel: dbo.workspace_cms_templates + dbo.workspace_documenttype_has_template (type: brd)
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @templateCode NVARCHAR(60) = N'TPL-BRD-RECON-01';
DECLARE @brdTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'brd');
DECLARE @contentBody NVARCHAR(MAX) = N'<div class="brd-table-document">

    <!-- 1. Metadata Dokumen -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Informasi &amp; Metadata Dokumen</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">Nomor Dokumen</th>
                    <td class="w-25 font-monospace fw-bold text-primary">[BRD-XXX]</td>
                    <th class="w-25 bg-light text-secondary">Tanggal Disetujui</th>
                    <td class="w-25 font-monospace text-dark">[DD Month YYYY]</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Judul Dokumen</th>
                    <td colspan="3" class="fw-bold text-dark">[Judul Lengkap Dashboard Report / Engine Rekonsiliasi]</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Referensi Change Request</th>
                    <td class="font-monospace fw-bold text-success">[CR-YYYYMM-XXX]</td>
                    <th class="bg-light text-secondary">Proyek Portofolio</th>
                    <td class="fw-semibold text-dark">[Nama Proyek / Modul]</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Penyusun (Author)</th>
                    <td>[Nama Penyusun &amp; Jabatan]</td>
                    <th class="bg-light text-secondary">Sponsor Bisnis</th>
                    <td>[Nama Sponsor &amp; PMO]</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Target Environment</th>
                    <td><span class="badge bg-dark">Production Active</span></td>
                    <th class="bg-light text-secondary">Status Dokumen</th>
                    <td><span class="badge bg-success">[v1.0 - Draft / Approved]</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 2. Executive Summary & Evaluasi Proses -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Ringkasan Eksekutif &amp; Evaluasi Proses Bisnis</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 2.1: Matriks Evaluasi Proses (As-Is vs To-Be)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 20%;">Dimensi Evaluasi</th>
                        <th style="width: 35%;">Kondisi Manual Eksisting (As-Is)</th>
                        <th style="width: 40%;">Solusi Sistem Baru (To-Be) &amp; Nilai Tambah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center fw-bold">1</td>
                        <td class="fw-semibold">[Media &amp; Alat]</td>
                        <td>[Deskripsi proses manual eksisting]</td>
                        <td><strong class="text-success">[Solusi portal / engine terpusat]</strong></td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td class="fw-semibold">[Durasi Siklus]</td>
                        <td>[SLA / durasi manual saat ini]</td>
                        <td><strong class="text-success">[Target percepatan proses]</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div>
            <h6 class="fw-bold text-primary mb-2">Tabel 2.2: Multi-Source Reconciliation Matrix</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 15%;">Pilar Sumber</th>
                        <th style="width: 20%;">Sistem / Layer</th>
                        <th style="width: 25%;">Kuantitas &amp; Valuasi Acuan</th>
                        <th style="width: 35%;">Peran Bisnis &amp; Validasi Audit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center fw-bold">1</td>
                        <td><span class="badge bg-success px-2 py-1">[SRC-1]</span></td>
                        <td class="fw-semibold">[Nama Sistem Sumber 1]</td>
                        <td><span class="font-monospace fw-bold">[Nilai / Qty]</span></td>
                        <td><strong>Ground Truth</strong>: [Peran sistem sumber 1].</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td><span class="badge bg-primary px-2 py-1">[SRC-2]</span></td>
                        <td class="fw-semibold">[Nama Sistem Sumber 2]</td>
                        <td><span class="font-monospace fw-bold">[Nilai / Qty]</span></td>
                        <td><strong>Base Acuan</strong>: [Peran sistem sumber 2].</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Gap Analysis & Alur Mutasi -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Gap Analysis, Aturan Mutasi, &amp; Dependensi Transaksi</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 3.1: Matriks Gap Analysis &amp; Dampak Carry-Over</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 20%;">Kategori Masalah</th>
                        <th style="width: 25%;">Akar Masalah (Root Cause)</th>
                        <th style="width: 25%;">Dampak Periode N</th>
                        <th style="width: 25%;">Realisasi Periode N+1</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center fw-bold">1</td>
                        <td class="fw-bold text-danger">[Kategori Gap]</td>
                        <td>[Akar masalah teknis / operasional]</td>
                        <td>[Dampak di periode berjalan]</td>
                        <td>[Penanganan &amp; carry-over di periode berikutnya]</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 3.2: Standarisasi Alur Mutasi (INBOUND &amp; OUTBOUND)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 15%;" class="text-center">Grup Utama</th>
                        <th style="width: 18%;">Tipe Transaksi</th>
                        <th style="width: 12%;" class="text-center">Arah Saldo</th>
                        <th style="width: 30%;">Penjelasan Alur</th>
                        <th style="width: 25%;">Kolom GAP Terkait</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-success text-center align-middle bg-success-subtle">INBOUND</td>
                        <td><strong>[GR PO / Gain]</strong></td>
                        <td class="text-center fw-bold text-success">+ Tambah Saldo</td>
                        <td>[Deskripsi alur transaksi masuk]</td>
                        <td class="text-center align-middle fw-bold text-success bg-success-subtle"><strong>GAP INBOUND</strong></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-danger text-center align-middle bg-danger-subtle">OUTBOUND</td>
                        <td><strong>[GI / Loss]</strong></td>
                        <td class="text-center fw-bold text-danger">- Kurang Saldo</td>
                        <td>[Deskripsi alur transaksi keluar]</td>
                        <td class="text-center align-middle fw-bold text-danger bg-danger-subtle"><strong>GAP OUTBOUND</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. Spesifikasi Widget & Mockup Komponen Dashboard -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Widget &amp; Mockup Komponen Antarmuka Dashboard</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 4.1: Summary GAP Transaksi &amp; Counting Dokumen Terdampak</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 15%;">Grup Transaksi</th>
                            <th style="width: 20%;">Jenis Transaksi</th>
                            <th style="width: 15%;" class="text-end">Sumber A</th>
                            <th style="width: 15%;" class="text-end">Sumber B</th>
                            <th style="width: 15%;" class="text-end">Variance (GAP)</th>
                            <th style="width: 20%;" class="text-center">Dokumen Terdampak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-bold text-success bg-success-subtle text-center">INBOUND</td>
                            <td>[Jenis Transaksi Masuk]</td>
                            <td class="text-end font-monospace">0</td>
                            <td class="text-end font-monospace">0</td>
                            <td class="text-end font-monospace fw-bold">0</td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 font-monospace">0 Dokumen</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 4.2: Matriks Parameter Filter Toolbar</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 22%;">Komponen Filter</th>
                        <th style="width: 28%;">Pilihan Nilai Acuan</th>
                        <th style="width: 45%;">Logika Bisnis &amp; Perilaku Antarmuka</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center fw-bold">1</td>
                        <td><strong>Periode Rekonsiliasi</strong></td>
                        <td><code>[Bulan Tahun]</code></td>
                        <td>[Aturan penyaringan periode cut-off]</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Aturan Bisnis & Formula Perhitungan Matematis -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Aturan Bisnis &amp; Formula Perhitungan Matematis</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 5%;" class="text-center">No</th>
                    <th style="width: 25%;">Aturan Bisnis</th>
                    <th style="width: 40%;">Formula Matematis</th>
                    <th style="width: 30%;">Penjelasan &amp; Implementasi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center fw-bold">1</td>
                    <td class="fw-semibold">Persamaan Saldo Akhir Berjalan</td>
                    <td><code>Ending = Beginning + Total Inbound - Total Outbound</code></td>
                    <td>[Penjelasan implementasi formula]</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 6. Matriks Hak Akses & Wewenang (RACI) -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Matriks Hak Akses &amp; Wewenang Operasional (RACI)</h4>
        <table class="table table-bordered table-sm align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 25%;" class="text-start">Peran / Jabatan</th>
                    <th style="width: 15%;">Akses Dashboard</th>
                    <th style="width: 15%;">Import Data</th>
                    <th style="width: 15%;">Analisis GAP</th>
                    <th style="width: 15%;">Export</th>
                    <th style="width: 15%;">Approval</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-start fw-semibold">[Peran / Jabatan]</td>
                    <td><span class="badge bg-success">Viewer</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                    <td><span class="badge bg-info text-dark">Scope</span></td>
                    <td><span class="badge bg-primary">Allowed</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 7. Lembar Persetujuan Formal (Sign-off Matrix) -->
    <div>
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">7. Lembar Pengesahan &amp; Persetujuan Dokumen (Sign-off)</h4>
        <table class="table table-bordered table-sm align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 25%;">Disusun Oleh</th>
                    <th style="width: 25%;">Ditinjau Secara Teknis</th>
                    <th style="width: 25%;">Disetujui Project Manager</th>
                    <th style="width: 25%;">Disahkan Sponsor Bisnis</th>
                </tr>
            </thead>
            <tbody>
                <tr style="height: 75px;">
                    <td class="align-bottom pb-2"><strong>[Nama]</strong><br><small class="text-muted">[Jabatan]</small></td>
                    <td class="align-bottom pb-2"><strong>[Nama]</strong><br><small class="text-muted">[Jabatan]</small></td>
                    <td class="align-bottom pb-2"><strong>[Nama]</strong><br><small class="text-muted">[Jabatan]</small></td>
                    <td class="align-bottom pb-2"><strong>[Nama]</strong><br><small class="text-muted">[Jabatan]</small></td>
                </tr>
            </tbody>
        </table>
    </div>

</div>';

-- 1. Upsert ke dbo.workspace_cms_templates
IF EXISTS (SELECT 1 FROM dbo.workspace_cms_templates WHERE template_code = @templateCode)
BEGIN
    UPDATE dbo.workspace_cms_templates
    SET title        = N'Template BRD Rekonsiliasi & Matrix (7 Seksi)',
        description  = N'Template BRD terstruktur dengan tabel Bootstrap (Metadata, As-Is vs To-Be, Multi-Source Matrix, Gap Analysis, Inbound/Outbound, Widget Summary, Formula, RACI, dan Sign-off).',
        content_body = @contentBody,
        is_active    = 1,
        updated_at   = @now
    WHERE template_code = @templateCode;
END
ELSE
BEGIN
    INSERT INTO dbo.workspace_cms_templates (
        template_code, title, description, content_body, is_active, sort_order, created_at, updated_at
    )
    VALUES (
        @templateCode,
        N'Template BRD Rekonsiliasi & Matrix (7 Seksi)',
        N'Template BRD terstruktur dengan tabel Bootstrap (Metadata, As-Is vs To-Be, Multi-Source Matrix, Gap Analysis, Inbound/Outbound, Widget Summary, Formula, RACI, dan Sign-off).',
        @contentBody,
        1,
        8,
        @now,
        @now
    );
END

-- 2. Hubungkan ke Document Type 'brd' pada dbo.workspace_documenttype_has_template
DECLARE @cmsTemplateId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_cms_templates WHERE template_code = @templateCode);

IF @brdTypeId IS NOT NULL AND @cmsTemplateId IS NOT NULL
   AND NOT EXISTS (
       SELECT 1 FROM dbo.workspace_documenttype_has_template
       WHERE document_type_id = @brdTypeId AND cms_template_id = @cmsTemplateId
   )
BEGIN
    INSERT INTO dbo.workspace_documenttype_has_template (
        document_type_id, cms_template_id, is_default, sort_order, created_at, updated_at
    )
    VALUES (
        @brdTypeId, @cmsTemplateId, 0, 8, @now, @now
    );
END
GO
