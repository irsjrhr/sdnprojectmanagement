-- ============================================================================
-- SQL Server (sqlsrv) Query Pengecekan — Hierarki RBAC User
-- Database: db_sdnprojectmanagement
-- Relasi  :
--   - role   [1] -> [N] permission  (role_has_permissions)
--   - module [1] -> [N] permission  (permissions.module_id)
--   - app    [1] -> [N] module      (module.app_id)
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- Mengetahui role, permission, module, dan app suatu user
DECLARE @username VARCHAR(100) = '21008640';

SELECT
    Nama       = u.name,
    role       = r.name,
    permission = p.name,
    module     = m.name,
    app        = a.name
FROM dbo.users u
INNER JOIN dbo.model_has_roles mr
    ON u.id = mr.model_id
INNER JOIN dbo.roles r
    ON mr.role_id = r.id
INNER JOIN dbo.role_has_permissions rp
    ON r.id = rp.role_id
INNER JOIN dbo.permissions p
    ON rp.permission_id = p.id
INNER JOIN dbo.module m
    ON p.module_id = m.id
INNER JOIN dbo.app a
    ON m.app_id = a.id
WHERE 0 = 0
  AND u.username = @username;
GO

-- Referensi Kolom Relasi:
-- permission : id | module_id
-- module     : id | app_id
-- app        : id
--
-- Jenis Relasi:
-- role   1 - n permission
-- module 1 - n permission
-- app    1 - n module
