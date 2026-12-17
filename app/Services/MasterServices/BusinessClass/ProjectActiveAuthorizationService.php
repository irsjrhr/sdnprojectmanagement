<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectModule;
use App\Models\WorkspaceProjectRole;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\DB;

class ProjectActiveAuthorizationService extends BaseBusinessService
{
    /**
     * Mengambil opsi filter proyek, project role, dan project module untuk halaman Project Auth Matrix.
     */
    public function get_filters(): array
    {
        if (! ProjectAuthorizationService::hasProjectAuthTables()) {
            return ResponseContract::success_ok('Filter dimuat.', [
                'projects' => collect(),
                'roles' => collect(),
                'modules' => collect(),
            ]);
        }

        return ResponseContract::success_ok('Filter Project Auth Matrix dimuat.', [
            'projects' => WorkspaceProject::orderBy('code')->get(['id', 'code', 'title']),
            'roles' => WorkspaceProjectRole::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'modules' => WorkspaceProjectModule::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Mengambil KPI, dataset grafik Chart.js, dan tabel matriks aktif Project RBAC.
     */
    public function get_data(): array
    {
        if (! ProjectAuthorizationService::hasProjectAuthTables() || ! ProjectAuthorizationService::hasModelHasRoleTable()) {
            return ResponseContract::bad_request('Tabel otorisasi proyek (workspace_project_model_has_role / permissions) belum tersedia.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $roleId = (int) $this->getPayloadValue('project_role_id', 0);
        $moduleId = (int) $this->getPayloadValue('project_module_id', 0);
        $perPage = (int) $this->getPayloadValue('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $conn = DB::connection('db_sdnprojectmanagement');

        $baseQuery = $conn->table('workspace_project_model_has_role as pmhr')
            ->join('workspace_projects as p', 'p.id', '=', 'pmhr.project_id')
            ->join('users as u', 'u.id', '=', 'pmhr.model_id')
            ->join('workspace_project_roles as r', 'r.id', '=', 'pmhr.project_role_id')
            ->join('workspace_project_role_has_permission as rhp', 'rhp.project_role_id', '=', 'r.id')
            ->join('workspace_project_permissions as perm', 'perm.id', '=', 'rhp.project_permission_id')
            ->join('workspace_project_module as m', 'm.id', '=', 'perm.project_module_id')
            ->where('pmhr.model_type', User::class)
            ->where('r.is_active', 1)
            ->where('m.is_active', 1)
            ->when($projectId > 0, fn ($q) => $q->where('p.id', $projectId))
            ->when($roleId > 0, fn ($q) => $q->where('r.id', $roleId))
            ->when($moduleId > 0, fn ($q) => $q->where('m.id', $moduleId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('u.name', 'like', "%{$search}%")
                        ->orWhere('u.email', 'like', "%{$search}%")
                        ->orWhere('p.title', 'like', "%{$search}%")
                        ->orWhere('p.code', 'like', "%{$search}%")
                        ->orWhere('r.name', 'like', "%{$search}%")
                        ->orWhere('perm.slug', 'like', "%{$search}%");
                });
            });

        $summary = [
            'active_projects' => (clone $baseQuery)->distinct()->count('p.id'),
            'active_roles' => (clone $baseQuery)->distinct()->count('r.id'),
            'active_permissions' => (clone $baseQuery)->distinct()->count('perm.id'),
        ];

        $byProject = (clone $baseQuery)
            ->selectRaw('p.code as label, COUNT(DISTINCT pmhr.model_id) as total_users')
            ->groupBy('p.code')
            ->orderByDesc('total_users')
            ->limit(8)
            ->get();

        $byRole = (clone $baseQuery)
            ->selectRaw('r.name as label, COUNT(DISTINCT pmhr.id) as total_assignments')
            ->groupBy('r.name')
            ->orderByDesc('total_assignments')
            ->limit(8)
            ->get();

        $byModule = (clone $baseQuery)
            ->selectRaw('m.name as label, COUNT(DISTINCT perm.id) as total_permissions')
            ->groupBy('m.name')
            ->orderByDesc('total_permissions')
            ->limit(11)
            ->get();

        $rows = (clone $baseQuery)
            ->select([
                'p.code as project_code',
                'p.title as project_title',
                'u.name as user_name',
                'u.email as user_email',
                'r.name as role_name',
                'r.badge_class as role_badge',
                'm.name as module_name',
                'perm.slug as permission_slug',
                'perm.name as permission_name',
            ])
            ->orderBy('p.code')
            ->orderBy('u.name')
            ->orderBy('m.name')
            ->orderBy('perm.slug')
            ->paginate($perPage)
            ->withQueryString();

        return ResponseContract::success_ok('Matriks otorisasi proyek dimuat.', [
            'summary' => $summary,
            'charts' => [
                'byProject' => $byProject,
                'byRole' => $byRole,
                'byModule' => $byModule,
            ],
            'rows' => $rows,
        ]);
    }
}
