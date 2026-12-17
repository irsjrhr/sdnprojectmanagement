-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: App Monitoring (monitoring_domains, servers, databases, traffic_endpoints)
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. dbo.monitoring_domains (Master Domain & SSL Telemetry - Terisolasi Tanpa FK ke Workspace)
IF OBJECT_ID(N'dbo.monitoring_domains', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_domains (
        id                   BIGINT IDENTITY(1,1) NOT NULL,
        source_project_code  NVARCHAR(50)  NULL,
        source_project_title NVARCHAR(150) NULL,
        slug                 NVARCHAR(60)  NOT NULL,
        fqdn                 NVARCHAR(150) NOT NULL,
        app_label            NVARCHAR(120) NULL,
        environment          NVARCHAR(30)  NOT NULL CONSTRAINT DF_mon_dom_env DEFAULT (N'Production'),
        gateway_type         NVARCHAR(80)  NULL,
        waf_enabled          BIT           NOT NULL CONSTRAINT DF_mon_dom_waf DEFAULT (1),
        tls_version          NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_dom_tls DEFAULT (N'TLS 1.3'),
        ssl_issuer           NVARCHAR(120) NULL,
        ssl_expires_at       DATE          NULL,
        ssl_status           NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_dom_ssl_st DEFAULT (N'valid'),
        latency_ms           INT           NOT NULL CONSTRAINT DF_mon_dom_lat DEFAULT (24),
        requests_per_day     INT           NOT NULL CONSTRAINT DF_mon_dom_req DEFAULT (0),
        node_status          NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_dom_status DEFAULT (N'online'),
        last_ping_at         DATETIME2(0)  NULL,
        synced_at            DATETIME2(0)  NULL,
        is_active            BIT           NOT NULL CONSTRAINT DF_mon_dom_active DEFAULT (1),
        created_at           DATETIME2(0)  NULL,
        updated_at           DATETIME2(0)  NULL,
        deleted_at           DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_domains PRIMARY KEY CLUSTERED (id ASC)
    );

    CREATE UNIQUE NONCLUSTERED INDEX UQ_monitoring_domains_slug_active
        ON dbo.monitoring_domains (slug)
        WHERE deleted_at IS NULL;
END
GO

-- Migrasi aman jika dbo.monitoring_domains sudah terlanjur dibuat dengan project_id
IF OBJECT_ID(N'dbo.monitoring_domains', N'U') IS NOT NULL
BEGIN
    IF EXISTS (SELECT 1 FROM sys.foreign_keys WHERE name = N'FK_mon_dom_project' AND parent_object_id = OBJECT_ID(N'dbo.monitoring_domains'))
    BEGIN
        ALTER TABLE dbo.monitoring_domains DROP CONSTRAINT FK_mon_dom_project;
    END

    IF COL_LENGTH(N'dbo.monitoring_domains', N'project_id') IS NOT NULL
    BEGIN
        ALTER TABLE dbo.monitoring_domains DROP COLUMN project_id;
    END

    IF COL_LENGTH(N'dbo.monitoring_domains', N'source_project_code') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_domains ADD source_project_code NVARCHAR(50) NULL;
    END

    IF COL_LENGTH(N'dbo.monitoring_domains', N'source_project_title') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_domains ADD source_project_title NVARCHAR(150) NULL;
    END

    IF COL_LENGTH(N'dbo.monitoring_domains', N'synced_at') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_domains ADD synced_at DATETIME2(0) NULL;
    END
END
GO

-- 2. dbo.monitoring_servers (Inventory Node & Resource Server per Domain)
IF OBJECT_ID(N'dbo.monitoring_servers', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_servers (
        id            BIGINT IDENTITY(1,1) NOT NULL,
        domain_id     BIGINT        NOT NULL,
        node_name     NVARCHAR(100) NOT NULL,
        host_ip       NVARCHAR(60)  NULL,
        region        NVARCHAR(60)  NULL,
        os_stack      NVARCHAR(80)  NULL,
        vcpu          INT           NOT NULL CONSTRAINT DF_mon_srv_vcpu DEFAULT (4),
        ram_gb        INT           NOT NULL CONSTRAINT DF_mon_srv_ram DEFAULT (16),
        storage_tb    DECIMAL(6,2)  NOT NULL CONSTRAINT DF_mon_srv_disk DEFAULT (0.50),
        cpu_usage_pct DECIMAL(5,2)  NOT NULL CONSTRAINT DF_mon_srv_cpu_u DEFAULT (25.00),
        ram_usage_pct DECIMAL(5,2)  NOT NULL CONSTRAINT DF_mon_srv_ram_u DEFAULT (40.00),
        status        NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_srv_status DEFAULT (N'online'),
        is_active     BIT           NOT NULL CONSTRAINT DF_mon_srv_active DEFAULT (1),
        created_at    DATETIME2(0)  NULL,
        updated_at    DATETIME2(0)  NULL,
        deleted_at    DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_servers PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT FK_mon_srv_domain FOREIGN KEY (domain_id)
            REFERENCES dbo.monitoring_domains (id) ON DELETE CASCADE
    );
END
GO

-- 3. dbo.monitoring_databases (Inventory Schema & Production Tables per Domain)
IF OBJECT_ID(N'dbo.monitoring_databases', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_databases (
        id            BIGINT IDENTITY(1,1) NOT NULL,
        domain_id     BIGINT        NOT NULL,
        schema_name   NVARCHAR(80)  NOT NULL CONSTRAINT DF_mon_db_schema DEFAULT (N'dbo'),
        table_name    NVARCHAR(120) NOT NULL,
        engine        NVARCHAR(40)  NOT NULL CONSTRAINT DF_mon_db_engine DEFAULT (N'SQL Server'),
        row_count     BIGINT        NOT NULL CONSTRAINT DF_mon_db_rows DEFAULT (0),
        data_size_mb  DECIMAL(10,2) NOT NULL CONSTRAINT DF_mon_db_size DEFAULT (10.00),
        index_size_mb DECIMAL(10,2) NOT NULL CONSTRAINT DF_mon_db_idx DEFAULT (2.00),
        iops          INT           NOT NULL CONSTRAINT DF_mon_db_iops DEFAULT (100),
        status        NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_db_status DEFAULT (N'healthy'),
        is_active     BIT           NOT NULL CONSTRAINT DF_mon_db_active DEFAULT (1),
        created_at    DATETIME2(0)  NULL,
        updated_at    DATETIME2(0)  NULL,
        deleted_at    DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_databases PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT FK_mon_db_domain FOREIGN KEY (domain_id)
            REFERENCES dbo.monitoring_domains (id) ON DELETE CASCADE
    );
END
GO

-- 4. dbo.monitoring_traffic_endpoints (Metrik Endpoint & HTTP Status per Domain)
IF OBJECT_ID(N'dbo.monitoring_traffic_endpoints', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_traffic_endpoints (
        id               BIGINT IDENTITY(1,1) NOT NULL,
        domain_id        BIGINT        NOT NULL,
        method           NVARCHAR(10)  NOT NULL CONSTRAINT DF_mon_trf_method DEFAULT (N'GET'),
        endpoint_path    NVARCHAR(200) NOT NULL,
        requests_24h     BIGINT        NOT NULL CONSTRAINT DF_mon_trf_req DEFAULT (0),
        avg_latency_ms   INT           NOT NULL CONSTRAINT DF_mon_trf_lat DEFAULT (30),
        status_2xx_pct   DECIMAL(5,2)  NOT NULL CONSTRAINT DF_mon_trf_2xx DEFAULT (99.50),
        status_4xx_pct   DECIMAL(5,2)  NOT NULL CONSTRAINT DF_mon_trf_4xx DEFAULT (0.40),
        status_5xx_pct   DECIMAL(5,2)  NOT NULL CONSTRAINT DF_mon_trf_5xx DEFAULT (0.10),
        bandwidth_gb_24h DECIMAL(8,2)  NOT NULL CONSTRAINT DF_mon_trf_bw DEFAULT (1.00),
        is_active        BIT           NOT NULL CONSTRAINT DF_mon_trf_active DEFAULT (1),
        created_at       DATETIME2(0)  NULL,
        updated_at       DATETIME2(0)  NULL,
        deleted_at       DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_traffic_endpoints PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT FK_mon_trf_domain FOREIGN KEY (domain_id)
            REFERENCES dbo.monitoring_domains (id) ON DELETE CASCADE
    );
END
GO
