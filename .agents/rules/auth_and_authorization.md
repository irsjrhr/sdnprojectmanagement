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
- **Standar Penamaan Permission (`<app.slug>.<module.slug>.<fiture>`)**: Setiap permission yang terhubung ke `Module` & `App` **WAJIB** diawali prefix `<app.slug>.<module.slug>.` (contoh: `workspace.kanban-project.view`, `workspace.documentation.brd.view`). Aturan ini dijaga oleh UI modal (prefix terkunci) dan `PermissionService::validatePermissionPrefix()`.
- **Proteksi Route**: Setiap halaman/fitur baru di `routes/web.php` **WAJIB** dilindungi middleware `role_or_permission:super admin|<app.slug>.<module.slug>.<fiture>`.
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
- Middleware alias di `bootstrap/app.php`: `role`, `permission`, `role_or_permission`, `project.can`.
- `Gate::before` di `AppServiceProvider::boot()` memberikan seluruh hak akses kepada role `'super admin'`.

## 6. Autorisasi Level Project Workspace (Terpisah per Project)
- **Terpisah dari Global RBAC**: Mengatur visibilitas proyek dan izin aksi per `project_id` melalui tabel `workspace_project_roles`, `workspace_project_module` (`1:N` ke `workspace_project_permissions` via `project_module_id`), `workspace_project_role_has_permissions`, dan `workspace_project_members` (`project_role_id`).
- **11 Module Project Workspace**: `kanban-board`, `board-list-view`, `portofolio-dashboard`, `sprint-analytics`, `calendar-timeline`, `documentation`, `teams`, `board-whiteboard`, `setting`, `github-stream`, dan `overview` (beserta 22 permission aksi di `db_sdnprojectmanagement_project_auth_seed.sql`).
- **Service & Middleware**: `App\Services\WorkspaceServices\ProjectAuthorizationService` (`getAccessibleProjectIds`, `canPermissionInProject`, `getUserProjectPermissions` dengan request-level cache per `user_id:project_id`) + `App\Http\Middleware\CheckProjectPermission` (`project.can:<slug>`). `super admin` dan `lead_user_id` proyek otomatis memiliki akses penuh.
- **Blade Directive & Model Helper**:
  - `@canPermissionInProject($permissions, $projectId, $requireAll = false)` ... `@endcanPermissionInProject` (didaftarkan di `AppServiceProvider::boot()`, mendukung `string` maupun `array` permission dengan logika OR default atau AND jika `$requireAll = true`).
  - `User::canPermissionInProject($projectId, $permission, $requireAll = false)` (memanggil `ProjectAuthorizationService::canPermissionInProject()`).
- **Flow Autorisasi Lengkap (2 Lapisan)**:
  1. `auth` + `role_or_permission` (Global Spatie RBAC) -> gagal mengembalikan 403 `[Autorisasi Aplikasi]`.
  2. Visibility Filter (`getAccessibleProjectIds()`) di `ProjectService`, `TaskService`, `DocumentService`, dan `sidebar.blade.php` -> menyaring proyek berdasarkan `super admin`, `lead_user_id`, atau keanggotaan di `workspace_project_members`.
  3. Middleware `project.can:<slug>` (`CheckProjectPermission`) -> memanggil `canPermissionInProject()` pada endpoint mutasi; gagal mengembalikan 403 `[Autorisasi Project]`.
  4. Blade View (`@canPermissionInProject` & `canPermissionInProject()`) -> menyembunyikan tab navigasi (`kanban-task`) dan tombol aksi sesuai permission role proyek user.
- **Pemisahan Pesan Error 403**: Autorisasi Aplikasi (`bootstrap/app.php`) mengembalikan `[Autorisasi Aplikasi] ...`, sedangkan Autorisasi Project (`CheckProjectPermission`) mengembalikan `[Autorisasi Project] ...`, diekstrak bersih hanya `message` oleh `public/assets/js/api-client.js`.
- **UI Pengaturan & Guard**:
  - Global RBAC (`/master/role/{id}/createrolepermission`) dikelompokkan per **App -> Module** dengan filter App dan anti-overflow horizontal.
  - Project RBAC dikelola di tab **Role & Permission Project** pada `/workspace/kanban-project` dan modal **Project Role Permissions** pada `/workspace/teams` (`role_permissions_async.blade.php` dengan DOM live search & multi-select checkbox filter Role/Permission).
  - Seluruh tab, kartu, tombol aksi, serta `sidebar.blade.php` (`Kanban Task` projects & `Categories`) dan modul `documentation` (`brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version`) terikat ke permission per proyek.
