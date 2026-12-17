# SQL Server DDL & Seed Scripts (`database/sql`)

Seluruh skrip DDL & Seed SQL Server dikelompokkan ke dalam 5 folder kategori sesuai domain dan urutan dependensi:

| Folder | Cakupan | Jumlah File |
|---|---|---:|
| `01_core_rbac_logging/` | Aplikasi inti, Master RBAC (Spatie), Module/Permission, dan Audit Logging | 14 |
| `02_workspace_projects/` | Tabel Workspace, Proyek, Task/Subtask, GitHub Stream Config, dan Project Overview CMS | 6 |
| `03_project_authorization/` | Master Role Proyek, Permission Proyek, dan Konsolidasi `workspace_project_model_has_role` | 5 |
| `04_documentation_cms/` | Dokumen Workspace, Kolom CMS/File, Komentar Dokumen, Master `workspace_document_type`, dan `workspace_cms_templates` | 5 |
| `05_cms_templates_seed/` | Seed template konten CMS (Enterprise BRD, FSD, Blueprint, dan Middleware PRD) | 5 |

> **Catatan:** Seluruh file di folder ini dijalankan secara manual ke SQL Server sesuai kebutuhan deployment (jangan dijalankan otomatis ke server produksi tanpa review).
