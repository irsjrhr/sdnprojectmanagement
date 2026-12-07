# Auth & Identity DB Brain Notes

## Key Files
- `config/database.php` -> koneksi `identity_db`
- `config/permission.php` -> model `App\Models\Role` & `App\Models\Permission`, prefix tabel `spatie_*`
- `app/Models/User.php`, `app/Models/Role.php`, `app/Models/Permission.php` -> `$connection = 'identity_db'`
- `app/Services/LdapAuthService.php` & `app/Exceptions/LdapAuthenticationException.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Controllers/Auth/ForgotPasswordController.php` (3-step recovery: `store` -> `verifyOtp`/`checked_verifyOTP` -> `resetPassword`)
- `app/Providers/AppServiceProvider.php` -> `Gate::before` untuk role `super admin`
- `bootstrap/app.php` -> alias `role`, `permission`, `role_or_permission`, serta redirect guest/auth
- `resources/views/auth/{login,forgot-password,otp,reset-password}.blade.php` & `public/assets/js/auth.js` -> 2-Column Split Curtain Auth UI

## Notes
- Jangan menjalankan `php artisan migrate` untuk tabel Spatie atau `users` pada `sdnprojectmanagement`, karena tabel `users` dan `spatie_*` sudah dikelola terpusat di database `identity_db`.
- `SESSION_DRIVER=file` dan `CACHE_STORE=file` digunakan agar sesi login dan penyimpanan hash OTP tidak membutuhkan tabel tambahan di database aplikasi.
- Pada `ForgotPasswordController::checked_verifyOTP()`, syntax kode bypass OTP yang dipasang user harus tetap dipertahankan.
- Pada `.env`, pastikan `DB_CONNECTION=sqlsrv` tidak tertimpa oleh nilai lama jika melakukan konfigurasi ulang.
