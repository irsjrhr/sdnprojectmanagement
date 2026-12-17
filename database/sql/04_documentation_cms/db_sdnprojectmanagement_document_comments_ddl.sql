-- ============================================================================
-- DDL: Workspace Document Comments (Threaded Comments & Review Resolution)
-- Database: db_sdnprojectmanagement (SQL Server)
-- Catatan: JANGAN deploy langsung ke server prod. Review terlebih dahulu.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_document_comments', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_document_comments (
        id BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_workspace_document_comments PRIMARY KEY,
        target_type VARCHAR(20) NOT NULL, -- 'document' | 'template'
        target_id BIGINT NOT NULL,
        parent_id BIGINT NULL,
        user_id BIGINT NOT NULL,
        version_label VARCHAR(30) NULL,
        body NVARCHAR(MAX) NOT NULL,
        is_resolved BIT NOT NULL CONSTRAINT DF_workspace_doc_comments_resolved DEFAULT (0),
        resolved_by BIGINT NULL,
        resolved_at DATETIME2(0) NULL,
        created_at DATETIME2(0) NULL,
        updated_at DATETIME2(0) NULL,
        CONSTRAINT CK_workspace_doc_comments_target_type CHECK (target_type IN ('document', 'template')),
        CONSTRAINT FK_workspace_doc_comments_parent FOREIGN KEY (parent_id) REFERENCES dbo.workspace_document_comments(id),
        CONSTRAINT FK_workspace_doc_comments_user FOREIGN KEY (user_id) REFERENCES dbo.users(id),
        CONSTRAINT FK_workspace_doc_comments_resolved_by FOREIGN KEY (resolved_by) REFERENCES dbo.users(id)
    );
END;
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE name = N'IX_workspace_doc_comments_target'
      AND object_id = OBJECT_ID(N'dbo.workspace_document_comments')
)
BEGIN
    CREATE INDEX IX_workspace_doc_comments_target
        ON dbo.workspace_document_comments (target_type, target_id, created_at DESC)
        INCLUDE (parent_id, user_id, is_resolved, version_label);
END;
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE name = N'IX_workspace_doc_comments_parent'
      AND object_id = OBJECT_ID(N'dbo.workspace_document_comments')
)
BEGIN
    CREATE INDEX IX_workspace_doc_comments_parent
        ON dbo.workspace_document_comments (parent_id);
END;
GO
