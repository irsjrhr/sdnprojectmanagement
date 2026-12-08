# Services Pipeline, 0-Query Controller & Mandatory Observer Standards

Seluruh pengembangan fitur baru, method, controller, service, model, route, dan view di **SDN Project Management** **WAJIB** menerapkan blueprint arsitektur berikut:

## 1. Tiga Lapisan Utama (3-Tier Services Pipeline)
Seluruh operasi bisnis — baik mutasi data (`store`, `update`, `destroy`, `storeRolePermission`, `login`, `logout`, `requestOtp`, `verifyOtp`, `resendOtp`, `resetPassword`) maupun pengambilan data read-only (`get_*`) — **WAJIB** melewati 3-Tier Pipeline:
1. **Tier 1: Facade Pipeline (`app/Services/{Domain}Services/FaceCade/`)**
   - Meng-extend `App\Services\Core\Pattern\InterfaceFaceCade`.
   - Mendefinisikan `protected static function getBusinessClass(): string`.
   - Dipanggil oleh Controller melalui:
     `Facade::execute(string $method, array $payload = [], bool $async = false, bool $recordLog = true): array`
2. **Tier 2: Processing Pipeline (`app/Services/Core/Process/`)**
   - `ProcessSync` (real-time) dan `ProcessAsync` (background queue via `RunPipelineServiceJob`).
   - Mengelola `PipelineContext::start()` (`transaction_id`), IoC resolution, injeksi array `$payloadData`, serta logging sistem (`laravel.log`) saat `$recordLog === true` (tetap mencatat `Log::error()` jika terjadi `Throwable`).
3. **Tier 3: Business Class (`app/Services/{Domain}Services/BusinessClass/`)**
   - Meng-extend `App\Services\Core\Pattern\BaseBusinessService`.
   - **Aturan 0-Parameter**: Method bisnis yang dipanggil pipeline **TIDAK BOLEH** memiliki parameter langsung; ambil input dari `$this->payload()` atau `$this->getPayloadValue('key', $default)`.
   - **Aturan Method `GET` (`get_*` + `recordLog: false`)**:
     - Seluruh method read-only untuk mengambil data tampilan/filter **WAJIB** menggunakan prefix `get_` (contoh: `get_filters()`, `get_data()`, `get_role_permission_data()`).
     - Dipanggil dari Controller dengan `recordLog: false` (`Facade::execute('get_data', $payload, recordLog: false)`) agar tidak menumpuk `INSERT` ke `log_services` maupun spam `laravel.log`.
   - **Aturan Method Mutasi (`recordLog: true`)**:
     - Operasi `store`, `update`, `destroy`, dan proses bisnis lainnya menggunakan default `recordLog: true` sehingga otomatis mencatat `transaction_id`, `service_name` (`static::class` / *Late Static Binding*), `method_name`, `payload`, dan status ke tabel `log_services`.
   - Mengembalikan respons terstandar melalui `ResponseContract`.

## 2. Standar Controller (0-Query HTTP Interface)
- Controller bertindak **murni sebagai HTTP Interface / Orchestrator**:
  - Validasi HTTP request (`$request->validate(...)`), manajemen session/redirect/JSON response (gunakan `$this->crudResponse($request, $res, $redirectRoute, $fallbackError)` dari `Controller` dasar agar mendukung AJAX `JsonResponse` maupun redirect standar), dan rendering Blade view.
  - **DILARANG** menulis query Eloquent/DB atau logika bisnis (`Cache`, `Mail`, `Hash`) langsung di Controller.
- **Pemisahan Section**: Pisahkan method FE dan BE menggunakan blok komentar:
  - `// SECTION: VIEW / CLIENT FE (...)`
  - `// SECTION: SERVICE / SERVER BE (...)`
- **Komentar Fungsional**: Setiap method pada setiap controller **WAJIB** memiliki komentar PHPDoc (`/** ... */`) yang menjelaskan fungsi bisnis/HTTP dari method tersebut.

## 3. Pemisahan Route FE vs BE (`routes/web.php`)
- Di dalam setiap grup modul (contoh: `master.*`), pisahkan route secara berdampingan per modul menjadi:
  - **`// [FE] View Halaman & Partial Async`**: route `GET` shell (`index`) dan `GET .../async` (`indexAsync`, karena mengembalikan partial HTML Blade).
  - **`// [BE - SERVICE] Mutasi Data`**: route `POST`, `PUT`, `DELETE` dibungkus dalam `Route::prefix('api-data')->group(...)` tanpa mengubah nama route (contoh URL `/master/api-data/role` dengan nama `master.role.store`).
- Pada script jQuery/AJAX yang membangun URL dinamis (seperti edit modal), pastikan mengarah ke `url('{module}/api-data/{menu}')` (bukan `url('{module}/{menu}')`).

## 4. Mandatory Model Observer & Dual Logging (`log_services` + `log_models`)
- Setiap pembuatan **Model baru** (kecuali `LogService` dan `LogModel`) **WAJIB** disertai pembuatan **Observer** di `app/Observers/{ModelName}Observer.php` dan didaftarkan di `AppServiceProvider::boot()`.
- Observer menggunakan `App\Traits\Auditable::recordModelAudit(...)` pada lifecycle `created`, `updated`, `deleted`, `restored`, dan `forceDeleted` untuk mencatat `old_values` & `new_values` ke tabel `log_models` dengan `transaction_id` yang sama dari `PipelineContext`.
- Untuk mutasi relasi pivot (seperti `syncPermissions` pada `RoleService` atau `syncRoles` pada `UserService`), Business Class wajib memanggil `Auditable::recordModelAudit(...)` dengan event `SYNC_PERMISSIONS` / `SYNC_ROLES` karena query pivot tidak memicu Eloquent Observer secara otomatis.

## 5. Standar CLI (`app/Console/Commands/PipelineServices/`)
- **DILARANG** membuat command Artisan ad-hoc di root `app/Console/Commands/` hanya untuk membungkus Facade/Service.
- Gunakan command resmi di `PipelineServices/`:
  - `php artisan services:make-facecade-class {domain} {name}`
  - `php artisan services:make-business-class {domain} {name}`
  - `php artisan services:run-facecade {facade} {method} [--payload=] [--async]`
  - `php artisan services:run-pipeline {worker} {method} [--payload=] [--async]`

## 6. Checklist Wajib Pembuatan Halaman / Fitur / Module Baru
1. **Database & RBAC**: Daftarkan `Module` di `dbo.module` (unik per `app_id`) + `Permission` format **`<app.slug>.<module.slug>.<fiture>`** di `dbo.permissions` dan `RbacSeeder.php`.
2. **Model & Observer**: Buat Model + `{Model}Observer` (`Auditable` + `validateDeleteSoft()`) dan daftarkan di `AppServiceProvider::boot()`.
3. **3-Tier Services**: Buat `{Name}Facade` + `{Name}Service` (0-parameter; `get_*` dengan `recordLog: false` untuk baca data, mutasi dengan `recordLog: true`).
4. **Controller**: 0-Query HTTP Interface, pisahkan section `[FE]` vs `[BE]`, gunakan `$this->crudResponse(...)`, dan lengkapi PHPDoc pada setiap method.
5. **Routes (`routes/web.php`)**: Pisahkan `[FE]` (`GET` & `GET .../async`) dan `[BE - SERVICE]` (`Route::prefix('api-data')`), serta pasang middleware `role_or_permission:super admin|<app.slug>.<module.slug>.<fiture>`.
6. **View & Frontend JS**: Gunakan `index.blade.php` + `index_async.blade.php`, muat data via `AppApi.loadHtml(...)`, dan ikat mutasi CRUD modal/hapus lewat `AppApi.bindCrud(...)`.

