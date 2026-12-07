# Auth & Identity DB Brain Notes

## Key Files
- `config/database.php` -> koneksi `db_sdnprojectmanagement`
- `config/permission.php` -> model `App\Models\Role` & `App\Models\Permission`, tabel standar Spatie (`roles`, `permissions`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`)
- `app/Models/User.php` (`$table = 'users'`), `app/Models/Role.php` (`$table = 'roles'`), `app/Models/Permission.php` (`$table = 'permissions'`), `app/Models/Module.php` (`$table = 'module'`), `app/Models/App.php` (`$table = 'app'`) -> `$connection = 'db_sdnprojectmanagement'`
- `app/Http/Controllers/Master/{Dashboard,Role,Permission,Module,App,Users}Controller.php` -> pola full AJAX CRUD (`indexAsync` + `AppApi.bindCrud` + `Controller::crudResponse`), `createrolepermission` + `storeGroupRolePermission` (per-card update via `Crypt::encrypt`), penjagaan 1 User = 1 Role, dan global Bootstrap 5 Toast (`window.showAppToast`)
- `database/sql/` -> `db_sdnprojectmanagement_auth_rbac_ddl.sql`, `db_sdnprojectmanagement_rbac_seed.sql`, `db_sdnprojectmanagement_permission_module_ddl.sql`, `db_sdnprojectmanagement_permission_module_seed.sql`, `db_sdnprojectmanagement_app_ddl.sql`, `db_sdnprojectmanagement_check_user_rbac_hierarchy.sql`, `db_sdnprojectmanagement_single_role_guard.sql`
- `app/Services/LdapAuthService.php` & `app/Exceptions/LdapAuthenticationException.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` -> thin HTTP interface memanggil `AuthFacade` (`AuthService::login` & `logout`)
- `app/Http/Controllers/Auth/ForgotPasswordController.php` -> 3-step recovery (`store` -> `verifyOtp`/`checked_verifyOTP` -> `resetPassword` via `PasswordRecoveryFacade`)
- `app/Observers/{User,Role,Permission,Module,App}Observer.php` & `app/Traits/Auditable.php` -> mencatat CRUD + `SYNC_PERMISSIONS` / `SYNC_ROLES` ke `log_models`
- `app/Models/{LogService,LogModel}.php` -> tabel `log_services` & `log_models` pada `db_sdnprojectmanagement`
- `app/Providers/AppServiceProvider.php` -> `Gate::before` untuk role `super admin`
- `bootstrap/app.php` -> alias `role`, `permission`, `role_or_permission`, serta redirect guest/auth
- `resources/views/auth/{login,forgot-password,otp,reset-password}.blade.php` & `public/assets/js/auth.js` -> 2-Column Split Curtain Auth UI

## Notes
- Jangan menjalankan `php artisan migrate` untuk tabel Spatie atau `users` tanpa instruksi eksplisit; gunakan DDL di `database/sql/db_sdnprojectmanagement_auth_rbac_ddl.sql` pada database `db_sdnprojectmanagement`.
- `SESSION_DRIVER=file` dan `CACHE_STORE=file` digunakan agar sesi login dan penyimpanan hash OTP tidak membutuhkan tabel tambahan di database aplikasi.
- Pada `ForgotPasswordController::checked_verifyOTP()`, syntax kode bypass OTP yang dipasang user harus tetap dipertahankan.
- Pada `.env`, pastikan `DB_CONNECTION=sqlsrv` tidak tertimpa oleh nilai lama jika melakukan konfigurasi ulang.
