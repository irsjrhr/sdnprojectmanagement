# Architecture Patterns — SDN Project Management

## Tech Stack
- **Framework**: Laravel 12 (`PHP ^8.2`)
- **Frontend**: Blade Templates, Bootstrap 5.3, FontAwesome 6, jQuery 3.7, Tailwind CSS v4 (Vite)
- **Auth & RBAC**: Laravel Session Auth (`AuthFacade` -> `AuthService`) + `LdapAuthService` (`@sdn.id`) + `spatie/laravel-permission` (`^6.25`) pada `db_sdnprojectmanagement`
- **Services & Audit**: 3-Tier Services Pipeline (`FaceCade -> ProcessSync/Async -> BusinessClass`) + Model Observers + Dual Logging (`log_services` & `log_models`)

## Modular Structure
- **Controllers**: Terorganisir per modul (`Master`, `Monitoring`, `Setting`, `Workspace`, `Workspace\Documentation`), dengan 1 controller per menu sebagai thin HTTP interface.
- **Services**: `app/Services/Core/` (Pipeline Engine), `app/Services/MasterServices/`, `app/Services/AuthServices/`.
- **Observers & Traits**: `app/Observers/{Model}Observer.php` + `app/Traits/Auditable.php` (didaftarkan di `AppServiceProvider::boot()`).
- **Views**: Terstruktur paralel di `resources/views/{module}/{menu}/index.blade.php` (dan `index_async.blade.php` untuk halaman tabel async).
- **Routes**: `routes/web.php` (terproteksi middleware `auth`) dan `routes/auth.php` (`login`, `logout`, `forgot-password`, `otp`, `reset-password`).

## Database Topology (`config/database.php`)
1. `db_sdnprojectmanagement` (**Database Utama**, `driver: sqlsrv`): membaca `AUTH_DB_DATABASE` (default `db_sdnprojectmanagement`) dengan kredensial SQL Server (`DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ENCRYPT`, `DB_TRUST_SERVER_CERTIFICATE`), digunakan sebagai database utama aplikasi sekaligus autentikasi & RBAC (`User`, `Role`, `Permission`).
2. `sqlsrv` & `identity_db`: koneksi sekunder/legacy yang tetap tersedia di `config/database.php` jika diperlukan integrasi lintas database.
