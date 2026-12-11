<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\App;
use App\Models\Role;
use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\DB;

class ActiveAuthorizationService extends BaseBusinessService
{
    /**
     * Mengambil daftar filter (Users, Roles, Apps aktif) untuk matriks autorisasi aktif.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter matriks autorisasi dimuat.', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'apps' => App::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Mengambil matriks App, Role, dan Permission aktif berdasarkan user yang sedang menggunakan
     * serta daftar distinct App, Role, dan Permission aktif (basis query #BaseAuthorization).
     */
    public function get_data(): array
    {
        $userFilter = trim((string) $this->getPayloadValue('user_id', ''));
        $roleFilter = trim((string) $this->getPayloadValue('role_id', ''));
        $appFilter = trim((string) $this->getPayloadValue('app_id', ''));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;
        $page = max(1, (int) $this->getPayloadValue('page', 1));

        $baseQuery = DB::connection('db_sdnprojectmanagement')
            ->table('users as u')
            ->join('model_has_roles as mr', function ($join) {
                $join->on('u.id', '=', 'mr.model_id')
                    ->where('mr.model_type', '=', User::class);
            })
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->join('role_has_permissions as rp', 'mr.role_id', '=', 'rp.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->join('module as m', 'm.id', '=', 'p.module_id')
            ->join('app as a', 'a.id', '=', 'm.app_id')
            ->where('a.is_active', true);

        if ($userFilter !== '' && is_numeric($userFilter)) {
            $baseQuery->where('u.id', (int) $userFilter);
        }

        if ($roleFilter !== '' && is_numeric($roleFilter)) {
            $baseQuery->where('r.id', (int) $roleFilter);
        }

        if ($appFilter !== '' && is_numeric($appFilter)) {
            $baseQuery->where('a.id', (int) $appFilter);
        }

        if ($search !== '') {
            $like = '%' . strtolower($search) . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(u.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(u.email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(r.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(p.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(m.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(a.name) LIKE ?', [$like]);
            });
        }

        $activePermissions = (clone $baseQuery)
            ->select('p.name')
            ->distinct()
            ->orderBy('p.name')
            ->pluck('p.name')
            ->values();

        $activeRoles = (clone $baseQuery)
            ->select('r.name')
            ->distinct()
            ->orderBy('r.name')
            ->pluck('r.name')
            ->values();

        $activeApps = (clone $baseQuery)
            ->select('a.name')
            ->distinct()
            ->orderBy('a.name')
            ->pluck('a.name')
            ->values();

        $appStats = (clone $baseQuery)
            ->selectRaw('a.name as label, COUNT(DISTINCT p.id) as perm_count, COUNT(DISTINCT u.id) as user_count')
            ->groupBy('a.name')
            ->orderByDesc('perm_count')
            ->get();

        $roleStats = (clone $baseQuery)
            ->selectRaw('r.name as label, COUNT(DISTINCT u.id) as user_count, COUNT(DISTINCT p.id) as perm_count')
            ->groupBy('r.name')
            ->orderByDesc('user_count')
            ->get();

        $moduleStats = (clone $baseQuery)
            ->selectRaw('m.name as label, COUNT(DISTINCT p.id) as perm_count')
            ->groupBy('m.name')
            ->orderByDesc('perm_count')
            ->limit(10)
            ->get();

        $matrix = (clone $baseQuery)
            ->select([
                'u.id as user_id',
                'u.name as user_name',
                'u.email as user_email',
                'r.name as role_name',
                'p.name as permission_name',
                'm.name as module_name',
                'a.name as app_name',
                'a.slug as app_slug',
            ])
            ->orderBy('u.name')
            ->orderBy('a.name')
            ->orderBy('m.name')
            ->orderBy('p.name')
            ->paginate($perPage, ['*'], 'page', $page);

        return ResponseContract::success_ok('Data matriks autorisasi aktif dimuat.', [
            'matrix' => $matrix,
            'activePermissions' => $activePermissions,
            'activeRoles' => $activeRoles,
            'activeApps' => $activeApps,
            'charts' => [
                'byApp' => [
                    'labels' => $appStats->pluck('label')->values()->all(),
                    'permCounts' => $appStats->pluck('perm_count')->map(fn ($v) => (int) $v)->values()->all(),
                    'userCounts' => $appStats->pluck('user_count')->map(fn ($v) => (int) $v)->values()->all(),
                ],
                'byRole' => [
                    'labels' => $roleStats->pluck('label')->values()->all(),
                    'userCounts' => $roleStats->pluck('user_count')->map(fn ($v) => (int) $v)->values()->all(),
                    'permCounts' => $roleStats->pluck('perm_count')->map(fn ($v) => (int) $v)->values()->all(),
                ],
                'byModule' => [
                    'labels' => $moduleStats->pluck('label')->values()->all(),
                    'permCounts' => $moduleStats->pluck('perm_count')->map(fn ($v) => (int) $v)->values()->all(),
                ],
            ],
        ]);
    }
}
