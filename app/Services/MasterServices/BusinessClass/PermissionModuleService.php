<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\PermissionModule;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Str;

class PermissionModuleService extends BaseBusinessService
{
    /**
     * @DTO Payload Requirements:
     * - name (string)
     * - slug (?string)
     * - description (?string)
     */
    public function store(): array
    {
        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $module = PermissionModule::create([
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
        ]);

        return ResponseContract::created("Module '{$module->name}' berhasil ditambahkan.", $module);
    }

    /**
     * @DTO Payload Requirements:
     * - module_id (int)
     * - name (string)
     * - slug (?string)
     * - description (?string)
     */
    public function update(): array
    {
        $module = PermissionModule::find((int) $this->getPayloadValue('module_id'));

        if (! $module) {
            return ResponseContract::not_found('Permission Module tidak ditemukan.');
        }

        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $module->update([
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
        ]);

        return ResponseContract::success_ok("Module '{$module->name}' berhasil diperbarui.", $module);
    }

    /**
     * @DTO Payload Requirements:
     * - module_id (int)
     */
    public function destroy(): array
    {
        $module = PermissionModule::find((int) $this->getPayloadValue('module_id'));

        if (! $module) {
            return ResponseContract::not_found('Permission Module tidak ditemukan.');
        }

        if ($module->permissions()->count() > 0) {
            return ResponseContract::bad_request("Module '{$module->name}' masih digunakan oleh permission aktif.");
        }

        $name = $module->name;
        $module->delete();

        return ResponseContract::success_ok("Module '{$name}' berhasil dihapus.");
    }
}
