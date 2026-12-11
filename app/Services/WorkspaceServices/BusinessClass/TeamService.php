<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectMember;
use App\Models\WorkspaceProjectModule;
use App\Models\WorkspaceProjectPermission;
use App\Models\WorkspaceProjectRole;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeamService extends BaseBusinessService
{
    /**
     * Mengambil daftar proyek dan pengguna untuk filter serta modal assignment tim.
     */
    public function get_filters(): array
    {
        $projectRoles = Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_project_roles')
            ? WorkspaceProjectRole::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'badge_class'])
            : collect([
                (object) ['name' => 'Project Lead'],
                (object) ['name' => 'Project Manager'],
                (object) ['name' => 'Lead Backend'],
                (object) ['name' => 'Frontend Developer'],
                (object) ['name' => 'Fullstack Developer'],
                (object) ['name' => 'UI/UX Designer'],
                (object) ['name' => 'QA Engineer'],
                (object) ['name' => 'DevOps Engineer'],
                (object) ['name' => 'System Analyst'],
            ]);

        return ResponseContract::success_ok('Filter tim dimuat.', [
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
            'users' => User::with('roles')->orderBy('name')->get(['id', 'name', 'email']),
            'projectRoles' => $projectRoles,
        ]);
    }

    /**
     * Mengambil daftar anggota tim proyek beserta beban task aktif secara paginasi.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $projectRole = trim((string) $this->getPayloadValue('project_role', ''));
        $status = trim((string) $this->getPayloadValue('availability_status', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = WorkspaceProjectMember::with(['user.roles', 'project'])
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('project_role', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('project', function ($pq) use ($search) {
                        $pq->where('title', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($projectId !== '' && $projectId !== 'all') {
            $query->where('project_id', (int) $projectId);
        }

        if ($projectRole !== '' && $projectRole !== 'all') {
            $query->where('project_role', $projectRole);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('availability_status', $status);
        }

        $members = $query->paginate($perPage);

        $userIds = $members->getCollection()->pluck('user_id')->filter()->unique()->values();
        $taskStats = collect();
        if ($userIds->isNotEmpty()) {
            $taskStats = WorkspaceTask::whereIn('assignee_id', $userIds)
                ->get(['id', 'project_id', 'assignee_id', 'status'])
                ->groupBy(fn ($t) => $t->project_id . ':' . $t->assignee_id);
        }

        $members->getCollection()->transform(function (WorkspaceProjectMember $member) use ($taskStats) {
            $key = $member->project_id . ':' . $member->user_id;
            $tasks = $taskStats->get($key, collect());
            $total = $tasks->count();
            $completed = $tasks->where('status', 'completed')->count();
            $active = $total - $completed;
            $member->setAttribute('active_tasks_count', $active);
            $member->setAttribute('total_tasks_count', $total);
            $member->setAttribute('completion_pct', $total > 0 ? (int) round(($completed / $total) * 100) : 0);

            return $member;
        });

        return ResponseContract::success_ok('Data anggota tim dimuat.', [
            'members' => $members,
        ]);
    }

    /**
     * Menambahkan anggota baru ke proyek workspace.
     */
    public function store(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id');
        $userId = (int) $this->getPayloadValue('user_id');
        $identifier = trim((string) $this->getPayloadValue('user_identifier', ''));

        if ($userId <= 0 && $identifier !== '') {
            $lower = strtolower($identifier);
            $foundUser = User::whereRaw('LOWER(LTRIM(RTRIM(email))) = ?', [$lower])
                ->orWhereRaw('LOWER(LTRIM(RTRIM(username))) = ?', [$lower])
                ->orWhereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [$lower])
                ->first();

            if (! $foundUser) {
                return ResponseContract::bad_request("User '{$identifier}' tidak ditemukan. Pastikan nama, username, atau email sudah terdaftar.");
            }

            $userId = (int) $foundUser->id;
        }

        if ($userId <= 0 || ! User::where('id', $userId)->exists()) {
            return ResponseContract::bad_request('User yang diinputkan tidak ditemukan atau tidak valid.');
        }

        $exists = WorkspaceProjectMember::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->exists();

        if ($exists) {
            return ResponseContract::bad_request('Pengguna tersebut sudah terdaftar pada proyek yang dipilih.');
        }

        $roleName = trim((string) $this->getPayloadValue('project_role', 'Developer'));
        $roleId = Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_project_roles')
            ? WorkspaceProjectRole::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($roleName)])->value('id')
            : null;

        $payload = [
            'project_id' => $projectId,
            'user_id' => $userId,
            'project_role' => $roleName,
            'availability_status' => (string) $this->getPayloadValue('availability_status', 'online'),
        ];

        if (Schema::connection('db_sdnprojectmanagement')->hasColumn('workspace_project_members', 'project_role_id')) {
            $payload['project_role_id'] = $roleId;
        }

        $member = WorkspaceProjectMember::create($payload);
        $this->syncWorkspaceModelHasRole($projectId, $userId, $roleId ? (int) $roleId : null);

        return ResponseContract::created('Anggota tim berhasil ditambahkan ke proyek.', $member);
    }

    /**
     * Memperbarui peran dan status ketersediaan anggota tim.
     */
    public function update(): array
    {
        $member = WorkspaceProjectMember::find((int) $this->getPayloadValue('member_id'));

        if (! $member) {
            return ResponseContract::not_found('Data anggota tim tidak ditemukan.');
        }

        $projectId = (int) $this->getPayloadValue('project_id', $member->project_id);
        $userId = (int) $this->getPayloadValue('user_id', $member->user_id);

        $duplicate = WorkspaceProjectMember::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->where('id', '!=', $member->id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Pengguna tersebut sudah terdaftar pada proyek yang dipilih.');
        }

        $roleName = trim((string) $this->getPayloadValue('project_role', $member->project_role));
        $roleId = Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_project_roles')
            ? WorkspaceProjectRole::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($roleName)])->value('id')
            : null;

        $payload = [
            'project_id' => $projectId,
            'user_id' => $userId,
            'project_role' => $roleName,
            'availability_status' => (string) $this->getPayloadValue('availability_status', $member->availability_status),
        ];

        if (Schema::connection('db_sdnprojectmanagement')->hasColumn('workspace_project_members', 'project_role_id')) {
            $payload['project_role_id'] = $roleId;
        }

        $member->update($payload);
        $this->syncWorkspaceModelHasRole($projectId, $userId, $roleId ? (int) $roleId : null);

        return ResponseContract::success_ok('Data anggota tim berhasil diperbarui.', $member);
    }

    /**
     * Menghapus assignment anggota tim dari proyek.
     */
    public function destroy(): array
    {
        $member = WorkspaceProjectMember::find((int) $this->getPayloadValue('member_id'));

        if (! $member) {
            return ResponseContract::not_found('Data anggota tim tidak ditemukan.');
        }

        $member->delete();
        $this->syncWorkspaceModelHasRole((int) $member->project_id, (int) $member->user_id, null);

        return ResponseContract::success_ok('Anggota tim berhasil dihapus dari proyek.');
    }

    /**
     * Menyinkronkan peran anggota proyek ke tabel workspace_model_has_role.
     */
    protected function syncWorkspaceModelHasRole(int $projectId, int $userId, ?int $roleId): void
    {
        if (! ProjectAuthorizationService::hasModelHasRoleTable() || $projectId <= 0 || $userId <= 0) {
            return;
        }

        $conn = DB::connection('db_sdnprojectmanagement');
        $conn->table('workspace_model_has_role')
            ->where('project_id', $projectId)
            ->where('model_id', $userId)
            ->where('model_type', User::class)
            ->delete();

        if ($roleId) {
            $conn->table('workspace_model_has_role')->insert([
                'project_role_id' => $roleId,
                'project_id' => $projectId,
                'model_type' => User::class,
                'model_id' => $userId,
            ]);
        }
    }

    /**
     * Mengambil daftar role proyek beserta permission per-project untuk modal pengaturan izin.
     */
    public function get_role_permissions(): array
    {
        if (! ProjectAuthorizationService::hasProjectAuthTables()) {
            return ResponseContract::bad_request(
                'Tabel workspace_project_permissions belum tersedia di database. Jalankan DDL/Seed project auth terlebih dahulu.'
            );
        }

        $roles = WorkspaceProjectRole::with('permissions:id,slug')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $schema = Schema::connection('db_sdnprojectmanagement');
        $useModuleRelation = $schema->hasTable('workspace_project_module')
            && $schema->hasColumn('workspace_project_permissions', 'project_module_id');

        $permissionModules = $useModuleRelation
            ? WorkspaceProjectModule::with('permissions')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
            : collect();

        $permissionGroups = $permissionModules->isNotEmpty()
            ? $permissionModules->mapWithKeys(fn ($mod) => [$mod->name => $mod->permissions])
            : WorkspaceProjectPermission::orderBy('group_name')
                ->orderBy('name')
                ->get()
                ->groupBy('group_name');

        return ResponseContract::success_ok('Data izin role proyek dimuat.', [
            'roles' => $roles,
            'permissionModules' => $permissionModules,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    /**
     * Menyinkronkan daftar permission untuk sebuah role proyek.
     */
    public function sync_role_permissions(): array
    {
        if (! ProjectAuthorizationService::hasProjectAuthTables()) {
            return ResponseContract::bad_request('Tabel workspace_project_permissions belum tersedia di database.');
        }

        $role = WorkspaceProjectRole::find((int) $this->getPayloadValue('project_role_id'));
        if (! $role) {
            return ResponseContract::not_found('Role proyek tidak ditemukan.');
        }

        $permissionIds = array_values(array_unique(array_map('intval', (array) $this->getPayloadValue('permission_ids', []))));
        $role->permissions()->sync($permissionIds);

        return ResponseContract::success_ok("Permission untuk role '{$role->name}' berhasil diperbarui.", $role);
    }
}
