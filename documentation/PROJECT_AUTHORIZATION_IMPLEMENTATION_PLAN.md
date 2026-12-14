# Implementation Plan — Project-Level Workspace Authorization (Per-Project RBAC)

Dokumen ini merancang pemisahan **Autorisasi Level Project Workspace** pada setiap proyek di Kanban (`Kanban Project`, `Kanban Task`, `Teams`, `Documentation`, `Board`, dan `Setting`) agar berjalan terpisah dan saling melengkapi dengan **Autorisasi Level Aplikasi (Global Spatie RBAC)**.

---

## 1. Konsep Pemisahan 2 Lapisan Autorisasi

| Lapisan | Cakupan | Tabel Utama | Penanggung Jawab |
| :--- | :--- | :--- | :--- |
| **Lapis 1: Global RBAC (Aplikasi)** | Mengatur akses menu & modul aplikasi secara global | `app`, `module`, `permissions`, `roles`, `model_has_roles`, `role_has_permissions` | Spatie Middleware (`role_or_permission`) + `Gate::before` (`super admin`) |
| **Lapis 2: Project RBAC (Per-Project)** | Mengatur **proyek mana saja** yang boleh dilihat user & **aksi apa saja** di dalam tiap `project_id` | `workspace_project_roles`, `workspace_project_permissions`, `workspace_project_role_has_permissions`, `workspace_project_members` | `ProjectAuthorizationService` + Middleware `project.can` + Query Visibility Filter |

---

## 2. Entity Relationship Diagram (ERD Project Authorization)

```mermaid
erDiagram
    workspace_projects ||--o{ workspace_project_members : "memiliki anggota"
    users ||--o{ workspace_project_members : "tergabung"
    workspace_project_roles ||--o{ workspace_project_members : "menetapkan peran (project_role_id)"
    workspace_project_roles ||--o{ workspace_project_role_has_permissions : "memiliki izin"
    workspace_project_permissions ||--o{ workspace_project_role_has_permissions : "diberikan ke role"

    workspace_project_roles {
        bigint id PK
        nvarchar code UK
        nvarchar name
        nvarchar badge_class
        bit is_active
        datetime2 deleted_at
    }

    workspace_project_permissions {
        bigint id PK
        nvarchar slug UK
        nvarchar name
        nvarchar group_name
        nvarchar description
        datetime2 created_at
        datetime2 updated_at
        datetime2 deleted_at
    }

    workspace_project_role_has_permissions {
        bigint project_role_id FK
        bigint project_permission_id FK
    }

    workspace_project_members {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        bigint project_role_id FK
        nvarchar project_role
        nvarchar availability_status
    }
```

---

## 3. Skema Database & Seed SQL (`database/sql/`)

1. **DDL (`db_sdnprojectmanagement_project_auth_ddl.sql`)**:
   - Membuat tabel `dbo.workspace_project_permissions` (`id`, `slug` UNIQUE, `name`, `group_name`, `description`, `created_at`, `updated_at`, `deleted_at`).
   - Membuat tabel pivot `dbo.workspace_project_role_has_permissions` (`project_role_id`, `project_permission_id`, composite PK `(project_role_id, project_permission_id)`).
   - Menambahkan kolom `project_role_id BIGINT NULL` pada `dbo.workspace_project_members` dengan FK ke `dbo.workspace_project_roles(id)` (mempertahankan kolom string `project_role` untuk kompatibilitas mundur).
2. **Seed (`db_sdnprojectmanagement_project_auth_seed.sql`)**:
   - Daftar permission standar per project:
     - **Project**: `project.view`, `setting.manage`
     - **Task**: `task.view`, `task.create`, `task.update`, `task.move_status`, `task.delete`
     - **Documentation**: `doc.upload`, `doc.delete`
     - **Whiteboard**: `board.manage`
     - **Teams**: `team.manage`
   - Mapping awal `workspace_project_role_has_permissions`:
     - **Project Lead / Tech Lead**: seluruh permission.
     - **Backend / Frontend / Fullstack Developer**: `project.view`, `task.view`, `task.create`, `task.update`, `task.move_status`, `doc.upload`, `board.manage`.
     - **QA / Tester**: `project.view`, `task.view`, `task.update`, `task.move_status`, `doc.upload`.
     - **Viewer / Stakeholder**: `project.view`, `task.view`.
   - Backfill `workspace_project_members.project_role_id` berdasarkan kecocokan `project_role` dengan `workspace_project_roles.name`.

---

## 4. Arsitektur Backend (Model, Observer, Service, Middleware)

### A. Models & Observers
- **`App\Models\WorkspaceProjectPermission`** + **`WorkspaceProjectPermissionObserver`** (wajib `Auditable::recordModelAudit` + `validateDeleteSoft()` mengecek relasi aktif di `workspace_project_role_has_permissions`).
- **`App\Models\WorkspaceProjectRole`**: tambahkan relasi `permissions(): BelongsToMany`.
- **`App\Models\WorkspaceProjectMember`**: tambahkan relasi `role(): BelongsTo` ke `WorkspaceProjectRole` via `project_role_id`.
- Daftarkan observer baru di `AppServiceProvider::boot()`.

### B. `ProjectAuthorizationService` (`app/Services/WorkspaceServices/`)
Method utama:
1. **`getAccessibleProjectIds(User $user): ?array`**:
   - Jika `$user->hasRole('super admin')`, return `null` (akses semua proyek).
   - Selain itu, kembalikan array ID proyek dari `workspace_projects` di mana `lead_id = $user->id` **atau** user terdaftar pada `workspace_project_members`.
2. **`canPermissionInProject(User $user, int $projectId, string $permissionSlug): bool`**:
   - `super admin` atau `lead_id === $user->id` -> `true`.
   - Ambil membership di `workspace_project_members` (`project_id`, `user_id`), cek apakah `role->permissions` mengandung `$permissionSlug`.
3. **`getUserProjectPermissions(User $user, int $projectId): array`**:
   - Mengembalikan daftar slug izin user pada `$projectId` untuk kebutuhan rendering UI Blade/JS.

### C. Middleware `CheckProjectPermission` (alias: `project.can`)
- Didaftarkan di `bootstrap/app.php` sebagai `'project.can' => CheckProjectPermission::class`.
- Menentukan `$projectId` secara otomatis dari parameter request/route (`project_id`, route model `project`, `task->project_id`, `document->project_id`, `member->project_id`, `board` link).
- Jika user tidak memiliki izin pada proyek tersebut, kembalikan respons `403` (JSON untuk AJAX, abort/redirect error untuk request biasa).

### D. Filter Visibilitas Proyek pada Service Eksisting
- **`ProjectService::get_data()`**: membatasi daftar proyek dengan `whereIn('id', $accessibleIds)` jika non-`super admin`.
- **`TaskService::get_filters()` & `TaskService::get_timeline_events()`**: memastikan dropdown proyek, default `$selectedProject`, serta event Gantt/Calendar hanya memuat proyek yang dapat diakses user.
- **`TeamService::store()` / `update()`**: ikut mengisi `project_role_id` dari `workspace_project_roles` saat menambah/mengubah anggota tim proyek.

---

## 5. Manajemen Permission & Penyesuaian UI

1. **Kelola Izin Role Proyek (`ProjectRoleController` / `TeamsController`)**:
   - Menambahkan endpoint & modal/halaman checklist **Project Role Permissions** (`workspace.teams.update` / `super admin`) untuk mengatur `workspace_project_role_has_permissions` per role proyek (disimpan lewat `sync()` dan dicatat ke `log_models`).
2. **Penyesuaian UI `kanban-task` & `kanban-project`**:
   - `KanbanTaskController::index()` & `kanbanBoardAsync()` mengirim `$projectPermissions` ke view.
   - Tombol `+ New Task`, Edit/Delete Task, Drag & Drop status (`updateStatus`), Upload/Delete Dokumen, `+ Baru` / `Simpan` / Hapus Board, Kelola Anggota Tim (`#viewTeams`), dan simpan Setting (`#viewSetting`) hanya ditampilkan/diaktifkan sesuai `$projectPermissions`.

---

## 6. Tahapan Eksekusi Implementasi

| Tahap | Pekerjaan | Output |
| :--- | :--- | :--- |
| **Step 1 (Database Script)** | Buat DDL & Seed SQL untuk `workspace_project_permissions`, `workspace_project_role_has_permissions`, dan `project_role_id` | `database/sql/db_sdnprojectmanagement_project_auth_{ddl,seed}.sql` |
| **Step 2 (Model & Observer)** | Buat `WorkspaceProjectPermission` + Observer, update `WorkspaceProjectRole` & `WorkspaceProjectMember`, daftar di `AppServiceProvider` | `app/Models/*.php`, `app/Observers/*.php`, `AppServiceProvider.php` |
| **Step 3 (Service & Middleware)** | Buat `ProjectAuthorizationService` & middleware `project.can`, terapkan filter visibilitas di `ProjectService` & `TaskService` | `ProjectAuthorizationService.php`, `CheckProjectPermission.php`, `bootstrap/app.php`, `routes/web.php` |
| **Step 4 (UI Role Permissions)** | Tambah UI checklist permission untuk tiap `workspace_project_roles` + endpoint simpan | `ProjectRoleController.php` / `TeamService.php`, view modal/halaman |
| **Step 5 (Guard UI Kanban & Verifikasi)** | Terapkan `$projectPermissions` di `kanban-task` & `kanban-project`, uji dengan `php -l` & `php artisan view:cache` | `resources/views/workspace/kanban-task/*.blade.php`, `kanban-project/*.blade.php` |

---

## 7. Status Implementasi Selesai
Seluruh tahapan di atas telah diimplementasikan dan diverifikasi (`php -l` & `php artisan view:cache`):
- **SQL DDL & Seed**: `database/sql/db_sdnprojectmanagement_project_auth_ddl.sql` & `db_sdnprojectmanagement_project_auth_seed.sql`, mencakup penambahan tabel **`workspace_project_module`** dengan relasi **One-to-Many (`1:N`)** ke **`workspace_project_permissions`** (`project_module_id`).
- **Models & Observers**: `WorkspaceProjectModule` + `WorkspaceProjectModuleObserver`, `WorkspaceProjectPermission` + `WorkspaceProjectPermissionObserver`, relasi di `WorkspaceProjectRole` & `WorkspaceProjectMember`, terdaftar di `AppServiceProvider`.
- **Service, Middleware & Filters**: `ProjectAuthorizationService`, `CheckProjectPermission` (`project.can`), filter visibilitas proyek di `ProjectService` & `TaskService`, sinkronisasi `project_role_id` di `TeamService`, serta guard UI `$projectPermissions` di `KanbanTaskController` & `kanban-task/index.blade.php`.
- **UI Role & Permission Project**: Tersedia di tab **Role & Permission Project** pada `/workspace/kanban-project` dan modal **Project Role Permissions** pada `/workspace/teams` (`role_permissions_async.blade.php`), lengkap dengan DOM live search & multi-select checkbox filter Role dan Permission.
- **Penyelarasan 11 Module & Guard Penuh**: Seed dan `ProjectAuthorizationService::ALL_PERMISSIONS` diselaraskan ke 11 tab Kanban Task (`kanban-board`, `board-list-view`, `portofolio-dashboard`, `sprint-analytics`, `calendar-timeline`, `documentation`, `teams`, `board-whiteboard`, `setting`, `github-stream`, `overview`), guard diterapkan pada seluruh tab & partial `kanban-task`, `documentation` (`brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version`), serta dropdown `Kanban Task` & `Categories` di `sidebar.blade.php`.
- **Pembedaan Pesan Error 403 & UI Tambahan**: Pesan `403` dipisahkan menjadi `[Autorisasi Aplikasi]` (`bootstrap/app.php`) dan `[Autorisasi Project]` (`CheckProjectPermission.php`), `create_role_permission.blade.php` dikelompokkan per `App -> Module`, dan `workspace/messages` menggunakan Optimistic UI (`Pending -> Delivered -> Read`).
