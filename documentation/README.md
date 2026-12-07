# Dokumentasi SDN Project Management

Aplikasi manajemen proyek internal SDN berbasis Laravel 12 dengan arsitektur modular per menu serta autentikasi dan autorisasi terpusat ke `identity_db`.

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

## Dokumentasi Terkait
- [Panduan Autentikasi & RBAC (`db_sdnprojectmanagement`)](AUTH_AND_RBAC_GUIDE.md)
- [SQL DDL Autentikasi & RBAC (`db_sdnprojectmanagement`)](sql/db_sdnprojectmanagement_auth_rbac_ddl.sql)
