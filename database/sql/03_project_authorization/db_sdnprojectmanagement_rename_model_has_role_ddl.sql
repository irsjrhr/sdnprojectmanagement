-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Rename dbo.workspace_model_has_role -> dbo.workspace_project_model_has_role
-- CATATAN: File ini HANYA skrip DDL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_model_has_role', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_model_has_role', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_model_has_role', N'workspace_project_model_has_role';

    IF OBJECT_ID(N'PK_workspace_model_has_role', N'PK') IS NOT NULL
        EXEC sp_rename N'PK_workspace_model_has_role', N'PK_workspace_project_model_has_role', N'OBJECT';
END
GO
