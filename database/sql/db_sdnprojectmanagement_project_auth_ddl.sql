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

-- Jika tabel workspace_project_permissions sudah terlanjur dibuat sebelumnya, tambahkan kolom & FK project_module_id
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

-- 3. Tabel Pivot: Project Role <-> Project Permission
IF OBJECT_ID(N'dbo.workspace_project_role_has_permissions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_role_has_permissions (
        project_role_id       BIGINT NOT NULL,
        project_permission_id BIGINT NOT NULL,

        CONSTRAINT PK_ws_prj_role_has_perms PRIMARY KEY CLUSTERED (project_role_id ASC, project_permission_id ASC),
        CONSTRAINT FK_ws_prhp_role FOREIGN KEY (project_role_id)
            REFERENCES dbo.workspace_project_roles(id) ON DELETE CASCADE,
        CONSTRAINT FK_ws_prhp_perm FOREIGN KEY (project_permission_id)
            REFERENCES dbo.workspace_project_permissions(id) ON DELETE CASCADE
    );
END
GO

-- 4. Tambahkan kolom project_role_id pada dbo.workspace_project_members (kompatibel dengan kolom string project_role)
IF COL_LENGTH(N'dbo.workspace_project_members', N'project_role_id') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_members
        ADD project_role_id BIGINT NULL;

    ALTER TABLE dbo.workspace_project_members
        ADD CONSTRAINT FK_ws_prj_members_role FOREIGN KEY (project_role_id)
            REFERENCES dbo.workspace_project_roles(id);
END
GO
