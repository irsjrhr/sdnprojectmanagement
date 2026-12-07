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
     * Mengambil statistik agregasi Master Data (KPI & dataset grafik untuk Chart.js).
     */
    public function get_data(): array
    {
        $roleFilter = trim((string) $this->getPayloadValue('role', ''));
        $appFilter = trim((string) $this->getPayloadValue('app_id', ''));

        // KPI Master Data
        $totalUsers = User::count();
        $assignedUsers = User::has('roles')->count();
        $unassignedUsers = max(0, $totalUsers - $assignedUsers);
        $totalRoles = Role::count();
        $totalPermissions = Permission::count();

        $totalApps = App::count();
        $activeApps = App::where('is_active', true)->count();
        $inactiveApps = max(0, $totalApps - $activeApps);

        $totalModules = Module::count();
        $assignedModules = Module::whereNotNull('app_id')->count();
        $unassignedModules = max(0, $totalModules - $assignedModules);

        // Komposisi akun user berdasarkan tipe autentikasi (SSO @sdn.id vs Lokal)
        $ssoUsers = User::whereRaw('LOWER(email) LIKE ?', ['%@sdn.id'])->count();
        $localUsers = max(0, $totalUsers - $ssoUsers);

        // Dataset Grafik 1 & 5: Distribusi User per Role & Cakupan Permission per Role
        $rolesQuery = Role::withCount(['users', 'permissions'])->orderBy('name');
        if ($roleFilter !== '') {
            $rolesQuery->where('name', $roleFilter);
        }
        $rolesData = $rolesQuery->get();

        // Dataset Grafik 3: Jumlah Module per App (+ Tanpa App jika ada)
        $appsQuery = App::withCount('modules')->orderByDesc('modules_count')->orderBy('name');
        if ($appFilter !== '') {
            $appsQuery->where('id', (int) $appFilter);
        }
        $appsData = $appsQuery->get();

        $appLabels = $appsData->pluck('name')->values()->all();
        $appCounts = $appsData->pluck('modules_count')->map(fn ($c) => (int) $c)->values()->all();

        if ($appFilter === '' && $unassignedModules > 0) {
            $appLabels[] = 'Tanpa App';
            $appCounts[] = $unassignedModules;
        }

        // Dataset Grafik 4: Jumlah Permission per Module (+ Tanpa Module jika ada)
        $modulesQuery = Module::withCount('permissions')
            ->orderByDesc('permissions_count')
            ->orderBy('name');
        if ($appFilter !== '') {
            $modulesQuery->where('app_id', (int) $appFilter);
        }
        $modulesData = $modulesQuery->get();

        $moduleLabels = $modulesData->pluck('name')->values()->all();
        $moduleCounts = $modulesData->pluck('permissions_count')->map(fn ($c) => (int) $c)->values()->all();

        $unassignedPermissions = Permission::whereNull('module_id')->count();
        if ($appFilter === '' && $unassignedPermissions > 0) {
            $moduleLabels[] = 'Tanpa Module';
            $moduleCounts[] = $unassignedPermissions;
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
