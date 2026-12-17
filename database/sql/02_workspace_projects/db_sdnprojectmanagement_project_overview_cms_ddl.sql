-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Project Overview CMS Column & Permission (SQL Server)
-- CATATAN: File ini HANYA skrip DDL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Tambah kolom overview_body pada dbo.workspace_projects
IF COL_LENGTH(N'dbo.workspace_projects', N'overview_body') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_projects
        ADD overview_body NVARCHAR(MAX) NULL;
END
GO

-- 2. Tambah permission overview.manage pada dbo.workspace_project_permissions
IF OBJECT_ID(N'dbo.workspace_project_permissions', N'U') IS NOT NULL
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM dbo.workspace_project_permissions
        WHERE slug = N'overview.manage'
    )
    BEGIN
        DECLARE @OverviewModuleId BIGINT = NULL;

        SELECT TOP 1 @OverviewModuleId = project_module_id
        FROM dbo.workspace_project_permissions
        WHERE slug = N'overview.view';

        INSERT INTO dbo.workspace_project_permissions (
            project_module_id,
            slug,
            name,
            group_name,
            description,
            created_at,
            updated_at
        )
        VALUES (
            @OverviewModuleId,
            N'overview.manage',
            N'Kelola Overview Proyek (CMS)',
            N'Overview',
            N'Mengubah konten rich-text CMS pada tab Overview proyek.',
            SYSDATETIME(),
            SYSDATETIME()
        );
    END
END
GO
