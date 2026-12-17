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

IF @projectIdDoc IS NOT NULL AND @brdTypeId IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'BRD-RECON-01')
BEGIN
    INSERT INTO dbo.workspace_documents (
        project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at
    )
    VALUES (
        @projectIdDoc,
        @brdTypeId,
        N'BRD-RECON-01',
        N'BRD Rekonsiliasi Inventory: DML vs SND (ULI) vs ZestHub vs Odoo GL',
        N'v1.0.0',
        N'Published',
        N'cms',
        N'<h1>BRD Rekonsiliasi Inventory SND vs ZestHub</h1><p>Dokumen kebutuhan bisnis untuk dashboard rekonsiliasi stok bulanan (Saldo &amp; Transaksi) lintas 23 cabang distributor Unilever Indonesia.</p><ul><li>Eliminasi rekonsiliasi manual Excel &gt;25 MB.</li><li>Standardisasi mutasi Inbound (GR PO, GIR, Adj Gain) dan Outbound (GI Sales, RTV, Adj Loss).</li><li>Identifikasi Carry Over lintas periode dan SKU Unmapped.</li></ul>',
        @userIdDoc,
        @now5,
        @now5
    );
END

IF @projectIdDoc IS NOT NULL AND @fsdTypeId IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM dbo.workspace_documents WHERE doc_code = N'FSD-RECON-01')
BEGIN
    INSERT INTO dbo.workspace_documents (
        project_id, doc_type, doc_code, title, latest_version, status, content_mode, content_body, author_id, created_at, updated_at
    )
    VALUES (
        @projectIdDoc,
        @fsdTypeId,
        N'FSD-RECON-01',
        N'FSD Arsitektur Pipeline Services & SP Analytics Recon_SND_ZH',
        N'v1.0.0',
        N'Published',
        N'cms',
        N'<h1>FSD Arsitektur Recon_SND_ZH</h1><p>Spesifikasi teknis pipeline <code>InventoryReconciliationFacade -&gt; InventoryReconciliationService</code>, parser multi-sheet <code>SndExcelParser</code>, log terpusat <code>RECON_integration_service_logs</code>, dan eksekusi SP <code>sp_Get_SND_ZH_SummaryStockRecon_saldo</code> / <code>_transaksi</code> pada koneksi <code>sdndwh</code>.</p>',
        @userIdDoc,
        @now5,
        @now5
    );
END

INSERT INTO dbo.workspace_document_versions (document_id, version, changelog, released_by, released_at)
SELECT d.id, d.latest_version, N'Initial release dokumentasi proyek Rekonsiliasi SND vs ZestHub.', @userIdDoc, @now5
FROM dbo.workspace_documents d
WHERE d.doc_code IN (N'BRD-RECON-01', N'FSD-RECON-01')
  AND NOT EXISTS (
      SELECT 1 FROM dbo.workspace_document_versions v
      WHERE v.document_id = d.id AND v.version = d.latest_version
  );
GO
