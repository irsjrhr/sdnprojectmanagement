-- ============================================================================
-- SQL Server (sqlsrv) DDL — Fase 2 Modul Workspace
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip DDL (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual melalui SSMS setelah direview.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- 1. dbo.workspace_projects
IF OBJECT_ID(N'dbo.workspace_projects', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_projects (
        id           BIGINT IDENTITY(1,1) NOT NULL,
        code         NVARCHAR(50)  NOT NULL,
        title        NVARCHAR(150) NOT NULL,
        domain       NVARCHAR(150) NULL,
        description  NVARCHAR(MAX) NULL,
        category     NVARCHAR(100) NULL,
        badge_class  NVARCHAR(80)  NULL,
        icon         NVARCHAR(80)  NULL,
        status       NVARCHAR(30)  NOT NULL CONSTRAINT DF_ws_projects_status DEFAULT (N'todo'),
        progress     TINYINT       NOT NULL CONSTRAINT DF_ws_projects_progress DEFAULT (0),
        priority     NVARCHAR(20)  NOT NULL CONSTRAINT DF_ws_projects_priority DEFAULT (N'Normal'),
        lead_user_id BIGINT        NULL,
        start_date   DATE          NULL,
        due_date     DATE          NULL,
        created_at   DATETIME2(0)  NULL,
        updated_at   DATETIME2(0)  NULL,
        deleted_at   DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_projects PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_projects_code UNIQUE (code),
        CONSTRAINT FK_workspace_projects_lead FOREIGN KEY (lead_user_id)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );

    CREATE NONCLUSTERED INDEX IX_workspace_projects_status ON dbo.workspace_projects (status ASC);
END
GO

-- 2. dbo.workspace_project_members
IF OBJECT_ID(N'dbo.workspace_project_members', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_members (
        id                  BIGINT IDENTITY(1,1) NOT NULL,
        project_id          BIGINT        NOT NULL,
        user_id             BIGINT        NOT NULL,
        project_role        NVARCHAR(80)  NOT NULL CONSTRAINT DF_ws_pm_role DEFAULT (N'Member'),
        availability_status NVARCHAR(30)  NOT NULL CONSTRAINT DF_ws_pm_avail DEFAULT (N'online'),
        created_at          DATETIME2(0)  NULL,
        updated_at          DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_members PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_project_members_pair UNIQUE (project_id, user_id),
        CONSTRAINT FK_workspace_pm_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE CASCADE,
        CONSTRAINT FK_workspace_pm_user FOREIGN KEY (user_id)
            REFERENCES dbo.users (id) ON DELETE CASCADE
    );
END
GO

-- 3. dbo.workspace_project_tasks
IF OBJECT_ID(N'dbo.workspace_project_tasks', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_tasks (
        id             BIGINT IDENTITY(1,1) NOT NULL,
        project_id     BIGINT        NOT NULL,
        task_code      NVARCHAR(50)  NOT NULL,
        title          NVARCHAR(200) NOT NULL,
        description    NVARCHAR(MAX) NULL,
        status         NVARCHAR(30)  NOT NULL CONSTRAINT DF_ws_tasks_status DEFAULT (N'todo'),
        priority       NVARCHAR(20)  NOT NULL CONSTRAINT DF_ws_tasks_priority DEFAULT (N'Normal'),
        assignee_id    BIGINT        NULL,
        estimate_hours DECIMAL(8,2)  NOT NULL CONSTRAINT DF_ws_tasks_est DEFAULT (0),
        due_date       DATE          NULL,
        progress       TINYINT       NOT NULL CONSTRAINT DF_ws_tasks_progress DEFAULT (0),
        sort_order     INT           NOT NULL CONSTRAINT DF_ws_tasks_sort DEFAULT (0),
        created_at     DATETIME2(0)  NULL,
        updated_at     DATETIME2(0)  NULL,
        deleted_at     DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_tasks PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_project_tasks_code UNIQUE (task_code),
        CONSTRAINT FK_workspace_project_tasks_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE CASCADE,
        CONSTRAINT FK_workspace_project_tasks_assignee FOREIGN KEY (assignee_id)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );

    CREATE NONCLUSTERED INDEX IX_workspace_project_tasks_proj_status ON dbo.workspace_project_tasks (project_id ASC, status ASC);
END
GO

-- 4. dbo.workspace_project_sla_tier
IF OBJECT_ID(N'dbo.workspace_project_sla_tier', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_sla_tier (
        id                      BIGINT IDENTITY(1,1) NOT NULL,
        project_id              BIGINT        NULL,
        priority                NVARCHAR(20)  NOT NULL,
        target_hours            INT           NOT NULL,
        at_risk_threshold_hours INT           NOT NULL CONSTRAINT DF_ws_sla_risk DEFAULT (24),
        target_compliance_pct   DECIMAL(5,2)  NOT NULL CONSTRAINT DF_ws_sla_pct DEFAULT (95.00),
        created_at              DATETIME2(0)  NULL,
        updated_at              DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_project_sla_tier PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_sla_proj_prio UNIQUE (project_id, priority),
        CONSTRAINT FK_workspace_sla_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE CASCADE
    );
END
GO

-- 5. dbo.workspace_boards
IF OBJECT_ID(N'dbo.workspace_boards', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_boards (
        id                BIGINT IDENTITY(1,1) NOT NULL,
        code              NVARCHAR(60)  NOT NULL,
        name              NVARCHAR(150) NOT NULL,
        description       NVARCHAR(255) NULL,
        bg_pattern        NVARCHAR(50)  NOT NULL CONSTRAINT DF_ws_boards_bg DEFAULT (N'bg-grid-dots'),
        sticky_notes_json NVARCHAR(MAX) NULL,
        drawings_json     NVARCHAR(MAX) NULL,
        created_by        BIGINT        NULL,
        created_at        DATETIME2(0)  NULL,
        updated_at        DATETIME2(0)  NULL,
        deleted_at        DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_boards PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_boards_code UNIQUE (code),
        CONSTRAINT FK_workspace_boards_creator FOREIGN KEY (created_by)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );
END
GO

-- 6. dbo.workspace_project_boards
IF OBJECT_ID(N'dbo.workspace_project_boards', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_project_boards (
        id         BIGINT IDENTITY(1,1) NOT NULL,
        board_id   BIGINT NOT NULL,
        project_id BIGINT NULL,
        task_id    BIGINT NULL,

        CONSTRAINT PK_workspace_project_boards PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT FK_workspace_bl_board FOREIGN KEY (board_id)
            REFERENCES dbo.workspace_boards (id) ON DELETE CASCADE,
        CONSTRAINT FK_workspace_bl_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE NO ACTION,
        CONSTRAINT FK_workspace_bl_task FOREIGN KEY (task_id)
            REFERENCES dbo.workspace_project_tasks (id) ON DELETE NO ACTION
    );
END
GO

-- 7. dbo.workspace_messages
IF OBJECT_ID(N'dbo.workspace_messages', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_messages (
        id          BIGINT IDENTITY(1,1) NOT NULL,
        sender_id   BIGINT        NOT NULL,
        receiver_id BIGINT        NOT NULL,
        project_id  BIGINT        NULL,
        task_id     BIGINT        NULL,
        body        NVARCHAR(MAX) NOT NULL,
        read_at     DATETIME2(0)  NULL,
        created_at  DATETIME2(0)  NULL,
        updated_at  DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_messages PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT FK_workspace_msg_sender FOREIGN KEY (sender_id)
            REFERENCES dbo.users (id) ON DELETE NO ACTION,
        CONSTRAINT FK_workspace_msg_receiver FOREIGN KEY (receiver_id)
            REFERENCES dbo.users (id) ON DELETE NO ACTION,
        CONSTRAINT FK_workspace_msg_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE SET NULL,
        CONSTRAINT FK_workspace_msg_task FOREIGN KEY (task_id)
            REFERENCES dbo.workspace_project_tasks (id) ON DELETE NO ACTION
    );

    CREATE NONCLUSTERED INDEX IX_workspace_messages_pair ON dbo.workspace_messages (sender_id ASC, receiver_id ASC, created_at DESC);
END
GO

-- 8. dbo.workspace_documents
IF OBJECT_ID(N'dbo.workspace_documents', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_documents (
        id             BIGINT IDENTITY(1,1) NOT NULL,
        project_id     BIGINT        NULL,
        doc_type       NVARCHAR(30)  NOT NULL,
        doc_code       NVARCHAR(60)  NOT NULL,
        title          NVARCHAR(200) NOT NULL,
        latest_version NVARCHAR(30)  NOT NULL CONSTRAINT DF_ws_docs_ver DEFAULT (N'v1.0.0'),
        status         NVARCHAR(30)  NOT NULL CONSTRAINT DF_ws_docs_status DEFAULT (N'Draft'),
        content_json   NVARCHAR(MAX) NULL,
        author_id      BIGINT        NULL,
        created_at     DATETIME2(0)  NULL,
        updated_at     DATETIME2(0)  NULL,
        deleted_at     DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_documents PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_documents_code UNIQUE (doc_code),
        CONSTRAINT FK_workspace_docs_project FOREIGN KEY (project_id)
            REFERENCES dbo.workspace_projects (id) ON DELETE SET NULL,
        CONSTRAINT FK_workspace_docs_author FOREIGN KEY (author_id)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );
END
GO

-- 9. dbo.workspace_document_versions
IF OBJECT_ID(N'dbo.workspace_document_versions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_document_versions (
        id            BIGINT IDENTITY(1,1) NOT NULL,
        document_id   BIGINT        NOT NULL,
        version       NVARCHAR(30)  NOT NULL,
        changelog     NVARCHAR(MAX) NULL,
        snapshot_json NVARCHAR(MAX) NULL,
        released_by   BIGINT        NULL,
        released_at   DATETIME2(0)  NULL,
        created_at    DATETIME2(0)  NULL,
        updated_at    DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_document_versions PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_doc_ver_pair UNIQUE (document_id, version),
        CONSTRAINT FK_workspace_dv_doc FOREIGN KEY (document_id)
            REFERENCES dbo.workspace_documents (id) ON DELETE CASCADE,
        CONSTRAINT FK_workspace_dv_user FOREIGN KEY (released_by)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );
END
GO

-- 10. dbo.workspace_settings
IF OBJECT_ID(N'dbo.workspace_settings', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_settings (
        id            BIGINT IDENTITY(1,1) NOT NULL,
        setting_group NVARCHAR(50)  NOT NULL,
        setting_key   NVARCHAR(100) NOT NULL,
        setting_value NVARCHAR(MAX) NULL,
        updated_by    BIGINT        NULL,
        created_at    DATETIME2(0)  NULL,
        updated_at    DATETIME2(0)  NULL,

        CONSTRAINT PK_workspace_settings PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_workspace_settings_key UNIQUE (setting_key),
        CONSTRAINT FK_workspace_settings_user FOREIGN KEY (updated_by)
            REFERENCES dbo.users (id) ON DELETE SET NULL
    );
END
GO
