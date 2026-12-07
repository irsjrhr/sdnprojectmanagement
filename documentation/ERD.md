# Entity Relationship Diagram (ERD) — `db_sdnprojectmanagement`

Seluruh entitas berikut dirancang untuk dijalankan pada database utama **`db_sdnprojectmanagement`** (SQL Server / `sqlsrv`).

## 1. Diagram ERD

```mermaid
erDiagram
    users ||--o{ model_has_roles : "memiliki (maks 1)"
    roles ||--o{ model_has_roles : "dimiliki"
    users ||--o{ model_has_permissions : "memiliki langsung"
    permissions ||--o{ model_has_permissions : "diberikan ke"
    roles ||--o{ role_has_permissions : "memiliki"
    permissions ||--o{ role_has_permissions : "dipetakan ke"
    app ||--o{ module : "memiliki (app_id)"
    module ||--o{ permissions : "mengelompokkan (module_id)"

    users ||--o{ projects : "memimpin (owner_id)"
    projects ||--o{ project_members : "beranggotakan"
    users ||--o{ project_members : "tergabung"

    projects ||--o{ kanban_tasks : "memiliki"
    users ||--o{ kanban_tasks : "ditugaskan (assignee_id)"
    kanban_tasks ||--o{ task_comments : "memiliki"
    users ||--o{ task_comments : "menulis"

    projects ||--o{ project_documents : "memiliki"
    projects ||--o{ project_versions : "rilis versi"
    projects ||--o{ sla_policies : "target SLA"
    projects ||--o{ monitored_domains : "memantau"

    monitored_domains ||--o{ monitoring_logs : "mencatat telemetri"
    server_nodes ||--o{ monitoring_logs : "melaporkan"

    users ||--o{ messages : "mengirim / menerima"
    projects ||--o{ boards : "memiliki"
    app_settings }o--|| users : "diubah oleh"

    users {
        bigint id PK
        nvarchar name
        nvarchar username UK
        nvarchar email UK
        datetime2 email_verified_at
        nvarchar password
        nvarchar remember_token
        datetime2 created_at
        datetime2 updated_at
    }

    roles {
        bigint id PK
        nvarchar name
        nvarchar guard_name
    }

    app {
        bigint id PK
        nvarchar name UK
        nvarchar slug UK
        nvarchar description
        bit is_active
        datetime2 created_at
        datetime2 updated_at
    }

    module {
        bigint id PK
        bigint app_id FK
        nvarchar name UK
        nvarchar slug UK
        nvarchar description
        datetime2 created_at
        datetime2 updated_at
    }

    permissions {
        bigint id PK
        bigint module_id FK
        nvarchar name
        nvarchar guard_name
    }

    projects {
        bigint id PK
        nvarchar code UK
        nvarchar slug UK
        nvarchar name
        nvarchar status
        nvarchar priority
        bigint owner_id FK
        date start_date
        date due_date
        datetime2 created_at
        datetime2 updated_at
    }

    kanban_tasks {
        bigint id PK
        bigint project_id FK
        bigint assignee_id FK
        nvarchar title
        nvarchar status
        nvarchar priority
        nvarchar category
        int sort_order
        date due_date
        datetime2 created_at
        datetime2 updated_at
    }

    project_documents {
        bigint id PK
        bigint project_id FK
        nvarchar doc_type
        nvarchar title
        nvarchar version
        nvarchar status
        nvarchar content
        bigint author_id FK
        datetime2 updated_at
    }

    project_versions {
        bigint id PK
        bigint project_id FK
        nvarchar version_tag
        nvarchar environment
        nvarchar changelog
        bigint released_by FK
        datetime2 released_at
    }

    sla_policies {
        bigint id PK
        bigint project_id FK
        nvarchar name
        int response_minutes
        int resolution_minutes
        nvarchar status
    }

    monitored_domains {
        bigint id PK
        bigint project_id FK
        nvarchar fqdn UK
        int http_status
        int latency_ms
        datetime2 ssl_expires_at
        nvarchar health_status
    }

    server_nodes {
        bigint id PK
        nvarchar hostname
        nvarchar ip_address
        decimal cpu_percent
        decimal memory_percent
        nvarchar status
    }

    monitoring_logs {
        bigint id PK
        bigint domain_id FK
        bigint server_id FK
        int latency_ms
        int status_code
        datetime2 checked_at
    }

    messages {
        bigint id PK
        bigint sender_id FK
        bigint receiver_id FK
        bigint project_id FK
        nvarchar body
        bit is_read
        datetime2 created_at
    }

    boards {
        bigint id PK
        bigint project_id FK
        nvarchar title
        nvarchar payload_json
        bigint updated_by FK
    }

    app_settings {
        bigint id PK
        nvarchar group_name
        nvarchar setting_key UK
        nvarchar setting_value
        bigint updated_by FK
    }
```

## 2. Kelompok Tabel
1. **Autentikasi & RBAC (Sudah Didefinisikan DDL-nya)**: `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
2. **Workspace & Kanban**: `projects`, `project_members`, `kanban_tasks`, `task_comments`, `boards`, `messages`, `sla_policies`.
3. **Documentation & Versioning**: `project_documents` (`BRD`, `FSD`, `PRD`, `ERD`, `BLUEPRINT`), `project_versions`.
4. **Monitoring & Setting**: `monitored_domains`, `server_nodes`, `monitoring_logs`, `app_settings`.
