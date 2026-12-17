<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectModelHasRole;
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
     * Mencari user untuk dropdown/box Add Team Member berdasarkan nama, username, atau email.
     */
    public function search_users(): array
    {
        $query = trim((string) $this->getPayloadValue('q', ''));
        $projectId = (int) $this->getPayloadValue('project_id', 0);

        $existingUserIds = $projectId > 0
            ? WorkspaceProjectModelHasRole::where('project_id', $projectId)
                ->where('model_type', User::class)
                ->pluck('model_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $users = User::query()
            ->select(['id', 'name', 'username', 'email'])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('name', 'like', "%{$query}%")
                        ->orWhere('username', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%");
                });
            })
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(function (User $user) use ($existingUserIds) {
                return [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'username' => (string) ($user->username ?? ''),
                    'email' => (string) ($user->email ?? ''),
                    'already_member' => in_array((int) $user->id, $existingUserIds, true),
                ];
            })
            ->values();

        return ResponseContract::success_ok('Daftar user ditemukan.', [
            'users' => $users,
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

        $query = WorkspaceProjectModelHasRole::with(['user.roles', 'project', 'role'])
            ->where('model_type', User::class)
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('role', fn ($rq) => $rq->where('name', 'like', "%{$search}%"))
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
            $query->whereHas('role', fn ($rq) => $rq->where('name', $projectRole));
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('availability_status', $status);
        }

        $members = $query->paginate($perPage);

        $userIds = $members->getCollection()->pluck('model_id')->filter()->unique()->values();
        $taskStats = collect();
        if ($userIds->isNotEmpty()) {
            $taskStats = WorkspaceTask::whereIn('assignee_id', $userIds)
                ->get(['id', 'project_id', 'assignee_id', 'status'])
                ->groupBy(fn ($t) => $t->project_id . ':' . $t->assignee_id);
        }

        $members->getCollection()->transform(function (WorkspaceProjectModelHasRole $member) use ($taskStats) {
            $key = $member->project_id . ':' . $member->model_id;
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

        $exists = WorkspaceProjectModelHasRole::where('project_id', $projectId)
            ->where('model_id', $userId)
            ->where('model_type', User::class)
            ->exists();

        if ($exists) {
            return ResponseContract::bad_request('Pengguna tersebut sudah terdaftar pada proyek yang dipilih.');
        }

        $roleName = trim((string) $this->getPayloadValue('project_role', 'Developer'));
        $roleId = WorkspaceProjectRole::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($roleName)])->value('id')
            ?? WorkspaceProjectRole::orderBy('id')->value('id');

        if (! $roleId) {
            return ResponseContract::bad_request('Role proyek tidak ditemukan di master workspace_project_roles.');
        }

        $member = WorkspaceProjectModelHasRole::create([
            'project_role_id' => (int) $roleId,
            'project_id' => $projectId,
            'model_type' => User::class,
            'model_id' => $userId,
            'availability_status' => (string) $this->getPayloadValue('availability_status', 'online'),
        ]);

        return ResponseContract::created('Anggota tim berhasil ditambahkan ke proyek.', $member->load('role'));
    }

    /**
     * Memperbarui peran dan status ketersediaan anggota tim.
     */
    public function update(): array
    {
        $member = WorkspaceProjectModelHasRole::with('role')->find((int) $this->getPayloadValue('member_id'));

        if (! $member) {
            return ResponseContract::not_found('Data anggota tim tidak ditemukan.');
        }

        $projectId = (int) $this->getPayloadValue('project_id', $member->project_id);
        $userId = (int) $this->getPayloadValue('user_id', $member->model_id);

        $duplicate = WorkspaceProjectModelHasRole::where('project_id', $projectId)
            ->where('model_id', $userId)
            ->where('model_type', User::class)
            ->where('id', '!=', $member->id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Pengguna tersebut sudah terdaftar pada proyek yang dipilih.');
        }

        $roleName = trim((string) $this->getPayloadValue('project_role', $member->role?->name ?? 'Developer'));
        $roleId = WorkspaceProjectRole::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($roleName)])->value('id')
            ?? $member->project_role_id;

        $member->update([
            'project_role_id' => (int) $roleId,
            'project_id' => $projectId,
            'model_id' => $userId,
            'availability_status' => (string) $this->getPayloadValue('availability_status', $member->availability_status),
        ]);

        return ResponseContract::success_ok('Data anggota tim berhasil diperbarui.', $member->load('role'));
    }

    /**
     * Menghapus assignment anggota tim dari proyek.
     */
    public function destroy(): array
    {
        $member = WorkspaceProjectModelHasRole::find((int) $this->getPayloadValue('member_id'));

        if (! $member) {
            return ResponseContract::not_found('Data anggota tim tidak ditemukan.');
        }

        $member->delete();

        return ResponseContract::success_ok('Anggota tim berhasil dihapus dari proyek.');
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

        // Urutkan permission per modul: module.{action} (<=2 segmen) terlebih dahulu, lalu module.feature.{action}
        $permissionGroups = $permissionGroups->map(function ($perms) {
            return collect($perms)->sortBy(function ($perm) {
                $slug = strtolower(trim((string) ($perm->slug ?? $perm->name ?? '')));
                $segments = explode('.', $slug);
                $tier = count($segments) <= 2 ? 0 : 1;

                return sprintf('%d-%02d-%s', $tier, count($segments), $slug);
            })->values();
        });

        $selectedRoleId = (int) $this->getPayloadValue('role_id', 0);
        $selectedRole = $selectedRoleId > 0
            ? $roles->firstWhere('id', $selectedRoleId)
            : null;

        return ResponseContract::success_ok('Data izin role proyek dimuat.', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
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
