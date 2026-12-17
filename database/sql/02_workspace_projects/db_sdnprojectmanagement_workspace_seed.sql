-- ============================================================================
-- SQL Server (sqlsrv) Seed — Data Awal Proyek & Task Workspace (Wave 2B)
-- Database: db_sdnprojectmanagement
-- CATATAN : Hanya file skrip seed (TIDAK dieksekusi otomatis ke server).
--           Jalankan manual di SSMS setelah db_sdnprojectmanagement_workspace_ddl.sql.
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

DECLARE @now DATETIME2(0) = SYSDATETIME();
DECLARE @defaultUserId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

-- 1. Seed Proyek Awal (mengacu pada mockup DEFAULT_PROJECTS)
INSERT INTO dbo.workspace_projects (code, title, domain, description, category, badge_class, icon, status, progress, priority, lead_user_id, start_date, due_date, created_at, updated_at)
SELECT p.code, p.title, p.domain, p.description, p.category, p.badge_class, p.icon, p.status, p.progress, p.priority, @defaultUserId, p.start_date, p.due_date, @now, @now
FROM (VALUES
    (N'PRJ-MID', N'Middleware Project',      N'api.sdn-middleware.internal',  N'Core RESTful API architecture, authorization gate, dan microservices.',         N'E-Commerce / API',    N'badge-ecommerce', N'fa-solid fa-bag-shopping',  N'in-progress', 50, N'High',   '2026-09-05', '2026-11-15'),
    (N'PRJ-MOB', N'Mobile CRM Application',  N'api-mobile.enterprise.internal', N'Aplikasi mobile Flutter untuk tim lapangan dengan sinkronisasi offline.',         N'Mobile Application',  N'badge-company',   N'fa-solid fa-mobile-screen', N'todo',        33, N'High',   '2026-09-01', '2027-01-15'),
    (N'PRJ-LND', N'Landing Page Campaign',   N'promo.campaign.io',            N'Halaman landing promosi Q4 dengan lead capture dan analytics tracking.',         N'Marketing Campaign',  N'badge-landing',   N'fa-solid fa-bullhorn',      N'review',      75, N'Medium', '2026-09-10', '2026-10-30'),
    (N'PRJ-CMP', N'Company Website',         N'www.sdn-enterprise.id',        N'Redesign portal korporat, design system token, dan halaman investor relations.',   N'Corporate Web',       N'badge-company',   N'fa-solid fa-globe',         N'completed',  100, N'Normal', '2026-08-01', '2026-09-25'),
    (N'PRJ-ANL', N'Internal Analytics Tool', N'telemetry.sdn.internal',       N'Dashboard pemantauan metrik server, traffic API, dan audit log terpusat.',       N'DevOps & Data',       N'badge-ecommerce', N'fa-solid fa-chart-line',    N'in-progress', 60, N'Urgent', '2026-09-15', '2026-12-01')
) AS p(code, title, domain, description, category, badge_class, icon, status, progress, priority, start_date, due_date)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_projects existing WHERE existing.code = p.code
);
GO

-- 2. Seed Task Awal per Proyek
DECLARE @now2 DATETIME2(0) = SYSDATETIME();
DECLARE @userId BIGINT = (SELECT TOP 1 id FROM dbo.users ORDER BY id ASC);

INSERT INTO dbo.workspace_project_tasks (project_id, task_code, title, description, status, priority, assignee_id, estimate_hours, due_date, progress, sort_order, created_at, updated_at)
SELECT prj.id, t.task_code, t.title, t.description, t.status, t.priority, @userId, t.estimate_hours, t.due_date, t.progress, t.sort_order, @now2, @now2
FROM (VALUES
    (N'PRJ-MID', N'MID-101', N'Setup Microservices API Gateway Router', N'Reverse proxy, circuit breaker, dan routing dinamis.',     N'completed',   N'High',   16.0, '2026-10-10', 100, 1),
    (N'PRJ-MID', N'MID-102', N'OAuth2 & JWT Authorization Module',      N'RBAC token signing dan rotasi refresh token.',           N'completed',   N'Urgent', 24.0, '2026-10-15', 100, 2),
    (N'PRJ-MID', N'MID-103', N'Live Telemetry & Log Ingestion',         N'Stream processing untuk metrik dan audit log pipeline.',   N'in-progress', N'High',   32.0, '2026-11-12',  65, 3),
    (N'PRJ-MID', N'MID-104', N'Redis Cache & Rate Limiting Engine',     N'Sliding window rate limiter pada API gateway.',          N'review',      N'Medium', 18.0, '2026-11-20',  90, 4),
    (N'PRJ-MOB', N'MOB-201', N'Flutter Core Engine & State Setup',      N'Inisialisasi arsitektur state dan base routing mobile.', N'completed',   N'High',   20.0, '2026-10-10', 100, 1),
    (N'PRJ-MOB', N'MOB-202', N'Biometric Auth Gate (FaceID)',           N'Integrasi keamanan biometrik lokal untuk akses agen.',   N'in-progress', N'Urgent', 28.0, '2026-11-05',  50, 2),
    (N'PRJ-MOB', N'MOB-203', N'Offline SQLite Sync Engine',             N'Antrean sinkronisasi delta saat perangkat kembali online.', N'todo',       N'High',   35.0, '2026-12-12',   0, 3),
    (N'PRJ-LND', N'LND-301', N'Hero Banner & Lead Capture Form',        N'Optimasi konversi form dan integrasi CRM webhook.',      N'review',      N'Medium', 14.0, '2026-10-25',  85, 1),
    (N'PRJ-CMP', N'CMP-401', N'Design System & Token Architecture',     N'Standarisasi palet warna, tipografi, dan komponen UI.',  N'completed',   N'Normal', 16.0, '2026-09-20', 100, 1),
    (N'PRJ-ANL', N'ANL-501', N'Telemetry Alerting & SLA Threshold',     N'Deteksi anomali latency server dan notifikasi darurat.', N'in-progress', N'Urgent', 24.0, '2026-11-28',  60, 1)
) AS t(proj_code, task_code, title, description, status, priority, estimate_hours, due_date, progress, sort_order)
INNER JOIN dbo.workspace_projects prj ON prj.code = t.proj_code
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.workspace_project_tasks existing WHERE existing.task_code = t.task_code
);
GO
