-- ============================================================================
-- SQL Server (sqlsrv) DDL — Master App & Relasi ke Module (app_id)
-- Database: db_sdnprojectmanagement
-- Relasi  : One-to-Many (dbo.app.id [1] -> [N] dbo.module.app_id)
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Buat Master Tabel dbo.app
IF OBJECT_ID(N'dbo.app', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.app (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        name        NVARCHAR(100) NOT NULL,
        slug        NVARCHAR(100) NOT NULL,
        description NVARCHAR(255) NULL,
        is_active   BIT NOT NULL CONSTRAINT DF_app_is_active DEFAULT (1),
        created_at  DATETIME2(0) NULL,
        updated_at  DATETIME2(0) NULL,

        CONSTRAINT PK_app PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_app_name UNIQUE (name),
        CONSTRAINT UQ_app_slug UNIQUE (slug)
    );
END
GO

-- 2. Tambahkan kolom app_id pada dbo.module
IF OBJECT_ID(N'dbo.module', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.module', N'app_id') IS NULL
BEGIN
    ALTER TABLE dbo.module
        ADD app_id BIGINT NULL;
END
GO

-- 3. Tambahkan Foreign Key & Index One-to-Many (dbo.app -> dbo.module)
IF OBJECT_ID(N'dbo.module', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.app', N'U') IS NOT NULL
   AND NOT EXISTS (
       SELECT 1
       FROM sys.foreign_keys
       WHERE name = N'FK_module_app_id'
         AND parent_object_id = OBJECT_ID(N'dbo.module')
   )
BEGIN
    ALTER TABLE dbo.module
        ADD CONSTRAINT FK_module_app_id
            FOREIGN KEY (app_id)
            REFERENCES dbo.app (id)
            ON DELETE SET NULL;
END
GO

IF OBJECT_ID(N'dbo.module', N'U') IS NOT NULL
   AND NOT EXISTS (
       SELECT 1
       FROM sys.indexes
       WHERE name = N'IX_module_app_id'
         AND object_id = OBJECT_ID(N'dbo.module')
   )
BEGIN
    CREATE NONCLUSTERED INDEX IX_module_app_id
        ON dbo.module (app_id ASC);
END
GO
