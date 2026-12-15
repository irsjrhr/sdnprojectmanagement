# Aturan Autentikasi & Autorisasi (`db_sdnprojectmanagement`)

## 1. Koneksi Database & Model
Seluruh model autentikasi dan autorisasi **WAJIB** menggunakan koneksi `db_sdnprojectmanagement` dengan nama tabel standar tanpa prefix `spatie_`:
- `App\Models\User` (`$connection = 'db_sdnprojectmanagement'`, `$table = 'users'`, menggunakan trait `Spatie\Permission\Traits\HasRoles`).
- `App\Models\Role` (extends `Spatie\Permission\Models\Role`, `$connection = 'db_sdnprojectmanagement'`, `$table = 'roles'`).
- `App\Models\Permission` (extends `Spatie\Permission\Models\Permission`, `$connection = 'db_sdnprojectmanagement'`, `$table = 'permissions'`, relasi `belongsTo` ke `Module` via `module_id`).
- `App\Models\Module` (`$connection = 'db_sdnprojectmanagement'`, `$table = 'module'`, relasi `belongsTo` ke `App` via `app_id` dan One-to-Many `hasMany` ke `Permission`).
- `App\Models\App` (`$connection = 'db_sdnprojectmanagement'`, `$table = 'app'`, relasi One-to-Many `hasMany` ke `Module` via `app_id`).

## 2. Aturan Bisnis RBAC (App -> Module -> Permission & 1 User = 1 Role)
- **Hierarki 3 Level**: `App` (`1 - n` ke `Module` via `module.app_id`) -> `Module` (`1 - n` ke `Permission` via `permissions.module_id`).
- **Unik Module per App**: `module.name` dan `module.slug` wajib unik **per `app_id`** (composite unique `(app_id, name)` & `(app_id, slug)`), sehingga nama/slug module yang sama boleh dipakai di App berbeda.
- **Standar Penamaan Permission Aplikasi (`->can('PERMISSION_APPLICATION')`)**: Setiap permission yang terhubung ke `Module` & `App` **WAJIB** diawali prefix `<app.slug>.<module.slug>.` (dijaga oleh **Permission Format Builder** di modal `/master/permission` — mendukung mode **Module Action** & **Feature Action** + preset/custom action dengan live preview & auto-parse saat edit — serta `PermissionService::validatePermissionPrefix()`), dan dibagi menjadi 2 jenis:
  - **Module Action (`<app>.<module>.{action}`)**: contoh `workspace.kanban-project.view`, `workspace.kanban-project.create`, `workspace.kanban-project.update`, `workspace.kanban-project.delete`, `workspace.teams.manage`.
  - **Module Feature Action (`<app>.<module>.<feature>.{action}`)**: contoh `workspace.kanban-project.kanban-board.view`, `workspace.kanban-project.calendar-timeline.view`, `workspace.kanban-project.role-permission.manage`, `workspace.documentation.brd.view`.
- **Standar Penamaan Permission Project (`->middleware('project.can:{PERMISSION_PROJECT}')`)**: Khusus App Workspace per `project_id` (lookup ke `workspace_projects`, `workspace_project_members`, `workspace_project_roles`, `workspace_project_permissions`, `workspace_project_module`, `workspace_model_has_role`, `workspace_role_has_permission`):
  - **Module Action (`<module>.{action}`)**: contoh `kanban-board.view`, `kanban-board.create`, `kanban-board.update`, `kanban-board.delete`, `teams.manage`, `dashboard.view`.
  - **Module Feature Action (`<module>.<feature>.{action}`)**: pola standar apabila module project memiliki sub-fitur spesifik.
- **Proteksi Route**: Setiap halaman/fitur baru di `routes/web.php` (`[FE - PAGE]` serta `[FE - ASYNC]` Kanban Project) **WAJIB** dilindungi `->can('<app.slug>.<module.slug>.<fiture>')` (lookup ke `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `module`, `app`), sedangkan `[FE - ASYNC]` per-proyek di Kanban Task / Documentation memakai `->middleware('project.can:<slug>')`.
- **1 User = 1 Role, 1 Role = Banyak Permission**: Setiap user maksimal memiliki **1 role** (`UsersController` memvalidasi input tunggal `role` + `syncRoles`, dan di SQL Server dijaga oleh `UQ_model_has_roles_single_role_per_model`), sedangkan setiap role dikelola pada halaman terpisah `master.role.createrolepermission` (`Crypt::encrypt($role->id)`).

## 3. Tabel Spatie (`config/permission.php`)
Model dan nama tabel pada `config/permission.php` **WAJIB** mengarah ke:
- `models.role` -> `App\Models\Role`
- `models.permission` -> `App\Models\Permission`
- `table_names`:
  - `roles` -> `roles`
  - `permissions` -> `permissions`
  - `model_has_permissions` -> `model_has_permissions`
  - `model_has_roles` -> `model_has_roles`
  - `role_has_permissions` -> `role_has_permissions`

## 3. Alur Autentikasi (`AuthenticatedSessionController`)
- Field login menerima `id_user` (email atau username) dan `password` + opsional `remember`.
- Rate limiting: maksimal 5 percobaan per 60 detik per kombinasi `id_user|ip`.
- Jika `id_user` berakhiran `@sdn.id`: autentikasi ke Active Directory via `App\Services\LdapAuthService`, lalu cocokkan record `User` di `db_sdnprojectmanagement`.
- Selain `@sdn.id`: autentikasi lokal menggunakan `Auth::attempt` pada `email` lalu `username` di `db_sdnprojectmanagement`.
- Mendukung respons JSON (AJAX untuk animasi curtain `auth.js`) maupun redirect standar Laravel.

## 4. Alur Lupa Password (`ForgotPasswordController`)
- Terdiri dari 3 tahap pada middleware `guest` (`routes/auth.php`):
  1. **Request OTP** (`GET/POST /forgot-password`): Mencari akun pada `db_sdnprojectmanagement.users` berdasarkan `email` atau `username`. Akun `@sdn.id` ditolak untuk reset lokal karena password dikelola oleh Active Directory. Menghasilkan OTP 6-digit (berlaku 10 menit di `Cache`) dan mengirimkannya via `Mail` (fallback ke log jika mailer gagal).
  2. **Verifikasi OTP** (`GET/POST /forgot-password/otp`, `POST /forgot-password/otp/resend`): Memverifikasi 6-digit OTP melalui `checked_verifyOTP()` (dengan rate limiter 5 percobaan salah / 60 detik, serta mempertahankan syntax bypass yang telah dikonfigurasi pada controller) lalu menandai `password_reset_verified` di sesi.
  3. **Reset Password** (`GET/POST /reset-password`): Memerlukan `password_reset_email` dan `password_reset_verified` di sesi, memperbarui `password` di `db_sdnprojectmanagement.users`, lalu membersihkan sesi reset.
- Seluruh view (`login.blade.php`, `forgot-password.blade.php`, `otp.blade.php`, `reset-password.blade.php`) menggunakan template **2-Column Split Curtain** dan terhubung ke `public/assets/js/auth.js`.

## 5. Autorisasi & Middleware
- Middleware alias di `bootstrap/app.php`: `role`, `permission`, `role_or_permission`, `project.can` (`CheckProjectPermission`, mendukung multi-permission `|` atau koma).
- `Gate::before` di `AppServiceProvider::boot()` memberikan seluruh hak akses kepada role `'super admin'`.
- **Struktur `routes/web.php` (FE vs BE, Tanpa `Route::prefix`)**:
  - Dipisahkan menjadi **SECTION FE** (`[FE - PAGE]` + `[FE - ASYNC]` per blok `// ++++++ JUDUL MODUL` ... `//++++++ END OF JUDUL MODUL`) dan **SECTION BE** (`api-data`), tanpa membungkus `Route::prefix(...)`.
  - **`[FE - PAGE]`**: menggunakan fluent **`->can('<app>.<module>.<action>')`** langsung per route (termasuk modul `master.*`, tanpa prefix usang `sdn-project-management.` dan tanpa `Route::middleware(...)->group(...)`).
  - **`[FE - ASYNC]`**:
    - Pada **Kanban Project** (`/workspace/kanban-project/*-async`): menggunakan **`->can('workspace.kanban-project.<section>.view')`** untuk autorisasi level aplikasi per section view.
    - Pada **Kanban Task & Documentation** (`/workspace/kanban-task/*-async`, `/workspace/documentation/*-async`): menggunakan **`->middleware('project.can:<slug>')`** untuk autorisasi level project saat partial HTML dimuat (tanpa `->can()` aplikasi).
  - **Route `api-data` (`SECTION BE`)**: seluruh endpoint mutasi (`POST`/`PUT`/`PATCH`/`DELETE`) **tidak dipasangi permission middleware** (`can:`, `role_or_permission:`, maupun `project.can:`), cukup berada di dalam grup `auth`.
- **Larangan Pengecekan Autorisasi di Rendering JS**: Pengecekan autorisasi level aplikasi maupun level project **tidak boleh** dilakukan di dalam kode JavaScript / rendering view asynchronous (`AppApi.loadHtml`, handler async, atau script Blade). Kode JS hanya mengecek keberadaan container DOM (mis. `$('#...').length`), sedangkan proteksi akses ditangani server (`->can(...)` / `project.can:...`) dan tombol aksi di Blade (`@can`, `@canPermissionInProject`).

## 6. Autorisasi Level Project Workspace (Terpisah per Project)
- **Terpisah dari Global RBAC**: Mengatur visibilitas proyek dan izin aksi per `project_id` melalui tabel `workspace_project_roles`, `workspace_project_module` (`1:N` ke `workspace_project_permissions` via `project_module_id`), `workspace_role_has_permission`, `workspace_model_has_role`, dan `workspace_project_members` (`project_role_id`).
- **11 Module Project Workspace**: `kanban-board`, `board-list-view`, `portofolio-dashboard`, `sprint-analytics`, `calendar-timeline`, `documentation`, `teams`, `board-whiteboard`, `setting`, `github-stream`, dan `overview` (beserta 22 permission aksi di `db_sdnprojectmanagement_project_auth_seed.sql`).
- **Service & Middleware**: `App\Services\WorkspaceServices\ProjectAuthorizationService` (`getAccessibleProjectIds`, `canPermissionInProject`, `getUserProjectPermissions`, `getUserProjectRoleInfo` untuk label badge role user pada header `kanban-task`) + `App\Http\Middleware\CheckProjectPermission` (`project.can:<slug>`). `super admin` dan `lead_user_id` proyek otomatis memiliki akses penuh.
- **Blade Directive & Model Helper**:
  - `@canPermissionInProject($permissions, $projectId, $requireAll = false)` ... `@endcanPermissionInProject` (didaftarkan di `AppServiceProvider::boot()`, mendukung `string` maupun `array` permission dengan logika OR default atau AND jika `$requireAll = true`).
  - `User::canPermissionInProject($projectId, $permission, $requireAll = false)` (memanggil `ProjectAuthorizationService::canPermissionInProject()`).
- **Flow Autorisasi Lengkap (2 Lapisan)**:
  1. `auth` + `->can(...)` pada route `[FE - PAGE]` (Global Spatie RBAC) -> gagal merender `resources/views/errors/403.blade.php` (halaman 403 beranimasi template) atau JSON 403 `[Autorisasi Aplikasi]`.
  2. Visibility Filter (`getAccessibleProjectIds()`) di `ProjectService`, `TaskService`, `DocumentService`, dan `layouts/partials/sidebar.blade.php` (menu Workspace memakai `@can` level aplikasi & daftar proyek Kanban Task terfilter per member) -> menyaring proyek berdasarkan `super admin`, `lead_user_id`, keanggotaan di `workspace_project_members`, atau `workspace_model_has_role`.
  3. Seluruh 11 section tab di `/workspace/kanban-task` dimuat secara penuh sebagai partial async melalui route `[FE - ASYNC]` (`kanbanBoardAsync`, `boardListAsync`, `dashboardAsync`, `sprintAnalyticsAsync`, `timelineAsync`, `documentationHubAsync`, `documentsAsync`, `teamsHubAsync`, `whiteboardHubAsync`, `boardsAsync`, `settingAsync`, `githubAsync`, `overviewAsync`) yang masing-masing dilindungi `->middleware('project.can:...')` (`[Autorisasi Project]`). Top nav `kanban-task` menampilkan seluruh 11 tab tanpa menyembunyikan DOM tab sekaligus menyinkronkan parameter URL `?tab=<async-route-slug>` (`kanban-board-async`, `board-list-async`, `dashboard-async`, `sprint-analytics`, `timeline-async`, `documentation-hub-async`, `teams-hub-async`, `whiteboard-hub-async`, `setting-async`, `github-async`, `overview-async`) via `history.replaceState`, `#viewBoard` selalu merender `#asyncTableContainer` agar pesan 403 tampil di container, dan `SECTION BE (api-data)` berjalan di bawah `auth` tanpa middleware permission; rendering async JS tidak melakukan pengecekan autorisasi apa pun.
  4. Blade View (`@canPermissionInProject` & `canPermissionInProject()`) -> hanya digunakan untuk menyembunyikan tombol aksi di dalam konten (mis. `Add Task`, `Upload`, `Add Team Member`, `Simpan Board`), bukan untuk menyembunyikan tab navigasi DOM.
- **Pemisahan Pesan Error 403**: Autorisasi Aplikasi (`bootstrap/app.php`) otomatis mengekstrak nama permission/role yang dibutuhkan dari exception Spatie (`UnauthorizedException`) maupun middleware route (`can:`, `permission:`, `role:`, `role_or_permission:`) dan mengembalikan `[Autorisasi Aplikasi] Anda tidak memiliki hak akses '<permission>' untuk tindakan ini.` (beserta `required_permissions` pada JSON 403 dan badge `Izin yang dibutuhkan:` di `resources/views/errors/403.blade.php`), sedangkan Autorisasi Project (`CheckProjectPermission`) mengembalikan `[Autorisasi Project] Anda tidak memiliki hak akses '<slug>' pada proyek ini.`. Keduanya diekstrak bersih oleh `public/assets/js/api-client.js`.
- **UI Pengaturan & Guard**:
  - Global RBAC (`/master/role/{id}/createrolepermission`) dikelompokkan per **App -> Module** dengan filter App dan anti-overflow horizontal.
  - **Autorisasi App Master**: Seed SQL `database/sql/db_sdnprojectmanagement_master_modules_permissions_seed.sql` mendefinisikan App `master`, 7 module (`dashboard`, `role`, `permission`, `module`, `app`, `users`, `active-authorization`), dan 23 permission (`master.<module>.{view,create,update,delete,permission}`) yang dijaga di route `[FE - PAGE]` (`->can(...)`), sidebar (`layouts/partials/sidebar.blade.php`), serta tombol aksi UI Master (`@can`).
  - Monitoring **Active Authorization Matrix** (`/master/active-authorization`, `ActiveAuthorizationController` + `ActiveAuthorizationFacade`/`Service`) menampilkan 3 summary distinct (**App Aktif**, **Role Aktif**, **Permission Aktif** per prefix), 3 grafik **Chart.js** (`byApp`, `byRole`, `byModule`), dan tabel matriks detail terpaginasi berbasis join `users -> model_has_roles (model_type = User::class) -> roles -> role_has_permissions -> permissions -> module -> app (is_active = 1)`.
  - Seluruh 5 section tab pada `/workspace/kanban-project` (`Kanban Board` -> `kanban_board_async` via `kanbanBoardAsync`, `Board & List View` -> `board_list_async`, `Portofolio Dashboard` -> `dashboard_async`, `Calendar & Timeline` -> `timeline_async`, dan `Role & Permission Project` -> `role_permissions_hub_async`) dimuat secara asynchronous melalui route `[FE - ASYNC]` yang dilindungi `->can('workspace.kanban-project.{kanban-board.view|board-list.view|dashboard.view|calendar-timeline.view|role-permission.view}')` (didefinisikan di `db_sdnprojectmanagement_workspace_modules_permissions_seed.sql`). Tab **Role & Permission Project** mengelola Project RBAC (tombol simpan `@can('workspace.kanban-project.role-permission.manage')` / `workspace.teams.manage`, sementara aksi proyek memakai `@can('workspace.kanban-project.{create|update|delete}')`) dan modal **Project Role Permissions** pada `/workspace/teams` (`role_permissions_async.blade.php` dengan DOM live search & multi-select checkbox filter Role/Permission). Modal **Add Team Member** (`#addKanbanTeamModal` & `#addMemberModal`) menggunakan input teks `user_identifier` dengan validasi keberadaan user di `TeamService::store()`.
  - Seluruh tab, kartu, tombol aksi, serta `sidebar.blade.php` (`@can` menu Workspace & Master, `Kanban Task` projects & `Categories`) dan modul `documentation` (`brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version`, `document-templates` dengan `workspace.documentation.templates.{view|manage}`) terikat ke permission masing-masing. Header `kanban-task` memprioritaskan role spesifik proyek user melalui `ProjectAuthorizationService::getUserProjectRoleInfo()`.
- **Catatan Soft Delete**: Untuk sementara pola `SoftDeletes` (`withTrashed()`, `onlyTrashed()`, `restore()`, kolom `Deleted`) dinonaktifkan/dihapus dari model, service, controller, dan view Workspace terkait hingga diaktifkan kembali secara eksplisit.
- **Standarisasi Penamaan Section Permission (Kanban Project vs Kanban Task)**:
  - **Autorisasi Aplikasi (Kanban Project)**: `kanban-board.view`, `board-list.view`, `dashboard.view`, `calendar-timeline.view`, `role-permission.view`.
  - **Autorisasi Project (Kanban Task)**: `kanban-board.view`, `board-list.view`, `dashboard.view`, `calendar-timeline.view`, `sprint-analytics.view`, `documentation.view`, `teams.view`, `board-whiteboard.view`, `setting.view`, `github-stream.view`, `overview.view`.
- **Contoh Kasus Penggunaan**:
  - **Autorisasi Aplikasi (Global RBAC)**: Mengatur hak akses modul/tab global pada `/workspace/kanban-project` via `->can('workspace.kanban-project.calendar-timeline.view')` di `routes/web.php` dan `@can('workspace.kanban-project.create')` di Blade; gagal akses mengembalikan `[Autorisasi Aplikasi] Anda tidak memiliki hak akses 'workspace.kanban-project.calendar-timeline.view' untuk tindakan ini.`.
  - **Autorisasi Project (Per-Project RBAC)**: Mengatur hak akses tab/aksi di dalam proyek tertentu pada `/workspace/kanban-task?project_id=4` via `->middleware('project.can:dashboard.view')` di `routes/web.php` dan `@canPermissionInProject('kanban-board.create', $selectedProject?->id)` di Blade; gagal akses mengembalikan `[Autorisasi Project] Anda tidak memiliki hak akses 'dashboard.view' pada proyek ini.`.
