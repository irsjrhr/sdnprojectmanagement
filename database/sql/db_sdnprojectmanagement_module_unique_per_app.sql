-- ============================================================================
-- SQL Server (sqlsrv) Alter Script — Composite Unique Module per App
-- Database: db_sdnprojectmanagement
-- Fungsi  : Menghapus SEMUA global UNIQUE constraint / index pada kolom
--           name & slug di dbo.module (apa pun nama constraint-nya), lalu
--           membuat UNIQUE (app_id, name) & UNIQUE (app_id, slug).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Hapus seluruh UNIQUE constraint & UNIQUE index lama pada kolom name / slug
DECLARE @sql NVARCHAR(MAX) = N'';

SELECT @sql += N'ALTER TABLE dbo.module DROP CONSTRAINT ' + QUOTENAME(kc.name) + N';' + CHAR(13)
FROM sys.key_constraints kc
WHERE kc.parent_object_id = OBJECT_ID(N'dbo.module')
  AND kc.type = 'UQ'
  AND kc.name NOT IN (N'UQ_module_app_name', N'UQ_module_app_slug')
  AND EXISTS (
      SELECT 1
      FROM sys.index_columns ic
      INNER JOIN sys.columns c ON ic.object_id = c.object_id AND ic.column_id = c.column_id
      WHERE ic.object_id = kc.parent_object_id
        AND ic.index_id = kc.unique_index_id
        AND c.name IN (N'name', N'slug')
  );

SELECT @sql += N'DROP INDEX ' + QUOTENAME(i.name) + N' ON dbo.module;' + CHAR(13)
FROM sys.indexes i
WHERE i.object_id = OBJECT_ID(N'dbo.module')
  AND i.is_unique = 1
  AND i.is_primary_key = 0
  AND i.is_unique_constraint = 0
  AND i.name NOT IN (N'UQ_module_app_name', N'UQ_module_app_slug')
  AND EXISTS (
      SELECT 1
      FROM sys.index_columns ic
      INNER JOIN sys.columns c ON ic.object_id = c.object_id AND ic.column_id = c.column_id
      WHERE ic.object_id = i.object_id
        AND ic.index_id = i.index_id
        AND c.name IN (N'name', N'slug')
  );

IF @sql <> N''
    EXEC sp_executesql @sql;
GO

-- 2. Tambahkan composite UNIQUE (app_id, name) & (app_id, slug)
IF NOT EXISTS (SELECT 1 FROM sys.key_constraints WHERE name = N'UQ_module_app_name' AND parent_object_id = OBJECT_ID(N'dbo.module'))
BEGIN
    ALTER TABLE dbo.module
        ADD CONSTRAINT UQ_module_app_name UNIQUE (app_id, name);
END
GO

IF NOT EXISTS (SELECT 1 FROM sys.key_constraints WHERE name = N'UQ_module_app_slug' AND parent_object_id = OBJECT_ID(N'dbo.module'))
BEGIN
    ALTER TABLE dbo.module
        ADD CONSTRAINT UQ_module_app_slug UNIQUE (app_id, slug);
END
GO
