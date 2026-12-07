# Business Requirements Document (BRD) — SDN Project Management

## 1. Ringkasan Eksekutif
**SDN Project Management** adalah platform terpusat berbasis web untuk mengelola portofolio proyek IT, sprint/kanban task, dokumentasi teknis (BRD, FSD, PRD, ERD, Blueprints, Tracking Version), kolaborasi tim, kepatuhan SLA, serta pemantauan infrastruktur produksi (server, traffic, database, domain/SSL) dalam satu aplikasi terpadu dengan database utama **`db_sdnprojectmanagement`**.

## 2. Latar Belakang & Masalah Bisnis
- Pengelolaan proyek, dokumentasi, dan monitoring domain/server sebelumnya tersebar di beberapa alat terpisah.
- Diperlukan visibilitas real-time terhadap progres task (`To Do`, `In Progress`, `Review`, `Completed`), keterlambatan SLA, serta kesehatan domain/server produksi yang terhubung langsung dengan proyeknya.
- Diperlukan kontrol akses terpusat (RBAC) dan integrasi autentikasi Active Directory (`@sdn.id`) maupun akun lokal.

## 3. Tujuan Bisnis (Business Objectives)
1. **Sentralisasi Manajemen Proyek**: Menyediakan Kanban Project & Kanban Task, Calendar Timeline, Whiteboard, dan Team Management dalam satu workspace.
2. **Standarisasi Dokumentasi & Versioning**: Mengelola dokumen BRD, FSD, PRD, ERD, Blueprints, dan Tracking Version secara terstruktur per proyek.
3. **Monitoring Produksi & SLA Terintegrasi**: Menghubungkan setiap proyek dengan domain, server, database, traffic, dan target SLA.
4. **Keamanan & Tata Kelola Akses**: Menerapkan autentikasi LDAP `@sdn.id` + lokal, pemulihan password berbasis OTP, dan RBAC granular (`roles` & `permissions`) pada `db_sdnprojectmanagement`.

## 4. Ruang Lingkup (Scope)
### Dalam Ruang Lingkup (In-Scope)
- **Authentication & Recovery**: Login (`@sdn.id` LDAP & lokal), Logout, Forgot Password 3 tahap (Request OTP → Verifikasi 6-Digit OTP → Reset Password).
- **Modul Workspace**: Dashboard, Kanban Project, Kanban Task, Calendar Timeline, Teams, SLA, Board, Messages, Category Status, Setting, serta sub-modul **Documentation** (BRD, FSD, PRD, ERD, Blueprints, Tracking Version).
- **Modul Monitoring**: Dashboard, Servers, Traffic, Database, Domains (dilengkapi Domain Selector per proyek).
- **Modul Master**: Dashboard, Role, Permission, Users (berbasis `db_sdnprojectmanagement`).
- **Modul Setting**: General, Account, Account Security, Kanban, Notifications, Integrations, Security.

### Di Luar Ruang Lingkup (Out-of-Scope Fase Awal)
- Aplikasi mobile native (Android/iOS).
- Billing/invoicing eksternal dan payroll HR (ditangani sistem terpisah seperti Talenta/SDN Portal).

## 5. Pemangku Kepentingan (Stakeholders)
| Peran | Tanggung Jawab Utama |
| :--- | :--- |
| **Super Admin / IT Admin** | Mengelola user, role, permission, integrasi, dan konfigurasi keamanan sistem. |
| **Project Manager / Lead** | Membuat proyek, mengatur timeline, memantau SLA, dan meninjau dokumen (BRD/FSD/PRD). |
| **Developer / Designer (Squad)** | Mengerjakan Kanban Task, memperbarui status, berkolaborasi di Board/Messages, dan memperbarui versi. |
| **DevOps / Infra Engineer** | Memantau kesehatan server, database, traffic, dan sertifikat SSL domain produksi. |

## 6. Aturan Bisnis Utama (Business Rules)
1. Seluruh data aplikasi, autentikasi, dan RBAC (`users`, `roles`, `permissions`, `module`) disimpan terpusat pada database SQL Server **`db_sdnprojectmanagement`**.
2. Akun berdomain `@sdn.id` wajib diautentikasi melalui LDAP Active Directory; reset password lokal hanya berlaku untuk akun non-`@sdn.id`.
3. Role `super admin` memiliki akses penuh ke seluruh fitur melalui `Gate::before`.
4. Setiap user maksimal memiliki 1 role (`1 User = 1 Role`), sedangkan setiap role dapat memetakan banyak permission yang dikelompokkan berdasarkan tabel master `module`.
5. Setiap operasi mutasi data dan pemulihan password wajib melewati **3-Tier Services Pipeline** (`log_services`) serta **Model Observer** (`log_models`).
6. Setiap proyek memiliki status kategori (`To Do`, `In Progress`, `Review`, `Completed`) dan dapat dipetakan ke domain produksi serta target SLA.
7. Perubahan versi rilis tercatat pada **Tracking Version** untuk auditabilitas.

## 7. Indikator Keberhasilan (Success Metrics)
- 100% proyek aktif dan task sprint dikelola di **SDN Project Management**.
- Waktu deteksi gangguan domain/SSL < 5 menit melalui modul **Monitoring**.
- 100% akses menu terkontrol oleh middleware `auth`, `role`, dan `permission`.
