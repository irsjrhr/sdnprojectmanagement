-- ============================================================================
-- SQL Server (sqlsrv) Seed — Data Dummy Repository Dokumentasi (project_id = 4)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip seed (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual di SSMS pada database db_sdnprojectmanagement.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @targetProjectId BIGINT = 4;
DECLARE @defaultUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

IF NOT EXISTS (SELECT 1 FROM dbo.workspace_projects WHERE id = @targetProjectId)
BEGIN
    SET @targetProjectId = (SELECT TOP 1 id FROM dbo.workspace_projects ORDER BY id ASC);
END

-- 1. Seed Master Dokumen untuk project_id = 4 (7 Kategori lengkap + >5 item di BRD & FSD untuk uji paginasi)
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
    @targetProjectId,
    d.doc_type,
    d.doc_code,
    d.title,
    d.latest_version,
    d.status,
    d.content_json,
    @defaultUserId,
    @now,
    @now
FROM (VALUES
    -- BRD (7 items -> paginasi halaman 1 & 2 pada 5/hal)
    (N'brd', N'DOC-P4-BRD-001', N'Core Architecture & API Gateway Specifications', N'v2.4.0', N'Published',
        N'{"filename":"BRD_Middleware_Gateway_v2.4.pdf","file_path":null,"size_bytes":2516582,"size_label":"2.4 MB","mime_type":"application/pdf","notes":"Spesifikasi kebutuhan bisnis utama untuk API Gateway dan layanan middleware."}'),
    (N'brd', N'DOC-P4-BRD-002', N'Payment Gateway Integration & Settlement Flow', N'v1.1.0', N'Published',
        N'{"filename":"BRD_Payment_Integration_v1.1.docx","file_path":null,"size_bytes":1887436,"size_label":"1.8 MB","mime_type":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","notes":"Alur integrasi pembayaran dan rekonsiliasi settlement."}'),
    (N'brd', N'DOC-P4-BRD-003', N'User Auth & Role-Based Access Control (RBAC) Requirements', N'v1.2.0', N'Published',
        N'{"filename":"BRD_User_Authentication_Flow.pdf","file_path":null,"size_bytes":1468006,"size_label":"1.4 MB","mime_type":"application/pdf","notes":"Persyaratan autentikasi LDAP @sdn.id, OTP, dan hierarki RBAC."}'),
    (N'brd', N'DOC-P4-BRD-004', N'Initial Requirements Scope & Compliance Baseline', N'v0.9.0', N'Draft',
        N'{"filename":"BRD_Draft_Scope_Compliance.docx","file_path":null,"size_bytes":942080,"size_label":"920 KB","mime_type":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","notes":"Draf awal ruang lingkup kepatuhan keamanan enterprise."}'),
    (N'brd', N'DOC-P4-BRD-005', N'Vendor & Third-Party API Onboarding Governance', N'v1.0.0', N'Published',
        N'{"filename":"BRD_Vendor_API_Onboarding.pdf","file_path":null,"size_bytes":1363148,"size_label":"1.3 MB","mime_type":"application/pdf","notes":"Standar onboarding mitra eksternal dan SLA API."}'),
    (N'brd', N'DOC-P4-BRD-006', N'Audit Trail & Regulatory Reporting Retention Policy', N'v1.3.0', N'Published',
        N'{"filename":"BRD_Audit_Retention_Policy.pdf","file_path":null,"size_bytes":1153433,"size_label":"1.1 MB","mime_type":"application/pdf","notes":"Kebijakan retensi log transaksi dan audit model."}'),
    (N'brd', N'DOC-P4-BRD-007', N'Multi-Region Failover & Business Continuity Plan', N'v1.0.0', N'Published',
        N'{"filename":"BRD_BCP_Failover_Plan.docx","file_path":null,"size_bytes":2097152,"size_label":"2.0 MB","mime_type":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","notes":"Rencana pemulihan bencana dan target RTO/RPO."}'),

    -- FSD (6 items -> paginasi halaman 1 & 2 pada 5/hal)
    (N'fsd', N'DOC-P4-FSD-001', N'Task Management & State Machine Engine', N'v1.3.0', N'Published',
        N'{"filename":"FSD_Task_Management_Module.pdf","file_path":null,"size_bytes":1992294,"size_label":"1.9 MB","mime_type":"application/pdf","notes":"Spesifikasi logika state machine perpindahan status Kanban dan kalkulasi progress."}'),
    (N'fsd', N'DOC-P4-FSD-002', N'JWT Authentication & Role-Based Access Control (RBAC)', N'v2.1.0', N'Published',
        N'{"filename":"FSD_JWT_RBAC_Specification.pdf","file_path":null,"size_bytes":2202009,"size_label":"2.1 MB","mime_type":"application/pdf","notes":"Detail teknis 3-Tier Services Pipeline dan Dual Audit Logging."}'),
    (N'fsd', N'DOC-P4-FSD-003', N'Webhook Dispatcher & Exponential Backoff Engine', N'v1.0.0', N'Published',
        N'{"filename":"FSD_Webhook_Dispatcher.pdf","file_path":null,"size_bytes":1258291,"size_label":"1.2 MB","mime_type":"application/pdf","notes":"Desain antrean async dan retry policy untuk webhook eksternal."}'),
    (N'fsd', N'DOC-P4-FSD-004', N'SLA Escalation Scheduler & Notification Trigger', N'v1.1.0', N'Published',
        N'{"filename":"FSD_SLA_Escalation_Engine.pdf","file_path":null,"size_bytes":1572864,"size_label":"1.5 MB","mime_type":"application/pdf","notes":"Aturan evaluasi deadline task dan eskalasi otomatis."}'),
    (N'fsd', N'DOC-P4-FSD-005', N'Rate Limiter & API Throttling Middleware', N'v1.4.0', N'Published',
        N'{"filename":"FSD_Rate_Limiter_Middleware.pdf","file_path":null,"size_bytes":983040,"size_label":"960 KB","mime_type":"application/pdf","notes":"Konfigurasi sliding window rate limiter per client key."}'),
    (N'fsd', N'DOC-P4-FSD-006', N'Async Partial View & AppApi Client Specification', N'v1.0.0', N'Published',
        N'{"filename":"FSD_Async_View_Pattern.md","file_path":null,"size_bytes":655360,"size_label":"640 KB","mime_type":"text/markdown","notes":"Standar rendering partial Blade async dan toast feedback."}'),

    -- PRD (3 items)
    (N'prd', N'DOC-P4-PRD-001', N'Real-time Collaborative Kanban & Sprint Planning Board', N'v2.0.0', N'Published',
        N'{"filename":"PRD_Syncboard_Kanban_v2.0.pdf","file_path":null,"size_bytes":3250585,"size_label":"3.1 MB","mime_type":"application/pdf","notes":"Acceptance criteria papan Kanban, Board & List View, dan Sprint Analytics."}'),
    (N'prd', N'DOC-P4-PRD-002', N'Project Documentation & Asset Repository Hub', N'v1.2.0', N'Published',
        N'{"filename":"PRD_Documentation_Hub_v1.2.docx","file_path":null,"size_bytes":1677721,"size_label":"1.6 MB","mime_type":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","notes":"User journey unggah dokumen, filter kategori, dan tracking versi."}'),
    (N'prd', N'DOC-P4-PRD-003', N'Executive Portfolio Dashboard & SLA Reporting', N'v1.0.0', N'Published',
        N'{"filename":"PRD_Portfolio_Analytics.pdf","file_path":null,"size_bytes":1468006,"size_label":"1.4 MB","mime_type":"application/pdf","notes":"Kebutuhan metrik KPI dan grafik Chart.js untuk manajemen."}'),

    -- ERD (2 items)
    (N'erd', N'DOC-P4-ERD-001', N'Master SQL Server Schema, Partitioning & Foreign Keys', N'v3.0.1', N'Published',
        N'{"filename":"ERD_SQLServer_Schema_v3.0.1.svg","file_path":null,"size_bytes":860160,"size_label":"840 KB","mime_type":"image/svg+xml","notes":"Skema relasi tabel utama db_sdnprojectmanagement termasuk RBAC dan Workspace."}'),
    (N'erd', N'DOC-P4-ERD-002', N'Analytics Data Warehouse & Audit Log Tables', N'v1.2.0', N'Published',
        N'{"filename":"ERD_Analytics_Audit_Schema.png","file_path":null,"size_bytes":1153433,"size_label":"1.1 MB","mime_type":"image/png","notes":"Struktur tabel log_services, log_models, dan metrik SLA."}'),

    -- Blueprint (2 items)
    (N'blueprint', N'DOC-P4-BLU-001', N'Cloud Infrastructure, Multi-AZ Kubernetes & VPC Topology', N'v1.1.0', N'Published',
        N'{"filename":"Blueprint_Cloud_MultiAZ.drawio.pdf","file_path":null,"size_bytes":4404019,"size_label":"4.2 MB","mime_type":"application/pdf","notes":"Diagram infrastruktur produksi, load balancer, dan topologi jaringan internal."}'),
    (N'blueprint', N'DOC-P4-BLU-002', N'CI/CD Automated Deployment & Blue-Green Rollout', N'v1.0.0', N'Published',
        N'{"filename":"Blueprint_CICD_Pipeline.drawio","file_path":null,"size_bytes":1887436,"size_label":"1.8 MB","mime_type":"application/octet-stream","notes":"Alur build, automated test, dan zero-downtime deployment."}'),

    -- Assets (2 items)
    (N'assets', N'DOC-P4-AST-001', N'UI/UX Design System & Component Tokens', N'v1.0.0', N'Published',
        N'{"filename":"Syncboard_UI_Kit_v1.0.zip","file_path":null,"size_bytes":13107200,"size_label":"12.5 MB","mime_type":"application/zip","notes":"Paket aset desain Bootstrap 5, palet warna, dan ikonografi standar Syncboard."}'),
    (N'assets', N'DOC-P4-AST-002', N'Brand Icons, Badges & Kanban Illustrations Pack', N'v1.1.0', N'Published',
        N'{"filename":"Syncboard_Icons_SVG_Pack.zip","file_path":null,"size_bytes":4718592,"size_label":"4.5 MB","mime_type":"application/zip","notes":"Kumpulan aset vektor SVG untuk dashboard dan modul workspace."}'),

    -- Other (2 items)
    (N'other', N'DOC-P4-OTH-001', N'Release Launch Checklist & QA Sign-off Sheet', N'v1.0.0', N'Published',
        N'{"filename":"QA_Launch_Checklist.xlsx","file_path":null,"size_bytes":524288,"size_label":"512 KB","mime_type":"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet","notes":"Daftar periksa kesiapan rilis dan verifikasi QA."}'),
    (N'other', N'DOC-P4-OTH-002', N'SOP Incident Response & Production Runbook', N'v1.0.0', N'Published',
        N'{"filename":"SOP_Incident_Runbook.docx","file_path":null,"size_bytes":786432,"size_label":"768 KB","mime_type":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","notes":"Panduan penanganan insiden produksi dan eskalasi tim on-call."}')
) AS d(doc_type, doc_code, title, latest_version, status, content_json)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_documents existing WHERE existing.doc_code = d.doc_code
);
GO

-- 2. Seed Riwayat Versi Awal (dbo.workspace_document_versions)
DECLARE @nowVer DATETIME2(0) = SYSDATETIME();
DECLARE @verUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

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
    N'Initial baseline document seeded for project_id = 4.',
    doc.content_json,
    @verUserId,
    @nowVer,
    @nowVer,
    @nowVer
FROM dbo.workspace_documents doc
WHERE doc.doc_code LIKE N'DOC-P4-%'
  AND NOT EXISTS (
    SELECT 1
    FROM dbo.workspace_document_versions v
    WHERE v.document_id = doc.id
      AND v.version = doc.latest_version
);
GO
