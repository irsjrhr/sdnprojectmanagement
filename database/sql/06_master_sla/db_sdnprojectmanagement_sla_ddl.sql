-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Normalisasi Master SLA Tier & Project SLA Tier (workspace_project_sla_tier)
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

-- 0. Rename tabel lama dbo.workspace_sla_policies -> dbo.workspace_project_sla_tier (jika belum direname)
IF OBJECT_ID(N'dbo.workspace_sla_policies', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.workspace_project_sla_tier', N'U') IS NULL
BEGIN
    EXEC sp_rename N'dbo.workspace_sla_policies', N'workspace_project_sla_tier';
END
GO

-- 1. Tabel Master Independen: dbo.workspace_sla_tiers
IF OBJECT_ID(N'dbo.workspace_sla_tiers', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_sla_tiers (
        id                      BIGINT IDENTITY(1,1) NOT NULL,
        code                    NVARCHAR(30)  NOT NULL,
        name                    NVARCHAR(50)  NOT NULL,
        color_hex               NVARCHAR(20)  NULL,
        badge_class             NVARCHAR(120) NULL,
        default_target_hours    INT           NOT NULL,
        default_at_risk_hours   INT           NOT NULL CONSTRAINT DF_ws_sla_tier_risk DEFAULT (24),
        default_compliance_pct  DECIMAL(5,2)  NOT NULL CONSTRAINT DF_ws_sla_tier_pct DEFAULT (95.00),
        sort_order              INT           NOT NULL CONSTRAINT DF_ws_sla_tier_sort DEFAULT (0),
        is_active               BIT           NOT NULL CONSTRAINT DF_ws_sla_tier_active DEFAULT (1),
        created_at              DATETIME2(0)  NULL,
        updated_at              DATETIME2(0)  NULL,
        deleted_at              DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_sla_tiers PRIMARY KEY CLUSTERED (id ASC)
    );

    CREATE UNIQUE NONCLUSTERED INDEX UQ_workspace_sla_tiers_code_active
        ON dbo.workspace_sla_tiers (code)
        WHERE deleted_at IS NULL;
END
GO

-- 2. Normalisasi dbo.workspace_project_sla_tier (tambah sla_tier_id, is_active, deleted_at)
IF COL_LENGTH(N'dbo.workspace_project_sla_tier', N'sla_tier_id') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_sla_tier ADD sla_tier_id BIGINT NULL;
END
GO

IF COL_LENGTH(N'dbo.workspace_project_sla_tier', N'is_active') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_sla_tier
        ADD is_active BIT NOT NULL CONSTRAINT DF_ws_sla_policies_active DEFAULT (1);
END
GO

IF COL_LENGTH(N'dbo.workspace_project_sla_tier', N'deleted_at') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_sla_tier ADD deleted_at DATETIME2(0) NULL;
END
GO

-- Pastikan kolom priority nullable agar insert baru berbasis sla_tier_id tetap fleksibel
IF EXISTS (
    SELECT 1
    FROM sys.columns
    WHERE object_id = OBJECT_ID(N'dbo.workspace_project_sla_tier')
      AND name = N'priority'
      AND is_nullable = 0
)
BEGIN
    -- Drop constraint UQ lama jika bergantung pada kolom priority
    IF EXISTS (
        SELECT 1 FROM sys.key_constraints
        WHERE name = N'UQ_workspace_sla_proj_prio'
          AND parent_object_id = OBJECT_ID(N'dbo.workspace_project_sla_tier')
    )
    BEGIN
        ALTER TABLE dbo.workspace_project_sla_tier DROP CONSTRAINT UQ_workspace_sla_proj_prio;
    END

    ALTER TABLE dbo.workspace_project_sla_tier ALTER COLUMN priority NVARCHAR(20) NULL;
END
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.foreign_keys
    WHERE name = N'FK_workspace_sla_tier'
      AND parent_object_id = OBJECT_ID(N'dbo.workspace_project_sla_tier')
)
BEGIN
    ALTER TABLE dbo.workspace_project_sla_tier
        ADD CONSTRAINT FK_workspace_sla_tier FOREIGN KEY (sla_tier_id)
            REFERENCES dbo.workspace_sla_tiers (id) ON DELETE NO ACTION;
END
GO

-- 3. Tambahkan sla_tier_id pada dbo.workspace_project_tasks (sinkron dengan priority)
IF COL_LENGTH(N'dbo.workspace_project_tasks', N'sla_tier_id') IS NULL
BEGIN
    ALTER TABLE dbo.workspace_project_tasks ADD sla_tier_id BIGINT NULL;
END
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.foreign_keys
    WHERE name = N'FK_workspace_tasks_sla_tier'
      AND parent_object_id = OBJECT_ID(N'dbo.workspace_project_tasks')
)
BEGIN
    ALTER TABLE dbo.workspace_project_tasks
        ADD CONSTRAINT FK_workspace_tasks_sla_tier FOREIGN KEY (sla_tier_id)
            REFERENCES dbo.workspace_sla_tiers (id) ON DELETE NO ACTION;
END
GO
