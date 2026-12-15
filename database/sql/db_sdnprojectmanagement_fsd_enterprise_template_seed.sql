-- ============================================================================
-- SQL Server (sqlsrv) Seed — Format Template FSD Standar Enterprise (7 Bab)
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_documents_template
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @templateCode NVARCHAR(50) = N'TPL-FSD-02';
DECLARE @contentBody NVARCHAR(MAX) = N'<div class="fsd-template-document">
    <div class="doc-header">
        <h1>Functional Specification Document (FSD)</h1>
        <p><strong>Module / System Name:</strong> [Nama Modul / Sistem]</p>
        <p><strong>FSD ID:</strong> [FSD-XXX] | <strong>BRD / PRD Ref:</strong> [BRD-XXX / PRD-XXX] | <strong>Version:</strong> [1.0]</p>
    </div>

    <h1>Document Control</h1>
    <h2>Informasi &amp; Traceability Dokumen</h2>
    <table>
        <tbody>
            <tr>
                <th>FSD Code</th>
                <td>[FSD-XXX]</td>
                <th>Tanggal Dokumen</th>
                <td>[DD Month YYYY]</td>
            </tr>
            <tr>
                <th>Judul Spesifikasi Fungsional</th>
                <td colspan="3">[Judul Lengkap Modul / Fitur yang Dispesifikasikan]</td>
            </tr>
            <tr>
                <th>Referensi BRD / PRD</th>
                <td>[BRD-XXX / PRD-XXX]</td>
                <th>Change Request</th>
                <td>[CR-YYYYMM-XXX]</td>
            </tr>
            <tr>
                <th>Target Environment</th>
                <td>[Production / Staging]</td>
                <th>Status FSD</th>
                <td>[Draft / Review / Approved for Development]</td>
            </tr>
        </tbody>
    </table>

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
                <td>[Nama System Analyst / Tech Lead]</td>
                <td>Draft awal spesifikasi fungsional</td>
            </tr>
        </tbody>
    </table>

    <h2>Lembar Persetujuan Teknis</h2>
    <table>
        <thead>
            <tr>
                <th>Peran</th>
                <th>Nama</th>
                <th>Status</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>System Analyst / Penyusun</td>
                <td>[Nama Penyusun]</td>
                <td>[Draft / Submitted]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Tech Lead / Functional Lead</td>
                <td>[Nama Tech Lead]</td>
                <td>[Pending / Approved]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>QA Lead</td>
                <td>[Nama QA Lead]</td>
                <td>[Pending / Approved]</td>
                <td>[DD/MM/YYYY]</td>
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
            </tr>
        </thead>
        <tbody>
            <tr><td>1</td><td>Functional Overview &amp; Traceability</td><td>Ringkasan tujuan fungsional dan pemetaan ke BRD/PRD.</td></tr>
            <tr><td>2</td><td>System Architecture &amp; Processing Pipeline</td><td>Arsitektur service layer, komponen pipeline, dan alur eksekusi.</td></tr>
            <tr><td>3</td><td>Functional Module Specification &amp; Business Logic</td><td>Logika fitur, state machine, validasi Observer/Service, dan error handling.</td></tr>
            <tr><td>4</td><td>UI/UX, Route &amp; Authorization Matrix</td><td>Daftar route (FE/Async/API), spesifikasi antarmuka, dan hak akses RBAC.</td></tr>
            <tr><td>5</td><td>API Contract &amp; Integration Specification</td><td>Kontrak request/response endpoint, webhook, atau background job.</td></tr>
            <tr><td>6</td><td>Database Schema &amp; Data Dictionary</td><td>Struktur tabel, relasi, indeks, dan kamus data kolom database.</td></tr>
            <tr><td>7</td><td>NFR, Testing Scenarios &amp; Deployment Notes</td><td>Target performa, audit log, skenario pengujian SIT/UAT, dan checklist rilis.</td></tr>
        </tbody>
    </table>

    <h1>1. Functional Overview &amp; Traceability</h1>
    <h2>1.1 Purpose &amp; Functional Scope</h2>
    <p>[Jelaskan tujuan fungsional dari modul/fitur ini serta bagaimana spesifikasi teknis ini menerjemahkan kebutuhan pada BRD/PRD.]</p>

    <h2>1.2 Requirement Traceability Matrix</h2>
    <table>
        <thead>
            <tr>
                <th>BRD / PRD Ref</th>
                <th>FSD Feature ID</th>
                <th>Module / Service</th>
                <th>Deskripsi Fungsional</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[BR-01 / FR-01]</td>
                <td>FSD-F01</td>
                <td>[NamaController / NamaService]</td>
                <td>[Deskripsi pemetaan kebutuhan ke implementasi fungsional]</td>
            </tr>
        </tbody>
    </table>

    <h1>2. System Architecture &amp; Processing Pipeline</h1>
    <h2>2.1 Pipeline Architecture Diagram</h2>
    <div class="diagram-placeholder">[Sisipkan Diagram Arsitektur Teknis / Sequence Diagram di sini]</div>
    <div class="ascii-diagram">[Middleware Auth] --&gt; [Controller] --&gt; [Facade] --&gt; [Business Service] --&gt; [Model + Observer] --&gt; [Database]</div>

    <h2>2.2 Layer &amp; Component Responsibilities</h2>
    <table>
        <thead>
            <tr>
                <th>Komponen / Layer</th>
                <th>Class / File Terkait</th>
                <th>Sumber Input</th>
                <th>Output &amp; Tanggung Jawab</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Controller (Orchestrator)</td>
                <td>[ExampleController.php]</td>
                <td>HTTP Request (FE / AJAX)</td>
                <td>Validasi input request, panggil Facade dalam try-catch, kembalikan View/JSON.</td>
            </tr>
            <tr>
                <td>Facade &amp; Business Service</td>
                <td>[ExampleFacade / ExampleService]</td>
                <td>Payload Array</td>
                <td>Eksekusi logika bisnis, query data, transaksi DB, dan ResponseContract.</td>
            </tr>
            <tr>
                <td>Model &amp; Observer</td>
                <td>[ExampleModel / ExampleObserver]</td>
                <td>Eloquent Lifecycle</td>
                <td>Validasi integritas CRUD, relasi aktif, dan pencatatan Audit Log.</td>
            </tr>
        </tbody>
    </table>

    <h1>3. Functional Module Specification &amp; Business Logic</h1>
    <h2>3.1 Feature Flow &amp; State Transition</h2>
    <table>
        <thead>
            <tr>
                <th>State / Status Awal</th>
                <th>Trigger / Aksi</th>
                <th>Validasi / Syarat</th>
                <th>State / Status Tujuan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Draft]</td>
                <td>[Submit / Approve]</td>
                <td>[Field wajib lengkap &amp; user memiliki permission]</td>
                <td>[Approved]</td>
            </tr>
        </tbody>
    </table>

    <h2>3.2 Validation Rules &amp; Exception Handling</h2>
    <table>
        <thead>
            <tr>
                <th>Rule ID</th>
                <th>Layer Validasi</th>
                <th>Kondisi / Aturan</th>
                <th>Respons Error / HTTP Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>VAL-01</td>
                <td>Middleware / Route</td>
                <td>User tidak memiliki permission modul/proyek</td>
                <td>403 Forbidden ([Autorisasi Aplikasi] / [Autorisasi Project])</td>
            </tr>
            <tr>
                <td>VAL-02</td>
                <td>Observer</td>
                <td>Data duplikat atau masih memiliki relasi aktif saat dihapus</td>
                <td>422 ValidationException + rollback transaksi</td>
            </tr>
        </tbody>
    </table>

    <h1>4. UI/UX, Route &amp; Authorization Matrix</h1>
    <h2>4.1 Route &amp; Endpoint Inventory</h2>
    <table>
        <thead>
            <tr>
                <th>Jenis Route</th>
                <th>Method &amp; URI</th>
                <th>Controller Method</th>
                <th>Middleware / Permission</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>FE - PAGE</td>
                <td>GET /workspace/[modul]</td>
                <td>index</td>
                <td>auth, can:workspace.[modul].view</td>
            </tr>
            <tr>
                <td>FE - ASYNC</td>
                <td>GET /workspace/[modul]/async</td>
                <td>indexAsync</td>
                <td>auth, project.can:[modul].view</td>
            </tr>
            <tr>
                <td>API - DATA</td>
                <td>POST /workspace/api-data/[modul]</td>
                <td>store</td>
                <td>auth, can:workspace.[modul].manage</td>
            </tr>
        </tbody>
    </table>

    <h2>4.2 Spesifikasi Komponen Antarmuka (UI)</h2>
    <table>
        <thead>
            <tr>
                <th>Komponen UI</th>
                <th>Perilaku &amp; Interaksi</th>
                <th>Guard Permission UI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Tabel Async (index_async)]</td>
                <td>Pencarian, sort, filter, dan paginasi AJAX via AppApi.loadHtml.</td>
                <td>[view]</td>
            </tr>
            <tr>
                <td>[Modal Create / Edit]</td>
                <td>Submit form AJAX via AppApi.bindCrud + toast feedback.</td>
                <td>[manage / create / update]</td>
            </tr>
        </tbody>
    </table>

    <h1>5. API Contract &amp; Integration Specification</h1>
    <table>
        <thead>
            <tr>
                <th>Endpoint</th>
                <th>Request Payload (JSON / Form)</th>
                <th>Response Sukses (200)</th>
                <th>Response Gagal (422 / 403 / 500)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>POST /[endpoint]</td>
                <td>{ "field": "value" }</td>
                <td>{ "success": true, "message": "...", "data": {} }</td>
                <td>{ "success": false, "message": "...", "errors": {} }</td>
            </tr>
        </tbody>
    </table>

    <h1>6. Database Schema &amp; Data Dictionary</h1>
    <h2>6.1 Tabel Utama: [dbo.nama_tabel]</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Kolom</th>
                <th>Tipe Data</th>
                <th>Atribut / Default</th>
                <th>Deskripsi Fungsional</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>id</td>
                <td>BIGINT</td>
                <td>IDENTITY(1,1), Primary Key</td>
                <td>Identifier unik record.</td>
            </tr>
            <tr>
                <td>project_id</td>
                <td>BIGINT</td>
                <td>Indexed, FK</td>
                <td>Relasi ke tabel proyek terkait.</td>
            </tr>
            <tr>
                <td>created_at / updated_at</td>
                <td>DATETIME2(0)</td>
                <td>Nullable</td>
                <td>Timestamp pembuatan dan pembaruan data.</td>
            </tr>
        </tbody>
    </table>

    <h1>7. NFR, Testing Scenarios &amp; Deployment Notes</h1>
    <h2>7.1 Non-Functional Requirements &amp; Optimization</h2>
    <ul>
        <li><strong>Response Time:</strong> Waktu muat halaman &amp; query async &le; [1,5 detik] dengan eager loading dan paginasi.</li>
        <li><strong>Audit Trail:</strong> Seluruh mutasi CRUD tercatat di <code>log_models</code> (via Observer) dan <code>log_services</code> (via Facade).</li>
    </ul>

    <h2>7.2 Skenario Pengujian (SIT / UAT)</h2>
    <table>
        <thead>
            <tr>
                <th>Test ID</th>
                <th>Skenario Uji</th>
                <th>Input / Kondisi</th>
                <th>Expected Result</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>TC-01</td>
                <td>Validasi CRUD &amp; Otorisasi</td>
                <td>User dengan role berizin vs tanpa izin</td>
                <td>Berhasil menyimpan bagi role berizin; 403 bagi user tanpa izin.</td>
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
    SET doc_type     = N'fsd',
        title        = N'Template FSD Standar Enterprise (7 Bab)',
        description  = N'Format template FSD 7 Bab (Document Control & Traceability, Pipeline Architecture, Business Logic & State Transition, UI/Route/RBAC Matrix, API Contract, Database Schema & Kamus Data, NFR & Testing).',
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
        N'fsd',
        @templateCode,
        N'Template FSD Standar Enterprise (7 Bab)',
        N'Format template FSD 7 Bab (Document Control & Traceability, Pipeline Architecture, Business Logic & State Transition, UI/Route/RBAC Matrix, API Contract, Database Schema & Kamus Data, NFR & Testing).',
        @contentBody,
        0,
        1,
        8,
        @now,
        @now
    );
END
GO
