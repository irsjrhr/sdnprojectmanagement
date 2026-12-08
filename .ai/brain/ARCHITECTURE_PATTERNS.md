# Architecture Patterns — SDN Project Management

## Tech Stack
- **Framework**: Laravel 12 (`PHP ^8.2`)
- **Frontend**: Blade Templates, Bootstrap 5.3, FontAwesome 6, jQuery 3.7, Chart.js 4.4 (Dashboard Analytics), Tailwind CSS v4 (Vite)
- **Auth & RBAC**: Laravel Session Auth (`AuthFacade` -> `AuthService`, `PasswordRecoveryFacade` -> `PasswordRecoveryService`) + `LdapAuthService` (`@sdn.id`) + `spatie/laravel-permission` (`^6.25`) pada `db_sdnprojectmanagement`
- **Services & Audit**: 3-Tier Services Pipeline (`FaceCade -> ProcessSync/Async -> BusinessClass`) + Model Observers + Dual Logging (`log_services` & `log_models`). Pada `BaseBusinessService::recordServiceLog()`, `service_name` memakai `static::class` (*Late Static Binding*) karena `$worker` di-resolve oleh `ProcessSync` sebagai instance child class yang mewarisi `BaseBusinessService`.

## Blueprint Pengembangan Fitur Baru (End-to-End Standard)
1. **Hierarki RBAC (`App -> Module -> Permission`)**:
   - Setiap fitur/halaman baru wajib memiliki entri `Module` (unik per `app_id`) dan `Permission` berformat **`<app.slug>.<module.slug>.<fiture>`** (terjaga di UI modal & `PermissionService`).
2. **Model & Observer**: Buat Model + `{Model}Observer` (dengan `Auditable::recordModelAudit` + `validateDeleteSoft()`) lalu daftarkan di `AppServiceProvider::boot()`.
3. **Services 3-Tier**:
   - Buat `{Name}Facade` (extends `InterfaceFaceCade`) dan `{Name}Service` (extends `BaseBusinessService`).
   - Seluruh method menggunakan **0 parameter** dan membaca input lewat `$this->getPayloadValue(...)`.
   - Method read-only memakai prefix **`get_*`** (mis. `get_filters()`, `get_data()`) dan dipanggil dengan `recordLog: false`.
   - Method mutasi (`store`, `update`, `destroy`, dll.) memakai default `recordLog: true` agar tercatat ke `log_services.payload` + `log_models`.
4. **Controller (0-Query HTTP Interface)**:
   - Terorganisir per modul (`Master`, `Monitoring`, `Setting`, `Workspace`, `Workspace\Documentation`), dengan 1 controller per menu.
   - Dipisahkan dengan blok komentar `SECTION: VIEW / CLIENT FE` dan `SECTION: SERVICE / SERVER BE`, memakai `$this->crudResponse(...)` agar mendukung AJAX JSON & redirect.
   - Setiap method wajib memiliki komentar fungsional PHPDoc (`/** ... */`).
5. **Routes (`routes/web.php` & `routes/auth.php`)**:
   - Dalam grup modul di `routes/web.php`, pisahkan `[FE] View Halaman & Partial Async` (`GET`) dan `[BE - SERVICE] Mutasi Data` (`POST`/`PUT`/`DELETE` di bawah `Route::prefix('api-data')`), dan lindungi dengan `role_or_permission:super admin|<app.slug>.<module.slug>.<fiture>`.
6. **Views & JS (`resources/views/{module}/{menu}/`)**:
   - Shell `index.blade.php` + partial `index_async.blade.php` yang dimuat melalui `AppApi.loadHtml(...)` (`public/assets/js/api-client.js`), serta seluruh operasi CRUD (Add/Edit modal & Delete `.form-delete-async`) diikat secara asynchronous menggunakan `AppApi.bindCrud(...)`.
   - Halaman analytics dashboard (seperti `/master/dashboard`) menyajikan 5 KPI cards + 5 grafik **Chart.js** berbasis agregasi master data (`App`, `Module`, `Permission`, `Role`, `Users`).
   - Pada modul **Workspace — Kanban Task** (`/workspace/kanban-task`):
     - `WorkspaceTask` mendukung kolom ekstensi `start_date`, `tags`, dan `subtasks_json` (`database/sql/db_sdnprojectmanagement_task_subtasks_alter.sql`) dengan pengecekan aman `TaskService::hasExtendedTaskColumns()` (`Schema::connection('db_sdnprojectmanagement')->hasColumn(...)`).
     - `KanbanTaskController` menyediakan endpoint FE `sprintAnalyticsAsync` (`/workspace/kanban-task/sprint-analytics`) serta endpoint BE `updateStatus` (`PATCH /workspace/api-data/kanban-task/{task}/status`) dan `toggleSubtask` (`PATCH /workspace/api-data/kanban-task/{task}/subtask`).
     - UI `workspace/kanban-task/index.blade.php` menggunakan header `bg-white border-bottom`, tab berurutan `Kanban Board` -> `Board & List View` -> `Portofolio Dashboard` -> `Sprint Analytics` -> `Calendar & Timeline` -> `Overview`, serta `overflow-x: auto` pada `#viewBoard` dan `#viewList` (termasuk grid 4 kolom pada Board & List Tasks View).

## Database Topology (`config/database.php`)
1. `db_sdnprojectmanagement` (**Database Utama**, `driver: sqlsrv`): membaca `AUTH_DB_DATABASE` (default `db_sdnprojectmanagement`) dengan kredensial SQL Server (`DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ENCRYPT`, `DB_TRUST_SERVER_CERTIFICATE`), digunakan sebagai database utama aplikasi sekaligus autentikasi & RBAC (`User`, `Role`, `Permission`, `Module`, `App`, `LogService`, `LogModel`).
2. `sqlsrv` & `identity_db`: koneksi sekunder/legacy yang tetap tersedia di `config/database.php` jika diperlukan integrasi lintas database.
