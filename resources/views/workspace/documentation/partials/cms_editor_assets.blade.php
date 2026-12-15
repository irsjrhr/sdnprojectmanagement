@push('styles')
<style>
    .cms-editor-shell {
        border: 1px solid #cbd5e1;
        border-radius: 0.85rem;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .cms-template-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .cms-quill-box .tox-tinymce {
        border: 0 !important;
        border-radius: 0 !important;
        min-height: 340px !important;
    }
    .tox-tinymce-aux {
        z-index: 1080 !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="no-referrer"></script>
<script>
(function (window, $) {
    'use strict';

    // Mencegah Bootstrap 5 modal memblokir fokus input dialog TinyMCE (Link, Table, Code, dll.)
    document.addEventListener('focusin', function (e) {
        if (e.target && e.target.closest('.tox-tinymce-aux, .moxman-window, .tam-assetmanager-root') !== null) {
            e.stopImmediatePropagation();
        }
    });

    const CMS_TEMPLATES = {
        prd: `
            <h1>Document Control</h1>
            <h2>Riwayat Versi</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>Versi</th><th>Tanggal</th><th>Disusun oleh</th><th>Deskripsi Perubahan</th></tr>
                </thead>
                <tbody>
                    <tr><td>1.0</td><td>{{ now()->format('d F Y') }}</td><td>System Analyst / IT Solution</td><td>Draft awal PRD</td></tr>
                </tbody>
            </table>

            <h2>Lembar Persetujuan</h2>
            <p>Dokumen ini memerlukan persetujuan dari pihak-pihak berikut sebelum berlanjut ke tahap desain teknis dan pengembangan.</p>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>Peran</th><th>Nama</th><th>Tanda Tangan</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    <tr><td>Requestor</td><td>-</td><td></td><td></td></tr>
                    <tr><td>Business Process Owner / Sponsor</td><td>-</td><td></td><td></td></tr>
                    <tr><td>System Analyst / IT Solution</td><td>-</td><td></td><td></td></tr>
                    <tr><td>IS / IT Business Partner Manager</td><td>-</td><td></td><td></td></tr>
                    <tr><td>Head of Information System</td><td>-</td><td></td><td></td></tr>
                </tbody>
            </table>

            <h2>Document Structure Overview</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>Bab</th><th>Judul Bab</th><th>Fokus Pembahasan</th><th>Konten Utama</th></tr>
                </thead>
                <tbody>
                    <tr><td>1</td><td>Introduction</td><td>Konteks, tujuan, dan dasar penyusunan PRD.</td><td>Background, Purpose, Scope, Objectives, Document Overview</td></tr>
                    <tr><td>2</td><td>Business Context &amp; Requirements</td><td>Kebutuhan bisnis dan peran sistem dalam ekosistem.</td><td>Business Context, Objectives, Process Coverage, Business Requirements</td></tr>
                    <tr><td>3</td><td>Current Architecture &amp; Landscape</td><td>Baseline sistem dan integrasi saat ini.</td><td>Current System Landscape, Existing Integration, Challenges, Gaps</td></tr>
                    <tr><td>4</td><td>Future Architecture</td><td>Target arsitektur dan interaksi komponen.</td><td>Architecture Overview, Components, Layers, Flow, Master Data</td></tr>
                    <tr><td>5</td><td>Integration Communication</td><td>Pola komunikasi dan kontrak integrasi antar sistem.</td><td>Principles, Pattern, Channel, Contract, Retry, Error Handling, Logging</td></tr>
                    <tr><td>6</td><td>Functional Requirements</td><td>Capability, rules, exception, dan acceptance criteria.</td><td>FR ID, Processing Rules, Exception Handling, Acceptance Criteria</td></tr>
                    <tr><td>7</td><td>Non-Functional Requirements</td><td>Karakteristik operasional dan kualitas sistem.</td><td>Performance, Availability, Reliability, Scalability, Security, Auditability</td></tr>
                    <tr><td>8</td><td>Security &amp; Access Management</td><td>Model keamanan dan kontrol akses.</td><td>Authentication, Authorization, Role &amp; Permission, Data Protection</td></tr>
                    <tr><td>9</td><td>Assumptions, Constraints &amp; Dependencies</td><td>Asumsi, batasan, dan ketergantungan implementasi.</td><td>Assumptions, Constraints, Dependencies, Scope Boundary</td></tr>
                    <tr><td>10</td><td>Implementation &amp; Acceptance Approach</td><td>Pendekatan implementasi, testing, dan kesiapan go-live.</td><td>Traceability, Validation, Testing Approach, Acceptance, Go-Live</td></tr>
                    <tr><td>11</td><td>Appendix</td><td>Informasi pendukung dan referensi.</td><td>Glossary, Reference, Supporting Matrix</td></tr>
                </tbody>
            </table>

            <h1>1. Introduction</h1>
            <h2>1.1 Background</h2>
            <p>Jelaskan latar belakang bisnis, tantangan integrasi/proses yang ada saat ini, serta alasan dibutuhkannya produk/sistem ini.</p>
            <h2>1.2 Purpose &amp; Scope</h2>
            <ul>
                <li><strong>In-Scope:</strong> Fitur, modul, dan integrasi yang masuk dalam cakupan rilis ini.</li>
                <li><strong>Out-of-Scope:</strong> Hal-hal yang tidak termasuk dalam fase pengembangan saat ini.</li>
            </ul>
            <h2>1.3 Objectives</h2>
            <p>Target terukur yang ingin dicapai setelah sistem berjalan di produksi.</p>

            <h1>2. Business Context &amp; Requirements</h1>
            <p>Uraikan proses bisnis utama, pemangku kepentingan, dan daftar kebutuhan bisnis tingkat tinggi.</p>

            <h1>3. Current Architecture &amp; Integration Landscape</h1>
            <p>Dokumentasikan kondisi sistem eksisting, alur integrasi saat ini, kendala (<em>challenges</em>), dan <em>integration gaps</em>.</p>

            <h1>4. Future Architecture</h1>
            <p>Definisikan arsitektur target, komponen layanan, lapisan aplikasi (<em>layers</em>), alur data, dan pengelolaan Master Data.</p>

            <h1>5. Integration Communication</h1>
            <p>Jelaskan prinsip komunikasi, protokol/channel (REST API, Queue, SFTP, DB), kontrak data, mekanisme retry, timeout, dan error handling.</p>

            <h1>6. Functional Requirements</h1>
            <h2>6.1 Functional Requirements</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>FR ID</th><th>Architecture Component</th><th>Feature</th><th>Requirement</th></tr>
                </thead>
                <tbody>
                    <tr><td>FR-01-01</td><td>Core Service</td><td>Contoh Fitur</td><td>Sistem harus dapat memproses ... sesuai validasi bisnis.</td></tr>
                </tbody>
            </table>

            <h2>6.2 Processing Rules</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>Rule ID</th><th>Component</th><th>Processing Rule</th></tr>
                </thead>
                <tbody>
                    <tr><td>PR-01-01</td><td>Validation Engine</td><td>Setiap transaksi wajib memiliki identifier unik (idempotency).</td></tr>
                </tbody>
            </table>

            <h2>6.3 Exception Handling</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>Exception ID</th><th>Component</th><th>Exception Condition</th><th>Handling</th></tr>
                </thead>
                <tbody>
                    <tr><td>EX-01-01</td><td>Gateway</td><td>Payload tidak valid atau timeout dari sistem eksternal.</td><td>Tolak request dengan HTTP 4xx/5xx terstruktur dan catat ke log audit.</td></tr>
                </tbody>
            </table>

            <h2>6.4 Acceptance Criteria</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark">
                    <tr><th>AC ID</th><th>Component</th><th>Acceptance Criteria</th></tr>
                </thead>
                <tbody>
                    <tr><td>AC-01-01</td><td>Core Service</td><td>Authorized user dapat menjalankan fitur dengan hasil sesuai ekspektasi dan tercatat di audit log.</td></tr>
                </tbody>
            </table>

            <h1>7. Non-Functional Requirements</h1>
            <ul>
                <li><strong>Performance &amp; Scalability:</strong> Target waktu respon, throughput, dan kapasitas beban.</li>
                <li><strong>Availability &amp; Reliability:</strong> Target SLA uptime dan mekanisme failover/recovery.</li>
                <li><strong>Observability &amp; Auditability:</strong> Monitoring, logging, dan audit trail.</li>
            </ul>

            <h1>8. Security &amp; Access Management</h1>
            <ul>
                <li><strong>Authentication &amp; Authorization:</strong> Mekanisme login, RBAC (Global &amp; Project), serta proteksi endpoint.</li>
                <li><strong>Data Protection:</strong> Enkripsi kredensial/secret dan keamanan transport data.</li>
            </ul>

            <h1>9. Assumptions, Constraints &amp; Dependencies</h1>
            <p>Catat asumsi bisnis/teknis, batasan regulasi/infrastruktur, serta ketergantungan terhadap tim atau sistem eksternal.</p>

            <h1>10. Implementation &amp; Acceptance Approach</h1>
            <p>Jelaskan strategi pengujian (SIT, UAT), traceability matriks kebutuhan, dan checklist kesiapan Go-Live.</p>

            <h1>11. Appendix</h1>
            <p>Glosarium istilah, daftar referensi dokumen terkait (BRD, FSD, ERD), dan informasi pendukung lainnya.</p>
        `,
        brd: `
            <div class="brd-table-document">
                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Informasi &amp; Metadata Dokumen</h4>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="w-25 bg-light text-secondary">Nomor Dokumen</th>
                                <td class="w-25 font-monospace fw-bold text-primary">BRD-01</td>
                                <th class="w-25 bg-light text-secondary">Tanggal Disetujui</th>
                                <td class="w-25 font-monospace text-dark">{{ now()->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Judul Dokumen</th>
                                <td colspan="3" class="fw-bold text-dark">Judul Dokumen Business Requirement</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Referensi Change Request</th>
                                <td class="font-monospace fw-bold text-success">CR-YYYYMM-001</td>
                                <th class="bg-light text-secondary">Proyek Portofolio</th>
                                <td class="fw-semibold text-dark">Nama Proyek Terkait</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Penyusun (Author)</th>
                                <td>Nama Penyusun</td>
                                <th class="bg-light text-secondary">Sponsor Bisnis</th>
                                <td>Nama Sponsor / PMO</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Target Environment</th>
                                <td><span class="badge bg-dark">Production</span></td>
                                <th class="bg-light text-secondary">Status Dokumen</th>
                                <td><span class="badge bg-success">v1.0 - Draft / Approved</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Ringkasan Eksekutif &amp; Evaluasi Proses Bisnis</h4>
                    <h6 class="fw-bold text-primary mb-2">Tabel 2.1: Matriks Evaluasi Proses (As-Is vs To-Be)</h6>
                    <table class="table table-bordered table-sm align-middle mb-3">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th style="width: 20%;">Dimensi Evaluasi</th>
                                <th style="width: 35%;">Kondisi Manual Eksisting (As-Is)</th>
                                <th style="width: 40%;">Solusi Sistem Baru (To-Be) &amp; Nilai Tambah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center fw-bold">1</td>
                                <td class="fw-semibold">Proses &amp; Alat Kerja</td>
                                <td>Proses manual menggunakan spreadsheet terpisah.</td>
                                <td><strong class="text-success">Portal Terpusat</strong> dengan otomasi proses &amp; validasi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Gap Analysis &amp; Aturan Mutasi</h4>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th style="width: 25%;">Kategori Masalah</th>
                                <th style="width: 35%;">Akar Masalah (Root Cause)</th>
                                <th style="width: 35%;">Solusi &amp; Keputusan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center fw-bold">1</td>
                                <td class="fw-bold text-danger">Contoh Gap</td>
                                <td>Uraikan akar masalah yang ditemukan.</td>
                                <td>Uraikan solusi yang disepakati.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Widget &amp; Mockup Antarmuka</h4>
                    <p>Jelaskan komponen dashboard, filter toolbar, dan interaksi UI yang dibutuhkan.</p>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Aturan Bisnis &amp; Formula Perhitungan Matematis</h4>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th style="width: 25%;">Aturan Bisnis</th>
                                <th style="width: 40%;">Formula Matematis</th>
                                <th style="width: 30%;">Penjelasan &amp; Implementasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center fw-bold">1</td>
                                <td class="fw-semibold">Contoh Aturan</td>
                                <td><code>Result = A + B - C</code></td>
                                <td>Penjelasan aturan perhitungan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Matriks Hak Akses &amp; Wewenang Operasional (RACI)</h4>
                    <table class="table table-bordered table-sm align-middle text-center mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 25%;" class="text-start">Peran / Jabatan</th>
                                <th style="width: 15%;">View</th>
                                <th style="width: 15%;">Create / Import</th>
                                <th style="width: 15%;">Update</th>
                                <th style="width: 15%;">Export</th>
                                <th style="width: 15%;">Approval</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-start fw-semibold">Project Lead / Admin</td>
                                <td><span class="badge bg-success">Full</span></td>
                                <td><span class="badge bg-success">Full</span></td>
                                <td><span class="badge bg-success">Full</span></td>
                                <td><span class="badge bg-primary">Full</span></td>
                                <td><span class="badge bg-success">Approver</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div>
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">7. Lembar Pengesahan &amp; Persetujuan Dokumen (Sign-off)</h4>
                    <table class="table table-bordered table-sm align-middle text-center mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 25%;">Disusun Oleh</th>
                                <th style="width: 25%;">Ditinjau Secara Teknis</th>
                                <th style="width: 25%;">Disetujui Project Manager</th>
                                <th style="width: 25%;">Disahkan Sponsor Bisnis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="height: 75px;">
                                <td class="align-bottom pb-2"><strong>Nama Penyusun</strong><br><small class="text-muted">System Analyst</small></td>
                                <td class="align-bottom pb-2"><strong>Nama Reviewer</strong><br><small class="text-muted">Technical Lead</small></td>
                                <td class="align-bottom pb-2"><strong>Nama PM</strong><br><small class="text-muted">Project Manager</small></td>
                                <td class="align-bottom pb-2"><strong>Nama Sponsor</strong><br><small class="text-muted">Business Sponsor</small></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        `,
        fsd: `
            <div class="fsd-table-document">
                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Document Information &amp; Traceability</h4>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="w-25 bg-light text-secondary">FSD Code</th>
                                <td class="w-25 font-monospace fw-bold text-success">FSD-01</td>
                                <th class="w-25 bg-light text-secondary">Tanggal Disetujui</th>
                                <td class="w-25 font-monospace text-dark">{{ now()->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Judul Dokumen</th>
                                <td colspan="3" class="fw-bold text-dark">Functional Specification Document - Nama Modul / Fitur</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Referensi BRD</th>
                                <td class="font-monospace fw-bold text-primary">BRD-01</td>
                                <th class="bg-light text-secondary">Referensi Change Request</th>
                                <td class="font-monospace text-dark fw-bold">CR-YYYYMM-001</td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary">Status FSD</th>
                                <td><span class="badge bg-success">Approved for Developer Implementation</span></td>
                                <th class="bg-light text-secondary">Target Environment</th>
                                <td><span class="badge bg-dark">Production</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">2. System Architecture &amp; Processing Pipeline</h4>
                    <p>Jelaskan arsitektur layanan (<em>Service Layer</em>) dan alur pemrosesan data:</p>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 20%;">Komponen Pipeline</th>
                                <th style="width: 25%;">Service Layer Laravel</th>
                                <th style="width: 25%;">Sumber Data &amp; Frekuensi</th>
                                <th style="width: 30%;">Keluaran &amp; Integritas Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Ingestion / Input</strong></td>
                                <td><code>ExampleInputService</code></td>
                                <td>Request / Batch / External API</td>
                                <td>Validasi schema dan staging payload.</td>
                            </tr>
                            <tr>
                                <td><strong>Core Engine</strong></td>
                                <td><code>ExampleBusinessService</code></td>
                                <td>3-Tier Services Pipeline</td>
                                <td>Eksekusi aturan bisnis &amp; audit trail.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Spesifikasi Fungsional Data Grouping</h4>
                    <p>Uraikan pengelompokan transaksi, field mapping, dan aturan validasi:</p>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 15%;">Kode Field</th>
                                <th style="width: 25%;">Kategori Transaksi</th>
                                <th style="width: 25%;">Sumber Data</th>
                                <th style="width: 35%;">Logika Validasi &amp; Kalkulasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>field_code</code></td>
                                <td>Contoh Transaksi</td>
                                <td>Sumber Sistem / Input Form</td>
                                <td>Penjelasan aturan validasi dan rumus perhitungan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">4. Spesifikasi Fungsional UI &amp; Interaksi Mockup</h4>
                    <p>Jelaskan komponen antarmuka (widget summary, tabel matriks, modal, filter toolbar) serta interaksi pengguna.</p>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 20%;">Komponen UI</th>
                                <th style="width: 25%;">Route / Endpoint</th>
                                <th style="width: 30%;">Field Database / Payload</th>
                                <th style="width: 25%;">Perilaku UI &amp; Otorisasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Async Table / Card</strong></td>
                                <td><code>GET /module/async</code></td>
                                <td><code>id</code>, <code>title</code>, <code>status</code></td>
                                <td>Dilindungi <code>->can(...)</code> / <code>project.can:...</code></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">5. Skema Database &amp; Kamus Data</h4>
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 20%;">Nama Kolom</th>
                                <th style="width: 15%;">Tipe Data</th>
                                <th style="width: 25%;">Atribut / Default</th>
                                <th style="width: 40%;">Deskripsi Fungsional</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>id</code></td>
                                <td><code>BIGINT</code></td>
                                <td>Primary Key, Identity</td>
                                <td>Identifier unik record.</td>
                            </tr>
                            <tr>
                                <td><code>status</code></td>
                                <td><code>NVARCHAR(50)</code></td>
                                <td>Default 'Active'</td>
                                <td>Status operasional record.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div>
                    <h4 class="fw-bold text-dark border-bottom pb-2 mb-3">6. Non-Functional Requirements &amp; Panduan Developer</h4>
                    <ul>
                        <li><strong>Response Time:</strong> Target waktu muat halaman &amp; endpoint async &le; 1,5 detik.</li>
                        <li><strong>Optimasi Query:</strong> Hindari N+1 query; gunakan eager loading dan agregasi SQL yang terindeks.</li>
                        <li><strong>Audit &amp; Observer:</strong> Setiap mutasi wajib tercatat melalui Observer (<code>Auditable</code>) dan <code>log_services</code>.</li>
                    </ul>
                </div>
            </div>
        `,
        erd: `
            <h1>1. Ringkasan Skema Basis Data</h1>
            <p>Daftar entitas utama, relasi antar tabel, dan aturan integritas referensi.</p>
            <h2>2. Daftar Tabel &amp; Relasi</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-dark"><tr><th>Tabel</th><th>Primary Key</th><th>Relasi</th><th>Keterangan</th></tr></thead>
                <tbody><tr><td><code>dbo.table_name</code></td><td><code>id</code></td><td><code>1:N ke child_table</code></td><td>Deskripsi entitas.</td></tr></tbody>
            </table>
            <h2>3. Catatan Migrasi / DDL</h2>
            <blockquote>Jalankan skrip DDL secara bertahap dan verifikasi indeks sebelum rilis produksi.</blockquote>
        `,
        blueprint: `
            <h1>1. Arsitektur &amp; Topologi Sistem</h1>
            <p>Gambaran komponen infrastruktur, alur data, dan integrasi antar layanan.</p>
            <h2>2. Keamanan, Skalabilitas &amp; Deployment</h2>
            <ul><li>Topologi jaringan &amp; firewall</li><li>Strategi backup, logging, dan monitoring</li></ul>
            <h2>3. Runbook Operasional</h2>
            <p>Langkah verifikasi pasca-deploy dan prosedur rollback.</p>
        `
    };

    const pendingContents = { add: '', edit: '' };

    function getEditorIdByScope(scope) {
        return scope === 'edit' ? 'editCmsQuillEditor' : 'addCmsQuillEditor';
    }

    const activeDocType = @json(strtolower((string) ($docType ?? '')));
    const templatesEndpoint = @json(route('workspace.documentation.templates'));
    const dbTemplatesCache = {};
    const templateMeta = {
        prd: { label: 'Gunakan Template PRD', cls: 'btn-outline-primary' },
        brd: { label: 'Gunakan Template BRD', cls: 'btn-outline-primary' },
        fsd: { label: 'Gunakan Template FSD', cls: 'btn-outline-success' },
        erd: { label: 'Gunakan Template ERD', cls: 'btn-outline-warning' },
        blueprint: { label: 'Gunakan Template Blueprint', cls: 'btn-outline-danger' }
    };

    function resolveModalDocType($el) {
        if (activeDocType && templateMeta[activeDocType]) {
            return activeDocType;
        }
        const modalTitle = ($el.closest('.modal').find('.modal-title').text() || '').toLowerCase();
        for (const key of Object.keys(templateMeta)) {
            if (modalTitle.includes(key)) {
                return key;
            }
        }
        return '';
    }

    function renderTemplateButtons(detectedType, scope, $select) {
        const dbList = dbTemplatesCache[detectedType];
        const fallbackLabel = templateMeta[detectedType]?.label || ('Template ' + String(detectedType || 'CMS').toUpperCase());
        let optionsHtml = '<option value="">-- Pilih Template ' + String(detectedType || 'Dokumen').toUpperCase() + ' --</option>';

        if (Array.isArray(dbList) && dbList.length > 0) {
            dbList.forEach(function (tpl, idx) {
                const defTag = tpl.is_default ? ' (Default)' : '';
                optionsHtml += `<option value="db:${idx}">${tpl.template_code ? tpl.template_code + ' — ' : ''}${tpl.title}${defTag}</option>`;
            });
        } else if (detectedType && CMS_TEMPLATES[detectedType]) {
            optionsHtml += `<option value="builtin:${detectedType}">${fallbackLabel}</option>`;
        } else {
            Object.keys(templateMeta).forEach(function (key) {
                optionsHtml += `<option value="builtin:${key}">${templateMeta[key].label}</option>`;
            });
        }

        $select.html(optionsHtml);
    }

    function loadTemplatesForType(detectedType, scope, $select) {
        if (!detectedType || dbTemplatesCache[detectedType] !== undefined) {
            renderTemplateButtons(detectedType, scope, $select);
            return;
        }

        $.ajax({
            url: templatesEndpoint,
            type: 'GET',
            data: { doc_type: detectedType },
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                dbTemplatesCache[detectedType] = Array.isArray(res?.data) ? res.data : [];
                renderTemplateButtons(detectedType, scope, $select);
            },
            error: function () {
                dbTemplatesCache[detectedType] = [];
                renderTemplateButtons(detectedType, scope, $select);
            }
        });
    }

    function applySelectedTemplateValue(scope, detectedType, val) {
        if (!val) return;
        let tplHtml = '';
        let tplLabel = detectedType ? detectedType.toUpperCase() : 'CMS';

        if (val.startsWith('db:')) {
            const idx = Number(val.slice(3));
            const tplObj = dbTemplatesCache[detectedType]?.[idx];
            if (tplObj) {
                tplHtml = tplObj.content_body || '';
                tplLabel = tplObj.title || tplLabel;
            }
        } else if (val.startsWith('builtin:')) {
            const key = val.slice(8);
            tplHtml = CMS_TEMPLATES[key] || '';
            tplLabel = templateMeta[key]?.label || key.toUpperCase();
        }

        if (!tplHtml) return;

        const elId = getEditorIdByScope(scope);
        ensureEditorInitialized(scope);
        const ed = typeof tinymce !== 'undefined' ? tinymce.get(elId) : null;
        if (!ed) return;

        if (ed.getContent({ format: 'text' }).trim() !== '' && !confirm('Ganti isi editor saat ini dengan "' + tplLabel + '"?')) {
            return;
        }
        ed.setContent(String(tplHtml).trim());
        syncEditorToHidden(scope, elId);
    }

    function wrapEditorShell(elId, scope) {
        const $el = $('#' + elId);
        if (!$el.length || $el.closest('.cms-editor-shell').length) return;

        const detectedType = resolveModalDocType($el);
        const $box = $el.closest('.cms-quill-box');
        $box.wrap('<div class="cms-editor-shell"></div>');
        $box.before(`
            <div class="cms-template-bar">
                <span class="fs-8 fw-semibold text-muted">
                    <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Pilih Template:
                </span>
                <div class="d-flex align-items-center gap-1.5 flex-grow-1" style="max-width: 440px;">
                    <select class="form-select form-select-sm fs-8 cms-tpl-select" data-scope="${scope}" data-doc-type="${detectedType}">
                        <option value="">Memuat template...</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-primary fs-8 fw-semibold px-2.5 flex-shrink-0 btn-apply-selected-tpl" data-scope="${scope}" data-doc-type="${detectedType}">
                        Terapkan
                    </button>
                </div>
            </div>
        `);
        const $select = $box.prev('.cms-template-bar').find('.cms-tpl-select');
        loadTemplatesForType(detectedType, scope, $select);
    }

    function ensureEditorInitialized(scope) {
        const elId = getEditorIdByScope(scope);
        const el = document.getElementById(elId);
        if (!el || typeof tinymce === 'undefined') return;

        wrapEditorShell(elId, scope);

        const existing = tinymce.get(elId);
        if (existing) {
            return;
        }

        tinymce.init({
            selector: '#' + elId,
            height: 360,
            menubar: false,
            branding: false,
            promotion: false,
            plugins: 'lists link image table code fullscreen preview wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | table blockquote link image | code fullscreen',
            valid_elements: '*[*]',
            extended_valid_elements: '*[*]',
            content_css: 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
            content_style: 'body { font-family: "Plus Jakarta Sans", system-ui, sans-serif; font-size: 14px; padding: 14px; color: #1e293b; }',
            setup: function (editor) {
                editor.on('init', function () {
                    if (pendingContents[scope]) {
                        editor.setContent(pendingContents[scope]);
                    }
                });
                editor.on('change keyup', function () {
                    syncEditorToHidden(scope, elId);
                });
            }
        });
    }

    function applyModeUI(scope, mode, isEdit) {
        const $fileGroup = $('#' + scope + 'FileGroup');
        const $fileInput = $('#' + scope + 'DocFileInput');
        const $fileReq = $('#' + scope + 'FileReqStar');
        const $cmsGroup = $('#' + scope + 'CmsGroup');

        if (mode === 'cms') {
            $fileGroup.addClass('d-none');
            $fileInput.prop('required', false);
            $cmsGroup.removeClass('d-none');
            ensureEditorInitialized(scope);
        } else if (mode === 'hybrid') {
            $fileGroup.removeClass('d-none');
            $fileInput.prop('required', false);
            $fileReq.addClass('d-none');
            $cmsGroup.removeClass('d-none');
            ensureEditorInitialized(scope);
        } else {
            $fileGroup.removeClass('d-none');
            $fileInput.prop('required', !isEdit);
            if (!isEdit) $fileReq.removeClass('d-none');
            $cmsGroup.addClass('d-none');
        }
    }

    function syncEditorToHidden(scope, explicitElId) {
        const elId = explicitElId || getEditorIdByScope(scope);
        const $hidden = $('#' + scope + 'ContentBodyInput');
        if (!$hidden.length || typeof tinymce === 'undefined') return;
        const ed = tinymce.get(elId);
        if (ed) {
            const textOnly = ed.getContent({ format: 'text' }).trim();
            const html = ed.getContent();
            $hidden.val(textOnly === '' && !html.includes('<table') && !html.includes('<img') ? '' : html);
        }
    }

    $(document).ready(function () {
        wrapEditorShell('addCmsQuillEditor', 'add');
        wrapEditorShell('editCmsQuillEditor', 'edit');

        $(document).on('change', '.cms-tpl-select', function () {
            const scope = $(this).data('scope');
            const detectedType = $(this).data('doc-type') || '';
            applySelectedTemplateValue(scope, detectedType, $(this).val());
        });

        $(document).on('click', '.btn-apply-selected-tpl', function () {
            const scope = $(this).data('scope');
            const detectedType = $(this).data('doc-type') || '';
            const val = $(this).closest('.cms-template-bar').find('.cms-tpl-select').val();
            if (!val) {
                if (window.showAppToast) window.showAppToast('warning', 'Pilih template terlebih dahulu.');
                return;
            }
            applySelectedTemplateValue(scope, detectedType, val);
        });

        $(document).on('change', '.doc-content-mode-radio', function () {
            const scope = $(this).data('scope');
            const mode = $(this).val() || 'file';
            applyModeUI(scope, mode, scope === 'edit');
        });

        $('#uploadDocForm, #uploadBrdForm').on('submit', function () {
            syncEditorToHidden('add', 'addCmsQuillEditor');
        });

        $('#editDocForm, #editBrdForm').on('submit', function () {
            syncEditorToHidden('edit', 'editCmsQuillEditor');
        });

        $('#uploadDocModal').on('shown.bs.modal', function () {
            const mode = $('input[name="content_mode"][data-scope="add"]:checked').val() || 'file';
            applyModeUI('add', mode, false);
        });

        $('#editDocModal, #editBrdModal').on('shown.bs.modal', function () {
            const mode = $('input[name="content_mode"][data-scope="edit"]:checked').val() || 'file';
            applyModeUI('edit', mode, true);
        });
    });

    window.DocCmsEditor = {
        hydrateEdit: function (mode, htmlContent) {
            const normalized = ['file', 'cms', 'hybrid'].includes(mode) ? mode : 'file';
            $('input[name="content_mode"][data-scope="edit"][value="' + normalized + '"]').prop('checked', true);
            pendingContents.edit = htmlContent || '';
            applyModeUI('edit', normalized, true);
            const ed = typeof tinymce !== 'undefined' ? tinymce.get('editCmsQuillEditor') : null;
            if (ed) {
                ed.setContent(htmlContent || '');
            }
            $('#editContentBodyInput').val(htmlContent || '');
        },
        resetAdd: function () {
            $('input[name="content_mode"][data-scope="add"][value="file"]').prop('checked', true);
            pendingContents.add = '';
            applyModeUI('add', 'file', false);
            const ed = typeof tinymce !== 'undefined' ? tinymce.get('addCmsQuillEditor') : null;
            if (ed) {
                ed.setContent('');
            }
            $('#addContentBodyInput').val('');
        }
    };
})(window, jQuery);
</script>
@endpush
