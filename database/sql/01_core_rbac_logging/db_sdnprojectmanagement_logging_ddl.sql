-- ============================================================================
-- SQL Server (sqlsrv) DDL — log_services & log_models
-- Database: db_sdnprojectmanagement
-- Catatan:
--   - JANGAN dijalankan otomatis; review terlebih dahulu sebelum eksekusi.
--   - Kedua tabel dihubungkan melalui kolom `transaction_id` (UUID/Correlation ID).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Tabel log_services (mengacu pada pola RECON_integration_service_logs)
IF OBJECT_ID(N'dbo.log_services', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.log_services (
        id                          BIGINT IDENTITY(1,1) NOT NULL,
        transaction_id              NVARCHAR(64) NOT NULL,
        status                      NVARCHAR(30) NOT NULL,          -- SUCCESS | FAILED | PROCESSING
        http_status                 INT NULL,
        execution_time_seconds      DECIMAL(12, 4) NULL,
        execution_type_algorithme   NVARCHAR(30) NULL,              -- SYNC | ASYNC
        pipeline_stage              NVARCHAR(50) NULL,              -- BUSINESS_PIPELINE
        service_name                NVARCHAR(150) NOT NULL,
        method_active               NVARCHAR(100) NOT NULL,
        payload                     NVARCHAR(MAX) NULL,             -- JSON payload yang dikirim ke service
        queue_job_id                NVARCHAR(100) NULL,
        endpoint_url                NVARCHAR(500) NULL,
        http_method                 NVARCHAR(15) NULL,
        ip_address                  NVARCHAR(45) NULL,
        user_login                  NVARCHAR(150) NULL,
        user_login_payload          NVARCHAR(MAX) NULL,             -- JSON snapshot user & role
        request_headers             NVARCHAR(MAX) NULL,             -- JSON
        request_payload             NVARCHAR(MAX) NULL,             -- JSON
        response_message            NVARCHAR(MAX) NULL,
        response_payload            NVARCHAR(MAX) NULL,             -- JSON
        error_code                  NVARCHAR(100) NULL,
        error_trace                 NVARCHAR(MAX) NULL,
        received_at                 DATETIME2(0) NULL,
        responded_at                DATETIME2(0) NULL,
        created_at                  DATETIME2(0) NULL,
        updated_at                  DATETIME2(0) NULL,
        deleted_at                  DATETIME2(0) NULL,

        CONSTRAINT PK_log_services PRIMARY KEY CLUSTERED (id ASC)
    );

    CREATE NONCLUSTERED INDEX IX_log_services_transaction_id
        ON dbo.log_services (transaction_id ASC);

    CREATE NONCLUSTERED INDEX IX_log_services_service_status_created
        ON dbo.log_services (service_name ASC, status ASC, created_at DESC);
END
GO

-- 2. Tabel log_models (pencatatan CRUD otomatis dari Model Observer)
IF OBJECT_ID(N'dbo.log_models', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.log_models (
        id              BIGINT IDENTITY(1,1) NOT NULL,
        transaction_id  NVARCHAR(64) NULL,                  -- Terhubung ke log_services.transaction_id
        model_type      NVARCHAR(255) NOT NULL,             -- FQCN Model, misal App\Models\User
        model_id        BIGINT NULL,
        table_name      NVARCHAR(150) NOT NULL,
        event           NVARCHAR(30) NOT NULL,              -- CREATE | UPDATE | DELETE | RESTORE | FORCE_DELETE
        old_values      NVARCHAR(MAX) NULL,                 -- JSON nilai sebelum perubahan
        new_values      NVARCHAR(MAX) NULL,                 -- JSON nilai sesudah perubahan
        user_id         BIGINT NULL,
        user_login      NVARCHAR(150) NULL,
        ip_address      NVARCHAR(45) NULL,
        user_agent      NVARCHAR(500) NULL,
        created_at      DATETIME2(0) NULL,
        updated_at      DATETIME2(0) NULL,

        CONSTRAINT PK_log_models PRIMARY KEY CLUSTERED (id ASC)
    );

    CREATE NONCLUSTERED INDEX IX_log_models_transaction_id
        ON dbo.log_models (transaction_id ASC);

    CREATE NONCLUSTERED INDEX IX_log_models_model
        ON dbo.log_models (model_type ASC, model_id ASC);

    CREATE NONCLUSTERED INDEX IX_log_models_event_created
        ON dbo.log_models (event ASC, created_at DESC);
END
GO
