<?php

use App\Http\Controllers\Master\ActiveAuthorizationController;
use App\Http\Controllers\Master\AppController;
use App\Http\Controllers\Master\DashboardController as MasterDashboardController;
use App\Http\Controllers\Master\ModuleController;
use App\Http\Controllers\Master\PermissionController;
use App\Http\Controllers\Master\ProjectActiveAuthorizationController;
use App\Http\Controllers\Master\ProjectModuleController;
use App\Http\Controllers\Master\ProjectPermissionController;
use App\Http\Controllers\Master\ProjectRoleController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\SlaTierController;
use App\Http\Controllers\Master\UsersController;
use App\Http\Controllers\Monitoring\DashboardController as MonitoringDashboardController;
use App\Http\Controllers\Monitoring\DatabaseController;
use App\Http\Controllers\Monitoring\DomainsController;
use App\Http\Controllers\Monitoring\LogController as MonitoringLogController;
use App\Http\Controllers\Monitoring\ServersController;
use App\Http\Controllers\Monitoring\TrafficController;
use App\Http\Controllers\Setting\AccountController;
use App\Http\Controllers\Setting\AccountSecurityController;
use App\Http\Controllers\Setting\GeneralController;
use App\Http\Controllers\Setting\IntegrationsController;
use App\Http\Controllers\Setting\KanbanController;
use App\Http\Controllers\Setting\NotificationsController;
use App\Http\Controllers\Setting\SecurityController;
use App\Http\Controllers\Workspace\BoardController;
use App\Http\Controllers\Workspace\CalendarTimelineController;
use App\Http\Controllers\Workspace\CategoryStatusController;
use App\Http\Controllers\Workspace\CmsController;
use App\Http\Controllers\Workspace\DashboardController as WorkspaceDashboardController;
use App\Http\Controllers\Workspace\Documentation\BlueprintsController;
use App\Http\Controllers\Workspace\Documentation\BrdController;
use App\Http\Controllers\Workspace\Documentation\DocumentCommentController;
use App\Http\Controllers\Workspace\Documentation\DocumentTemplateController;
use App\Http\Controllers\Workspace\Documentation\ErdController;
use App\Http\Controllers\Workspace\Documentation\FsdController;
use App\Http\Controllers\Workspace\Documentation\PrdController;
use App\Http\Controllers\Workspace\Documentation\TrackingVersionController;
use App\Http\Controllers\Workspace\KanbanProjectController;
use App\Http\Controllers\Workspace\KanbanTaskController;
use App\Http\Controllers\Workspace\MessagesController;
use App\Http\Controllers\Workspace\SettingController as WorkspaceSettingController;
use App\Http\Controllers\Workspace\SlaController;
use App\Http\Controllers\Workspace\TeamsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // =========================================================================
    // SECTION FE (View Halaman, Partial Async & Download) - Tanpa Middleware Permission
    // =========================================================================

    // ++++++ ROOT REDIRECT
    // [FE - PAGE]
    Route::get('/', fn() => redirect()->route('workspace.kanban-project'));
    //++++++ END OF ROOT REDIRECT

    // -------------------------------------------------------------------------
    // [App: Workspace]
    // -------------------------------------------------------------------------

    // ++++++ WORKSPACE - DASHBOARD WORKSPACE
    // [FE - PAGE]
    Route::get('/workspace/dashboard', [WorkspaceDashboardController::class, 'index'])->can('workspace.dashboard.view')->name('workspace.dashboard');
    // [FE - ASYNC]
    // Memuat partial KPI & grafik Chart.js Dashboard Workspace secara async (lintas proyek)
    Route::get('/workspace/dashboard/async', [WorkspaceDashboardController::class, 'indexAsync'])->name('workspace.dashboard.async');
    //++++++ END OF WORKSPACE - DASHBOARD WORKSPACE

    // ++++++ WORKSPACE - KANBAN PROJECT
    // [FE - PAGE]
    Route::get('/workspace/kanban-project', [KanbanProjectController::class, 'index'])->can('workspace.kanban-project.view')->name('workspace.kanban-project');
    // [FE - ASYNC]
    // Memuat partial papan Kanban Board proyek secara asynchronous beserta payload daftar proyek (filter search, status, priority)
    Route::get('/workspace/kanban-project/kanban-board-async', [KanbanProjectController::class, 'kanbanBoardAsync'])
        ->can('workspace.kanban-project.kanban-board.view')
        ->name('workspace.kanban-project.kanban-board.async');
    // Memuat partial tab Board & List View (Grid Board & Table List proyek)
    Route::get('/workspace/kanban-project/board-list-async', [KanbanProjectController::class, 'boardListAsync'])
        ->can('workspace.kanban-project.board-list.view')
        ->name('workspace.kanban-project.board-list.async');
    // Memuat partial tab Portofolio Dashboard pada halaman Kanban Project
    Route::get('/workspace/kanban-project/dashboard-async', [KanbanProjectController::class, 'dashboardAsync'])
        ->can('workspace.kanban-project.dashboard.view')
        ->name('workspace.kanban-project.dashboard.async');
    // Memuat partial tab Calendar & Timeline (Calendar Grid & Gantt Timeline proyek)
    Route::get('/workspace/kanban-project/timeline-async', [KanbanProjectController::class, 'timelineAsync'])
        ->can('workspace.kanban-project.calendar-timeline.view')
        ->name('workspace.kanban-project.timeline.async');
    // Memuat partial shell tab Role & Permission Project pada Kanban Project
    Route::get('/workspace/kanban-project/role-permissions-async', [KanbanProjectController::class, 'rolePermissionsHubAsync'])
        ->can('workspace.kanban-project.role-permission.view')
        ->name('workspace.kanban-project.role-permissions.async');
    // Mengambil ringkasan impact relasi sebelum hapus proyek
    Route::get('/workspace/kanban-project/{project}/delete-impact', [KanbanProjectController::class, 'deleteImpact'])
        ->can('workspace.kanban-project.delete')
        ->name('workspace.kanban-project.delete-impact');
    //++++++ END OF WORKSPACE - KANBAN PROJECT

    // ++++++ WORKSPACE - KANBAN TASK
    // [FE - PAGE]
    Route::get('/workspace/kanban-task', [KanbanTaskController::class, 'index'])->can('workspace.kanban-task.view')->name('workspace.kanban-task');
    Route::get('/workspace/kanban-task/documents/{document}/download', [KanbanTaskController::class, 'downloadDocument'])->can('workspace.kanban-task.view')->name('workspace.kanban-task.documents.download');
    Route::get('/workspace/kanban-task/documents/{document}/preview', [KanbanTaskController::class, 'previewDocument'])->name('workspace.kanban-task.documents.preview');
    Route::get('/workspace/documentation/documents/{document}/view', [KanbanTaskController::class, 'showDocument'])->name('workspace.documentation.documents.show');
    // [FE - ASYNC]
    // Mengambil daftar file dokumen (BRD, FSD, PRD, ERD, Blueprints, Assets) untuk Asset Modal File Explorer
    Route::get('/workspace/documentation/asset-modal-files', [KanbanTaskController::class, 'assetModalFiles'])->name('workspace.documentation.asset-modal-files');
    Route::get('/workspace/documentation/templates', [KanbanTaskController::class, 'documentTemplates'])->name('workspace.documentation.templates');
    // Memuat partial papan Kanban Board tugas proyek secara asynchronous (kolom status + kartu task)
    Route::get('/workspace/kanban-task/kanban-board-async', [KanbanTaskController::class, 'kanbanBoardAsync'])
        ->middleware('project.can:kanban-board.view')
        ->name('workspace.kanban-task.kanban-board.async');
    // Memuat partial tab Board & List View (Grid Board & Table List task proyek)
    Route::get('/workspace/kanban-task/board-list-async', [KanbanTaskController::class, 'boardListAsync'])
        ->middleware('project.can:board-list.view')
        ->name('workspace.kanban-task.board-list.async');
    // Memuat partial tab Calendar & Timeline (Calendar Grid & Gantt Timeline proyek)
    Route::get('/workspace/kanban-task/timeline-async', [KanbanTaskController::class, 'timelineAsync'])
        ->middleware('project.can:calendar-timeline.view')
        ->name('workspace.kanban-task.timeline.async');
    // Memuat partial tab Portofolio Dashboard khusus proyek aktif
    Route::get('/workspace/kanban-task/dashboard-async', [KanbanTaskController::class, 'dashboardAsync'])
        ->middleware('project.can:dashboard.view')
        ->name('workspace.kanban-task.dashboard.async');
    // Memuat partial tab Sprint Analytics (metrik velocity, estimasi jam & beban assignee)
    Route::get('/workspace/kanban-task/sprint-analytics', [KanbanTaskController::class, 'sprintAnalyticsAsync'])
        ->middleware('project.can:sprint-analytics.view')
        ->name('workspace.kanban-task.sprint-analytics');
    // Memuat partial daftar dokumen per kategori (BRD, FSD, PRD, ERD, Blueprint, Assets, Other) dengan search & paginasi
    Route::get('/workspace/kanban-task/documents-async', [KanbanTaskController::class, 'documentsAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.kanban-task.documents.async');
    // Memuat partial shell tab Documentation Hub (header, dropzone upload & 7 box kategori)
    Route::get('/workspace/kanban-task/documentation-hub-async', [KanbanTaskController::class, 'documentationHubAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.kanban-task.documentation-hub.async');
    // Memuat partial daftar whiteboard yang terhubung dengan proyek aktif
    Route::get('/workspace/kanban-task/boards-async', [KanbanTaskController::class, 'boardsAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.kanban-task.boards.async');
    // Memuat partial shell tab Teams Hub (header, tombol Add Member & filter anggota proyek)
    Route::get('/workspace/kanban-task/teams-hub-async', [KanbanTaskController::class, 'teamsHubAsync'])
        ->middleware('project.can:teams.view')
        ->name('workspace.kanban-task.teams-hub.async');
    // Memuat partial shell tab Board Whiteboard (kanvas gambar, toolbar & daftar board)
    Route::get('/workspace/kanban-task/whiteboard-hub-async', [KanbanTaskController::class, 'whiteboardHubAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.kanban-task.whiteboard-hub.async');
    // Memuat partial tab Setting proyek (preferences, domain & tautan governance)
    Route::get('/workspace/kanban-task/setting-async', [KanbanTaskController::class, 'settingAsync'])
        ->middleware('project.can:setting.view')
        ->name('workspace.kanban-task.setting.async');
    // Memuat partial tab GitHub Stream (riwayat commit, push event, compare & statistik kontributor)
    Route::get('/workspace/kanban-task/github-async', [KanbanTaskController::class, 'githubAsync'])
        ->middleware('project.can:github-stream.view')
        ->name('workspace.kanban-task.github.async');
    // Memuat partial tab Overview (ringkasan kode, kategori, status & progres proyek)
    Route::get('/workspace/kanban-task/overview-async', [KanbanTaskController::class, 'overviewAsync'])
        ->middleware('project.can:overview.view')
        ->name('workspace.kanban-task.overview.async');
    //++++++ END OF WORKSPACE - KANBAN TASK

    // ++++++ WORKSPACE - CALENDAR & TIMELINE
    // [FE - PAGE]
    Route::get('/workspace/calendar-timeline', [CalendarTimelineController::class, 'index'])->can('workspace.calendar-timeline.view')->name('workspace.calendar-timeline');
    Route::get('/workspace/timeline', fn() => redirect()->route('workspace.calendar-timeline'))->can('workspace.calendar-timeline.view')->name('workspace.timeline');
    //++++++ END OF WORKSPACE - CALENDAR & TIMELINE

    // ++++++ WORKSPACE - CATEGORY STATUS
    // [FE - PAGE]
    Route::get('/workspace/category-status', [CategoryStatusController::class, 'index'])->can('workspace.category-status.view')->name('workspace.category-status');
    // [FE - ASYNC]
    // Memuat partial tabel daftar task lintas proyek berdasarkan filter status, project & priority
    Route::get('/workspace/category-status/async', [CategoryStatusController::class, 'indexAsync'])->name('workspace.category-status.async');
    //++++++ END OF WORKSPACE - CATEGORY STATUS

    // ++++++ WORKSPACE - TEAMS
    // [FE - PAGE]
    Route::get('/workspace/teams', [TeamsController::class, 'index'])->can('workspace.teams.view')->name('workspace.teams');
    // [FE - ASYNC]
    // Memuat partial daftar anggota tim proyek (mode tabel di Teams atau mode cards di Kanban Task)
    Route::get('/workspace/teams/async', [TeamsController::class, 'indexAsync'])
        ->middleware('project.can:teams.view')
        ->name('workspace.teams.async');
    // Memuat partial matriks pengaturan Role & Permission Project (checklist, DOM search & filter)
    Route::get('/workspace/teams/role-permissions-async', [TeamsController::class, 'rolePermissionsAsync'])->name('workspace.teams.role-permissions.async');
    // Mencari user secara asynchronous untuk box autocomplete pada modal Add Team Member
    Route::get('/workspace/teams/search-users', [TeamsController::class, 'searchUsers'])->name('workspace.teams.search-users');
    //++++++ END OF WORKSPACE - TEAMS

    // ++++++ WORKSPACE - SLA TRACKER
    // [FE - PAGE]
    Route::get('/workspace/sla', [SlaController::class, 'index'])->can('workspace.sla.view')->name('workspace.sla');
    // [FE - ASYNC]
    // Memuat partial kebijakan SLA Tracker & pemantauan tenggat waktu task
    Route::get('/workspace/sla/async', [SlaController::class, 'indexAsync'])->name('workspace.sla.async');
    //++++++ END OF WORKSPACE - SLA TRACKER

    // ++++++ WORKSPACE - BOARD (WHITEBOARD)
    // [FE - PAGE]
    Route::get('/workspace/board', [BoardController::class, 'index'])->can('workspace.board.view')->name('workspace.board');
    // [FE - ASYNC]
    // Memuat partial daftar papan whiteboard pada halaman Whiteboard Studio
    Route::get('/workspace/board/async', [BoardController::class, 'indexAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.board.async');
    //++++++ END OF WORKSPACE - BOARD (WHITEBOARD)

    // ++++++ WORKSPACE - MESSAGES
    // [FE - PAGE]
    Route::get('/workspace/messages', [MessagesController::class, 'index'])->can('workspace.messages.view')->name('workspace.messages');
    // [FE - ASYNC]
    // Memuat partial daftar percakapan & riwayat pesan antar user workspace
    Route::get('/workspace/messages/async', [MessagesController::class, 'indexAsync'])->name('workspace.messages.async');
    //++++++ END OF WORKSPACE - MESSAGES

    // ++++++ WORKSPACE - SETTING
    // [FE - PAGE]
    Route::get('/workspace/setting', [WorkspaceSettingController::class, 'index'])->can('workspace.setting.view')->name('workspace.setting');
    //++++++ END OF WORKSPACE - SETTING

    // -------------------------------------------------------------------------
    // [App: Workspace -> Documentation Suite]
    // -------------------------------------------------------------------------

    // ++++++ DOCUMENTATION - BRD
    // [FE - PAGE]
    Route::get('/workspace/documentation/brd', [BrdController::class, 'index'])->can('workspace.documentation.brd.view')->name('workspace.documentation.brd');
    // [FE - ASYNC]
    // Memuat partial daftar dokumen BRD (Business Requirement Document) per proyek
    Route::get('/workspace/documentation/brd/async', [BrdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.brd.async');
    //++++++ END OF DOCUMENTATION - BRD

    // ++++++ DOCUMENTATION - FSD
    // [FE - PAGE]
    Route::get('/workspace/documentation/fsd', [FsdController::class, 'index'])->can('workspace.documentation.fsd.view')->name('workspace.documentation.fsd');
    // [FE - ASYNC]
    // Memuat partial daftar dokumen FSD (Functional Specification Document) per proyek
    Route::get('/workspace/documentation/fsd/async', [FsdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.fsd.async');
    //++++++ END OF DOCUMENTATION - FSD

    // ++++++ DOCUMENTATION - PRD
    // [FE - PAGE]
    Route::get('/workspace/documentation/prd', [PrdController::class, 'index'])->can('workspace.documentation.prd.view')->name('workspace.documentation.prd');
    // [FE - ASYNC]
    // Memuat partial daftar dokumen PRD (Product Requirement Document) per proyek
    Route::get('/workspace/documentation/prd/async', [PrdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.prd.async');
    //++++++ END OF DOCUMENTATION - PRD

    // ++++++ DOCUMENTATION - ERD
    // [FE - PAGE]
    Route::get('/workspace/documentation/erd', [ErdController::class, 'index'])->can('workspace.documentation.erd.view')->name('workspace.documentation.erd');
    // [FE - ASYNC]
    // Memuat partial daftar dokumen ERD (Entity Relationship Diagram) per proyek
    Route::get('/workspace/documentation/erd/async', [ErdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.erd.async');
    //++++++ END OF DOCUMENTATION - ERD

    // ++++++ DOCUMENTATION - BLUEPRINTS
    // [FE - PAGE]
    Route::get('/workspace/documentation/blueprints', [BlueprintsController::class, 'index'])->can('workspace.documentation.blueprints.view')->name('workspace.documentation.blueprints');
    // [FE - ASYNC]
    // Memuat partial daftar dokumen Architecture & System Blueprints per proyek
    Route::get('/workspace/documentation/blueprints/async', [BlueprintsController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.blueprints.async');
    //++++++ END OF DOCUMENTATION - BLUEPRINTS

    // ++++++ DOCUMENTATION - TRACKING VERSION
    // [FE - PAGE]
    Route::get('/workspace/documentation/tracking-version', [TrackingVersionController::class, 'index'])->can('workspace.documentation.tracking-version.view')->name('workspace.documentation.tracking-version');
    // [FE - ASYNC]
    // Memuat partial matriks & pohon riwayat versi dokumen proyek (KPI & semantic version)
    Route::get('/workspace/documentation/tracking-version/async', [TrackingVersionController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.tracking-version.async');
    //++++++ END OF DOCUMENTATION - TRACKING VERSION

    // ++++++ DOCUMENTATION - DOCUMENT TEMPLATES
    // [FE - PAGE]
    Route::get('/workspace/documentation/document-templates', [DocumentTemplateController::class, 'index'])->can('workspace.documentation.templates.view')->name('workspace.documentation.document-templates');
    // [FE - ASYNC]
    // Memuat partial daftar master template dokumen CMS (BRD, PRD, FSD, ERD, Blueprints) termasuk soft-delete
    Route::get('/workspace/documentation/document-templates/async', [DocumentTemplateController::class, 'indexAsync'])
        ->can('workspace.documentation.templates.view')
        ->name('workspace.documentation.document-templates.async');
    //++++++ END OF DOCUMENTATION - DOCUMENT TEMPLATES

    // -------------------------------------------------------------------------
    // [App: Workspace -> Unified CMS Studio]
    // -------------------------------------------------------------------------
    // [FE - PAGE] Editor konten CMS terpadu untuk semua sumber tabel & tipe dokumen (?id={id_doc}&embed=1)
    Route::get('/workspace/cms/{doc_source}/{doc_type}', [CmsController::class, 'editor'])
        ->name('workspace.cms.editor');

    // ++++++ DOCUMENTATION - COMMENTS
    // [FE - ASYNC]
    // Memuat partial HTML daftar komentar (root + threaded replies) secara asynchronous untuk dokumen maupun template
    Route::get('/workspace/documentation/comments/async', [DocumentCommentController::class, 'indexAsync'])
        ->name('workspace.documentation.comments.async');
    // Memuat partial HTML satu box komentar utama + balasannya untuk refresh parsial ringan
    Route::get('/workspace/documentation/comments/{comment}/async', [DocumentCommentController::class, 'itemAsync'])
        ->name('workspace.documentation.comments.item-async');
    //++++++ END OF DOCUMENTATION - COMMENTS

    // -------------------------------------------------------------------------
    // [App: Monitoring]
    // -------------------------------------------------------------------------

    // ++++++ MONITORING - INFRASTRUCTURE & ANALYTICS
    // [FE - PAGE] & [FE - ASYNC]
    Route::get('/monitoring', fn() => redirect()->route('monitoring.dashboard'))->name('monitoring.index');
    Route::get('/monitoring/dashboard', [MonitoringDashboardController::class, 'index'])->can('monitoring.dashboard.view')->name('monitoring.dashboard');
    Route::get('/monitoring/dashboard/async', [MonitoringDashboardController::class, 'indexAsync'])->can('monitoring.dashboard.view')->name('monitoring.dashboard.async');

    Route::get('/monitoring/servers', [ServersController::class, 'index'])->can('monitoring.servers.view')->name('monitoring.servers');
    Route::get('/monitoring/servers/async', [ServersController::class, 'indexAsync'])->can('monitoring.servers.view')->name('monitoring.servers.async');

    Route::get('/monitoring/traffic', [TrafficController::class, 'index'])->can('monitoring.traffic.view')->name('monitoring.traffic');
    Route::get('/monitoring/traffic/async', [TrafficController::class, 'indexAsync'])->can('monitoring.traffic.view')->name('monitoring.traffic.async');

    Route::get('/monitoring/database', [DatabaseController::class, 'index'])->can('monitoring.database.view')->name('monitoring.database');
    Route::get('/monitoring/database/dashboard', [DatabaseController::class, 'index'])->defaults('section', 'dashboard')->can('monitoring.database.view')->name('monitoring.database.dashboard');
    Route::get('/monitoring/database/connections', [DatabaseController::class, 'index'])->defaults('section', 'connections')->can('monitoring.database.view')->name('monitoring.database.connections');
    Route::get('/monitoring/database/sources', [DatabaseController::class, 'index'])->defaults('section', 'sources')->can('monitoring.database.view')->name('monitoring.database.sources');
    Route::get('/monitoring/database/sp-templates', [DatabaseController::class, 'index'])->defaults('section', 'sp-templates')->can('monitoring.database.view')->name('monitoring.database.sp-templates');
    Route::get('/monitoring/database/async', [DatabaseController::class, 'indexAsync'])->can('monitoring.database.view')->name('monitoring.database.async');
    Route::get('/monitoring/database/export', [DatabaseController::class, 'export'])->can('monitoring.database.view')->name('monitoring.database.export');

    Route::get('/monitoring/domains', [DomainsController::class, 'index'])->can('monitoring.domains.view')->name('monitoring.domains');
    Route::get('/monitoring/domains/async', [DomainsController::class, 'indexAsync'])->can('monitoring.domains.view')->name('monitoring.domains.async');

    // ++++++ MONITORING - LOGS (LOG MODEL, LOG SERVICES, LOG LOGIN)
    Route::get('/monitoring/logs/models', [MonitoringLogController::class, 'models'])->can('monitoring.logs.models.view')->name('monitoring.logs.models');
    Route::get('/monitoring/logs/models/async', [MonitoringLogController::class, 'modelsAsync'])->can('monitoring.logs.models.view')->name('monitoring.logs.models.async');

    Route::get('/monitoring/logs/services', [MonitoringLogController::class, 'services'])->can('monitoring.logs.services.view')->name('monitoring.logs.services');
    Route::get('/monitoring/logs/services/async', [MonitoringLogController::class, 'servicesAsync'])->can('monitoring.logs.services.view')->name('monitoring.logs.services.async');

    Route::get('/monitoring/logs/logins', [MonitoringLogController::class, 'logins'])->can('monitoring.logs.logins.view')->name('monitoring.logs.logins');
    Route::get('/monitoring/logs/logins/async', [MonitoringLogController::class, 'loginsAsync'])->can('monitoring.logs.logins.view')->name('monitoring.logs.logins.async');
    //++++++ END OF MONITORING - INFRASTRUCTURE & ANALYTICS

    // -------------------------------------------------------------------------
    // [App: Master Data & RBAC]
    // -------------------------------------------------------------------------

    // ++++++ MASTER - DASHBOARD MASTER
    // [FE - PAGE]
    Route::get('/master', fn() => redirect()->route('master.dashboard'))->can('master.dashboard.view')->name('master.index');
    Route::get('/master/dashboard', [MasterDashboardController::class, 'index'])->can('master.dashboard.view')->name('master.dashboard');
    // [FE - ASYNC]
    // Memuat partial KPI cards & 5 grafik Chart.js statistik Master Data (App, Module, Permission, Role, Users)
    Route::get('/master/dashboard/async', [MasterDashboardController::class, 'indexAsync'])->name('master.dashboard.async');
    //++++++ END OF MASTER - DASHBOARD MASTER

    // ++++++ MASTER - ROLE & ROLE PERMISSION
    // [FE - PAGE]
    Route::get('/master/role', [RoleController::class, 'index'])->can('master.role.view')->name('master.role');
    Route::get('/master/role/{id}/createrolepermission', [RoleController::class, 'createRolePermission'])->can('master.role.permission')->name('master.role.createrolepermission');
    // [FE - ASYNC]
    // Memuat partial tabel daftar Role global beserta jumlah user & permission
    Route::get('/master/role/async', [RoleController::class, 'indexAsync'])->name('master.role.async');
    //++++++ END OF MASTER - ROLE & ROLE PERMISSION

    // ++++++ MASTER - APP
    // [FE - PAGE]
    Route::get('/master/app', [AppController::class, 'index'])->can('master.app.view')->name('master.app');
    // [FE - ASYNC]
    // Memuat partial tabel daftar App pada hierarki RBAC beserta jumlah module
    Route::get('/master/app/async', [AppController::class, 'indexAsync'])->name('master.app.async');
    //++++++ END OF MASTER - APP

    // ++++++ MASTER - PERMISSION
    // [FE - PAGE]
    Route::get('/master/permission', [PermissionController::class, 'index'])->can('master.permission.view')->name('master.permission');
    // [FE - ASYNC]
    // Memuat partial tabel daftar Permission global (<app>.<module>.<fiture>) dengan filter module & pencarian
    Route::get('/master/permission/async', [PermissionController::class, 'indexAsync'])->name('master.permission.async');
    //++++++ END OF MASTER - PERMISSION

    // ++++++ MASTER - MODULE
    // [FE - PAGE]
    Route::get('/master/module', [ModuleController::class, 'index'])->can('master.module.view')->name('master.module');
    // [FE - ASYNC]
    // Memuat partial tabel daftar Module per App beserta jumlah permission
    Route::get('/master/module/async', [ModuleController::class, 'indexAsync'])->name('master.module.async');
    //++++++ END OF MASTER - MODULE

    // ++++++ MASTER - USERS
    // [FE - PAGE]
    Route::get('/master/users', [UsersController::class, 'index'])->can('master.users.view')->name('master.users');
    // [FE - ASYNC]
    // Memuat partial tabel daftar Users beserta role tunggal yang dimiliki
    Route::get('/master/users/async', [UsersController::class, 'indexAsync'])->name('master.users.async');
    //++++++ END OF MASTER - USERS

    // ++++++ MASTER - ACTIVE AUTHORIZATION MATRIX
    // [FE - PAGE]
    Route::get('/master/active-authorization', [ActiveAuthorizationController::class, 'index'])->can('master.active-authorization.view')->name('master.active-authorization');
    // [FE - ASYNC]
    // Memuat partial 3 summary distinct (App, Role, Permission aktif), 3 grafik Chart.js & tabel matriks detail user
    Route::get('/master/active-authorization/async', [ActiveAuthorizationController::class, 'indexAsync'])->name('master.active-authorization.async');
    //++++++ END OF MASTER - ACTIVE AUTHORIZATION MATRIX

    // ++++++ MASTER - PROJECT ROLE (WORKSPACE PROJECT RBAC)
    Route::get('/master/project-role', [ProjectRoleController::class, 'index'])->can('master.project-role.view')->name('master.project-role');
    Route::get('/master/project-role/async', [ProjectRoleController::class, 'indexAsync'])->can('master.project-role.view')->name('master.project-role.async');
    Route::get('/master/project-role/{id}/createrolepermission', [ProjectRoleController::class, 'createRolePermission'])->can('master.project-role.permission')->name('master.project-role.createrolepermission');
    //++++++ END OF MASTER - PROJECT ROLE

    // ++++++ MASTER - PROJECT MODULE (WORKSPACE PROJECT RBAC)
    Route::get('/master/project-module', [ProjectModuleController::class, 'index'])->can('master.project-module.view')->name('master.project-module');
    Route::get('/master/project-module/async', [ProjectModuleController::class, 'indexAsync'])->can('master.project-module.view')->name('master.project-module.async');
    //++++++ END OF MASTER - PROJECT MODULE

    // ++++++ MASTER - PROJECT PERMISSION (WORKSPACE PROJECT RBAC)
    Route::get('/master/project-permission', [ProjectPermissionController::class, 'index'])->can('master.project-permission.view')->name('master.project-permission');
    Route::get('/master/project-permission/async', [ProjectPermissionController::class, 'indexAsync'])->can('master.project-permission.view')->name('master.project-permission.async');
    //++++++ END OF MASTER - PROJECT PERMISSION

    // ++++++ MASTER - PROJECT ACTIVE AUTHORIZATION MATRIX
    Route::get('/master/project-active-authorization', [ProjectActiveAuthorizationController::class, 'index'])->can('master.project-active-authorization.view')->name('master.project-active-authorization');
    Route::get('/master/project-active-authorization/async', [ProjectActiveAuthorizationController::class, 'indexAsync'])->can('master.project-active-authorization.view')->name('master.project-active-authorization.async');
    //++++++ END OF MASTER - PROJECT ACTIVE AUTHORIZATION MATRIX

    // ++++++ MASTER - SLA TIER (STANDAR GLOBAL SLA)
    Route::get('/master/sla-tier', [SlaTierController::class, 'index'])->can('master.sla-tier.view')->name('master.sla-tier');
    Route::get('/master/sla-tier/async', [SlaTierController::class, 'indexAsync'])->can('master.sla-tier.view')->name('master.sla-tier.async');
    //++++++ END OF MASTER - SLA TIER

    // -------------------------------------------------------------------------
    // [App: Setting]
    // -------------------------------------------------------------------------

    // ++++++ SETTING - PENGATURAN APLIKASI
    // [FE - PAGE]
    Route::get('/setting', fn() => redirect()->route('setting.general'))->name('setting.index');
    Route::get('/setting/general', [GeneralController::class, 'index'])->name('setting.general');
    Route::get('/setting/account', [AccountController::class, 'index'])->name('setting.account');
    Route::get('/setting/account-security', [AccountSecurityController::class, 'index'])->name('setting.account-security');
    Route::get('/setting/kanban', [KanbanController::class, 'index'])->name('setting.kanban');
    Route::get('/setting/notifications', [NotificationsController::class, 'index'])->name('setting.notifications');
    Route::get('/setting/integrations', [IntegrationsController::class, 'index'])->name('setting.integrations');
    Route::get('/setting/security', [SecurityController::class, 'index'])->name('setting.security');
    //++++++ END OF SETTING - PENGATURAN APLIKASI

    // =========================================================================
    // SECTION BE (Service Mutasi Data api-data)
    // =========================================================================

    // -------------------------------------------------------------------------
    // [App: Workspace]
    // -------------------------------------------------------------------------

    // ++++++ WORKSPACE - KANBAN PROJECT (API-DATA)
    Route::post('/workspace/api-data/kanban-project', [KanbanProjectController::class, 'store'])->name('workspace.kanban-project.store');
    Route::put('/workspace/api-data/kanban-project/{project}', [KanbanProjectController::class, 'update'])->name('workspace.kanban-project.update');
    Route::patch('/workspace/api-data/kanban-project/{project}/status', [KanbanProjectController::class, 'updateStatus'])->name('workspace.kanban-project.status');
    Route::delete('/workspace/api-data/kanban-project/{project}', [KanbanProjectController::class, 'destroy'])->name('workspace.kanban-project.destroy');
    //++++++ END OF WORKSPACE - KANBAN PROJECT (API-DATA)

    // ++++++ WORKSPACE - KANBAN TASK (API-DATA)
    Route::post('/workspace/api-data/kanban-task', [KanbanTaskController::class, 'store'])->name('workspace.kanban-task.store');
    Route::post('/workspace/api-data/kanban-task/documents', [KanbanTaskController::class, 'storeDocument'])->name('workspace.kanban-task.documents.store');
    Route::post('/workspace/api-data/kanban-task/github/sync', [KanbanTaskController::class, 'syncGithubStream'])
        ->middleware('project.can:github-stream.sync')
        ->name('workspace.kanban-task.github.sync');
    Route::post('/workspace/api-data/kanban-task/github/config', [KanbanTaskController::class, 'saveGithubConfig'])
        ->middleware('project.can:github-stream.sync')
        ->name('workspace.kanban-task.github.config');
    Route::delete('/workspace/api-data/kanban-task/documents/{document}', [KanbanTaskController::class, 'destroyDocument'])->name('workspace.kanban-task.documents.destroy');
    Route::put('/workspace/api-data/kanban-task/{task}', [KanbanTaskController::class, 'update'])->name('workspace.kanban-task.update');
    Route::patch('/workspace/api-data/kanban-task/{task}/status', [KanbanTaskController::class, 'updateStatus'])->name('workspace.kanban-task.status');
    Route::patch('/workspace/api-data/kanban-task/{task}/subtask', [KanbanTaskController::class, 'toggleSubtask'])->name('workspace.kanban-task.subtask');
    Route::delete('/workspace/api-data/kanban-task/{task}', [KanbanTaskController::class, 'destroy'])->name('workspace.kanban-task.destroy');
    //++++++ END OF WORKSPACE - KANBAN TASK (API-DATA)

    // ++++++ WORKSPACE - CALENDAR & TIMELINE (API-DATA)
    Route::patch('/workspace/api-data/calendar-timeline/schedule', [CalendarTimelineController::class, 'updateSchedule'])->name('workspace.calendar-timeline.schedule');
    //++++++ END OF WORKSPACE - CALENDAR & TIMELINE (API-DATA)

    // ++++++ WORKSPACE - TEAMS (API-DATA)
    Route::post('/workspace/api-data/teams/role-permissions', [TeamsController::class, 'syncRolePermissions'])->name('workspace.teams.role-permissions.sync');
    Route::post('/workspace/api-data/teams', [TeamsController::class, 'store'])->name('workspace.teams.store');
    Route::put('/workspace/api-data/teams/{member}', [TeamsController::class, 'update'])->name('workspace.teams.update');
    Route::delete('/workspace/api-data/teams/{member}', [TeamsController::class, 'destroy'])->name('workspace.teams.destroy');
    //++++++ END OF WORKSPACE - TEAMS (API-DATA)

    // ++++++ WORKSPACE - SLA TRACKER (API-DATA)
    Route::post('/workspace/api-data/sla', [SlaController::class, 'store'])->name('workspace.sla.store');
    Route::put('/workspace/api-data/sla/{policy}', [SlaController::class, 'update'])->name('workspace.sla.update');
    Route::delete('/workspace/api-data/sla/{policy}', [SlaController::class, 'destroy'])->name('workspace.sla.destroy');
    //++++++ END OF WORKSPACE - SLA TRACKER (API-DATA)

    // ++++++ WORKSPACE - BOARD WHITEBOARD (API-DATA)
    Route::post('/workspace/api-data/board', [BoardController::class, 'store'])->name('workspace.board.store');
    Route::put('/workspace/api-data/board/{board}', [BoardController::class, 'update'])->name('workspace.board.update');
    Route::delete('/workspace/api-data/board/{board}', [BoardController::class, 'destroy'])->name('workspace.board.destroy');
    //++++++ END OF WORKSPACE - BOARD WHITEBOARD (API-DATA)

    // ++++++ WORKSPACE - MESSAGES (API-DATA)
    Route::post('/workspace/api-data/messages', [MessagesController::class, 'store'])->name('workspace.messages.store');
    Route::delete('/workspace/api-data/messages/{message}', [MessagesController::class, 'destroy'])->name('workspace.messages.destroy');
    //++++++ END OF WORKSPACE - MESSAGES (API-DATA)

    // ++++++ WORKSPACE - SETTING (API-DATA)
    Route::put('/workspace/api-data/setting', [WorkspaceSettingController::class, 'update'])->name('workspace.setting.update');
    //++++++ END OF WORKSPACE - SETTING (API-DATA)

    // -------------------------------------------------------------------------
    // [App: Monitoring] (API-DATA)
    // -------------------------------------------------------------------------
    Route::post('/monitoring/api-data/sync-workspace', [MonitoringDashboardController::class, 'syncWorkspace'])->name('monitoring.sync-workspace');
    Route::post('/monitoring/api-data/domains', [DomainsController::class, 'store'])->name('monitoring.domains.store');
    Route::get('/monitoring/api-data/domains/{id}/delete-impact', [DomainsController::class, 'deleteImpact'])->name('monitoring.domains.delete-impact');
    Route::put('/monitoring/api-data/domains/{id}', [DomainsController::class, 'update'])->name('monitoring.domains.update');
    Route::delete('/monitoring/api-data/domains/{id}', [DomainsController::class, 'destroy'])->name('monitoring.domains.destroy');
    Route::post('/monitoring/api-data/domains/{id}/ping', [DomainsController::class, 'ping'])->name('monitoring.domains.ping');
    Route::post('/monitoring/api-data/domains/scan-ssl', [DomainsController::class, 'scanSsl'])->name('monitoring.domains.scan-ssl');

    Route::post('/monitoring/api-data/servers', [ServersController::class, 'store'])->name('monitoring.servers.store');
    Route::put('/monitoring/api-data/servers/{id}', [ServersController::class, 'update'])->name('monitoring.servers.update');
    Route::delete('/monitoring/api-data/servers/{id}', [ServersController::class, 'destroy'])->name('monitoring.servers.destroy');

    Route::post('/monitoring/api-data/database', [DatabaseController::class, 'store'])->name('monitoring.database.store');
    Route::put('/monitoring/api-data/database/{id}', [DatabaseController::class, 'update'])->name('monitoring.database.update');
    Route::delete('/monitoring/api-data/database/{id}', [DatabaseController::class, 'destroy'])->name('monitoring.database.destroy');
    Route::post('/monitoring/api-data/database/sources', [DatabaseController::class, 'addDatabase'])->name('monitoring.database.sources.store');
    Route::put('/monitoring/api-data/database/sources/{id}', [DatabaseController::class, 'updateDatabase'])->name('monitoring.database.sources.update');
    Route::post('/monitoring/api-data/database/sources/sync/{id?}', [DatabaseController::class, 'syncDatabase'])->name('monitoring.database.sources.sync');
    Route::delete('/monitoring/api-data/database/sources/{id}', [DatabaseController::class, 'destroyDatabase'])->name('monitoring.database.sources.destroy');
    Route::post('/monitoring/api-data/database/servers', [DatabaseController::class, 'storeServer'])->name('monitoring.database.servers.store');
    Route::put('/monitoring/api-data/database/servers/{id}', [DatabaseController::class, 'updateServer'])->name('monitoring.database.servers.update');
    Route::delete('/monitoring/api-data/database/servers/{id}', [DatabaseController::class, 'destroyServer'])->name('monitoring.database.servers.destroy');
    Route::post('/monitoring/api-data/database/sp-templates', [DatabaseController::class, 'storeSpTemplate'])->name('monitoring.database.sp-templates.store');
    Route::put('/monitoring/api-data/database/sp-templates/{id}', [DatabaseController::class, 'updateSpTemplate'])->name('monitoring.database.sp-templates.update');
    Route::delete('/monitoring/api-data/database/sp-templates/{id}', [DatabaseController::class, 'destroySpTemplate'])->name('monitoring.database.sp-templates.destroy');
    Route::post('/monitoring/api-data/database/types', [DatabaseController::class, 'storeType'])->name('monitoring.database.types.store');
    Route::put('/monitoring/api-data/database/types/{id}', [DatabaseController::class, 'updateType'])->name('monitoring.database.types.update');
    Route::delete('/monitoring/api-data/database/types/{id}', [DatabaseController::class, 'destroyType'])->name('monitoring.database.types.destroy');

    Route::post('/monitoring/api-data/traffic', [TrafficController::class, 'store'])->name('monitoring.traffic.store');
    Route::put('/monitoring/api-data/traffic/{id}', [TrafficController::class, 'update'])->name('monitoring.traffic.update');
    Route::delete('/monitoring/api-data/traffic/{id}', [TrafficController::class, 'destroy'])->name('monitoring.traffic.destroy');
    Route::post('/monitoring/api-data/traffic/{id}/test-request', [TrafficController::class, 'testRequest'])->name('monitoring.traffic.test-request');

    // -------------------------------------------------------------------------
    // [App: Workspace -> Documentation Suite]
    // -------------------------------------------------------------------------

    // ++++++ DOCUMENTATION - BRD (API-DATA)
    Route::post('/workspace/documentation/api-data/brd', [BrdController::class, 'store'])->name('workspace.documentation.brd.store');
    Route::put('/workspace/documentation/api-data/brd/{document}', [BrdController::class, 'update'])->name('workspace.documentation.brd.update');
    Route::delete('/workspace/documentation/api-data/brd/{document}', [BrdController::class, 'destroy'])->name('workspace.documentation.brd.destroy');
    //++++++ END OF DOCUMENTATION - BRD (API-DATA)

    // ++++++ DOCUMENTATION - FSD (API-DATA)
    Route::post('/workspace/documentation/api-data/fsd', [FsdController::class, 'store'])->name('workspace.documentation.fsd.store');
    Route::put('/workspace/documentation/api-data/fsd/{document}', [FsdController::class, 'update'])->name('workspace.documentation.fsd.update');
    Route::delete('/workspace/documentation/api-data/fsd/{document}', [FsdController::class, 'destroy'])->name('workspace.documentation.fsd.destroy');
    //++++++ END OF DOCUMENTATION - FSD (API-DATA)

    // ++++++ DOCUMENTATION - PRD (API-DATA)
    Route::post('/workspace/documentation/api-data/prd', [PrdController::class, 'store'])->name('workspace.documentation.prd.store');
    Route::put('/workspace/documentation/api-data/prd/{document}', [PrdController::class, 'update'])->name('workspace.documentation.prd.update');
    Route::delete('/workspace/documentation/api-data/prd/{document}', [PrdController::class, 'destroy'])->name('workspace.documentation.prd.destroy');
    //++++++ END OF DOCUMENTATION - PRD (API-DATA)

    // ++++++ DOCUMENTATION - ERD (API-DATA)
    Route::post('/workspace/documentation/api-data/erd', [ErdController::class, 'store'])->name('workspace.documentation.erd.store');
    Route::put('/workspace/documentation/api-data/erd/{document}', [ErdController::class, 'update'])->name('workspace.documentation.erd.update');
    Route::delete('/workspace/documentation/api-data/erd/{document}', [ErdController::class, 'destroy'])->name('workspace.documentation.erd.destroy');
    //++++++ END OF DOCUMENTATION - ERD (API-DATA)

    // ++++++ DOCUMENTATION - BLUEPRINTS (API-DATA)
    Route::post('/workspace/documentation/api-data/blueprints', [BlueprintsController::class, 'store'])->name('workspace.documentation.blueprints.store');
    Route::put('/workspace/documentation/api-data/blueprints/{document}', [BlueprintsController::class, 'update'])->name('workspace.documentation.blueprints.update');
    Route::delete('/workspace/documentation/api-data/blueprints/{document}', [BlueprintsController::class, 'destroy'])->name('workspace.documentation.blueprints.destroy');
    //++++++ END OF DOCUMENTATION - BLUEPRINTS (API-DATA)

    // ++++++ DOCUMENTATION - DOCUMENT STUDIO (API-DATA)
    Route::put('/workspace/documentation/api-data/documents/{document}/content', [KanbanTaskController::class, 'updateDocumentContent'])->name('workspace.documentation.documents.update-content');
    //++++++ END OF DOCUMENTATION - DOCUMENT STUDIO (API-DATA)

    // ++++++ DOCUMENTATION - DOCUMENT TEMPLATES (API-DATA)
    Route::post('/workspace/documentation/api-data/document-templates', [DocumentTemplateController::class, 'store'])->name('workspace.documentation.document-templates.store');
    Route::put('/workspace/documentation/api-data/document-templates/{template}', [DocumentTemplateController::class, 'update'])->name('workspace.documentation.document-templates.update');
    Route::post('/workspace/documentation/api-data/document-templates/{template}/clone', [DocumentTemplateController::class, 'clone'])->name('workspace.documentation.document-templates.clone');
    Route::delete('/workspace/documentation/api-data/document-templates/{template}', [DocumentTemplateController::class, 'destroy'])->name('workspace.documentation.document-templates.destroy');
    //++++++ END OF DOCUMENTATION - DOCUMENT TEMPLATES (API-DATA)

    // ++++++ UNIFIED CMS STUDIO (API-DATA)
    Route::put('/workspace/cms/api-data/{doc_source}/{doc_type}/content', [CmsController::class, 'updateContent'])->name('workspace.cms.update-content');
    //++++++ END OF UNIFIED CMS STUDIO (API-DATA)

    // ++++++ DOCUMENTATION - TRACKING VERSION (API-DATA)
    Route::post('/workspace/documentation/api-data/tracking-version/bump', [TrackingVersionController::class, 'bumpVersion'])->name('workspace.documentation.tracking-version.bump');
    //++++++ END OF DOCUMENTATION - TRACKING VERSION (API-DATA)

    // ++++++ DOCUMENTATION - COMMENTS (API-DATA)
    Route::post('/workspace/documentation/api-data/comments', [DocumentCommentController::class, 'store'])->name('workspace.documentation.comments.store');
    Route::put('/workspace/documentation/api-data/comments/{comment}', [DocumentCommentController::class, 'update'])->name('workspace.documentation.comments.update');
    Route::patch('/workspace/documentation/api-data/comments/{comment}/resolve', [DocumentCommentController::class, 'toggleResolve'])->name('workspace.documentation.comments.resolve');
    Route::delete('/workspace/documentation/api-data/comments/{comment}', [DocumentCommentController::class, 'destroy'])->name('workspace.documentation.comments.destroy');
    //++++++ END OF DOCUMENTATION - COMMENTS (API-DATA)

    // -------------------------------------------------------------------------
    // [App: Master Data & RBAC]
    // -------------------------------------------------------------------------

    // ++++++ MASTER - ROLE & ROLE PERMISSION (API-DATA)
    Route::post('/master/api-data/role', [RoleController::class, 'store'])->name('master.role.store');
    Route::put('/master/api-data/role/{role}', [RoleController::class, 'update'])->name('master.role.update');
    Route::delete('/master/api-data/role/{role}', [RoleController::class, 'destroy'])->name('master.role.destroy');
    Route::post('/master/api-data/role/{id}/storerolepermission', [RoleController::class, 'storeRolePermission'])->name('master.role.storerolepermission');
    Route::post('/master/api-data/role/{id}/storegrouprolepermission', [RoleController::class, 'storeGroupRolePermission'])->name('master.role.storegrouprolepermission');
    //++++++ END OF MASTER - ROLE & ROLE PERMISSION (API-DATA)

    // ++++++ MASTER - APP (API-DATA)
    Route::post('/master/api-data/app', [AppController::class, 'store'])->name('master.app.store');
    Route::put('/master/api-data/app/{app}', [AppController::class, 'update'])->name('master.app.update');
    Route::delete('/master/api-data/app/{app}', [AppController::class, 'destroy'])->name('master.app.destroy');
    //++++++ END OF MASTER - APP (API-DATA)

    // ++++++ MASTER - PERMISSION (API-DATA)
    Route::post('/master/api-data/permission', [PermissionController::class, 'store'])->name('master.permission.store');
    Route::put('/master/api-data/permission/{permission}', [PermissionController::class, 'update'])->name('master.permission.update');
    Route::delete('/master/api-data/permission/{permission}', [PermissionController::class, 'destroy'])->name('master.permission.destroy');
    //++++++ END OF MASTER - PERMISSION (API-DATA)

    // ++++++ MASTER - PROJECT ROLE (API-DATA)
    Route::post('/master/api-data/project-role', [ProjectRoleController::class, 'store'])->name('master.project-role.store');
    Route::put('/master/api-data/project-role/{id}', [ProjectRoleController::class, 'update'])->name('master.project-role.update');
    Route::delete('/master/api-data/project-role/{id}', [ProjectRoleController::class, 'destroy'])->name('master.project-role.destroy');
    Route::post('/master/api-data/project-role/{id}/createrolepermission', [ProjectRoleController::class, 'syncPermissions'])->name('master.project-role.sync-permission');
    //++++++ END OF MASTER - PROJECT ROLE (API-DATA)

    // ++++++ MASTER - PROJECT MODULE (API-DATA)
    Route::post('/master/api-data/project-module', [ProjectModuleController::class, 'store'])->name('master.project-module.store');
    Route::put('/master/api-data/project-module/{id}', [ProjectModuleController::class, 'update'])->name('master.project-module.update');
    Route::delete('/master/api-data/project-module/{id}', [ProjectModuleController::class, 'destroy'])->name('master.project-module.destroy');
    //++++++ END OF MASTER - PROJECT MODULE (API-DATA)

    // ++++++ MASTER - PROJECT PERMISSION (API-DATA)
    Route::post('/master/api-data/project-permission', [ProjectPermissionController::class, 'store'])->name('master.project-permission.store');
    Route::put('/master/api-data/project-permission/{id}', [ProjectPermissionController::class, 'update'])->name('master.project-permission.update');
    Route::delete('/master/api-data/project-permission/{id}', [ProjectPermissionController::class, 'destroy'])->name('master.project-permission.destroy');
    //++++++ END OF MASTER - PROJECT PERMISSION (API-DATA)

    // ++++++ MASTER - MODULE (API-DATA)
    Route::post('/master/api-data/module', [ModuleController::class, 'store'])->name('master.module.store');
    Route::put('/master/api-data/module/{module}', [ModuleController::class, 'update'])->name('master.module.update');
    Route::delete('/master/api-data/module/{module}', [ModuleController::class, 'destroy'])->name('master.module.destroy');
    //++++++ END OF MASTER - MODULE (API-DATA)

    // ++++++ MASTER - USERS (API-DATA)
    Route::post('/master/api-data/users', [UsersController::class, 'store'])->name('master.users.store');
    Route::put('/master/api-data/users/{user}', [UsersController::class, 'update'])->name('master.users.update');
    Route::delete('/master/api-data/users/{user}', [UsersController::class, 'destroy'])->name('master.users.destroy');
    //++++++ END OF MASTER - USERS (API-DATA)

    // ++++++ MASTER - SLA TIER (API-DATA)
    Route::post('/master/api-data/sla-tier', [SlaTierController::class, 'store'])->name('master.sla-tier.store');
    Route::put('/master/api-data/sla-tier/{id}', [SlaTierController::class, 'update'])->name('master.sla-tier.update');
    Route::delete('/master/api-data/sla-tier/{id}', [SlaTierController::class, 'destroy'])->name('master.sla-tier.destroy');
    //++++++ END OF MASTER - SLA TIER (API-DATA)
});

require __DIR__ . '/auth.php';
