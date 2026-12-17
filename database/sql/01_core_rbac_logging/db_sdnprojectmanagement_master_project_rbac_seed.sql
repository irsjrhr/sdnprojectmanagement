-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Seed: Module & Permission untuk RBAC Workspace Project di App Master
-- CATATAN: File ini HANYA skrip SQL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @MasterAppId BIGINT = (SELECT TOP 1 id FROM dbo.app WHERE slug = N'master');

IF @MasterAppId IS NOT NULL
BEGIN
    -- 1. Seed 4 Module baru di App Master
    MERGE dbo.module AS target
    USING (VALUES
        (@MasterAppId, N'project-role',                 N'Project Role',        N'Manajemen role proyek workspace dan permission per modul proyek'),
        (@MasterAppId, N'project-module',               N'Project Module',      N'Manajemen daftar modul pada lingkup Workspace Project'),
        (@MasterAppId, N'project-permission',           N'Project Permission',  N'Manajemen daftar izin aksi per modul Workspace Project'),
        (@MasterAppId, N'project-active-authorization', N'Project Auth Matrix', N'Matriks otorisasi aktif proyek per user, role, dan modul')
    ) AS src (app_id, slug, name, description)
    ON target.app_id = src.app_id AND target.slug = src.slug
    WHEN NOT MATCHED THEN
        INSERT (app_id, name, slug, description, created_at, updated_at)
        VALUES (src.app_id, src.name, src.slug, src.description, SYSDATETIME(), SYSDATETIME());

    DECLARE @ModPrjRole BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MasterAppId AND slug = N'project-role');
    DECLARE @ModPrjMod  BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MasterAppId AND slug = N'project-module');
    DECLARE @ModPrjPerm BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MasterAppId AND slug = N'project-permission');
    DECLARE @ModPrjAuth BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MasterAppId AND slug = N'project-active-authorization');

    -- 2. Seed Permission App Master untuk Workspace Project RBAC
    MERGE dbo.permissions AS target
    USING (VALUES
        (@ModPrjRole, N'master.project-role.view'),
        (@ModPrjRole, N'master.project-role.create'),
        (@ModPrjRole, N'master.project-role.update'),
        (@ModPrjRole, N'master.project-role.delete'),
        (@ModPrjRole, N'master.project-role.permission'),

        (@ModPrjMod,  N'master.project-module.view'),
        (@ModPrjMod,  N'master.project-module.create'),
        (@ModPrjMod,  N'master.project-module.update'),
        (@ModPrjMod,  N'master.project-module.delete'),

        (@ModPrjPerm, N'master.project-permission.view'),
        (@ModPrjPerm, N'master.project-permission.create'),
        (@ModPrjPerm, N'master.project-permission.update'),
        (@ModPrjPerm, N'master.project-permission.delete'),

        (@ModPrjAuth, N'master.project-active-authorization.view')
    ) AS src (module_id, name)
    ON target.name = src.name
    WHEN NOT MATCHED THEN
        INSERT (name, guard_name, module_id, created_at, updated_at)
        VALUES (src.name, N'web', src.module_id, SYSDATETIME(), SYSDATETIME());

    -- 3. Grant otomatis ke role 'super admin' jika ada
    DECLARE @SuperAdminRoleId BIGINT = (SELECT TOP 1 id FROM dbo.roles WHERE LOWER(name) = N'super admin');
    IF @SuperAdminRoleId IS NOT NULL
    BEGIN
        INSERT INTO dbo.role_has_permissions (permission_id, role_id)
        SELECT p.id, @SuperAdminRoleId
        FROM dbo.permissions p
        WHERE p.name LIKE N'master.project-%'
          AND NOT EXISTS (
              SELECT 1 FROM dbo.role_has_permissions rhp
              WHERE rhp.permission_id = p.id AND rhp.role_id = @SuperAdminRoleId
          );
    END
END
GO
