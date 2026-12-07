-- ============================================================================
-- SQL Server (sqlsrv) DDL — Autentikasi & Autorisasi (db_sdnprojectmanagement)
-- Project: SDN Project Management
-- Catatan:
--   - Tabel RBAC menggunakan nama standar tanpa prefix `spatie_` sesuai `config/permission.php`.
--   - Aman dijalankan ulang (menggunakan pengecekan IF OBJECT_ID IS NULL).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Tabel Users (Autentikasi)
IF OBJECT_ID(N'dbo.users', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.users (
        id                  BIGINT IDENTITY(1,1) NOT NULL,
        name                NVARCHAR(255) NOT NULL,
        username            NVARCHAR(255) NULL,
        email               NVARCHAR(255) NOT NULL,
        email_verified_at   DATETIME2(0) NULL,
        password            NVARCHAR(255) NOT NULL,
        remember_token      NVARCHAR(100) NULL,
        created_at          DATETIME2(0) NULL,
        updated_at          DATETIME2(0) NULL,

        CONSTRAINT PK_users PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_users_email UNIQUE (email)
    );

    -- Unique index untuk username yang tidak NULL (mendukung multiple NULL di SQL Server)
    CREATE UNIQUE NONCLUSTERED INDEX UQ_users_username
        ON dbo.users (username)
        WHERE username IS NOT NULL;
END
GO

-- 2. Tabel Permissions (Spatie RBAC)
IF OBJECT_ID(N'dbo.permissions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.permissions (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        name        NVARCHAR(255) NOT NULL,
        guard_name  NVARCHAR(255) NOT NULL,
        created_at  DATETIME2(0) NULL,
        updated_at  DATETIME2(0) NULL,

        CONSTRAINT PK_permissions PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_permissions_name_guard UNIQUE (name, guard_name)
    );
END
GO

-- 3. Tabel Roles (Spatie RBAC)
IF OBJECT_ID(N'dbo.roles', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.roles (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        name        NVARCHAR(255) NOT NULL,
        guard_name  NVARCHAR(255) NOT NULL,
        created_at  DATETIME2(0) NULL,
        updated_at  DATETIME2(0) NULL,

        CONSTRAINT PK_roles PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_roles_name_guard UNIQUE (name, guard_name)
    );
END
GO

-- 4. Tabel Pivot Model -> Permissions (Spatie RBAC)
IF OBJECT_ID(N'dbo.model_has_permissions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.model_has_permissions (
        permission_id   BIGINT NOT NULL,
        model_type      NVARCHAR(255) NOT NULL,
        model_id        BIGINT NOT NULL,

        CONSTRAINT PK_model_has_permissions PRIMARY KEY CLUSTERED (permission_id ASC, model_id ASC, model_type ASC),
        CONSTRAINT FK_mhp_permission FOREIGN KEY (permission_id)
            REFERENCES dbo.permissions (id) ON DELETE CASCADE
    );

    CREATE NONCLUSTERED INDEX IX_model_has_permissions_model
        ON dbo.model_has_permissions (model_id ASC, model_type ASC);
END
GO

-- 5. Tabel Pivot Model -> Roles (Spatie RBAC)
IF OBJECT_ID(N'dbo.model_has_roles', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.model_has_roles (
        role_id     BIGINT NOT NULL,
        model_type  NVARCHAR(255) NOT NULL,
        model_id    BIGINT NOT NULL,

        CONSTRAINT PK_model_has_roles PRIMARY KEY CLUSTERED (role_id ASC, model_id ASC, model_type ASC),
        CONSTRAINT FK_mhr_role FOREIGN KEY (role_id)
            REFERENCES dbo.roles (id) ON DELETE CASCADE
    );

    CREATE NONCLUSTERED INDEX IX_model_has_roles_model
        ON dbo.model_has_roles (model_id ASC, model_type ASC);
END
GO

-- 6. Tabel Pivot Role -> Permissions (Spatie RBAC)
IF OBJECT_ID(N'dbo.role_has_permissions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.role_has_permissions (
        permission_id   BIGINT NOT NULL,
        role_id         BIGINT NOT NULL,

        CONSTRAINT PK_role_has_permissions PRIMARY KEY CLUSTERED (permission_id ASC, role_id ASC),
        CONSTRAINT FK_rhp_permission FOREIGN KEY (permission_id)
            REFERENCES dbo.permissions (id) ON DELETE CASCADE,
        CONSTRAINT FK_rhp_role FOREIGN KEY (role_id)
            REFERENCES dbo.roles (id) ON DELETE CASCADE
    );
END
GO
