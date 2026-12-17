# ERD & Daftar Constraint Relasi Workspace (`db_sdnprojectmanagement`)

Dokumen ini memetakan **20 tabel aktif** modul **Workspace** beserta relasi Entity-Relationship Diagram (Mermaid) dan seluruh constraint database (`PRIMARY KEY`, `UNIQUE`, `FOREIGN KEY`, `CHECK`, `ON DELETE`) serta penjagaan bisnis di Observer.

---

## 1. Diagram Relasi Core Workspace, Task, SLA, Whiteboard, Messages & GitHub

```mermaid
erDiagram
    users ||--o{ workspace_projects : "lead_user_id (SET NULL)"
    users ||--o{ workspace_project_tasks : "assignee_id (SET NULL)"
    users ||--o{ workspace_boards : "created_by (SET NULL)"
    users ||--o{ workspace_messages : "sender_id / receiver_id (NO ACTION)"
    users ||--o{ workspace_settings : "updated_by (SET NULL)"

    workspace_projects ||--o{ workspace_project_tasks : "project_id (CASCADE)"
    workspace_projects ||--o{ workspace_project_sla_tier : "project_id (CASCADE)"
    workspace_sla_tiers ||--o{ workspace_project_sla_tier : "sla_tier_id (NO ACTION)"
    workspace_sla_tiers ||--o{ workspace_project_tasks : "sla_tier_id (NO ACTION)"
    workspace_projects ||--o| workspace_project_github_configs : "project_id UK (CASCADE)"
    workspace_projects ||--o{ workspace_project_boards : "project_id (NO ACTION)"
    workspace_projects ||--o{ workspace_messages : "project_id (SET NULL)"

    workspace_boards ||--o{ workspace_project_boards : "board_id (CASCADE)"
    workspace_project_tasks ||--o{ workspace_project_boards : "task_id (NO ACTION)"
    workspace_project_tasks ||--o{ workspace_messages : "task_id (NO ACTION)"
```

---

## 2. Diagram Relasi Documentation, CMS Templates & Comments

```mermaid
erDiagram
    workspace_projects ||--o{ workspace_documents : "project_id nullable (SET NULL -> Global)"
    users ||--o{ workspace_documents : "author_id (SET NULL)"
    workspace_document_type ||--o{ workspace_documents : "doc_type FK BIGINT"

    workspace_documents ||--o{ workspace_document_versions : "document_id (CASCADE)"
    users ||--o{ workspace_document_versions : "released_by (SET NULL)"

    workspace_document_type ||--o{ workspace_documenttype_has_template : "document_type_id (CASCADE)"
    workspace_cms_templates ||--o{ workspace_documenttype_has_template : "cms_template_id (CASCADE)"

    workspace_documents ||--o{ workspace_document_comments : "target_id (target_type='document')"
    workspace_cms_templates ||--o{ workspace_document_comments : "target_id (target_type='template')"
    workspace_document_comments ||--o{ workspace_document_comments : "parent_id (threaded reply)"
    users ||--o{ workspace_document_comments : "user_id / resolved_by"
```

---

## 3. Diagram Relasi Project RBAC (Per-Project Authorization)

```mermaid
erDiagram
    workspace_projects ||--o{ workspace_project_model_has_role : "project_id (CASCADE)"
    users ||--o{ workspace_project_model_has_role : "model_id (model_type='App\\Models\\User')"
    workspace_project_roles ||--o{ workspace_project_model_has_role : "project_role_id (CASCADE)"

    workspace_project_roles ||--o{ workspace_project_role_has_permission : "project_role_id (CASCADE)"
    workspace_project_permissions ||--o{ workspace_project_role_has_permission : "project_permission_id (CASCADE)"
    workspace_project_module ||--o{ workspace_project_permissions : "1:N project_module_id"
```

---

## 4. Matriks Lengkap Constraint per Tabel (20 Tabel Aktif)

| No | Tabel | Primary Key & Unique Constraint | Foreign Key & `ON DELETE` | Observer / Business Guard |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `workspace_projects` | `PK_workspace_projects (id)`, `UQ_workspace_projects_code (code)` | `lead_user_id -> users(id)` (`SET NULL`) | `WorkspaceProjectObserver`: tidak memblokir task (`CASCADE`), namun membersihkan `workspace_project_boards` & `workspace_messages.task_id` sebelum delete |
| 2 | `workspace_project_tasks` | `PK_workspace_project_tasks (id)`, `UQ_workspace_project_tasks_code (task_code)` | `project_id -> workspace_projects(id)` (`CASCADE`), `sla_tier_id -> workspace_sla_tiers(id)` (`NO ACTION`), `assignee_id -> users(id)` (`SET NULL`) | `WorkspaceTaskObserver`: sinkronisasi `sla_tier_id` ↔ `priority` & audit CRUD task |
| 3 | `workspace_sla_tiers` | `PK_workspace_sla_tiers (id)`, `UQ_workspace_sla_tiers_code_active (code WHERE deleted_at IS NULL)` | — (Master SLA Independen / Global + Template) | `WorkspaceSlaTierObserver`: Soft Delete (`validateDeleteSoft()` blokir hapus jika masih dipakai `workspace_project_sla_tier` / `workspace_project_tasks` aktif) |
| 4 | `workspace_project_sla_tier` | `PK_workspace_project_sla_tier (id)`, `UQ_workspace_sla_proj_tier_active (project_id, sla_tier_id WHERE deleted_at IS NULL)` | `project_id -> workspace_projects(id)` (`CASCADE`), `sla_tier_id -> workspace_sla_tiers(id)` (`NO ACTION`) | `WorkspaceSlaPolicyObserver`: override opsional per `(project_id, sla_tier_id)` dengan Soft Delete; fallback ke `workspace_sla_tiers` |
| 4 | `workspace_boards` | `PK_workspace_boards (id)`, `UQ_workspace_boards_code (code)` | `created_by -> users(id)` (`SET NULL`) | `WorkspaceBoardObserver`: blokir hapus jika masih memiliki link aktif |
| 5 | `workspace_project_boards` | `PK_workspace_project_boards (id)` | `board_id -> workspace_boards(id)` (`CASCADE`), `project_id -> workspace_projects(id)` (`NO ACTION`), `task_id -> workspace_project_tasks(id)` (`NO ACTION`) | `WorkspaceProjectObserver::deleting()` melepas `project_id` & `task_id` ke `NULL` agar `ON DELETE NO ACTION` tidak memblokir hapus project |
| 6 | `workspace_messages` | `PK_workspace_messages (id)` | `sender_id / receiver_id -> users(id)` (`NO ACTION`), `project_id -> workspace_projects(id)` (`SET NULL`), `task_id -> workspace_project_tasks(id)` (`NO ACTION`) | `WorkspaceProjectObserver::deleting()` melepas `task_id` ke `NULL` |
| 7 | `workspace_settings` | `PK_workspace_settings (id)`, `UQ_workspace_settings_key (setting_key)` | `updated_by -> users(id)` (`SET NULL`) | `WorkspaceSettingObserver`: audit perubahan setting |
| 8 | `workspace_project_github_configs` | `PK_workspace_project_github_configs (id)`, `UQ_wpgc_project (project_id)` | `project_id -> workspace_projects(id)` (`CASCADE`) | `WorkspaceProjectGithubConfigObserver`: masking token terenkripsi pada audit log |
| 9 | `workspace_documents` | `PK_workspace_documents (id)`, `UQ_workspace_documents_code (doc_code)` | `project_id -> workspace_projects(id)` (`SET NULL`), `author_id -> users(id)` (`SET NULL`), `doc_type -> workspace_document_type(id)` | `WorkspaceDocumentObserver`: sinkronisasi `doc_type` FK ID; blokir hapus jika punya riwayat versi (`versions()`); jika `project_id = NULL` tampil sebagai `Workspace Global (Tidak Terikat Project)` |
| 10 | `workspace_document_versions` | `PK_workspace_document_versions (id)`, `UQ_workspace_doc_ver_pair (document_id, version)` | `document_id -> workspace_documents(id)` (`CASCADE`), `released_by -> users(id)` (`SET NULL`) | `WorkspaceDocumentVersionObserver`: audit rilis versi |
| 11 | `workspace_document_comments` | `PK_workspace_document_comments (id)`, `CK_workspace_doc_comments_target_type (target_type IN ('document','template'))` | `parent_id -> workspace_document_comments(id)`, `user_id -> users(id)`, `resolved_by -> users(id)` | `WorkspaceDocumentCommentObserver`: validasi eksistensi target (`WorkspaceDocument` / `WorkspaceCmsTemplate`), isi tidak kosong, & threaded parent |
| 12 | `workspace_document_type` | `PK_workspace_document_type (id)`, `UQ_workspace_document_type_slug (slug)` | — | `WorkspaceDocumentTypeObserver`: blokir hapus jika masih dipakai `documents()` atau `templateLinks()` |
| 13 | `workspace_cms_templates` | `PK_workspace_cms_templates (id)`, `UQ_workspace_cms_templates_code (template_code)` | — | `WorkspaceCmsTemplateObserver`: blokir hapus jika berstatus `is_default = 1` pada pivot |
| 14 | `workspace_documenttype_has_template` | `PK_workspace_documenttype_has_template (id)`, `UQ_ws_doctype_has_template (document_type_id, cms_template_id)` | `document_type_id -> workspace_document_type(id)` (`CASCADE`), `cms_template_id -> workspace_cms_templates(id)` (`CASCADE`) | `WorkspaceDocumentTypeHasTemplateObserver`: cegah duplikasi relasi M2M |
| 15 | `workspace_project_roles` | `PK_workspace_project_roles (id)`, `UQ` `code` & `name` | — | `WorkspaceProjectRoleObserver`: blokir hapus jika masih dipakai di `workspace_project_model_has_role` |
| 16 | `workspace_project_module` | `PK_workspace_project_module (id)`, `UQ` `slug` | — | `WorkspaceProjectModuleObserver`: 1:N ke `workspace_project_permissions` |
| 17 | `workspace_project_permissions` | `PK_workspace_project_permissions (id)`, `UQ` `slug` | `project_module_id -> workspace_project_module(id)` | `WorkspaceProjectPermissionObserver`: blokir/cleanup relasi ke `workspace_project_role_has_permission` |
| 18 | `workspace_project_role_has_permission` | `PK_workspace_project_role_has_permission (project_role_id, project_permission_id)` | `project_role_id -> workspace_project_roles(id)` (`CASCADE`), `project_permission_id -> workspace_project_permissions(id)` (`CASCADE`) | Pivot M2M Project Role ↔ Project Permission |
| 19 | `workspace_project_model_has_role` | `PK_workspace_project_model_has_role (id)`, `UQ_ws_model_has_role_per_project (project_id, model_id, model_type)` | `project_role_id -> workspace_project_roles(id)` (`CASCADE`), `project_id -> workspace_projects(id)` (`CASCADE`) | `WorkspaceProjectModelHasRoleObserver`: 1 user maksimal 1 role per proyek |

---

> **Catatan Arsitektural & Tabel Legacy:**
> - Evaluasi arsitektural `workspace_documenttype_has_template`: apabila relasi template per document type bersifat 1:1, konten CMS dapat ditempatkan langsung di kolom pada `workspace_document_type` untuk menyederhanakan schema.
> - Tabel legacy `workspace_project_role_has_permissions` (dengan `s`), `workspace_project_members`, `workspace_documents_template`, `workspace_tasks`, `workspace_sla_policies`, dan `workspace_board_links` tidak lagi digunakan oleh aplikasi.
