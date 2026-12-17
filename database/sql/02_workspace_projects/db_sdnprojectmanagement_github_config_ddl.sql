-- ============================================================================
-- SQL Server (sqlsrv) DDL — Konfigurasi Repository GitHub per Proyek
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_project_github_configs
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_project_github_configs', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_github_configs (
        id                     BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_workspace_project_github_configs PRIMARY KEY,
        project_id             BIGINT NOT NULL,
        repo_owner             NVARCHAR(100) NOT NULL,
        repo_name              NVARCHAR(120) NOT NULL,
        default_branch         NVARCHAR(80) NOT NULL CONSTRAINT DF_wpgc_default_branch DEFAULT (N'main'),
        access_token_encrypted NVARCHAR(MAX) NULL,
        is_active              BIT NOT NULL CONSTRAINT DF_wpgc_is_active DEFAULT (1),
        last_synced_at         DATETIME2(0) NULL,
        updated_by             BIGINT NULL,
        created_at             DATETIME2(0) NULL,
        updated_at             DATETIME2(0) NULL,
        CONSTRAINT UQ_workspace_project_github_project UNIQUE (project_id),
        CONSTRAINT FK_wpgc_project FOREIGN KEY (project_id) REFERENCES dbo.workspace_projects(id) ON DELETE CASCADE,
        CONSTRAINT FK_wpgc_updated_by FOREIGN KEY (updated_by) REFERENCES dbo.users(id) ON DELETE SET NULL
    );
END;
GO
