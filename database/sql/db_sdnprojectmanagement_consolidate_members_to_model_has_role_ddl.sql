-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Konsolidasi workspace_project_members -> workspace_project_model_has_role
-- CATATAN: File ini HANYA skrip DDL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================
USE [db_sdnprojectmanagement];


GO
-- 1. Pastikan tabel dbo.workspace_project_model_has_role memiliki id IDENTITY, availability_status, created_at, updated_at
IF OBJECT_ID(N'dbo.workspace_project_model_has_role', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.workspace_project_model_has_role (
            id                  BIGINT         IDENTITY (1, 1) NOT NULL,
            project_role_id     BIGINT         NOT NULL,
            project_id          BIGINT         NOT NULL,
            model_type          NVARCHAR (191) CONSTRAINT DF_ws_pmhr_model_type DEFAULT (N'App\Models\User') NOT NULL,
            model_id            BIGINT         NOT NULL,
            availability_status NVARCHAR (30)  CONSTRAINT DF_ws_pmhr_avail DEFAULT (N'Available') NULL,
            created_at          DATETIME2 (0)  NULL,
            updated_at          DATETIME2 (0)  NULL,
            CONSTRAINT PK_workspace_project_model_has_role PRIMARY KEY CLUSTERED (id ASC),
            CONSTRAINT UQ_ws_model_has_role_per_project UNIQUE (project_id, model_id, model_type),
            CONSTRAINT FK_ws_mhr_role FOREIGN KEY (project_role_id) REFERENCES dbo.workspace_project_roles (id) ON DELETE CASCADE,
            CONSTRAINT FK_ws_mhr_project FOREIGN KEY (project_id) REFERENCES dbo.workspace_projects (id) ON DELETE CASCADE
        );
        CREATE NONCLUSTERED INDEX IX_ws_mhr_model
            ON dbo.workspace_project_model_has_role(model_id ASC, model_type ASC);
    END
ELSE
    BEGIN
        IF COL_LENGTH(N'dbo.workspace_project_model_has_role', N'id') IS NULL
            BEGIN
                -- Lepas PK komposit lama jika ada agar id IDENTITY bisa menjadi PK tunggal
                DECLARE @PkName AS NVARCHAR (128);
                SELECT @PkName = kc.name
                FROM   sys.key_constraints AS kc
                WHERE  kc.parent_object_id = OBJECT_ID(N'dbo.workspace_project_model_has_role')
                       AND kc.type = N'PK';
                IF @PkName IS NOT NULL
                    EXECUTE (N'ALTER TABLE dbo.workspace_project_model_has_role DROP CONSTRAINT [' + @PkName + N']');
                ALTER TABLE dbo.workspace_project_model_has_role
                    ADD id BIGINT IDENTITY (1, 1) NOT NULL;
                ALTER TABLE dbo.workspace_project_model_has_role
                    ADD CONSTRAINT PK_workspace_project_model_has_role PRIMARY KEY CLUSTERED (id ASC);
            END
        IF COL_LENGTH(N'dbo.workspace_project_model_has_role', N'availability_status') IS NULL
            BEGIN
                ALTER TABLE dbo.workspace_project_model_has_role
                    ADD availability_status NVARCHAR (30) CONSTRAINT DF_ws_pmhr_avail DEFAULT (N'Available') NULL;
            END
        IF COL_LENGTH(N'dbo.workspace_project_model_has_role', N'created_at') IS NULL
            BEGIN
                ALTER TABLE dbo.workspace_project_model_has_role
                    ADD created_at DATETIME2 (0) NULL,
                        updated_at DATETIME2 (0) NULL;
            END
    END


GO
-- 2. Migrasi seluruh data dari dbo.workspace_project_members ke dbo.workspace_project_model_has_role
IF OBJECT_ID(N'dbo.workspace_project_members', N'U') IS NOT NULL
    BEGIN
        DECLARE @FallbackRoleId AS BIGINT = (SELECT   TOP 1 id
                                             FROM     dbo.workspace_project_roles
                                             WHERE    deleted_at IS NULL
                                             ORDER BY id ASC);
        INSERT INTO dbo.workspace_project_model_has_role (
            project_role_id,
            project_id,
            model_type,
            model_id,
            availability_status,
            created_at,
            updated_at
        )
        SELECT COALESCE (m.project_role_id, (SELECT TOP 1 r.id
                                             FROM   dbo.workspace_project_roles AS r
                                             WHERE  LOWER(LTRIM(RTRIM(r.name))) = LOWER(LTRIM(RTRIM(m.project_role)))
                                                    AND r.deleted_at IS NULL), @FallbackRoleId) AS project_role_id,
               m.project_id,
               N'App\Models\User',
               m.user_id,
               ISNULL(NULLIF (LTRIM(RTRIM(m.availability_status)), N''), N'Available'),
               ISNULL(m.created_at, SYSDATETIME()),
               ISNULL(m.updated_at, SYSDATETIME())
        FROM   dbo.workspace_project_members AS m
        WHERE  m.project_id IS NOT NULL
               AND m.user_id IS NOT NULL
               AND COALESCE (m.project_role_id, (SELECT TOP 1 r.id
                                                 FROM   dbo.workspace_project_roles AS r
                                                 WHERE  LOWER(LTRIM(RTRIM(r.name))) = LOWER(LTRIM(RTRIM(m.project_role)))
                                                        AND r.deleted_at IS NULL), @FallbackRoleId) IS NOT NULL
               AND NOT EXISTS (SELECT 1
                               FROM   dbo.workspace_project_model_has_role AS pmhr
                               WHERE  pmhr.project_id = m.project_id
                                      AND pmhr.model_id = m.user_id
                                      AND pmhr.model_type = N'App\Models\User');
        -- Update availability_status pada baris yang sudah ada di workspace_project_model_has_role
        UPDATE pmhr
        SET    pmhr.availability_status = ISNULL(NULLIF (LTRIM(RTRIM(m.availability_status)), N''), pmhr.availability_status),
               pmhr.updated_at          = ISNULL(pmhr.updated_at, SYSDATETIME())
        FROM   dbo.workspace_project_model_has_role AS pmhr
               INNER JOIN
               dbo.workspace_project_members AS m
               ON pmhr.project_id = m.project_id
                  AND pmhr.model_id = m.user_id
                  AND pmhr.model_type = N'App\Models\User';
        -- 3. Hapus tabel redundan dbo.workspace_project_members
        DROP TABLE dbo.workspace_project_members;
    END