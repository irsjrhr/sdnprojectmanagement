<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\WorkspaceProjectModule;
use App\Models\WorkspaceProjectPermission;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;

class ProjectPermissionService extends BaseBusinessService
{
    /**
     * Mengambil daftar Project Module aktif untuk dropdown filter & form.
     */
    public function get_filters(): array
    {
        $modules = ProjectAuthorizationService::hasProjectTable('workspace_project_module')
            ? WorkspaceProjectModule::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'slug', 'name'])
            : collect();

        return ResponseContract::success_ok('Filter project permission dimuat.', [
            'modules' => $modules,
        ]);
    }

    /**
     * Mengambil daftar Project Permission terpaginasi beserta relasi module.
     */
    public function get_data(): array
    {
        if (! ProjectAuthorizationService::hasProjectTable('workspace_project_permissions')) {
            return ResponseContract::bad_request('Tabel workspace_project_permissions belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $moduleId = (int) $this->getPayloadValue('project_module_id', 0);
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $permissions = WorkspaceProjectPermission::with('module:id,slug,name,icon')
            ->when($moduleId > 0, fn ($q) => $q->where('project_module_id', $moduleId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('slug', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('group_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('project_module_id')
            ->orderBy('slug')
            ->paginate($perPage)
            ->withQueryString();

        return ResponseContract::success_ok('Data project permission dimuat.', [
            'permissions' => $permissions,
        ]);
    }

    /**
     * Menambahkan Project Permission baru dengan validasi format prefix <module.slug>.
     */
    public function store(): array
    {
        $moduleId = (int) $this->getPayloadValue('project_module_id');
        $slug = strtolower(trim((string) $this->getPayloadValue('slug', '')));
        $name = trim((string) $this->getPayloadValue('name', ''));

        $module = WorkspaceProjectModule::find($moduleId);
        if (! $module) {
            return ResponseContract::bad_request('Project Module wajib dipilih.');
        }

        if ($error = $this->validatePermissionPrefix($module, $slug)) {
            return ResponseContract::bad_request($error);
        }

        if (WorkspaceProjectPermission::where('slug', $slug)->exists()) {
            return ResponseContract::bad_request("Slug permission '{$slug}' sudah terdaftar.");
        }

        $permission = WorkspaceProjectPermission::create([
            'project_module_id' => $module->id,
            'slug' => $slug,
            'name' => $name !== '' ? $name : $slug,
            'group_name' => trim((string) $this->getPayloadValue('group_name', '')) ?: $module->name,
            'description' => trim((string) $this->getPayloadValue('description', '')),
        ]);

        return ResponseContract::created("Project Permission '{$permission->slug}' berhasil dibuat.", $permission);
    }

    /**
     * Memperbarui Project Permission dengan validasi prefix <module.slug>.
     */
    public function update(): array
    {
        $permission = WorkspaceProjectPermission::find((int) $this->getPayloadValue('id'));
        if (! $permission) {
            return ResponseContract::not_found('Project Permission tidak ditemukan.');
        }

        $moduleId = (int) $this->getPayloadValue('project_module_id', $permission->project_module_id);
        $slug = strtolower(trim((string) $this->getPayloadValue('slug', $permission->slug)));
        $name = trim((string) $this->getPayloadValue('name', $permission->name));

        $module = WorkspaceProjectModule::find($moduleId);
        if (! $module) {
            return ResponseContract::bad_request('Project Module tidak valid.');
        }

        if ($error = $this->validatePermissionPrefix($module, $slug)) {
            return ResponseContract::bad_request($error);
        }

        $duplicate = WorkspaceProjectPermission::where('slug', $slug)
            ->where('id', '!=', $permission->id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request("Slug permission '{$slug}' sudah digunakan.");
        }

        $permission->update([
            'project_module_id' => $module->id,
            'slug' => $slug,
            'name' => $name !== '' ? $name : $slug,
            'group_name' => trim((string) $this->getPayloadValue('group_name', '')) ?: $module->name,
            'description' => trim((string) $this->getPayloadValue('description', '')),
        ]);

        return ResponseContract::success_ok("Project Permission '{$permission->slug}' berhasil diperbarui.", $permission);
    }

    /**
     * Menghapus Project Permission melalui Observer.
     */
    public function destroy(): array
    {
        $permission = WorkspaceProjectPermission::find((int) $this->getPayloadValue('id'));
        if (! $permission) {
            return ResponseContract::not_found('Project Permission tidak ditemukan.');
        }

        $slug = $permission->slug;
        $permission->delete();

        return ResponseContract::success_ok("Project Permission '{$slug}' berhasil dihapus.");
    }

    /**
     * Memvalidasi prefix <module.slug>.<action> atau <module.slug>.<feature>.<action>.
     */
    protected function validatePermissionPrefix(WorkspaceProjectModule $module, string $slug): ?string
    {
        $prefix = strtolower(trim((string) $module->slug)) . '.';
        if ($slug === '' || ! str_starts_with($slug, $prefix)) {
            return "Slug permission proyek wajib diawali '{$prefix}' (contoh: {$prefix}view atau {$prefix}feature.manage).";
        }

        $rest = substr($slug, strlen($prefix));
        if ($rest === '' || preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)?$/', $rest) !== 1) {
            return "Format slug '{$slug}' tidak valid. Gunakan pola {$prefix}<action> atau {$prefix}<feature>.<action>.";
        }

        return null;
    }
}
