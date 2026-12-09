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
        // --- Module: Dashboard Workspace ---
        Route::middleware('role_or_permission:super admin|workspace.dashboard.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/dashboard', [WorkspaceDashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/async', [WorkspaceDashboardController::class, 'indexAsync'])->name('dashboard.async');
        });

        // --- Module: Kanban Project ---
        Route::middleware('role_or_permission:super admin|workspace.kanban-project.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/kanban-project', [KanbanProjectController::class, 'index'])->name('kanban-project');
            Route::get('/kanban-project/async', [KanbanProjectController::class, 'indexAsync'])->name('kanban-project.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/kanban-project', [KanbanProjectController::class, 'store'])
                    ->middleware('role_or_permission:super admin|workspace.kanban-project.create')
                    ->name('kanban-project.store');
                Route::put('/kanban-project/{project}', [KanbanProjectController::class, 'update'])
                    ->middleware('role_or_permission:super admin|workspace.kanban-project.update')
                    ->name('kanban-project.update');
                Route::patch('/kanban-project/{project}/status', [KanbanProjectController::class, 'updateStatus'])
                    ->middleware('role_or_permission:super admin|workspace.kanban-project.update')
                    ->name('kanban-project.status');
                Route::delete('/kanban-project/{project}', [KanbanProjectController::class, 'destroy'])
                    ->middleware('role_or_permission:super admin|workspace.kanban-project.delete')
                    ->name('kanban-project.destroy');
            });
        });

        // --- Module: Kanban Task ---
        Route::middleware('role_or_permission:super admin|workspace.kanban-task.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/kanban-task', [KanbanTaskController::class, 'index'])->name('kanban-task');
            Route::get('/kanban-task/async', [KanbanTaskController::class, 'indexAsync'])->name('kanban-task.async');
            Route::get('/kanban-task/sprint-analytics', [KanbanTaskController::class, 'sprintAnalyticsAsync'])->name('kanban-task.sprint-analytics');
            Route::get('/kanban-task/documents-async', [KanbanTaskController::class, 'documentsAsync'])->name('kanban-task.documents.async');
            Route::get('/kanban-task/boards-async', [KanbanTaskController::class, 'boardsAsync'])->name('kanban-task.boards.async');
            Route::get('/kanban-task/documents/{document}/download', [KanbanTaskController::class, 'downloadDocument'])->name('kanban-task.documents.download');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/kanban-task', [KanbanTaskController::class, 'store'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.create', 'project.can:kanban-board.create'])
                    ->name('kanban-task.store');
                Route::post('/kanban-task/documents', [KanbanTaskController::class, 'storeDocument'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.create', 'project.can:documentation.upload'])
                    ->name('kanban-task.documents.store');
                Route::delete('/kanban-task/documents/{document}', [KanbanTaskController::class, 'destroyDocument'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.delete', 'project.can:documentation.delete'])
                    ->name('kanban-task.documents.destroy');
                Route::put('/kanban-task/{task}', [KanbanTaskController::class, 'update'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.update', 'project.can:kanban-board.update'])
                    ->name('kanban-task.update');
                Route::patch('/kanban-task/{task}/status', [KanbanTaskController::class, 'updateStatus'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.update', 'project.can:kanban-board.move_status'])
                    ->name('kanban-task.status');
                Route::patch('/kanban-task/{task}/subtask', [KanbanTaskController::class, 'toggleSubtask'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.update', 'project.can:kanban-board.update'])
                    ->name('kanban-task.subtask');
                Route::delete('/kanban-task/{task}', [KanbanTaskController::class, 'destroy'])
                    ->middleware(['role_or_permission:super admin|workspace.kanban-task.delete', 'project.can:kanban-board.delete'])
                    ->name('kanban-task.destroy');
            });
        });

        // --- Module: Calendar & Timeline ---
        Route::middleware('role_or_permission:super admin|workspace.calendar-timeline.view')->group(function () {
            // [FE] View Halaman
            Route::get('/calendar-timeline', [CalendarTimelineController::class, 'index'])->name('calendar-timeline');
            Route::get('/timeline', fn () => redirect()->route('workspace.calendar-timeline'))->name('timeline');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::patch('/calendar-timeline/schedule', [CalendarTimelineController::class, 'updateSchedule'])
                    ->middleware('project.can:calendar-timeline.schedule')
                    ->name('calendar-timeline.schedule');
            });
        });

        // --- Module: Category Status ---
        Route::middleware('role_or_permission:super admin|workspace.category-status.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/category-status', [CategoryStatusController::class, 'index'])->name('category-status');
            Route::get('/category-status/async', [CategoryStatusController::class, 'indexAsync'])->name('category-status.async');
        });

        // --- Module: Teams ---
        Route::middleware('role_or_permission:super admin|workspace.teams.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/teams', [TeamsController::class, 'index'])->name('teams');
            Route::get('/teams/async', [TeamsController::class, 'indexAsync'])->name('teams.async');
            Route::get('/teams/role-permissions-async', [TeamsController::class, 'rolePermissionsAsync'])->name('teams.role-permissions.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/teams/role-permissions', [TeamsController::class, 'syncRolePermissions'])
                    ->middleware('role_or_permission:super admin|workspace.teams.update')
                    ->name('teams.role-permissions.sync');
                Route::post('/teams', [TeamsController::class, 'store'])
                    ->middleware(['role_or_permission:super admin|workspace.teams.create', 'project.can:teams.manage'])
                    ->name('teams.store');
                Route::put('/teams/{member}', [TeamsController::class, 'update'])
                    ->middleware(['role_or_permission:super admin|workspace.teams.update', 'project.can:teams.manage'])
                    ->name('teams.update');
                Route::delete('/teams/{member}', [TeamsController::class, 'destroy'])
                    ->middleware(['role_or_permission:super admin|workspace.teams.delete', 'project.can:teams.manage'])
                    ->name('teams.destroy');
            });
        });

        // --- Module: SLA ---
        Route::middleware('role_or_permission:super admin|workspace.sla.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/sla', [SlaController::class, 'index'])->name('sla');
            Route::get('/sla/async', [SlaController::class, 'indexAsync'])->name('sla.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/sla', [SlaController::class, 'store'])
                    ->middleware('role_or_permission:super admin|workspace.sla.create')
                    ->name('sla.store');
                Route::put('/sla/{policy}', [SlaController::class, 'update'])
                    ->middleware('role_or_permission:super admin|workspace.sla.update')
                    ->name('sla.update');
                Route::delete('/sla/{policy}', [SlaController::class, 'destroy'])
                    ->middleware('role_or_permission:super admin|workspace.sla.delete')
                    ->name('sla.destroy');
            });
        });
        // --- Module: Board (Whiteboard) ---
        Route::middleware('role_or_permission:super admin|workspace.board.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/board', [BoardController::class, 'index'])->name('board');
            Route::get('/board/async', [BoardController::class, 'indexAsync'])->name('board.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/board', [BoardController::class, 'store'])
                    ->middleware(['role_or_permission:super admin|workspace.board.create', 'project.can:board-whiteboard.manage'])
                    ->name('board.store');
                Route::put('/board/{board}', [BoardController::class, 'update'])
                    ->middleware(['role_or_permission:super admin|workspace.board.update', 'project.can:board-whiteboard.manage'])
                    ->name('board.update');
                Route::delete('/board/{board}', [BoardController::class, 'destroy'])
                    ->middleware(['role_or_permission:super admin|workspace.board.delete', 'project.can:board-whiteboard.manage'])
                    ->name('board.destroy');
            });
        });

        // --- Module: Messages ---
        Route::middleware('role_or_permission:super admin|workspace.messages.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/messages', [MessagesController::class, 'index'])->name('messages');
            Route::get('/messages/async', [MessagesController::class, 'indexAsync'])->name('messages.async');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::post('/messages', [MessagesController::class, 'store'])
                    ->middleware('role_or_permission:super admin|workspace.messages.create')
                    ->name('messages.store');
                Route::delete('/messages/{message}', [MessagesController::class, 'destroy'])
                    ->middleware('role_or_permission:super admin|workspace.messages.delete')
                    ->name('messages.destroy');
            });
        });

        // --- Module: Workspace Setting ---
        Route::middleware('role_or_permission:super admin|workspace.setting.view')->group(function () {
            // [FE] View Halaman
            Route::get('/setting', [WorkspaceSettingController::class, 'index'])->name('setting');

            // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/api-data/...)
            Route::prefix('api-data')->group(function () {
                Route::put('/setting', [WorkspaceSettingController::class, 'update'])
                    ->middleware('role_or_permission:super admin|workspace.setting.update')
                    ->name('setting.update');
            });
        });

        Route::prefix('documentation')->name('documentation.')->group(function () {
            // --- Sub-Module: BRD ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.brd.view')->group(function () {
                // [FE] View Halaman & Partial Async
                Route::get('/brd', [BrdController::class, 'index'])->name('brd');
                Route::get('/brd/async', [BrdController::class, 'indexAsync'])->name('brd.async');

                // [BE - SERVICE] Mutasi Data (Prefix URL: /workspace/documentation/api-data/...)
                Route::prefix('api-data')->group(function () {
                    Route::post('/brd', [BrdController::class, 'store'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.brd.create', 'project.can:documentation.upload'])
                        ->name('brd.store');
                    Route::put('/brd/{document}', [BrdController::class, 'update'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.brd.update', 'project.can:documentation.upload'])
                        ->name('brd.update');
                    Route::delete('/brd/{document}', [BrdController::class, 'destroy'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.brd.delete', 'project.can:documentation.delete'])
                        ->name('brd.destroy');
                });
            });
            // --- Sub-Module: FSD ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.fsd.view')->group(function () {
                Route::get('/fsd', [FsdController::class, 'index'])->name('fsd');
                Route::get('/fsd/async', [FsdController::class, 'indexAsync'])->name('fsd.async');

                Route::prefix('api-data')->group(function () {
                    Route::post('/fsd', [FsdController::class, 'store'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.fsd.create', 'project.can:documentation.upload'])
                        ->name('fsd.store');
                    Route::put('/fsd/{document}', [FsdController::class, 'update'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.fsd.update', 'project.can:documentation.upload'])
                        ->name('fsd.update');
                    Route::delete('/fsd/{document}', [FsdController::class, 'destroy'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.fsd.delete', 'project.can:documentation.delete'])
                        ->name('fsd.destroy');
                });
            });

            // --- Sub-Module: PRD ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.prd.view')->group(function () {
                Route::get('/prd', [PrdController::class, 'index'])->name('prd');
                Route::get('/prd/async', [PrdController::class, 'indexAsync'])->name('prd.async');

                Route::prefix('api-data')->group(function () {
                    Route::post('/prd', [PrdController::class, 'store'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.prd.create', 'project.can:documentation.upload'])
                        ->name('prd.store');
                    Route::put('/prd/{document}', [PrdController::class, 'update'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.prd.update', 'project.can:documentation.upload'])
                        ->name('prd.update');
                    Route::delete('/prd/{document}', [PrdController::class, 'destroy'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.prd.delete', 'project.can:documentation.delete'])
                        ->name('prd.destroy');
                });
            });

            // --- Sub-Module: ERD ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.erd.view')->group(function () {
                Route::get('/erd', [ErdController::class, 'index'])->name('erd');
                Route::get('/erd/async', [ErdController::class, 'indexAsync'])->name('erd.async');

                Route::prefix('api-data')->group(function () {
                    Route::post('/erd', [ErdController::class, 'store'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.erd.create', 'project.can:documentation.upload'])
                        ->name('erd.store');
                    Route::put('/erd/{document}', [ErdController::class, 'update'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.erd.update', 'project.can:documentation.upload'])
                        ->name('erd.update');
                    Route::delete('/erd/{document}', [ErdController::class, 'destroy'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.erd.delete', 'project.can:documentation.delete'])
                        ->name('erd.destroy');
                });
            });

            // --- Sub-Module: Blueprints ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.blueprints.view')->group(function () {
                Route::get('/blueprints', [BlueprintsController::class, 'index'])->name('blueprints');
                Route::get('/blueprints/async', [BlueprintsController::class, 'indexAsync'])->name('blueprints.async');

                Route::prefix('api-data')->group(function () {
                    Route::post('/blueprints', [BlueprintsController::class, 'store'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.blueprints.create', 'project.can:documentation.upload'])
                        ->name('blueprints.store');
                    Route::put('/blueprints/{document}', [BlueprintsController::class, 'update'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.blueprints.update', 'project.can:documentation.upload'])
                        ->name('blueprints.update');
                    Route::delete('/blueprints/{document}', [BlueprintsController::class, 'destroy'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.blueprints.delete', 'project.can:documentation.delete'])
                        ->name('blueprints.destroy');
                });
            });

            // --- Sub-Module: Tracking Version ---
            Route::middleware('role_or_permission:super admin|workspace.documentation.tracking-version.view')->group(function () {
                Route::get('/tracking-version', [TrackingVersionController::class, 'index'])->name('tracking-version');
                Route::get('/tracking-version/async', [TrackingVersionController::class, 'indexAsync'])->name('tracking-version.async');

                Route::prefix('api-data')->group(function () {
                    Route::post('/tracking-version/bump', [TrackingVersionController::class, 'bumpVersion'])
                        ->middleware(['role_or_permission:super admin|workspace.documentation.tracking-version.create', 'project.can:documentation.upload'])
                        ->name('tracking-version.bump');
                });
            });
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
        Route::middleware('role_or_permission:super admin|sdn-project-management.master.dashboard.view|master.dashboard.view')->group(function () {
            // [FE] View Halaman & Partial Async
            Route::get('/dashboard', [MasterDashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/async', [MasterDashboardController::class, 'indexAsync'])->name('dashboard.async');
        });

        // --- Module: Role & Role Permission ---
        Route::middleware('role_or_permission:super admin|sdn-project-management.master.role.manage|master.role.manage')->group(function () {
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
        Route::middleware('role_or_permission:super admin|sdn-project-management.master.permission.manage|master.permission.manage')->group(function () {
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
        Route::middleware('role_or_permission:super admin|sdn-project-management.master.users.manage|master.users.manage')->group(function () {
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
