-- ============================================================================
-- SQL Server (sqlsrv) DDL & Seed — Master Project Roles (Workspace)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL & Seed (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual di SSMS pada database db_sdnprojectmanagement.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. Buat tabel dbo.workspace_project_roles
IF OBJECT_ID(N'dbo.workspace_project_roles', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_roles (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        code        NVARCHAR(40)  NOT NULL,
        name        NVARCHAR(80)  NOT NULL,
        description NVARCHAR(255) NULL,
        badge_class NVARCHAR(60)  NULL CONSTRAINT DF_ws_prj_roles_badge DEFAULT (N'bg-primary-subtle text-primary'),
        is_active   BIT           NOT NULL CONSTRAINT DF_ws_prj_roles_active DEFAULT (1),
        created_at  DATETIME2(0)  NULL,
        updated_at  DATETIME2(0)  NULL,
        deleted_at  DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_roles PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_project_roles_code UNIQUE (code),
        CONSTRAINT UQ_workspace_project_roles_name UNIQUE (name)
    );
END
GO

-- 2. Seed Data Awal Project Roles
DECLARE @now DATETIME2(0) = SYSDATETIME();

INSERT INTO dbo.workspace_project_roles (code, name, description, badge_class, is_active, created_at, updated_at)
SELECT r.code, r.name, r.description, r.badge_class, 1, @now, @now
FROM (VALUES
    (N'PRJ-LEAD',  N'Project Lead',        N'Penanggung jawab utama arsitektur dan eksekusi proyek.',     N'bg-primary-subtle text-primary'),
    (N'PRJ-PM',    N'Project Manager',     N'Mengelola timeline, sprint, risiko, dan koordinasi tim.',   N'bg-indigo-subtle text-indigo'),
    (N'PRJ-BE',    N'Lead Backend',        N'Merancang API, database, dan integrasi layanan backend.',   N'bg-info-subtle text-info'),
    (N'PRJ-FE',    N'Frontend Developer',  N'Mengembangkan antarmuka web interaktif dan integrasi API.', N'bg-success-subtle text-success'),
    (N'PRJ-FS',    N'Fullstack Developer', N'Mengembangkan fitur end-to-end backend dan frontend.',      N'bg-primary-subtle text-primary'),
    (N'PRJ-UIUX',  N'UI/UX Designer',      N'Merancang wireframe, prototype, dan design system.',        N'bg-warning-subtle text-warning-emphasis'),
    (N'PRJ-QA',    N'QA Engineer',         N'Menjalankan pengujian fungsional, regresi, dan kualitas.',    N'bg-danger-subtle text-danger'),
    (N'PRJ-DEVOPS',N'DevOps Engineer',     N'Mengelola CI/CD, server deployment, dan monitoring.',       N'bg-dark-subtle text-dark'),
    (N'PRJ-SA',    N'System Analyst',      N'Menyusun BRD, FSD, ERD, dan spesifikasi teknis sistem.',    N'bg-secondary-subtle text-secondary')
) AS r(code, name, description, badge_class)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_project_roles existing WHERE existing.code = r.code OR existing.name = r.name
);
GO
