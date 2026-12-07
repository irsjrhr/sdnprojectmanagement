<?php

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
    Route::get('/', function () {
        return redirect()->route('workspace.kanban-project');
    });

    Route::prefix('workspace')->name('workspace.')->group(function () {
        Route::get('/dashboard', [WorkspaceDashboardController::class, 'index'])->name('dashboard');
        Route::get('/kanban-project', [KanbanProjectController::class, 'index'])->name('kanban-project');
        Route::get('/kanban-task', [KanbanTaskController::class, 'index'])->name('kanban-task');
        Route::get('/calendar-timeline', [CalendarTimelineController::class, 'index'])->name('calendar-timeline');
        Route::get('/timeline', fn () => redirect()->route('workspace.calendar-timeline'))->name('timeline');
        Route::get('/teams', [TeamsController::class, 'index'])->name('teams');
        Route::get('/sla', [SlaController::class, 'index'])->name('sla');
        Route::get('/board', [BoardController::class, 'index'])->name('board');
        Route::get('/messages', [MessagesController::class, 'index'])->name('messages');
        Route::get('/category-status', [CategoryStatusController::class, 'index'])->name('category-status');
        Route::get('/setting', [WorkspaceSettingController::class, 'index'])->name('setting');

        Route::prefix('documentation')->name('documentation.')->group(function () {
            Route::get('/brd', [BrdController::class, 'index'])->name('brd');
            Route::get('/fsd', [FsdController::class, 'index'])->name('fsd');
            Route::get('/prd', [PrdController::class, 'index'])->name('prd');
            Route::get('/erd', [ErdController::class, 'index'])->name('erd');
            Route::get('/blueprints', [BlueprintsController::class, 'index'])->name('blueprints');
            Route::get('/tracking-version', [TrackingVersionController::class, 'index'])->name('tracking-version');
        });
    });

    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/', fn () => redirect()->route('monitoring.dashboard'))->name('index');
        Route::get('/dashboard', [MonitoringDashboardController::class, 'index'])->name('dashboard');
        Route::get('/servers', [ServersController::class, 'index'])->name('servers');
        Route::get('/traffic', [TrafficController::class, 'index'])->name('traffic');
        Route::get('/database', [DatabaseController::class, 'index'])->name('database');
        Route::get('/domains', [DomainsController::class, 'index'])->name('domains');
    });

    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/', fn () => redirect()->route('master.dashboard'))->name('index');

        // --- Module: Dashboard Master ---
        Route::middleware('role_or_permission:super admin|master.dashboard.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/dashboard', [MasterDashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/async', [MasterDashboardController::class, 'indexAsync'])->name('dashboard.async');
        });

        // --- Module: Role & Role Permission ---
        Route::middleware('role_or_permission:super admin|master.role.manage')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/role', [RoleController::class, 'index'])->name('role');
            Route::get('/role/async', [RoleController::class, 'indexAsync'])->name('role.async');
            Route::get('/role/{id}/createrolepermission', [RoleController::class, 'createRolePermission'])->name('role.createrolepermission');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /master/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/role', [RoleController::class, 'store'])->name('role.store');
                Route::put('/role/{role}', [RoleController::class, 'update'])->name('role.update');
                Route::delete('/role/{role}', [RoleController::class, 'destroy'])->name('role.destroy');
                Route::post('/role/{id}/storerolepermission', [RoleController::class, 'storeRolePermission'])->name('role.storerolepermission');
                Route::post('/role/{id}/storegrouprolepermission', [RoleController::class, 'storeGroupRolePermission'])->name('role.storegrouprolepermission');
            });
        });

        // --- Module: App & Module Management ---
        Route::middleware('role_or_permission:super admin|master.permission.manage')->group(function () {
            // [FE] View Halaman & Partial Async App
            Route::get('/app', [AppController::class, 'index'])->name('app');
            Route::get('/app/async', [AppController::class, 'indexAsync'])->name('app.async');

            // [BE - SERVICE] Mutasi Data App (Prefix URL: /master/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/app', [AppController::class, 'store'])->name('app.store');
                Route::put('/app/{app}', [AppController::class, 'update'])->name('app.update');
                Route::delete('/app/{app}', [AppController::class, 'destroy'])->name('app.destroy');
            });

            // [FE] View Halaman & Partial Async Permission
            Route::get('/permission', [PermissionController::class, 'index'])->name('permission');
            Route::get('/permission/async', [PermissionController::class, 'indexAsync'])->name('permission.async');

            // [BE - SERVICE] Mutasi Data Permission (Prefix URL: /master/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/permission', [PermissionController::class, 'store'])->name('permission.store');
                Route::put('/permission/{permission}', [PermissionController::class, 'update'])->name('permission.update');
                Route::delete('/permission/{permission}', [PermissionController::class, 'destroy'])->name('permission.destroy');
            });

            // [FE] View Halaman & Partial Async Module
            Route::get('/module', [ModuleController::class, 'index'])->name('module');
            Route::get('/module/async', [ModuleController::class, 'indexAsync'])->name('module.async');

            // [BE - SERVICE] Mutasi Data Module (Prefix URL: /master/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/module', [ModuleController::class, 'store'])->name('module.store');
                Route::put('/module/{module}', [ModuleController::class, 'update'])->name('module.update');
                Route::delete('/module/{module}', [ModuleController::class, 'destroy'])->name('module.destroy');
            });
        });

        // --- Module: Users ---
        Route::middleware('role_or_permission:super admin|master.users.manage')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/users', [UsersController::class, 'index'])->name('users');
            Route::get('/users/async', [UsersController::class, 'indexAsync'])->name('users.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /master/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/users', [UsersController::class, 'store'])->name('users.store');
                Route::put('/users/{user}', [UsersController::class, 'update'])->name('users.update');
                Route::delete('/users/{user}', [UsersController::class, 'destroy'])->name('users.destroy');
            });
        });
    });

    Route::prefix('setting')->name('setting.')->group(function () {
        Route::get('/', fn () => redirect()->route('setting.general'))->name('index');
        Route::get('/general', [GeneralController::class, 'index'])->name('general');
        Route::get('/account', [AccountController::class, 'index'])->name('account');
        Route::get('/account-security', [AccountSecurityController::class, 'index'])->name('account-security');
        Route::get('/kanban', [KanbanController::class, 'index'])->name('kanban');
        Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications');
        Route::get('/integrations', [IntegrationsController::class, 'index'])->name('integrations');
        Route::get('/security', [SecurityController::class, 'index'])->name('security');
    });
});

require __DIR__.'/auth.php';
