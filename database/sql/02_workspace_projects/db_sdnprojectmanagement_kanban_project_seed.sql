-- ============================================================================
-- SQL Server (sqlsrv) Seed — Project, Tasks & Documentation:
--   SDN Project Management & Workspace Suite (based on TO DO KANBAN BOARD PROJECT.txt)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip seed (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================
USE [db_sdnprojectmanagement];


GO
DECLARE @now AS DATETIME2 (0) = SYSDATETIME();

DECLARE @defaultUserId AS BIGINT = (SELECT   TOP 1 id
                                    FROM     dbo.users
                                    ORDER BY id ASC);

-- ============================================================================
-- 1. Seed Project: SDN Project Management (dbo.workspace_projects)
-- ============================================================================
IF NOT EXISTS (SELECT 1
               FROM   dbo.workspace_projects
               WHERE  code = N'PRJ-KBP')
    BEGIN
        INSERT  INTO dbo.workspace_projects (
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
        VALUES                              (N'PRJ-KBP', N'SDN Project Management & Workspace Suite', N'sdnprojectmanagement.sdn.internal', N'Aplikasi manajemen proyek internal SDN berbasis Laravel 12 dengan 3-Tier Services Pipeline, Dual-Layer RBAC (App + Per-Project), Unified CMS Studio, Documentation Suite, SLA, Whiteboard, dan Dynamic GitHub Stream.', N'<h2>Project Overview — SDN Project Management &amp; Workspace Suite</h2><p>Platform manajemen proyek &amp; dokumentasi internal dengan standar arsitektur <strong>ARXINO DMS</strong> (3-Tier Services Pipeline, Mandatory Observer + Auditable, dan Partial Async Views).</p><ul><li><strong>Dual-Layer Authorization:</strong> App RBAC (Spatie) + Per-Project RBAC (<code>workspace_project_model_has_role</code>, <code>workspace_project_role_has_permission</code>).</li><li><strong>Documentation &amp; Unified CMS Studio:</strong> BRD, PRD, FSD, ERD, Blueprints, Project Overview CMS, Threaded Comments, dan M2M Templates.</li><li><strong>Collaboration &amp; DevOps:</strong> Kanban Board, Timeline/Gantt, SLA Watchlist, Whiteboard, Optimistic Messages, dan Dynamic GitHub Stream.</li></ul>', N'Platform & Internal Tools', N'badge-portal', N'fa-solid fa-diagram-project', N'in-progress', 92, N'High', @defaultUserId, '2026-08-01', '2026-12-31', @now, @now);
    END


GO
DECLARE @now2 AS DATETIME2 (0) = SYSDATETIME();

DECLARE @userId AS BIGINT = (SELECT   TOP 1 id
                             FROM     dbo.users
                             ORDER BY id ASC);

DECLARE @projectId AS BIGINT = (SELECT TOP 1 id
                                FROM   dbo.workspace_projects
                                WHERE  code = N'PRJ-KBP');

DECLARE @pmRoleId AS BIGINT = (SELECT   TOP 1 id
                               FROM     dbo.workspace_project_roles
                               WHERE    LOWER(name) = N'project manager'
                               ORDER BY id ASC);

IF @pmRoleId IS NULL
    SET @pmRoleId = (SELECT   TOP 1 id
                     FROM     dbo.workspace_project_roles
                     ORDER BY id ASC);

-- ============================================================================
-- 2. Seed Project Role Assignment (dbo.workspace_project_model_has_role)
-- ============================================================================
IF @projectId IS NOT NULL
   AND @userId IS NOT NULL
   AND @pmRoleId IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_model_has_role', N'U') IS NOT NULL
   AND NOT EXISTS (SELECT 1
                   FROM   dbo.workspace_project_model_has_role
                   WHERE  project_id = @projectId
                          AND model_id = @userId
                          AND model_type = N'App\Models\User')
    BEGIN
        INSERT  INTO dbo.workspace_project_model_has_role (
            project_role_id,
            project_id,
            model_type,
            model_id,
            availability_status,
            created_at,
            updated_at
        )
        VALUES                                            (@pmRoleId, @projectId, N'App\Models\User', @userId, N'online', @now2, @now2);
    END


GO
-- ============================================================================
-- 3. Seed SLA Policies (dbo.workspace_project_sla_tier)
-- ============================================================================
DECLARE @now3 AS DATETIME2 (0) = SYSDATETIME();

DECLARE @projectIdSla AS BIGINT = (SELECT TOP 1 id
                                   FROM   dbo.workspace_projects
                                   WHERE  code = N'PRJ-KBP');

IF @projectIdSla IS NOT NULL
    BEGIN
        INSERT INTO dbo.workspace_project_sla_tier (
            project_id,
            priority,
            target_hours,
            at_risk_threshold_hours,
            target_compliance_pct,
            created_at,
            updated_at
        )
        SELECT @projectIdSla,
               s.priority,
               s.target_hours,
               s.at_risk_threshold_hours,
               s.compliance_pct,
               @now3,
               @now3
        FROM   (VALUES (N'Urgent', 24, 6, 98.00), (N'High', 72, 16, 95.00), (N'Medium', 168, 24, 90.00), (N'Normal', 336, 48, 85.00)) AS s(priority, target_hours, at_risk_threshold_hours, compliance_pct)
        WHERE  NOT EXISTS (SELECT 1
                           FROM   dbo.workspace_project_sla_tier AS p
                           WHERE  p.project_id = @projectIdSla
                                  AND p.priority = s.priority);
    END


GO
-- ============================================================================
-- 4. Seed Tasks dari TO DO KANBAN BOARD PROJECT (dbo.workspace_project_tasks)
-- ============================================================================
DECLARE @now4 AS DATETIME2 (0) = SYSDATETIME();

DECLARE @userIdTask AS BIGINT = (SELECT   TOP 1 id
                                 FROM     dbo.users
                                 ORDER BY id ASC);

DECLARE @projectIdTask AS BIGINT = (SELECT TOP 1 id
                                    FROM   dbo.workspace_projects
                                    WHERE  code = N'PRJ-KBP');

IF @projectIdTask IS NOT NULL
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
        SELECT @projectIdTask,
               t.task_code,
               t.title,
               t.description,
               t.status,
               t.priority,
               @userIdTask,
               t.est_hours,
               t.due_date,
               t.progress,
               t.sort_order,
               @now4,
               @now4
        FROM   (VALUES (N'KBP-01', N'Unified Layouts Sidebar, Splash Screen & Modular CSS', N'Menyatukan sidebar/navigasi ke layouts/partials, splash screen animasi tirai + stuck fallback, ikon sdn.png, dan pemisahan style.css menjadi parsial.', N'completed', N'Medium', 12.0, '2026-08-20', 100, 1), (N'KBP-02', N'Authentication Suite (Login Tirai, OTP, Lupa Password & LDAP)', N'Implementasi Login, OTP Verification, Forgot Password 3 tahap dengan animasi tirai dan integrasi Active Directory @sdn.id.', N'completed', N'High', 16.0, '2026-09-01', 100, 2), (N'KBP-03', N'Kanban Project, Kanban Task, Calendar/Gantt Drilldown & Category Status', N'Pengelolaan proyek & task, modal breakdown calendar/timeline, scroll horizontal toolbar, category status, serta pemisahan tab async dengan URL sync.', N'completed', N'High', 24.0, '2026-09-20', 100, 3), (N'KBP-04', N'Module SLA Policies, Optimistic Messages & Whiteboard (workspace_boards)', N'Implementasi dashboard & policy SLA per proyek/prioritas, fitur Messages antar anggota, dan papan tulis Whiteboard dengan tautan proyek/task.', N'completed', N'High', 22.0, '2026-10-05', 100, 4), (N'KBP-05', N'Documentation Suite (BRD, FSD, PRD, ERD, Blueprints & Tracking Version)', N'Repository dokumen kategori terstruktur, tracking revisi semantik (Matrix & Tree), serta pemisahan view & edit dokumen.', N'completed', N'High', 20.0, '2026-10-20', 100, 5), (N'KBP-06', N'Dynamic GitHub Stream & Konfigurasi Repo per Proyek', N'Integrasi GitHub REST API v3 (commits, branches, events, compare diff, contributors), caching, dan konfigurasi terenkripsi workspace_project_github_configs.', N'completed', N'High', 18.0, '2026-11-05', 100, 6), (N'KBP-07', N'Dual-Layer RBAC (App Spatie + Per-Project RBAC & Active Auth Matrix)', N'Implementasi @canPermissionInProject, middleware project.can, pemisahan pesan 403 [Autorisasi Aplikasi] vs [Autorisasi Project], serta Active Auth Matrix.', N'completed', N'Urgent', 28.0, '2026-11-20', 100, 7), (N'KBP-08', N'Unified CMS Studio, M2M Templates & FK doc_type', N'Pembuatan Unified CMS Studio (/workspace/cms/{doc_source}/{doc_type}), relasi M2M workspace_document_type <-> workspace_cms_templates, dan konversi doc_type FK.', N'completed', N'Urgent', 24.0, '2026-12-05', 100, 8), (N'KBP-09', N'Project Overview CMS & Global Threaded Document Comments', N'Integrasi tab Overview proyek ke Unified CMS Studio (/workspace/cms/projects/overview) serta sidebar komentar global bertingkat (async per box).', N'completed', N'High', 16.0, '2026-12-12', 100, 9), (N'KBP-10', N'Konsolidasi workspace_project_model_has_role & 2-Gate Doc Auth', N'Konsolidasi workspace_project_members ke workspace_project_model_has_role, standarisasi workspace_project_role_has_permission, dan grouping project di Documentation.', N'completed', N'Urgent', 18.0, '2026-12-16', 100, 10), (N'KBP-11', N'Master Project RBAC Suite di App Master', N'Pembuatan menu & CRUD Master Project Role (+ createrolepermission per card), Project Module, Project Permission (Format Builder), dan Project Auth Matrix.', N'completed', N'High', 20.0, '2026-12-17', 100, 11), (N'KBP-12', N'Modal Analisis Dampak Hapus Proyek & Cascade Observer', N'Menampilkan modal ringkasan dampak CASCADE & SET NULL sebelum hapus proyek serta pelepasan FK workspace_project_boards & workspace_messages di WorkspaceProjectObserver.', N'completed', N'High', 10.0, '2026-12-17', 100, 12), (N'KBP-13', N'Eksekusi DDL/Seed di SQL Server & Verifikasi UAT End-to-End', N'Menjalankan seluruh skrip DDL/Seed terurut di database/sql/01..05 secara manual dan menguji alur 2-Gate Authorization pada role non-admin.', N'review', N'Urgent', 8.0, '2026-12-22', 80, 13), (N'KBP-14', N'Cleanup Tabel Legacy Pasca Migrasi Database', N'Drop tabel lama workspace_project_members, workspace_documents_template, dan workspace_project_role_has_permissions setelah seluruh data dipastikan termigrasi.', N'todo', N'Medium', 4.0, '2026-12-28', 0, 14)) AS t(task_code, title, description, status, priority, est_hours, due_date, progress, sort_order)
        WHERE  NOT EXISTS (SELECT 1
                           FROM   dbo.workspace_project_tasks AS existing
                           WHERE  existing.task_code = t.task_code);
    END


GO
-- ============================================================================
-- 5. Seed Documentation (dbo.workspace_documents & workspace_document_versions)
-- ============================================================================
DECLARE @now5 AS DATETIME2 (0) = SYSDATETIME();

DECLARE @userIdDoc AS BIGINT = (SELECT   TOP 1 id
                                FROM     dbo.users
                                ORDER BY id ASC);

DECLARE @projectIdDoc AS BIGINT = (SELECT TOP 1 id
                                   FROM   dbo.workspace_projects
                                   WHERE  code = N'PRJ-KBP');

DECLARE @brdTypeId AS BIGINT = (SELECT TOP 1 id
                                FROM   dbo.workspace_document_type
                                WHERE  slug = N'brd');

DECLARE @fsdTypeId AS BIGINT = (SELECT TOP 1 id
                                FROM   dbo.workspace_document_type
                                WHERE  slug = N'fsd');

IF @projectIdDoc IS NOT NULL
   AND @brdTypeId IS NOT NULL
   AND NOT EXISTS (SELECT 1
                   FROM   dbo.workspace_documents
                   WHERE  doc_code = N'BRD-KBP-01')
    BEGIN
        INSERT  INTO dbo.workspace_documents (
            project_id,
            doc_type,
            doc_code,
            title,
            latest_version,
            status,
            content_mode,
            content_body,
            author_id,
            created_at,
            updated_at
        )
        VALUES                               (@projectIdDoc, @brdTypeId, N'BRD-KBP-01', N'BRD SDN Project Management, Dual-Layer RBAC & Documentation Suite', N'v1.0.0', N'Published', N'cms', N'<h1>BRD SDN Project Management</h1><p>Dokumen kebutuhan bisnis untuk pengelolaan proyek, task Kanban, SLA, Whiteboard, GitHub Stream, serta tata kelola akses 2-Gate (App RBAC + Project RBAC).</p>', @userIdDoc, @now5, @now5);
    END

IF @projectIdDoc IS NOT NULL
   AND @fsdTypeId IS NOT NULL
   AND NOT EXISTS (SELECT 1
                   FROM   dbo.workspace_documents
                   WHERE  doc_code = N'FSD-KBP-01')
    BEGIN
        INSERT  INTO dbo.workspace_documents (
            project_id,
            doc_type,
            doc_code,
            title,
            latest_version,
            status,
            content_mode,
            content_body,
            author_id,
            created_at,
            updated_at
        )
        VALUES                               (@projectIdDoc, @fsdTypeId, N'FSD-KBP-01', N'FSD Arsitektur 19 Tabel Workspace, Unified CMS & Master Project RBAC', N'v1.0.0', N'Published', N'cms', N'<h1>FSD Arsitektur Workspace</h1><p>Spesifikasi teknis 19 tabel aktif Workspace, 3-Tier Services Pipeline, Observer + Auditable, M2M CMS Templates, dan Master Project RBAC.</p>', @userIdDoc, @now5, @now5);
    END

INSERT INTO dbo.workspace_document_versions (
    document_id,
    version,
    changelog,
    released_by,
    released_at
)
SELECT d.id,
       d.latest_version,
       N'Initial release dokumentasi proyek SDN Project Management.',
       @userIdDoc,
       @now5
FROM   dbo.workspace_documents AS d
WHERE  d.doc_code IN (N'BRD-KBP-01', N'FSD-KBP-01')
       AND NOT EXISTS (SELECT 1
                       FROM   dbo.workspace_document_versions AS v
                       WHERE  v.document_id = d.id
                              AND v.version = d.latest_version);