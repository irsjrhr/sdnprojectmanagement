-- ============================================================================
-- SQL Server (sqlsrv) Update Script — Concat App & Module Slug ke Permission
-- Database: db_sdnprojectmanagement
-- Format  : <app.slug>.<module.slug>.<feature>[.<action>]
-- Contoh  : master.dashboard.view -> <app.slug>.master.dashboard.view
--           (atau jika belum ada prefix module: <app.slug>.<module.slug>.<name>)
-- Aman dijalankan ulang (idempotent).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Preview hasil concat sebelum UPDATE
SELECT
    p.id,
    old_name    = p.name,
    slug_module = m.slug,
    slug_app    = a.slug,
    new_name    = CASE
        WHEN LOWER(p.name) LIKE LOWER(a.slug + N'.' + m.slug + N'.%')
            THEN p.name
        WHEN LOWER(p.name) LIKE LOWER(m.slug + N'.%')
            THEN LOWER(a.slug) + N'.' + p.name
        ELSE LOWER(a.slug) + N'.' + LOWER(m.slug) + N'.' + p.name
    END
FROM dbo.permissions p
INNER JOIN dbo.module m
    ON p.module_id = m.id
INNER JOIN dbo.app a
    ON a.id = m.app_id
ORDER BY a.slug, m.slug, p.name;
GO

-- 2. Eksekusi UPDATE dengan penjagaan duplikat & idempotensi
UPDATE p
SET p.name = CASE
        WHEN LOWER(p.name) LIKE LOWER(m.slug + N'.%')
            THEN LOWER(a.slug) + N'.' + p.name
        ELSE LOWER(a.slug) + N'.' + LOWER(m.slug) + N'.' + p.name
    END,
    p.updated_at = SYSDATETIME()
FROM dbo.permissions p
INNER JOIN dbo.module m
    ON p.module_id = m.id
INNER JOIN dbo.app a
    ON a.id = m.app_id
WHERE LOWER(p.name) NOT LIKE LOWER(a.slug + N'.' + m.slug + N'.%')
  AND NOT EXISTS (
      SELECT 1
      FROM dbo.permissions existing
      WHERE existing.id <> p.id
        AND existing.guard_name = p.guard_name
        AND LOWER(existing.name) = LOWER(
            CASE
                WHEN LOWER(p.name) LIKE LOWER(m.slug + N'.%')
                    THEN LOWER(a.slug) + N'.' + p.name
                ELSE LOWER(a.slug) + N'.' + LOWER(m.slug) + N'.' + p.name
            END
        )
  );
GO

-- 3. Verifikasi hasil akhir
SELECT
    p.id,
    p.name       AS permission_name,
    m.slug       AS slug_module,
    a.slug       AS slug_app
FROM dbo.permissions p
LEFT JOIN dbo.module m ON p.module_id = m.id
LEFT JOIN dbo.app a ON m.app_id = a.id
ORDER BY a.slug, m.slug, p.name;
GO
