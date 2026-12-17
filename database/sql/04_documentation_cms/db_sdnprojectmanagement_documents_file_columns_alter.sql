-- ============================================================================
-- SQL Server (sqlsrv) Alter Script — Kolom File pada workspace_documents
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_documents', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.workspace_documents', N'filename') IS NULL
        ALTER TABLE dbo.workspace_documents ADD filename NVARCHAR(255) NULL;

    IF COL_LENGTH(N'dbo.workspace_documents', N'file_path') IS NULL
        ALTER TABLE dbo.workspace_documents ADD file_path NVARCHAR(500) NULL;

    IF COL_LENGTH(N'dbo.workspace_documents', N'size_bytes') IS NULL
        ALTER TABLE dbo.workspace_documents ADD size_bytes BIGINT NULL;

    IF COL_LENGTH(N'dbo.workspace_documents', N'size_label') IS NULL
        ALTER TABLE dbo.workspace_documents ADD size_label NVARCHAR(50) NULL;
END
GO

-- Backfill opsional dari content_json untuk data dokumen yang sudah ada
IF OBJECT_ID(N'dbo.workspace_documents', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_documents', N'filename') IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_documents', N'file_path') IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_documents', N'size_bytes') IS NOT NULL
   AND COL_LENGTH(N'dbo.workspace_documents', N'size_label') IS NOT NULL
BEGIN
    EXEC sp_executesql N'
        UPDATE dbo.workspace_documents
        SET
            filename   = COALESCE(filename, JSON_VALUE(content_json, ''$.filename'')),
            file_path  = COALESCE(file_path, JSON_VALUE(content_json, ''$.file_path'')),
            size_bytes = COALESCE(size_bytes, TRY_CAST(JSON_VALUE(content_json, ''$.size_bytes'') AS BIGINT)),
            size_label = COALESCE(size_label, JSON_VALUE(content_json, ''$.size_label''))
        WHERE content_json IS NOT NULL
          AND ISJSON(content_json) = 1
          AND (filename IS NULL OR file_path IS NULL OR size_bytes IS NULL OR size_label IS NULL);
    ';
END
GO
