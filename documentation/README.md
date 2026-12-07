# Dokumentasi SDN Project Management

Aplikasi manajemen proyek internal SDN berbasis Laravel 12 dengan arsitektur modular per menu, database utama **`db_sdnprojectmanagement`**, serta autentikasi LDAP `@sdn.id`/lokal dan RBAC Spatie.

## Daftar Modul & Menu
1. **Workspace** (`/workspace/*`)
   - `dashboard`, `kanban-project`, `kanban-task`, `calendar-timeline` (`timeline` redirect), `teams`, `sla`, `board`, `messages`, `category-status`, `setting`
   - **Documentation** (`/workspace/documentation/*`): `brd`, `fsd`, `prd`, `erd`, `blueprints`, `tracking-version`
2. **Monitoring** (`/monitoring/*`)
   - `dashboard`, `servers`, `traffic`, `database`, `domains`
3. **Master** (`/master/*`)
   - `dashboard`, `role`, `permission`, `users`
4. **Setting** (`/setting/*`)
   - `general`, `account`, `account-security`, `kanban`, `notifications`, `integrations`, `security`

## Indeks Dokumentasi
- [Business Requirements Document (BRD)](BRD.md)
- [Functional Specification Document (FSD)](FSD.md)
- [Entity Relationship Diagram (ERD)](ERD.md)
- [Flowchart Sistem](FLOWCHART.md)
- [Implementation Plan](IMPLEMENTATION_PLAN.md)
- [Implementation Plan — Services Pipeline & Observer](SERVICES_AND_OBSERVER_IMPLEMENTATION_PLAN.md)
- [Panduan Autentikasi & RBAC (`db_sdnprojectmanagement`)](AUTH_AND_RBAC_GUIDE.md)
- [SQL DDL Autentikasi & RBAC (`db_sdnprojectmanagement`)](../database/sql/db_sdnprojectmanagement_auth_rbac_ddl.sql)
- [SQL DDL Service & Model Audit Logs (`db_sdnprojectmanagement`)](../database/sql/db_sdnprojectmanagement_logging_ddl.sql)
