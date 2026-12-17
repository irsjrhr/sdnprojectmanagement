-- ============================================================================
-- SQL Server (sqlsrv) Alter Script — Hybrid CMS Content & File Mode pada workspace_documents
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_documents', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.workspace_documents', N'content_mode') IS NULL
        ALTER TABLE dbo.workspace_documents
            ADD content_mode NVARCHAR(20) NOT NULL
            CONSTRAINT DF_workspace_documents_content_mode DEFAULT N'file';

    IF COL_LENGTH(N'dbo.workspace_documents', N'content_body') IS NULL
        ALTER TABLE dbo.workspace_documents
            ADD content_body NVARCHAR(MAX) NULL;
END
GO
