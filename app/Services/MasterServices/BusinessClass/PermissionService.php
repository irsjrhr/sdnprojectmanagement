<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\Permission;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Spatie\Permission\PermissionRegistrar;

class PermissionService extends BaseBusinessService
{
    /**
     * @DTO Payload Requirements:
     * - name (string)
     * - module_id (?int)
     * - guard_name (?string)
     */
    public function store(): array
    {
        $permission = Permission::create([
            'name' => trim((string) $this->getPayloadValue('name')),
            'module_id' => $this->getPayloadValue('module_id'),
            'guard_name' => (string) $this->getPayloadValue('guard_name', 'web'),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::created("Permission '{$permission->name}' berhasil ditambahkan.", $permission);
    }

    /**
     * @DTO Payload Requirements:
     * - permission_id (int)
     * - name (string)
     * - module_id (?int)
     */
    public function update(): array
    {
        $permission = Permission::find((int) $this->getPayloadValue('permission_id'));

        if (! $permission) {
            return ResponseContract::not_found('Permission tidak ditemukan.');
        }

        $permission->update([
            'name' => trim((string) $this->getPayloadValue('name')),
            'module_id' => $this->getPayloadValue('module_id'),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::success_ok("Permission '{$permission->name}' berhasil diperbarui.", $permission);
    }

    /**
     * @DTO Payload Requirements:
     * - permission_id (int)
     */
    public function destroy(): array
    {
        $permission = Permission::find((int) $this->getPayloadValue('permission_id'));

        if (! $permission) {
            return ResponseContract::not_found('Permission tidak ditemukan.');
        }

        $name = $permission->name;
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::success_ok("Permission '{$name}' berhasil dihapus.");
    }
}
