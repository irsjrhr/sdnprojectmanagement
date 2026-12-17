-- ============================================================================
-- SQL Server (sqlsrv) Seed — Format Template BRD Standar Enterprise (7 Bab)
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_documents_template
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @templateCode NVARCHAR(50) = N'TPL-BRD-02';
DECLARE @contentBody NVARCHAR(MAX) = N'<div class="brd-template-document">
    <div class="doc-header">
        <h1>Business Requirements Document (BRD)</h1>
        <p><strong>Project / Initiative Name:</strong> [Nama Proyek / Inisiatif Bisnis]</p>
        <p><strong>Document ID:</strong> [BRD-XXX] | <strong>Change Request:</strong> [CR-YYYYMM-XXX] | <strong>Version:</strong> [1.0]</p>
    </div>

    <h1>Document Control</h1>
    <h2>Informasi &amp; Metadata Dokumen</h2>
    <table>
        <tbody>
            <tr>
                <th>Nomor Dokumen</th>
                <td>[BRD-XXX]</td>
                <th>Tanggal Dokumen</th>
                <td>[DD Month YYYY]</td>
            </tr>
            <tr>
                <th>Judul Inisiatif</th>
                <td colspan="3">[Judul Lengkap Kebutuhan Bisnis / Proyek]</td>
            </tr>
            <tr>
                <th>Referensi Change Request</th>
                <td>[CR-YYYYMM-XXX]</td>
                <th>Departemen / Unit Bisnis</th>
                <td>[Nama Divisi / Departemen Pemilik Proses]</td>
            </tr>
            <tr>
                <th>Penyusun (Business Analyst)</th>
                <td>[Nama Penyusun]</td>
                <th>Sponsor Bisnis (BPO)</th>
                <td>[Nama Business Process Owner / Sponsor]</td>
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
                <td>[Nama Penyusun]</td>
                <td>Draft awal BRD untuk review bisnis</td>
            </tr>
        </tbody>
    </table>

    <h2>Lembar Persetujuan (Sign-off)</h2>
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
                <td>Disusun Oleh (Business Analyst)</td>
                <td>[Nama Penyusun]</td>
                <td>[Draft / Submitted]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Ditinjau Secara Teknis (IT / ERP Lead)</td>
                <td>[Nama Reviewer Teknis]</td>
                <td>[Pending / Approved]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Disetujui Project Manager (PMO)</td>
                <td>[Nama PMO]</td>
                <td>[Pending / Approved]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Disahkan Sponsor Bisnis (BPO)</td>
                <td>[Nama Sponsor]</td>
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
            <tr><td>1</td><td>Executive Summary &amp; Business Context</td><td>Latar belakang, pain points bisnis, objektif, dan target nilai tambah (ROI/KPI).</td></tr>
            <tr><td>2</td><td>Business Scope &amp; Stakeholder Matrix</td><td>Ruang lingkup proses bisnis (In-Scope / Out-of-Scope) dan pemangku kepentingan.</td></tr>
            <tr><td>3</td><td>Current Process (As-Is) vs Future Process (To-Be)</td><td>Evaluasi proses eksisting, diagram alur bisnis, dan Gap Analysis.</td></tr>
            <tr><td>4</td><td>Business Requirements, Rules &amp; Formula</td><td>Kebutuhan bisnis terperinci, aturan validasi, formula perhitungan, dan kebutuhan laporan.</td></tr>
            <tr><td>5</td><td>User Roles, Access Matrix (RACI) &amp; Governance</td><td>Matriks kewenangan peran, hak akses operasional, dan kepatuhan audit.</td></tr>
            <tr><td>6</td><td>Assumptions, Constraints, Dependencies &amp; Risks</td><td>Asumsi bisnis, batasan proyek, ketergantungan lintas unit, dan mitigasi risiko.</td></tr>
            <tr><td>7</td><td>Business Acceptance Criteria &amp; Appendix</td><td>Kriteria keberhasilan UAT bisnis, kesiapan transisi operasional, dan glosarium.</td></tr>
        </tbody>
    </table>

    <h1>1. Executive Summary &amp; Business Context</h1>
    <h2>1.1 Background &amp; Business Drivers</h2>
    <p>[Jelaskan konteks bisnis saat ini, tantangan operasional yang dihadapi organisasi, dan alasan strategis mengapa perubahan proses/sistem ini dibutuhkan.]</p>

    <h2>1.2 Business Pain Points</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Pain Point / Permasalahan Bisnis</th>
                <th>Dampak Operasional / Finansial</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>BP-01</td>
                <td>[Contoh: Proses rekonsiliasi masih manual menggunakan banyak file terpisah]</td>
                <td>[Contoh: Memakan waktu 7-10 hari kerja dan rawan selisih input]</td>
            </tr>
        </tbody>
    </table>

    <h2>1.3 Business Objectives &amp; Expected Value</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Business Objective</th>
                <th>Target KPI / Nilai Tambah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>BO-01</td>
                <td>[Contoh: Mempercepat siklus closing bulanan dan meningkatkan akurasi data]</td>
                <td>[Contoh: Efisiensi waktu proses hingga 80% dan 0% selisih tak terlacak]</td>
            </tr>
        </tbody>
    </table>

    <h1>2. Business Scope &amp; Stakeholder Matrix</h1>
    <h2>2.1 In-Scope Business Processes</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Area / Proses Bisnis</th>
                <th>Deskripsi Ruang Lingkup</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>IN-01</td>
                <td>[Nama Proses Bisnis]</td>
                <td>[Jelaskan aktivitas bisnis, cabang/unit, atau modul yang dicakup.]</td>
            </tr>
        </tbody>
    </table>

    <h2>2.2 Out-of-Scope Boundaries</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Area di Luar Scope</th>
                <th>Alasan / Batasan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>OUT-01</td>
                <td>[Nama Area / Proses]</td>
                <td>[Jelaskan mengapa proses ini tidak termasuk dalam fase inisiatif ini.]</td>
            </tr>
        </tbody>
    </table>

    <h2>2.3 Stakeholder &amp; Impact Analysis</h2>
    <table>
        <thead>
            <tr>
                <th>Stakeholder / Unit Kerja</th>
                <th>Peran dalam Proses</th>
                <th>Dampak Perubahan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Contoh: Tim Finance &amp; Accounting]</td>
                <td>[Approver / Auditor Laporan]</td>
                <td>[Perubahan format laporan dan proses approval digital]</td>
            </tr>
        </tbody>
    </table>

    <h1>3. Current Process (As-Is) vs Future Process (To-Be)</h1>
    <h2>3.1 Matriks Evaluasi Proses Bisnis (As-Is vs To-Be)</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Dimensi Evaluasi</th>
                <th>Kondisi Eksisting (As-Is)</th>
                <th>Solusi Baru (To-Be) &amp; Nilai Tambah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>[Media &amp; Alat Kerja]</td>
                <td>[Proses manual / spreadsheet terpisah]</td>
                <td>[Portal terpusat dengan validasi otomatis]</td>
            </tr>
            <tr>
                <td>2</td>
                <td>[Durasi Siklus Proses]</td>
                <td>[Durasi eksisting]</td>
                <td>[Target durasi baru]</td>
            </tr>
        </tbody>
    </table>

    <h2>3.2 Business Process Flow</h2>
    <div class="diagram-placeholder">[Sisipkan Diagram Alur Proses Bisnis As-Is dan To-Be di sini]</div>
    <div class="ascii-diagram">[Input / Dokumen Sumber] --&gt; [Validasi Aturan Bisnis] --&gt; [Approval / Eksekusi] --&gt; [Pelaporan &amp; Audit]</div>

    <h2>3.3 Gap Analysis &amp; Keputusan Bisnis</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kategori Gap</th>
                <th>Akar Masalah (Root Cause)</th>
                <th>Keputusan &amp; Solusi Bisnis</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>[Contoh: Kesenjangan Master Data / Cut-off]</td>
                <td>[Uraikan penyebab gap terjadi]</td>
                <td>[Uraikan kebijakan atau aturan bisnis untuk menutup gap]</td>
            </tr>
        </tbody>
    </table>

    <h1>4. Business Requirements, Rules &amp; Formula</h1>
    <h2>4.1 High-Level Business Requirements</h2>
    <table>
        <thead>
            <tr>
                <th>BR ID</th>
                <th>Kategori Kebutuhan</th>
                <th>Deskripsi Kebutuhan Bisnis</th>
                <th>Prioritas</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>BR-01</td>
                <td>[Contoh: Dashboard &amp; Monitoring]</td>
                <td>[Sistem harus menyediakan ringkasan status transaksi per periode dan cabang.]</td>
                <td>Must Have</td>
            </tr>
        </tbody>
    </table>

    <h2>4.2 Aturan Bisnis &amp; Formula Perhitungan</h2>
    <table>
        <thead>
            <tr>
                <th>Rule ID</th>
                <th>Nama Aturan Bisnis</th>
                <th>Formula / Logika Bisnis</th>
                <th>Penjelasan &amp; Implementasi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>RULE-01</td>
                <td>[Nama Aturan / Perhitungan]</td>
                <td>[Contoh: Ending = Beginning + Inbound - Outbound]</td>
                <td>[Penjelasan implementasi aturan di proses bisnis]</td>
            </tr>
        </tbody>
    </table>

    <h2>4.3 Kebutuhan Laporan &amp; Output Bisnis</h2>
    <ul>
        <li><strong>Format Output:</strong> [Dashboard Web / Ekspor Excel (.xlsx) / PDF Sign-off]</li>
        <li><strong>Frekuensi Pelaporan:</strong> [Harian / Mingguan / Bulanan Cut-off]</li>
    </ul>

    <h1>5. User Roles, Access Matrix (RACI) &amp; Governance</h1>
    <table>
        <thead>
            <tr>
                <th>Peran / Jabatan</th>
                <th>Lihat Data</th>
                <th>Input / Unggah</th>
                <th>Review / Analisis</th>
                <th>Final Approval</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Staff Operasional / Cabang]</td>
                <td>Cabang Sendiri</td>
                <td>Ya</td>
                <td>-</td>
                <td>-</td>
            </tr>
            <tr>
                <td>[Supervisor / Functional Lead]</td>
                <td>Nasional</td>
                <td>-</td>
                <td>Ya (Verifikator)</td>
                <td>-</td>
            </tr>
            <tr>
                <td>[Manager / Business Owner]</td>
                <td>Nasional</td>
                <td>-</td>
                <td>Monitoring</td>
                <td>Ya (Approver)</td>
            </tr>
        </tbody>
    </table>

    <h1>6. Assumptions, Constraints, Dependencies &amp; Risks</h1>
    <h2>6.1 Assumptions, Constraints &amp; Dependencies</h2>
    <ul>
        <li><strong>Assumptions:</strong> [Tuliskan asumsi bisnis yang menjadi dasar penyusunan BRD.]</li>
        <li><strong>Constraints:</strong> [Tuliskan batasan anggaran, waktu, kebijakan perusahaan, atau regulasi.]</li>
        <li><strong>Dependencies:</strong> [Tuliskan ketergantungan terhadap sistem lain, vendor, atau kesiapan tim.]</li>
    </ul>

    <h2>6.2 Business Risk &amp; Mitigation</h2>
    <table>
        <thead>
            <tr>
                <th>Risk ID</th>
                <th>Risiko Bisnis</th>
                <th>Dampak</th>
                <th>Rencana Mitigasi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>RSK-01</td>
                <td>[Deskripsi risiko operasional atau adopsi pengguna]</td>
                <td>[High / Medium / Low]</td>
                <td>[Langkah mitigasi dan PIC]</td>
            </tr>
        </tbody>
    </table>

    <h1>7. Business Acceptance Criteria &amp; Appendix</h1>
    <h2>7.1 Business Acceptance Criteria (UAT)</h2>
    <table>
        <thead>
            <tr>
                <th>BAC ID</th>
                <th>Skenario Bisnis</th>
                <th>Kriteria Keberhasilan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>BAC-01</td>
                <td>[Skenario pengujian proses bisnis end-to-end]</td>
                <td>[Hasil sesuai aturan bisnis dan disetujui oleh Business Process Owner]</td>
            </tr>
        </tbody>
    </table>

    <h2>7.2 Glossary &amp; Reference</h2>
    <table>
        <thead>
            <tr>
                <th>Istilah / Dokumen</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[Singkatan / Istilah Bisnis]</td>
                <td>[Definisi istilah bisnis atau tautan dokumen terkait]</td>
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
    SET doc_type     = N'brd',
        title        = N'Template BRD Standar Enterprise (7 Bab)',
        description  = N'Format template BRD 7 Bab (Document Control & Sign-off, Executive Summary, Scope & Stakeholder, As-Is vs To-Be & Gap Analysis, Business Requirements & Formula, RACI, Risks, dan Business Acceptance Criteria).',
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
        N'brd',
        @templateCode,
        N'Template BRD Standar Enterprise (7 Bab)',
        N'Format template BRD 7 Bab (Document Control & Sign-off, Executive Summary, Scope & Stakeholder, As-Is vs To-Be & Gap Analysis, Business Requirements & Formula, RACI, Risks, dan Business Acceptance Criteria).',
        @contentBody,
        0,
        1,
        7,
        @now,
        @now
    );
END
GO
