-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Migration: Rename tabel dbo.workspace_board_links / dbo.workspace_project_board -> dbo.workspace_project_boards
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_board_links', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_boards', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_board_links', N'workspace_project_boards';
END
GO

IF OBJECT_ID(N'dbo.workspace_project_board', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_boards', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_project_board', N'workspace_project_boards';
END
GO
