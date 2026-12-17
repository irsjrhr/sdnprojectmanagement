-- ============================================================================
-- SQL Server (sqlsrv) Seed — Project, Tasks & Documentation:
--   Rekonsiliasi Inventory SND vs ZestHub (based on TO DO REKONSILIASI SND DAN ZESTHUB.txt)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip seed (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @defaultUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

-- ============================================================================
-- 1. Seed Project: Rekonsiliasi Inventory SND vs ZestHub (dbo.workspace_projects)
-- ============================================================================
IF NOT EXISTS (SELECT 1 FROM dbo.workspace_projects WHERE code = N'PRJ-RECON')
BEGIN
    INSERT INTO dbo.workspace_projects (
        code,
        title,
        domain,
        description,
        overview_body,
        category,
        badge_class,
        icon,
        status,
        progress,
        priority,
        lead_user_id,
        start_date,
        due_date,
        created_at,
        updated_at
    )
    VALUES (
        N'PRJ-RECON',
        N'Rekonsiliasi Inventory SND vs ZestHub',
        N'reconcile.sdn.internal',
        N'Dashboard & Engine Rekonsiliasi Inventory Multi-Source (DML Fisik, Principal SND Unilever, ZestHub ERP Backend, dan Odoo GL) dengan arsitektur Pipeline Services, Async Upload, SP Analytics, dan Rollup.',
        N'<h2>Project Overview — Rekonsiliasi Inventory SND vs ZestHub</h2><p>Platform rekonsiliasi stok &amp; mutasi transaksi antar sistem utama distribusi (DML, SND, ZestHub, Odoo) berbasis <strong>3-Tier Services Pipeline</strong>.</p><ul><li><strong>Ingestion &amp; Parser:</strong> Multi-sheet SND Excel Parser (<code>Selected Parameters</code> + mapping <code>mst_branches</code>) &amp; ZH Principal Interface (GR, GIR, GI, RTU).</li><li><strong>Observability:</strong> Audit log terpusat pada <code>RECON_integration_service_logs</code> dan <code>floatingProcessWidget</code>.</li><li><strong>Analytics Dashboard:</strong> Pemisahan view async Saldo Stock &amp; Transaksi POV SKU/Document berbasis Stored Procedure dan tabel rollup.</li></ul>',
        N'Logistik & ERP',
        N'badge-erp',
        N'fa-solid fa-scale-balanced',
        N'in-progress',
        65,
        N'Urgent',
        @defaultUserId,
        '2026-08-01',
        '2026-12-31',
        @now,
        @now
    );
END
GO

DECLARE @now2 DATETIME2(0) = SYSDATETIME();
DECLARE @userId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @projectId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-RECON');
DECLARE @pmRoleId BIGINT = (
    SELECT TOP 1 id FROM dbo.workspace_project_roles
    WHERE LOWER(name) = N'project manager'
    ORDER BY id ASC
);
IF @pmRoleId IS NULL
    SET @pmRoleId = (SELECT TOP 1 id FROM dbo.workspace_project_roles ORDER BY id ASC);

-- ============================================================================
-- 2. Seed Project Role Assignment (dbo.workspace_project_model_has_role)
-- ============================================================================
IF @projectId IS NOT NULL AND @userId IS NOT NULL AND @pmRoleId IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_model_has_role', N'U') IS NOT NULL
   AND NOT EXISTS (
       SELECT 1 FROM dbo.workspace_project_model_has_role
       WHERE project_id = @projectId AND model_id = @userId AND model_type = N'App\Models\User'
   )
BEGIN
    INSERT INTO dbo.workspace_project_model_has_role (
        project_role_id, project_id, model_type, model_id, availability_status, created_at, updated_at
    )
    VALUES (
        @pmRoleId, @projectId, N'App\Models\User', @userId, N'online', @now2, @now2
    );
END
GO

-- ============================================================================
-- 3. Seed SLA Policies (dbo.workspace_project_sla_tier)
-- ============================================================================
DECLARE @now3 DATETIME2(0) = SYSDATETIME();
DECLARE @projectIdSla BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-RECON');

IF @projectIdSla IS NOT NULL
BEGIN
    INSERT INTO dbo.workspace_project_sla_tier (project_id, priority, target_hours, at_risk_threshold_hours, target_compliance_pct, created_at, updated_at)
    SELECT @projectIdSla, s.priority, s.target_hours, s.at_risk_hours, s.compliance_pct, @now3, @now3
    FROM (VALUES
        (N'Urgent', 24,  6,  98.00),
        (N'High',   72,  16, 95.00),
        (N'Medium', 168, 24, 90.00),
        (N'Normal', 336, 48, 85.00)
    ) AS s(priority, target_hours, at_risk_hours, compliance_pct)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.workspace_project_sla_tier p
        WHERE p.project_id = @projectIdSla AND p.priority = s.priority
    );
END
GO

-- ============================================================================
-- 4. Seed Tasks dari TO DO REKONSILIASI SND DAN ZESTHUB (dbo.workspace_project_tasks)
-- ============================================================================
DECLARE @now4 DATETIME2(0) = SYSDATETIME();
DECLARE @userIdTask BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @projectIdTask BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-RECON');

IF @projectIdTask IS NOT NULL
BEGIN
    INSERT INTO dbo.workspace_project_tasks (
        project_id, task_code, title, description, status, priority, assignee_id, estimate_hours, due_date, progress, sort_order, created_at, updated_at
    )
    SELECT @projectIdTask, t.task_code, t.title, t.description, t.status, t.priority, @userIdTask, t.est_hours, t.due_date, t.progress, t.sort_order, @now4, @now4
    FROM (VALUES
        (N'RECON-01', N'Setup Controller, Models & Views Async Recon_SND_ZH',
            N'Membuat InventoryReconciliationDashboard, RawDataZhController, RawDataSndController, Models Recon_SND_ZH, serta struktur view index.blade.php + index_async + utility modal.',
            N'completed', N'High',   16.0, '2026-08-15', 100, 1),
        (N'RECON-02', N'Implementasi Services Pipeline, Facade & ResponseContract',
            N'Menerapkan Core/Pattern ResponseContract, Decision ProcessSync/ProcessAsync, DTO input request, serta pemisahan BusinessClass pada Recon_SND_ZH.',
            N'completed', N'Urgent', 20.0, '2026-08-22', 100, 2),
        (N'RECON-03', N'Async Raw Data Upload, floatingProcessWidget & modal_load_process',
            N'Mengubah proses upload SND/ZH menjadi asynchronous, memindahkan CSS/JS ke assets/css/reconcile.css & assets/js/pages/reconcile.js, serta widget proses latar belakang.',
            N'completed', N'High',   14.0, '2026-08-30', 100, 3),
        (N'RECON-04', N'Refactor Excel Parser Multi-Sheet SND & Mapping mst_branches',
            N'Implementasi SndExcelParser untuk Sheet 1..n + sheet Selected Parameters, pemetaan territory_code & branch_name dari mst_branches, serta validasi numerik.',
            N'completed', N'Urgent', 24.0, '2026-09-10', 100, 4),
        (N'RECON-05', N'Logging Terpusat RECON_integration_service_logs & user_login_payload',
            N'Skema logging I/O terpusat pada BusinessClass, penambahan kolom user_login_payload & metadata Selected Parameters, serta penghapusan id_transaction.',
            N'completed', N'Medium', 10.0, '2026-09-18', 100, 5),
        (N'RECON-06', N'SP SummaryStockRecon_saldo & _transaksi + Grafik Dashboard',
            N'Eksekusi SP sp_Get_SND_ZH_SummaryStockRecon_saldo dan _transaksi via InventoryReconciliationService (sdndwh), penanganan parameter NULL, dan 4 chart dashboard.',
            N'completed', N'Urgent', 22.0, '2026-09-30', 100, 6),
        (N'RECON-07', N'Pemisahan Tab Saldo Stock & Transaksi Async + modalReconDocKnowledge',
            N'Menggabungkan tab Saldo Stock & Transaksi dengan jQuery hide/show, lazy load per section, fallback RTO toast, dan modal dokumentasi knowledge.',
            N'completed', N'Medium', 12.0, '2026-10-12', 100, 7),
        (N'RECON-08', N'Validasi Selisih SKU & Audit File Gagal Upload (Agustus-Oktober)',
            N'Pembuktian validasi SKU (mis. 065490987 ULI Bengkulu Kota), list file gagal format Selected Parameters, dan konversi nvarchar to numeric.',
            N'review',    N'High',   12.0, '2026-12-20', 85,  8),
        (N'RECON-09', N'Audit Lintas Bulan Document SND vs zH & Penanganan Carry Over',
            N'Identifikasi dokumen SND tanpa pasangan di bulan terpilih sebagai CARRY OVER dari periode sebelumnya maupun keterlambatan posting ZH.',
            N'review',    N'Urgent', 18.0, '2026-12-22', 80,  9),
        (N'RECON-10', N'Optimalisasi Query Dashboard dengan Tabel Rollup & Cache Filter',
            N'Implementasi konsep tabel rollup untuk mempercepat dashboard rekonsiliasi saldo & transaksi serta local persistence filter Cabang/Region.',
            N'in-progress', N'High', 24.0, '2026-12-28', 60, 10),
        (N'RECON-11', N'Integrasi ZH Principal Interface (GR, GIR, GI, RTU & Stock Posting)',
            N'Finalisasi pipeline data ZestHub dari principal interface (Stock In GR/GIR, Stock Out GI/RTU, dan Beginning/Closing Stock Posting Date).',
            N'in-progress', N'Urgent', 28.0, '2026-12-30', 50, 11),
        (N'RECON-12', N'Detail Modal GAP Transaksi, Analisis Adjustment & Copy Queue',
            N'Membuat modal detail GAP per kolom tabel Rekonsiliasi Transaksi, analisis nilai adjustment stock, dan tombol extract/copy message queue upload.',
            N'in-progress', N'High', 16.0, '2027-01-05', 45, 12),
        (N'RECON-13', N'Filter Business Unit & Dashboard Transaksi POV SKU / POV Document',
            N'Penambahan filter Business Unit dan penyempurnaan tampilan Dashboard Stock Balance, Stock Transaction POV SKU, dan POV Document.',
            N'todo',      N'Medium', 18.0, '2027-01-12', 10, 13),
        (N'RECON-14', N'Algoritma opening_stock_snd & closing_stock_snd Berantai Lintas Tanggal',
            N'Penambahan kolom upload_stock_snd & opening_stock_snd serta implementasi algoritma estafet stok akhir hari sebelumnya menjadi opening hari berikutnya.',
            N'todo',      N'High',   16.0, '2027-01-18', 0,  14)
    ) AS t(task_code, title, description, status, priority, est_hours, due_date, progress, sort_order)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.workspace_project_tasks existing WHERE existing.task_code = t.task_code
    );
END
GO

-- ============================================================================
-- 5. Seed Documentation (dbo.workspace_documents & workspace_document_versions)
--    Menggunakan doc_type FK BIGINT ke dbo.workspace_document_type
-- ============================================================================
DECLARE @now5 DATETIME2(0) = SYSDATETIME();
DECLARE @userIdDoc BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @projectIdDoc BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-RECON');
DECLARE @brdTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'brd');
DECLARE @fsdTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'fsd');
DECLARE @prdTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'prd');
DECLARE @erdTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'erd');
DECLARE @blpTypeId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_document_type WHERE slug = N'blueprint');

IF @projectIdDoc IS NOT NULL AND @brdTypeId IS NOT NULL
BEGIN
    DECLARE @brdReconHtml NVARCHAR(MAX) = N'<div class="brd-table-document">

    <!-- 1. Metadata Dokumen -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Informasi &amp; Metadata Dokumen</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">Nomor Dokumen</th>
                    <td class="w-25 font-monospace fw-bold text-primary">BRD-RECON-01</td>
                    <th class="w-25 bg-light text-secondary">Tanggal Disetujui</th>
                    <td class="w-25 font-monospace text-dark">10 November 2026 (Rev. Weekly Meeting 09/11/2026)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Judul Dokumen</th>
                    <td colspan="3" class="fw-bold text-dark">
                        Dashboard Report &amp; Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend (Saldo, Nilai, &amp; Transaksi Dokumen)
                    </td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Referensi Change Request</th>
                    <td class="font-monospace fw-bold text-success">CR-202609-003 (Rev. 2.5 - Approved)</td>
                    <th class="bg-light text-secondary">Proyek Portofolio</th>
                    <td class="fw-semibold text-dark">Reconciliation Inventory (Logistik &amp; ERP)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Penyusun (Author)</th>
                    <td>Teguh Priyadi (Application Support Specialist)</td>
                    <th class="bg-light text-secondary">Sponsor Bisnis</th>
                    <td>Roymond (Chief of Staff / COS &amp; Logistics Sponsor) &amp; Adrian Danar W. (PMO)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Target Environment</th>
                    <td><span class="badge bg-dark">Production Active</span></td>
                    <th class="bg-light text-secondary">Status Dokumen</th>
                    <td><span class="badge bg-success">v2.5 - Weekly Alignment Approved</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 2. Executive Summary & Evaluasi Proses -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Ringkasan Eksekutif &amp; Evaluasi Proses Bisnis</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 2.1: Matriks Evaluasi Proses Rekonsiliasi (Kondisi Eksisting As-Is vs Solusi Baru To-Be)</h6>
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
                        <td class="fw-semibold">Media &amp; Alat Rekonsiliasi</td>
                        <td>Spreadsheet Excel raksasa (&gt;25 MB) dengan 11 sheet kerja terpisah yang dikompilasi manual.</td>
                        <td><strong class="text-success">Dashboard Portal Terpusat</strong> dengan automated cross-system reconciliation engine.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td class="fw-semibold">Durasi Siklus Rekonsiliasi</td>
                        <td>Membutuhkan <strong>7 - 10 hari kerja</strong> setiap penutupan buku bulanan (<em>month-end closing</em>).</td>
                        <td><strong class="text-success">Hitungan Menit (On-demand Batch)</strong>, mempercepat closing bulanan hingga 90%.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">3</td>
                        <td class="fw-semibold">Cakupan Data &amp; Siklus Waktu</td>
                        <td>Mencoba rekonsiliasi harian namun gap fluktuatif sangat tinggi akibat selisih waktu posting transaksi di jalan.</td>
                        <td><strong class="text-success">Rekonsiliasi Bulanan Penuh (Monthly Analysis)</strong> berbasis cut-off akhir bulan <strong>September &amp; Oktober 2026</strong>.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">4</td>
                        <td class="fw-semibold">Cakupan Jaringan Distribusi</td>
                        <td>23 Cabang Distributor Nasional Unilever Indonesia dengan evaluasi stok &gt; <strong>Rp 1,2 Triliun</strong>.</td>
                        <td><strong class="text-success">Konsolidasi Multi-Cabang Terpadu</strong> dengan kemampuan filter regional dan summary GAP per transaksi.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div>
            <h6 class="fw-bold text-primary mb-2">Tabel 2.2: Multi-Source Inventory Reconciliation Matrix (4 Core Systems)</h6>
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
                        <td><span class="badge bg-success px-2 py-1">DML</span></td>
                        <td class="fw-semibold">Fisik Gudang Distributor</td>
                        <td><span class="font-monospace fw-bold">87.340.060 PCS</span><br><small class="text-muted">Rp 139.184.754.909</small></td>
                        <td><strong>Ground Truth</strong>: Hasil sensus fisik nyata di 23 gudang distributor pada cut-off stock opname bulanan.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td><span class="badge bg-primary px-2 py-1">SND</span></td>
                        <td class="fw-semibold">Principal Unilever (ULI)</td>
                        <td><span class="font-monospace fw-bold">87.340.060 PCS</span><br><small class="text-muted">Rp 139.184.754.909</small></td>
                        <td><strong>Base Acuan Komersial</strong>: Catatan persediaan resmi sistem principal Unilever Indonesia.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">3</td>
                        <td><span class="badge bg-info text-dark px-2 py-1">ZestHub (zH)</span></td>
                        <td class="fw-semibold">ERP Backend Distributor</td>
                        <td><span class="font-monospace fw-bold text-danger">89.493.302 PCS</span><br><small class="text-danger fw-bold">(Defisit -2.153.242 PCS)</small></td>
                        <td><strong>Catatan Operasional Distributor</strong>: Report Stock on Posting Date; selisih lebih tinggi karena keterlambatan pengeluaran.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">4</td>
                        <td><span class="badge bg-secondary px-2 py-1">Odoo ERP</span></td>
                        <td class="fw-semibold">Financial Layer (Buku Besar)</td>
                        <td><span class="font-monospace fw-bold">GL Account 14000420</span><br><small class="text-muted">Rp 139.543.663.510</small></td>
                        <td><strong>Financial General Ledger</strong>: Akun persediaan barang jadi (<em>Finish Goods</em>) pada buku besar akuntansi Odoo.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Gap Analysis, Aturan Mutasi, & Dependensi Transaksi -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Gap Analysis, Aturan Mutasi, &amp; Dependensi Transaksi (Keputusan Weekly Meeting)</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 3.1: Matriks Gap Analysis Dokumen SND &amp; Dampak Carry-Over Lintas Periode (September &amp; Oktober 2026)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 20%;">Kategori Masalah</th>
                        <th style="width: 25%;">Akar Masalah (Root Cause)</th>
                        <th style="width: 25%;">Dampak September 2026 (N)</th>
                        <th style="width: 25%;">Realisasi Oktober 2026 (N+1) &amp; Carry-Over</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center fw-bold">1</td>
                        <td class="fw-bold text-danger">Kendala Master Data (SKU Lag)</td>
                        <td>Dokumen transaksi SND menggunakan SKU/barcode baru yang belum terpetakan di master data zH.</td>
                        <td>Transaksi SND pending di September, memunculkan selisih <span class="badge bg-warning text-dark">Unmapped SKU</span>.</td>
                        <td>Master data dimapping pada awal Oktober; transaksi otomatis terbukukan di Oktober 2026 (<em>carry-over catch up</em>).</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td class="fw-bold text-warning text-dark">Ketergantungan Stok (Dependencies)</td>
                        <td>Dokumen pengeluaran (GI DO) SND terbit sebelum dokumen penerimaan (GR PO) tuntas diproses di ERP zH.</td>
                        <td>zH menolak transaksi pengeluaran karena saldo stok belum tercatat tersedia pada lini waktu tersebut (<em>dependency lock</em>).</td>
                        <td>Transaksi pengeluaran diproses di Oktober setelah GR PO diselesaikan. Engine menandai sebagai <span class="badge bg-info text-dark">GAP: Stock Dependency</span>.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">3</td>
                        <td class="fw-bold text-primary">Penghapusan Tampilan Daily (Monthly Focus)</td>
                        <td>Perbedaan jam cut-off harian dan pergerakan barang dalam perjalanan (goods in transit) menyebabkan gap harian fluktuatif semu.</td>
                        <td>Analisa harian menghasilkan false alarm selisih masif yang membingungkan tim lapangan.</td>
                        <td><strong>Keputusan Weekly Meeting</strong>: Tampilan harian dihapus; analisa difokuskan 100% pada <strong>Monthly Reconciliation</strong> September &amp; Oktober 2026.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 3.2: Standarisasi Alur Mutasi: Penggabungan Adjustment ke INBOUND &amp; OUTBOUND (Check Point 4 &amp; 5)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 15%;" class="text-center">Grup Utama</th>
                        <th style="width: 18%;">Tipe Transaksi</th>
                        <th style="width: 12%;" class="text-center">Arah Saldo</th>
                        <th style="width: 30%;">Penjelasan Alur &amp; Integrasi Adjustment</th>
                        <th style="width: 25%;">Kolom GAP Terkait</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td rowspan="3" class="fw-bold text-success text-center align-middle bg-success-subtle">INBOUND<br><small>(Barang Masuk)</small></td>
                        <td><strong>GR PO</strong> (Penerimaan PO)</td>
                        <td class="text-center fw-bold text-success">+ Tambah Saldo</td>
                        <td>Penerimaan barang dari pabrik Unilever. Mencocokkan No PO &amp; Surat Jalan ULI.</td>
                        <td rowspan="3" class="text-center align-middle fw-bold text-success bg-success-subtle">
                            <strong>GAP INBOUND</strong><br>
                            <small class="text-muted">(SND vs zH Inbound)</small>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>GIR</strong> (Retur Pelanggan)</td>
                        <td class="text-center fw-bold text-success">+ Tambah Saldo</td>
                        <td>Penerimaan retur barang dari toko/outlet. Wajib referensi Faktur Penjualan asal.</td>
                    </tr>
                    <tr>
                        <td><strong class="text-success">ADJUSTMENT GAIN</strong> (Opname Lebih)</td>
                        <td class="text-center fw-bold text-success">+ Tambah Saldo</td>
                        <td><strong>Disatukan ke Inbound</strong>: Penyesuaian stok fisik lebih hasil opname gudang, STO In, dan PPI Gain.</td>
                    </tr>
                    <tr>
                        <td rowspan="3" class="fw-bold text-danger text-center align-middle bg-danger-subtle">OUTBOUND<br><small>(Barang Keluar)</small></td>
                        <td><strong>GI Sales</strong> (Pengiriman DO)</td>
                        <td class="text-center fw-bold text-danger">- Kurang Saldo</td>
                        <td>Pengeluaran barang untuk pengiriman ke toko/retailer. Wajib sinkron dengan Delivery Order.</td>
                        <td rowspan="3" class="text-center align-middle fw-bold text-danger bg-danger-subtle">
                            <strong>GAP OUTBOUND</strong><br>
                            <small class="text-muted">(SND vs zH Outbound)</small>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>RTV / GRR</strong> (Retur ke Vendor)</td>
                        <td class="text-center fw-bold text-danger">- Kurang Saldo</td>
                        <td>Pengiriman retur barang rusak/kedaluwarsa ke principal Unilever (RTU status Approved).</td>
                    </tr>
                    <tr>
                        <td><strong class="text-danger">ADJUSTMENT LOSS</strong> (Opname Kurang)</td>
                        <td class="text-center fw-bold text-danger">- Kurang Saldo</td>
                        <td><strong>Disatukan ke Outbound</strong>: Penyesuaian stok fisik kurang, STO Out, PPI Loss, dan kerusakan barang.</td>
                    </tr>
                </tbody>
            </table>
            <div class="alert alert-secondary py-2 px-3 mt-2 mb-0 small">
                <i class="bi bi-info-circle me-1 text-primary"></i> <strong>Catatan Check Point 5:</strong> Kolom <code>Transaction GAP</code> dihapus dari struktur tabel karena informasi selisih telah terwakili secara akurat pada <code>GAP INBOUND</code> dan <code>GAP OUTBOUND</code>, sehingga tidak terjadi redundansi data.
            </div>
        </div>
    </div>

    <!-- 4. Spesifikasi Widget & Mockup Komponen Dashboard -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Widget &amp; Mockup Komponen Antarmuka Dashboard (Check Point 2, 4, 5, 6)</h4>

        <div class="mb-4">
            <h6 class="fw-bold text-primary mb-2">Tabel 4.1: Spesifikasi Mockup Widget "Summary GAP Transaksi &amp; Counting Dokumen Terdampak" (Check Point 2)</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 15%;">Grup Transaksi</th>
                            <th style="width: 20%;">Jenis Transaksi</th>
                            <th style="width: 15%;" class="text-end">Kuantitas SND</th>
                            <th style="width: 15%;" class="text-end">Kuantitas zH</th>
                            <th style="width: 15%;" class="text-end">Variance (GAP)</th>
                            <th style="width: 20%;" class="text-center">Counting Dokumen Terdampak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td rowspan="3" class="fw-bold text-success bg-success-subtle align-middle text-center">INBOUND</td>
                            <td>GR PO (Penerimaan Principal)</td>
                            <td class="text-end font-monospace">4.250.000</td>
                            <td class="text-end font-monospace">4.242.000</td>
                            <td class="text-end font-monospace text-danger fw-bold">-8.000 PCS</td>
                            <td class="text-center"><span class="badge bg-danger rounded-pill px-2.5 py-1 font-monospace">5 Dokumen Pending</span></td>
                        </tr>
                        <tr>
                            <td>GIR (Retur Toko/Customer)</td>
                            <td class="text-end font-monospace">185.000</td>
                            <td class="text-end font-monospace">185.000</td>
                            <td class="text-end font-monospace text-success fw-bold">0 (Balanced)</td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 font-monospace">0 (Reconciled)</span></td>
                        </tr>
                        <tr>
                            <td>Adjustment Gain (Fisik Lebih / STO In)</td>
                            <td class="text-end font-monospace">12.500</td>
                            <td class="text-end font-monospace">12.000</td>
                            <td class="text-end font-monospace text-warning fw-bold">-500 PCS</td>
                            <td class="text-center"><span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 font-monospace">1 Dokumen BA Opname</span></td>
                        </tr>
                        <tr class="table-success fw-bold">
                            <td colspan="2">TOTAL INBOUND</td>
                            <td class="text-end font-monospace">4.447.500</td>
                            <td class="text-end font-monospace">4.439.000</td>
                            <td class="text-end font-monospace text-danger">-8.500 PCS</td>
                            <td class="text-center text-danger font-monospace">6 Dokumen Terdampak</td>
                        </tr>
                        <tr>
                            <td rowspan="3" class="fw-bold text-danger bg-danger-subtle align-middle text-center">OUTBOUND</td>
                            <td>GI Sales (Delivery Order Penjualan)</td>
                            <td class="text-end font-monospace">5.120.000</td>
                            <td class="text-end font-monospace">5.098.500</td>
                            <td class="text-end font-monospace text-danger fw-bold">-21.500 PCS</td>
                            <td class="text-center"><span class="badge bg-danger rounded-pill px-2.5 py-1 font-monospace">12 Dokumen Pending DO</span></td>
                        </tr>
                        <tr>
                            <td>RTV / GRR (Retur ke Vendor)</td>
                            <td class="text-end font-monospace">45.000</td>
                            <td class="text-end font-monospace">43.200</td>
                            <td class="text-end font-monospace text-danger fw-bold">-1.800 PCS</td>
                            <td class="text-center"><span class="badge bg-danger rounded-pill px-2.5 py-1 font-monospace">2 Dokumen Pending Klaim</span></td>
                        </tr>
                        <tr>
                            <td>Adjustment Loss (Fisik Kurang / Rusak)</td>
                            <td class="text-end font-monospace">8.200</td>
                            <td class="text-end font-monospace">7.600</td>
                            <td class="text-end font-monospace text-warning fw-bold">-600 PCS</td>
                            <td class="text-center"><span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 font-monospace">1 Dokumen BA Kerusakan</span></td>
                        </tr>
                        <tr class="table-danger fw-bold">
                            <td colspan="2">TOTAL OUTBOUND</td>
                            <td class="text-end font-monospace">5.173.200</td>
                            <td class="text-end font-monospace">5.149.300</td>
                            <td class="text-end font-monospace text-danger">-23.900 PCS</td>
                            <td class="text-center text-danger font-monospace">15 Dokumen Terdampak</td>
                        </tr>
                        <tr class="table-dark fw-bold">
                            <td colspan="2" class="text-uppercase">KONSOLIDASI SELISIH TRANSAKSI</td>
                            <td class="text-end font-monospace">9.620.700</td>
                            <td class="text-end font-monospace">9.588.300</td>
                            <td class="text-end font-monospace text-warning">-32.400 PCS</td>
                            <td class="text-center text-warning font-monospace">21 Total Dokumen Selisih</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <small class="text-muted mt-1 d-block">
                * Catatan Pengembang: Mengklik pada badge counting dokumen terdampak akan membuka modal pop-up yang menyajikan rincian nomor dokumen, tanggal posting, kode SKU, dan status approval.
            </small>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 4.2: Mockup Layout Wireframe Matriks Transaksi (21 Kolom Baru - Tanpa Transaction GAP)</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle text-center text-nowrap mb-0" style="font-size: 0.775rem;">
                    <thead class="table-secondary">
                        <tr>
                            <th rowspan="2" class="align-middle bg-light">Branch</th>
                            <th rowspan="2" class="align-middle bg-light">SKU &amp; Deskripsi</th>
                            <th colspan="3" class="bg-primary text-white">Beginning Stock</th>
                            <th colspan="7" class="bg-success text-white">INBOUND (Barang Masuk)</th>
                            <th colspan="7" class="bg-warning text-dark">OUTBOUND (Barang Keluar)</th>
                            <th colspan="3" class="bg-dark text-white">Closing Stock</th>
                        </tr>
                        <tr>
                            <th>SND</th><th>zH</th><th>GAP</th>
                            <th>GR PO (SND)</th><th>GR PO (zH)</th>
                            <th>GIR (SND)</th><th>GIR (zH)</th>
                            <th>ADJ GAIN (SND)</th><th>ADJ GAIN (zH)</th>
                            <th class="bg-success-subtle text-success fw-bold">GAP INBOUND</th>
                            <th>GI (SND)</th><th>GI (zH)</th>
                            <th>RTV (SND)</th><th>RTV (zH)</th>
                            <th>ADJ LOSS (SND)</th><th>ADJ LOSS (zH)</th>
                            <th class="bg-danger-subtle text-danger fw-bold">GAP OUTBOUND</th>
                            <th>SND</th><th>zH</th><th>GAP CLOSING</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-bold text-start">W3206 - ULI DEPOK GT</td>
                            <td class="text-start">20281077 - RINSO MOLTO ULTRA 770G</td>
                            <td>12.500</td><td>12.500</td><td class="text-success fw-bold">0</td>
                            <td>3.000</td><td>3.000</td><td>500</td><td>500</td><td>0</td><td>0</td><td class="text-success fw-bold">0</td>
                            <td>2.800</td><td>2.800</td><td>100</td><td>100</td><td>0</td><td>0</td><td class="text-success fw-bold">0</td>
                            <td>13.100</td><td>13.100</td><td class="text-success fw-bold">0 (MATCH)</td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-start">W3312 - ULI PURWOKERTO GT</td>
                            <td class="text-start">20167234 - SUNLIGHT JERUK NIPIS 755ML</td>
                            <td>8.400</td><td>8.400</td><td class="text-success fw-bold">0</td>
                            <td>2.500</td><td>2.000</td><td>200</td><td>200</td><td>0</td><td>0</td><td class="text-danger fw-bold">-500 (PO Lag)</td>
                            <td>1.800</td><td>1.800</td><td>50</td><td>50</td><td>0</td><td>600</td><td class="text-warning fw-bold">+600 (Loss zH)</td>
                            <td>9.250</td><td>8.150</td><td class="text-danger fw-bold">-1.100 (GAP)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="alert alert-info py-2 px-3 mt-2 mb-0 small">
                <i class="bi bi-check2-circle text-primary me-1"></i> <strong>Penyederhanaan Kolom:</strong> Kolom Transaction GAP yang sebelumnya berada di antara OUTBOUND dan Closing Stock telah resmi dihapus untuk mengoptimalkan ruang tampilan dan kecepatan analisis auditor.
            </div>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">Tabel 4.3: Matriks Parameter Filter Toolbar (Monthly Reconciliation Focus)</h6>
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
                        <td><code>September 2026</code> &amp; <code>Oktober 2026</code></td>
                        <td>Menyaring data bulanan closing resmi. Mode harian (<em>Daily View</em>) dihilangkan guna mencegah distorsi gap cut-off.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">2</td>
                        <td><strong>Metode Rekonsiliasi</strong></td>
                        <td><code>Rekonsiliasi Transaksi (Doc vs Doc)</code> vs <code>Rekonsiliasi Saldo (Qty &amp; Value)</code></td>
                        <td>Berpindah antara matriks 21 kolom pergerakan mutasi SKU atau ringkasan saldo komparasi akhir.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">3</td>
                        <td><strong>Filter Wilayah &amp; Cabang</strong></td>
                        <td>Semua Region / 23 Cabang Distributor ULI</td>
                        <td>Memungkinkan isolasi cabang tunggal untuk audit lokal atau konsolidasi nasional bagi manajemen pusat.</td>
                    </tr>
                    <tr>
                        <td class="text-center fw-bold">4</td>
                        <td><strong>Separasi Kuantitas &amp; Nilai</strong></td>
                        <td><code>Mode Kuantitas (Qty Pcs)</code> vs <code>Mode Nilai (Valuasi Rp)</code></td>
                        <td>Pemisahan view agar pengguna operasional dapat fokus pada fisik pcs, dan auditor finance pada nilai rupiah MAP.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Aturan Bisnis & Formula Perhitungan Matematis -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Aturan Bisnis &amp; Formula Perhitungan Matematis (Revisi Alur Mutasi)</h4>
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
                    <td class="fw-semibold text-primary">Ekstraksi Saldo Awal &amp; Saldo Akhir (Beginning &amp; Ending Stock)</td>
                    <td>
                        <strong class="text-success">Data Snapshot Riil</strong>:<br>
                        <strong>SND (ULI)</strong> diambil dari <strong>Report Stock Distributor</strong> (kolom <code>Beginning Stock</code> &amp; <code>Ending Stock</code>); sedangkan <strong>zH Backend</strong> diambil dari <strong>Report Stock on Posting Date</strong> (kolom <code>Beginning Stock</code> &amp; <code>Ending Stock</code>).
                    </td>
                    <td>Saldo awal dan saldo akhir diekstrak secara faktual langsung dari berkas laporan resmi kedua sistem pada saat cut-off tanggal posting bulanan.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">2</td>
                    <td class="fw-semibold">Persamaan Saldo Akhir Berjalan (Ending Balance Equation)</td>
                    <td>
                        <code>Ending = Beginning + Total Inbound - Total Outbound</code><br><small class="text-muted">Sumber mutasi: <strong>SND</strong> (Primary/Secondary Sales, GIR/RTV ULI, <em>SND Adjustment &amp; Audit Trail CSV</em>) vs <strong>zH</strong> (<em>Report Stock on Posting Date</em> &amp; <em>zH Movement Excel</em>).</small><br>
                        <small class="text-muted">• Total Inbound = GR PO + GIR + ADJ GAIN<br>• Total Outbound = GI Sales + RTV + ADJ LOSS</small>
                    </td>
                    <td>Memverifikasi konsistensi saldo akhir berjalan terhadap seluruh mutasi barang masuk dan barang keluar yang terjadi selama periode evaluasi.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">3</td>
                    <td class="fw-semibold">Penentuan Variance GAP Saldo &amp; Mutasi</td>
                    <td>
                        <code>GAP Ending = Ending zH - Ending SND</code><br>
                        <code>GAP INBOUND = Inbound zH - Inbound SND</code><br>
                        <code>GAP OUTBOUND = Outbound zH - Outbound SND</code>
                    </td>
                    <td>
                        Hasil 0 menandakan seimbang (MATCH); hasil positif/negatif langsung mengidentifikasi apakah selisih berasal dari Inbound (PO/Retur/Gain) atau Outbound (DO/RTV/Loss).
                    </td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">4</td>
                    <td class="fw-semibold">Valuasi Persediaan (Inventory Valuation)</td>
                    <td><code>Nilai Persediaan (Rp) = Total Kuantitas (PCS) × Moving Average Price (MAP)</code></td>
                    <td>Menentukan nilai rupiah persediaan komersial untuk rekonsiliasi ke General Ledger Odoo Akun <code>14000420</code>.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">5</td>
                    <td class="fw-semibold">Toleransi Pembulatan (Variance Threshold)</td>
                    <td><code>|Selisih Nilai| ≤ Rp 1.000</code></td>
                    <td>Selisih nilai rupiah ≤ Rp 1.000 akibat pembulatan desimal atau konversi satuan dikategorikan sebagai <span class="badge bg-light text-dark border">ROUNDING MATCH</span>.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">6</td>
                    <td class="fw-semibold">Pengecualian Barang Hadiah (Gift ULI)</td>
                    <td><code>Stok Komersial = Total Stok Fisik - Stok Barang Hadiah (Gift)</code></td>
                    <td>Produk ber-flag Hadiah / Promo ULI tanpa nilai komersial dipisahkan agar tidak mendistorsi valuasi buku besar akuntansi.</td>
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
                    <th style="width: 15%;">Import Raw Data</th>
                    <th style="width: 15%;">Analisis GAP</th>
                    <th style="width: 15%;">Export Excel</th>
                    <th style="width: 15%;">Approval Rekon</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-start fw-semibold">Logistics Staff / Admin Cabang</td>
                    <td><span class="badge bg-success">Viewer</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                    <td><span class="badge bg-info text-dark">Cabang Sendiri</span></td>
                    <td><span class="badge bg-primary">Cabang Sendiri</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                </tr>
                <tr>
                    <td class="text-start fw-semibold">Application Support Specialist</td>
                    <td><span class="badge bg-dark">Administrator</span></td>
                    <td><span class="badge bg-success">Full Akses</span></td>
                    <td><span class="badge bg-success">Nasional</span></td>
                    <td><span class="badge bg-primary">Full Ekspor</span></td>
                    <td><span class="badge bg-info text-dark">Verifikator</span></td>
                </tr>
                <tr>
                    <td class="text-start fw-semibold">ERP zH Lead / Functional Lead</td>
                    <td><span class="badge bg-dark">Reviewer</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                    <td><span class="badge bg-success">Nasional</span></td>
                    <td><span class="badge bg-primary">Full Ekspor</span></td>
                    <td><span class="badge bg-warning text-dark">Reviewer</span></td>
                </tr>
                <tr>
                    <td class="text-start fw-semibold">Head of PMO / Project Sponsor</td>
                    <td><span class="badge bg-dark">Executive</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                    <td><span class="badge bg-success">Monitoring</span></td>
                    <td><span class="badge bg-primary">Ringkasan</span></td>
                    <td><span class="badge bg-success">Approver</span></td>
                </tr>
                <tr>
                    <td class="text-start fw-semibold">Finance &amp; Accounting Manager</td>
                    <td><span class="badge bg-dark">Approver</span></td>
                    <td><span class="badge bg-secondary">-</span></td>
                    <td><span class="badge bg-success">Audit GL</span></td>
                    <td><span class="badge bg-primary">Laporan Keuangan</span></td>
                    <td><span class="badge bg-success">Final Sign-off</span></td>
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
                    <td class="align-bottom pb-2">
                        <strong>Teguh Priyadi</strong><br>
                        <small class="text-muted">App Support Specialist</small><br>
                        <span class="badge bg-success-subtle text-success border border-success mt-1">Disusun: 10/11/2026</span>
                    </td>
                    <td class="align-bottom pb-2">
                        <strong>Susy Aryani</strong><br>
                        <small class="text-muted">ERP zH Lead</small><br>
                        <span class="badge bg-success-subtle text-success border border-success mt-1">Ditinjau: 10/11/2026</span>
                    </td>
                    <td class="align-bottom pb-2">
                        <strong>Adrian Danar Wibisono</strong><br>
                        <small class="text-muted">Head of PMO</small><br>
                        <span class="badge bg-success-subtle text-success border border-success mt-1">Disetujui: 10/11/2026</span>
                    </td>
                    <td class="align-bottom pb-2">
                        <strong>Roymond</strong><br>
                        <small class="text-muted">Logistics Sponsor / COS</small><br>
                        <span class="badge bg-success-subtle text-success border border-success mt-1">Disahkan: 10/11/2026</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</div>';

    IF EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'BRD-RECON-01')
    BEGIN
        UPDATE dbo.workspace_documents
        SET project_id     = @projectIdDoc,
            doc_type       = @brdTypeId,
            title          = N'Dashboard Report & Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend',
            latest_version = N'v2.5.0',
            status         = N'Approved',
            content_mode   = N'cms',
            content_body   = @brdReconHtml,
            updated_at     = @now5
        WHERE doc_code = N'BRD-RECON-01';
    END
    ELSE
    BEGIN
        INSERT INTO dbo.workspace_documents (
            project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at
        )
        VALUES (
            @projectIdDoc,
            @brdTypeId,
            N'BRD-RECON-01',
            N'Dashboard Report & Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend',
            N'v2.5.0',
            N'Approved',
            N'cms',
            @brdReconHtml,
            @userIdDoc,
            @now5,
            @now5
        );
    END
END

IF @projectIdDoc IS NOT NULL AND @fsdTypeId IS NOT NULL
BEGIN
    DECLARE @fsdReconHtml NVARCHAR(MAX) = N'<div class="fsd-table-document prose max-w-none prose-sm text-justify">

    <!-- 1. Document Information & Traceability -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Document Information &amp; Traceability</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">FSD Code</th>
                    <td class="w-25 font-monospace fw-bold text-success">FSD-RECON-01</td>
                    <th class="w-25 bg-light text-secondary">Tanggal Disetujui</th>
                    <td class="w-25 font-monospace text-dark">10 November 2026 (Rev. Weekly Meeting)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Judul Dokumen</th>
                    <td colspan="3" class="fw-bold text-dark">
                        Functional Specification Document - Dashboard &amp; Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend
                    </td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Referensi BRD</th>
                    <td class="font-monospace fw-bold text-primary">BRD-RECON-01 (v2.5 - Weekly Alignment)</td>
                    <th class="bg-light text-secondary">Referensi Change Request</th>
                    <td class="font-monospace text-dark fw-bold">CR-202609-003</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Status FSD</th>
                    <td><span class="badge bg-success">Approved for Developer Implementation</span></td>
                    <th class="bg-light text-secondary">Target Environment</th>
                    <td><span class="badge bg-dark">Production (Portal ITMS)</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 2. System Architecture & Processing Pipeline -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. System Architecture &amp; Processing Pipeline (Monthly Ingestion Batch)</h4>
        <p>
            Engine rekonsiliasi inventory beroperasi dengan arsitektur <em>Modular Monolith Service Layer</em> berkinerja tinggi. Pipeline data difokuskan 100% pada <strong>Monthly Reconciliation Ingestion</strong> untuk menganalisis data cut-off <strong>September 2026</strong> dan <strong>Oktober 2026</strong> pada 23 cabang distributor:
        </p>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 20%;">Komponen Pipeline</th>
                        <th style="width: 25%;">Service Layer Laravel</th>
                        <th style="width: 25%;">Sumber Data &amp; Frekuensi</th>
                        <th style="width: 30%;">Keluaran &amp; Integritas Data</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Ingestion SND Monthly</strong></td>
                        <td><code>SndParserService</code></td>
                        <td><strong>Report Stock Distributor</strong> SND (Beginning/Ending), serta data mutasi Inbound/Outbound &amp; <em>SND Adjustment/Audit Trail CSV</em></td>
                        <td>Staging saldo awal, mutasi bulanan, dan saldo akhir per SKU.</td>
                    </tr>
                    <tr>
                        <td><strong>Ingestion zH Monthly</strong></td>
                        <td><code>ZhReportParserService</code></td>
                        <td><strong>Report Stock on Posting Date</strong> zH Backend (Beginning/Ending, Inbound, Outbound) &amp; <strong>zH Movement Excel (Posting Date)</strong> (Adjustment/STO)</td>
                        <td>Staging saldo persediaan distributor &amp; mutasi dokumen ERP.</td>
                    </tr>
                    <tr>
                        <td><strong>Variance Counter Engine</strong></td>
                        <td><code>InventoryReconciliationService</code></td>
                        <td>Cross-system Matching Engine</td>
                        <td>Kalkulasi GAP Inbound, GAP Outbound, dan Counting Dokumen Terdampak.</td>
                    </tr>
                    <tr>
                        <td><strong>Financial GL Connector</strong></td>
                        <td><code>OdooAccountingBridge</code></td>
                        <td>Akun Buku Besar Odoo <code>14000420</code></td>
                        <td>Verifikasi keselarasan laporan keuangan dan audit trail penyesuaian.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="alert alert-secondary py-2 px-3 mt-2 mb-0 small">
            <i class="bi bi-x-circle text-danger me-1"></i> <strong>Deprecasi Mode Daily:</strong> Sesuai hasil weekly meeting, pipeline harian (daily view) dinonaktifkan dari antarmuka karena gap harian tidak mencerminkan selisih riil fisik melainkan fluktuasi cut-off timing jam kerja.
        </div>
    </div>

    <!-- 3. Spesifikasi Fungsional Aliran Transaksi & Data Grouping -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Spesifikasi Fungsional Data Grouping (Inbound vs Outbound)</h4>

        <p>
            Struktur mutasi mengintegrasikan seluruh penyesuaian stok (<em>Stock Adjustment</em>) ke dalam 2 kelompok utama: <strong>INBOUND</strong> (untuk penyesuaian lebih) dan <strong>OUTBOUND</strong> (untuk penyesuaian kurang). Kolom <code>Transaction GAP</code> dihapus untuk mencegah redundansi.
        </p>

        <!-- Inbound Table -->
        <div class="mb-3">
            <h6 class="fw-bold text-success mb-2"><i class="bi bi-box-arrow-in-down me-1"></i>3.1. Grup Transaksi Inbound (Barang Masuk / Penambahan Saldo)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 12%;">Kode Field</th>
                        <th style="width: 25%;">Kategori Transaksi</th>
                        <th style="width: 20%;">Sumber SND</th>
                        <th style="width: 20%;">Pencatatan zH</th>
                        <th style="width: 23%;">Logika Counting Dokumen Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>in_gr_po</code></td>
                        <td>Goods Receipt Purchase Order</td>
                        <td>Penerimaan PO Principal ULI</td>
                        <td>Dokumen GR Gudang zH</td>
                        <td>Counting dokumen PO yang sudah terbit di SND namun belum di-posting di zH (<em>Pending GR PO</em>).</td>
                    </tr>
                    <tr>
                        <td><code>in_gir</code></td>
                        <td>Goods Inward Return (Retur Toko)</td>
                        <td>Persetujuan Retur ULI</td>
                        <td>Customer Return zH</td>
                        <td>Counting Surat Jalan Retur toko yang belum mendapat approval fisik di gudang.</td>
                    </tr>
                    <tr>
                        <td><code class="text-success fw-bold">in_adj_gain</code></td>
                        <td><strong>Stock Adjustment Gain (Opname Lebih)</strong></td>
                        <td>BA Selisih Lebih ULI</td>
                        <td>Adjustment Plus / STO In zH</td>
                        <td>Counting Berita Acara (BA) penyesuaian fisik lebih yang pending posting.</td>
                    </tr>
                    <tr class="table-success fw-bold">
                        <td><code>in_gap</code></td>
                        <td colspan="4">Formula GAP INBOUND = <code>Total Inbound zH - Total Inbound SND</code> (Rupiah = <code>in_gap × MAP</code>)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Outbound Table -->
        <div class="mb-3">
            <h6 class="fw-bold text-danger mb-2"><i class="bi bi-box-arrow-up me-1"></i>3.2. Grup Transaksi Outbound (Barang Keluar / Pengurangan Saldo)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 12%;">Kode Field</th>
                        <th style="width: 25%;">Kategori Transaksi</th>
                        <th style="width: 20%;">Sumber SND</th>
                        <th style="width: 20%;">Pencatatan zH</th>
                        <th style="width: 23%;">Logika Counting Dokumen Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>out_gi_sales</code></td>
                        <td>Goods Issue DO Penjualan</td>
                        <td>Faktur Penjualan SND</td>
                        <td>Delivery Order / GI zH</td>
                        <td>Counting Surat Jalan / DO yang belum membentuk faktur penjualan di SND (<em>Pending DO</em>).</td>
                    </tr>
                    <tr>
                        <td><code>out_rtv</code></td>
                        <td>Return to Vendor (RTV / GRR)</td>
                        <td>Approval Klaim RTV ULI</td>
                        <td>Dokumen Pengiriman RTV zH</td>
                        <td>Counting dokumen barang retur rusak yang pending sign-off principal Unilever.</td>
                    </tr>
                    <tr>
                        <td><code class="text-danger fw-bold">out_adj_loss</code></td>
                        <td><strong>Stock Adjustment Loss (Opname Kurang)</strong></td>
                        <td>BA Selisih Kurang ULI</td>
                        <td>Adjustment Minus / STO Out zH</td>
                        <td>Counting Berita Acara kehilangan/kerusakan barang yang belum tervalidasi.</td>
                    </tr>
                    <tr class="table-danger fw-bold">
                        <td><code>out_gap</code></td>
                        <td colspan="4">Formula GAP OUTBOUND = <code>Total Outbound zH - Total Outbound SND</code> (Rupiah = <code>out_gap × MAP</code>)</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. Spesifikasi Fungsional UI, Widget Mockup, & Interaksi -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Fungsional UI &amp; Interaksi Mockup (Check Point 2, 4, 5)</h4>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">4.1. Spesifikasi Komponen Widget "Summary GAP Transaksi &amp; Counting Dokumen Terdampak"</h6>
            <p>
                Widget diletakkan tepat di atas tabel matriks pergerakan SKU pada Tab <em>Rekonsiliasi Transaksi (Doc vs Doc)</em>. Widget ini secara langsung memperlihatkan transaksi mana yang menyebabkan deviasi dan berapa jumlah dokumen fisik yang terdampak:
            </p>
            <div class="border rounded-3 p-3 bg-light">
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <div class="p-3 bg-white rounded border border-success-subtle shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-success fs-7"><i class="bi bi-box-arrow-in-down me-1"></i>RINGKASAN GAP INBOUND</span>
                                <span class="badge bg-danger rounded-pill">6 Dokumen Terdampak</span>
                            </div>
                            <ul class="list-unstyled mb-0 small space-y-1">
                                <li class="d-flex justify-content-between">
                                    <span>• GR PO (Penerimaan Principal):</span>
                                    <span class="font-monospace text-danger fw-bold">-8.000 PCS (5 Dokumen Pending)</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span>• GIR (Retur Toko):</span>
                                    <span class="font-monospace text-success fw-bold">0 PCS (0 Reconciled)</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span>• Adjustment Gain (Fisik Lebih):</span>
                                    <span class="font-monospace text-warning fw-bold">-500 PCS (1 Dokumen BA)</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-white rounded border border-danger-subtle shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-danger fs-7"><i class="bi bi-box-arrow-up me-1"></i>RINGKASAN GAP OUTBOUND</span>
                                <span class="badge bg-danger rounded-pill">15 Dokumen Terdampak</span>
                            </div>
                            <ul class="list-unstyled mb-0 small space-y-1">
                                <li class="d-flex justify-content-between">
                                    <span>• GI Sales (DO Penjualan):</span>
                                    <span class="font-monospace text-danger fw-bold">-21.500 PCS (12 Dokumen Pending)</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span>• RTV (Return to Vendor):</span>
                                    <span class="font-monospace text-danger fw-bold">-1.800 PCS (2 Dokumen Pending)</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span>• Adjustment Loss (Fisik Kurang):</span>
                                    <span class="font-monospace text-warning fw-bold">-600 PCS (1 Dokumen BA)</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="p-2 bg-dark text-white rounded d-flex justify-content-between align-items-center small px-3">
                    <span><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> <strong>TOTAL DOKUMEN TRANSAKSI TERDAMPAK GAP:</strong></span>
                    <span class="font-monospace fw-bold text-warning fs-6">21 Dokumen Memerlukan Tindak Lanjut</span>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <h6 class="fw-bold text-primary mb-2">4.2. Spesifikasi Teknis Matriks Transaksi 21 Kolom (Eliminasi Kolom Transaction GAP)</h6>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">Tier Kolom</th>
                        <th style="width: 25%;">Rentang Kolom</th>
                        <th style="width: 35%;">Field Database / Kalkulasi</th>
                        <th style="width: 25%;">Perilaku CSS &amp; Lebar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Header Tetap</strong></td>
                        <td>Kolom 1 - 2</td>
                        <td><code>branch_code</code>, <code>branch_name</code>, <code>sku_code</code>, <code>sku_name</code></td>
                        <td>Sticky Freeze Left, min-width: 380px</td>
                    </tr>
                    <tr>
                        <td><strong>Beginning Stock</strong></td>
                        <td>Kolom 3 - 5</td>
                        <td><code>beg_snd</code>, <code>beg_zh</code>, <code>beg_gap</code></td>
                        <td>Header Biru Muda, text-align: right</td>
                    </tr>
                    <tr>
                        <td><strong>INBOUND</strong></td>
                        <td>Kolom 6 - 12</td>
                        <td><code>in_gr_po (SND/zH)</code>, <code>in_gir (SND/zH)</code>, <code>in_adj_gain (SND/zH)</code>, <code>in_gap</code></td>
                        <td>Header Hijau Muda, GAP Inbound Kolom 12</td>
                    </tr>
                    <tr>
                        <td><strong>OUTBOUND</strong></td>
                        <td>Kolom 13 - 19</td>
                        <td><code>out_gi_sales (SND/zH)</code>, <code>out_rtv (SND/zH)</code>, <code>out_adj_loss (SND/zH)</code>, <code>out_gap</code></td>
                        <td>Header Kuning Muda, GAP Outbound Kolom 19</td>
                    </tr>
                    <tr>
                        <td><strong>Closing Stock</strong></td>
                        <td>Kolom 20 - 22</td>
                        <td><code>close_snd</code>, <code>close_zh</code>, <code>close_gap</code></td>
                        <td>Header Abu-abu Gelap, GAP Closing Kolom 22</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Skema Database & Kamus Data -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Skema Database &amp; Kamus Data</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 20%;">Nama Kolom</th>
                    <th style="width: 15%;">Tipe Data</th>
                    <th style="width: 25%;">Atribut / Default</th>
                    <th style="width: 40%;">Deskripsi Fungsional</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>period</code></td>
                    <td><code>VARCHAR(7)</code></td>
                    <td>Indexed, Not Null (e.g. ''2026-09'')</td>
                    <td>Periode bulanan cut-off evaluasi rekonsiliasi.</td>
                </tr>
                <tr>
                    <td><code>branch_code</code></td>
                    <td><code>VARCHAR(10)</code></td>
                    <td>Indexed, Not Null</td>
                    <td>Kode cabang distributor (W1701 s/d W7302).</td>
                </tr>
                <tr>
                    <td><code>sku_code</code></td>
                    <td><code>VARCHAR(20)</code></td>
                    <td>Indexed, Not Null</td>
                    <td>Kode material SKU Unilever.</td>
                </tr>
                <tr>
                    <td><code>in_adj_gain</code></td>
                    <td><code>DECIMAL(15,2)</code></td>
                    <td>Default 0.00</td>
                    <td>Kuantitas penyesuaian fisik lebih (disatukan ke Inbound).</td>
                </tr>
                <tr>
                    <td><code>out_adj_loss</code></td>
                    <td><code>DECIMAL(15,2)</code></td>
                    <td>Default 0.00</td>
                    <td>Kuantitas penyesuaian fisik kurang (disatukan ke Outbound).</td>
                </tr>
                <tr>
                    <td><code>affected_docs_count</code></td>
                    <td><code>INT</code></td>
                    <td>Default 0</td>
                    <td>Jumlah dokumen transaksi yang teridentifikasi mengalami GAP/pending.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 6. Non-Functional Requirements & Panduan Teknis Developer -->
    <div>
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Non-Functional Requirements &amp; Panduan Developer</h4>
        <ul>
            <li><strong>Response Time</strong>: Waktu muat matriks 21 kolom per cabang tidak boleh melebihi <strong>1,5 detik</strong> dengan paginasi 50 SKU.</li>
            <li><strong>Optimasi Query</strong>: Menggunakan agregasi SQL <code>SUM(CASE WHEN ...)</code> untuk kalkulasi Inbound dan Outbound secara instan dalam 1 query batch.</li>
            <li><strong>Export Excel</strong>: Generator Excel via <code>InventorySkuMovementMatrixExport</code> wajib mengadopsi struktur 21 kolom yang sama persis dengan tabel web.</li>
        </ul>
    </div>

</div>';

    IF EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'FSD-RECON-01')
    BEGIN
        UPDATE dbo.workspace_documents
        SET project_id     = @projectIdDoc,
            doc_type       = @fsdTypeId,
            title          = N'Functional Specification Document - Dashboard & Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend',
            latest_version = N'v2.5.0',
            status         = N'Approved',
            content_mode   = N'cms',
            content_body   = @fsdReconHtml,
            updated_at     = @now5
        WHERE doc_code = N'FSD-RECON-01';
    END
    ELSE
    BEGIN
        INSERT INTO dbo.workspace_documents (
            project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at
        )
        VALUES (
            @projectIdDoc,
            @fsdTypeId,
            N'FSD-RECON-01',
            N'Functional Specification Document - Dashboard & Engine Rekonsiliasi Inventory: Fisik Stok Opname vs SND (ULI) vs zH Backend',
            N'v2.5.0',
            N'Approved',
            N'cms',
            @fsdReconHtml,
            @userIdDoc,
            @now5,
            @now5
        );
    END
END

-- 5c. PRD-RECON-01
IF @projectIdDoc IS NOT NULL AND @prdTypeId IS NOT NULL
BEGIN
    DECLARE @prdReconHtml NVARCHAR(MAX) = N'<div class="prd-table-document">

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Product Overview &amp; Metadata</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">PRD Code</th>
                    <td class="w-25 font-monospace fw-bold text-primary">PRD-RECON-01</td>
                    <th class="w-25 bg-light text-secondary">Tanggal Rilis</th>
                    <td class="w-25 font-monospace text-dark">10 November 2026</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Nama Produk</th>
                    <td colspan="3" class="fw-bold text-dark">Portal Dashboard &amp; Engine Rekonsiliasi Inventory SND (ULI) vs ZestHub (zH) vs Odoo GL</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Referensi Dokumen</th>
                    <td class="font-monospace">BRD-RECON-01 / FSD-RECON-01</td>
                    <th class="bg-light text-secondary">Target Pengguna</th>
                    <td>Logistics Admin, App Support, ERP zH Lead, PMO, Finance</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Product Goals &amp; Success Metrics</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 5%;" class="text-center">No</th>
                    <th style="width: 25%;">Objective</th>
                    <th style="width: 35%;">Key Result / KPI</th>
                    <th style="width: 35%;">Target Baseline</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center fw-bold">1</td>
                    <td class="fw-semibold">Percepatan Month-End Closing</td>
                    <td>Waktu kompilasi &amp; rekonsiliasi stok 23 cabang</td>
                    <td>Dari 7-10 hari kerja menjadi &lt; 15 menit per batch.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">2</td>
                    <td class="fw-semibold">Akurasi Traceability GAP</td>
                    <td>Identifikasi penyebab selisih Inbound/Outbound &amp; dokumen pending</td>
                    <td>100% SKU selisih terpetakan ke nomor dokumen PO/DO/RTV/BA.</td>
                </tr>
                <tr>
                    <td class="text-center fw-bold">3</td>
                    <td class="fw-semibold">Audit Compliance Finance</td>
                    <td>Rekonsiliasi nilai persediaan ke Odoo GL <code>14000420</code></td>
                    <td>Selisih pembulatan &le; Rp 1.000 (<code>ROUNDING MATCH</code>).</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. User Stories &amp; Acceptance Criteria</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 12%;">ID</th>
                    <th style="width: 20%;">Persona</th>
                    <th style="width: 33%;">User Story</th>
                    <th style="width: 35%;">Acceptance Criteria</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fw-bold">US-01</td>
                    <td>App Support</td>
                    <td>Mengunggah file Excel/CSV SND &amp; zH per periode bulanan.</td>
                    <td>Parser multi-sheet memvalidasi format kolom dan menyimpan log batch di <code>RECON_integration_service_logs</code>.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">US-02</td>
                    <td>Auditor / PMO</td>
                    <td>Melihat widget Summary GAP Inbound &amp; Outbound beserta jumlah dokumen terdampak.</td>
                    <td>Klik badge dokumen terdampak membuka modal detail nomor dokumen, SKU, dan status pending.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">US-03</td>
                    <td>Logistics / Finance</td>
                    <td>Berpindah antara Mode Kuantitas (PCS) dan Mode Nilai (Rupiah MAP) serta Export Excel 21 kolom.</td>
                    <td>File Excel hasil ekspor identik dengan struktur 21 kolom matriks web tanpa kolom Transaction GAP.</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>';

    IF EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'PRD-RECON-01')
    BEGIN
        UPDATE dbo.workspace_documents
        SET project_id = @projectIdDoc, doc_type = @prdTypeId,
            title = N'Product Requirements Document - Dashboard & Engine Rekonsiliasi Inventory SND vs zH',
            latest_version = N'v2.5.0', status = N'Approved', content_mode = N'cms',
            content_body = @prdReconHtml, updated_at = @now5
        WHERE doc_code = N'PRD-RECON-01';
    END
    ELSE
    BEGIN
        INSERT INTO dbo.workspace_documents (project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at)
        VALUES (@projectIdDoc, @prdTypeId, N'PRD-RECON-01', N'Product Requirements Document - Dashboard & Engine Rekonsiliasi Inventory SND vs zH', N'v2.5.0', N'Approved', N'cms', @prdReconHtml, @userIdDoc, @now5, @now5);
    END
END

-- 5d. ERD-RECON-01
IF @projectIdDoc IS NOT NULL AND @erdTypeId IS NOT NULL
BEGIN
    DECLARE @erdReconHtml NVARCHAR(MAX) = N'<div class="erd-table-document">

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Informasi Skema Database (Koneksi <code>sdndwh</code>)</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">ERD Code</th>
                    <td class="w-25 font-monospace fw-bold text-warning">ERD-RECON-01</td>
                    <th class="w-25 bg-light text-secondary">Database Engine</th>
                    <td class="w-25 font-monospace">SQL Server (sdndwh)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Cakupan Entitas</th>
                    <td colspan="3">Staging Ingestion SND/zH, Consolidated Stock Movement Matrix (21 Kolom), Affected Document Tracking, &amp; Integration Service Logs.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Daftar Entitas Inti &amp; Relasi</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 24%;">Tabel / Entitas</th>
                    <th style="width: 22%;">Primary Key &amp; Index</th>
                    <th style="width: 24%;">Relasi / Foreign Key</th>
                    <th style="width: 30%;">Fungsi Penyimpanan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fw-bold">recon_staging_snd</td>
                    <td><code>id (PK)</code>, IX <code>(period, branch_code, sku_code)</code></td>
                    <td><code>batch_id -> recon_batches(id)</code></td>
                    <td>Menyimpan snapshot Beginning/Ending &amp; mutasi Inbound/Outbound dari file SND ULI.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">recon_staging_zh</td>
                    <td><code>id (PK)</code>, IX <code>(period, branch_code, sku_code)</code></td>
                    <td><code>batch_id -> recon_batches(id)</code></td>
                    <td>Menyimpan snapshot Report Stock on Posting Date &amp; zH Movement Excel.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">recon_sku_matrix_monthly</td>
                    <td><code>id (PK)</code>, UQ <code>(period, branch_code, sku_code)</code></td>
                    <td><code>batch_id -> recon_batches(id)</code></td>
                    <td>Hasil agregasi 21 kolom (Beginning, Inbound + Adj Gain, Outbound + Adj Loss, Closing, MAP).</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">recon_affected_documents</td>
                    <td><code>id (PK)</code>, IX <code>(period, branch_code, tx_group)</code></td>
                    <td><code>matrix_id -> recon_sku_matrix_monthly(id)</code></td>
                    <td>Detail nomor dokumen PO, DO, GIR, RTV, dan BA Opname yang memicu GAP.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">RECON_integration_service_logs</td>
                    <td><code>id (PK)</code>, IX <code>(transaction_id)</code></td>
                    <td>— (Audit Log Terpusat)</td>
                    <td>Mencatat eksekusi pipeline parsing, SP analytics, durasi, dan error trace.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div>
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Stored Procedures Analytics</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 35%;">Nama Stored Procedure</th>
                    <th style="width: 25%;">Parameter</th>
                    <th style="width: 40%;">Output</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>sp_Get_SND_ZH_SummaryStockRecon_saldo</code></td>
                    <td><code>@period, @branch_code, @mode</code></td>
                    <td>Ringkasan komparasi Saldo Akhir (Qty &amp; Rupiah MAP) + perbandingan GL Odoo 14000420.</td>
                </tr>
                <tr>
                    <td><code>sp_Get_SND_ZH_SummaryStockRecon_transaksi</code></td>
                    <td><code>@period, @branch_code, @sku_filter</code></td>
                    <td>Matriks pergerakan 21 kolom (Inbound, Outbound, GAP) + counting dokumen terdampak.</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>';

    IF EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'ERD-RECON-01')
    BEGIN
        UPDATE dbo.workspace_documents
        SET project_id = @projectIdDoc, doc_type = @erdTypeId,
            title = N'Entity Relationship Diagram - Skema Staging, Matriks 21 Kolom & SP Analytics Recon_SND_ZH',
            latest_version = N'v2.5.0', status = N'Approved', content_mode = N'cms',
            content_body = @erdReconHtml, updated_at = @now5
        WHERE doc_code = N'ERD-RECON-01';
    END
    ELSE
    BEGIN
        INSERT INTO dbo.workspace_documents (project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at)
        VALUES (@projectIdDoc, @erdTypeId, N'ERD-RECON-01', N'Entity Relationship Diagram - Skema Staging, Matriks 21 Kolom & SP Analytics Recon_SND_ZH', N'v2.5.0', N'Approved', N'cms', @erdReconHtml, @userIdDoc, @now5, @now5);
    END
END

-- 5e. BLP-RECON-01 (System Blueprint & Architecture)
IF @projectIdDoc IS NOT NULL AND @blpTypeId IS NOT NULL
BEGIN
    DECLARE @blpReconHtml NVARCHAR(MAX) = N'<div class="blueprint-table-document">

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. System Blueprint &amp; Architecture Overview</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light text-secondary">Blueprint Code</th>
                    <td class="w-25 font-monospace fw-bold text-danger">BLP-RECON-01</td>
                    <th class="w-25 bg-light text-secondary">Architecture Style</th>
                    <td class="w-25 fw-semibold">Modular Monolith (3-Tier Services Pipeline)</td>
                </tr>
                <tr>
                    <th class="bg-light text-secondary">Target Stack</th>
                    <td colspan="3">Laravel 12, SQL Server (<code>sdndwh</code> &amp; <code>db_sdnprojectmanagement</code>), PhpSpreadsheet / Maatwebsite Excel, Bootstrap 5 Async Dashboard.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Layering &amp; Integrasi Sistem (4 Core Layers)</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width: 18%;">Layer</th>
                    <th style="width: 27%;">Komponen Utama</th>
                    <th style="width: 55%;">Tanggung Jawab &amp; Alur Data</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold">1. Presentation Layer</td>
                    <td><code>ReconciliationController</code> + Blade Async</td>
                    <td>Render filter toolbar bulanan (Sept/Okt 2026), Widget Summary GAP, Tabel Matriks 21 Kolom sticky, Modal Dokumen Terdampak, &amp; Export Excel.</td>
                </tr>
                <tr>
                    <td class="fw-bold">2. Pipeline Layer</td>
                    <td><code>InventoryReconciliationFacade</code></td>
                    <td>Orkestrasi eksekusi <code>ProcessSync</code> / <code>ProcessAsync</code>, correlation <code>transaction_id</code>, dan pencatatan ke <code>RECON_integration_service_logs</code>.</td>
                </tr>
                <tr>
                    <td class="fw-bold">3. Domain Services</td>
                    <td><code>SndParserService</code>, <code>ZhReportParserService</code>, <code>OdooAccountingBridge</code></td>
                    <td>Parsing multi-sheet Excel/CSV, mapping SKU &amp; Gift exclusion, penggabungan Adjustment Gain/Loss ke Inbound/Outbound, &amp; validasi GL Odoo <code>14000420</code>.</td>
                </tr>
                <tr>
                    <td class="fw-bold">4. Data &amp; Analytics</td>
                    <td>SQL Server <code>sdndwh</code> + Stored Procedures</td>
                    <td>Eksekusi batch SP <code>_saldo</code> dan <code>_transaksi</code> dengan target respons &lt; 1,5 detik per cabang.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div>
        <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Deployment, Security &amp; Observability</h4>
        <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 25%;">Aspek</th>
                    <th style="width: 75%;">Standar Implementasi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">Access Control (RBAC)</td>
                    <td>Pembatasan akses per cabang distributor (23 cabang) untuk Logistics Staff dan akses nasional untuk App Support, PMO, &amp; Finance.</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Audit &amp; Logging</td>
                    <td>Setiap batch import, rekalkulasi SP, dan ekspor tercatat lengkap dengan timestamp, user, dan status di tabel log terpusat.</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Carry-Over Handling</td>
                    <td>Mekanisme deteksi otomatis dokumen lintas bulan (<code>Unmapped SKU</code> &amp; <code>Stock Dependency</code>) antara cut-off September dan Oktober 2026.</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>';

    IF EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'BLP-RECON-01')
    BEGIN
        UPDATE dbo.workspace_documents
        SET project_id = @projectIdDoc, doc_type = @blpTypeId,
            title = N'System Blueprint & Architecture - Engine Rekonsiliasi Inventory SND vs zH vs Odoo GL',
            latest_version = N'v2.5.0', status = N'Approved', content_mode = N'cms',
            content_body = @blpReconHtml, updated_at = @now5
        WHERE doc_code = N'BLP-RECON-01';
    END
    ELSE
    BEGIN
        INSERT INTO dbo.workspace_documents (project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at)
        VALUES (@projectIdDoc, @blpTypeId, N'BLP-RECON-01', N'System Blueprint & Architecture - Engine Rekonsiliasi Inventory SND vs zH vs Odoo GL', N'v2.5.0', N'Approved', N'cms', @blpReconHtml, @userIdDoc, @now5, @now5);
    END
END

INSERT INTO dbo.workspace_document_versions (document_id, version, changelog, released_by, released_at)
SELECT d.id, d.latest_version, N'Initial release dokumentasi proyek Rekonsiliasi SND vs ZestHub.', @userIdDoc, @now5
FROM dbo.workspace_documents d
WHERE d.doc_code IN (N'BRD-RECON-01', N'FSD-RECON-01', N'PRD-RECON-01', N'ERD-RECON-01', N'BLP-RECON-01')
  AND NOT EXISTS (
      SELECT 1 FROM dbo.workspace_document_versions v
      WHERE v.document_id = d.id AND v.version = d.latest_version
  );
GO
