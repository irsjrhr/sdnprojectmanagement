-- =============================================================================
-- ARXINO DMS / SDN Project Management
-- DDL: Master Document Type, Master CMS Templates, Pivot & Relasi workspace_documents
-- Tables:
--   1. dbo.workspace_document_type
--   2. dbo.workspace_cms_templates
--   3. dbo.workspace_documenttype_has_template
--   4. Alter dbo.workspace_documents (tambah document_type_id + backfill)
--   5. Migrasi data eksisting dari dbo.workspace_documents_template (jika ada)
-- CATATAN: File ini HANYA skrip DDL. JANGAN dijalankan langsung ke server prod!
-- =============================================================================
USE [db_sdnprojectmanagement];


GO
-- 1. Master Tabel Document Type
IF OBJECT_ID(N'dbo.workspace_document_type', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.workspace_document_type (
            id          BIGINT         IDENTITY (1, 1) NOT NULL,
            slug        NVARCHAR (50)  NOT NULL,
            name        NVARCHAR (120) NOT NULL,
            short_code  NVARCHAR (20)  NOT NULL,
            description NVARCHAR (500) NULL,
            icon        NVARCHAR (80)  NULL,
            badge_class NVARCHAR (80)  NULL,
            is_active   BIT            CONSTRAINT DF_ws_doc_type_active DEFAULT (1) NOT NULL,
            sort_order  INT            CONSTRAINT DF_ws_doc_type_sort DEFAULT (0) NOT NULL,
            created_at  DATETIME2 (0)  NULL,
            updated_at  DATETIME2 (0)  NULL,
            CONSTRAINT PK_workspace_document_type PRIMARY KEY CLUSTERED (id),
            CONSTRAINT UQ_workspace_document_type_slug UNIQUE (slug)
        );
    END


GO
-- Seed Master Document Type default
MERGE INTO dbo.workspace_document_type
 AS target
USING (VALUES (N'brd', N'Business Requirements Document (BRD)', N'BRD', N'Dokumen kebutuhan bisnis & ruang lingkup proyek.', N'fa-solid fa-file-contract', N'bg-primary bg-opacity-10 text-primary', 1, 10), (N'prd', N'Product Requirements Document (PRD)', N'PRD', N'Dokumen kebutuhan produk & acceptance criteria.', N'fa-solid fa-clipboard-list', N'bg-info bg-opacity-10 text-info', 1, 20), (N'fsd', N'Functional Specification Document (FSD)', N'FSD', N'Dokumen spesifikasi fungsional, alur & kamus data.', N'fa-solid fa-gears', N'bg-success bg-opacity-10 text-success', 1, 30), (N'erd', N'Entity Relationship Diagram (ERD)', N'ERD', N'Dokumen desain skema database & relasi entitas.', N'fa-solid fa-diagram-project', N'bg-warning bg-opacity-10 text-warning', 1, 40), (N'blueprint', N'System Blueprint & Architecture', N'BLP', N'Dokumen arsitektur teknis & integrasi sistem.', N'fa-solid fa-compass-drafting', N'bg-danger bg-opacity-10 text-danger', 1, 50), (N'overview', N'Project Overview (CMS)', N'OVW', N'Dokumen ringkasan eksekutif & overview proyek.', N'fa-solid fa-circle-info', N'bg-secondary bg-opacity-10 text-secondary', 1, 60), (N'assets', N'Project Assets & Lampiran', N'AST', N'Aset pendukung, mockup, diagram, dan lampiran file.', N'fa-solid fa-paperclip', N'bg-dark bg-opacity-10 text-dark', 1, 70), (N'other', N'Other / General Document', N'DOC', N'Dokumen umum lainnya.', N'fa-solid fa-file-lines', N'bg-secondary bg-opacity-10 text-secondary', 1, 80)) AS src(slug, name, short_code, description, icon, badge_class, is_active, sort_order) ON target.slug = src.slug
WHEN NOT MATCHED THEN INSERT (
    slug,
    name,
    short_code,
    description,
    icon,
    badge_class,
    is_active,
    sort_order,
    created_at,
    updated_at
) VALUES (src.slug, src.name, src.short_code, src.description, src.icon, src.badge_class, src.is_active, src.sort_order, SYSDATETIME(), SYSDATETIME());


GO
-- 2. Master Tabel CMS Templates (terpisah dari doc_type)
IF OBJECT_ID(N'dbo.workspace_cms_templates', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.workspace_cms_templates (
            id            BIGINT         IDENTITY (1, 1) NOT NULL,
            template_code NVARCHAR (60)  NOT NULL,
            title         NVARCHAR (200) NOT NULL,
            description   NVARCHAR (500) NULL,
            content_body  NVARCHAR (MAX) NULL,
            is_active     BIT            CONSTRAINT DF_ws_cms_tpl_active DEFAULT (1) NOT NULL,
            sort_order    INT            CONSTRAINT DF_ws_cms_tpl_sort DEFAULT (0) NOT NULL,
            created_by    BIGINT         NULL,
            updated_by    BIGINT         NULL,
            created_at    DATETIME2 (0)  NULL,
            updated_at    DATETIME2 (0)  NULL,
            CONSTRAINT PK_workspace_cms_templates PRIMARY KEY CLUSTERED (id),
            CONSTRAINT UQ_workspace_cms_templates_code UNIQUE (template_code)
        );
    END


GO
-- 3. Tabel Pivot Many-to-Many: workspace_documenttype_has_template
IF OBJECT_ID(N'dbo.workspace_documenttype_has_template', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.workspace_documenttype_has_template (
            id               BIGINT        IDENTITY (1, 1) NOT NULL,
            document_type_id BIGINT        NOT NULL,
            cms_template_id  BIGINT        NOT NULL,
            is_default       BIT           CONSTRAINT DF_ws_dt_tpl_default DEFAULT (0) NOT NULL,
            sort_order       INT           CONSTRAINT DF_ws_dt_tpl_sort DEFAULT (0) NOT NULL,
            created_at       DATETIME2 (0) NULL,
            updated_at       DATETIME2 (0) NULL,
            CONSTRAINT PK_workspace_documenttype_has_template PRIMARY KEY CLUSTERED (id),
            CONSTRAINT UQ_ws_doctype_has_template UNIQUE (document_type_id, cms_template_id),
            CONSTRAINT FK_ws_dt_tpl_doctype FOREIGN KEY (document_type_id) REFERENCES dbo.workspace_document_type (id) ON DELETE CASCADE,
            CONSTRAINT FK_ws_dt_tpl_template FOREIGN KEY (cms_template_id) REFERENCES dbo.workspace_cms_templates (id) ON DELETE CASCADE
        );
        CREATE INDEX IX_ws_dt_tpl_doctype
            ON dbo.workspace_documenttype_has_template(document_type_id, is_default, sort_order);
        CREATE INDEX IX_ws_dt_tpl_template
            ON dbo.workspace_documenttype_has_template(cms_template_id);
    END


GO
-- 4. Konversi kolom dbo.workspace_documents.doc_type menjadi BIGINT FK -> dbo.workspace_document_type(id)
IF OBJECT_ID(N'dbo.workspace_documents', N'U') IS NOT NULL
    BEGIN
        -- Jika sebelumnya sempat ada kolom document_type_id dari draft awal, bersihkan dulu
        IF OBJECT_ID(N'FK_ws_documents_document_type', N'F') IS NOT NULL
            ALTER TABLE dbo.workspace_documents DROP CONSTRAINT FK_ws_documents_document_type;
        IF EXISTS (SELECT 1
                   FROM   sys.indexes
                   WHERE  name = N'IX_ws_documents_document_type_id'
                          AND object_id = OBJECT_ID(N'dbo.workspace_documents'))
            DROP INDEX IX_ws_documents_document_type_id
                ON dbo.workspace_documents;
        IF COL_LENGTH(N'dbo.workspace_documents', N'document_type_id') IS NOT NULL
            ALTER TABLE dbo.workspace_documents DROP COLUMN document_type_id;
        -- Hanya jalankan konversi jika doc_type masih bertipe string (bukan bigint)
        IF EXISTS (SELECT 1
                   FROM   sys.columns AS c
                          INNER JOIN
                          sys.types AS t
                          ON c.user_type_id = t.user_type_id
                   WHERE  c.object_id = OBJECT_ID(N'dbo.workspace_documents')
                          AND c.name = N'doc_type'
                          AND t.name IN (N'varchar', N'nvarchar', N'char', N'nchar'))
            BEGIN
                -- Hapus default constraint atau index lama pada kolom doc_type jika ada
                DECLARE @DropSql AS NVARCHAR (MAX) = N'';
                SELECT @DropSql += N'ALTER TABLE dbo.workspace_documents DROP CONSTRAINT [' + dc.name + N'];'
                FROM   sys.default_constraints AS dc
                       INNER JOIN
                       sys.columns AS c
                       ON dc.parent_object_id = c.object_id
                          AND dc.parent_column_id = c.column_id
                WHERE  dc.parent_object_id = OBJECT_ID(N'dbo.workspace_documents')
                       AND c.name = N'doc_type';
                SELECT @DropSql += N'DROP INDEX [' + i.name + N'] ON dbo.workspace_documents;'
                FROM   sys.indexes AS i
                       INNER JOIN
                       sys.index_columns AS ic
                       ON i.object_id = ic.object_id
                          AND i.index_id = ic.index_id
                       INNER JOIN
                       sys.columns AS c
                       ON ic.object_id = c.object_id
                          AND ic.column_id = c.column_id
                WHERE  i.object_id = OBJECT_ID(N'dbo.workspace_documents')
                       AND c.name = N'doc_type'
                       AND i.is_primary_key = 0
                       AND i.is_unique_constraint = 0;
                IF @DropSql <> N''
                    EXECUTE sp_executesql @DropSql;
                -- Pastikan setiap doc_type string dipetakan ke ID master workspace_document_type (fallback ke 'other')
                DECLARE @OtherTypeId AS BIGINT = (SELECT TOP 1 id
                                                  FROM   dbo.workspace_document_type
                                                  WHERE  slug = N'other');
                UPDATE d
                SET    d.doc_type = CAST (ISNULL(dt.id, @OtherTypeId) AS NVARCHAR (50))
                FROM   dbo.workspace_documents AS d
                       LEFT OUTER JOIN
                       dbo.workspace_document_type AS dt
                       ON LOWER(LTRIM(RTRIM(d.doc_type))) = dt.slug;
                -- Ubah tipe kolom doc_type menjadi BIGINT & pasang Foreign Key
                ALTER TABLE dbo.workspace_documents ALTER COLUMN doc_type BIGINT NOT NULL;
                ALTER TABLE dbo.workspace_documents
                    ADD CONSTRAINT FK_ws_documents_doc_type FOREIGN KEY (doc_type) REFERENCES dbo.workspace_document_type (id);
                CREATE INDEX IX_ws_documents_doc_type
                    ON dbo.workspace_documents(doc_type);
            END
    END


GO
-- 5. Migrasi data eksisting dari dbo.workspace_documents_template ke workspace_cms_templates & pivot
IF OBJECT_ID(N'dbo.workspace_documents_template', N'U') IS NOT NULL
    BEGIN
        INSERT INTO dbo.workspace_cms_templates (
            template_code,
            title,
            description,
            content_body,
            is_active,
            sort_order,
            created_by,
            updated_by,
            created_at,
            updated_at
        )
        SELECT old.template_code,
               old.title,
               old.description,
               old.content_body,
               old.is_active,
               old.sort_order,
               old.created_by,
               old.updated_by,
               ISNULL(old.created_at, SYSDATETIME()),
               ISNULL(old.updated_at, SYSDATETIME())
        FROM   dbo.workspace_documents_template AS old
        WHERE  NOT EXISTS (SELECT 1
                           FROM   dbo.workspace_cms_templates AS t
                           WHERE  t.template_code = old.template_code);
        INSERT INTO dbo.workspace_documenttype_has_template (
            document_type_id,
            cms_template_id,
            is_default,
            sort_order,
            created_at,
            updated_at
        )
        SELECT dt.id,
               t.id,
               ISNULL(old.is_default, 0),
               ISNULL(old.sort_order, 0),
               SYSDATETIME(),
               SYSDATETIME()
        FROM   dbo.workspace_documents_template AS old
               INNER JOIN
               dbo.workspace_document_type AS dt
               ON LOWER(LTRIM(RTRIM(old.doc_type))) = dt.slug
               INNER JOIN
               dbo.workspace_cms_templates AS t
               ON t.template_code = old.template_code
        WHERE  NOT EXISTS (SELECT 1
                           FROM   dbo.workspace_documenttype_has_template AS piv
                           WHERE  piv.document_type_id = dt.id
                                  AND piv.cms_template_id = t.id);
    END