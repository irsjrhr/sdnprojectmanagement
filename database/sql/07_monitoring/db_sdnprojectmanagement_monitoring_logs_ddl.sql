-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL & RBAC Seed: log_logins + Permissions Monitoring Logs (Model, Services, Login)
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Tabel dbo.log_logins (Pencatatan Aktivitas Autentikasi: Login & Logout)
IF OBJECT_ID(N'dbo.log_logins', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.log_logins (
        id               BIGINT IDENTITY(1,1) NOT NULL,
        user_id          BIGINT        NULL,
        login_identifier NVARCHAR(150) NOT NULL,
        auth_provider    NVARCHAR(20)  NOT NULL CONSTRAINT DF_log_logins_prov DEFAULT (N'LOCAL'),   -- LOCAL | LDAP
        event            NVARCHAR(30)  NOT NULL,                                                    -- LOGIN_SUCCESS | LOGIN_FAILED | LOGOUT | LOCKED
        status           NVARCHAR(20)  NOT NULL,                                                    -- SUCCESS | FAILED
        ip_address       NVARCHAR(45)  NULL,
        user_agent       NVARCHAR(500) NULL,
        message          NVARCHAR(500) NULL,
        logged_at        DATETIME2(0)  NOT NULL CONSTRAINT DF_log_logins_at DEFAULT (SYSDATETIME()),
        created_at       DATETIME2(0)  NULL,
        updated_at       DATETIME2(0)  NULL,

        CONSTRAINT PK_log_logins PRIMARY KEY CLUSTERED (id ASC)
    );

    CREATE NONCLUSTERED INDEX IX_log_logins_event_logged
        ON dbo.log_logins (event ASC, logged_at DESC);

    CREATE NONCLUSTERED INDEX IX_log_logins_identifier
        ON dbo.log_logins (login_identifier ASC, logged_at DESC);
END
GO

-- 2. Seed Module & Permissions RBAC untuk Monitoring Logs
DECLARE @MonAppId BIGINT = (SELECT TOP 1 id FROM dbo.app WHERE slug = N'monitoring');

IF @MonAppId IS NOT NULL
BEGIN
    MERGE dbo.module AS target
    USING (VALUES
        (@MonAppId, N'logs', N'System & Audit Logs', N'Pemantauan log model observer, log services pipeline, dan log autentikasi login')
    ) AS src (app_id, slug, name, description)
    ON target.app_id = src.app_id AND target.slug = src.slug
    WHEN NOT MATCHED THEN
        INSERT (app_id, name, slug, description, created_at, updated_at)
        VALUES (src.app_id, src.name, src.slug, src.description, SYSDATETIME(), SYSDATETIME());

    DECLARE @ModLogs BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'logs');

    MERGE dbo.permissions AS target
    USING (VALUES
        (@ModLogs, N'monitoring.logs.models.view'),
        (@ModLogs, N'monitoring.logs.services.view'),
        (@ModLogs, N'monitoring.logs.logins.view')
    ) AS src (module_id, name)
    ON target.name = src.name
    WHEN NOT MATCHED AND src.module_id IS NOT NULL THEN
        INSERT (name, guard_name, module_id, created_at, updated_at)
        VALUES (src.name, N'web', src.module_id, SYSDATETIME(), SYSDATETIME());

    DECLARE @SuperAdminRoleId BIGINT = (SELECT TOP 1 id FROM dbo.roles WHERE LOWER(name) = N'super admin');
    IF @SuperAdminRoleId IS NOT NULL
    BEGIN
        INSERT INTO dbo.role_has_permissions (permission_id, role_id)
        SELECT p.id, @SuperAdminRoleId
        FROM dbo.permissions p
        WHERE p.name LIKE N'monitoring.logs.%'
          AND NOT EXISTS (
              SELECT 1 FROM dbo.role_has_permissions rhp
              WHERE rhp.permission_id = p.id AND rhp.role_id = @SuperAdminRoleId
          );
    END
END
GO
