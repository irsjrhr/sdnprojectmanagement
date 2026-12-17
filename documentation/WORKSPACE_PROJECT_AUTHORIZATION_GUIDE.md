# Materi Lengkap: Autorisasi Role & Permission Project Workspace

Dokumen ini menjelaskan konsep, struktur tabel database, alur eksekusi, daftar 11 module beserta 22 permission, serta panduan penggunaan **Project-Level Workspace Authorization** di SDN Project Management.

---

## 1. Pemisahan 2 Lapisan Autorisasi

Aplikasi memisahkan secara tegas antara **Autorisasi Level Aplikasi (Global RBAC)** dan **Autorisasi Level Project Workspace (Per-Project RBAC)**:

| Aspek | Autorisasi Level Aplikasi (Global RBAC) | Autorisasi Level Project Workspace (Per-Project RBAC) |
| :--- | :--- | :--- |
| **Tujuan** | Mengatur akses **menu, modul & fitur aplikasi** secara global untuk semua app | Mengatur **proyek mana saja** yang boleh dilihat user & **aksi/tab apa saja** di dalam tiap `project_id` (**khusus App Workspace**) |
| **Tabel Lookup** | `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `module`, `app` | `workspace_projects`, `workspace_project_model_has_role`, `workspace_project_roles`, `workspace_project_permissions`, `workspace_project_module`, `workspace_project_role_has_permission` |
| **Route Guard** | `->can('<app>.<module>.{action}')` / `->can('<app>.<module>.<feature>.{action}')` | `->middleware('project.can:<module>.{action}')` / `project.can:<module>.<feature>.{action}` (`CheckProjectPermission`) |
| **Jenis Format** | **Module Action** (`app.module.{action}`) & **Module Feature Action** (`app.module.feature.{action}`) | **Module Action** (`module.{action}`) & **Module Feature Action** (`module.feature.{action}`) |
| **Blade Directive** | `@can(...)`, `@role(...)` (Spatie) | `@canPermissionInProject('...' \| [...], $projectId)` |
| **Pesan Error 403** | `[Autorisasi Aplikasi] Anda tidak memiliki hak akses '<permission>' untuk tindakan ini.` | `[Autorisasi Project] Anda tidak memiliki hak akses '<slug>' pada proyek ini.` |
| **Bypass Otomatis** | Role global `super admin` (`Gate::before`) | Role global `super admin` **atau** `workspace_projects.lead_user_id == auth()->id()` |

---

## 2. Tabel Database Terkait (`db_sdnprojectmanagement`)

### Diagram Relasi (ERD)
```mermaid
erDiagram
    workspace_projects ||--o{ workspace_project_model_has_role : "memiliki anggota & role"
    users ||--o{ workspace_project_model_has_role : "tergabung sebagai"
    workspace_project_roles ||--o{ workspace_project_model_has_role : "menetapkan role (project_role_id)"
    workspace_project_roles ||--o{ workspace_project_role_has_permission : "memiliki izin"
    workspace_project_module ||--o{ workspace_project_permissions : "1:N (project_module_id)"
    workspace_project_permissions ||--o{ workspace_project_role_has_permission : "diberikan ke role"

    workspace_projects {
        bigint id PK
        nvarchar code UK
        nvarchar title
        bigint lead_user_id FK "Bypass penuh untuk Lead proyek"
        datetime2 deleted_at
    }

    workspace_project_roles {
        bigint id PK
        nvarchar code UK
        nvarchar name UK
        nvarchar badge_class
        bit is_active
        datetime2 deleted_at
    }

    workspace_project_module {
        bigint id PK
        nvarchar slug UK
        nvarchar name
        nvarchar icon
        int sort_order
        bit is_active
        datetime2 deleted_at
    }

    workspace_project_permissions {
        bigint id PK
        bigint project_module_id FK
        nvarchar slug UK
        nvarchar name
        nvarchar group_name
        nvarchar description
        datetime2 deleted_at
    }

    workspace_project_role_has_permission {
        bigint project_role_id FK
        bigint project_permission_id FK
    }

    workspace_project_model_has_role {
        bigint id PK
        bigint project_id FK
        bigint model_id FK "user_id"
        nvarchar model_type
        bigint project_role_id FK
        nvarchar availability_status
    }
```

### Penjelasan Masing-Masing Tabel
1. **`workspace_projects`**: Menyimpan data proyek. Kolom `lead_user_id` menandai penanggung jawab proyek yang otomatis mendapatkan visibilitas dan seluruh izin pada proyek tersebut.
2. **`workspace_project_roles`**: Master daftar peran di dalam proyek (mis. `Project Lead`, `Project Manager`, `Lead Backend`, `Frontend Developer`, `QA Engineer`, dll.).
3. **`workspace_project_module`**: Master daftar modul/tab di dalam proyek (11 tab pada Kanban Task), berelasi **One-to-Many (`1:N`)** ke `workspace_project_permissions` melalui `project_module_id`.
4. **`workspace_project_permissions`**: Master daftar izin aksi di tiap modul proyek (format `<module-slug>.<aksi>`).
5. **`workspace_project_role_has_permission`**: Tabel pivot yang memetakan izin apa saja yang dimiliki oleh setiap `workspace_project_roles`.
6. **`workspace_project_model_has_role`**: Menghubungkan `model_id` (`user_id`) ke `project_id` beserta peran proyeknya (`project_role_id` -> `workspace_project_roles.id`) dan `availability_status` (hasil konsolidasi `workspace_project_members`). Satu user yang sama dapat memiliki peran berbeda di proyek A dan proyek B.

*(Skrip SQL Server tersedia di `database/sql/03_project_authorization/db_sdnprojectmanagement_project_auth_ddl.sql`, `db_sdnprojectmanagement_project_auth_seed.sql`, dan `db_sdnprojectmanagement_consolidate_members_to_model_has_role_ddl.sql`).*

---

## 3. Daftar 11 Module & 22 Permission Project Workspace

| No | Module (`workspace_project_module`) | Slug Module | Daftar Permission (`workspace_project_permissions.slug`) | Fungsi Utama |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Kanban Board** | `kanban-board` | `kanban-board.view`, `kanban-board.create`, `kanban-board.update`, `kanban-board.move_status`, `kanban-board.delete` | Tampil tab `#viewBoard`, tambah/edit/hapus task, drag & drop / ubah status task |
| 2 | **Board & List View** | `board-list-view` | `board-list.view` | Tampil tab `#viewList` |
| 3 | **Portofolio Dashboard** | `portofolio-dashboard` | `dashboard.view` | Tampil tab `#viewPortfolio` |
| 4 | **Sprint Analytics** | `sprint-analytics` | `sprint-analytics.view` | Tampil tab `#viewSprintAnalytics` |
| 5 | **Calendar & Timeline** | `calendar-timeline` | `calendar-timeline.view`, `calendar-timeline.schedule` | Tampil tab `#viewTimeline`, ubah jadwal/prioritas timeline |
| 6 | **Documentation** | `documentation` | `documentation.view`, `documentation.upload`, `documentation.delete` | Tampil tab `#viewDocumentation`, upload/edit & hapus dokumen (termasuk BRD, FSD, PRD, ERD, Blueprints, Tracking Version) |
| 7 | **Teams** | `teams` | `teams.view`, `teams.manage` | Tampil tab `#viewTeams`, tambah/edit/hapus anggota proyek |
| 8 | **Board Whiteboard** | `board-whiteboard` | `board-whiteboard.view`, `board-whiteboard.manage` | Tampil tab `#viewWhiteboard`, buat/gambar/simpan/hapus board proyek |
| 9 | **Setting** | `setting` | `setting.view`, `setting.manage` | Tampil tab `#viewSetting`, kelola pengaturan proyek |
| 10 | **GitHub Stream** | `github-stream` | `github-stream.view`, `github-stream.sync` | Tampil tab `#viewGithub`, sinkronisasi GitHub stream |
| 11 | **Overview** | `overview` | `overview.view`, `overview.manage` | Tampil & kelola konten CMS tab `#viewOverview` |

---

## 4. Alur Kerja (Flow) Autorisasi Project

```text
Request User (Web / AJAX)
   │
   ▼
[1] Route [FE - PAGE] Guard (auth + ->can('<app>.<module>.<action>')) -> Cek akses Level Aplikasi
   │   └─ Gagal -> 403 "[Autorisasi Aplikasi] Anda tidak memiliki hak akses '<permission>' untuk tindakan ini."
   ▼
[2] Visibility Filter di Service & Sidebar
   │   └─ ProjectAuthorizationService::getAccessibleProjectIds($user)
   │      ├─ super admin -> null (akses semua proyek)
   │      └─ User biasa  -> Hanya proyek dimana user = lead_user_id ATAU ada di workspace_project_model_has_role
   ▼
[3] Route [FE - ASYNC] Guard (->middleware('project.can:<slug>')) -> Cek akses Level Project per partial
   │   └─ CheckProjectPermission mendukung multi-permission ('|') pada partial async Workspace/Documentation
   │      └─ Gagal -> 403 "[Autorisasi Project] Anda tidak memiliki hak akses '<slug>' pada proyek ini."
   ▼
[4] Route SECTION BE (api-data: auth saja) & Rendering JS
   │   └─ Tidak ada pengecekan autorisasi di kode JS (cukup cek DOM container) maupun route api-data
   ▼
[5] Blade UI & Directive (@canPermissionInProject + Labeling Role)
       └─ Header kanban-task menampilkan badge Role Anda (ProjectAuthorizationService::getUserProjectRoleInfo)
       └─ Top nav menampilkan 11 tab secara penuh (autorisasi per-tab terjadi di URL route [FE - ASYNC]);
          @canPermissionInProject hanya menyembunyikan tombol aksi yang tidak diizinkan
```

---

## 5. Panduan Penggunaan untuk Developer

### A. Di Blade View (`@canPermissionInProject`)
Directive didaftarkan di `AppServiceProvider::boot()` dan mendukung pengecekan **1 permission (`string`)** maupun **banyak permission (`array`)**:

```blade
{{-- 1. Cek satu permission --}}
@canPermissionInProject('kanban-board.create', $selectedProject?->id)
    <button class="btn btn-primary">Add Task</button>
@endcanPermissionInProject

{{-- 2. Cek banyak permission dengan logika OR (minimal salah satu dimiliki) --}}
@canPermissionInProject(['documentation.view', 'documentation.upload', 'documentation.delete'], $selectedProject?->id)
    <li class="nav-item">...</li>
@endcanPermissionInProject

{{-- 3. Cek banyak permission dengan logika AND (harus punya semua, parameter ke-3 = true) --}}
@canPermissionInProject(['kanban-board.update', 'kanban-board.delete'], $selectedProject?->id, true)
    ...
@endcanPermissionInProject
```

### B. Di PHP / Controller / Service (`User` & `ProjectAuthorizationService`)
```php
// Via model User
auth()->user()->canPermissionInProject($projectId, 'kanban-board.create');
auth()->user()->canPermissionInProject($projectId, ['teams.view', 'teams.manage']);

// Via service
app(\App\Services\WorkspaceServices\ProjectAuthorizationService::class)
    ->canPermissionInProject($user, $projectId, 'documentation.upload');
```

### C. Di Route (`routes/web.php`) & Rendering JS
```php
// SECTION FE -> [FE - PAGE] memakai fluent ->can(...)
Route::get('/workspace/kanban-task', [KanbanTaskController::class, 'index'])
    ->can('workspace.kanban-task.view')
    ->name('workspace.kanban-task');

// SECTION FE -> [FE - ASYNC] Workspace/Documentation memakai ->middleware('project.can:...')
Route::get('/workspace/kanban-task/setting-async', [KanbanTaskController::class, 'settingAsync'])
    ->middleware('project.can:setting.view')
    ->name('workspace.kanban-task.setting.async');

// SECTION BE -> Route mutasi api-data cukup di bawah auth, tanpa middleware permission
Route::post('/workspace/api-data/kanban-task', [KanbanTaskController::class, 'store'])
    ->name('workspace.kanban-task.store');
```
- **Catatan Pattern JS**: Pengecekan autorisasi level aplikasi maupun level project **tidak dilakukan di rendering JS** (`AppApi.loadHtml`, handler async, atau script view); JS hanya mengecek keberadaan container DOM (`$('#...').length`), sedangkan proteksi per-partial async ditangani server via `project.can:...` dan tombol aksi di Blade (`@can` & `@canPermissionInProject`).

### D. Pengaturan di UI Aplikasi & Tampilan Guard
- Buka **Workspace → Kanban Project → tab Role & Permission Project** (dijaga `@can('workspace.kanban-project.role-permission.view')` dan tombol simpan `@can('workspace.kanban-project.role-permission.manage')` / `workspace.teams.manage`; tombol proyek dijaga `@can('workspace.kanban-project.{create|update|delete}')`) atau **Workspace → Teams → tombol Project Role Permissions** untuk mengatur checklist izin setiap `workspace_project_roles`, lengkap dengan fitur **Live Search** dan **Multi-Select Checkbox Filter** (Role & Permission) berbasis DOM.
- Header `/workspace/kanban-task` menampilkan **labeling box `Role Anda`** (`ProjectAuthorizationService::getUserProjectRoleInfo()`) dan seluruh 11 section tab (`Kanban Board` via `kanban-task/kanban-board-async` -> `kanban_board_async.blade.php`, `Board & List View`, `Portofolio Dashboard` via `kanban-task/dashboard-async`, `Sprint Analytics`, `Calendar & Timeline`, `Documentation`, `Teams` via `teams-hub-async`, `Board Whiteboard` via `whiteboard-hub-async`, `Setting`, `GitHub Stream`, `Overview`) dimuat penuh secara asynchronous melalui route `[FE - ASYNC]` yang dilindungi `project.can:...`, serta menyinkronkan parameter URL `?tab=<async-route-slug>` (`kanban-board-async`, `board-list-async`, `dashboard-async`, `sprint-analytics`, `timeline-async`, `documentation-hub-async`, `teams-hub-async`, `whiteboard-hub-async`, `setting-async`, `github-async`, `overview-async`) lewat `history.replaceState`.
- Sementara itu, seluruh 5 section tab pada **Kanban Project** (`/workspace/kanban-project`) juga dimuat secara asynchronous melalui route `[FE - ASYNC]` dengan autorisasi level aplikasi (`->can('workspace.kanban-project.*')`): `kanban-board-async` (`kanban_board_async.blade.php` via `kanbanBoardAsync` -> `workspace.kanban-project.kanban-board.view`), `board-list-async` (`board_list_async.blade.php` -> `workspace.kanban-project.board-list.view`), `dashboard-async` (`kanban-project/dashboard_async.blade.php` -> `workspace.kanban-project.dashboard.view`), `timeline-async` (`timeline_async.blade.php` -> `workspace.kanban-project.calendar-timeline.view`), dan `role-permissions-async` (`role_permissions_hub_async.blade.php` -> `workspace.kanban-project.role-permission.view`).
- Penolakan akses halaman (`403`) menggunakan tampilan terstruktur beranimasi pada `resources/views/errors/403.blade.php` yang membedakan badge/keterangan `[Autorisasi Aplikasi]` dan `[Autorisasi Project]`.
- Navigasi sidebar (`resources/views/layouts/partials/sidebar.blade.php`) membungkus menu Workspace dengan `@can` level aplikasi, dan dropdown **Kanban Task** hanya menampilkan proyek yang dapat diakses oleh user.

---

## 6. Case Contoh Penggunaan: Autorisasi Aplikasi vs Autorisasi Project

### Case 1 — Autorisasi Aplikasi (Kanban Project: Global RBAC)
- **Konteks**: Mengatur akses user pada modul `/workspace/kanban-project` secara global (lintas seluruh proyek).
- **Implementasi Route (`routes/web.php`)**:
  ```php
  Route::get('/workspace/kanban-project/timeline-async', [KanbanProjectController::class, 'timelineAsync'])
      ->can('workspace.kanban-project.calendar-timeline.view')
      ->name('workspace.kanban-project.timeline.async');
  ```
- **Implementasi UI (`kanban-project/index.blade.php`)**:
  ```blade
  @can('workspace.kanban-project.create')
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">Add Project</button>
  @endcan
  ```
- **Perilaku**: Jika role global user (dari `roles` & `role_has_permissions`) tidak memiliki `workspace.kanban-project.calendar-timeline.view`, saat membuka tab **Calendar & Timeline** akan muncul error 403 `[Autorisasi Aplikasi] Anda tidak memiliki hak akses 'workspace.kanban-project.calendar-timeline.view' untuk tindakan ini.`.

### Case 2 — Autorisasi Project (Kanban Task: Per-Project RBAC)
- **Konteks**: User A tergabung di **Project #4** sebagai `QA Engineer` dan di **Project #7** sebagai `Project Manager`.
- **Implementasi Route (`routes/web.php`)**:
  ```php
  Route::get('/workspace/kanban-task/board-list-async', [KanbanTaskController::class, 'boardListAsync'])
      ->middleware('project.can:board-list.view')
      ->name('workspace.kanban-task.board-list.async');

  Route::get('/workspace/kanban-task/dashboard-async', [KanbanTaskController::class, 'dashboardAsync'])
      ->middleware('project.can:dashboard.view')
      ->name('workspace.kanban-task.dashboard.async');
  ```
- **Implementasi UI (`kanban-task/kanban_board_async.blade.php`)**:
  ```blade
  @canPermissionInProject('kanban-board.create', $selectedProject?->id)
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">+ New Task</button>
  @endcanPermissionInProject
  ```
- **Perilaku**: Jika pada **Project #4** role `QA Engineer` dicabut izin `dashboard.view`-nya di **Role & Permission Project**, maka saat User A membuka tab **Portofolio Dashboard** di `?project_id=4`, server mengembalikan 403 `[Autorisasi Project] Anda tidak memiliki hak akses 'dashboard.view' pada proyek ini.`, sedangkan di **Project #7** (sebagai `Project Manager`) User A tetap dapat mengaksesnya penuh.
