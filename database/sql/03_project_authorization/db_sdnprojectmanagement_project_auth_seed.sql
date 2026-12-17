-- ============================================================================
-- SQL Server (sqlsrv) Seed — Project-Level Workspace Authorization (11 Modules)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual di SSMS setelah db_sdnprojectmanagement_project_auth_ddl.sql.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Seed 11 Master Project Modules (sesuai tab navigasi Kanban Task)
INSERT INTO dbo.workspace_project_module (slug, name, icon, description, sort_order, is_active, created_at, updated_at)
SELECT m.slug, m.name, m.icon, m.description, m.sort_order, 1, @now, @now
FROM (VALUES
    (N'kanban-board',         N'Kanban Board',         N'fa-solid fa-table-columns text-primary',  N'Papan Kanban utama untuk pengelolaan task proyek.',               1),
    (N'board-list-view',      N'Board & List View',    N'fa-solid fa-list-check text-info',        N'Tampilan grid kartu & tabel terstruktur daftar task.',          2),
    (N'portofolio-dashboard', N'Portofolio Dashboard', N'fa-solid fa-chart-pie text-primary',      N'Ringkasan metrik dan analitik portofolio proyek.',              3),
    (N'sprint-analytics',     N'Sprint Analytics',     N'fa-solid fa-gauge-high text-success',     N'Grafik effort, velocity, dan beban kerja assignee.',            4),
    (N'calendar-timeline',    N'Calendar & Timeline',  N'fa-regular fa-calendar-days text-info',   N'Kalender jadwal dan timeline Gantt proyek.',                    5),
    (N'documentation',        N'Documentation',        N'fa-regular fa-folder-open text-warning',  N'Repositori dokumen BRD, FSD, PRD, ERD, dan Blueprint proyek.',  6),
    (N'teams',                N'Teams',                N'fa-solid fa-users text-primary',          N'Manajemen anggota tim dan peran di dalam proyek.',              7),
    (N'board-whiteboard',     N'Board Whiteboard',     N'fa-solid fa-chalkboard-user text-primary',N'Kanvas whiteboard kolaboratif dan daftar board proyek.',        8),
    (N'setting',              N'Setting',              N'fa-solid fa-gear text-secondary',         N'Informasi konfigurasi dan pengaturan proyek.',                    9),
    (N'github-stream',        N'GitHub Stream',        N'fa-brands fa-github text-dark',           N'Stream aktivitas commit, branch, dan sinkronisasi GitHub.',    10),
    (N'overview',             N'Overview',             N'fa-solid fa-circle-info text-warning',    N'Ringkasan umum informasi dan progres proyek.',                 11)
) AS m(slug, name, icon, description, sort_order)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_project_module existing WHERE existing.slug = m.slug
);
GO

DECLARE @now2 DATETIME2(0) = SYSDATETIME();

-- 2. Seed Master Project Permissions per Module
INSERT INTO dbo.workspace_project_permissions (project_module_id, slug, name, group_name, description, created_at, updated_at)
SELECT mod.id, p.slug, p.name, mod.name, p.description, @now2, @now2
FROM (VALUES
    (N'kanban-board',         N'kanban-board.view',         N'Lihat Kanban Board',             N'Melihat papan Kanban task proyek.'),
    (N'kanban-board',         N'kanban-board.create',       N'Buat Task Baru',                 N'Menambahkan task baru di Kanban Board.'),
    (N'kanban-board',         N'kanban-board.update',       N'Ubah Detail Task',               N'Mengubah informasi, prioritas, assignee, dan checklist task.'),
    (N'kanban-board',         N'kanban-board.move_status',  N'Pindah Status Task',             N'Memindahkan status task (Drag & Drop / Dropdown status).'),
    (N'kanban-board',         N'kanban-board.delete',       N'Hapus Task',                     N'Menghapus task dari proyek.'),
    (N'board-list-view',      N'board-list.view',           N'Lihat Board & List View',        N'Mengakses tab Board & List View pada proyek.'),
    (N'portofolio-dashboard', N'dashboard.view',            N'Lihat Portofolio Dashboard',     N'Mengakses tab Portofolio Dashboard proyek.'),
    (N'sprint-analytics',     N'sprint-analytics.view',     N'Lihat Sprint Analytics',         N'Mengakses tab Sprint Analytics proyek.'),
    (N'calendar-timeline',    N'calendar-timeline.view',    N'Lihat Calendar & Timeline',      N'Mengakses tab Calendar & Timeline proyek.'),
    (N'calendar-timeline',    N'calendar-timeline.schedule',N'Ubah Jadwal / Timeline Task',    N'Mengubah tanggal mulai, tenggat, atau prioritas di Timeline.'),
    (N'documentation',        N'documentation.view',        N'Lihat Dokumen Proyek',           N'Mengakses tab Documentation dan mengunduh dokumen.'),
    (N'documentation',        N'documentation.upload',      N'Upload / Edit Dokumen',          N'Mengunggah dan memperbarui dokumen proyek (BRD, FSD, PRD, ERD, Blueprint).'),
    (N'documentation',        N'documentation.delete',      N'Hapus Dokumen',                  N'Menghapus dokumen dari repositori proyek.'),
    (N'documentation',        N'documentation.comment.view',   N'Lihat Komentar Dokumen',        N'Melihat diskusi dan komentar pada dokumen proyek.'),
    (N'documentation',        N'documentation.comment.create', N'Tambah Komentar Dokumen',       N'Menulis dan membalas komentar pada dokumen proyek.'),
    (N'documentation',        N'documentation.comment.manage', N'Kelola Komentar Dokumen',       N'Menandai resolved/reopen atau memoderasi komentar dokumen.'),
    (N'teams',                N'teams.view',                N'Lihat Anggota Tim',              N'Mengakses tab Teams dan melihat daftar anggota proyek.'),
    (N'teams',                N'teams.manage',              N'Kelola Anggota Tim',             N'Menambah, mengubah role, atau menghapus anggota tim proyek.'),
    (N'board-whiteboard',     N'board-whiteboard.view',     N'Lihat Board Whiteboard',         N'Mengakses tab Board (Whiteboard) dan membuka board proyek.'),
    (N'board-whiteboard',     N'board-whiteboard.manage',   N'Kelola Whiteboard',              N'Membuat, menggambar, menyimpan, dan menghapus whiteboard proyek.'),
    (N'setting',              N'setting.view',              N'Lihat Setting Proyek',           N'Mengakses tab Setting proyek.'),
    (N'setting',              N'setting.manage',            N'Kelola Setting Proyek',          N'Mengubah konfigurasi dan pengaturan proyek.'),
    (N'github-stream',        N'github-stream.view',        N'Lihat GitHub Stream',            N'Mengakses tab GitHub Stream proyek.'),
    (N'github-stream',        N'github-stream.sync',        N'Sinkronisasi GitHub Stream',     N'Melakukan sinkronisasi stream repository GitHub proyek.'),
    (N'overview',             N'overview.view',             N'Lihat Overview Proyek',          N'Mengakses tab Overview ringkasan proyek.')
) AS p(mod_slug, slug, name, description)
INNER JOIN dbo.workspace_project_module mod ON mod.slug = p.mod_slug
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_project_permissions existing WHERE existing.slug = p.slug
);
GO

-- 3. Mapping Role -> Permissions (workspace_project_role_has_permission)
-- Project Lead & Project Manager: Semua izin
INSERT INTO dbo.workspace_project_role_has_permission (project_role_id, project_permission_id)
SELECT r.id, p.id
FROM dbo.workspace_project_roles r
CROSS JOIN dbo.workspace_project_permissions p
WHERE r.name IN (N'Project Lead', N'Project Manager')
  AND NOT EXISTS (
      SELECT 1 FROM dbo.workspace_project_role_has_permission x
      WHERE x.project_role_id = r.id AND x.project_permission_id = p.id
  );
GO

-- Developer / Designer / DevOps: Semua view + create/update/move task, schedule, upload doc, manage whiteboard, sync github
INSERT INTO dbo.workspace_project_role_has_permission (project_role_id, project_permission_id)
SELECT r.id, p.id
FROM dbo.workspace_project_roles r
INNER JOIN dbo.workspace_project_permissions p
    ON p.slug IN (
        N'kanban-board.view', N'kanban-board.create', N'kanban-board.update', N'kanban-board.move_status',
        N'board-list.view', N'dashboard.view', N'sprint-analytics.view',
        N'calendar-timeline.view', N'calendar-timeline.schedule',
        N'documentation.view', N'documentation.upload', N'documentation.comment.view', N'documentation.comment.create',
        N'teams.view',
        N'board-whiteboard.view', N'board-whiteboard.manage',
        N'setting.view',
        N'github-stream.view', N'github-stream.sync',
        N'overview.view'
    )
WHERE r.name IN (N'Lead Backend', N'Frontend Developer', N'Fullstack Developer', N'UI/UX Designer', N'DevOps Engineer')
  AND NOT EXISTS (
      SELECT 1 FROM dbo.workspace_project_role_has_permission x
      WHERE x.project_role_id = r.id AND x.project_permission_id = p.id
  );
GO

-- QA Engineer: Semua view + create/update/move task + upload doc
INSERT INTO dbo.workspace_project_role_has_permission (project_role_id, project_permission_id)
SELECT r.id, p.id
FROM dbo.workspace_project_roles r
INNER JOIN dbo.workspace_project_permissions p
    ON p.slug IN (
        N'kanban-board.view', N'kanban-board.create', N'kanban-board.update', N'kanban-board.move_status',
        N'board-list.view', N'dashboard.view', N'sprint-analytics.view',
        N'calendar-timeline.view',
        N'documentation.view', N'documentation.upload', N'documentation.comment.view', N'documentation.comment.create',
        N'teams.view', N'board-whiteboard.view', N'setting.view', N'github-stream.view', N'overview.view'
    )
WHERE r.name = N'QA Engineer'
  AND NOT EXISTS (
      SELECT 1 FROM dbo.workspace_project_role_has_permission x
      WHERE x.project_role_id = r.id AND x.project_permission_id = p.id
  );
GO

-- 4. Backfill workspace_project_model_has_role dari workspace_project_members (hanya jika tabel lama masih ada)
IF OBJECT_ID(N'dbo.workspace_project_members', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.workspace_project_members', N'project_role_id') IS NOT NULL
    BEGIN
        UPDATE m
        SET m.project_role_id = r.id
        FROM dbo.workspace_project_members m
        INNER JOIN dbo.workspace_project_roles r
            ON LOWER(LTRIM(RTRIM(m.project_role))) = LOWER(LTRIM(RTRIM(r.name)))
        WHERE m.project_role_id IS NULL;
    END

    INSERT INTO dbo.workspace_project_model_has_role (project_role_id, project_id, model_type, model_id, availability_status, created_at, updated_at)
    SELECT
        r.id,
        m.project_id,
        N'App\Models\User',
        m.user_id,
        ISNULL(NULLIF(LTRIM(RTRIM(m.availability_status)), N''), N'Available'),
        ISNULL(m.created_at, SYSDATETIME()),
        ISNULL(m.updated_at, SYSDATETIME())
    FROM dbo.workspace_project_members m
    INNER JOIN dbo.workspace_project_roles r
        ON (COL_LENGTH(N'dbo.workspace_project_members', N'project_role_id') IS NOT NULL AND m.project_role_id = r.id)
        OR LOWER(LTRIM(RTRIM(m.project_role))) = LOWER(LTRIM(RTRIM(r.name)))
    WHERE m.project_id IS NOT NULL
      AND m.user_id IS NOT NULL
      AND NOT EXISTS (
          SELECT 1 FROM dbo.workspace_project_model_has_role mhr
          WHERE mhr.project_id = m.project_id
            AND mhr.model_id = m.user_id
            AND mhr.model_type = N'App\Models\User'
      );
END
GO
