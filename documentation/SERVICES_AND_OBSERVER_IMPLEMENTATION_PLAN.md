# Implementation Plan — 3-Tier Services Pipeline, Observer & Dual Logging

Dokumen ini merinci rencana implementasi arsitektur **3-Tier Services Pipeline** (mengadopsi standar `RECON` di `sdnportal`), **Model Observer wajib per Model**, serta **Dual Logging (`log_services` + `log_models`)** pada database utama **`db_sdnprojectmanagement`**.

---

## 1. Prinsip Arsitektur (Sweet Spot)
1. **Controller = Thin HTTP Interface**:
   - Hanya menangani validasi HTTP request (`FormRequest` / `$request->validate`), memanggil `Facade::execute(...)`, lalu mengembalikan `View`, `RedirectResponse`, atau `JsonResponse`.
   - **Aturan `GET` Read-Only**: Endpoint `GET` seperti `index()` dan `indexAsync()` cukup memakai query ringan/service read-only **tanpa** menulis `INSERT` ke `log_services` agar database tidak penuh oleh log pagination/search.
2. **3-Tier Services Pipeline (`FaceCade -> ProcessSync/Async -> BusinessClass`)**:
   - Seluruh aksi bisnis & mutasi (`store`, `update`, `destroy`, `storeRolePermission`, `resetPassword`, job/polling) wajib melewati pipeline ini dan tercatat di `log_services`.
3. **Model Observer + `log_models`**:
   - Setiap Model wajib memiliki Observer di `app/Observers/{ModelName}Observer.php` dan didaftarkan di `AppServiceProvider::boot()`.
   - Pencatatan CRUD (`CREATE`, `UPDATE`, `DELETE`, `RESTORE`) ditangani oleh 1 trait/base audit bersama (`App\Traits\Auditable` atau `AuditLogger`) yang menulis ke `log_models` dengan `transaction_id` yang sama dari pipeline.

---

## 2. Tahapan Implementasi

### Fase A — Persiapan Tabel Log (`db_sdnprojectmanagement`)
- Review dan jalankan `database/sql/db_sdnprojectmanagement_logging_ddl.sql` pada SQL Server `db_sdnprojectmanagement` untuk membuat:
  1. `dbo.log_services`
  2. `dbo.log_models`

### Fase B — Core 3-Tier Services Pipeline (`app/Services/Core/`) *(Selesai)*
1. **`App\Services\Core\Logging\PipelineContext`**:
   - Menyimpan `transaction_id` (UUID) per siklus eksekusi agar `log_services` dan `log_models` saling terhubung.
2. **`App\Services\Core\Pattern\ResponseContract`**:
   - Standar output service (`success_ok()`, `created()`, `bad_request()`, `unauthorized()`, `too_many_requests()`, `not_found()`, `server_error()`).
3. **`App\Services\Core\Pattern\BaseBusinessService`**:
   - Properti `$payloadData` (`array`), helper `$this->payload()`, `$this->getPayloadValue()`, serta pencatatan otomatis ke `LogService` (`log_services.payload`) pada `BUSINESS_PIPELINE`.
4. **`App\Services\Core\Process\{ProcessSync, ProcessAsync}`**:
   - Resolve worker via `app($businessClass)`, injeksi array `$payloadData`, validasi method, dan catat `Log::info()` / `Log::error()` ke `laravel.log`.
5. **`App\Services\Core\Pattern\InterfaceFaceCade`**:
   - Entrypoint `static::execute($method, $payload, $async = false)` yang menentukan worker via `getBusinessClass()`.

### Fase C — Model Logging & Observer Wajib (`app/Models/` & `app/Observers/`) *(Selesai)*
1. Buat Model `App\Models\LogService` (`$table = 'log_services'`) dan `App\Models\LogModel` (`$table = 'log_models'`) pada koneksi `db_sdnprojectmanagement` (keduanya **tidak boleh** di-observe untuk mencegah *infinite loop*).
2. Buat `App\Traits\Auditable` untuk mencatat `old_values` & `new_values` (dengan masking field sensitif seperti `password`, `remember_token`) ke `log_models` + `PipelineContext::getTransactionId()`.
3. Buat Observer untuk setiap model yang ada:
   - `App\Observers\UserObserver`
   - `App\Observers\RoleObserver`
   - `App\Observers\PermissionObserver`
   - `App\Observers\PermissionModuleObserver`
4. Daftarkan seluruh Observer di `AppServiceProvider::boot()`.

### Fase D — CLI Suite `PipelineServices` (`app/Console/Commands/PipelineServices/`) *(Selesai)*
- `services:make-facecade-class {domain} {name}`
- `services:make-business-class {domain} {name}`
- `services:run-facecade {facade} {method} [--payload=] [--async]`
- `services:run-pipeline {worker} {method} [--payload=] [--async]`

### Fase E — Refactor Controller & Service Domain *(Master & Auth Selesai)*
1. **Modul Master (`app/Services/MasterServices/`)** *(Selesai)*:
   - `FaceCade/UserFacade` -> `BusinessClass/UserService` (`store`, `update`, `destroy`)
   - `FaceCade/RoleFacade` -> `BusinessClass/RoleService` (`store`, `update`, `destroy`, `storeRolePermission`)
   - `FaceCade/PermissionFacade` -> `BusinessClass/PermissionService` (`store`, `update`, `destroy`)
   - `FaceCade/PermissionModuleFacade` -> `BusinessClass/PermissionModuleService` (`store`, `update`, `destroy`)
2. **Modul Auth (`app/Services/AuthServices/`)** *(Selesai)*:
   - `FaceCade/AuthFacade` -> `BusinessClass/AuthService` (`login`, `logout`)
   - `FaceCade/PasswordRecoveryFacade` -> `BusinessClass/PasswordRecoveryService` (`resetPassword`)
3. **Modul Berikutnya (`Workspace`, `Monitoring`, `Setting`)**:
   - Setiap modul baru langsung dibangun menggunakan `FaceCade -> Process -> BusinessClass` + `Model` + `Observer`.

### Fase F — Pembaruan Standar `.agents/rules/` *(Selesai)*
- Aturan resmi **3-Tier Services Pipeline** dan **1 Model = 1 Observer** terdokumentasi di `.agents/rules/services_pipeline.md`.
