-- ============================================================================
-- SQL Server (sqlsrv) DDL — Master Permission Module & Relasi ke Permissions
-- Database: db_sdnprojectmanagement
-- Relasi  : One-to-Many (dbo.permission_module.id [1] -> [N] dbo.permissions.module_id)
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Buat Master Tabel dbo.permission_module
IF OBJECT_ID(N'dbo.permission_module', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.permission_module (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        name        NVARCHAR(100) NOT NULL,
        slug        NVARCHAR(100) NOT NULL,
        description NVARCHAR(255) NULL,
        created_at  DATETIME2(0) NULL,
        updated_at  DATETIME2(0) NULL,

        CONSTRAINT PK_permission_module PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_permission_module_name UNIQUE (name),
        CONSTRAINT UQ_permission_module_slug UNIQUE (slug)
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

-- 3. Tambahkan Foreign Key & Index One-to-Many (permission_module -> permissions)
IF NOT EXISTS (
    SELECT 1
    FROM sys.foreign_keys
    WHERE name = N'FK_permissions_module_id'
      AND parent_object_id = OBJECT_ID(N'dbo.permissions')
)
BEGIN
    ALTER TABLE dbo.permissions
        ADD CONSTRAINT FK_permissions_module_id
            FOREIGN KEY (module_id)
            REFERENCES dbo.permission_module (id)
            ON DELETE SET NULL;
END
GO

IF NOT EXISTS (
    SELECT 1
    FROM sys.indexes
    WHERE name = N'IX_permissions_module_id'
      AND object_id = OBJECT_ID(N'dbo.permissions')
)
BEGIN
    CREATE NONCLUSTERED INDEX IX_permissions_module_id
        ON dbo.permissions (module_id ASC);
END
GO
