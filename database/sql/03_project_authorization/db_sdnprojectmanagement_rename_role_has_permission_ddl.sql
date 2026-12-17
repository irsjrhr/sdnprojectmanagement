-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Rename dbo.workspace_role_has_permission -> dbo.workspace_project_role_has_permission
-- CATATAN: File ini HANYA skrip DDL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_role_has_permission', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_role_has_permission', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_role_has_permission', N'workspace_project_role_has_permission';

    IF OBJECT_ID(N'PK_workspace_role_has_permission', N'PK') IS NOT NULL
        EXEC sp_rename N'PK_workspace_role_has_permission', N'PK_workspace_project_role_has_permission', N'OBJECT';
END
GO
