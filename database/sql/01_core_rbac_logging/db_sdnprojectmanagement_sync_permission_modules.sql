-- ============================================================================
-- SQL Server (sqlsrv) Sync Script — Auto-Create Module & Sambungkan Permission
-- Database: db_sdnprojectmanagement
-- Fungsi  :
--   1. Memastikan App default ('sdn-project-management') tersedia di dbo.app
--      dan menghubungkan module yang belum punya app_id.
--   2. Mendeteksi seluruh permission dengan module_id IS NULL di dbo.permissions,
--      membuatkan module otomatis berdasarkan prefix nama permission
--      (mis. 'workspace.xxx' -> slug 'workspace', atau 'general' jika tanpa titik).
--   3. Menyambungkan seluruh permission yang belum punya module ke dbo.module.id.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Pastikan App induk default tersedia di dbo.app
INSERT INTO dbo.app (name, slug, description, is_active, created_at, updated_at)
SELECT N'SDN Project Management', N'sdn-project-management', N'Aplikasi internal manajemen proyek SDN', 1, @now, @now
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.app WHERE slug = N'sdn-project-management'
);

DECLARE @defaultAppId BIGINT = (
    SELECT TOP 1 id FROM dbo.app WHERE slug = N'sdn-project-management'
);

-- Hubungkan module yang belum punya app_id ke App default
UPDATE dbo.module
SET app_id = @defaultAppId,
    updated_at = @now
WHERE app_id IS NULL
  AND @defaultAppId IS NOT NULL;
GO

-- 2. Buat otomatis module dari prefix permission yang belum punya module_id
DECLARE @now2 DATETIME2(0) = SYSDATETIME();
DECLARE @appId BIGINT = (
    SELECT TOP 1 id FROM dbo.app WHERE slug = N'sdn-project-management'
);

;WITH UnassignedPrefixes AS (
    SELECT DISTINCT
        LOWER(
            CASE
                WHEN CHARINDEX(N'.', LTRIM(RTRIM(p.name))) > 1
                    THEN LEFT(LTRIM(RTRIM(p.name)), CHARINDEX(N'.', LTRIM(RTRIM(p.name))) - 1)
                ELSE N'general'
            END
        ) AS slug
    FROM dbo.permissions p
    WHERE p.module_id IS NULL
)
INSERT INTO dbo.module (app_id, name, slug, description, created_at, updated_at)
SELECT
    @appId,
    UPPER(LEFT(up.slug, 1)) + LOWER(SUBSTRING(up.slug, 2, LEN(up.slug))),
    up.slug,
    N'Auto-generated module untuk permission prefix ' + up.slug,
    @now2,
    @now2
FROM UnassignedPrefixes up
WHERE up.slug <> N''
  AND NOT EXISTS (
      SELECT 1 FROM dbo.module existing WHERE LOWER(existing.slug) = up.slug
  );
GO

-- 3. Sambungkan seluruh permission yang module_id IS NULL ke dbo.module
UPDATE p
SET p.module_id = m.id,
    p.updated_at = SYSDATETIME()
FROM dbo.permissions p
INNER JOIN dbo.module m
    ON LOWER(m.slug) = LOWER(
        CASE
            WHEN CHARINDEX(N'.', LTRIM(RTRIM(p.name))) > 1
                THEN LEFT(LTRIM(RTRIM(p.name)), CHARINDEX(N'.', LTRIM(RTRIM(p.name))) - 1)
            ELSE N'general'
        END
    )
WHERE p.module_id IS NULL;
GO

-- 4. Verifikasi hasil mapping permission -> module -> app
SELECT
    p.id         AS permission_id,
    p.name       AS permission_name,
    p.module_id  AS module_id,
    m.name       AS module_name,
    a.name       AS app_name
FROM dbo.permissions p
LEFT JOIN dbo.module m ON p.module_id = m.id
LEFT JOIN dbo.app a ON m.app_id = a.id
ORDER BY m.name, p.name;
GO
