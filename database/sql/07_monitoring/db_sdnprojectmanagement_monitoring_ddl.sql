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

-- =============================================================================
-- 4c. dbo.monitoring_database_servers (Master Jenis Server & Koneksi Dinamis)
-- =============================================================================
IF OBJECT_ID(N'dbo.monitoring_database_servers', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_database_servers (
        id              BIGINT IDENTITY(1,1) NOT NULL,
        code            NVARCHAR(50)  NOT NULL,
        name            NVARCHAR(100) NOT NULL,
        driver          NVARCHAR(30)  NOT NULL CONSTRAINT DF_mon_dbsrv_driver DEFAULT (N'sqlsrv'),
        db_host         NVARCHAR(150) NULL,
        db_port         INT           NULL,
        db_username     NVARCHAR(120) NULL,
        db_password     NVARCHAR(MAX) NULL,
        connection_name NVARCHAR(80)  NULL,
        is_active       BIT           NOT NULL CONSTRAINT DF_mon_dbsrv_active DEFAULT (1),
        created_at      DATETIME2(0)  NULL,
        updated_at      DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_database_servers PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_monitoring_database_servers_code UNIQUE (code)
    );
END
GO

-- =============================================================================
-- 4d. dbo.monitoring_database_sp_templates (Master SP & Template Eksekusi)
-- =============================================================================
IF OBJECT_ID(N'dbo.monitoring_database_sp_templates', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.monitoring_database_sp_templates (
        id            BIGINT IDENTITY(1,1) NOT NULL,
        code          NVARCHAR(50)  NOT NULL,
        name          NVARCHAR(100) NOT NULL,
        driver        NVARCHAR(30)  NOT NULL CONSTRAINT DF_mon_dbsp_driver DEFAULT (N'sqlsrv'),
        sp_name       NVARCHAR(150) NOT NULL,
        exec_template NVARCHAR(300) NOT NULL,
        description   NVARCHAR(MAX) NULL,
        is_active     BIT           NOT NULL CONSTRAINT DF_mon_dbsp_active DEFAULT (1),
        created_at    DATETIME2(0)  NULL,
        updated_at    DATETIME2(0)  NULL,

        CONSTRAINT PK_monitoring_database_sp_templates PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_monitoring_database_sp_templates_code UNIQUE (code)
    );
END
GO

-- Seed default & migrasi idempoten dari dbo.monitoring_database_types (jika ada)
IF OBJECT_ID(N'dbo.monitoring_database_servers', N'U') IS NOT NULL
   AND OBJECT_ID(N'dbo.monitoring_database_sp_templates', N'U') IS NOT NULL
BEGIN
    IF OBJECT_ID(N'dbo.monitoring_database_types', N'U') IS NOT NULL
    BEGIN
        INSERT INTO dbo.monitoring_database_servers (code, name, driver, db_host, db_port, db_username, db_password, connection_name, is_active, created_at, updated_at)
        SELECT t.code, t.name, COALESCE(t.driver, N'sqlsrv'), t.db_host, COALESCE(t.db_port, t.default_port), t.db_username, t.db_password, t.connection_name, t.is_active, SYSDATETIME(), SYSDATETIME()
        FROM dbo.monitoring_database_types t
        WHERE NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_servers s WHERE s.code = t.code);

        INSERT INTO dbo.monitoring_database_sp_templates (code, name, driver, sp_name, exec_template, is_active, created_at, updated_at)
        SELECT t.code, t.name + N' - ' + t.sp_name, COALESCE(t.driver, N'sqlsrv'), t.sp_name, t.exec_template, t.is_active, SYSDATETIME(), SYSDATETIME()
        FROM dbo.monitoring_database_types t
        WHERE NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_sp_templates sp WHERE sp.code = t.code);
    END

    IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_servers WHERE code = N'sqlsrv')
        INSERT INTO dbo.monitoring_database_servers (code, name, driver, db_port, is_active, created_at, updated_at)
        VALUES (N'sqlsrv', N'SQL Server (Default)', N'sqlsrv', 1433, 1, SYSDATETIME(), SYSDATETIME());

    IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_database_sp_templates WHERE code = N'sqlsrv')
        INSERT INTO dbo.monitoring_database_sp_templates (code, name, driver, sp_name, exec_template, is_active, created_at, updated_at)
        VALUES (N'sqlsrv', N'SQL Server Table Statistics', N'sqlsrv', N'dbo.SP_Get_DatabaseTableStatistics', N'EXEC {sp_name} @DatabaseName = ?', 1, SYSDATETIME(), SYSDATETIME());
END
GO

-- Tambah kolom relasi database_server_id & sp_template_id pada dbo.monitoring_database_sources
IF OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'database_server_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_database_sources ADD database_server_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_database_sources ADD CONSTRAINT FK_mon_dbs_server
            FOREIGN KEY (database_server_id) REFERENCES dbo.monitoring_database_servers (id) ON DELETE NO ACTION;
    END

    IF COL_LENGTH(N'dbo.monitoring_database_sources', N'sp_template_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_database_sources ADD sp_template_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_database_sources ADD CONSTRAINT FK_mon_dbs_sp_tpl
            FOREIGN KEY (sp_template_id) REFERENCES dbo.monitoring_database_sp_templates (id) ON DELETE NO ACTION;
    END
END
GO

-- Backfill relasi database_server_id & sp_template_id + composite unique (database_server_id, database_name)
IF OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.monitoring_database_sources', N'database_server_id') IS NOT NULL
   AND COL_LENGTH(N'dbo.monitoring_database_sources', N'sp_template_id') IS NOT NULL
BEGIN
    IF OBJECT_ID(N'dbo.monitoring_database_types', N'U') IS NOT NULL
    BEGIN
        UPDATE s
        SET s.database_server_id = COALESCE(s.database_server_id, srv.id),
            s.sp_template_id     = COALESCE(s.sp_template_id, sp.id)
        FROM dbo.monitoring_database_sources s
        LEFT JOIN dbo.monitoring_database_types t ON t.id = s.database_type_id
        LEFT JOIN dbo.monitoring_database_servers srv ON srv.code = COALESCE(t.code, N'sqlsrv')
        LEFT JOIN dbo.monitoring_database_sp_templates sp ON sp.code = COALESCE(t.code, N'sqlsrv')
        WHERE s.database_server_id IS NULL OR s.sp_template_id IS NULL;
    END

    UPDATE s
    SET s.database_server_id = COALESCE(s.database_server_id, def_srv.id),
        s.sp_template_id     = COALESCE(s.sp_template_id, def_sp.id)
    FROM dbo.monitoring_database_sources s
    CROSS APPLY (SELECT TOP 1 id FROM dbo.monitoring_database_servers ORDER BY id ASC) def_srv
    CROSS APPLY (SELECT TOP 1 id FROM dbo.monitoring_database_sp_templates ORDER BY id ASC) def_sp
    WHERE s.database_server_id IS NULL OR s.sp_template_id IS NULL;

    IF EXISTS (
        SELECT 1 FROM sys.key_constraints
        WHERE name = N'UQ_monitoring_database_sources_name'
          AND parent_object_id = OBJECT_ID(N'dbo.monitoring_database_sources')
    )
    BEGIN
        ALTER TABLE dbo.monitoring_database_sources DROP CONSTRAINT UQ_monitoring_database_sources_name;
    END

    IF NOT EXISTS (
        SELECT 1 FROM sys.indexes
        WHERE name = N'UQ_monitoring_database_sources_server_db'
          AND object_id = OBJECT_ID(N'dbo.monitoring_database_sources')
    )
    BEGIN
        CREATE UNIQUE NONCLUSTERED INDEX UQ_monitoring_database_sources_server_db
            ON dbo.monitoring_database_sources (database_server_id, database_name)
            WHERE database_server_id IS NOT NULL;
    END
END
GO

-- =============================================================================
-- 4e. Perluasan dbo.monitoring_database_sp_templates:
--     Relasi ke server koneksi + sp_database + sp_params (auto-klasifikasi syntax per driver)
-- =============================================================================
IF OBJECT_ID(N'dbo.monitoring_database_sp_templates', N'U') IS NOT NULL
BEGIN
    IF COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'database_server_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_database_sp_templates ADD database_server_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_database_sp_templates ADD CONSTRAINT FK_mon_dbsp_server
            FOREIGN KEY (database_server_id) REFERENCES dbo.monitoring_database_servers (id) ON DELETE SET NULL;
    END

    IF COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'sp_database') IS NULL
        ALTER TABLE dbo.monitoring_database_sp_templates ADD sp_database NVARCHAR(128) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'sp_params') IS NULL
        ALTER TABLE dbo.monitoring_database_sp_templates ADD sp_params NVARCHAR(200) NULL;

    IF COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'database_source_id') IS NULL
    BEGIN
        ALTER TABLE dbo.monitoring_database_sp_templates ADD database_source_id BIGINT NULL;
        ALTER TABLE dbo.monitoring_database_sp_templates ADD CONSTRAINT FK_mon_dbsp_source
            FOREIGN KEY (database_source_id) REFERENCES dbo.monitoring_database_sources (id) ON DELETE SET NULL;
    END

    IF COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'description') IS NULL
        ALTER TABLE dbo.monitoring_database_sp_templates ADD description NVARCHAR(MAX) NULL;

    IF EXISTS (
        SELECT 1 FROM sys.columns
        WHERE object_id = OBJECT_ID(N'dbo.monitoring_database_sp_templates')
          AND name = N'exec_template'
          AND is_nullable = 0
    )
    BEGIN
        ALTER TABLE dbo.monitoring_database_sp_templates ALTER COLUMN exec_template NVARCHAR(300) NULL;
    END
END
GO

IF OBJECT_ID(N'dbo.monitoring_database_sp_templates', N'U') IS NOT NULL
   AND COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'database_server_id') IS NOT NULL
   AND COL_LENGTH(N'dbo.monitoring_database_sp_templates', N'sp_params') IS NOT NULL
BEGIN
    UPDATE sp
    SET sp.database_server_id = COALESCE(sp.database_server_id, srv.id),
        sp.sp_params = COALESCE(sp.sp_params, CASE WHEN sp.driver = N'sqlsrv' THEN N'@DatabaseName' ELSE N'p_database_name' END),
        sp.sp_database = COALESCE(sp.sp_database, CASE WHEN sp.driver = N'sqlsrv' THEN N'db_sdnprojectmanagement' ELSE NULL END)
    FROM dbo.monitoring_database_sp_templates sp
    OUTER APPLY (
        SELECT TOP 1 id FROM dbo.monitoring_database_servers s
        WHERE s.code = sp.code OR s.driver = sp.driver
        ORDER BY CASE WHEN s.code = sp.code THEN 0 ELSE 1 END, s.id ASC
    ) srv
    WHERE sp.database_server_id IS NULL OR sp.sp_params IS NULL;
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
--    Mendukung 1 atau banyak database dipisah separator '|' atau ',' (contoh: 'BOSNET1|core_dev' atau 'BOSNET1, core_dev')
-- =============================================================================
CREATE OR ALTER PROCEDURE dbo.SP_Get_DatabaseTableStatistics
    @DatabaseName NVARCHAR(MAX)
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @TargetDbs TABLE (
        db_name NVARCHAR(128) NOT NULL PRIMARY KEY
    );

    DECLARE @Input NVARCHAR(MAX) = LTRIM(RTRIM(ISNULL(@DatabaseName, N'')));
    SET @Input = REPLACE(REPLACE(REPLACE(@Input, NCHAR(13), N'|'), NCHAR(10), N'|'), N',', N'|');
    DECLARE @Pos INT;
    DECLARE @Item NVARCHAR(128);

    WHILE LEN(@Input) > 0
    BEGIN
        SET @Pos = CHARINDEX(N'|', @Input);
        IF @Pos = 0
        BEGIN
            SET @Item = LTRIM(RTRIM(@Input));
            SET @Input = N'';
        END
        ELSE
        BEGIN
            SET @Item = LTRIM(RTRIM(LEFT(@Input, @Pos - 1)));
            SET @Input = SUBSTRING(@Input, @Pos + 1, LEN(@Input));
        END;

        IF LEN(@Item) > 0 AND NOT EXISTS (SELECT 1 FROM @TargetDbs WHERE db_name = @Item)
        BEGIN
            INSERT INTO @TargetDbs (db_name) VALUES (@Item);
        END;
    END;

    IF NOT EXISTS (SELECT 1 FROM @TargetDbs)
    BEGIN
        THROW 50001, 'Parameter database tidak boleh kosong.', 1;
    END;

    DECLARE @MissingDb NVARCHAR(128);
    SELECT TOP 1 @MissingDb = db_name
    FROM @TargetDbs
    WHERE DB_ID(db_name) IS NULL;

    IF @MissingDb IS NOT NULL
    BEGIN
        DECLARE @ErrMsg NVARCHAR(400) = N'Database tidak ditemukan: ' + @MissingDb;
        THROW 50001, @ErrMsg, 1;
    END;

    CREATE TABLE #TableStats (
        database_name   NVARCHAR(128)  NOT NULL,
        schema_name     NVARCHAR(80)   NOT NULL,
        table_name      NVARCHAR(120)  NOT NULL,
        total_rows      BIGINT         NOT NULL,
        total_space_mb  DECIMAL(18,2)  NOT NULL,
        used_space_mb   DECIMAL(18,2)  NOT NULL,
        data_space_mb   DECIMAL(10,2)  NOT NULL,
        index_space_mb  DECIMAL(10,2)  NOT NULL,
        unused_space_mb DECIMAL(18,2)  NOT NULL
    );

    DECLARE @CurrDb SYSNAME;
    DECLARE @SQL NVARCHAR(MAX);

    DECLARE db_cursor CURSOR LOCAL FAST_FORWARD FOR
        SELECT db_name FROM @TargetDbs;

    OPEN db_cursor;
    FETCH NEXT FROM db_cursor INTO @CurrDb;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        SET @SQL = N'
        INSERT INTO #TableStats (
            database_name,
            schema_name,
            table_name,
            total_rows,
            total_space_mb,
            used_space_mb,
            data_space_mb,
            index_space_mb,
            unused_space_mb
        )
        SELECT
            database_name = @DbName,
            schema_name = s.name,
            table_name = t.name,

            total_rows = ISNULL(SUM(p.rows), 0),

            total_space_mb =
                CAST(ISNULL(SUM(a.total_pages), 0) * 8.0 / 1024 AS DECIMAL(18,2)),

            used_space_mb =
                CAST(ISNULL(SUM(a.used_pages), 0) * 8.0 / 1024 AS DECIMAL(18,2)),

            data_space_mb =
                CAST(ISNULL(SUM(
                    CASE
                        WHEN a.type = 1 THEN a.data_pages
                        ELSE 0
                    END
                ), 0) * 8.0 / 1024 AS DECIMAL(10,2)),

            index_space_mb =
                CAST(
                    (
                        ISNULL(SUM(a.used_pages), 0) -
                        ISNULL(SUM(
                            CASE
                                WHEN a.type = 1 THEN a.data_pages
                                ELSE 0
                            END
                        ), 0)
                    ) * 8.0 / 1024
                    AS DECIMAL(10,2)
                ),

            unused_space_mb =
                CAST(
                    (ISNULL(SUM(a.total_pages), 0) - ISNULL(SUM(a.used_pages), 0))
                    * 8.0 / 1024
                    AS DECIMAL(18,2)
                )

        FROM ' + QUOTENAME(@CurrDb) + N'.sys.tables t

        INNER JOIN ' + QUOTENAME(@CurrDb) + N'.sys.schemas s
            ON t.schema_id = s.schema_id

        INNER JOIN ' + QUOTENAME(@CurrDb) + N'.sys.indexes i
            ON t.object_id = i.object_id

        INNER JOIN ' + QUOTENAME(@CurrDb) + N'.sys.partitions p
            ON i.object_id = p.object_id
            AND i.index_id = p.index_id

        INNER JOIN ' + QUOTENAME(@CurrDb) + N'.sys.allocation_units a
            ON p.partition_id = a.container_id

        GROUP BY
            s.name,
            t.name;
        ';

        EXEC sys.sp_executesql @SQL, N'@DbName SYSNAME', @DbName = @CurrDb;

        FETCH NEXT FROM db_cursor INTO @CurrDb;
    END;

    CLOSE db_cursor;
    DEALLOCATE db_cursor;

    -- Sinkronkan langsung ke dbo.monitoring_databases jika tabel monitoring tersedia pada database aktif
    IF OBJECT_ID(N'dbo.monitoring_databases', N'U') IS NOT NULL
    BEGIN
        DECLARE @Now DATETIME2(0) = SYSDATETIME();
        DECLARE @HasSources BIT = CASE WHEN OBJECT_ID(N'dbo.monitoring_database_sources', N'U') IS NOT NULL THEN 1 ELSE 0 END;

        BEGIN TRY
            BEGIN TRANSACTION;

            DELETE FROM dbo.monitoring_databases
            WHERE database_name IN (SELECT db_name FROM @TargetDbs)
               OR (
                   @HasSources = 1
                   AND database_source_id IN (
                       SELECT id
                       FROM dbo.monitoring_database_sources
                       WHERE database_name IN (SELECT db_name FROM @TargetDbs)
                         AND is_active = 1
                   )
               );

            IF @HasSources = 1
            BEGIN
                INSERT INTO dbo.monitoring_databases (
                    domain_id,
                    database_source_id,
                    database_name,
                    schema_name,
                    table_name,
                    engine,
                    row_count,
                    data_size_mb,
                    index_size_mb,
                    total_space_mb,
                    used_space_mb,
                    unused_space_mb,
                    iops,
                    status,
                    is_active,
                    created_at,
                    updated_at
                )
                SELECT
                    src.domain_id,
                    src.source_id,
                    ts.database_name,
                    ts.schema_name,
                    ts.table_name,
                    COALESCE(src.engine, N'SQL Server'),
                    ts.total_rows,
                    ts.data_space_mb,
                    ts.index_space_mb,
                    ts.total_space_mb,
                    ts.used_space_mb,
                    ts.unused_space_mb,
                    0,
                    CASE WHEN ts.total_space_mb >= 1024 THEN N'warning' ELSE N'healthy' END,
                    1,
                    @Now,
                    @Now
                FROM #TableStats ts
                OUTER APPLY (
                    SELECT TOP 1
                        s.id AS source_id,
                        s.domain_id,
                        LEFT(COALESCE(srv.name, N'SQL Server'), 40) AS engine
                    FROM dbo.monitoring_database_sources s
                    LEFT JOIN dbo.monitoring_database_servers srv
                        ON srv.id = s.database_server_id
                    WHERE s.database_name = ts.database_name
                      AND s.is_active = 1
                    ORDER BY s.id ASC
                ) src;

                UPDATE s
                SET s.last_synced_at = @Now,
                    s.last_sync_status = N'synced',
                    s.last_sync_message = N'Berhasil memuat ' + CAST(ISNULL(cnt.tbl_count, 0) AS NVARCHAR(20)) + N' tabel dari dbo.SP_Get_DatabaseTableStatistics.',
                    s.updated_at = @Now
                FROM dbo.monitoring_database_sources s
                INNER JOIN @TargetDbs td
                    ON td.db_name = s.database_name
                OUTER APPLY (
                    SELECT COUNT(*) AS tbl_count
                    FROM #TableStats ts
                    WHERE ts.database_name = s.database_name
                ) cnt
                WHERE s.is_active = 1;
            END
            ELSE
            BEGIN
                INSERT INTO dbo.monitoring_databases (
                    domain_id,
                    database_source_id,
                    database_name,
                    schema_name,
                    table_name,
                    engine,
                    row_count,
                    data_size_mb,
                    index_size_mb,
                    total_space_mb,
                    used_space_mb,
                    unused_space_mb,
                    iops,
                    status,
                    is_active,
                    created_at,
                    updated_at
                )
                SELECT
                    NULL,
                    NULL,
                    ts.database_name,
                    ts.schema_name,
                    ts.table_name,
                    N'SQL Server',
                    ts.total_rows,
                    ts.data_space_mb,
                    ts.index_space_mb,
                    ts.total_space_mb,
                    ts.used_space_mb,
                    ts.unused_space_mb,
                    0,
                    CASE WHEN ts.total_space_mb >= 1024 THEN N'warning' ELSE N'healthy' END,
                    1,
                    @Now,
                    @Now
                FROM #TableStats ts;
            END;

            COMMIT TRANSACTION;
        END TRY
        BEGIN CATCH
            IF @@TRANCOUNT > 0
                ROLLBACK TRANSACTION;
            THROW;
        END CATCH;
    END;

    SELECT
        database_name,
        schema_name,
        table_name,
        total_rows,
        total_space_mb,
        used_space_mb,
        data_space_mb,
        index_space_mb,
        unused_space_mb
    FROM #TableStats
    ORDER BY database_name ASC, total_space_mb DESC;
END;
GO
