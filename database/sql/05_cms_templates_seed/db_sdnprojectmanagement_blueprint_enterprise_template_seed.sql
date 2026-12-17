-- ============================================================================
-- SQL Server (sqlsrv) Seed — Format Template Architecture & System Blueprint (7 Bab)
-- Database: db_sdnprojectmanagement
-- Tabel   : dbo.workspace_documents_template
-- CATATAN : Hanya file skrip SQL (TIDAK dieksekusi otomatis ke server prod).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @templateCode NVARCHAR(50) = N'TPL-BLU-02';
DECLARE @contentBody NVARCHAR(MAX) = N'<div class="blueprint-template-document">
    <div class="doc-header">
        <h1>Architecture &amp; System Blueprint</h1>
        <p><strong>System / Platform Name:</strong> [Nama Sistem / Infrastruktur]</p>
        <p><strong>Blueprint ID:</strong> [BLU-XXX] | <strong>FSD / PRD Ref:</strong> [FSD-XXX / PRD-XXX] | <strong>Version:</strong> [1.0]</p>
    </div>

    <h1>Document Control</h1>
    <h2>Informasi &amp; Metadata Blueprint</h2>
    <table>
        <tbody>
            <tr>
                <th>Blueprint Code</th>
                <td>[BLU-XXX]</td>
                <th>Tanggal Dokumen</th>
                <td>[DD Month YYYY]</td>
            </tr>
            <tr>
                <th>Judul Blueprint</th>
                <td colspan="3">[Judul Lengkap Arsitektur Infrastruktur / Topologi Sistem]</td>
            </tr>
            <tr>
                <th>Referensi FSD / PRD</th>
                <td>[FSD-XXX / PRD-XXX]</td>
                <th>Target Environment</th>
                <td>[On-Premise / Cloud / Hybrid Production]</td>
            </tr>
            <tr>
                <th>Solution Architect / Infra Lead</th>
                <td>[Nama Architect / Infra Lead]</td>
                <th>Status Blueprint</th>
                <td>[Draft / Architecture Review / Approved]</td>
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
                <td>[Nama Architect / DevOps]</td>
                <td>Draft awal arsitektur &amp; topologi sistem</td>
            </tr>
        </tbody>
    </table>

    <h2>Lembar Persetujuan Arsitektur</h2>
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
                <td>Solution / System Architect</td>
                <td>[Nama Architect]</td>
                <td>[Draft / Submitted]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Infrastructure &amp; Security Lead</td>
                <td>[Nama Infra / Security Lead]</td>
                <td>[Pending / Approved]</td>
                <td>[DD/MM/YYYY]</td>
            </tr>
            <tr>
                <td>Head of IT / PMO</td>
                <td>[Nama Head of IT / PMO]</td>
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
            <tr><td>1</td><td>Architecture Overview &amp; Principles</td><td>Tujuan arsitektur, prinsip desain, dan quality attributes sistem.</td></tr>
            <tr><td>2</td><td>System &amp; Infrastructure Topology</td><td>Diagram topologi jaringan/server dan inventaris environment.</td></tr>
            <tr><td>3</td><td>Application, Data &amp; Integration Architecture</td><td>Komponen layanan, arsitektur database/storage, dan port integrasi.</td></tr>
            <tr><td>4</td><td>Security, Network &amp; Access Controls</td><td>Firewall/DMZ, enkripsi TLS, manajemen secret, dan kontrol akses IAM.</td></tr>
            <tr><td>5</td><td>CI/CD Pipeline &amp; Deployment Strategy</td><td>Alur build &amp; release, strategi deployment, dan mekanisme rollback.</td></tr>
            <tr><td>6</td><td>High Availability, Backup &amp; Disaster Recovery</td><td>Kebijakan backup, target RPO/RTO, dan prosedur failover/DR.</td></tr>
            <tr><td>7</td><td>Observability, Runbook Operasional &amp; Appendix</td><td>Monitoring, logging, alerting, runbook operasional, dan referensi.</td></tr>
        </tbody>
    </table>

    <h1>1. Architecture Overview &amp; Principles</h1>
    <h2>1.1 Architectural Purpose &amp; Context</h2>
    <p>[Jelaskan konteks arsitektur sistem, batasan infrastruktur, serta masalah skalabilitas, keandalan, atau keamanan yang diselesaikan oleh blueprint ini.]</p>

    <h2>1.2 Architectural Design Principles</h2>
    <table>
        <thead>
            <tr>
                <th>Principle ID</th>
                <th>Design Principle</th>
                <th>Implementasi di Sistem</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>AP-01</td>
                <td>High Availability &amp; Resilience</td>
                <td>[Redundansi komponen kritikal dan auto-recovery jika terjadi gangguan node.]</td>
            </tr>
            <tr>
                <td>AP-02</td>
                <td>Security by Design</td>
                <td>[Segmentasi jaringan, TLS end-to-end, least privilege, dan secret vault.]</td>
            </tr>
            <tr>
                <td>AP-03</td>
                <td>Observability</td>
                <td>[Centralized logging, health check endpoint, dan metrik real-time.]</td>
            </tr>
        </tbody>
    </table>

    <h1>2. System &amp; Infrastructure Topology</h1>
    <h2>2.1 Network &amp; Deployment Topology Diagram</h2>
    <div class="diagram-placeholder">[Sisipkan Diagram Topologi Jaringan, Load Balancer, App Server &amp; Database di sini]</div>
    <div class="ascii-diagram">[Client / Browser] --&gt; [WAF / Reverse Proxy (443)] --&gt; [App Cluster (PHP/Laravel)] --&gt; [SQL Server / Cache / Storage]</div>

    <h2>2.2 Environment &amp; Server Inventory</h2>
    <table>
        <thead>
            <tr>
                <th>Environment</th>
                <th>Node / Hostname</th>
                <th>Role / Service</th>
                <th>Spec (vCPU / RAM / Disk)</th>
                <th>IP / Subnet</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Production</td>
                <td>[app-prod-01]</td>
                <td>[Web / Application Server]</td>
                <td>[4 vCPU / 16 GB RAM / 100 GB SSD]</td>
                <td>[10.x.x.x]</td>
            </tr>
            <tr>
                <td>Production</td>
                <td>[db-prod-01]</td>
                <td>[SQL Server Primary]</td>
                <td>[8 vCPU / 32 GB RAM / 500 GB NVMe]</td>
                <td>[10.x.x.x]</td>
            </tr>
        </tbody>
    </table>

    <h1>3. Application, Data &amp; Integration Architecture</h1>
    <h2>3.1 Application &amp; Data Tier Components</h2>
    <table>
        <thead>
            <tr>
                <th>Layer</th>
                <th>Teknologi / Komponen</th>
                <th>Fungsi &amp; Konfigurasi Kunci</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Presentation / Web</td>
                <td>[Nginx / IIS / Apache + PHP 8.3]</td>
                <td>[Terminasi HTTPS, gzip compression, static asset caching.]</td>
            </tr>
            <tr>
                <td>Application / Queue</td>
                <td>[Laravel + Queue Worker / Scheduler]</td>
                <td>[3-Tier Services Pipeline, background job worker, cron task.]</td>
            </tr>
            <tr>
                <td>Database &amp; Storage</td>
                <td>[SQL Server + Local/NAS Storage]</td>
                <td>[Primary transactional DB dan penyimpanan dokumen/lampiran.]</td>
            </tr>
        </tbody>
    </table>

    <h2>3.2 Network Port &amp; Integration Matrix</h2>
    <table>
        <thead>
            <tr>
                <th>Source</th>
                <th>Destination</th>
                <th>Protocol / Port</th>
                <th>Purpose</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>[User / Corporate LAN]</td>
                <td>[Reverse Proxy / Web]</td>
                <td>HTTPS / 443</td>
                <td>Akses aplikasi web terenkripsi</td>
            </tr>
            <tr>
                <td>[App Server]</td>
                <td>[SQL Server]</td>
                <td>TCP / 1433</td>
                <td>Koneksi database terenkripsi</td>
            </tr>
        </tbody>
    </table>

    <h1>4. Security, Network &amp; Access Controls</h1>
    <table>
        <thead>
            <tr>
                <th>Security Domain</th>
                <th>Kontrol &amp; Kebijakan</th>
                <th>Implementasi Teknis</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Transport &amp; Perimeter</td>
                <td>Enkripsi in-transit &amp; firewall rule</td>
                <td>[TLS 1.2/1.3, pembatasan port hanya yang dibutuhkan, WAF/IP whitelist.]</td>
            </tr>
            <tr>
                <td>Credential &amp; Secret</td>
                <td>Zero hardcoded secret</td>
                <td>[Kredensial disimpan di .env server / Secret Manager dengan rotasi berkala.]</td>
            </tr>
            <tr>
                <td>Access &amp; Audit</td>
                <td>Least privilege &amp; audit trail</td>
                <td>[Akses server via VPN/Bastion; aktivitas aplikasi tercatat di log_models &amp; log_services.]</td>
            </tr>
        </tbody>
    </table>

    <h1>5. CI/CD Pipeline &amp; Deployment Strategy</h1>
    <h2>5.1 Release &amp; Deployment Flow</h2>
    <div class="ascii-diagram">[Git Push / Merge] --&gt; [Automated Test &amp; Lint] --&gt; [Build Artifact] --&gt; [Deploy Staging] --&gt; [Approval] --&gt; [Deploy Prod]</div>

    <h2>5.2 Deployment &amp; Rollback Plan</h2>
    <table>
        <thead>
            <tr>
                <th>Tahap</th>
                <th>Aktivitas</th>
                <th>Kriteria Rollback</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pre-Deploy</td>
                <td>Backup DB, validasi skrip SQL DDL/Seed, dan maintenance check</td>
                <td>Jika validasi skema DB gagal, batalkan rilis sebelum switch traffic.</td>
            </tr>
            <tr>
                <td>Post-Deploy</td>
                <td>Verifikasi healthcheck, log error, dan smoke test fitur kritikal</td>
                <td>Rollback ke tag/release sebelumnya jika error rate 5xx meningkat.</td>
            </tr>
        </tbody>
    </table>

    <h1>6. High Availability, Backup &amp; Disaster Recovery</h1>
    <table>
        <thead>
            <tr>
                <th>Komponen</th>
                <th>Strategi Backup / HA</th>
                <th>Retensi</th>
                <th>Target RPO / RTO</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Database Utama</td>
                <td>[Full backup harian + Differential/Transaction log tiap X jam]</td>
                <td>[30 hari / 90 hari]</td>
                <td>[RPO: 1 jam | RTO: 2 jam]</td>
            </tr>
            <tr>
                <td>File Storage Dokumen</td>
                <td>[Snapshot harian / replikasi ke backup storage]</td>
                <td>[30 hari]</td>
                <td>[RPO: 24 jam | RTO: 4 jam]</td>
            </tr>
        </tbody>
    </table>

    <h1>7. Observability, Runbook Operasional &amp; Appendix</h1>
    <h2>7.1 Monitoring &amp; Alerting Thresholds</h2>
    <table>
        <thead>
            <tr>
                <th>Metrik</th>
                <th>Threshold Warning / Critical</th>
                <th>Channel Notifikasi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>CPU / Memory Server</td>
                <td>Warning &ge; 75% | Critical &ge; 90% (5 menit)</td>
                <td>[Email / Slack / Monitoring Dashboard]</td>
            </tr>
            <tr>
                <td>HTTP 5xx Error / DB Latency</td>
                <td>5xx &gt; 1% atau Query &gt; 2 detik</td>
                <td>[Alert Tim On-Call]</td>
            </tr>
        </tbody>
    </table>

    <h2>7.2 Operational Runbook Checklist</h2>
    <ul>
        <li><strong>Health Check:</strong> Verifikasi status web service, koneksi database, dan queue worker berjalan normal.</li>
        <li><strong>Log Inspection:</strong> Periksa <code>storage/logs/laravel.log</code> serta metrik error server saat terjadi insiden.</li>
        <li><strong>Referensi Terkait:</strong> [Tautkan dokumen BRD / FSD / ERD terkait.]</li>
    </ul>
</div>';

IF EXISTS (
    SELECT 1
    FROM dbo.workspace_documents_template
    WHERE template_code = @templateCode
      AND deleted_at IS NULL
)
BEGIN
    UPDATE dbo.workspace_documents_template
    SET doc_type     = N'blueprint',
        title        = N'Template Architecture & System Blueprint (7 Bab)',
        description  = N'Format template Architecture Blueprint 7 Bab (Document Control, Architecture Overview & Principles, Infrastructure Topology, Application/Data/Integration, Security Controls, CI/CD & Deployment, HA/DR, Observability & Runbook).',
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
        N'blueprint',
        @templateCode,
        N'Template Architecture & System Blueprint (7 Bab)',
        N'Format template Architecture Blueprint 7 Bab (Document Control, Architecture Overview & Principles, Infrastructure Topology, Application/Data/Integration, Security Controls, CI/CD & Deployment, HA/DR, Observability & Runbook).',
        @contentBody,
        0,
        1,
        9,
        @now,
        @now
    );
END
GO
