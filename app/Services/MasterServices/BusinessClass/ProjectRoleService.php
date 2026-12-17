<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\WorkspaceProjectModule;
use App\Models\WorkspaceProjectRole;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use App\Traits\Auditable;
use Illuminate\Support\Facades\Crypt;

class ProjectRoleService extends BaseBusinessService
{
    use Auditable;

    /**
     * Mengambil daftar Project Role beserta jumlah permission dan assignment user/project.
     */
    public function get_data(): array
    {
        if (! ProjectAuthorizationService::hasProjectTable('workspace_project_roles')) {
            return ResponseContract::bad_request('Tabel workspace_project_roles belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $roles = WorkspaceProjectRole::query()
            ->withCount(['permissions', 'modelRoles'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return ResponseContract::success_ok('Data project role dimuat.', [
            'roles' => $roles,
        ]);
    }

    /**
     * Membuat Project Role baru.
     */
    public function store(): array
    {
        $code = strtoupper(trim((string) $this->getPayloadValue('code', '')));
        $name = trim((string) $this->getPayloadValue('name', ''));

        if ($code === '' || $name === '') {
            return ResponseContract::bad_request('Kode dan Nama Project Role wajib diisi.');
        }

        $duplicate = WorkspaceProjectRole::where('code', $code)
            ->orWhereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($name)])
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Kode atau Nama Project Role sudah terdaftar.');
        }

        $role = WorkspaceProjectRole::create([
            'code' => $code,
            'name' => $name,
            'description' => trim((string) $this->getPayloadValue('description', '')),
            'badge_class' => trim((string) $this->getPayloadValue('badge_class', 'bg-primary-subtle text-primary border border-primary-subtle')),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::created("Project Role '{$role->name}' berhasil ditambahkan.", $role);
    }

    /**
     * Memperbarui Project Role.
     */
    public function update(): array
    {
        $role = WorkspaceProjectRole::find((int) $this->getPayloadValue('id'));
        if (! $role) {
            return ResponseContract::not_found('Project Role tidak ditemukan.');
        }

        $code = strtoupper(trim((string) $this->getPayloadValue('code', $role->code)));
        $name = trim((string) $this->getPayloadValue('name', $role->name));

        $duplicate = WorkspaceProjectRole::where('id', '!=', $role->id)
            ->where(function ($q) use ($code, $name) {
                $q->where('code', $code)
                    ->orWhereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($name)]);
            })
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Kode atau Nama Project Role sudah digunakan.');
        }

        $role->update([
            'code' => $code,
            'name' => $name,
            'description' => trim((string) $this->getPayloadValue('description', '')),
            'badge_class' => trim((string) $this->getPayloadValue('badge_class', $role->badge_class)),
            'is_active' => (bool) $this->getPayloadValue('is_active', $role->is_active),
        ]);

        return ResponseContract::success_ok("Project Role '{$role->name}' berhasil diperbarui.", $role);
    }

    /**
     * Menghapus Project Role melalui Observer.
     */
    public function destroy(): array
    {
        $role = WorkspaceProjectRole::find((int) $this->getPayloadValue('id'));
        if (! $role) {
            return ResponseContract::not_found('Project Role tidak ditemukan.');
        }

        $name = $role->name;
        $role->delete();

        return ResponseContract::success_ok("Project Role '{$name}' berhasil dihapus.");
    }

    /**
     * Mengambil data pengaturan permission per module untuk halaman createrolepermission Project Role.
     */
    public function get_role_permissions(): array
    {
        try {
            $roleId = (int) Crypt::decrypt((string) $this->getPayloadValue('encrypted_id'));
        } catch (\Throwable $e) {
            return ResponseContract::not_found('Identifier Project Role tidak valid.');
        }

        $role = WorkspaceProjectRole::with('permissions:id,slug')->find($roleId);
        if (! $role) {
            return ResponseContract::not_found('Project Role tidak ditemukan.');
        }

        $modules = WorkspaceProjectModule::with('permissions')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (WorkspaceProjectModule $module) {
                $sorted = $module->permissions->sortBy(function ($perm) {
                    $segments = count(explode('.', (string) $perm->slug));

                    return ($segments <= 2 ? '0_' : '1_') . strtolower((string) $perm->slug);
                })->values();

                $module->setRelation('permissions', $sorted);

                return $module;
            });

        return ResponseContract::success_ok('Data permission project role dimuat.', [
            'role' => $role,
            'modules' => $modules,
            'assignedIds' => $role->permissions->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    /**
     * Menyinkronkan daftar permission untuk Project Role (per module atau keseluruhan).
     */
    public function sync_permissions(): array
    {
        try {
            $roleId = (int) Crypt::decrypt((string) $this->getPayloadValue('encrypted_id'));
        } catch (\Throwable $e) {
            return ResponseContract::not_found('Identifier Project Role tidak valid.');
        }

        $role = WorkspaceProjectRole::with('permissions:id,slug')->find($roleId);
        if (! $role) {
            return ResponseContract::not_found('Project Role tidak ditemukan.');
        }

        $oldSlugs = $role->permissions->pluck('slug')->all();
        $permissionIds = array_values(array_unique(array_map('intval', (array) $this->getPayloadValue('permission_ids', []))));
        $moduleId = (int) $this->getPayloadValue('project_module_id', 0);

        if ($moduleId > 0) {
            $module = WorkspaceProjectModule::with('permissions:id')->find($moduleId);
            if (! $module) {
                return ResponseContract::not_found('Project Module tidak ditemukan.');
            }

            $modulePermIds = $module->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();
            $otherIds = $role->permissions->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => in_array($id, $modulePermIds, true))
                ->values()
                ->all();

            $selectedInModule = array_values(array_intersect($permissionIds, $modulePermIds));
            $finalIds = array_values(array_unique(array_merge($otherIds, $selectedInModule)));
            $role->permissions()->sync($finalIds);
        } else {
            $role->permissions()->sync($permissionIds);
        }

        $newSlugs = $role->permissions()->pluck('slug')->all();
        $this->recordModelAudit($role, 'SYNC_PROJECT_PERMISSIONS', ['permissions' => $oldSlugs], ['permissions' => $newSlugs]);

        return ResponseContract::success_ok("Permission Project Role '{$role->name}' berhasil diperbarui.");
    }
}
