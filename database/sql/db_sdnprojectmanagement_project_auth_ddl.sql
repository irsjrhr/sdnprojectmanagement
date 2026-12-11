-- ============================================================================
-- SQL Server (sqlsrv) DDL — Project-Level Workspace Authorization
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual di SSMS pada database db_sdnprojectmanagement.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Tabel Master Module per Project (1-to-Many ke workspace_project_permissions)
IF OBJECT_ID(N'dbo.workspace_project_module', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_module (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        slug        NVARCHAR(60)  NOT NULL,
        name        NVARCHAR(100) NOT NULL,
        icon        NVARCHAR(80)  NULL,
        description NVARCHAR(255) NULL,
        sort_order  INT           NOT NULL CONSTRAINT DF_ws_prj_mod_sort DEFAULT (0),
        is_active   BIT           NOT NULL CONSTRAINT DF_ws_prj_mod_active DEFAULT (1),
        created_at  DATETIME2(0)  NULL,
        updated_at  DATETIME2(0)  NULL,
        deleted_at  DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_module PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_project_module_slug UNIQUE (slug)
    );
END
GO

-- 2. Tabel Master Permission per Project
IF OBJECT_ID(N'dbo.workspace_project_permissions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_permissions (
        id                BIGINT IDENTITY(1,1) NOT NULL,
        project_module_id BIGINT        NULL,
        slug              NVARCHAR(80)  NOT NULL,
        name              NVARCHAR(120) NOT NULL,
        group_name        NVARCHAR(60)  NOT NULL CONSTRAINT DF_ws_prj_perms_group DEFAULT (N'General'),
        description       NVARCHAR(255) NULL,
        created_at        DATETIME2(0)  NULL,
        updated_at        DATETIME2(0)  NULL,
        deleted_at        DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_permissions PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_project_permissions_slug UNIQUE (slug),
        CONSTRAINT FK_ws_prj_perms_module FOREIGN KEY (project_module_id)
            REFERENCES dbo.workspace_project_module(id)
    );
END
GO

IF OBJECT_ID(N'dbo.workspace_project_permissions', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_project_permissions', N'project_module_id') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_permissions
        ADD project_module_id BIGINT NULL;

    ALTER TABLE dbo.workspace_project_permissions
        ADD CONSTRAINT FK_ws_prj_perms_module FOREIGN KEY (project_module_id)
            REFERENCES dbo.workspace_project_module(id);
END
GO

-- 3. Tabel Pivot: workspace_role_has_permission (Project Role <-> Project Permission)
IF OBJECT_ID(N'dbo.workspace_role_has_permission', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_role_has_permission (
        project_role_id       BIGINT NOT NULL,
        project_permission_id BIGINT NOT NULL,

        CONSTRAINT PK_workspace_role_has_permission PRIMARY KEY CLUSTERED (project_role_id ASC, project_permission_id ASC),
        CONSTRAINT FK_ws_rhp_role FOREIGN KEY (project_role_id)
            REFERENCES dbo.workspace_project_roles(id) ON DELETE CASCADE,
        CONSTRAINT FK_ws_rhp_perm FOREIGN KEY (project_permission_id)
            REFERENCES dbo.workspace_project_permissions(id) ON DELETE CASCADE
    );
END
GO

-- Migrasi data jika tabel lama workspace_project_role_has_permissions sempat dibuat
IF OBJECT_ID(N'dbo.workspace_project_role_has_permissions', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_role_has_permission', N'U') IS NOT NULL
BEGIN
    INSERT INTO dbo.workspace_role_has_permission (project_role_id, project_permission_id)
    SELECT old.project_role_id, old.project_permission_id
    FROM dbo.workspace_project_role_has_permissions old
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.workspace_role_has_permission cur
        WHERE cur.project_role_id = old.project_role_id
          AND cur.project_permission_id = old.project_permission_id
    );
END
GO

-- 4. Tabel Pivot: workspace_model_has_role (Model/User <-> Project Role per Project)
IF OBJECT_ID(N'dbo.workspace_model_has_role', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_model_has_role (
        project_role_id BIGINT        NOT NULL,
        project_id      BIGINT        NOT NULL,
        model_type      NVARCHAR(191) NOT NULL CONSTRAINT DF_ws_mhr_model_type DEFAULT (N'App\Models\User'),
        model_id        BIGINT        NOT NULL,

        CONSTRAINT PK_workspace_model_has_role PRIMARY KEY CLUSTERED (project_role_id ASC, project_id ASC, model_id ASC, model_type ASC),
        CONSTRAINT UQ_ws_model_has_role_per_project UNIQUE (project_id, model_id, model_type),
        CONSTRAINT FK_ws_mhr_role FOREIGN KEY (project_role_id)
            REFERENCES dbo.workspace_project_roles(id) ON DELETE CASCADE,
        CONSTRAINT FK_ws_mhr_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects(id) ON DELETE CASCADE
    );

    CREATE NONCLUSTERED INDEX IX_ws_mhr_model
        ON dbo.workspace_model_has_role (model_id ASC, model_type ASC);
END
GO

-- 5. Tambahkan kolom project_role_id pada dbo.workspace_project_members (kompatibel dengan kolom string project_role)
IF COL_LENGTH(N'dbo.workspace_project_members', N'project_role_id') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_members
        ADD project_role_id BIGINT NULL;

    ALTER TABLE dbo.workspace_project_members
        ADD CONSTRAINT FK_ws_prj_members_role FOREIGN KEY (project_role_id)
            REFERENCES dbo.workspace_project_roles(id);
END
GO
