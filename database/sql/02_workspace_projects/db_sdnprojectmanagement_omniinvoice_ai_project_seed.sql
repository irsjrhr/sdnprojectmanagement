-- ============================================================================
-- SQL Server (sqlsrv) Seed — Project, Tasks & Documentation: OmniInvoice AI
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip seed (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @defaultUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

-- ============================================================================
-- 1. Seed Project: OmniInvoice AI (dbo.workspace_projects)
-- ============================================================================
IF NOT EXISTS (SELECT 1 FROM dbo.workspace_projects WHERE code = N'PRJ-OMNI')
BEGIN
    INSERT INTO dbo.workspace_projects (
        code,
        title,
        domain,
        description,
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
        N'PRJ-OMNI',
        N'OmniInvoice AI',
        N'omniinvoice.sdn.internal',
        N'Intelligent Omnichannel Invoice Processing powered by QwenWork & Qwen multimodal AI untuk otomasi pengumpulan invoice (Email, SFTP, Customer Portal), OCR, ekstraksi data keuangan, validasi otomatis, dan Human Review tim Finance.',
        N'AI & Finance Automation',
        N'badge-ecommerce',
        N'fa-solid fa-file-invoice-dollar',
        N'in-progress',
        20,
        N'High',
        @defaultUserId,
        '2026-12-16',
        '2027-03-31',
        @now,
        @now
    );
END
GO

DECLARE @now2 DATETIME2(0) = SYSDATETIME();
DECLARE @userId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @projectId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-OMNI');
DECLARE @pmRoleId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_project_roles WHERE LOWER(name) = N'project manager' ORDER BY id ASC);

-- ============================================================================
-- 2. Seed Project Member Default (dbo.workspace_project_members)
-- ============================================================================
IF @projectId IS NOT NULL AND @userId IS NOT NULL
   AND NOT EXISTS (
       SELECT 1 FROM dbo.workspace_project_members
       WHERE project_id = @projectId AND user_id = @userId
   )
BEGIN
    INSERT INTO dbo.workspace_project_members (
        project_id,
        user_id,
        project_role,
        availability_status,
        created_at,
        updated_at
    )
    VALUES (
        @projectId,
        @userId,
        N'Project Manager',
        N'online',
        @now2,
        @now2
    );
END

IF @projectId IS NOT NULL AND @userId IS NOT NULL AND @pmRoleId IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_project_members', N'project_role_id') IS NOT NULL
BEGIN
    EXEC sp_executesql N'
        UPDATE dbo.workspace_project_members
        SET project_role_id = COALESCE(project_role_id, @roleId)
        WHERE project_id = @pid AND user_id = @uid;',
        N'@roleId BIGINT, @pid BIGINT, @uid BIGINT',
        @roleId = @pmRoleId, @pid = @projectId, @uid = @userId;
END
GO

-- ============================================================================
-- 3. Seed Tasks OmniInvoice AI (dbo.workspace_project_tasks)
-- ============================================================================
DECLARE @now3 DATETIME2(0) = SYSDATETIME();
DECLARE @taskUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @omniProjectId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-OMNI');

IF @omniProjectId IS NOT NULL
BEGIN
    INSERT INTO dbo.workspace_project_tasks (
        project_id,
        task_code,
        title,
        description,
        status,
        priority,
        assignee_id,
        estimate_hours,
        due_date,
        progress,
        sort_order,
        created_at,
        updated_at
    )
    SELECT
        @omniProjectId,
        t.task_code,
        t.title,
        t.description,
        t.status,
        t.priority,
        @taskUserId,
        t.estimate_hours,
        t.due_date,
        t.progress,
        t.sort_order,
        @now3,
        @now3
    FROM (VALUES
        (N'OMNI-101', N'Penyusunan BRD, PRD & Arsitektur OmniInvoice AI',
            N'Finalisasi ruang lingkup bisnis, workflow 5 tahap (Collection, OCR, Extraction, Validation, Human Review), serta kontrak integrasi QwenWork.',
            N'completed', N'High', 16.0, '2026-12-23', 100, 1),
        (N'OMNI-102', N'Omnichannel Collector: Email Connector (IMAP/Graph API)',
            N'Implementasi polling & webhook email untuk mengambil lampiran invoice (PDF/image/ZIP), deduplikasi message-id, dan arsip raw file.',
            N'in-progress', N'Urgent', 24.0, '2027-01-08', 55, 2),
        (N'OMNI-103', N'Omnichannel Collector: SFTP & Customer Portal Ingestion',
            N'Scheduler SFTP pull serta endpoint upload/webhook dari Customer Portal dengan checksum SHA-256 untuk mencegah file duplikat.',
            N'in-progress', N'High', 20.0, '2027-01-12', 40, 3),
        (N'OMNI-104', N'Integrasi QwenWork & Qwen Multimodal AI OCR Engine',
            N'Pipeline pemrosesan dokumen digital PDF dan hasil scan menggunakan QwenWork orchestration dan Qwen multimodal AI untuk pembacaan layout invoice.',
            N'todo', N'Urgent', 32.0, '2027-01-30', 0, 4),
        (N'OMNI-105', N'Intelligent Data Extraction & JSON Normalization',
            N'Ekstraksi terstruktur nomor invoice, vendor, tanggal jatuh tempo, line items, quantity, PPN/tax, subtotal, dan total amount beserta confidence score.',
            N'todo', N'Urgent', 28.0, '2027-02-14', 0, 5),
        (N'OMNI-106', N'Automated Validation Engine (Duplicate, Math & Business Rules)',
            N'Mesin validasi otomatis untuk field wajib kosong, duplikasi nomor invoice per vendor, selisih kalkulasi (qty x price + tax), dan kecocokan PO/Vendor.',
            N'todo', N'High', 24.0, '2027-02-26', 0, 6),
        (N'OMNI-107', N'Finance Human Review Workbench & Split-Screen Viewer',
            N'Antarmuka review tim Finance dengan preview dokumen PDF/gambar berdampingan dengan form hasil ekstraksi, highlight anomali, dan tombol koreksi/approve.',
            N'todo', N'High', 32.0, '2027-03-12', 0, 7),
        (N'OMNI-108', N'ERP / Finance Posting Bridge & Audit Trail',
            N'Integrasi hasil invoice yang sudah disetujui ke sistem ERP/FICO beserta pencatatan log model, histori koreksi user, dan status sinkronisasi.',
            N'todo', N'Medium', 20.0, '2027-03-22', 0, 8),
        (N'OMNI-109', N'Monitoring Dashboard, Accuracy Metrics & Alerting',
            N'Dashboard KPI volume invoice per channel, OCR confidence rate, exception rate, dan SLA waktu proses validasi Finance.',
            N'todo', N'Medium', 16.0, '2027-03-26', 0, 9),
        (N'OMNI-110', N'UAT Tim Finance & Production Go-Live Readiness',
            N'Pengujian end-to-end menggunakan sampel invoice historis dari Email, SFTP, dan Portal bersama tim Finance sebelum rilis produksi.',
            N'todo', N'High', 16.0, '2027-03-31', 0, 10)
    ) AS t(task_code, title, description, status, priority, estimate_hours, due_date, progress, sort_order)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.workspace_project_tasks existing WHERE existing.task_code = t.task_code
    );
END
GO

-- ============================================================================
-- 4. Seed Documentation Lengkap OmniInvoice AI (BRD, PRD, FSD, ERD, Blueprint)
-- ============================================================================
DECLARE @now4 DATETIME2(0) = SYSDATETIME();
DECLARE @docUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);
DECLARE @docProjectId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_projects WHERE code = N'PRJ-OMNI');

IF @docProjectId IS NOT NULL
BEGIN
    DECLARE @brdHtml NVARCHAR(MAX) = N'<div class="brd-template-document">
        <div class="doc-header">
            <h1>Business Requirements Document (BRD)</h1>
            <p><strong>Project Name:</strong> OmniInvoice AI – Intelligent Omnichannel Invoice Processing</p>
            <p><strong>Document ID:</strong> DOC-OMNI-BRD-001 | <strong>Version:</strong> v1.0.0</p>
        </div>
        <h1>1. Executive Summary &amp; Business Context</h1>
        <p>Tim Finance saat ini menerima invoice dari berbagai kanal (Email, SFTP Server, dan Customer Portal) dan masih melakukan pengumpulan, pembacaan dokumen, ekstraksi data keuangan, serta validasi secara manual. Proses repetitif ini memakan waktu lama dan berisiko tinggi menimbulkan kesalahan input (<em>human error</em>).</p>
        <table>
            <thead><tr><th>ID</th><th>Pain Point Eksisting (As-Is)</th><th>Solusi OmniInvoice AI (To-Be)</th></tr></thead>
            <tbody>
                <tr><td>BP-01</td><td>Pengumpulan invoice tersebar di Email, SFTP, dan Portal secara manual.</td><td><strong>Omnichannel Collection</strong> otomatis menarik invoice terpusat.</td></tr>
                <tr><td>BP-02</td><td>Pembacaan PDF digital &amp; scan serta input line items memakan waktu lama.</td><td><strong>AI-Powered OCR &amp; Intelligent Extraction</strong> berbasis QwenWork &amp; Qwen Multimodal AI.</td></tr>
                <tr><td>BP-03</td><td>Validasi kelengkapan field, duplikasi, dan selisih hitung rawan terlewat.</td><td><strong>Automated Validation</strong> sebelum masuk tahap <strong>Human Review</strong> tim Finance.</td></tr>
            </tbody>
        </table>
        <h1>2. Business Objectives &amp; Expected Impact</h1>
        <ul>
            <li>Mengurangi penanganan invoice manual oleh tim Finance.</li>
            <li>Mempercepat siklus validasi dan persetujuan keuangan.</li>
            <li>Meminimalkan kesalahan entri data melalui deteksi otomatis inkonsistensi dan duplikasi.</li>
            <li>Memfokuskan tim Finance pada peninjauan pengecualian (<em>exception review</em>).</li>
        </ul>
    </div>';

    DECLARE @prdHtml NVARCHAR(MAX) = N'<div class="prd-template-document">
        <div class="doc-header">
            <h1>Product Requirements Document (PRD)</h1>
            <p><strong>Product Name:</strong> OmniInvoice AI – Every Invoice. Every Channel. One Intelligent Workflow.</p>
            <p><strong>Document ID:</strong> DOC-OMNI-PRD-001 | <strong>Version:</strong> v1.0.0</p>
        </div>
        <h1>1. Product Workflow (5 Core Capabilities)</h1>
        <table>
            <thead><tr><th>Tahap</th><th>Kapabilitas</th><th>Deskripsi Fungsional Produk</th></tr></thead>
            <tbody>
                <tr><td>1</td><td>Omnichannel Collection</td><td>Mengambil invoice secara otomatis dari Email, SFTP Server, dan Customer Portal ke staging repository.</td></tr>
                <tr><td>2</td><td>AI-Powered OCR</td><td>Membaca dokumen PDF digital, dokumen hasil scan, serta format gambar lainnya menggunakan Qwen Multimodal AI.</td></tr>
                <tr><td>3</td><td>Intelligent Data Extraction</td><td>Mengidentifikasi nomor invoice, vendor, tanggal, line items, quantity, pajak, dan total amount.</td></tr>
                <tr><td>4</td><td>Automated Validation</td><td>Mengecek field wajib kosong, invoice duplikat, selisih kalkulasi matematika, dan konsistensi terhadap master/rekord bisnis.</td></tr>
                <tr><td>5</td><td>Human Review</td><td>Menyajikan hasil ekstraksi dan status validasi ke tim Finance untuk verifikasi dan koreksi sebelum final processing.</td></tr>
            </tbody>
        </table>
        <h1>2. Success Metrics</h1>
        <ul>
            <li>Penurunan waktu pemrosesan rata-rata per invoice dibanding proses manual eksisting.</li>
            <li>Akurasi ekstraksi field kritikal (Nomor Invoice, Vendor, Tanggal, Pajak, Total).</li>
            <li>100% duplikasi dan selisih hitung terdeteksi sebelum final posting.</li>
        </ul>
    </div>';

    DECLARE @fsdHtml NVARCHAR(MAX) = N'<div class="fsd-template-document">
        <div class="doc-header">
            <h1>Functional Specification Document (FSD)</h1>
            <p><strong>Module Name:</strong> OmniInvoice AI Processing Engine</p>
            <p><strong>Document ID:</strong> DOC-OMNI-FSD-001 | <strong>Version:</strong> v1.0.0</p>
        </div>
        <h1>1. Pipeline Processing Architecture</h1>
        <div class="ascii-diagram">[Email / SFTP / Portal] --&gt; [Ingestion Queue] --&gt; [QwenWork + Qwen Multimodal OCR] --&gt; [Extraction JSON] --&gt; [Validation Engine] --&gt; [Finance Human Review]</div>
        <h1>2. Validation Rules Specification</h1>
        <table>
            <thead><tr><th>Rule ID</th><th>Jenis Validasi</th><th>Logika Pemeriksaan</th><th>Status Output</th></tr></thead>
            <tbody>
                <tr><td>VAL-01</td><td>Missing Fields</td><td>Cek kelengkapan invoice_no, vendor_code/name, invoice_date, total_amount.</td><td>Needs Review (Warning)</td></tr>
                <tr><td>VAL-02</td><td>Duplicate Invoice</td><td>Cek kombinasi (vendor_id + invoice_no) pada invoice aktif sebelumnya.</td><td>Flagged Duplicate (Blocker)</td></tr>
                <tr><td>VAL-03</td><td>Calculation Discrepancy</td><td>Verifikasi SUM(line_items.amount) + tax == total_amount (sesuai toleransi pembulatan).</td><td>Mismatch Alert</td></tr>
                <tr><td>VAL-04</td><td>Business Record Consistency</td><td>Cocokkan vendor, PO reference, dan mata uang dengan master data ERP.</td><td>Verified / Exception</td></tr>
            </tbody>
        </table>
    </div>';

    DECLARE @erdHtml NVARCHAR(MAX) = N'<div class="fsd-template-document">
        <div class="doc-header">
            <h1>Entity Relationship Diagram (ERD) &amp; Data Dictionary</h1>
            <p><strong>Database Scope:</strong> OmniInvoice AI Core Tables</p>
            <p><strong>Document ID:</strong> DOC-OMNI-ERD-001 | <strong>Version:</strong> v1.0.0</p>
        </div>
        <h1>1. Entitas Utama</h1>
        <table>
            <thead><tr><th>Tabel</th><th>Primary Key</th><th>Relasi Utama</th><th>Fungsi</th></tr></thead>
            <tbody>
                <tr><td><code>omni_invoice_sources</code></td><td><code>id</code></td><td>1:N ke <code>omni_invoices</code></td><td>Menyimpan konfigurasi channel Email, SFTP, dan Customer Portal.</td></tr>
                <tr><td><code>omni_invoices</code></td><td><code>id</code></td><td>1:N ke <code>line_items</code>, <code>validations</code>, <code>reviews</code></td><td>Header invoice hasil OCR &amp; ekstraksi QwenWork beserta status workflow.</td></tr>
                <tr><td><code>omni_invoice_items</code></td><td><code>id</code></td><td>N:1 ke <code>omni_invoices</code></td><td>Detail baris barang/jasa, quantity, harga satuan, pajak, dan subtotal.</td></tr>
                <tr><td><code>omni_invoice_validations</code></td><td><code>id</code></td><td>N:1 ke <code>omni_invoices</code></td><td>Hasil pengecekan automated validation (missing field, duplicate, math, consistency).</td></tr>
                <tr><td><code>omni_invoice_reviews</code></td><td><code>id</code></td><td>N:1 ke <code>omni_invoices</code></td><td>Jejak verifikasi, koreksi manual, dan approval tim Finance (Human Review).</td></tr>
            </tbody>
        </table>
    </div>';

    DECLARE @blueprintHtml NVARCHAR(MAX) = N'<div class="blueprint-template-document">
        <div class="doc-header">
            <h1>Architecture &amp; System Blueprint</h1>
            <p><strong>Platform:</strong> OmniInvoice AI (QwenWork + Qwen Multimodal AI)</p>
            <p><strong>Document ID:</strong> DOC-OMNI-BLU-001 | <strong>Version:</strong> v1.0.0</p>
        </div>
        <h1>1. High-Level Integration Topology</h1>
        <div class="ascii-diagram">[Email / SFTP / Portal] --&gt; [Ingestion Gateway &amp; Object Storage] --&gt; [QwenWork Orchestrator &amp; Qwen Multimodal AI] --&gt; [Validation Service] --&gt; [Finance Human Review UI] --&gt; [ERP / FICO]</div>
        <h1>2. Komponen Infrastruktur &amp; Keamanan</h1>
        <table>
            <thead><tr><th>Layer</th><th>Komponen</th><th>Peran &amp; Keamanan</th></tr></thead>
            <tbody>
                <tr><td>Collection Layer</td><td>Email Worker, SFTP Poller, Portal Webhook</td><td>Enkripsi TLS/SFTP, deduplikasi file SHA-256, penyimpanan dokumen aman.</td></tr>
                <tr><td>AI Processing Layer</td><td>QwenWork + Qwen Multimodal AI</td><td>OCR PDF/Scan, ekstraksi JSON terstruktur, retry &amp; dead-letter handling.</td></tr>
                <tr><td>Application &amp; Review</td><td>Validation Engine + Finance Review Workbench</td><td>RBAC tim Finance, audit trail setiap koreksi, dan final approval gate.</td></tr>
            </tbody>
        </table>
    </div>';

    -- Insert dokumen jika belum ada
    INSERT INTO dbo.workspace_documents (
        project_id,
        doc_type,
        doc_code,
        title,
        latest_version,
        status,
        content_json,
        author_id,
        created_at,
        updated_at
    )
    SELECT
        @docProjectId,
        d.doc_type,
        d.doc_code,
        d.title,
        d.latest_version,
        d.status,
        d.content_json,
        @docUserId,
        @now4,
        @now4
    FROM (VALUES
        (N'brd', N'DOC-OMNI-BRD-001', N'OmniInvoice AI — Business Requirements Document (BRD)', N'v1.0.0', N'Published',
            N'{"filename":"BRD_OmniInvoice_AI_v1.0.html","file_path":null,"size_bytes":2450,"size_label":"2.4 KB","content_mode":"cms","notes":"Dokumen kebutuhan bisnis OmniInvoice AI untuk otomasi invoice Finance lintas channel."}'),
        (N'prd', N'DOC-OMNI-PRD-001', N'OmniInvoice AI — Product Requirements Document (PRD)', N'v1.0.0', N'Published',
            N'{"filename":"PRD_OmniInvoice_AI_v1.0.html","file_path":null,"size_bytes":2380,"size_label":"2.3 KB","content_mode":"cms","notes":"Spesifikasi produk 5 tahap alur OmniInvoice AI berbasis QwenWork & Qwen Multimodal AI."}'),
        (N'fsd', N'DOC-OMNI-FSD-001', N'OmniInvoice AI — Functional Specification Document (FSD)', N'v1.0.0', N'Published',
            N'{"filename":"FSD_OmniInvoice_AI_v1.0.html","file_path":null,"size_bytes":2150,"size_label":"2.1 KB","content_mode":"cms","notes":"Spesifikasi fungsional pipeline ingestion, OCR, extraction, validation rules, dan human review."}'),
        (N'erd', N'DOC-OMNI-ERD-001', N'OmniInvoice AI — Entity Relationship Diagram (ERD)', N'v1.0.0', N'Published',
            N'{"filename":"ERD_OmniInvoice_AI_v1.0.html","file_path":null,"size_bytes":1920,"size_label":"1.9 KB","content_mode":"cms","notes":"Rancangan struktur entitas sumber invoice, header/item ekstraksi, validasi, dan review log."}'),
        (N'blueprint', N'DOC-OMNI-BLU-001', N'OmniInvoice AI — QwenWork & Multimodal AI Architecture Blueprint', N'v1.0.0', N'Published',
            N'{"filename":"Blueprint_OmniInvoice_AI_v1.0.html","file_path":null,"size_bytes":2048,"size_label":"2.0 KB","content_mode":"cms","notes":"Topologi arsitektur omnichannel collection, QwenWork AI layer, dan integrasi ERP Finance."}')
    ) AS d(doc_type, doc_code, title, latest_version, status, content_json)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.workspace_documents existing WHERE existing.doc_code = d.doc_code
    );

    -- Sinkronkan kolom file (filename, size_bytes, size_label) jika ALTER kolom file sudah diterapkan
    IF COL_LENGTH(N'dbo.workspace_documents', N'filename') IS NOT NULL
       AND COL_LENGTH(N'dbo.workspace_documents', N'size_bytes') IS NOT NULL
       AND COL_LENGTH(N'dbo.workspace_documents', N'size_label') IS NOT NULL
    BEGIN
        EXEC sp_executesql N'
            UPDATE dbo.workspace_documents
            SET filename   = COALESCE(filename, JSON_VALUE(content_json, ''$.filename'')),
                size_bytes = COALESCE(size_bytes, TRY_CAST(JSON_VALUE(content_json, ''$.size_bytes'') AS BIGINT)),
                size_label = COALESCE(size_label, JSON_VALUE(content_json, ''$.size_label''))
            WHERE doc_code LIKE N''DOC-OMNI-%''
              AND content_json IS NOT NULL
              AND ISJSON(content_json) = 1;';
    END

    -- Sinkronkan content_mode & content_body jika ALTER kolom CMS sudah diterapkan
    IF COL_LENGTH(N'dbo.workspace_documents', N'content_body') IS NOT NULL
       AND COL_LENGTH(N'dbo.workspace_documents', N'content_mode') IS NOT NULL
    BEGIN
        EXEC sp_executesql N'
            UPDATE dbo.workspace_documents
            SET content_mode = N''cms'',
                content_body = CASE doc_code
                    WHEN N''DOC-OMNI-BRD-001'' THEN @brd
                    WHEN N''DOC-OMNI-PRD-001'' THEN @prd
                    WHEN N''DOC-OMNI-FSD-001'' THEN @fsd
                    WHEN N''DOC-OMNI-ERD-001'' THEN @erd
                    WHEN N''DOC-OMNI-BLU-001'' THEN @blu
                    ELSE content_body
                END
            WHERE doc_code LIKE N''DOC-OMNI-%'';',
            N'@brd NVARCHAR(MAX), @prd NVARCHAR(MAX), @fsd NVARCHAR(MAX), @erd NVARCHAR(MAX), @blu NVARCHAR(MAX)',
            @brd = @brdHtml, @prd = @prdHtml, @fsd = @fsdHtml, @erd = @erdHtml, @blu = @blueprintHtml;
    END

    -- Seed Riwayat Versi Awal (dbo.workspace_document_versions)
    INSERT INTO dbo.workspace_document_versions (
        document_id,
        version,
        changelog,
        snapshot_json,
        released_by,
        released_at,
        created_at,
        updated_at
    )
    SELECT
        doc.id,
        doc.latest_version,
        N'Initial OmniInvoice AI baseline documentation.',
        doc.content_json,
        @docUserId,
        @now4,
        @now4,
        @now4
    FROM dbo.workspace_documents doc
    WHERE doc.doc_code LIKE N'DOC-OMNI-%'
      AND NOT EXISTS (
        SELECT 1 FROM dbo.workspace_document_versions v
        WHERE v.document_id = doc.id AND v.version = doc.latest_version
    );
END
GO
