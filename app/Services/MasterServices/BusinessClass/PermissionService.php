<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\Permission;
use App\Models\Module;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Spatie\Permission\PermissionRegistrar;

class PermissionService extends BaseBusinessService
{
    /**
     * Mengambil daftar module untuk dropdown filter dan modal pada halaman Permissions.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter permissions dimuat.', [
            'modules' => Module::with('app')->orderBy('name')->get(),
        ]);
    }

    /**
     * Mengambil daftar permission terpaginasi dengan filter pencarian dan module.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $moduleId = trim((string) $this->getPayloadValue('module_id', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = Permission::with(['roles', 'module'])->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('module', fn ($m) => $m->where('name', 'like', "%{$search}%"));
            });
        }

        if ($moduleId === 'unassigned') {
            $query->whereNull('module_id');
        } elseif ($moduleId !== '') {
            $query->where('module_id', (int) $moduleId);
        }

        return ResponseContract::success_ok('Data permissions dimuat.', [
            'permissions' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * @DTO Payload Requirements:
     * - name (string)
     * - module_id (?int)
     * - guard_name (?string)
     */
    public function store(): array
    {
        $moduleId = $this->getPayloadValue('module_id');
        $moduleId = $moduleId ? (int) $moduleId : null;
        $name = trim((string) $this->getPayloadValue('name'));

        if ($error = $this->validatePermissionPrefix($moduleId, $name)) {
            return $error;
        }

        $permission = Permission::create([
            'name' => $name,
            'module_id' => $moduleId,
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

        $moduleId = $this->getPayloadValue('module_id');
        $moduleId = $moduleId ? (int) $moduleId : null;
        $name = trim((string) $this->getPayloadValue('name'));

        if ($error = $this->validatePermissionPrefix($moduleId, $name)) {
            return $error;
        }

        $permission->update([
            'name' => $name,
            'module_id' => $moduleId,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ResponseContract::success_ok("Permission '{$permission->name}' berhasil diperbarui.", $permission);
    }

    /**
     * Memastikan nama permission diawali prefix <app.slug>.<module.slug>. sesuai relasi Module & App.
     */
    private function validatePermissionPrefix(?int $moduleId, string $name): ?array
    {
        if (! $moduleId) {
            return null;
        }

        $module = Module::with('app')->find($moduleId);
        if (! $module) {
            return null;
        }

        $appSlug = $module->app?->slug;
        $expectedPrefix = $appSlug
            ? strtolower("{$appSlug}.{$module->slug}.")
            : strtolower("{$module->slug}.");

        if (! str_starts_with(strtolower($name), $expectedPrefix)) {
            return ResponseContract::bad_request(
                "Nama permission harus diawali prefix '{$expectedPrefix}' (format: app.module.fiture)."
            );
        }

        $featurePart = trim(substr($name, strlen($expectedPrefix)));
        if ($featurePart === '') {
            return ResponseContract::bad_request(
                "Nama fitur setelah prefix '{$expectedPrefix}' wajib diisi."
            );
        }

        return null;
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
