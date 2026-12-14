# Panduan Autentikasi & Autorisasi (`db_sdnprojectmanagement`)

## 1. Konfigurasi Environment (`.env`)
Pastikan variabel berikut terisi dengan benar pada `.env`:
- `DB_CONNECTION=sqlsrv`
- `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ENCRYPT`, `DB_TRUST_SERVER_CERTIFICATE`
- `DB_DATABASE` (database aplikasi)
- `AUTH_DB_DATABASE=db_sdnprojectmanagement` (database autentikasi & RBAC)
- Opsional LDAP Active Directory: `LDAP_HOST`, `LDAP_PORT`, `LDAP_BASE_DN`, `LDAP_TIMEOUT`, `LDAP_BIND_DN`, `LDAP_BIND_PASSWORD`

## 2. Koneksi & Tabel yang Digunakan
Semua proses autentikasi (`config/auth.php` -> `App\Models\User`) dan autorisasi mengarah ke koneksi `db_sdnprojectmanagement` pada `config/database.php` (`driver: sqlsrv`, default `db_sdnprojectmanagement`) tanpa prefix `spatie_`:
- Tabel user: `users` (`App\Models\User`)
- Tabel Spatie RBAC (`config/permission.php`):
  - `roles` (`App\Models\Role`)
  - `permissions` (`App\Models\Permission`)
  - `model_has_permissions`
  - `model_has_roles`
  - `role_has_permissions`
- Skrip SQL Server DDL tersedia di [db_sdnprojectmanagement_auth_rbac_ddl.sql](../database/sql/db_sdnprojectmanagement_auth_rbac_ddl.sql).

## 3. Alur Login & Logout (`AuthFacade` -> `AuthService`)
- **Login Page** (`GET /login`): Menampilkan template **2-Column Split Curtain** (`resources/views/auth/login.blade.php`).
- **Submit Login** (`POST /login`):
  - Diproses melalui **3-Tier Services Pipeline** (`AuthFacade::execute('login', ...)`), sehingga setiap percobaan login (sukses, gagal 401, maupun rate-limit 429) otomatis tercatat ke tabel `log_services` (password disamarkan `***REDACTED***`).
  - Email `@sdn.id`: diverifikasi ke LDAP Active Directory melalui `LdapAuthService`, lalu dicek keberadaannya di `db_sdnprojectmanagement.users`.
  - Non-`@sdn.id`: diverifikasi menggunakan `email` atau `username` + `password` di `db_sdnprojectmanagement.users`.
  - Rate limiting aktif: 5 kali gagal dalam 60 detik akan memblokir sementara.
  - Mendukung request AJAX (`public/assets/js/auth.js`) untuk animasi tirai sebelum redirect.
- **Logout** (`POST /logout`): Diproses melalui `AuthFacade::execute('logout')` (tercatat di `log_services`), mengakhiri sesi, dan mengarahkan kembali ke halaman login.

## 4. Alur Lupa Password & Reset Password (3 Tahap)
Fitur pemulihan kata sandi di [ForgotPasswordController.php](file:///c:/xampp/htdocs/My_Script/sdnprojectmanagement/app/Http/Controllers/Auth/ForgotPasswordController.php) berjalan tanpa tabel database tambahan (OTP disimpan ter-hash di `Cache` selama 10 menit):
1. **Input Email / Username (`GET /forgot-password`, `POST /forgot-password`)**:
   - Mencari user pada `db_sdnprojectmanagement.users` berdasarkan `email` atau `username`.
   - Akun `@sdn.id` tidak diproses secara lokal karena password dikelola melalui Active Directory (`Ctrl + Alt + Del` / IT Administrator).
   - Mengirim OTP 6-digit via `Mail` (fallback dicatat ke `storage/logs/laravel.log` jika mailer gagal).
2. **Verifikasi OTP (`GET /forgot-password/otp`, `POST /forgot-password/otp`, `POST /forgot-password/otp/resend`)**:
   - Input 6-box OTP divalidasi melalui `checked_verifyOTP()` dengan pembatasan percobaan (maks. 5 kali salah per `email|ip`).
   - Tersedia tombol kirim ulang OTP setelah hitung mundur 90 detik di `auth.js`.
3. **Set Password Baru (`GET /reset-password`, `POST /reset-password`)**:
   - Hanya dapat diakses jika `password_reset_email` dan `password_reset_verified` valid di sesi.
   - Memperbarui password user (min. 8 karakter + konfirmasi) di `db_sdnprojectmanagement.users`, lalu menghapus sesi reset dan mengarahkan kembali ke halaman login.

## 5. Penggunaan & Standar Format Autorisasi Aplikasi
- **Route Middleware (`->can('PERMISSION_APPLICATION')`)**:
  Berlaku untuk seluruh App, Module, dan Fitur (lookup ke `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `module`, `app`):
  ```php
  Route::get('/master/users', [UsersController::class, 'index'])
      ->can('master.users.view')
      ->name('master.users');
  ```
- **Jenis-Jenis Format Autorisasi Aplikasi**:
  - **Module Action (`<app>.<module>.{action}`)**: `view`, `create`, `update`, `delete`, `manage`, `permission`, `send` (contoh: `workspace.kanban-project.view`, `workspace.kanban-project.create`, `master.users.update`).
  - **Module Feature Action (`<app>.<module>.<feature>.{action}`)**: contoh `workspace.kanban-project.kanban-board.view`, `workspace.kanban-project.calendar-timeline.view`, `workspace.kanban-project.role-permission.manage`, `workspace.documentation.brd.view`.
  - Pada halaman **Master → Permissions** (`resources/views/master/permission/index.blade.php`), modal Add/Edit menyediakan **Permission Format Builder** (toggle mode *Module Action* vs *Feature Action*, dropdown preset action + input custom bebas, normalisasi slug, *live preview*, dan auto-parse saat Edit).
- **Blade Directive**:
  ```blade
  @role('super admin')
      ...
  @endrole

  @can('master.users.view')
      ...
  @endcan
  ```
- Role `'super admin'` otomatis memiliki seluruh permission melalui `Gate::before` di `app/Providers/AppServiceProvider.php`.

## 6. Active Authorization Matrix (`/master/active-authorization`)
- **Controller & Service**: `App\Http\Controllers\Master\ActiveAuthorizationController` -> `ActiveAuthorizationFacade` -> `ActiveAuthorizationService` (`get_filters()`, `get_data()`).
- **Basis Query**: Relasi `users -> model_has_roles (model_type = App\Models\User) -> roles -> role_has_permissions -> permissions -> module -> app (is_active = 1)`, dengan filter **User** (termasuk shortcut *User Saya*), **Role**, **App Aktif**, dan **Search**.
- **Tampilan (`resources/views/master/active-authorization/`)**:
  - 3 summary card distinct (**App Aktif Digunakan**, **Role Aktif Digunakan**, **Permission Aktif Digunakan** terkelompok per prefix).
  - 3 grafik **Chart.js 4.4** (`Permission Aktif per App`, `User & Permission per Role`, `Top 10 Module`).
  - Tabel matriks detail terpaginasi (`User`, `Role`, `App`, `Module`, `Permission`).

## 7. Autorisasi App Master (`master.<module>.<fiture>`)
- **SQL Seed**: `database/sql/db_sdnprojectmanagement_master_modules_permissions_seed.sql` mendaftarkan App `master` beserta 7 module (`dashboard`, `role`, `permission`, `module`, `app`, `users`, `active-authorization`) dan 23 permission (`view`, `create`, `update`, `delete`, `permission`).
- **Implementasi UI & Route**:
  - Route `[FE - PAGE]` Master di `routes/web.php` dijaga dengan `->can('master.<module>.{view|permission}')`.
  - Menu sidebar Master di `resources/views/layouts/partials/sidebar.blade.php` memakai `'permission' => 'master.<module>.view'`.
  - Tombol aksi **Add**, **Edit**, **Delete**, dan **Permissions** di `resources/views/master/{role,permission,module,app,users}/{index,index_async}.blade.php` dibungkus `@can('master.<module>.{create|update|delete|permission}')`.

## 8. Penanganan Error 403 (`[Autorisasi Aplikasi]`)
- `bootstrap/app.php` mengekstrak permission/role yang dibutuhkan dari `UnauthorizedException` (Spatie) atau middleware route (`can:`, `Authorize:`, `permission:`, `role:`, `role_or_permission:`) dan menyusun pesan:
  `[Autorisasi Aplikasi] Anda tidak memiliki hak akses '<permission>' untuk tindakan ini.`
- Untuk request AJAX/JSON, response 403 menyertakan `auth_scope: 'application'` dan `required_permissions`.
- Untuk request halaman HTML, `resources/views/errors/403.blade.php` menampilkan pesan error serta badge `Izin yang dibutuhkan:` di dalam kotak **Informasi Hak Akses**.

## 9. Contoh Kasus Penggunaan Autorisasi Aplikasi (Global RBAC)
1. **Proteksi Halaman & Section Async di `routes/web.php` (Contoh: Kanban Project)**:
   ```php
   // [FE - PAGE]
   Route::get('/workspace/kanban-project', [KanbanProjectController::class, 'index'])
       ->can('workspace.kanban-project.view')
       ->name('workspace.kanban-project');

   // [FE - ASYNC]
   Route::get('/workspace/kanban-project/kanban-board-async', [KanbanProjectController::class, 'kanbanBoardAsync'])
       ->can('workspace.kanban-project.kanban-board.view')
       ->name('workspace.kanban-project.kanban-board.async');

   Route::get('/workspace/kanban-project/timeline-async', [KanbanProjectController::class, 'timelineAsync'])
       ->can('workspace.kanban-project.calendar-timeline.view')
       ->name('workspace.kanban-project.timeline.async');
   ```
   - **Skenario**: User memiliki role dengan izin `workspace.kanban-project.view` dan `workspace.kanban-project.kanban-board.view`, tetapi **tidak** memiliki `workspace.kanban-project.calendar-timeline.view`.
   - **Hasil**: User tetap dapat membuka `/workspace/kanban-project` dan melihat tab **Kanban Board**, tetapi saat membuka tab **Calendar & Timeline** server mengembalikan status `403` dengan pesan `[Autorisasi Aplikasi] Anda tidak memiliki hak akses 'workspace.kanban-project.calendar-timeline.view' untuk tindakan ini.`.
2. **Proteksi Tombol Aksi di Blade**:
   ```blade
   @can('workspace.kanban-project.create')
       <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">Add Project</button>
   @endcan
   ```
