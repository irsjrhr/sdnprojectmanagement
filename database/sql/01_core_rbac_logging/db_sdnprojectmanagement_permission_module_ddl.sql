-- ============================================================================
-- SQL Server (sqlsrv) DDL — Master Module & Relasi ke Permissions
-- Database: db_sdnprojectmanagement
-- Relasi  : One-to-Many (dbo.module.id [1] -> [N] dbo.permissions.module_id)
-- ============================================================================
USE [db_sdnprojectmanagement];


GO
-- 1. Buat Master Tabel dbo.module
IF OBJECT_ID(N'dbo.module', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.module (
            id          BIGINT         IDENTITY (1, 1) NOT NULL,
            app_id      BIGINT         NULL,
            name        NVARCHAR (100) NOT NULL,
            slug        NVARCHAR (100) NOT NULL,
            description NVARCHAR (255) NULL,
            created_at  DATETIME2 (0)  NULL,
            updated_at  DATETIME2 (0)  NULL,
            CONSTRAINT PK_module PRIMARY KEY CLUSTERED (id ASC),
            CONSTRAINT UQ_module_app_name UNIQUE (app_id, name),
            CONSTRAINT UQ_module_app_slug UNIQUE (app_id, slug)
        );
    END


GO
-- 2. Tambahkan kolom module_id pada dbo.permissions
IF COL_LENGTH(N'dbo.permissions', N'module_id') IS NULL
    BEGIN
        ALTER TABLE dbo.permissions
            ADD module_id BIGINT NULL;
    END


GO
-- 3. Tambahkan Foreign Key & Index One-to-Many (module -> permissions)
IF NOT EXISTS (SELECT 1
               FROM   sys.foreign_keys
               WHERE  name = N'FK_permissions_module_id'
                      AND parent_object_id = OBJECT_ID(N'dbo.permissions'))
    BEGIN
        ALTER TABLE dbo.permissions
            ADD CONSTRAINT FK_permissions_module_id FOREIGN KEY (module_id) REFERENCES dbo.module (id) ON DELETE SET NULL;
    END


GO
IF NOT EXISTS (SELECT 1
               FROM   sys.indexes
               WHERE  name = N'IX_permissions_module_id'
                      AND object_id = OBJECT_ID(N'dbo.permissions'))
    BEGIN
        CREATE NONCLUSTERED INDEX IX_permissions_module_id
            ON dbo.permissions(module_id ASC);
    END