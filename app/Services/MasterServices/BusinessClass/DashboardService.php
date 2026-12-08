<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\App;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class DashboardService extends BaseBusinessService
{
    /**
     * Mengambil daftar role dan app untuk dropdown filter pada Master Dashboard.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter dashboard dimuat.', [
            'roles' => Role::orderBy('name')->get(),
            'apps' => App::orderBy('name')->get(),
        ]);
    }

    /**
     * Mengambil statistik agregasi Master Data (KPI & dataset grafik Chart.js) sesuai filter App & Role.
     */
    public function get_data(): array
    {
        $roleFilter = trim((string) $this->getPayloadValue('role', ''));
        $appFilter = trim((string) $this->getPayloadValue('app_id', ''));
        $appId = $appFilter !== '' ? (int) $appFilter : null;

        // 1. KPI & Komposisi Users (mengikuti filter Role jika dipilih)
        $usersQuery = User::query();
        if ($roleFilter !== '') {
            $usersQuery->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
        }

        $totalUsers = (clone $usersQuery)->count();
        $assignedUsers = (clone $usersQuery)->has('roles')->count();
        $unassignedUsers = max(0, $totalUsers - $assignedUsers);

        $ssoUsers = (clone $usersQuery)->whereRaw('LOWER(email) LIKE ?', ['%@sdn.id'])->count();
        $localUsers = max(0, $totalUsers - $ssoUsers);

        // 2. KPI & Grafik Apps + Modules (mengikuti filter App jika dipilih)
        $appsBaseQuery = App::query();
        if ($appId !== null) {
            $appsBaseQuery->where('id', $appId);
        }

        $totalApps = (clone $appsBaseQuery)->count();
        $activeApps = (clone $appsBaseQuery)->where('is_active', true)->count();
        $inactiveApps = max(0, $totalApps - $activeApps);

        $modulesBaseQuery = Module::query();
        if ($appId !== null) {
            $modulesBaseQuery->where('app_id', $appId);
        }

        $totalModules = (clone $modulesBaseQuery)->count();
        $assignedModules = (clone $modulesBaseQuery)->whereNotNull('app_id')->count();
        $unassignedModules = max(0, $totalModules - $assignedModules);

        // 3. KPI Permissions (mengikuti filter App & Role jika dipilih)
        $permissionsQuery = Permission::query();
        if ($appId !== null) {
            $permissionsQuery->whereHas('module', fn ($q) => $q->where('app_id', $appId));
        }
        if ($roleFilter !== '') {
            $permissionsQuery->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
        }
        $totalPermissions = $permissionsQuery->count();

        // 4. KPI & Dataset Grafik Roles (usersPerRole & permissionsPerRole mengikuti filter App & Role)
        $rolesQuery = Role::withCount([
            'users',
            'permissions' => function ($q) use ($appId) {
                if ($appId !== null) {
                    $q->whereHas('module', fn ($m) => $m->where('app_id', $appId));
                }
            },
        ])->orderBy('name');

        if ($roleFilter !== '') {
            $rolesQuery->where('name', $roleFilter);
        }
        $rolesData = $rolesQuery->get();
        $totalRoles = $rolesData->count();

        // 5. Dataset Grafik 3: Jumlah Module per App (+ Tanpa App jika tidak memfilter App)
        $appsData = (clone $appsBaseQuery)
            ->withCount('modules')
            ->orderByDesc('modules_count')
            ->orderBy('name')
            ->get();

        $appLabels = $appsData->pluck('name')->values()->all();
        $appCounts = $appsData->pluck('modules_count')->map(fn ($c) => (int) $c)->values()->all();

        if ($appId === null && $unassignedModules > 0) {
            $appLabels[] = 'Tanpa App';
            $appCounts[] = $unassignedModules;
        }

        // 6. Dataset Grafik 4: Jumlah Permission per Module (mengikuti filter App & Role)
        $modulesData = (clone $modulesBaseQuery)
            ->withCount([
                'permissions' => function ($q) use ($roleFilter) {
                    if ($roleFilter !== '') {
                        $q->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
                    }
                },
            ])
            ->orderByDesc('permissions_count')
            ->orderBy('name')
            ->get();

        $moduleLabels = $modulesData->pluck('name')->values()->all();
        $moduleCounts = $modulesData->pluck('permissions_count')->map(fn ($c) => (int) $c)->values()->all();

        if ($appId === null) {
            $unassignedPermQuery = Permission::whereNull('module_id');
            if ($roleFilter !== '') {
                $unassignedPermQuery->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            }
            $unassignedPermissions = $unassignedPermQuery->count();
            if ($unassignedPermissions > 0) {
                $moduleLabels[] = 'Tanpa Module';
                $moduleCounts[] = $unassignedPermissions;
            }
        }

        return ResponseContract::success_ok('Data dashboard dimuat.', [
            'kpis' => [
                'totalUsers' => $totalUsers,
                'assignedUsers' => $assignedUsers,
                'unassignedUsers' => $unassignedUsers,
                'totalRoles' => $totalRoles,
                'totalPermissions' => $totalPermissions,
                'totalApps' => $totalApps,
                'activeApps' => $activeApps,
                'inactiveApps' => $inactiveApps,
                'totalModules' => $totalModules,
                'assignedModules' => $assignedModules,
                'unassignedModules' => $unassignedModules,
            ],
            'charts' => [
                'usersPerRole' => [
                    'labels' => $rolesData->pluck('name')->values()->all(),
                    'counts' => $rolesData->pluck('users_count')->map(fn ($c) => (int) $c)->values()->all(),
                ],
                'userComposition' => [
                    'labels' => ['Akun Lokal', 'Akun SSO (@sdn.id)'],
                    'counts' => [$localUsers, $ssoUsers],
                ],
                'modulesPerApp' => [
                    'labels' => $appLabels,
                    'counts' => $appCounts,
                ],
                'permissionsPerModule' => [
                    'labels' => $moduleLabels,
                    'counts' => $moduleCounts,
                ],
                'permissionsPerRole' => [
                    'labels' => $rolesData->pluck('name')->values()->all(),
                    'counts' => $rolesData->pluck('permissions_count')->map(fn ($c) => (int) $c)->values()->all(),
                ],
            ],
        ]);
    }
}
