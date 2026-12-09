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
   - Setiap method wajib memiliki komentar fungsional PHPDoc (`/** ... */`), dan setiap method yang terhubung ke route URL **wajib** mencantumkan anotasi `@route <HTTP_METHOD> <URL> (<route.name>)` di dalam PHPDoc-nya (untuk controller turunan seperti `BaseDocCategoryController`, cantumkan daftar `@route` pada PHPDoc class anak).
5. **Routes (`routes/web.php` & `routes/auth.php`)**:
   - Dalam grup modul di `routes/web.php`, pisahkan `[FE] View Halaman & Partial Async` (`GET`) dan `[BE - SERVICE] Mutasi Data` (`POST`/`PUT`/`DELETE` di bawah `Route::prefix('api-data')`), dan lindungi dengan `role_or_permission:super admin|<app.slug>.<module.slug>.<fiture>`.
6. **Views & JS (`resources/views/{module}/{menu}/`)**:
   - Shell `index.blade.php` + partial `index_async.blade.php` yang dimuat melalui `AppApi.loadHtml(...)` (`public/assets/js/api-client.js`), serta seluruh operasi CRUD (Add/Edit modal & Delete `.form-delete-async`) diikat secara asynchronous menggunakan `AppApi.bindCrud(...)`.
   - Halaman analytics dashboard (seperti `/master/dashboard`) menyajikan 5 KPI cards + 5 grafik **Chart.js** berbasis agregasi master data (`App`, `Module`, `Permission`, `Role`, `Users`).
   - Pada modul **Workspace — Kanban Task** (`/workspace/kanban-task`):
     - `WorkspaceTask` mendukung kolom ekstensi `start_date`, `tags`, dan `subtasks_json` (`database/sql/db_sdnprojectmanagement_task_subtasks_alter.sql`) dengan pengecekan aman `TaskService::hasExtendedTaskColumns()` (`Schema::connection('db_sdnprojectmanagement')->hasColumn(...)`).
     - `TaskService::get_filters()` turut melakukan eager-load `members.user` pada `WorkspaceProject` sehingga tab **Teams** (`#viewTeams`) menampilkan anggota tim khusus proyek yang sedang dibuka.
     - `KanbanTaskController` menyediakan endpoint FE `sprintAnalyticsAsync`, `documentsAsync` (`/workspace/kanban-task/documents-async` per kategori via `DocumentFacade::execute('get_category_data', ...)`), `boardsAsync` (`/workspace/kanban-task/boards-async` via `BoardFacade::execute('get_data', ...)`), dan `downloadDocument`, serta endpoint BE `updateStatus`, `toggleSubtask`, `storeDocument`, dan `destroyDocument`.
     - Tab **Board (Whiteboard)** (`#viewWhiteboard`) menempatkan kanvas interaktif di atas (dengan tombol `+ Baru` untuk kanvas kosong dan **Simpan** ke `workspace_boards`) dan **Daftar Board** proyek di bawah (`boards_async.blade.php`) yang dapat dibuka langsung ke kanvas aktif.
     - Tab **Documentation** (`#viewDocumentation`) menampilkan 7 box kategori (`brd`, `fsd`, `prd`, `erd`, `blueprint`, `assets`, `other`) yang dimuat berurutan (sequential async) lewat `loadAllDocCategoriesAsync()`, masing-masing dengan form filter tombol **Cari**, per-page selector, dan paginasi Bootstrap 5 (`document_category_async.blade.php`), serta drag-and-drop upload (`#formUploadTaskDoc`).
     - UI `workspace/kanban-task/index.blade.php` menggunakan header `bg-white border-bottom`, navigasi scroll horizontal `.kanban-top-nav-scroll` (`Kanban Board` -> `Board & List View` -> `Portofolio Dashboard` -> `Sprint Analytics` -> `Calendar & Timeline` -> `Documentation` -> `Teams` -> `Board (Whiteboard)` -> `Setting` -> `GitHub Stream` -> `Overview`), persistensi tab aktif di `localStorage` (`sdn_kanban_active_tab_{project_id}`), serta `overflow-x: auto` pada `#viewBoard` dan `#viewList`.
   - Pada modul **Workspace — Documentation Suite (Wave 2D)** (`/workspace/documentation/{brd,fsd,prd,erd,blueprints,tracking-version}`):
     - `DocumentFacade` & `DocumentService` menangani `get_filters()`, `get_data()`, `get_category_data()`, `get_versions()` (Matrix & Tree + KPI + `typeCounts`), `store()`, `update()`, `destroy()`, dan `bumpVersion()`.
     - `FsdController`, `PrdController`, `ErdController`, dan `BlueprintsController` meng-extend `BaseDocCategoryController` dengan shared Blade partials (`partials/category_{shell,async,scripts}.blade.php`); `BrdController` dan `TrackingVersionController` memiliki view khusus (`tracking-version` mendukung Matrix/Tree toggle, header gradasi, 4 KPI cards, dan modal Release New Version + Version Details).
   - Pada modul **Workspace — Kanban Project** (`/workspace/kanban-project`):
     - `resources/views/workspace/kanban-project/index.blade.php` & `index_async.blade.php` (`projectsPayloadJson`) menyediakan 4 tab (`Kanban Board`, `Board & List View`, `Portofolio Dashboard` Chart.js via `workspace.dashboard.async` + `renderPortfolioCharts()`, dan `Calendar & Timeline` berbasis `calendar.css`) dengan persistensi tab aktif di `localStorage` (`sdn_kanban_project_active_tab`).
   - Pada modul **Workspace — Calendar & Timeline** (`/workspace/calendar-timeline`):
     - `TaskService::get_timeline_events()` memuat seluruh `WorkspaceProject` dan `WorkspaceTask`. `CalendarTimelineController::updateSchedule()` (`PATCH /workspace/api-data/calendar-timeline/schedule`) meneruskan pembaruan `priority`, `start_date`, dan `due_date` ke `ProjectService::updateSchedule()` atau `TaskService::updateSchedule()`.
     - UI memiliki 3 sub-view (`View by Calendar`, `View by Timeline (Gantt)` `Group by Project`/`Flat List`, dan `Unified Timeline Scheduler`), **Delivery Roadmap & Milestones**, serta **Lifecycle & Milestone Config**.
   - Pada modul **Workspace — Teams, Project Roles & SLA (Wave 2C Batch 1)**:
     - `TeamFacade` / `TeamService` (`TeamsController`, mendukung `mode=cards` untuk CRUD langsung di tab Teams Kanban Task) dan `SlaFacade` / `SlaService` (`SlaController`) mengikuti pola async `index_async.blade.php` + `[FE]` / `[BE - SERVICE]` (`api-data`) di `routes/web.php`.
     - Master **Project Roles** dikelola melalui tabel `workspace_project_roles` (`database/sql/db_sdnprojectmanagement_project_roles_ddl.sql`), model `WorkspaceProjectRole`, dan `WorkspaceProjectRoleObserver::validateDeleteSoft()` yang mencegah penghapusan role yang masih digunakan di `workspace_project_members`.

## Database Topology (`config/database.php`)
1. `db_sdnprojectmanagement` (**Database Utama**, `driver: sqlsrv`): membaca `AUTH_DB_DATABASE` (default `db_sdnprojectmanagement`) dengan kredensial SQL Server (`DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ENCRYPT`, `DB_TRUST_SERVER_CERTIFICATE`), digunakan sebagai database utama aplikasi sekaligus autentikasi & RBAC (`User`, `Role`, `Permission`, `Module`, `App`, `LogService`, `LogModel`).
2. `sqlsrv` & `identity_db`: koneksi sekunder/legacy yang tetap tersedia di `config/database.php` jika diperlukan integrasi lintas database.
