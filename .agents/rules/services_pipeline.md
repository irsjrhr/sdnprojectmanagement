# Services Pipeline & Mandatory Observer Standards

## 1. Tiga Lapisan Utama (3-Tier Services Pipeline)
Seluruh aksi bisnis dan mutasi data (`store`, `update`, `destroy`, `storeRolePermission`, `login`, `logout`, `resetPassword`, proses batch/async) **WAJIB** mengikuti pemisahan 3-Tier Pipeline:
1. **Tier 1: Facade Pipeline (`app/Services/{Domain}Services/FaceCade/`)**
   - Meng-extend `App\Services\Core\Pattern\InterfaceFaceCade`.
   - Mendefinisikan `protected static function getBusinessClass(): string`.
   - Dipanggil oleh Controller melalui `Facade::execute($method, $payload, $async)`.
2. **Tier 2: Processing Pipeline (`app/Services/Core/Process/`)**
   - `ProcessSync` (real-time) dan `ProcessAsync` (background queue via `RunPipelineServiceJob`).
   - Mengelola `PipelineContext::start()` (`transaction_id`), IoC resolution, injeksi `$DTO_payload`, serta logging sistem ke `laravel.log`.
3. **Tier 3: Business Class (`app/Services/{Domain}Services/BusinessClass/`)**
   - Meng-extend `App\Services\Core\Pattern\BaseBusinessService`.
   - **Aturan 0-Parameter**: Method bisnis yang dipanggil pipeline **TIDAK BOLEH** memiliki parameter langsung; ambil data dari `$this->payload()` atau `$this->getPayloadValue('key')`.
   - Mengembalikan array standar melalui `ResponseContract`.
   - Mencatat eksekusi ke tabel `log_services` melalui `$this->recordServiceLog(...)`.

> **Catatan `GET` Read-Only**: Endpoint `GET` seperti `index()` dan `indexAsync()` (pencarian/filter/pagination) tidak wajib melewati pipeline atau menulis `INSERT` ke `log_services`.

## 2. Mandatory Model Observer & `log_models`
- Setiap pembuatan **Model baru** (kecuali `LogService` dan `LogModel`) **WAJIB** disertai pembuatan **Observer** di `app/Observers/{ModelName}Observer.php` dan didaftarkan di `AppServiceProvider::boot()`.
- Observer menggunakan `App\Traits\Auditable::recordModelAudit(...)` pada lifecycle `created`, `updated`, `deleted`, `restored`, dan `forceDeleted` untuk mencatat `old_values` & `new_values` ke tabel `log_models` dengan `transaction_id` yang sama dari `PipelineContext`.
- Untuk mutasi relasi pivot (seperti `syncPermissions` pada `RoleService` atau `syncRoles` pada `UserService`), Business Class wajib memanggil `Auditable::recordModelAudit(...)` dengan event `SYNC_PERMISSIONS` / `SYNC_ROLES` karena query pivot tidak memicu Eloquent Observer secara otomatis.

## 3. Standar CLI (`app/Console/Commands/PipelineServices/`)
- **DILARANG** membuat command Artisan ad-hoc di root `app/Console/Commands/` hanya untuk membungkus Facade/Service.
- Gunakan command resmi di `PipelineServices/`:
  - `php artisan services:make-facecade-class {domain} {name}`
  - `php artisan services:make-business-class {domain} {name}`
  - `php artisan services:run-facecade {facade} {method} [--payload=] [--async]`
  - `php artisan services:run-pipeline {worker} {method} [--payload=] [--async]`
