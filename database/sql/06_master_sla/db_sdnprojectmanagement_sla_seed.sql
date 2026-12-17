-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Seed & Backfill: Master SLA Tiers, Policy/Task Backfill, & RBAC Master SLA
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Seed 4 Master SLA Tiers Standar (Independen / Global)
MERGE dbo.workspace_sla_tiers AS target
USING (VALUES
    (N'URGENT', N'Urgent', N'#dc2626', N'bg-danger-subtle text-danger border border-danger-subtle',       24,  6,  98.00, 1),
    (N'HIGH',   N'High',   N'#ea580c', N'bg-warning-subtle text-warning border border-warning-subtle',    72,  16, 95.00, 2),
    (N'MEDIUM', N'Medium', N'#2563eb', N'bg-info-subtle text-info border border-info-subtle',             168, 24, 90.00, 3),
    (N'NORMAL', N'Normal', N'#64748b', N'bg-secondary-subtle text-secondary border border-secondary-subtle', 336, 48, 85.00, 4)
) AS src (code, name, color_hex, badge_class, default_target_hours, default_at_risk_hours, default_compliance_pct, sort_order)
ON target.code = src.code AND target.deleted_at IS NULL
WHEN NOT MATCHED THEN
    INSERT (code, name, color_hex, badge_class, default_target_hours, default_at_risk_hours, default_compliance_pct, sort_order, is_active, created_at, updated_at)
    VALUES (src.code, src.name, src.color_hex, src.badge_class, src.default_target_hours, src.default_at_risk_hours, src.default_compliance_pct, src.sort_order, 1, @now, @now);
GO

-- 2. Backfill sla_tier_id pada dbo.workspace_project_sla_tier
UPDATE p
SET p.sla_tier_id = t.id
FROM dbo.workspace_project_sla_tier p
INNER JOIN dbo.workspace_sla_tiers t
    ON LOWER(LTRIM(RTRIM(p.priority))) = LOWER(t.name)
   AND t.deleted_at IS NULL
WHERE p.sla_tier_id IS NULL;
GO

-- Fallback ke Normal jika masih ada policy lama tanpa match
DECLARE @NormalTierId BIGINT = (SELECT TOP 1 id FROM dbo.workspace_sla_tiers WHERE code = N'NORMAL' AND deleted_at IS NULL);
IF @NormalTierId IS NOT NULL
BEGIN
    UPDATE dbo.workspace_project_sla_tier
    SET sla_tier_id = @NormalTierId
    WHERE sla_tier_id IS NULL;
END
GO

-- Buat filtered unique index per (project_id, sla_tier_id) aktif setelah backfill selesai
IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE name = N'UQ_workspace_sla_proj_tier_active'
      AND object_id = OBJECT_ID(N'dbo.workspace_project_sla_tier')
)
BEGIN
    CREATE UNIQUE NONCLUSTERED INDEX UQ_workspace_sla_proj_tier_active
        ON dbo.workspace_project_sla_tier (project_id, sla_tier_id)
        WHERE deleted_at IS NULL AND sla_tier_id IS NOT NULL;
END
GO

-- 3. Backfill sla_tier_id pada dbo.workspace_project_tasks
UPDATE wt
SET wt.sla_tier_id = t.id
FROM dbo.workspace_project_tasks wt
INNER JOIN dbo.workspace_sla_tiers t
    ON LOWER(LTRIM(RTRIM(wt.priority))) = LOWER(t.name)
   AND t.deleted_at IS NULL
WHERE wt.sla_tier_id IS NULL;
GO

-- 4. Seed RBAC Module & Permissions untuk Master SLA Tier
DECLARE @MasterAppId BIGINT = (SELECT TOP 1 id FROM dbo.app WHERE slug = N'master');

IF @MasterAppId IS NOT NULL
BEGIN
    MERGE dbo.module AS target
    USING (VALUES
        (@MasterAppId, N'sla-tier', N'Master SLA Tier', N'Manajemen tingkat prioritas dan standar SLA global')
    ) AS src (app_id, slug, name, description)
    ON target.app_id = src.app_id AND target.slug = src.slug
    WHEN NOT MATCHED THEN
        INSERT (app_id, name, slug, description, created_at, updated_at)
        VALUES (src.app_id, src.name, src.slug, src.description, SYSDATETIME(), SYSDATETIME());

    DECLARE @ModSlaTier BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MasterAppId AND slug = N'sla-tier');

    MERGE dbo.permissions AS target
    USING (VALUES
        (@ModSlaTier, N'master.sla-tier.view'),
        (@ModSlaTier, N'master.sla-tier.create'),
        (@ModSlaTier, N'master.sla-tier.update'),
        (@ModSlaTier, N'master.sla-tier.delete'),
        (@ModSlaTier, N'master.sla-tier.restore')
    ) AS src (module_id, name)
    ON target.name = src.name
    WHEN NOT MATCHED THEN
        INSERT (name, guard_name, module_id, created_at, updated_at)
        VALUES (src.name, N'web', src.module_id, SYSDATETIME(), SYSDATETIME());

    DECLARE @SuperAdminRoleId BIGINT = (SELECT TOP 1 id FROM dbo.roles WHERE LOWER(name) = N'super admin');
    IF @SuperAdminRoleId IS NOT NULL
    BEGIN
        INSERT INTO dbo.role_has_permissions (permission_id, role_id)
        SELECT p.id, @SuperAdminRoleId
        FROM dbo.permissions p
        WHERE p.name LIKE N'master.sla-tier.%'
          AND NOT EXISTS (
              SELECT 1 FROM dbo.role_has_permissions rhp
              WHERE rhp.permission_id = p.id AND rhp.role_id = @SuperAdminRoleId
          );
    END
END
GO
