<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\Permission;
use App\Models\PermissionModule;
use App\Models\Role;
use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class DashboardService extends BaseBusinessService
{
    /**
     * Mengambil daftar role untuk dropdown filter pada Master Dashboard.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter dashboard dimuat.', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    /**
     * Mengambil statistik agregasi Master Data (KPI & dataset grafik untuk Chart.js).
     */
    public function get_data(): array
    {
        $roleFilter = trim((string) $this->getPayloadValue('role', ''));

        // KPI Master Data
        $totalUsers = User::count();
        $assignedUsers = User::has('roles')->count();
        $unassignedUsers = max(0, $totalUsers - $assignedUsers);
        $totalRoles = Role::count();
        $totalPermissions = Permission::count();
        $totalModules = PermissionModule::count();

        // Komposisi akun user berdasarkan tipe autentikasi (SSO @sdn.id vs Lokal)
        $ssoUsers = User::whereRaw('LOWER(email) LIKE ?', ['%@sdn.id'])->count();
        $localUsers = max(0, $totalUsers - $ssoUsers);

        // Dataset Grafik 1 & 4: Distribusi User per Role & Cakupan Permission per Role
        $rolesQuery = Role::withCount(['users', 'permissions'])->orderBy('name');
        if ($roleFilter !== '') {
            $rolesQuery->where('name', $roleFilter);
        }
        $rolesData = $rolesQuery->get();

        // Dataset Grafik 3: Jumlah Permission per Module (+ Unassigned jika ada)
        $modulesData = PermissionModule::withCount('permissions')
            ->orderByDesc('permissions_count')
            ->orderBy('name')
            ->get();

        $moduleLabels = $modulesData->pluck('name')->values()->all();
        $moduleCounts = $modulesData->pluck('permissions_count')->map(fn ($c) => (int) $c)->values()->all();

        $unassignedPermissions = Permission::whereNull('module_id')->count();
        if ($unassignedPermissions > 0) {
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
                'totalModules' => $totalModules,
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
