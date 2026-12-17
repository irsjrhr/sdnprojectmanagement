-- ============================================================================
-- SQL Server (sqlsrv) DDL & Seed — Master Template Dokumen CMS
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_documents_template
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

IF OBJECT_ID(N'dbo.workspace_documents_template', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.workspace_documents_template (
        id            BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
        doc_type      NVARCHAR(50) NOT NULL,
        template_code NVARCHAR(50) NOT NULL,
        title         NVARCHAR(200) NOT NULL,
        description   NVARCHAR(500) NULL,
        content_body  NVARCHAR(MAX) NOT NULL,
        is_default    BIT NOT NULL CONSTRAINT DF_wdt_is_default DEFAULT 0,
        is_active     BIT NOT NULL CONSTRAINT DF_wdt_is_active DEFAULT 1,
        sort_order    INT NOT NULL CONSTRAINT DF_wdt_sort_order DEFAULT 0,
        created_by    BIGINT NULL,
        updated_by    BIGINT NULL,
        created_at    DATETIME2(0) NULL,
        updated_at    DATETIME2(0) NULL,
        deleted_at    DATETIME2(0) NULL
    );

    CREATE UNIQUE INDEX UQ_workspace_documents_template_code
        ON dbo.workspace_documents_template (template_code)
        WHERE deleted_at IS NULL;

    CREATE INDEX IX_workspace_documents_template_doc_type
        ON dbo.workspace_documents_template (doc_type, is_active, sort_order)
        WHERE deleted_at IS NULL;
END
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();

-- Seed Template Default untuk BRD, PRD, FSD, ERD, Blueprint
INSERT INTO dbo.workspace_documents_template (
    doc_type, template_code, title, description, content_body, is_default, is_active, sort_order, created_at, updated_at
)
SELECT t.doc_type, t.template_code, t.title, t.description, t.content_body, t.is_default, 1, t.sort_order, @now, @now
FROM (VALUES
    (
        N'brd',
        N'TPL-BRD-01',
        N'Template BRD Standar Enterprise',
        N'Template 7 bagian lengkap: Metadata, Evaluasi As-Is vs To-Be, Gap Analysis, Widget Mockup, Formula Bisnis, RACI, dan Sign-off.',
        N'<div class="brd-table-document"><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Informasi &amp; Metadata Dokumen</h4><table class="table table-bordered table-sm align-middle mb-0"><tbody><tr><th class="w-25 bg-light text-secondary">Nomor Dokumen</th><td class="w-25 font-monospace fw-bold text-primary">BRD-01</td><th class="w-25 bg-light text-secondary">Tanggal Disetujui</th><td class="w-25 font-monospace text-dark">-</td></tr><tr><th class="bg-light text-secondary">Judul Dokumen</th><td colspan="3" class="fw-bold text-dark">Judul Dokumen Business Requirement</td></tr><tr><th class="bg-light text-secondary">Referensi Change Request</th><td class="font-monospace fw-bold text-success">CR-YYYYMM-001</td><th class="bg-light text-secondary">Proyek Portofolio</th><td class="fw-semibold text-dark">Nama Proyek Terkait</td></tr><tr><th class="bg-light text-secondary">Penyusun (Author)</th><td>Nama Penyusun</td><th class="bg-light text-secondary">Sponsor Bisnis</th><td>Nama Sponsor / PMO</td></tr></tbody></table></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Ringkasan Eksekutif &amp; Evaluasi Proses Bisnis</h4><table class="table table-bordered table-sm align-middle mb-0"><thead class="table-dark"><tr><th style="width:5%" class="text-center">No</th><th style="width:20%">Dimensi Evaluasi</th><th style="width:35%">Kondisi Manual Eksisting (As-Is)</th><th style="width:40%">Solusi Sistem Baru (To-Be)</th></tr></thead><tbody><tr><td class="text-center fw-bold">1</td><td class="fw-semibold">Proses &amp; Alat Kerja</td><td>Proses manual menggunakan spreadsheet.</td><td><strong class="text-success">Portal Terpusat</strong> dengan otomasi validasi.</td></tr></tbody></table></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Gap Analysis &amp; Aturan Mutasi</h4><p>Uraikan akar masalah dan keputusan solusi bisnis.</p></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Widget &amp; Mockup Antarmuka</h4><p>Jelaskan kebutuhan tampilan dan filter antarmuka.</p></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Aturan Bisnis &amp; Formula Matematis</h4><p>Jelaskan rumus dan aturan validasi bisnis.</p></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Matriks Hak Akses &amp; Wewenang (RACI)</h4><p>Petakan peran pengguna dan hak aksesnya.</p></div><div><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">7. Lembar Pengesahan &amp; Persetujuan (Sign-off)</h4><p>Daftar penyusun, reviewer teknis, PM, dan sponsor bisnis.</p></div></div>',
        1,
        1
    ),
    (
        N'prd',
        N'TPL-PRD-01',
        N'Template PRD Standar Lengkap',
        N'Template 11 Bab PRD: Document Control, Introduction, Business Context, Architecture, Integration Communication, FR/Rules/AC, NFR, Security, dan Go-Live.',
        N'<h1>Document Control</h1><h2>Riwayat Versi</h2><table class="table table-bordered table-sm align-middle"><thead class="table-dark"><tr><th>Versi</th><th>Tanggal</th><th>Disusun oleh</th><th>Deskripsi Perubahan</th></tr></thead><tbody><tr><td>1.0</td><td>-</td><td>System Analyst / IT Solution</td><td>Draft awal PRD</td></tr></tbody></table><h2>Lembar Persetujuan</h2><table class="table table-bordered table-sm align-middle"><thead class="table-dark"><tr><th>Peran</th><th>Nama</th><th>Tanda Tangan</th><th>Tanggal</th></tr></thead><tbody><tr><td>Requestor</td><td>-</td><td></td><td></td></tr><tr><td>Business Process Owner / Sponsor</td><td>-</td><td></td><td></td></tr><tr><td>System Analyst / IT Solution</td><td>-</td><td></td><td></td></tr></tbody></table><h1>1. Introduction</h1><p>Latar belakang, tujuan, ruang lingkup, dan target objektif produk.</p><h1>2. Business Context &amp; Requirements</h1><p>Konteks bisnis dan daftar kebutuhan tingkat tinggi.</p><h1>3. Current Architecture &amp; Integration Landscape</h1><p>Baseline sistem dan integrasi saat ini.</p><h1>4. Future Architecture</h1><p>Target arsitektur komponen dan alur data.</p><h1>5. Integration Communication</h1><p>Pola komunikasi, kontrak API, retry, timeout, dan error handling.</p><h1>6. Functional Requirements</h1><table class="table table-bordered table-sm align-middle"><thead class="table-dark"><tr><th>FR ID</th><th>Architecture Component</th><th>Feature</th><th>Requirement</th></tr></thead><tbody><tr><td>FR-01-01</td><td>Core Service</td><td>Contoh Fitur</td><td>Detail requirement fungsional.</td></tr></tbody></table><h1>7. Non-Functional Requirements</h1><p>Performance, availability, scalability, observability.</p><h1>8. Security &amp; Access Management</h1><p>Authentication, authorization, dan proteksi data.</p><h1>9. Assumptions, Constraints &amp; Dependencies</h1><p>Asumsi, batasan, dan ketergantungan implementasi.</p><h1>10. Implementation &amp; Acceptance Approach</h1><p>Strategi SIT/UAT dan kesiapan Go-Live.</p><h1>11. Appendix</h1><p>Glosarium dan referensi pendukung.</p>',
        1,
        2
    ),
    (
        N'fsd',
        N'TPL-FSD-01',
        N'Template FSD Service & Pipeline',
        N'Template 6 bagian FSD: Traceability, System Architecture & Pipeline, Data Grouping, Spesifikasi UI, Kamus Data DB, dan NFR Developer.',
        N'<div class="fsd-table-document"><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Document Information &amp; Traceability</h4><table class="table table-bordered table-sm align-middle mb-0"><tbody><tr><th class="w-25 bg-light text-secondary">FSD Code</th><td class="w-25 font-monospace fw-bold text-success">FSD-01</td><th class="w-25 bg-light text-secondary">Referensi BRD</th><td class="w-25 font-monospace fw-bold text-primary">BRD-01</td></tr><tr><th class="bg-light text-secondary">Judul Dokumen</th><td colspan="3" class="fw-bold text-dark">Functional Specification Document - Nama Modul / Fitur</td></tr></tbody></table></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. System Architecture &amp; Processing Pipeline</h4><table class="table table-bordered table-sm align-middle mb-0"><thead class="table-dark"><tr><th>Komponen Pipeline</th><th>Service Layer Laravel</th><th>Sumber Data &amp; Frekuensi</th><th>Keluaran &amp; Integritas Data</th></tr></thead><tbody><tr><td><strong>Core Engine</strong></td><td><code>ExampleService</code></td><td>3-Tier Services Pipeline</td><td>Eksekusi aturan bisnis &amp; audit trail.</td></tr></tbody></table></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Spesifikasi Fungsional Data Grouping</h4><p>Uraikan pengelompokan transaksi, field mapping, dan aturan validasi.</p></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Fungsional UI &amp; Interaksi Mockup</h4><p>Jelaskan komponen antarmuka, route, dan otorisasi.</p></div><div class="mb-4"><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Skema Database &amp; Kamus Data</h4><table class="table table-bordered table-sm align-middle mb-0"><thead class="table-dark"><tr><th>Nama Kolom</th><th>Tipe Data</th><th>Atribut / Default</th><th>Deskripsi Fungsional</th></tr></thead><tbody><tr><td><code>id</code></td><td><code>BIGINT</code></td><td>Primary Key, Identity</td><td>Identifier unik record.</td></tr></tbody></table></div><div><h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Non-Functional Requirements &amp; Panduan Developer</h4><ul><li><strong>Response Time:</strong> Target waktu muat &le; 1,5 detik.</li><li><strong>Audit &amp; Observer:</strong> Setiap mutasi wajib tercatat melalui Observer dan <code>log_services</code>.</li></ul></div></div>',
        1,
        3
    ),
    (
        N'erd',
        N'TPL-ERD-01',
        N'Template ERD Skema & Kamus Tabel',
        N'Template dokumentasi Entity Relationship Diagram, relasi tabel, indeks unik, dan catatan DDL.',
        N'<h1>1. Ringkasan Skema Basis Data</h1><p>Daftar entitas utama, relasi antar tabel, dan aturan integritas referensi.</p><h2>2. Daftar Tabel &amp; Relasi</h2><table class="table table-bordered table-sm align-middle"><thead class="table-dark"><tr><th>Tabel</th><th>Primary Key</th><th>Relasi</th><th>Keterangan</th></tr></thead><tbody><tr><td><code>dbo.table_name</code></td><td><code>id</code></td><td><code>1:N ke child_table</code></td><td>Deskripsi entitas.</td></tr></tbody></table><h2>3. Catatan Migrasi / DDL</h2><blockquote>Jalankan skrip DDL secara bertahap dan verifikasi indeks sebelum rilis produksi.</blockquote>',
        1,
        4
    ),
    (
        N'blueprint',
        N'TPL-BLU-01',
        N'Template Architecture Blueprint',
        N'Template arsitektur infrastruktur, topologi jaringan, keamanan, deployment, dan runbook operasional.',
        N'<h1>1. Arsitektur &amp; Topologi Sistem</h1><p>Gambaran komponen infrastruktur, alur data, dan integrasi antar layanan.</p><h2>2. Keamanan, Skalabilitas &amp; Deployment</h2><ul><li>Topologi jaringan &amp; firewall</li><li>Strategi backup, logging, dan monitoring</li></ul><h2>3. Runbook Operasional</h2><p>Langkah verifikasi pasca-deploy dan prosedur rollback.</p>',
        1,
        5
    )
) AS t(doc_type, template_code, title, description, content_body, is_default, sort_order)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_documents_template existing WHERE existing.template_code = t.template_code
);
GO
