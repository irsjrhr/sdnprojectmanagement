<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\WorkspaceProjectModule;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Str;

class ProjectModuleService extends BaseBusinessService
{
    /**
     * Mengambil daftar Project Module beserta jumlah permission terkait.
     */
    public function get_data(): array
    {
        if (! ProjectAuthorizationService::hasProjectTable('workspace_project_module')) {
            return ResponseContract::bad_request('Tabel workspace_project_module belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $modules = WorkspaceProjectModule::query()
            ->withCount('permissions')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return ResponseContract::success_ok('Data project module dimuat.', [
            'modules' => $modules,
        ]);
    }

    /**
     * Menambahkan Project Module baru.
     */
    public function store(): array
    {
        $name = trim((string) $this->getPayloadValue('name', ''));
        $slugInput = trim((string) $this->getPayloadValue('slug', ''));
        $slug = Str::slug($slugInput !== '' ? $slugInput : $name);

        if ($name === '' || $slug === '') {
            return ResponseContract::bad_request('Nama dan Slug Project Module wajib diisi.');
        }

        if (WorkspaceProjectModule::where('slug', $slug)->exists()) {
            return ResponseContract::bad_request("Slug project module '{$slug}' sudah digunakan.");
        }

        $module = WorkspaceProjectModule::create([
            'slug' => $slug,
            'name' => $name,
            'icon' => trim((string) $this->getPayloadValue('icon', 'fa-solid fa-cube')),
            'description' => trim((string) $this->getPayloadValue('description', '')),
            'sort_order' => (int) $this->getPayloadValue('sort_order', 0),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::created("Project Module '{$module->name}' berhasil dibuat.", $module);
    }

    /**
     * Memperbarui Project Module.
     */
    public function update(): array
    {
        $module = WorkspaceProjectModule::find((int) $this->getPayloadValue('id'));
        if (! $module) {
            return ResponseContract::not_found('Project Module tidak ditemukan.');
        }

        $name = trim((string) $this->getPayloadValue('name', $module->name));
        $slugInput = trim((string) $this->getPayloadValue('slug', $module->slug));
        $slug = Str::slug($slugInput !== '' ? $slugInput : $name);

        $duplicate = WorkspaceProjectModule::where('slug', $slug)
            ->where('id', '!=', $module->id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request("Slug project module '{$slug}' sudah digunakan.");
        }

        $module->update([
            'slug' => $slug,
            'name' => $name,
            'icon' => trim((string) $this->getPayloadValue('icon', $module->icon)),
            'description' => trim((string) $this->getPayloadValue('description', '')),
            'sort_order' => (int) $this->getPayloadValue('sort_order', $module->sort_order),
            'is_active' => (bool) $this->getPayloadValue('is_active', $module->is_active),
        ]);

        return ResponseContract::success_ok("Project Module '{$module->name}' berhasil diperbarui.", $module);
    }

    /**
     * Menghapus Project Module melalui Observer.
     */
    public function destroy(): array
    {
        $module = WorkspaceProjectModule::find((int) $this->getPayloadValue('id'));
        if (! $module) {
            return ResponseContract::not_found('Project Module tidak ditemukan.');
        }

        $name = $module->name;
        $module->delete();

        return ResponseContract::success_ok("Project Module '{$name}' berhasil dihapus.");
    }
}
