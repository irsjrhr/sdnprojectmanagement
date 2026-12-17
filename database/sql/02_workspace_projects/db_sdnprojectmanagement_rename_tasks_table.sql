-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Migration: Rename tabel dbo.workspace_tasks -> dbo.workspace_project_tasks
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_tasks', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_tasks', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_tasks', N'workspace_project_tasks';
END
GO
