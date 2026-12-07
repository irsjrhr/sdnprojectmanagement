-- ============================================================================
-- SQL Server (sqlsrv) Seed — Default Roles & Permissions (db_sdnprojectmanagement)
-- Project: SDN Project Management
-- Aman dijalankan ulang (menggunakan IF NOT EXISTS).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Insert Default Roles
INSERT INTO dbo.roles (name, guard_name, created_at, updated_at)
SELECT r.name, 'web', @now, @now
FROM (VALUES
    (N'super admin'),
    (N'Project Manager'),
    (N'Developer'),
    (N'DevOps')
) AS r(name)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.roles existing WHERE existing.name = r.name AND existing.guard_name = 'web'
);
GO

-- 2. Insert Default Permissions
DECLARE @now2 DATETIME2(0) = SYSDATETIME();

INSERT INTO dbo.permissions (name, guard_name, created_at, updated_at)
SELECT p.name, 'web', @now2, @now2
FROM (VALUES
    (N'workspace.dashboard.view'),
    (N'workspace.kanban-project.view'),
    (N'workspace.kanban-project.manage'),
    (N'workspace.kanban-task.view'),
    (N'workspace.kanban-task.manage'),
    (N'workspace.calendar-timeline.view'),
    (N'workspace.teams.view'),
    (N'workspace.sla.view'),
    (N'workspace.board.view'),
    (N'workspace.messages.view'),
    (N'workspace.category-status.view'),
    (N'workspace.setting.manage'),
    (N'workspace.documentation.view'),
    (N'workspace.documentation.manage'),
    (N'monitoring.dashboard.view'),
    (N'monitoring.servers.view'),
    (N'monitoring.traffic.view'),
    (N'monitoring.database.view'),
    (N'monitoring.domains.view'),
    (N'master.dashboard.view'),
    (N'master.role.manage'),
    (N'master.permission.manage'),
    (N'master.users.manage'),
    (N'setting.general.manage'),
    (N'setting.account.manage'),
    (N'setting.kanban.manage'),
    (N'setting.notifications.manage'),
    (N'setting.integrations.manage'),
    (N'setting.security.manage')
) AS p(name)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.permissions existing WHERE existing.name = p.name AND existing.guard_name = 'web'
);
GO

-- 3. Grant all permissions to 'super admin'
INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
CROSS JOIN dbo.roles r
WHERE r.name = N'super admin'
  AND NOT EXISTS (
      SELECT 1 FROM dbo.role_has_permissions rhp
      WHERE rhp.permission_id = p.id AND rhp.role_id = r.id
  );
GO
