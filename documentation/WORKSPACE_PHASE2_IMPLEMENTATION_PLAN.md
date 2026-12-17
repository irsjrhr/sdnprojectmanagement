# Implementation Plan Fase 2 — Modul Workspace (`SDN Project Management`)

Dokumen ini menjadi panduan teknis dan fungsional untuk mengubah seluruh mockup pada modul **Workspace** (`/workspace/*`) menjadi fitur dinamis berbasis database **`db_sdnprojectmanagement`** dengan menerapkan standar resmi proyek (**3-Tier Services Pipeline**, **0-Query Controller**, **Model Observer + Dual Logging**, **Route `[FE]`/`[BE - SERVICE]` (`api-data`)**, **Full AJAX CRUD `AppApi`**, dan **RBAC `workspace.<module.slug>.<fiture>`**).

---

## 1. Inventaris Mockup & Pemetaan Module Workspace
Berdasarkan audit seluruh view (`resources/views/workspace/**`) dan script (`public/assets/js/*.js`), modul Workspace terdiri dari **11 Module** dan **16 Halaman**:

| No | Module (`dbo.module`) | Route FE (`GET`) | Sumber Mockup JS/Blade | Entitas Utama |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `dashboard` | `/workspace/dashboard` | `workspace/dashboard/index.blade.php` | Agregasi `workspace_projects`, `workspace_project_tasks`, `workspace_project_sla_tier` |
| 2 | `kanban-project` | `/workspace/kanban-project` | `kanban-project.js` (`DEFAULT_PROJECTS`) | `workspace_projects`, `workspace_project_members` |
| 3 | `kanban-task` | `/workspace/kanban-task` | `kanban-project.js` (`tasks[]`) | `workspace_project_tasks` |
| 4 | `calendar-timeline` | `/workspace/calendar-timeline` | `calendar-timeline.js` | Query jadwal `workspace_projects` & `workspace_project_tasks` (`start_date`, `due_date`) |
| 5 | `teams` | `/workspace/teams` | `workspace/teams/index.blade.php` | `users` + `roles` + `workspace_project_members` |
| 6 | `sla` | `/workspace/sla` | `sla.js` (`DEFAULT_SLA_POLICIES`) | `workspace_project_sla_tier` + kalkulasi deadline `workspace_project_tasks` |
| 7 | `board` | `/workspace/board` | `board.js` (`INITIAL_BOARDS`) | `workspace_boards`, `workspace_project_boards` |
| 8 | `messages` | `/workspace/messages` | `messages.js` (`conversationData`) | `workspace_messages` |
| 9 | `category-status` | `/workspace/category-status` | `category-status.js` | Filter lintas status (`todo`, `in-progress`, `review`, `completed`) pada `workspace_project_tasks` |
| 10 | `setting` | `/workspace/setting` | `workspace/setting/index.blade.php` | `workspace_settings` (`general`, `notifications`, `api_keys`, `security`) |
| 11 | `documentation` | `/workspace/documentation/*` | `doc-tracker.js`, `tracking-version.js` | `workspace_documents`, `workspace_document_versions` |

---

## 2. Entity Relationship Diagram (ERD Fase 2)

```mermaid
erDiagram
    users ||--o{ workspace_projects : "memimpin (lead_user_id)"
    users ||--o{ workspace_project_members : "tergabung"
    workspace_projects ||--o{ workspace_project_members : "beranggotakan"

    workspace_projects ||--o{ workspace_project_tasks : "memiliki"
    users ||--o{ workspace_project_tasks : "ditugaskan (assignee_id)"

    workspace_projects ||--o{ workspace_project_sla_tier : "target SLA"

    users ||--o{ workspace_boards : "membuat (created_by)"
    workspace_boards ||--o{ workspace_project_boards : "ditautkan"
    workspace_projects ||--o{ workspace_project_boards : "terhubung"
    workspace_project_tasks ||--o{ workspace_project_boards : "terhubung"

    users ||--o{ workspace_messages : "mengirim (sender_id)"
    users ||--o{ workspace_messages : "menerima (receiver_id)"
    workspace_project_tasks ||--o{ workspace_messages : "referensi (task_id)"

    workspace_projects ||--o{ workspace_documents : "memiliki"
    workspace_documents ||--o{ workspace_document_versions : "riwayat versi"
    users ||--o{ workspace_document_versions : "merilis (released_by)"

    users ||--o{ workspace_settings : "mengubah (updated_by)"

    workspace_projects {
        bigint id PK
        nvarchar code UK
        nvarchar title
        nvarchar domain
        nvarchar description
        nvarchar category
        nvarchar badge_class
        nvarchar icon
        nvarchar status
        tinyint progress
        nvarchar priority
        bigint lead_user_id FK
        date start_date
        date due_date
        datetime2 created_at
        datetime2 updated_at
        datetime2 deleted_at
    }

    workspace_project_members {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        nvarchar project_role
        nvarchar availability_status
        datetime2 created_at
        datetime2 updated_at
    }

    workspace_project_tasks {
        bigint id PK
        bigint project_id FK
        nvarchar task_code UK
        nvarchar title
        nvarchar description
        nvarchar status
        nvarchar priority
        bigint assignee_id FK
        decimal estimate_hours
        date start_date
        date due_date
        nvarchar tags
        nvarchar subtasks_json
        tinyint progress
        int sort_order
        datetime2 created_at
        datetime2 updated_at
        datetime2 deleted_at
    }

    workspace_project_sla_tier {
        bigint id PK
        bigint project_id FK
        nvarchar priority
        int target_hours
        int at_risk_threshold_hours
        decimal target_compliance_pct
        datetime2 created_at
        datetime2 updated_at
    }

    workspace_boards {
        bigint id PK
        nvarchar code UK
        nvarchar name
        nvarchar description
        nvarchar bg_pattern
        nvarchar sticky_notes_json
        nvarchar drawings_json
        bigint created_by FK
        datetime2 created_at
        datetime2 updated_at
        datetime2 deleted_at
    }

    workspace_project_boards {
        bigint id PK
        bigint board_id FK
        bigint project_id FK
        bigint task_id FK
    }

    workspace_messages {
        bigint id PK
        bigint sender_id FK
        bigint receiver_id FK
        bigint project_id FK
        bigint task_id FK
        nvarchar body
        datetime2 read_at
        datetime2 created_at
    }

    workspace_documents {
        bigint id PK
        bigint project_id FK
        nvarchar doc_type
        nvarchar doc_code UK
        nvarchar title
        nvarchar latest_version
        nvarchar status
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
        nvarchar changelog
        nvarchar snapshot_json
        bigint released_by FK
        datetime2 released_at
    }

    workspace_settings {
        bigint id PK
        nvarchar setting_group
        nvarchar setting_key UK
        nvarchar setting_value
        bigint updated_by FK
        datetime2 updated_at
    }
```

> **Catatan Standar Model & Observer**: Seluruh tabel bisnis di atas menggunakan `SoftDeletes` (`deleted_at` untuk entity utama), wajib memiliki `{Model}Observer` terdaftar di `AppServiceProvider::boot()`, menerapkan `validateDeleteSoft()`, dan mencatat audit ke `log_models` melalui `Auditable::recordModelAudit()`.

---

## 3. Functional Specification Document (FSD Fase 2)

### A. Project & Task Execution (`kanban-project`, `kanban-task`, `category-status`, `calendar-timeline`)
1. **Kanban Project** (`Workspace\KanbanProjectController`, `ProjectFacade` -> `ProjectService`)
   - **FE**: `GET /workspace/kanban-project` (`workspace.kanban-project.view`) & `GET /workspace/kanban-project/async`.
   - **BE**: `POST/PUT/DELETE /workspace/api-data/kanban-project` (`create`, `update`, `delete`), plus drag-and-drop status column (`PATCH /workspace/api-data/kanban-project/{project}/status`).
   - Progress proyek dihitung otomatis dari persentase `workspace_project_tasks` berstatus `completed`.
2. **Kanban Task** (`Workspace\KanbanTaskController`, `TaskFacade` -> `TaskService`)
   - **FE**: `GET /workspace/kanban-task` (`workspace.kanban-task.view`) dengan filter `?project={id}` & `GET /workspace/kanban-task/kanban-board-async`.
   - **BE**: `POST/PUT/DELETE /workspace/api-data/kanban-task` + perpindahan kolom status (`todo` -> `in-progress` -> `review` -> `completed`).
3. **Category Status** (`Workspace\CategoryStatusController`)
   - Menampilkan seluruh task lintas proyek dengan tab filter status (`all`, `todo`, `in-progress`, `review`, `completed`), filter project, filter priority, dan search secara async (`get_data`).
4. **Calendar & Timeline** (`Workspace\CalendarTimelineController`)
   - Membaca rentang `start_date`–`due_date` dari `workspace_projects` & `workspace_project_tasks` melalui `get_timeline_events()` (`recordLog: false`) untuk dirender pada kalender & Gantt timeline.

### B. Governance, Collaboration & Analytics (`dashboard`, `teams`, `sla`, `board`, `messages`, `setting`)
5. **Workspace Dashboard** (`Workspace\DashboardController`)
   - KPI agregasi proyek aktif, task selesai, kepatuhan SLA, dan grafik **Chart.js** (progress proyek, beban task per status & priority) via `get_data()` (`recordLog: false`).
6. **Teams** (`Workspace\TeamsController`, `TeamFacade` -> `TeamService`)
   - Menampilkan daftar member dari `users` + `roles` + assignment `workspace_project_members`, lengkap dengan filter role & status ketersediaan (`online`, `busy`, `offline`).
7. **SLA Tracker** (`Workspace\SlaController`, `SlaFacade` -> `SlaService`)
   - Mengganti `localStorage` (`kanban_sla_policies`) di `sla.js` dengan `workspace_project_sla_tier` (`Urgent 24h`, `High 72h`, `Medium 168h`, `Normal 336h`, threshold `at_risk`), kalkulasi countdown deadline task, dan notifikasi risiko pelanggaran SLA.
8. **Whiteboard Studio** (`Workspace\BoardController`, `BoardFacade` -> `BoardService`)
   - Mengganti `localStorage` (`sdn_syncboard_whiteboards`) di `board.js` dengan `workspace_boards` + `workspace_project_boards` (save/load sticky notes & vector drawings JSON + relasi ke project/task).
9. **Messages** (`Workspace\MessagesController`, `MessageFacade` -> `MessageService`)
   - Mengganti `conversationData` statis di `messages.js` dengan percakapan real-time polling/async antar user (`workspace_messages`) beserta lampiran referensi kode task (`task_id`).
10. **Workspace Setting** (`Workspace\SettingController`, `WorkspaceSettingFacade` -> `WorkspaceSettingService`)
    - Menyimpan konfigurasi per tab (`general`, `notifications`, `api_keys`, `security`) ke `workspace_settings` melalui AJAX `AppApi.put`.

### C. Documentation & Version Control (`documentation/*`)
11. **Documentation, Unified CMS Studio, Templates, Comments & Tracking Version** (`BrdController`, `FsdController`, `PrdController`, `ErdController`, `BlueprintsController`, `TrackingVersionController`, `DocumentTemplateController`, `DocumentCommentController`, `CmsController` + `DocumentFacade` / `DocumentTemplateFacade` / `DocumentCommentFacade` / `CmsFacade`)
    - Mengelola dokumen `BRD`, `FSD`, `PRD`, `ERD`, `Blueprint` di `workspace_documents` dalam mode **Hybrid (`file` | `cms` | `hybrid`)**: modal Create/Edit khusus metadata (+ opsional Template Awal), sedangkan editing konten CMS dipusatkan di **Unified CMS Studio** (`/workspace/cms/{doc_source}/{doc_type}?id={id_doc}`, TinyMCE 6 + Live Preview) dan di-embed via `<iframe>` (`?embed=1`) ke halaman **Document Studio** (`show_cms.blade.php`) bersama Upload/Ganti Berkas dan **Asset Modal File Explorer & Universal Document Preview** (`asset_modal_file.blade.php`).
    - Master **Document Templates** (`/workspace/documentation/document-templates` berbasis `workspace_documents_template`) menyediakan CRUD template, duplikasi (`clone`) per `doc_type`, link editor langsung ke `/workspace/cms/templates/{doc_type}?id={id}`, stylesheet global `public/assets/css/editor-template.css`, serta seed format template standar enterprise (`TPL-PRD-02`, `TPL-BRD-02`, `TPL-FSD-02`, `TPL-BLU-02`).
    - **Documentation Comments & Review Discussion** (`workspace_document_comments`) menyediakan diskusi terpadu lintas seluruh fitur Documentation (`BRD`, `FSD`, `PRD`, `ERD`, `Blueprints`, `Tracking Version`, `Document Templates`, `Document Studio`, dan `Kanban Task Documentation Hub`) melalui sidebar drawer global di `layouts/app.blade.php` (`@auth`), lengkap dengan *threaded replies*, status *Open/Resolved*, refresh parsial per box komentar (`comments/{comment}/async`), serta loading overlay.
    - Setiap *semantic version bump* (`major`/`minor`/`patch`) atau rilis dokumen baru membuat snapshot permanen di `workspace_document_versions` dan otomatis tercatat di `log_services` & `log_models`.

---

## 4. Flowchart Alur Sistem Fase 2

### Flowchart 1 — Siklus Hidup Proyek, Task, SLA & Dokumentasi
```mermaid
flowchart TD
    A["Project Manager buat Project<br/>(Kanban Project)"] --> B["Assign Anggota Tim<br/>(Teams / project_members)"]
    B --> C["Buat Task & Estimasi<br/>(Kanban Task: todo)"]
    C --> D["Eksekusi & Update Status<br/>(in-progress -> review -> completed)"]
    D --> E["Monitor Deadline & Risiko<br/>(SLA Tracker)"]
    D --> F["Update Progress Otomatis<br/>(Dashboard & Category Status)"]
    C --> G["Kolaborasi & Catatan<br/>(Board & Messages)"]
    D --> H["Rilis Dokumen & Bump Versi<br/>(Documentation & Tracking Version)"]
```

### Flowchart 2 — Arsitektur Request Standar Setiap Fitur Workspace
```mermaid
sequenceDiagram
    participant UI as Blade + AppApi (FE)
    participant RT as routes/web.php (RBAC)
    participant CT as Workspace Controller (0-Query)
    participant FC as Facade -> ProcessSync
    participant SV as BusinessService
    participant OB as Model Observer -> DB

    UI->>RT: Request [FE] GET /async atau [BE] /workspace/api-data/*
    RT->>CT: Cek auth + role_or_permission:workspace.<module>.<fiture>
    CT->>FC: Facade::execute(method, payload, recordLog)
    FC->>SV: Jalankan 0-parameter method (get_* / store / update / delete)
    SV->>OB: Eloquent Query / Mutasi + validateDeleteSoft()
    OB-->>SV: Catat log_models (Auditable)
    SV-->>FC: ResponseContract + log_services (jika recordLog=true)
    FC-->>CT: Array Response
    CT-->>UI: Partial HTML (index_async) atau JSON Toast (crudResponse)
```

---

## 5. Tahapan Implementasi (Roadmap Bertahap)

| Wave | Fokus Fitur | Output Teknis |
| :--- | :--- | :--- |
| **Wave 2A (Fondasi Data)** | DDL SQL Server & Model/Observer | `db_sdnprojectmanagement_workspace_ddl.sql`, Seed data awal, 9 Model + 9 Observer di `AppServiceProvider` |
| **Wave 2B (Core Project & Task)** | `kanban-project`, `kanban-task`, `category-status`, `calendar-timeline`, `dashboard` | `ProjectFacade/Service`, `TaskFacade/Service`, 4-tab `kanban-project`, 11-tab `kanban-task`, `Calendar & Timeline` (`Gantt`, `Unified Timeline Scheduler`, `Delivery Roadmap`, `Lifecycle Config`), Chart.js dashboard |
| **Wave 2C (Team, SLA, Board, Messages, Setting)** | `teams`, `sla`, `board`, `messages`, `setting` | Batch 1 (`TeamFacade/Service`, `SlaFacade/Service`, `WorkspaceProjectRole` + Observer, CRUD Teams di Kanban Task, `TeamsController`, `SlaController`, `index_async` + `api-data`) selesai; Batch 2 (`board`, `messages`, `setting`) |
| **Wave 2D (Documentation Suite)** | `brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version` | `DocumentFacade/Service` (`get_data`, `get_category_data`, `store`, `destroy`) terintegrasi di Kanban Task Documentation Hub; lanjut integrasi halaman `/workspace/documentation/*` |
