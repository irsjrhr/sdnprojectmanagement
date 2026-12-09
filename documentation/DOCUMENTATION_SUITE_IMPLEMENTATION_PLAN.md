# Implementation Plan — Documentation Suite (Wave 2D: BRD, FSD, PRD, ERD, Blueprints & Tracking Version)

Dokumen ini menjadi rencana implementasi spesifik untuk mengubah seluruh fitur di grup `/workspace/documentation/*` (yang saat ini memakai `localStorage` di `doc-tracker.js` dan `tracking-version.js`) menjadi fitur dinamis berbasis **`db_sdnprojectmanagement`** sesuai standar proyek (**3-Tier Services Pipeline**, **0-Query Controller**, **Model Observer + Dual Audit**, **Route `[FE]`/`[BE - SERVICE]` (`api-data`)**, dan **RBAC `workspace.documentation.<type>.<view|manage>`**).

---

## 1. Cakupan Fitur & Pemetaan Permission

| No | Menu | `doc_type` | Route FE (`GET`) | Permission View / Manage |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **BRD Master List** | `BRD` | `/workspace/documentation/brd` | `workspace.documentation.brd.{view, manage}` |
| 2 | **FSD Master List** | `FSD` | `/workspace/documentation/fsd` | `workspace.documentation.fsd.{view, manage}` |
| 3 | **PRD Master List** | `PRD` | `/workspace/documentation/prd` | `workspace.documentation.prd.{view, manage}` |
| 4 | **ERD Master List** | `ERD` | `/workspace/documentation/erd` | `workspace.documentation.erd.{view, manage}` |
| 5 | **Blueprints List** | `Blueprint` | `/workspace/documentation/blueprints` | `workspace.documentation.blueprints.{view, manage}` |
| 6 | **Tracking Version** | *Semua Tipe* | `/workspace/documentation/tracking-version` | `workspace.documentation.tracking-version.{view, manage}` |

---

## 2. Entity Relationship Diagram (ERD Documentation Suite)

```mermaid
erDiagram
    workspace_projects ||--o{ workspace_documents : "memiliki dokumen"
    users ||--o{ workspace_documents : "penulis (author_id)"
    workspace_documents ||--o{ workspace_document_versions : "memiliki riwayat versi"
    users ||--o{ workspace_document_versions : "merilis (released_by)"

    workspace_documents {
        bigint id PK
        bigint project_id FK
        nvarchar doc_type
        nvarchar doc_code UK
        nvarchar title
        nvarchar description
        nvarchar latest_version
        nvarchar status
        nvarchar file_name
        nvarchar file_path
        nvarchar file_size
        nvarchar content_json
        bigint author_id FK
        datetime2 created_at
        datetime2 updated_at
        datetime2 deleted_at
    }

    workspace_document_versions {
        bigint id PK
        bigint document_id FK
        nvarchar version
        nvarchar revision_title
        nvarchar changelog
        nvarchar checksum_sha256
        nvarchar file_name
        nvarchar file_path
        nvarchar file_size
        bit is_latest
        nvarchar snapshot_json
        bigint released_by FK
        datetime2 released_at
    }
```

> **Penyesuaian DDL Tambahan (SQL Server)**: Tabel dasar `dbo.workspace_documents` & `dbo.workspace_document_versions` sudah tercantum di `db_sdnprojectmanagement_workspace_ddl.sql`. Untuk mendukung fitur upload PDF/dokumen dan metadata `sha256` dari mockup `doc-tracker.js`, disiapkan skrip `ALTER TABLE` terpisah (`db_sdnprojectmanagement_documentation_alter.sql`) guna menambahkan `description`, `file_name`, `file_path`, `file_size`, `revision_title`, `checksum_sha256`, dan `is_latest`.

---

## 3. Functional Specification (FSD) & Arsitektur 3-Tier

### A. Tier 3: `DocumentFacade` & `DocumentService` (`app/Services/WorkspaceServices/`)
Seluruh method 0-parameter membaca `$this->getPayloadValue(...)`:
1. **`get_filters()`** (`recordLog: false`): Memuat daftar `WorkspaceProject` untuk dropdown filter proyek dan modal upload/bump version.
2. **`get_data()`** (`recordLog: false`):
   - Parameter payload: `doc_type` (`BRD`/`FSD`/`PRD`/`ERD`/`Blueprint`/kosong untuk semua), `project_id`, `status`, `search`, `sort` (`newest`, `oldest`, `title`), `per_page`.
   - Mengembalikan list dokumen terpaginasi beserta `with(['project', 'author', 'versions.releaser'])`.
3. **`get_tracking_timeline()`** (`recordLog: false`):
   - Mengembalikan seluruh dokumen beserta pohon revisi (`versions`) dan statistik ringkasan untuk halaman **Tracking Version** (`/workspace/documentation/tracking-version`).
4. **`store()`** (`recordLog: true`):
   - Membuat record baru di `workspace_documents` (`doc_code` unik otomatis mis. `DOC-BRD-001` jika kosong), menyimpan file PDF/dokumen ke `storage/app/public/workspace-docs/`, menghitung SHA-256 hash, dan membuat versi awal (`v1.0.0`) di `workspace_document_versions` (`is_latest = true`).
5. **`update()`** (`recordLog: true`):
   - Memperbarui metadata dokumen (`title`, `description`, `project_id`, `status`).
6. **`bumpVersion()`** (`recordLog: true`):
   - Mendukung increment semantic version (`major` / `minor` / `patch` atau custom tag) sesuai modal di `tracking-version.js`, menonaktifkan `is_latest` pada versi sebelumnya, menyisipkan baris baru ke `workspace_document_versions`, dan meng-update `latest_version` + metadata file pada `workspace_documents`.
7. **`destroy()`** (`recordLog: true`):
   - Soft Delete dokumen (dijaga `WorkspaceDocumentObserver::validateDeleteSoft()` jika perlu konfirmasi/kebijakan penghapusan versi).

### B. Controllers (0-Query HTTP Interface) & Routes (`routes/web.php`)
- **6 Controller FE/BE**: `BrdController`, `FsdController`, `PrdController`, `ErdController`, `BlueprintsController`, dan `TrackingVersionController`.
- **Pemisahan Route `[FE]` vs `[BE - SERVICE]`**:
  - `[FE]`:
    - `GET /workspace/documentation/{type}` (`index`) & `GET /workspace/documentation/{type}/async` (`indexAsync`) → `role_or_permission:super admin|workspace.documentation.{type}.view`.
    - `GET /workspace/documentation/tracking-version` & `/async` → `role_or_permission:super admin|workspace.documentation.tracking-version.view`.
  - `[BE - SERVICE]` (`Route::prefix('api-data/documentation')`):
    - `POST /workspace/api-data/documentation/{type}` (`store`)
    - `PUT /workspace/api-data/documentation/{document}` (`update`)
    - `POST /workspace/api-data/documentation/{document}/bump-version` (`bumpVersion`)
    - `DELETE /workspace/api-data/documentation/{document}` (`destroy`)
    - Masing-masing dilindungi `role_or_permission:super admin|workspace.documentation.{type}.manage`.

### C. Frontend View (`index.blade.php` & `index_async.blade.php`)
- Mengganti ketergantungan `localStorage` di `doc-tracker.js` & `tracking-version.js` dengan `AppApi.loadHtml(...)` untuk tabel/timeline async serta `FormData` AJAX via `AppApi.request(...)` untuk upload file dokumen dan *version bump*.
- Menggunakan partial view reusable (mis. `workspace/documentation/_partials/doc_list_async.blade.php`) agar 5 halaman (`brd`, `fsd`, `prd`, `erd`, `blueprints`) tidak menduplikasi markup tabel & modal.

---

## 4. Flowchart Alur Documentation & Version Control

```mermaid
flowchart TD
    A["User buka halaman /workspace/documentation/{type}<br/>(Cek permission workspace.documentation.{type}.view)"] --> B["AppApi.loadHtml -> get_data()<br/>(recordLog: false)"]
    B --> C{"Aksi User?"}
    C -->|"Upload Dokumen Baru"| D["POST /workspace/api-data/documentation/{type}<br/>(Cek permission .manage)"]
    D --> E["DocumentService::store()<br/>Simpan file + hash SHA-256 + insert v1.0.0"]
    C -->|"Bump Semantic Version"| F["POST /workspace/api-data/documentation/{id}/bump-version"]
    F --> G["DocumentService::bumpVersion()<br/>Set is_latest lama = 0, insert versi baru, update latest_version"]
    C -->|"Hapus Dokumen"| H["DELETE /workspace/api-data/documentation/{id}"]
    H --> I["WorkspaceDocumentObserver::deleting()<br/>validateDeleteSoft() & Soft Delete"]
    E --> J["Tercatat di log_services & log_models"]
    G --> J
    I --> J
    J --> K["Toast Sukses + Refresh Async List/Timeline"]
```

---

## 5. Tahapan Eksekusi Implementasi

| Tahap | Deskripsi Pekerjaan | Output |
| :--- | :--- | :--- |
| **Step 1 (Database Script)** | Tambah kolom file/hash & seed data awal dokumen (tanpa eksekusi otomatis ke SQL Server) | `db_sdnprojectmanagement_documentation_alter.sql`, `db_sdnprojectmanagement_documentation_seed.sql` |
| **Step 2 (Model & 3-Tier Service)** | Update `WorkspaceDocument` & `WorkspaceDocumentVersion`, buat `DocumentFacade` & `DocumentService` | `app/Services/WorkspaceServices/{FaceCade/DocumentFacade,BusinessClass/DocumentService}.php` |
| **Step 3 (Controllers & Routes)** | Refaktor 6 Controller Documentation (0-Query + `crudResponse`) & update `routes/web.php` (`[FE]` + `api-data`) | `app/Http/Controllers/Workspace/Documentation/*.php`, `routes/web.php` |
| **Step 4 (Views Async & AJAX Upload)** | Buat shared partial `_partials/` + update `brd`, `fsd`, `prd`, `erd`, `blueprints`, dan `tracking-version` | `resources/views/workspace/documentation/**/*.blade.php` |

---

## 6. Status Implementasi Selesai (Wave 2D + Project Whiteboard)
Seluruh cakupan Documentation Suite sudah terhubung penuh ke `db_sdnprojectmanagement`:
- **Service & Facade**: `DocumentFacade` & `DocumentService` (`get_filters`, `get_data`, `get_category_data`, `get_versions`, `store`, `update`, `destroy`, `bumpVersion`), serta `BoardService::get_data()` dengan dukungan filter `project_id`.
- **Controllers**: `BaseDocCategoryController` (abstrak) di-extend oleh `FsdController`, `PrdController`, `ErdController`, `BlueprintsController`; `BrdController` dan `TrackingVersionController` (Matrix & Tree view + KPI + Semantic Bump).
- **Views & Shared Partials**: `resources/views/workspace/documentation/partials/category_{shell,async,scripts}.blade.php` dipakai oleh `fsd`, `prd`, `erd`, `blueprints`; `tracking-version/{index,index_async}.blade.php` disesuaikan dengan template `TrackingVersion.php` (header gradasi, 4 KPI cards, filter pill kategori + proyek + pencarian, tab Matrix & Tree, modal Release New Version & Version Details).
- **Integrasi Whiteboard di Kanban Task**: `KanbanTaskController::boardsAsync()` + `resources/views/workspace/kanban-task/boards_async.blade.php` + tombol `+ Baru`, **Simpan**, dan **Buka** langsung di kanvas `#projTaskWhiteboardCanvas` (kanvas di atas, daftar board proyek di bawah).
