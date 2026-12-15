<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\Permission;
use App\Models\Role;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Traits\Auditable;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\PermissionRegistrar;

class RoleService extends BaseBusinessService
{
    /**
     * Mengambil daftar role terpaginasi dengan filter pencarian dan guard.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $guard = trim((string) $this->getPayloadValue('guard', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = Role::withCount(['users', 'permissions'])->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($guard !== '') {
            $query->where('guard_name', $guard);
        }

        return ResponseContract::success_ok('Data roles dimuat.', [
            'roles' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * Mengambil data role beserta seluruh permission yang dikelompokkan per modul.
     */
    public function get_role_permission_data(): array
    {
        $encryptedId = (string) $this->getPayloadValue('encrypted_id');
        $roleId = Crypt::decrypt($encryptedId);
        $role = Role::findOrFail($roleId);

        $allPermissions = Permission::with(['module.app'])->orderBy('name')->get();

        $permissions = $allPermissions->groupBy(function ($perm) {
            return $perm->module?->name ?? ucfirst(explode('.', $perm->name)[0] ?? 'General');
        });

        $permissionsByApp = $allPermissions->groupBy(function ($perm) {
            return $perm->module?->app?->name ?? ucfirst(explode('.', $perm->name)[0] ?? 'General');
        })->map(function ($appPerms) {
            return $appPerms->groupBy(function ($perm) {
                return $perm->module?->name ?? ucfirst(explode('.', $perm->name)[1] ?? explode('.', $perm->name)[0] ?? 'General');
            })->map(function ($modulePerms) {
                // Urutkan: app.module.{action} (<= 3 segmen) terlebih dahulu, diikuti app.module.feature.{action} (>= 4 segmen)
                return $modulePerms->sortBy(function ($perm) {
                    $name = strtolower(trim((string) $perm->name));
                    $segments = explode('.', $name);
                    $tier = count($segments) <= 3 ? 0 : 1;

                    return sprintf('%d-%02d-%s', $tier, count($segments), $name);
                })->values();
            });
        });

        return ResponseContract::success_ok('Data permission role dimuat.', [
            'role' => $role,
            'permissions' => $permissions,
            'permissionsByApp' => $permissionsByApp,
            'rolePermissions' => $role->permissions->pluck('name')->toArray(),
        ]);
    }

    /**
     * @DTO Payload Requirements:
     * - name (string)
     * - guard_name (?string)
     */
    public function store(): array
    {
        $role = Role::create([
            'name' => trim((string) $this->getPayloadValue('name')),
            'guard_name' => (string) $this->getPayloadValue('guard_name', 'web'),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::created("Role '{$role->name}' berhasil ditambahkan.", $role);
    }

    /**
     * @DTO Payload Requirements:
     * - role_id (int)
     * - name (string)
     */
    public function update(): array
    {
        $role = Role::find((int) $this->getPayloadValue('role_id'));

        if (! $role) {
            return ResponseContract::not_found('Role tidak ditemukan.');
        }

        if (strtolower(trim($role->name)) === 'super admin') {
            return ResponseContract::bad_request("Nama role 'super admin' tidak dapat diubah.");
        }

        $role->update(['name' => trim((string) $this->getPayloadValue('name'))]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::success_ok("Role '{$role->name}' berhasil diperbarui.", $role);
    }

    /**
     * @DTO Payload Requirements:
     * - role_id (int)
     */
    public function destroy(): array
    {
        $role = Role::find((int) $this->getPayloadValue('role_id'));

        if (! $role) {
            return ResponseContract::not_found('Role tidak ditemukan.');
        }

        if (strtolower(trim($role->name)) === 'super admin') {
            return ResponseContract::bad_request("Role 'super admin' tidak dapat dihapus.");
        }

        if ($role->users()->count() > 0) {
            return ResponseContract::bad_request("Role '{$role->name}' masih digunakan oleh user aktif.");
        }

        $roleName = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::success_ok("Role '{$roleName}' berhasil dihapus.");
    }

    /**
     * @DTO Payload Requirements:
     * - role_id (int)
     * - permissions (array<int, string>)
     */
    public function storeRolePermission(): array
    {
        $role = Role::find((int) $this->getPayloadValue('role_id'));

        if (! $role) {
            return ResponseContract::not_found('Role tidak ditemukan.');
        }

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->toArray();

        $permissions = $this->getPayloadValue('permissions', []);
        $role->syncPermissions(is_array($permissions) ? $permissions : []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissions = $role->permissions()->pluck('name')->sort()->values()->toArray();
        if ($oldPermissions !== $newPermissions) {
            Auditable::recordModelAudit(
                $role,
                'SYNC_PERMISSIONS',
                ['permissions' => $oldPermissions],
                ['permissions' => $newPermissions]
            );
        }

        return ResponseContract::success_ok("Seluruh permission untuk role '{$role->name}' berhasil disimpan.", $role);
    }

    /**
     * @DTO Payload Requirements:
     * - role_id (int)
     * - group_name (?string)
     * - group_permissions (array<int, string>)
     * - selected_permissions (array<int, string>)
     */
    public function storeGroupRolePermission(): array
    {
        $role = Role::find((int) $this->getPayloadValue('role_id'));

        if (! $role) {
            return ResponseContract::not_found('Role tidak ditemukan.');
        }

        $groupName = (string) $this->getPayloadValue('group_name', 'Module');
        $groupPermissions = $this->getPayloadValue('group_permissions', []);
        $selectedPermissions = $this->getPayloadValue('selected_permissions', []);

        $groupPermissions = is_array($groupPermissions) ? $groupPermissions : [];
        $selectedPermissions = is_array($selectedPermissions) ? $selectedPermissions : [];

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->toArray();

        // Pertahankan permission di luar card ini, lalu gabungkan dengan pilihan pada card ini
        $otherPermissions = array_values(array_diff($oldPermissions, $groupPermissions));
        $mergedPermissions = array_values(array_unique(array_merge($otherPermissions, $selectedPermissions)));

        $role->syncPermissions($mergedPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissions = $role->permissions()->pluck('name')->sort()->values()->toArray();
        if ($oldPermissions !== $newPermissions) {
            Auditable::recordModelAudit(
                $role,
                'SYNC_PERMISSIONS',
                ['permissions' => $oldPermissions],
                ['permissions' => $newPermissions]
            );
        }

        return ResponseContract::success_ok("Permission modul '{$groupName}' untuk role '{$role->name}' berhasil disimpan.", $role);
    }
}
