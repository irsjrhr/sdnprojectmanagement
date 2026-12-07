# Functional Specification Document (FSD) — SDN Project Management

## 1. Arsitektur Fungsional & Database
- **Framework**: Laravel 12 (`PHP ^8.2`), arsitektur modular 1 controller per menu (`app/Http/Controllers/{Module}/{Menu}Controller.php`) dan 1 folder view per menu (`resources/views/{module}/{menu}/index.blade.php`).
- **Database Utama**: `db_sdnprojectmanagement` (`config/database.php` -> `'default' => env('DB_CONNECTION', 'db_sdnprojectmanagement')`).

## 2. Spesifikasi Modul Autentikasi & Pemulihan Akun
| Fitur | Route | Deskripsi Fungsional |
| :--- | :--- | :--- |
| **Login** | `GET/POST /login` | Form `id_user` + `password` + `remember`. Jika `@sdn.id` -> `LdapAuthService`, selain itu -> `Auth::attempt` ke `db_sdnprojectmanagement.users`. Rate limit 5x / 60 detik. |
| **Logout** | `POST /logout` | Menghapus sesi aktif, regenerasi CSRF token, redirect ke `/login`. |
| **Forgot Password** | `GET/POST /forgot-password` | Validasi email/username di `db_sdnprojectmanagement.users` (tolak `@sdn.id`), buat OTP 6-digit di `Cache` (10 menit), kirim email (fallback log). |
| **OTP Verification** | `GET/POST /forgot-password/otp` & `resend` | Input 6 kotak OTP, rate limit 5x salah, kirim ulang OTP (cooldown 90 detik). |
| **Reset Password** | `GET/POST /reset-password` | Validasi sesi terverifikasi, simpan hash password baru (`min:8`, `confirmed`) ke `db_sdnprojectmanagement.users`. |

## 3. Spesifikasi Modul Workspace (`/workspace/*`)
| Menu | Controller | Spesifikasi Fungsional |
| :--- | :--- | :--- |
| **Dashboard** | `Workspace\DashboardController` | Ringkasan KPI proyek, distribusi status task, aktivitas terbaru, dan jadwal sprint aktif. |
| **Kanban Project** | `Workspace\KanbanProjectController` | Papan Kanban level proyek (kolom status, progres, PIC, prioritas, drag-and-drop / filter). |
| **Kanban Task** | `Workspace\KanbanTaskController` | Papan Kanban level task per proyek (`?project=...`), filter kategori/assignee, detail task & checklist. |
| **Calendar Timeline** | `Workspace\CalendarTimelineController` | Tampilan kalender & Gantt/timeline milestone proyek dan tenggat task (`workspace.timeline` redirect ke sini). |
| **Teams** | `Workspace\TeamsController` | Direktori anggota squad, peran (UI/UX, Frontend, Backend, PM), beban kerja, dan status online. |
| **SLA** | `Workspace\SlaController` | Pemantauan target Service Level Agreement (response time, resolution time, breach alert) per proyek. |
| **Board** | `Workspace\BoardController` | Papan kolaborasi visual / catatan ide & diagram tim. |
| **Messages** | `Workspace\MessagesController` | Pesan & diskusi tim antar anggota/channel (`?user=...`) dengan embedding konteks task. |
| **Category Status** | `Workspace\CategoryStatusController` | Daftar task terfilter berdasarkan status (`all`, `todo`, `progress`, `review`, `complete`). |
| **Setting** | `Workspace\SettingController` | Pengaturan spesifik ruang kerja (default view, kolom board, aturan sprint). |

### Sub-Modul Documentation (`/workspace/documentation/*`)
| Menu | Controller | Spesifikasi Fungsional |
| :--- | :--- | :--- |
| **BRD** | `Documentation\BrdController` | Pengelolaan & pratinjau Business Requirements Document per proyek. |
| **FSD** | `Documentation\FsdController` | Pengelolaan & pratinjau Functional Specification Document per proyek. |
| **PRD** | `Documentation\PrdController` | Pengelolaan & pratinjau Product Requirements Document per proyek. |
| **ERD** | `Documentation\ErdController` | Penyimpanan & visualisasi Entity Relationship Diagram proyek. |
| **Blueprints** | `Documentation\BlueprintsController` | Arsitektur sistem, topologi, dan blueprint teknis proyek. |
| **Tracking Version** | `Documentation\TrackingVersionController` | Riwayat versi rilis (SemVer, changelog, tanggal rilis, PIC, status deploy). |

## 4. Spesifikasi Modul Monitoring (`/monitoring/*`)
Seluruh halaman monitoring dilengkapi komponen `monitoring.partials.domain-selector` untuk memilih domain/proyek yang dipantau:
- **Dashboard** (`Monitoring\DashboardController`): Ringkasan uptime, latency rata-rata, status node, dan alert aktif.
- **Servers** (`Monitoring\ServersController`): Utilisasi CPU, RAM, disk, dan status service per server node.
- **Traffic** (`Monitoring\TrafficController`): Grafik request per detik, bandwidth, dan distribusi status HTTP (2xx/4xx/5xx).
- **Database** (`Monitoring\DatabaseController`): Kesehatan koneksi SQL Server, query latency, ukuran DB, dan active sessions.
- **Domains** (`Monitoring\DomainsController`): Pemeriksaan FQDN, HTTP status, latency ping, dan masa berlaku sertifikat SSL/TLS.

## 5. Spesifikasi Modul Master (`/master/*`)
- **Dashboard** (`Master\DashboardController`): Statistik jumlah user, role, permission, dan log aktivitas akses.
- **Role** (`Master\RoleController`): CRUD Role pada `db_sdnprojectmanagement.roles` serta pemetaan permission ke role.
- **Permission** (`Master\PermissionController`): CRUD Permission pada `db_sdnprojectmanagement.permissions` per modul/menu.
- **Users** (`Master\UsersController`): Manajemen user pada `db_sdnprojectmanagement.users`, assignment role, dan status akun.

## 6. Spesifikasi Modul Setting (`/setting/*`)
- **General** (`Setting\GeneralController`): Nama aplikasi, zona waktu, format tanggal, dan preferensi global.
- **Account** (`Setting\AccountController`): Profil pengguna aktif, foto, dan informasi kontak.
- **Account Security** (`Setting\AccountSecurityController`): Ubah password pribadi, sesi aktif, dan preferensi 2FA.
- **Kanban** (`Setting\KanbanController`): Kustomisasi kolom status default, WIP limit, dan label prioritas.
- **Notifications** (`Setting\NotificationsController`): Preferensi notifikasi email/in-app untuk update task, SLA, dan monitoring alert.
- **Integrations** (`Setting\IntegrationsController`): Konfigurasi integrasi LDAP/AD, GitHub, SMTP, dan webhook.
- **Security** (`Setting\SecurityController`): Kebijakan password, rate limit login, dan aturan keamanan sistem.
