-- ============================================================================
-- SQL Server (sqlsrv) Seed — App Workspace, Modules & Permissions
-- Database: db_sdnprojectmanagement
-- Format  : <app.slug>.<module.slug>.<fiture>
-- Sumber  : Seluruh fitur pada routes/web.php grup /workspace/*
-- Aman dijalankan ulang (idempotent).
-- ============================================================================
USE [db_sdnprojectmanagement];


GO
DECLARE @now AS DATETIME2 (0) = SYSDATETIME();

-- 1. Pastikan App 'Workspace' (slug: workspace) tersedia di dbo.app
INSERT INTO dbo.app (
    name,
    slug,
    description,
    is_active,
    created_at,
    updated_at
)
SELECT N'Workspace',
       N'workspace',
       N'Aplikasi manajemen proyek, kanban, timeline, SLA, board, dan dokumentasi',
       1,
       @now,
       @now
WHERE  NOT EXISTS (SELECT 1
                   FROM   dbo.app
                   WHERE  LOWER(slug) = N'workspace');

DECLARE @workspaceAppId AS BIGINT = (SELECT TOP 1 id
                                     FROM   dbo.app
                                     WHERE  LOWER(slug) = N'workspace');

-- 2. Insert seluruh Module fitur Workspace di bawah App Workspace
INSERT INTO dbo.module (
    app_id,
    name,
    slug,
    description,
    created_at,
    updated_at
)
SELECT @workspaceAppId,
       m.name,
       m.slug,
       m.description,
       @now,
       @now
FROM   (VALUES (N'Dashboard', N'dashboard', N'Dashboard ringkasan proyek dan progres workspace'), (N'Kanban Project', N'kanban-project', N'Manajemen daftar dan papan Kanban proyek'), (N'Kanban Task', N'kanban-task', N'Manajemen tugas Kanban per proyek'), (N'Calendar & Timeline', N'calendar-timeline', N'Kalender jadwal dan linimasa proyek'), (N'Teams', N'teams', N'Manajemen anggota tim workspace'), (N'SLA', N'sla', N'Pemantauan dan konfigurasi Service Level Agreement'), (N'Board', N'board', N'Papan kerja dan kolaborasi visual proyek'), (N'Messages', N'messages', N'Pesan dan diskusi tim pada workspace'), (N'Category Status', N'category-status', N'Manajemen kategori dan status tugas proyek'), (N'Setting', N'setting', N'Pengaturan khusus workspace'), (N'Documentation', N'documentation', N'Dokumentasi proyek (BRD, FSD, PRD, ERD, Blueprints, Tracking Version)')) AS m(name, slug, description)
WHERE  @workspaceAppId IS NOT NULL
       AND NOT EXISTS (SELECT 1
                       FROM   dbo.module AS existing
                       WHERE  existing.app_id = @workspaceAppId
                              AND LOWER(existing.slug) = LOWER(m.slug));

-- 3. Insert seluruh Permission (format: workspace.<module.slug>.<fiture>) + relasi module_id
INSERT INTO dbo.permissions (
    name,
    guard_name,
    module_id,
    created_at,
    updated_at
)
SELECT N'workspace.' + p.module_slug + N'.' + p.fiture,
       N'web',
       m.id,
       @now,
       @now
FROM   (VALUES -- Dashboard
       (N'dashboard', N'view'), -- Kanban Project
       (N'kanban-project', N'view'), (N'kanban-project', N'create'), (N'kanban-project', N'update'), (N'kanban-project', N'delete'), (N'kanban-project', N'kanban-board.view'), (N'kanban-project', N'board-list.view'), (N'kanban-project', N'dashboard.view'), (N'kanban-project', N'calendar-timeline.view'), (N'kanban-project', N'role-permission.view'), (N'kanban-project', N'role-permission.manage'), -- Kanban Task
       (N'kanban-task', N'view'), (N'kanban-task', N'create'), (N'kanban-task', N'update'), (N'kanban-task', N'delete'), -- Calendar & Timeline
       (N'calendar-timeline', N'view'), (N'calendar-timeline', N'manage'), -- Teams
       (N'teams', N'view'), (N'teams', N'manage'), -- SLA
       (N'sla', N'view'), (N'sla', N'manage'), -- Board
       (N'board', N'view'), (N'board', N'manage'), -- Messages
       (N'messages', N'view'), (N'messages', N'send'), -- Category Status
       (N'category-status', N'view'), (N'category-status', N'manage'), -- Setting
       (N'setting', N'view'), (N'setting', N'manage'), -- Documentation (BRD, FSD, PRD, ERD, Blueprints, Tracking Version)
       (N'documentation', N'brd.view'), (N'documentation', N'brd.manage'), (N'documentation', N'fsd.view'), (N'documentation', N'fsd.manage'), (N'documentation', N'prd.view'), (N'documentation', N'prd.manage'), (N'documentation', N'erd.view'), (N'documentation', N'erd.manage'), (N'documentation', N'blueprints.view'), (N'documentation', N'blueprints.manage'), (N'documentation', N'tracking-version.view'), (N'documentation', N'tracking-version.manage'), (N'documentation', N'templates.view'), (N'documentation', N'templates.manage'), (N'documentation', N'comments.view'), (N'documentation', N'comments.create'), (N'documentation', N'comments.manage')) AS p(module_slug, fiture)
       INNER JOIN
       dbo.module AS m
       ON m.app_id = @workspaceAppId
          AND LOWER(m.slug) = LOWER(p.module_slug)
WHERE  NOT EXISTS (SELECT 1
                   FROM   dbo.permissions AS existing
                   WHERE  LOWER(existing.name) = LOWER(N'workspace.' + p.module_slug + N'.' + p.fiture)
                          AND existing.guard_name = N'web');

-- 4. Grant seluruh permission Workspace ke role 'super admin'
INSERT INTO dbo.role_has_permissions (
    permission_id,
    role_id
)
SELECT p.id,
       r.id
FROM   dbo.permissions AS p
       INNER JOIN
       dbo.module AS m
       ON p.module_id = m.id
       CROSS JOIN dbo.roles AS r
WHERE  m.app_id = @workspaceAppId
       AND LOWER(r.name) = N'super admin'
       AND NOT EXISTS (SELECT 1
                       FROM   dbo.role_has_permissions AS rhp
                       WHERE  rhp.permission_id = p.id
                              AND rhp.role_id = r.id);


GO
-- 5. Verifikasi Module & Permission App Workspace
SELECT   a.name AS app_name,
         m.name AS module_name,
         m.slug AS module_slug,
         p.name AS permission_name
FROM     dbo.app AS a
         INNER JOIN
         dbo.module AS m
         ON m.app_id = a.id
         LEFT OUTER JOIN
         dbo.permissions AS p
         ON p.module_id = m.id
WHERE    LOWER(a.slug) = N'workspace'
ORDER BY m.name, p.name;