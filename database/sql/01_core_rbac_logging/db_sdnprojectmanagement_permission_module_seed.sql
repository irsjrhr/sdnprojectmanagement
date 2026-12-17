-- ============================================================================
-- SQL Server (sqlsrv) Seed & Mapping — dbo.module -> dbo.permissions
-- Database: db_sdnprojectmanagement
-- Aman dijalankan ulang (menggunakan WHERE NOT EXISTS).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Insert Master Module ke dbo.module
INSERT INTO dbo.module (name, slug, description, created_at, updated_at)
SELECT m.name, m.slug, m.description, @now, @now
FROM (VALUES
    (N'Workspace',  N'workspace',  N'Modul manajemen proyek, kanban, timeline, SLA, board, dan dokumentasi'),
    (N'Monitoring', N'monitoring', N'Modul pemantauan server, traffic, database, dan domain/SSL'),
    (N'Master',     N'master',     N'Modul administrasi master users, roles, dan permissions'),
    (N'Setting',    N'setting',    N'Modul pengaturan umum, akun, notifikasi, integrasi, dan keamanan')
) AS m(name, slug, description)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.module existing WHERE existing.slug = m.slug
);
GO

-- 2. Mapping otomatis module_id pada dbo.permissions yang sudah ada (berdasarkan prefix slug)
UPDATE p
SET p.module_id = pm.id
FROM dbo.permissions AS p
INNER JOIN dbo.module AS pm
    ON p.name LIKE pm.slug + N'.%'
WHERE p.module_id IS NULL;
GO
