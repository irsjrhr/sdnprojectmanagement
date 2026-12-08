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
- Middleware alias di `bootstrap/app.php`: `role`, `permission`, `role_or_permission`.
- `Gate::before` di `AppServiceProvider::boot()` memberikan seluruh hak akses kepada role `'super admin'`.
