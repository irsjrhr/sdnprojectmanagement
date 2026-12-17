-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- Seed: App Monitoring (Domains, Servers, Databases, Traffic Endpoints & RBAC)
-- =============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- 1. Seed 5 Domain Awal (selaras dengan view eksisting)
MERGE dbo.monitoring_domains AS target
USING (VALUES
    (N'api-core',      N'api-core.enterprise.internal',   N'Middleware Project',  N'Production', N'Nginx Ingress + Kong',   1, N'TLS 1.3', N'SDN Internal CA',     DATEADD(DAY, 120, @now), N'valid', 18, 920000, N'online'),
    (N'company-org',   N'company.org',                    N'Company Website',     N'Production', N'Cloudflare WAF + Nginx', 1, N'TLS 1.3', N'Let''s Encrypt R3',   DATEADD(DAY, 75,  @now), N'valid', 26, 610000, N'online'),
    (N'promo-campaign',N'promo.campaign.io',              N'Landing Campaign',    N'Production', N'Cloudflare Edge',        1, N'TLS 1.3', N'Let''s Encrypt R3',   DATEADD(DAY, 60,  @now), N'valid', 31, 340000, N'online'),
    (N'api-mobile',    N'api-mobile.enterprise.internal', N'Mobile CRM App',      N'Production', N'Kong API Gateway',       1, N'TLS 1.3', N'SDN Internal CA',     DATEADD(DAY, 95,  @now), N'valid', 22, 410000, N'online'),
    (N'telemetry-hub', N'telemetry-hub.internal',         N'Analytics Tool',      N'Production', N'Traefik Ingress',        1, N'TLS 1.3', N'SDN Internal CA',     DATEADD(DAY, 140, @now), N'valid', 15, 160000, N'online')
) AS src (slug, fqdn, app_label, environment, gateway_type, waf_enabled, tls_version, ssl_issuer, ssl_expires_at, ssl_status, latency_ms, requests_per_day, node_status)
ON target.slug = src.slug AND target.deleted_at IS NULL
WHEN NOT MATCHED THEN
    INSERT (slug, fqdn, app_label, environment, gateway_type, waf_enabled, tls_version, ssl_issuer, ssl_expires_at, ssl_status, latency_ms, requests_per_day, node_status, last_ping_at, is_active, created_at, updated_at)
    VALUES (src.slug, src.fqdn, src.app_label, src.environment, src.gateway_type, src.waf_enabled, src.tls_version, src.ssl_issuer, src.ssl_expires_at, src.ssl_status, src.latency_ms, src.requests_per_day, src.node_status, @now, 1, @now, @now);
GO

-- 1b. Dump / Sinkronisasi Snapshot Domain dari dbo.workspace_projects (tanpa FK)
IF OBJECT_ID(N'dbo.workspace_projects', N'U') IS NOT NULL
BEGIN
    DECLARE @nowSync DATETIME2(0) = SYSDATETIME();

    INSERT INTO dbo.monitoring_domains (
        source_project_code, source_project_title, slug, fqdn, app_label,
        environment, gateway_type, waf_enabled, tls_version, ssl_issuer,
        ssl_expires_at, ssl_status, latency_ms, requests_per_day, node_status,
        last_ping_at, synced_at, is_active, created_at, updated_at
    )
    SELECT
        wp.code,
        wp.title,
        LOWER(REPLACE(REPLACE(REPLACE(LTRIM(RTRIM(wp.domain)), N'https://', N''), N'http://', N''), N'.', N'-')),
        LOWER(REPLACE(REPLACE(LTRIM(RTRIM(wp.domain)), N'https://', N''), N'http://', N'')),
        ISNULL(NULLIF(LTRIM(RTRIM(wp.category)), N''), wp.title),
        N'Production',
        N'Nginx Ingress',
        1,
        N'TLS 1.3',
        N'SDN Internal CA',
        DATEADD(DAY, 90, @nowSync),
        N'valid',
        24,
        0,
        N'online',
        @nowSync,
        @nowSync,
        1,
        @nowSync,
        @nowSync
    FROM dbo.workspace_projects wp
    WHERE wp.domain IS NOT NULL
      AND LTRIM(RTRIM(wp.domain)) <> N''
      AND wp.deleted_at IS NULL
      AND NOT EXISTS (
          SELECT 1 FROM dbo.monitoring_domains md
          WHERE md.fqdn = LOWER(REPLACE(REPLACE(LTRIM(RTRIM(wp.domain)), N'https://', N''), N'http://', N''))
            AND md.deleted_at IS NULL
      );
END
GO

DECLARE @now2 DATETIME2(0) = SYSDATETIME();
DECLARE @domApiCore BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-core' AND deleted_at IS NULL);
DECLARE @domCompany BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'company-org' AND deleted_at IS NULL);
DECLARE @domPromo   BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'promo-campaign' AND deleted_at IS NULL);
DECLARE @domMobile  BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-mobile' AND deleted_at IS NULL);
DECLARE @domTele    BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'telemetry-hub' AND deleted_at IS NULL);

-- 2. Seed Servers (jika masih kosong)
IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_servers)
BEGIN
    INSERT INTO dbo.monitoring_servers (domain_id, node_name, host_ip, region, os_stack, vcpu, ram_gb, storage_tb, cpu_usage_pct, ram_usage_pct, status, is_active, created_at, updated_at)
    VALUES
        (@domApiCore, N'node-middleware-01', N'10.16.8.21', N'JKT-DC1', N'Ubuntu 24.04 / PHP 8.3', 8, 32, 0.80, 38.50, 54.00, N'online', 1, @now2, @now2),
        (@domCompany, N'node-web-corp-01',   N'10.16.8.22', N'JKT-DC1', N'Ubuntu 24.04 / Nginx',   8, 32, 0.60, 29.00, 46.00, N'online', 1, @now2, @now2),
        (@domPromo,   N'node-landing-01',    N'10.16.8.23', N'SG-EDGE', N'Alpine / Node 20',       4, 16, 0.40, 22.00, 35.00, N'online', 1, @now2, @now2),
        (@domMobile,  N'node-mobile-api-01', N'10.16.8.24', N'JKT-DC1', N'Ubuntu 24.04 / PHP 8.3', 8, 32, 0.70, 44.20, 61.50, N'online', 1, @now2, @now2),
        (@domTele,    N'node-telemetry-01',  N'10.16.8.25', N'JKT-DC2', N'Debian 12 / Go 1.22',    8, 32, 0.70, 31.80, 49.00, N'online', 1, @now2, @now2);
END
GO

-- 3. Seed Databases Inventory (jika masih kosong)
DECLARE @now3 DATETIME2(0) = SYSDATETIME();
DECLARE @d1 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-core' AND deleted_at IS NULL);
DECLARE @d2 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'company-org' AND deleted_at IS NULL);
DECLARE @d3 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'promo-campaign' AND deleted_at IS NULL);
DECLARE @d4 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-mobile' AND deleted_at IS NULL);
DECLARE @d5 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'telemetry-hub' AND deleted_at IS NULL);

IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_databases)
BEGIN
    INSERT INTO dbo.monitoring_databases (domain_id, schema_name, table_name, engine, row_count, data_size_mb, index_size_mb, iops, status, is_active, created_at, updated_at)
    VALUES
        (@d1, N'dbo', N'tbl_middleware_logs',    N'SQL Server', 1840000, 1420.50, 310.20, 420, N'healthy', 1, @now3, @now3),
        (@d2, N'dbo', N'tbl_company_articles',   N'SQL Server',   42500,  310.00,  48.50, 180, N'healthy', 1, @now3, @now3),
        (@d3, N'dbo', N'tbl_landing_leads',      N'SQL Server',  128900,  240.80,  36.00, 210, N'healthy', 1, @now3, @now3),
        (@d4, N'dbo', N'tbl_mobile_sync_tokens', N'SQL Server',  650400,  580.40, 125.00, 320, N'healthy', 1, @now3, @now3),
        (@d5, N'dbo', N'tbl_telemetry_events',   N'SQL Server', 3210000, 1650.00, 412.00, 290, N'healthy', 1, @now3, @now3);
END
GO

-- 4. Seed Traffic Endpoints (jika masih kosong)
DECLARE @now4 DATETIME2(0) = SYSDATETIME();
DECLARE @t1 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-core' AND deleted_at IS NULL);
DECLARE @t2 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'company-org' AND deleted_at IS NULL);
DECLARE @t3 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'promo-campaign' AND deleted_at IS NULL);
DECLARE @t4 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'api-mobile' AND deleted_at IS NULL);
DECLARE @t5 BIGINT = (SELECT TOP 1 id FROM dbo.monitoring_domains WHERE slug = N'telemetry-hub' AND deleted_at IS NULL);

IF NOT EXISTS (SELECT 1 FROM dbo.monitoring_traffic_endpoints)
BEGIN
    INSERT INTO dbo.monitoring_traffic_endpoints (domain_id, method, endpoint_path, requests_24h, avg_latency_ms, status_2xx_pct, status_4xx_pct, status_5xx_pct, bandwidth_gb_24h, is_active, created_at, updated_at)
    VALUES
        (@t1, N'POST', N'/api/v1/erp/sync-orders', 482000, 24, 99.85, 0.13, 0.02, 18.40, 1, @now4, @now4),
        (@t2, N'GET',  N'/articles/latest',         310000, 19, 99.90, 0.09, 0.01,  9.20, 1, @now4, @now4),
        (@t3, N'POST', N'/leads/submit',            195000, 28, 99.70, 0.27, 0.03,  4.80, 1, @now4, @now4),
        (@t4, N'GET',  N'/api/v2/crm/customers',    275000, 21, 99.82, 0.16, 0.02, 10.60, 1, @now4, @now4),
        (@t5, N'POST', N'/ingest/events/batch',     148000, 14, 99.88, 0.10, 0.02,  5.20, 1, @now4, @now4);
END
GO

-- 5. Seed RBAC Permissions Mutasi untuk App Monitoring
DECLARE @MonAppId BIGINT = (SELECT TOP 1 id FROM dbo.app WHERE slug = N'monitoring');

IF @MonAppId IS NOT NULL
BEGIN
    DECLARE @ModDash BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'dashboard');
    DECLARE @ModSrv  BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'servers');
    DECLARE @ModTrf  BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'traffic');
    DECLARE @ModDb   BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'database');
    DECLARE @ModDom  BIGINT = (SELECT TOP 1 id FROM dbo.module WHERE app_id = @MonAppId AND slug = N'domains');

    MERGE dbo.permissions AS target
    USING (VALUES
        (@ModDash, N'monitoring.dashboard.view'),
        (@ModSrv,  N'monitoring.servers.view'),
        (@ModSrv,  N'monitoring.servers.create'),
        (@ModSrv,  N'monitoring.servers.update'),
        (@ModSrv,  N'monitoring.servers.delete'),
        (@ModSrv,  N'monitoring.servers.restore'),
        (@ModTrf,  N'monitoring.traffic.view'),
        (@ModTrf,  N'monitoring.traffic.create'),
        (@ModTrf,  N'monitoring.traffic.update'),
        (@ModTrf,  N'monitoring.traffic.delete'),
        (@ModTrf,  N'monitoring.traffic.restore'),
        (@ModDb,   N'monitoring.database.view'),
        (@ModDb,   N'monitoring.database.create'),
        (@ModDb,   N'monitoring.database.update'),
        (@ModDb,   N'monitoring.database.delete'),
        (@ModDb,   N'monitoring.database.restore'),
        (@ModDom,  N'monitoring.domains.view'),
        (@ModDom,  N'monitoring.domains.create'),
        (@ModDom,  N'monitoring.domains.update'),
        (@ModDom,  N'monitoring.domains.delete'),
        (@ModDom,  N'monitoring.domains.restore')
    ) AS src (module_id, name)
    ON target.name = src.name
    WHEN NOT MATCHED AND src.module_id IS NOT NULL THEN
        INSERT (name, guard_name, module_id, created_at, updated_at)
        VALUES (src.name, N'web', src.module_id, SYSDATETIME(), SYSDATETIME());

    DECLARE @SuperAdminRoleId BIGINT = (SELECT TOP 1 id FROM dbo.roles WHERE LOWER(name) = N'super admin');
    IF @SuperAdminRoleId IS NOT NULL
    BEGIN
        INSERT INTO dbo.role_has_permissions (permission_id, role_id)
        SELECT p.id, @SuperAdminRoleId
        FROM dbo.permissions p
        WHERE p.name LIKE N'monitoring.%'
          AND NOT EXISTS (
              SELECT 1 FROM dbo.role_has_permissions rhp
              WHERE rhp.permission_id = p.id AND rhp.role_id = @SuperAdminRoleId
          );
    END
END
GO
