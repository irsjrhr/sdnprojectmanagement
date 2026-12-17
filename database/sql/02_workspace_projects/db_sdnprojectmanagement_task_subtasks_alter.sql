-- ============================================================================
-- SQL Server (sqlsrv) Alter Script — Subtasks, Start Date & Tags pada Tasks
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_project_tasks', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.workspace_project_tasks', N'start_date') IS NULL
        ALTER TABLE dbo.workspace_project_tasks ADD start_date DATE NULL;

    IF COL_LENGTH(N'dbo.workspace_project_tasks', N'tags') IS NULL
        ALTER TABLE dbo.workspace_project_tasks ADD tags NVARCHAR(255) NULL;

    IF COL_LENGTH(N'dbo.workspace_project_tasks', N'subtasks_json') IS NULL
        ALTER TABLE dbo.workspace_project_tasks ADD subtasks_json NVARCHAR(MAX) NULL;
END
GO
