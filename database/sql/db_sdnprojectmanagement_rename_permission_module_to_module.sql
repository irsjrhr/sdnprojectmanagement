-- ============================================================================
-- SQL Server (sqlsrv) Rename Script: dbo.permission_module -> dbo.module
-- Database: db_sdnprojectmanagement
-- Jalankan script ini di SSMS jika tabel dbo.permission_module sudah terbuat.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.permission_module', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.module', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.permission_module', N'module';

    IF OBJECT_ID(N'dbo.PK_permission_module', N'PK') IS NOT NULL
        EXEC sp_rename N'dbo.PK_permission_module', N'PK_module', N'OBJECT';

    IF OBJECT_ID(N'dbo.UQ_permission_module_name', N'UQ') IS NOT NULL
        EXEC sp_rename N'dbo.UQ_permission_module_name', N'UQ_module_name', N'OBJECT';

    IF OBJECT_ID(N'dbo.UQ_permission_module_slug', N'UQ') IS NOT NULL
        EXEC sp_rename N'dbo.UQ_permission_module_slug', N'UQ_module_slug', N'OBJECT';
END
GO
