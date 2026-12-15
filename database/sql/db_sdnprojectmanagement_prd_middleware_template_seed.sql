-- ============================================================================
-- SQL Server (sqlsrv) Seed — Format Template PRD 11 Bab (dari PRD_Template.html)
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_documents_template
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @templateCode NVARCHAR(50) = N'TPL-PRD-02';
DECLARE @contentBody NVARCHAR(MAX) = N'<div class="prd-template-document">
    <div class="doc-header">
        <h1>Product Requirements Document (PRD)</h1>
        <p><strong>Project / System Name:</strong> [Nama Sistem / Proyek]</p>
        <p><strong>Document Version:</strong> [0.0] | <strong>Date:</strong> [DD Month YYYY]</p>
    </div>

    <h1>Document Control</h1>
    <h2>Riwayat Versi</h2>
    <table>
        <thead>
            <tr>
                <th>Versi</th>
                <th>Tanggal</th>
                <th>Disusun oleh</th>
                <th>Deskripsi Perubahan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>0.1</td>
                <td>[DD Month YYYY]</td>
                <td>[Nama Penyusun]</td>
                <td>Draft awal PRD</td>
            </tr>
        </tbody>
    </table>

    <h2>Lembar Persetujuan</h2>
    <ul>
        <li>Dokumen ini memerlukan persetujuan dari pihak-pihak berikut sebelum berlanjut ke tahap desain teknis dan pengembangan.</li>
    </ul>
    <table>
        <thead>
            <tr>
                <th>Peran</th>
                <th>Nama</th>
                <th>Tanda Tangan</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Requestor</td>
                <td>[Nama Requestor]</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>Business Process Owner / Sponsor</td>
                <td>[Nama Sponsor]</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>System Analyst / IT Solution</td>
                <td>[Nama Analyst]</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>Project Manager / PMO</td>
                <td>[Nama PM]</td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <h2>Document Structure Overview</h2>
    <table>
        <thead>
            <tr>
                <th>Bab</th>
                <th>Judul Bab</th>
                <th>Fokus Pembahasan</th>
                <th>Konten Utama</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>1</td><td>Introduction</td><td>Konteks, tujuan, dan dasar penyusunan PRD.</td><td>Background, Problem Statement, Objectives, Capabilities, Success Criteria</td></tr>
            <tr><td>2</td><td>Business Context &amp; Requirements</td><td>Kebutuhan bisnis dan ruang lingkup produk.</td><td>Business Goals, Scope, Out of Scope, Benefits, Success Metrics</td></tr>
            <tr><td>3</td><td>Current Architecture &amp; Integration Landscape</td><td>Kondisi eksisting sistem sebagai baseline.</td><td>Current Landscape, Characteristics, Challenges, Target Direction</td></tr>
            <tr><td>4</td><td>Future Architecture</td><td>Target arsitektur dan alur sistem.</td><td>Architecture Objectives, Solution Layers, Patterns, Flow, Master Data</td></tr>
            <tr><td>5</td><td>Integration Communication</td><td>Komunikasi antar sistem dan kontrol integrasi.</td><td>Connection Mapping, Contract, Matrix, Retry, Timeout, Error Handling</td></tr>
            <tr><td>6</td><td>Functional Requirements</td><td>Kapabilitas dan perilaku fungsional sistem.</td><td>FR Matrix, Processing Rules, Exception Handling, Acceptance Criteria</td></tr>
            <tr><td>7</td><td>Non-Functional Requirements</td><td>Kualitas operasional dan performa sistem.</td><td>Performance, Availability, Scalability, Security, Observability</td></tr>
            <tr><td>8</td><td>Security &amp; Access Management</td><td>Model keamanan dan kontrol akses.</td><td>Authentication, Authorization, RBAC, Data Protection, Audit</td></tr>
            <tr><td>9</td><td>Assumptions, Constraints &amp; Dependencies</td><td>Asumsi, batasan, dan ketergantungan proyek.</td><td>Assumptions, Constraints, Dependencies, Scope Boundary</td></tr>
            <tr><td>10</td><td>Implementation &amp; Acceptance Approach</td><td>Pendekatan implementasi, pengujian, dan Go-Live.</td><td>Traceability, SIT/UAT, Operational Validation, Go-Live Readiness</td></tr>
            <tr><td>11</td><td>Appendix</td><td>Informasi pendukung dan referensi.</td><td>Glossary, Reference, Supporting Matrix</td></tr>
        </tbody>
    </table>

    <h1>1. Introduction</h1>
    <h2>1.1 Background</h2>
    <p>[Jelaskan latar belakang bisnis, konteks sistem saat ini, dan alasan mengapa produk/fitur ini perlu dibangun.]</p>

    <h2>1.2 Problem Statement</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Problem</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>PS-01</td>
                <td>[Judul Permasalahan]</td>
                <td>[Uraikan akar masalah dan dampaknya terhadap operasional bisnis.]</td>
            </tr>
        </tbody>
    </table>

    <h2>1.3 Product Objectives</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Objective</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>OBJ-01</td>
                <td>[Nama Objektif]</td>
                <td>[Target hasil yang ingin dicapai oleh sistem/produk.]</td>
            </tr>
        </tbody>
    </table>

    <h2>1.4 Core Business Capabilities</h2>
    <ul>
        <li>[Kapabilitas Utama 1]</li>
        <li>[Kapabilitas Utama 2]</li>
        <li>[Kapabilitas Utama 3]</li>
    </ul>

    <h2>1.5 Success Criteria</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Success Criteria</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>SC-01</td>
                <td>[Indikator keberhasilan implementasi sistem.]</td>
            </tr>
        </tbody>
    </table>

    <h1>2. Business Context &amp; Product Overview</h1>
    <h2>2.1 Business Goals</h2>
    <table>
        <thead>
            <tr>
                <th>Business Goal</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Sasaran Bisnis]</td>
                <td>[Penjelasan sasaran bisnis yang didukung oleh produk ini.]</td>
            </tr>
        </tbody>
    </table>

    <h2>2.2 Product Scope</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
                <th>Scope</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>SP-01</td>
                <td>[Kategori]</td>
                <td>[Nama Modul / Fitur]</td>
                <td>[Penjelasan ruang lingkup fitur yang masuk ke dalam pengembangan.]</td>
            </tr>
        </tbody>
    </table>

    <h2>2.3 Out of Scope</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
                <th>Item</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>OS-01</td>
                <td>[Kategori]</td>
                <td>[Item di Luar Scope]</td>
                <td>[Penjelasan mengapa item ini tidak termasuk dalam ruang lingkup saat ini.]</td>
            </tr>
        </tbody>
    </table>

    <h2>2.4 Product Success Metrics</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Metric</th>
                <th>Target Outcome</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>SM-01</td>
                <td>[Nama Metrik]</td>
                <td>[Target KPI / SLA yang diharapkan.]</td>
            </tr>
        </tbody>
    </table>

    <h1>3. Current Architecture &amp; Integration Landscape</h1>
    <h2>3.1 Current Overview</h2>
    <p>[Jelaskan kondisi arsitektur dan alur sistem eksisting sebelum perubahan.]</p>
    <div class="diagram-placeholder">[Sisipkan Diagram Arsitektur Eksisting (As-Is) di sini]</div>

    <h2>3.2 Current Challenges &amp; Target Direction</h2>
    <table>
        <thead>
            <tr>
                <th>Area</th>
                <th>Current State (As-Is)</th>
                <th>Future State (To-Be)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Area Evaluasi]</td>
                <td>[Kondisi saat ini]</td>
                <td>[Target kondisi yang diinginkan]</td>
            </tr>
        </tbody>
    </table>

    <h1>4. Future Architecture</h1>
    <h2>4.1 Architecture Overview &amp; Objectives</h2>
    <p>[Jelaskan prinsip dan pendekatan arsitektur target (To-Be).]</p>
    <div class="diagram-placeholder">[Sisipkan Diagram High-Level Future Architecture di sini]</div>

    <h2>4.2 Solution Architecture &amp; Layers</h2>
    <table>
        <thead>
            <tr>
                <th>Layer ID</th>
                <th>Layer</th>
                <th>Responsibility</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>LY-01</td>
                <td>[Nama Layer]</td>
                <td>[Tanggung jawab utama layer dalam sistem.]</td>
            </tr>
        </tbody>
    </table>

    <h2>4.3 Architecture Flow</h2>
    <div class="ascii-diagram">[Trigger / Source] --&gt; [Validation &amp; Business Rules] --&gt; [Processing / Storage] --&gt; [Target / Output]</div>
    <table>
        <thead>
            <tr>
                <th>Step</th>
                <th>Component</th>
                <th>Activity</th>
                <th>Output</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>[Komponen]</td>
                <td>[Aktivitas proses]</td>
                <td>[Hasil / Output]</td>
            </tr>
        </tbody>
    </table>

    <h2>4.4 Master Data &amp; Ownership</h2>
    <table>
        <thead>
            <tr>
                <th>Master Data</th>
                <th>Ownership</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Nama Master Data]</td>
                <td>[System of Record]</td>
                <td>[Keterangan pengelolaan dan sinkronisasi data.]</td>
            </tr>
        </tbody>
    </table>

    <h1>5. Integration Communication</h1>
    <h2>5.1 External System Connection Mapping</h2>
    <table>
        <thead>
            <tr>
                <th>External System</th>
                <th>System Role</th>
                <th>Primary Domain</th>
                <th>Connection Purpose</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Nama Sistem Eksternal]</td>
                <td>[Peran Sistem]</td>
                <td>[Domain Bisnis]</td>
                <td>[Tujuan pertukaran data]</td>
            </tr>
        </tbody>
    </table>

    <h2>5.2 Integration Communication Matrix</h2>
    <table>
        <thead>
            <tr>
                <th>Domain</th>
                <th>Integration</th>
                <th>Direction</th>
                <th>Pattern</th>
                <th>Channel</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Domain]</td>
                <td>[Nama Interface]</td>
                <td>[Source -&gt; Target]</td>
                <td>[Real-time / Batch / Scheduled]</td>
                <td>[REST API / SFTP / DB]</td>
            </tr>
        </tbody>
    </table>

    <h2>5.3 Retry, Timeout &amp; Error Handling Policy</h2>
    <table>
        <thead>
            <tr>
                <th>Error / Condition</th>
                <th>Retryable</th>
                <th>Handling Action</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Transient / Timeout Error]</td>
                <td>Ya</td>
                <td>[Retry sesuai policy lalu arahkan ke DLQ/Alert jika melebihi batas]</td>
            </tr>
            <tr>
                <td>[Validation / Business Rule Error]</td>
                <td>Tidak</td>
                <td>[Reject dan catat log error]</td>
            </tr>
        </tbody>
    </table>

    <h1>6. Functional Requirements</h1>
    <h2>6.1 Functional Requirements Matrix</h2>
    <table>
        <thead>
            <tr>
                <th>FR ID</th>
                <th>Module / Component</th>
                <th>Feature</th>
                <th>Requirement</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>FR-01-01</td>
                <td>[Nama Komponen]</td>
                <td>[Nama Fitur]</td>
                <td>[Deskripsi kebutuhan fungsional yang harus dipenuhi sistem.]</td>
            </tr>
        </tbody>
    </table>

    <h2>6.2 Processing Rules</h2>
    <table>
        <thead>
            <tr>
                <th>Rule ID</th>
                <th>Component</th>
                <th>Processing Rule</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>PR-01-01</td>
                <td>[Nama Komponen]</td>
                <td>[Aturan bisnis atau aturan pemrosesan yang wajib dipenuhi.]</td>
            </tr>
        </tbody>
    </table>

    <h2>6.3 Exception Handling</h2>
    <table>
        <thead>
            <tr>
                <th>Exception ID</th>
                <th>Component</th>
                <th>Exception Condition</th>
                <th>Handling</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>EH-01-01</td>
                <td>[Nama Komponen]</td>
                <td>[Kondisi pengecualian / kegagalan]</td>
                <td>[Tindakan penanganan sistem]</td>
            </tr>
        </tbody>
    </table>

    <h2>6.4 Acceptance Criteria</h2>
    <table>
        <thead>
            <tr>
                <th>AC ID</th>
                <th>Component</th>
                <th>Acceptance Criteria</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>AC-01-01</td>
                <td>[Nama Komponen]</td>
                <td>[Kriteria penerimaan yang terukur untuk dinyatakan lulus UAT.]</td>
            </tr>
        </tbody>
    </table>

    <h1>7. Non-Functional Requirements</h1>
    <table>
        <thead>
            <tr>
                <th>NFR ID</th>
                <th>Category</th>
                <th>Requirement &amp; Target</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>NFR-01</td>
                <td>Performance</td>
                <td>[Contoh: Response time rata-rata &le; 2 detik untuk transaksi normal.]</td>
            </tr>
            <tr>
                <td>NFR-02</td>
                <td>Availability &amp; Reliability</td>
                <td>[Contoh: Uptime target 99.9% dengan mekanisme recovery.]</td>
            </tr>
            <tr>
                <td>NFR-03</td>
                <td>Observability &amp; Auditability</td>
                <td>[Seluruh transaksi dan perubahan data tercatat dalam log &amp; audit trail.]</td>
            </tr>
        </tbody>
    </table>

    <h1>8. Security &amp; Access Management</h1>
    <table>
        <thead>
            <tr>
                <th>Aspect</th>
                <th>Requirement</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Authentication &amp; Authorization</td>
                <td>[Mekanisme autentikasi dan kontrol akses berbasis Role &amp; Permission (RBAC).]</td>
            </tr>
            <tr>
                <td>Data Protection &amp; Audit</td>
                <td>[Enkripsi transport/credential, masking data sensitif di log, dan pencatatan audit trail.]</td>
            </tr>
        </tbody>
    </table>

    <h1>9. Assumptions, Constraints &amp; Dependencies</h1>
    <ul>
        <li><strong>Assumptions:</strong> [Tuliskan asumsi dasar yang digunakan dalam penyusunan PRD.]</li>
        <li><strong>Constraints:</strong> [Tuliskan batasan teknis, jadwal, atau regulasi yang berlaku.]</li>
        <li><strong>Dependencies:</strong> [Tuliskan ketergantungan terhadap tim/sistem/vendor lain.]</li>
    </ul>

    <h1>10. Implementation &amp; Acceptance Approach</h1>
    <table>
        <thead>
            <tr>
                <th>Phase</th>
                <th>Activity</th>
                <th>Exit Criteria</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>SIT</td>
                <td>System Integration Testing antar modul dan interface</td>
                <td>Seluruh test case integrasi lulus tanpa blocker.</td>
            </tr>
            <tr>
                <td>UAT</td>
                <td>User Acceptance Testing bersama Business Owner</td>
                <td>Sign-off Berita Acara UAT oleh requestor &amp; sponsor.</td>
            </tr>
            <tr>
                <td>Go-Live Readiness</td>
                <td>Verifikasi deployment, monitoring, dan runbook operasional</td>
                <td>Persetujuan rilis produksi.</td>
            </tr>
        </tbody>
    </table>

    <h1>11. Appendix</h1>
    <table>
        <thead>
            <tr>
                <th>Term / Reference</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Istilah / Dokumen Terkait]</td>
                <td>[Definisi singkat atau tautan referensi BRD / FSD / ERD.]</td>
            </tr>
        </tbody>
    </table>
</div>';

IF EXISTS (
    SELECT 1
    FROM dbo.workspace_documents_template
    WHERE template_code = @templateCode
      AND deleted_at IS NULL
)
BEGIN
    UPDATE dbo.workspace_documents_template
    SET doc_type     = N'prd',
        title        = N'Template PRD Standar Enterprise (11 Bab)',
        description  = N'Format template PRD 11 Bab (Document Control, Introduction, Business Context, Architecture, Integration Communication, FR/Rules/AC, NFR, Security, Assumptions, Acceptance, Appendix) dengan placeholder siap pakai.',
        content_body = @contentBody,
        is_active    = 1,
        updated_at   = @now
    WHERE template_code = @templateCode
      AND deleted_at IS NULL;
END
ELSE
BEGIN
    INSERT INTO dbo.workspace_documents_template (
        doc_type,
        template_code,
        title,
        description,
        content_body,
        is_default,
        is_active,
        sort_order,
        created_at,
        updated_at
    )
    VALUES (
        N'prd',
        @templateCode,
        N'Template PRD Standar Enterprise (11 Bab)',
        N'Format template PRD 11 Bab (Document Control, Introduction, Business Context, Architecture, Integration Communication, FR/Rules/AC, NFR, Security, Assumptions, Acceptance, Appendix) dengan placeholder siap pakai.',
        @contentBody,
        0,
        1,
        6,
        @now,
        @now
    );
END
GO
