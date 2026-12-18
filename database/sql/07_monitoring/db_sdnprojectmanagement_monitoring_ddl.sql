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

-- Tambah kolom snapshot Last Request & Last Response pada dbo.monitoring_traffic_endpoints
IF OBJECT_ID(N'dbo.monitoring_traffic_endpoints', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.monitoring_traffic_endpoints', N'last_request_headers') IS NULL
        ALTER TABLE dbo.monitoring_traffic_endpoints ADD last_request_headers NVARCHAR(MAX) NULL;

    IF COL_LENGTH(N'dbo.monitoring_traffic_endpoints', N'last_request_payload') IS NULL
        ALTER TABLE dbo.monitoring_traffic_endpoints ADD last_request_payload NVARCHAR(MAX) NULL;

    IF COL_LENGTH(N'dbo.monitoring_traffic_endpoints', N'last_response_status') IS NULL
        ALTER TABLE dbo.monitoring_traffic_endpoints ADD last_response_status INT NULL;

    IF COL_LENGTH(N'dbo.monitoring_traffic_endpoints', N'last_response_body') IS NULL
        ALTER TABLE dbo.monitoring_traffic_endpoints ADD last_response_body NVARCHAR(MAX) NULL;

    IF COL_LENGTH(N'dbo.monitoring_traffic_endpoints', N'last_tested_at') IS NULL
        ALTER TABLE dbo.monitoring_traffic_endpoints ADD last_tested_at DATETIME2(0) NULL;
END
GO

-- =============================================================================
-- 4b. dbo.monitoring_database_types (Master Jenis Database & Template SP Eksekusi)
-- =============================================================================
IF OBJECT_ID(N'dbo.monitoring_database_types', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_database_types (
        id              BIGINT IDENTITY(1,1) NOT NULL,
        code            NVARCHAR(50)  NOT NULL,
        name            NVARCHAR(100) NOT NULL,
        driver          NVARCHAR(30)  NOT NULL CONSTRAINT DF_mon_dbt_driver DEFAULT (N'sqlsrv'),
        default_port    INT           NULL,
        db_host         NVARCHAR(150) NULL,
        db_port         INT           NULL,
        db_username     NVARCHAR(120) NULL,
        db_password     NVARCHAR(MAX) NULL,
        connection_name NVARCHAR(80)  NULL,
        sp_name         NVARCHAR(150) NOT NULL,
        exec_template   NVARCHAR(300) NOT NULL,
        is_active       BIT           NOT NULL CONSTRAINT DF_mon_dbt_active DEFAULT (1),
        created_at      DATETIME2(0)  NULL,
        updated_at      DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_database_types PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_monitoring_database_types_code UNIQUE (code)
    );
END
GO

-- Tambah kolom driver, default_port & koneksi dinamis jika dbo.monitoring_database_types sudah ada
IF OBJECT_ID(N'dbo.monitoring_database_types', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.monitoring_database_types', N'driver') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD driver NVARCHAR(30) NOT NULL CONSTRAINT DF_mon_dbt_driver_alt DEFAULT (N'sqlsrv');

    IF COL_LENGTH(N'dbo.monitoring_database_types', N'default_port') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD default_port INT NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_types', N'db_host') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD db_host NVARCHAR(150) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_types', N'db_port') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD db_port INT NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_types', N'db_username') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD db_username NVARCHAR(120) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_types', N'db_password') IS NULL
        ALTER TABLE dbo.monitoring_database_types ADD db_password NVARCHAR(MAX) NULL;
END
GO

-- Seed default jenis database secara idempoten
IF OBJECT_ID(N'dbo.monitoring_database_types', N'U') IS NOT NULL
BEGIN
    IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_types WHERE code = N'sqlsrv')
        INSERT INTO dbo.monitoring_database_types (code, name, driver, default_port, connection_name, sp_name, exec_template, is_active, created_at, updated_at)
        VALUES (N'sqlsrv', N'SQL Server', N'sqlsrv', 1433, NULL, N'dbo.SP_Get_DatabaseTableStatistics', N'EXEC {sp_name} @DatabaseName = ?', 1, SYSDATETIME(), SYSDATETIME());
    ELSE
        UPDATE dbo.monitoring_database_types SET driver = N'sqlsrv', default_port = COALESCE(default_port, 1433) WHERE code = N'sqlsrv';

    IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_types WHERE code = N'mysql')
        INSERT INTO dbo.monitoring_database_types (code, name, driver, default_port, connection_name, sp_name, exec_template, is_active, created_at, updated_at)
        VALUES (N'mysql', N'MySQL / MariaDB', N'mysql', 3306, NULL, N'SP_Get_MySQLTableStatistics', N'CALL {sp_name}(?)', 1, SYSDATETIME(), SYSDATETIME());
    ELSE
        UPDATE dbo.monitoring_database_types SET driver = N'mysql', default_port = COALESCE(default_port, 3306) WHERE code = N'mysql';

    IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_types WHERE code = N'pgsql')
        INSERT INTO dbo.monitoring_database_types (code, name, driver, default_port, connection_name, sp_name, exec_template, is_active, created_at, updated_at)
        VALUES (N'pgsql', N'PostgreSQL', N'pgsql', 5432, NULL, N'sp_get_pg_table_statistics', N'SELECT * FROM {sp_name}(?)', 1, SYSDATETIME(), SYSDATETIME());
    ELSE
        UPDATE dbo.monitoring_database_types SET driver = N'pgsql', default_port = COALESCE(default_port, 5432) WHERE code = N'pgsql';
END
GO

-- =============================================================================
-- 5. dbo.monitoring_database_sources (Master Database yang Dimonitor via SP)
-- =============================================================================
IF OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_database_sources (
        id                BIGINT IDENTITY(1,1) NOT NULL,
        domain_id         BIGINT        NULL,
        database_type_id  BIGINT        NULL,
        database_name     NVARCHAR(128) NOT NULL,
        label             NVARCHAR(150) NULL,
        db_host           NVARCHAR(150) NULL,
        db_port           INT           NULL,
        db_username       NVARCHAR(120) NULL,
        db_password       NVARCHAR(MAX) NULL,
        last_synced_at    DATETIME2(0)  NULL,
        last_sync_status  NVARCHAR(20)  NOT NULL CONSTRAINT DF_mon_dbs_status DEFAULT (N'pending'),
        last_sync_message NVARCHAR(500) NULL,
        is_active         BIT           NOT NULL CONSTRAINT DF_mon_dbs_active DEFAULT (1),
        created_at        DATETIME2(0)  NULL,
        updated_at        DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_database_sources PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_monitoring_database_sources_name UNIQUE (database_name),
        CONSTRAINT FK_mon_dbs_domain FOREIGN KEY (domain_id)
            REFERENCES dbo.monitoring_domains (id) ON DELETE SET NULL,
        CONSTRAINT FK_mon_dbs_type FOREIGN KEY (database_type_id)
            REFERENCES dbo.monitoring_database_types (id) ON DELETE NO ACTION
    );
END
GO

-- Tambah kolom database_type_id & kredensial koneksi dinamis jika dbo.monitoring_database_sources sudah ada
IF OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'database_type_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_database_sources ADD database_type_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_database_sources ADD CONSTRAINT FK_mon_dbs_type
            FOREIGN KEY (database_type_id) REFERENCES dbo.monitoring_database_types (id) ON DELETE NO ACTION;
    END

    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'db_host') IS NULL
        ALTER TABLE dbo.monitoring_database_sources ADD db_host NVARCHAR(150) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'db_port') IS NULL
        ALTER TABLE dbo.monitoring_database_sources ADD db_port INT NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'db_username') IS NULL
        ALTER TABLE dbo.monitoring_database_sources ADD db_username NVARCHAR(120) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'db_password') IS NULL
        ALTER TABLE dbo.monitoring_database_sources ADD db_password NVARCHAR(MAX) NULL;
END
GO

IF OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.monitoring_database_sources', N'database_type_id') IS NOT NULL
BEGIN
    UPDATE s
    SET s.database_type_id = t.id
    FROM dbo.monitoring_database_sources s
    CROSS APPLY (SELECT TOP 1 id FROM dbo.monitoring_database_types WHERE code = N'sqlsrv') t
    WHERE s.database_type_id IS NULL;
END
GO

-- Perluasan dbo.monitoring_databases untuk menyimpan hasil statistik SP_Get_DatabaseTableStatistics
IF OBJECT_ID(N'dbo.monitoring_databases', N'U') IS NOT NULL
BEGIN
    IF EXISTS (
        SELECT 1 FROM sys.columns
        WHERE object_id = OBJECT_ID(N'dbo.monitoring_databases')
          AND name = N'domain_id'
          AND is_nullable = 0
    )
    BEGIN
        ALTER TABLE dbo.monitoring_databases ALTER COLUMN domain_id BIGINT NULL;
    END

    IF COL_LENGTH(N'dbo.monitoring_databases', N'database_source_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_databases ADD database_source_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_databases ADD CONSTRAINT FK_mon_db_source
            FOREIGN KEY (database_source_id) REFERENCES dbo.monitoring_database_sources (id) ON DELETE CASCADE;
    END

    IF COL_LENGTH(N'dbo.monitoring_databases', N'database_name') IS NULL
        ALTER TABLE dbo.monitoring_databases ADD database_name NVARCHAR(128) NULL;

    IF COL_LENGTH(N'dbo.monitoring_databases', N'total_space_mb') IS NULL
        ALTER TABLE dbo.monitoring_databases ADD total_space_mb DECIMAL(18,2) NOT NULL CONSTRAINT DF_mon_db_total_mb DEFAULT (0);

    IF COL_LENGTH(N'dbo.monitoring_databases', N'used_space_mb') IS NULL
        ALTER TABLE dbo.monitoring_databases ADD used_space_mb DECIMAL(18,2) NOT NULL CONSTRAINT DF_mon_db_used_mb DEFAULT (0);

    IF COL_LENGTH(N'dbo.monitoring_databases', N'unused_space_mb') IS NULL
        ALTER TABLE dbo.monitoring_databases ADD unused_space_mb DECIMAL(18,2) NOT NULL CONSTRAINT DF_mon_db_unused_mb DEFAULT (0);
END
GO

-- =============================================================================
-- 6. Stored Procedure: dbo.SP_Get_DatabaseTableStatistics
-- =============================================================================
CREATE OR ALTER PROCEDURE dbo.SP_Get_DatabaseTableStatistics
    @DatabaseName SYSNAME
AS
BEGIN
    SET NOCOUNT ON;

    IF DB_ID(@DatabaseName) IS NULL
    BEGIN
        THROW 50001, 'Database tidak ditemukan.', 1;
    END;

    DECLARE @SQL NVARCHAR(MAX);

    SET @SQL = N'
    SELECT
        database_name = @DbName,
        schema_name = s.name,
        table_name = t.name,

        total_rows = SUM(p.rows),

        total_space_mb =
            CAST(SUM(a.total_pages) * 8.0 / 1024 AS DECIMAL(18,2)),

        used_space_mb =
            CAST(SUM(a.used_pages) * 8.0 / 1024 AS DECIMAL(18,2)),

        data_space_mb =
            CAST(SUM(
                CASE
                    WHEN a.type = 1 THEN a.data_pages
                    ELSE 0
                END
            ) * 8.0 / 1024 AS DECIMAL(18,2)),

        index_space_mb =
            CAST(
                (
                    SUM(a.used_pages) -
                    SUM(
                        CASE
                            WHEN a.type = 1 THEN a.data_pages
                            ELSE 0
                        END
                    )
                ) * 8.0 / 1024
                AS DECIMAL(18,2)
            ),

        unused_space_mb =
            CAST(
                (SUM(a.total_pages) - SUM(a.used_pages))
                * 8.0 / 1024
                AS DECIMAL(18,2)
            )

    FROM ' + QUOTENAME(@DatabaseName) + N'.sys.tables t

    INNER JOIN ' + QUOTENAME(@DatabaseName) + N'.sys.schemas s
        ON t.schema_id = s.schema_id

    INNER JOIN ' + QUOTENAME(@DatabaseName) + N'.sys.indexes i
        ON t.object_id = i.object_id

    INNER JOIN ' + QUOTENAME(@DatabaseName) + N'.sys.partitions p
        ON i.object_id = p.object_id
        AND i.index_id = p.index_id

    INNER JOIN ' + QUOTENAME(@DatabaseName) + N'.sys.allocation_units a
        ON p.partition_id = a.container_id

    GROUP BY
        s.name,
        t.name

    ORDER BY
        total_space_mb DESC;
    ';

    EXEC sys.sp_executesql @SQL, N'@DbName SYSNAME', @DbName = @DatabaseName;
END;
GO
