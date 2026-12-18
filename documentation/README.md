# Dokumentasi SDN Project Management

Aplikasi manajemen proyek internal SDN berbasis Laravel 12 dengan arsitektur modular per menu, database utama **`db_sdnprojectmanagement`**, serta autentikasi LDAP `@sdn.id`/lokal dan RBAC Spatie.

## Daftar Modul & Menu
1. **Workspace** (`/workspace/*`)
   - `dashboard`, `kanban-project` (tab: `Kanban Board`, `Board & List View`, `Portofolio Dashboard`, `Calendar & Timeline`, `Role & Permission Project`), `kanban-task` (tab: `Kanban Board`, `Board & List View`, `Portofolio Dashboard`, `Sprint Analytics`, `Calendar & Timeline`, `Documentation`, `Teams`, `Board (Whiteboard)`, `Setting`, `GitHub Stream`, `Overview`), `calendar-timeline` (`timeline` redirect; tab: `Calendar & Timeline`, `Delivery Roadmap & Milestones`, `Lifecycle & Milestone Config`), `teams`, `sla`, `board`, `messages`, `category-status`, `setting`
   - **Documentation** (`/workspace/documentation/*`): `brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version`
2. **Monitoring** (`/monitoring/*`)
   - `dashboard` (agregasi live + **Sync dari Workspace** tanpa FK), `servers`, `traffic`, `database`, `domains` (Live Ping, Scan All SSL, `#deleteDomainImpactModal` + Cascade Hard Delete), serta **System & Audit Logs**: `logs/models` (`log_models`), `logs/services` (`log_services`), `logs/logins` (`log_logins`) lengkap dengan grafik Chart.js.
3. **Master** (`/master/*`)
   - `dashboard` (Chart.js Analytics Dashboard), `role`, `permission`, `module`, `app`, `users`, `active-authorization`, `sla-tier` (**Master SLA Tier**), serta **Project RBAC**: `project-role`, `project-module`, `project-permission`, `project-active-authorization`
   - Pemisahan route di `routes/web.php`:
     - `[FE]` View Halaman & Partial Async (`/master/{menu}`, `/master/{menu}/async`)
     - `[BE - SERVICE]` Mutasi Data (`/master/api-data/{menu}...`) via Full AJAX CRUD (`AppApi.bindCrud` & `Controller::crudResponse`)
4. **Setting** (`/setting/*`)
   - `general`, `account`, `account-security`, `kanban`, `notifications`, `integrations`, `security`

## Blueprint Standar Fitur Baru
Setiap pembuatan fitur, method, controller, service, model, dan view baru wajib mengikuti standar berikut:
1. **Model & Observer**: Model + `{Model}Observer` (didaftarkan di `AppServiceProvider::boot()`), `Auditable::recordModelAudit()` (`log_models`), dan `validateDeleteSoft()`.
2. **3-Tier Services Pipeline**: `{Name}Facade::execute($method, $payload = [], $async = false, $recordLog = true)` -> `ProcessSync`/`ProcessAsync` -> `{Name}Service` (0-parameter).
   - Operasi read-only memakai prefix **`get_*`** dengan `recordLog: false`.
   - Operasi mutasi memakai default `recordLog: true` dan tercatat di `log_services.payload`.
3. **Controller (0-Query HTTP Interface)**: Bebas query Eloquent langsung, terpisah antara `SECTION: VIEW / CLIENT FE` dan `SECTION: SERVICE / SERVER BE`, memiliki komentar fungsional PHPDoc pada setiap method, serta anotasi `@route <HTTP_METHOD> <URL> (<route.name>)` pada setiap method yang memiliki route URL.
4. **View Async & FE JS**: Shell `index.blade.php` + partial `index_async.blade.php` via `AppApi.loadHtml(...)`, dengan action form edit mengarah ke prefix `api-data`, serta notifikasi/konfirmasi global berbasis **SweetAlert2** (`window.showAppToast`, `window.appConfirm`, `window.appAlert`).

## Indeks Dokumentasi
- [Aturan Services Pipeline, Controller & Observer](../.agents/rules/services_pipeline.md)
- [Architecture Patterns](../.ai/brain/ARCHITECTURE_PATTERNS.md)
- [Pattern View Async & Dashboard Grafik](../.ai/brain/ASYNC_VIEW_PATTERN.md)
- [Business Requirements Document (BRD)](BRD.md)
- [Functional Specification Document (FSD)](FSD.md)
- [Entity Relationship Diagram (ERD)](ERD.md)
- [ERD & Daftar Constraint Relasi 20 Tabel Aktif Workspace](WORKSPACE_DATABASE_ERD_AND_CONSTRAINTS.md)
- [Flowchart Sistem](FLOWCHART.md)
- [Implementation Plan](IMPLEMENTATION_PLAN.md)
- [Implementation Plan Fase 2 — Modul Workspace (ERD, FSD, Flowchart)](WORKSPACE_PHASE2_IMPLEMENTATION_PLAN.md)
- [Implementation Plan — Documentation Suite (BRD, FSD, PRD, ERD, Blueprints, Tracking Version)](DOCUMENTATION_SUITE_IMPLEMENTATION_PLAN.md)
- [Implementation Plan — Services Pipeline & Observer](SERVICES_AND_OBSERVER_IMPLEMENTATION_PLAN.md)
- [Panduan Autentikasi & RBAC (`db_sdnprojectmanagement`)](AUTH_AND_RBAC_GUIDE.md)
- [Materi Lengkap: Autorisasi Role & Permission Project Workspace](WORKSPACE_PROJECT_AUTHORIZATION_GUIDE.md)
- [Implementation Plan — Project-Level Workspace Authorization](PROJECT_AUTHORIZATION_IMPLEMENTATION_PLAN.md)
- [Indeks Skrip SQL Server (`database/sql`)](../database/sql/README.md)
- [SQL DDL Project-Level Workspace Authorization](../database/sql/03_project_authorization/db_sdnprojectmanagement_project_auth_ddl.sql)
- [SQL Seed Project-Level Workspace Authorization (11 Modules & Permissions)](../database/sql/03_project_authorization/db_sdnprojectmanagement_project_auth_seed.sql)
- [SQL Seed Module & Permission Master Project RBAC (`master.project-*`)](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_master_project_rbac_seed.sql)
- [SQL Rename `workspace_role_has_permission` -> `workspace_project_role_has_permission`](../database/sql/03_project_authorization/db_sdnprojectmanagement_rename_role_has_permission_ddl.sql)
- [SQL Konsolidasi `workspace_project_members` -> `workspace_project_model_has_role`](../database/sql/03_project_authorization/db_sdnprojectmanagement_consolidate_members_to_model_has_role_ddl.sql)
- [SQL DDL Master `workspace_document_type`, `workspace_cms_templates` & M2M Pivot](../database/sql/04_documentation_cms/db_sdnprojectmanagement_cms_templates_doctype_ddl.sql)
- [SQL DDL Project Overview CMS & GitHub Stream Config](../database/sql/02_workspace_projects/db_sdnprojectmanagement_project_overview_cms_ddl.sql)
- [SQL DDL Autentikasi & RBAC (`db_sdnprojectmanagement`)](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_auth_rbac_ddl.sql)
- [SQL DDL Service & Model Audit Logs (`db_sdnprojectmanagement`)](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_logging_ddl.sql)
- [SQL DDL Master App & Relasi `module.app_id`](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_app_ddl.sql)
- [SQL Alter Composite Unique Module per App (`UQ_module_app_name`, `UQ_module_app_slug`)](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_module_unique_per_app.sql)
- [SQL Update Concat `app.slug` ke `permissions.name` (`app.module.fiture`)](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_concat_app_slug_permissions.sql)
- [SQL Seed Module & Permission App Workspace](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_workspace_modules_permissions_seed.sql)
- [SQL DDL & Seed Master SLA Tier (`workspace_sla_tiers`) & `workspace_project_sla_tier`](../database/sql/06_master_sla/db_sdnprojectmanagement_sla_ddl.sql)
- [SQL DDL & Seed App Monitoring (`monitoring_*` & `log_logins`)](../database/sql/07_monitoring/db_sdnprojectmanagement_monitoring_ddl.sql)
- [SQL Seed CMS Templates Matrix (`BRD/FSD/PRD/ERD/Blueprint`)](../database/sql/05_cms_templates_seed/db_sdnprojectmanagement_recon_suite_templates_seed.sql)
- [SQL Rename `workspace_project_tasks` & `workspace_project_boards`](../database/sql/02_workspace_projects/db_sdnprojectmanagement_rename_tasks_table.sql)
- [SQL Alter Subtasks, Start Date & Tags pada `workspace_project_tasks`](../database/sql/02_workspace_projects/db_sdnprojectmanagement_task_subtasks_alter.sql)
- [SQL Seed Project & Tasks: Rekonsiliasi SND vs ZestHub (`PRJ-RECON`)](../database/sql/02_workspace_projects/db_sdnprojectmanagement_recon_snd_zh_project_seed.sql)
- [SQL Seed Project & Tasks: SDN Project Management (`PRJ-KBP`)](../database/sql/02_workspace_projects/db_sdnprojectmanagement_kanban_project_seed.sql)
- [SQL Seed Data Dummy Repository Dokumentasi (`project_id = 4`)](../database/sql/04_documentation_cms/db_sdnprojectmanagement_documents_seed.sql)
- [SQL DDL & Seed Master `workspace_project_roles`](../database/sql/03_project_authorization/db_sdnprojectmanagement_project_roles_ddl.sql)
- [SQL Query Pengecekan Hierarki RBAC User](../database/sql/01_core_rbac_logging/db_sdnprojectmanagement_check_user_rbac_hierarchy.sql)
- [Catatan Tanya-Jawab: Late Static Binding (`static::class`) di Service Pipeline](notes/catatan_late_static_binding_service_pipeline.txt)

## Pattern Arsitektural Tabel & Database (`db_sdnprojectmanagement`)
- **Autorisasi Aplikasi**: `users`, `roles`, `model_has_roles`, `role_has_permissions` (+ `app`, `module`, `permissions`)
- **Autorisasi Project**: `workspace_project_roles`, `workspace_project_permissions`, `workspace_project_module`, `workspace_project_role_has_permission`, `workspace_project_model_has_role`
- **Workspace Project & Task Kanban Board**: `workspace_projects`, `workspace_project_tasks`, `workspace_project_github_configs`
- **Workspace Documents**: `workspace_documents` (`project_id = NULL` = `Workspace Global (Tidak Terikat Project)`, ditempatkan di bagian akhir daftar grouping), `workspace_document_type`, `workspace_documenttype_has_template` *(catatan: saat ini M2M ke `workspace_cms_templates`; jika relasinya 1:1 dengan `workspace_document_type`, konten CMS dapat ditaruh langsung pada kolom `workspace_document_type`)*, `workspace_document_versions`, `workspace_document_comments`
- **Workspace SLA**: `workspace_sla_tiers` (Master SLA Tier global/template), `workspace_project_sla_tier` (pivot override per `project_id` + `sla_tier_id`)
- **Workspace Setting**: `workspace_settings`
- **Workspace CMS**: `workspace_cms_templates`
- **Workspace Whiteboard**: `workspace_boards`, `workspace_project_boards`
- **App Monitoring & Logs (`07_monitoring/`)**: `monitoring_domains`, `monitoring_servers`, `monitoring_database_servers` (Konfig Koneksi), `monitoring_database_sources` (Konfig Database & bulk multi-database import tanpa SP/Sync), `monitoring_database_sp_templates` (Konfig SP dengan `database_source_id`, `sp_params` karakter biasa, dan `description`), `monitoring_databases` (Monitoring Dashboard dengan `SP Collector` + modal `#runSpModal` live SQL preview & argumen multi-database berseparator `,` di luar `#section_tabDatabase`, serta 2 tab lazy-async **Database Overview** berbasis SQL `GROUP BY` dan **Table Explorer** bercontainer chart & tabel terpisah dengan filter **Apply** & **Export** kontekstual `.xlsx`), `monitoring_traffic_endpoints` (beserta snapshot `last_request_*` / `last_response_*` / `last_tested_at`), `log_models`, `log_services`, `log_logins`.
- **Catatan Tabel Lama**: `workspace_project_role_has_permissions` (dengan `s`), `workspace_project_members`, `workspace_documents_template`, `workspace_tasks`, `workspace_sla_policies`, dan `workspace_board_links` sudah digantikan oleh tabel di atas dan tidak dipakai lagi oleh aplikasi.
