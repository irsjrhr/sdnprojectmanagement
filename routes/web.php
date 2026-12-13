<?php

use App\Http\Controllers\Master\ActiveAuthorizationController;
use App\Http\Controllers\Master\AppController;
use App\Http\Controllers\Master\DashboardController as MasterDashboardController;
use App\Http\Controllers\Master\ModuleController;
use App\Http\Controllers\Master\PermissionController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\UsersController;
use App\Http\Controllers\Monitoring\DashboardController as MonitoringDashboardController;
use App\Http\Controllers\Monitoring\DatabaseController;
use App\Http\Controllers\Monitoring\DomainsController;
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
use App\Http\Controllers\Workspace\DashboardController as WorkspaceDashboardController;
use App\Http\Controllers\Workspace\Documentation\BlueprintsController;
use App\Http\Controllers\Workspace\Documentation\BrdController;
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
    Route::get('/workspace/dashboard/async', [WorkspaceDashboardController::class, 'indexAsync'])->name('workspace.dashboard.async');
    //++++++ END OF WORKSPACE - DASHBOARD WORKSPACE

    // ++++++ WORKSPACE - KANBAN PROJECT
    // [FE - PAGE]
    Route::get('/workspace/kanban-project', [KanbanProjectController::class, 'index'])->can('workspace.kanban-project.view')->name('workspace.kanban-project');
    // [FE - ASYNC]
    Route::get('/workspace/kanban-project/async', [KanbanProjectController::class, 'indexAsync'])->name('workspace.kanban-project.async');
    Route::get('/workspace/kanban-project/dashboard-async', [KanbanProjectController::class, 'dashboardAsync'])->name('workspace.kanban-project.dashboard.async');
    //++++++ END OF WORKSPACE - KANBAN PROJECT

    // ++++++ WORKSPACE - KANBAN TASK
    // [FE - PAGE]
    Route::get('/workspace/kanban-task', [KanbanTaskController::class, 'index'])->can('workspace.kanban-task.view')->name('workspace.kanban-task');
    Route::get('/workspace/kanban-task/documents/{document}/download', [KanbanTaskController::class, 'downloadDocument'])->can('workspace.kanban-task.view')->name('workspace.kanban-task.documents.download');
    // [FE - ASYNC]
    Route::get('/workspace/kanban-task/async', [KanbanTaskController::class, 'indexAsync'])
        ->middleware('project.can:kanban-board.view|board-list-view.view')
        ->name('workspace.kanban-task.async');
    Route::get('/workspace/kanban-task/board-list-async', [KanbanTaskController::class, 'boardListAsync'])
        ->middleware('project.can:board-list-view.view')
        ->name('workspace.kanban-task.board-list.async');
    Route::get('/workspace/kanban-task/timeline-async', [KanbanTaskController::class, 'timelineAsync'])
        ->middleware('project.can:calendar-timeline.view')
        ->name('workspace.kanban-task.timeline.async');
    Route::get('/workspace/kanban-task/dashboard-async', [KanbanTaskController::class, 'dashboardAsync'])
        ->middleware('project.can:portofolio-dashboard.view')
        ->name('workspace.kanban-task.dashboard.async');
    Route::get('/workspace/kanban-task/sprint-analytics', [KanbanTaskController::class, 'sprintAnalyticsAsync'])
        ->middleware('project.can:sprint-analytics.view')
        ->name('workspace.kanban-task.sprint-analytics');
    Route::get('/workspace/kanban-task/documents-async', [KanbanTaskController::class, 'documentsAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.kanban-task.documents.async');
    Route::get('/workspace/kanban-task/documentation-hub-async', [KanbanTaskController::class, 'documentationHubAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.kanban-task.documentation-hub.async');
    Route::get('/workspace/kanban-task/boards-async', [KanbanTaskController::class, 'boardsAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.kanban-task.boards.async');
    Route::get('/workspace/kanban-task/teams-hub-async', [KanbanTaskController::class, 'teamsHubAsync'])
        ->middleware('project.can:teams.view')
        ->name('workspace.kanban-task.teams-hub.async');
    Route::get('/workspace/kanban-task/whiteboard-hub-async', [KanbanTaskController::class, 'whiteboardHubAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.kanban-task.whiteboard-hub.async');
    Route::get('/workspace/kanban-task/setting-async', [KanbanTaskController::class, 'settingAsync'])
        ->middleware('project.can:setting.view')
        ->name('workspace.kanban-task.setting.async');
    Route::get('/workspace/kanban-task/github-async', [KanbanTaskController::class, 'githubAsync'])
        ->middleware('project.can:github-stream.view')
        ->name('workspace.kanban-task.github.async');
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
    Route::get('/workspace/category-status/async', [CategoryStatusController::class, 'indexAsync'])->name('workspace.category-status.async');
    //++++++ END OF WORKSPACE - CATEGORY STATUS

    // ++++++ WORKSPACE - TEAMS
    // [FE - PAGE]
    Route::get('/workspace/teams', [TeamsController::class, 'index'])->can('workspace.teams.view')->name('workspace.teams');
    // [FE - ASYNC]
    Route::get('/workspace/teams/async', [TeamsController::class, 'indexAsync'])
        ->middleware('project.can:teams.view')
        ->name('workspace.teams.async');
    Route::get('/workspace/teams/role-permissions-async', [TeamsController::class, 'rolePermissionsAsync'])->name('workspace.teams.role-permissions.async');
    //++++++ END OF WORKSPACE - TEAMS

    // ++++++ WORKSPACE - SLA TRACKER
    // [FE - PAGE]
    Route::get('/workspace/sla', [SlaController::class, 'index'])->can('workspace.sla.view')->name('workspace.sla');
    // [FE - ASYNC]
    Route::get('/workspace/sla/async', [SlaController::class, 'indexAsync'])->name('workspace.sla.async');
    //++++++ END OF WORKSPACE - SLA TRACKER

    // ++++++ WORKSPACE - BOARD (WHITEBOARD)
    // [FE - PAGE]
    Route::get('/workspace/board', [BoardController::class, 'index'])->can('workspace.board.view')->name('workspace.board');
    // [FE - ASYNC]
    Route::get('/workspace/board/async', [BoardController::class, 'indexAsync'])
        ->middleware('project.can:board-whiteboard.view')
        ->name('workspace.board.async');
    //++++++ END OF WORKSPACE - BOARD (WHITEBOARD)

    // ++++++ WORKSPACE - MESSAGES
    // [FE - PAGE]
    Route::get('/workspace/messages', [MessagesController::class, 'index'])->can('workspace.messages.view')->name('workspace.messages');
    // [FE - ASYNC]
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
    Route::get('/workspace/documentation/brd/async', [BrdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.brd.async');
    //++++++ END OF DOCUMENTATION - BRD

    // ++++++ DOCUMENTATION - FSD
    // [FE - PAGE]
    Route::get('/workspace/documentation/fsd', [FsdController::class, 'index'])->can('workspace.documentation.fsd.view')->name('workspace.documentation.fsd');
    // [FE - ASYNC]
    Route::get('/workspace/documentation/fsd/async', [FsdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.fsd.async');
    //++++++ END OF DOCUMENTATION - FSD

    // ++++++ DOCUMENTATION - PRD
    // [FE - PAGE]
    Route::get('/workspace/documentation/prd', [PrdController::class, 'index'])->can('workspace.documentation.prd.view')->name('workspace.documentation.prd');
    // [FE - ASYNC]
    Route::get('/workspace/documentation/prd/async', [PrdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.prd.async');
    //++++++ END OF DOCUMENTATION - PRD

    // ++++++ DOCUMENTATION - ERD
    // [FE - PAGE]
    Route::get('/workspace/documentation/erd', [ErdController::class, 'index'])->can('workspace.documentation.erd.view')->name('workspace.documentation.erd');
    // [FE - ASYNC]
    Route::get('/workspace/documentation/erd/async', [ErdController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.erd.async');
    //++++++ END OF DOCUMENTATION - ERD

    // ++++++ DOCUMENTATION - BLUEPRINTS
    // [FE - PAGE]
    Route::get('/workspace/documentation/blueprints', [BlueprintsController::class, 'index'])->can('workspace.documentation.blueprints.view')->name('workspace.documentation.blueprints');
    // [FE - ASYNC]
    Route::get('/workspace/documentation/blueprints/async', [BlueprintsController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.blueprints.async');
    //++++++ END OF DOCUMENTATION - BLUEPRINTS

    // ++++++ DOCUMENTATION - TRACKING VERSION
    // [FE - PAGE]
    Route::get('/workspace/documentation/tracking-version', [TrackingVersionController::class, 'index'])->can('workspace.documentation.tracking-version.view')->name('workspace.documentation.tracking-version');
    // [FE - ASYNC]
    Route::get('/workspace/documentation/tracking-version/async', [TrackingVersionController::class, 'indexAsync'])
        ->middleware('project.can:documentation.view')
        ->name('workspace.documentation.tracking-version.async');
    //++++++ END OF DOCUMENTATION - TRACKING VERSION

    // -------------------------------------------------------------------------
    // [App: Monitoring]
    // -------------------------------------------------------------------------

    // ++++++ MONITORING - INFRASTRUCTURE & ANALYTICS
    // [FE - PAGE]
    Route::get('/monitoring', fn() => redirect()->route('monitoring.dashboard'))->name('monitoring.index');
    Route::get('/monitoring/dashboard', [MonitoringDashboardController::class, 'index'])->name('monitoring.dashboard');
    Route::get('/monitoring/servers', [ServersController::class, 'index'])->name('monitoring.servers');
    Route::get('/monitoring/traffic', [TrafficController::class, 'index'])->name('monitoring.traffic');
    Route::get('/monitoring/database', [DatabaseController::class, 'index'])->name('monitoring.database');
    Route::get('/monitoring/domains', [DomainsController::class, 'index'])->name('monitoring.domains');
    //++++++ END OF MONITORING - INFRASTRUCTURE & ANALYTICS

    // -------------------------------------------------------------------------
    // [App: Master Data & RBAC]
    // -------------------------------------------------------------------------

    // ++++++ MASTER - DASHBOARD MASTER
    // [FE - PAGE]
    Route::get('/master', fn() => redirect()->route('master.dashboard'))->can('master.dashboard.view')->name('master.index');
    Route::get('/master/dashboard', [MasterDashboardController::class, 'index'])->can('master.dashboard.view')->name('master.dashboard');
    // [FE - ASYNC]
    Route::get('/master/dashboard/async', [MasterDashboardController::class, 'indexAsync'])->name('master.dashboard.async');
    //++++++ END OF MASTER - DASHBOARD MASTER

    // ++++++ MASTER - ROLE & ROLE PERMISSION
    // [FE - PAGE]
    Route::get('/master/role', [RoleController::class, 'index'])->can('master.role.view')->name('master.role');
    Route::get('/master/role/{id}/createrolepermission', [RoleController::class, 'createRolePermission'])->can('master.role.permission')->name('master.role.createrolepermission');
    // [FE - ASYNC]
    Route::get('/master/role/async', [RoleController::class, 'indexAsync'])->name('master.role.async');
    //++++++ END OF MASTER - ROLE & ROLE PERMISSION

    // ++++++ MASTER - APP
    // [FE - PAGE]
    Route::get('/master/app', [AppController::class, 'index'])->can('master.app.view')->name('master.app');
    // [FE - ASYNC]
    Route::get('/master/app/async', [AppController::class, 'indexAsync'])->name('master.app.async');
    //++++++ END OF MASTER - APP

    // ++++++ MASTER - PERMISSION
    // [FE - PAGE]
    Route::get('/master/permission', [PermissionController::class, 'index'])->can('master.permission.view')->name('master.permission');
    // [FE - ASYNC]
    Route::get('/master/permission/async', [PermissionController::class, 'indexAsync'])->name('master.permission.async');
    //++++++ END OF MASTER - PERMISSION

    // ++++++ MASTER - MODULE
    // [FE - PAGE]
    Route::get('/master/module', [ModuleController::class, 'index'])->can('master.module.view')->name('master.module');
    // [FE - ASYNC]
    Route::get('/master/module/async', [ModuleController::class, 'indexAsync'])->name('master.module.async');
    //++++++ END OF MASTER - MODULE

    // ++++++ MASTER - USERS
    // [FE - PAGE]
    Route::get('/master/users', [UsersController::class, 'index'])->can('master.users.view')->name('master.users');
    // [FE - ASYNC]
    Route::get('/master/users/async', [UsersController::class, 'indexAsync'])->name('master.users.async');
    //++++++ END OF MASTER - USERS

    // ++++++ MASTER - ACTIVE AUTHORIZATION MATRIX
    // [FE - PAGE]
    Route::get('/master/active-authorization', [ActiveAuthorizationController::class, 'index'])->can('master.active-authorization.view')->name('master.active-authorization');
    // [FE - ASYNC]
    Route::get('/master/active-authorization/async', [ActiveAuthorizationController::class, 'indexAsync'])->name('master.active-authorization.async');
    //++++++ END OF MASTER - ACTIVE AUTHORIZATION MATRIX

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

    // ++++++ DOCUMENTATION - TRACKING VERSION (API-DATA)
    Route::post('/workspace/documentation/api-data/tracking-version/bump', [TrackingVersionController::class, 'bumpVersion'])->name('workspace.documentation.tracking-version.bump');
    //++++++ END OF DOCUMENTATION - TRACKING VERSION (API-DATA)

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
});

require __DIR__ . '/auth.php';
