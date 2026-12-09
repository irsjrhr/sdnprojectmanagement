# Materi Lengkap: Autorisasi Role & Permission Project Workspace

Dokumen ini menjelaskan konsep, struktur tabel database, alur eksekusi, daftar 11 module beserta 22 permission, serta panduan penggunaan **Project-Level Workspace Authorization** di SDN Project Management.

---

## 1. Pemisahan 2 Lapisan Autorisasi

Aplikasi memisahkan secara tegas antara **Autorisasi Level Aplikasi (Global RBAC)** dan **Autorisasi Level Project Workspace (Per-Project RBAC)**:

| Aspek | Autorisasi Level Aplikasi (Global RBAC) | Autorisasi Level Project Workspace (Per-Project RBAC) |
| :--- | :--- | :--- |
| **Tujuan** | Mengatur akses **menu & modul aplikasi** secara global | Mengatur **proyek mana saja** yang boleh dilihat user & **aksi/tab apa saja** di dalam tiap `project_id` |
| **Tabel Utama** | `app`, `module`, `permissions`, `roles`, `model_has_roles`, `role_has_permissions` | `workspace_project_roles`, `workspace_project_module`, `workspace_project_permissions`, `workspace_project_role_has_permissions`, `workspace_project_members` |
| **Middleware** | `role_or_permission:super admin\|<app>.<module>.<fiture>` | `project.can:<module>.<action>` (`CheckProjectPermission`) |
| **Blade Directive** | `@can(...)`, `@role(...)` (Spatie) | `@canPermissionInProject('...' \| [...], $projectId)` |
| **Pesan Error 403** | `[Autorisasi Aplikasi] Anda tidak memiliki hak akses untuk tindakan ini.` | `[Autorisasi Project] Anda tidak memiliki hak akses '<slug>' pada proyek ini.` |
| **Bypass Otomatis** | Role global `super admin` (`Gate::before`) | Role global `super admin` **atau** `workspace_projects.lead_user_id == auth()->id()` |

---

## 2. Tabel Database Terkait (`db_sdnprojectmanagement`)

### Diagram Relasi (ERD)
```mermaid
erDiagram
    workspace_projects ||--o{ workspace_project_members : "memiliki anggota"
    users ||--o{ workspace_project_members : "tergabung sebagai"
    workspace_project_roles ||--o{ workspace_project_members : "menetapkan role (project_role_id)"
    workspace_project_roles ||--o{ workspace_project_role_has_permissions : "memiliki izin"
    workspace_project_module ||--o{ workspace_project_permissions : "1:N (project_module_id)"
    workspace_project_permissions ||--o{ workspace_project_role_has_permissions : "diberikan ke role"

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

### Penjelasan Masing-Masing Tabel
1. **`workspace_projects`**: Menyimpan data proyek. Kolom `lead_user_id` menandai penanggung jawab proyek yang otomatis mendapatkan visibilitas dan seluruh izin pada proyek tersebut.
2. **`workspace_project_roles`**: Master daftar peran di dalam proyek (mis. `Project Lead`, `Project Manager`, `Lead Backend`, `Frontend Developer`, `QA Engineer`, dll.).
3. **`workspace_project_module`**: Master daftar modul/tab di dalam proyek (11 tab pada Kanban Task), berelasi **One-to-Many (`1:N`)** ke `workspace_project_permissions` melalui `project_module_id`.
4. **`workspace_project_permissions`**: Master daftar izin aksi di tiap modul proyek (format `<module-slug>.<aksi>`).
5. **`workspace_project_role_has_permissions`**: Tabel pivot yang memetakan izin apa saja yang dimiliki oleh setiap `workspace_project_roles`.
6. **`workspace_project_members`**: Menghubungkan `user_id` ke `project_id` beserta peran proyeknya (`project_role_id` -> `workspace_project_roles.id`). Satu user yang sama dapat memiliki peran berbeda di proyek A dan proyek B.

*(Skrip SQL Server tersedia di `database/sql/db_sdnprojectmanagement_project_auth_ddl.sql` dan `database/sql/db_sdnprojectmanagement_project_auth_seed.sql`).*

---

## 3. Daftar 11 Module & 22 Permission Project Workspace

| No | Module (`workspace_project_module`) | Slug Module | Daftar Permission (`workspace_project_permissions.slug`) | Fungsi Utama |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Kanban Board** | `kanban-board` | `kanban-board.view`, `kanban-board.create`, `kanban-board.update`, `kanban-board.move_status`, `kanban-board.delete` | Tampil tab `#viewBoard`, tambah/edit/hapus task, drag & drop / ubah status task |
| 2 | **Board & List View** | `board-list-view` | `board-list-view.view` | Tampil tab `#viewList` |
| 3 | **Portofolio Dashboard** | `portofolio-dashboard` | `portofolio-dashboard.view` | Tampil tab `#viewPortfolio` |
| 4 | **Sprint Analytics** | `sprint-analytics` | `sprint-analytics.view` | Tampil tab `#viewSprintAnalytics` |
| 5 | **Calendar & Timeline** | `calendar-timeline` | `calendar-timeline.view`, `calendar-timeline.schedule` | Tampil tab `#viewTimeline`, ubah jadwal/prioritas timeline |
| 6 | **Documentation** | `documentation` | `documentation.view`, `documentation.upload`, `documentation.delete` | Tampil tab `#viewDocumentation`, upload/edit & hapus dokumen (termasuk BRD, FSD, PRD, ERD, Blueprints, Tracking Version) |
| 7 | **Teams** | `teams` | `teams.view`, `teams.manage` | Tampil tab `#viewTeams`, tambah/edit/hapus anggota proyek |
| 8 | **Board Whiteboard** | `board-whiteboard` | `board-whiteboard.view`, `board-whiteboard.manage` | Tampil tab `#viewWhiteboard`, buat/gambar/simpan/hapus board proyek |
| 9 | **Setting** | `setting` | `setting.view`, `setting.manage` | Tampil tab `#viewSetting`, kelola pengaturan proyek |
| 10 | **GitHub Stream** | `github-stream` | `github-stream.view`, `github-stream.sync` | Tampil tab `#viewGithub`, sinkronisasi GitHub stream |
| 11 | **Overview** | `overview` | `overview.view` | Tampil tab `#viewOverview` |

---

## 4. Alur Kerja (Flow) Autorisasi Project

```text
Request User (Web / AJAX)
   │
   ▼
[1] Spatie Middleware (auth + role_or_permission) -> Cek akses Level Aplikasi
   │   └─ Gagal -> 403 "[Autorisasi Aplikasi] Anda tidak memiliki hak akses untuk tindakan ini."
   ▼
[2] Visibility Filter di Service & Sidebar
   │   └─ ProjectAuthorizationService::getAccessibleProjectIds($user)
   │      ├─ super admin -> null (akses semua proyek)
   │      └─ User biasa  -> Hanya proyek dimana user = lead_user_id ATAU ada di workspace_project_members
   ▼
[3] Route Mutation Guard (Middleware: project.can:<slug>)
   │   └─ CheckProjectPermission mengekstrak project_id dari query/input/model (task, document, member, board)
   │      └─ Gagal -> 403 "[Autorisasi Project] Anda tidak memiliki hak akses '<slug>' pada proyek ini."
   ▼
[4] Blade UI & Directive (@canPermissionInProject)
       └─ ProjectAuthorizationService::getUserProjectPermissions($user, $projectId) (di-cache per request)
          └─ Menyembunyikan tab navigasi & tombol aksi yang tidak diizinkan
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

### C. Di Route (`routes/web.php`)
```php
Route::post('/kanban-task', [KanbanTaskController::class, 'store'])
    ->middleware(['role_or_permission:super admin|workspace.kanban-task.create', 'project.can:kanban-board.create'])
    ->name('kanban-task.store');
```

### D. Pengaturan di UI Aplikasi
- Buka **Workspace → Kanban Project → tab Role & Permission Project** (atau **Workspace → Teams → tombol Project Role Permissions**) untuk mengatur checklist izin setiap `workspace_project_roles`, lengkap dengan fitur **Live Search** dan **Multi-Select Checkbox Filter** (Role & Permission) berbasis DOM.
