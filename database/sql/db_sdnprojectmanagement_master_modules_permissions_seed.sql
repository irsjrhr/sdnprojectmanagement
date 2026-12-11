-- ============================================================================
-- SQL Server (sqlsrv) Seed — App Master, Modules & Permissions
-- Database: db_sdnprojectmanagement
-- Format  : <app.slug>.<module.slug>.<fiture>
-- Sumber  : Seluruh fitur pada routes/web.php grup /master/*
-- Aman dijalankan ulang (idempotent).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Pastikan App 'Master' (slug: master) tersedia di dbo.app
INSERT INTO dbo.app (name, slug, description, is_active, created_at, updated_at)
SELECT N'Master', N'master', N'Aplikasi manajemen master data RBAC (Dashboard, Role, Permission, Module, App, Users, dan Active Auth Matrix)', 1, @now, @now
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.app WHERE LOWER(slug) = N'master'
);

DECLARE @masterAppId BIGINT = (
    SELECT TOP 1 id FROM dbo.app WHERE LOWER(slug) = N'master'
);

-- 2. Insert seluruh Module fitur Master di bawah App Master
INSERT INTO dbo.module (app_id, name, slug, description, created_at, updated_at)
SELECT @masterAppId, m.name, m.slug, m.description, @now, @now
FROM (VALUES
    (N'Dashboard Master',            N'dashboard',            N'Dashboard ringkasan statistik App, Module, Permission, Role, dan Users'),
    (N'Role Management',             N'role',                 N'Manajemen role global dan matriks hak akses role'),
    (N'Permission Management',       N'permission',           N'Manajemen daftar permission aplikasi'),
    (N'Module Management',           N'module',               N'Manajemen module per aplikasi pada hierarki RBAC'),
    (N'App Management',              N'app',                  N'Manajemen daftar aplikasi pada hierarki RBAC'),
    (N'Users List',                  N'users',                N'Manajemen pengguna dan penetapan role tunggal'),
    (N'Active Authorization Matrix', N'active-authorization', N'Matriks App, Role, dan Permission aktif berdasarkan user')
) AS m(name, slug, description)
WHERE @masterAppId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM dbo.module existing
      WHERE existing.app_id = @masterAppId
        AND LOWER(existing.slug) = LOWER(m.slug)
  );

-- 3. Insert seluruh Permission (format: master.<module.slug>.<fiture>) + relasi module_id
INSERT INTO dbo.permissions (name, guard_name, module_id, created_at, updated_at)
SELECT
    N'master.' + p.module_slug + N'.' + p.fiture,
    N'web',
    m.id,
    @now,
    @now
FROM (VALUES
    -- Dashboard Master
    (N'dashboard',            N'view'),

    -- Role Management
    (N'role',                 N'view'),
    (N'role',                 N'create'),
    (N'role',                 N'update'),
    (N'role',                 N'delete'),
    (N'role',                 N'permission'),

    -- Permission Management
    (N'permission',           N'view'),
    (N'permission',           N'create'),
    (N'permission',           N'update'),
    (N'permission',           N'delete'),

    -- Module Management
    (N'module',               N'view'),
    (N'module',               N'create'),
    (N'module',               N'update'),
    (N'module',               N'delete'),

    -- App Management
    (N'app',                  N'view'),
    (N'app',                  N'create'),
    (N'app',                  N'update'),
    (N'app',                  N'delete'),

    -- Users List
    (N'users',                N'view'),
    (N'users',                N'create'),
    (N'users',                N'update'),
    (N'users',                N'delete'),

    -- Active Authorization Matrix
    (N'active-authorization', N'view')
) AS p(module_slug, fiture)
INNER JOIN dbo.module m
    ON m.app_id = @masterAppId
   AND LOWER(m.slug) = LOWER(p.module_slug)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.permissions existing
    WHERE existing.name = N'master.' + p.module_slug + N'.' + p.fiture
      AND existing.guard_name = N'web'
);

-- 4. Pastikan seluruh permission Master terhubung ke module_id yang sesuai jika sudah ada sebelumnya
UPDATE existing
SET existing.module_id = m.id,
    existing.updated_at = @now
FROM dbo.permissions existing
INNER JOIN dbo.module m
    ON m.app_id = @masterAppId
   AND existing.name LIKE N'master.' + m.slug + N'.%'
WHERE existing.module_id IS NULL
   OR existing.module_id <> m.id;

-- 5. Sinkronkan seluruh permission Master ke role 'super admin'
DECLARE @superAdminRoleId BIGINT = (
    SELECT TOP 1 id FROM dbo.roles WHERE LOWER(name) = N'super admin' AND guard_name = N'web'
);

IF @superAdminRoleId IS NOT NULL
BEGIN
    INSERT INTO dbo.role_has_permissions (permission_id, role_id)
    SELECT p.id, @superAdminRoleId
    FROM dbo.permissions p
    INNER JOIN dbo.module m ON m.id = p.module_id
    WHERE m.app_id = @masterAppId
      AND NOT EXISTS (
          SELECT 1 FROM dbo.role_has_permissions rhp
          WHERE rhp.permission_id = p.id
            AND rhp.role_id = @superAdminRoleId
      );
END
GO
