<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\App;
use App\Models\Module;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Str;

class ModuleService extends BaseBusinessService
{
    /**
     * Mengambil daftar app untuk dropdown filter dan modal pada halaman Module.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter module dimuat.', [
            'apps' => App::orderBy('name')->get(),
        ]);
    }

    /**
     * Mengambil daftar module terpaginasi dengan filter pencarian dan relasi app_id.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $appId = trim((string) $this->getPayloadValue('app_id', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = Module::with('app')->withCount('permissions')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('app', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            });
        }

        if ($appId === 'unassigned') {
            $query->whereNull('app_id');
        } elseif ($appId !== '') {
            $query->where('app_id', (int) $appId);
        }

        return ResponseContract::success_ok('Data module dimuat.', [
            'modules' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * Payload Requirements:
     * - app_id (?int)
     * - name (string)
     * - slug (?string)
     * - description (?string)
     */
    public function store(): array
    {
        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $module = Module::create([
            'app_id' => $this->getPayloadValue('app_id') ?: null,
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
        ]);

        return ResponseContract::created("Module '{$module->name}' berhasil ditambahkan.", $module);
    }

    /**
     * Payload Requirements:
     * - module_id (int)
     * - app_id (?int)
     * - name (string)
     * - slug (?string)
     * - description (?string)
     */
    public function update(): array
    {
        $module = Module::find((int) $this->getPayloadValue('module_id'));

        if (! $module) {
            return ResponseContract::not_found('Module tidak ditemukan.');
        }

        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $module->update([
            'app_id' => $this->getPayloadValue('app_id') ?: null,
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
        ]);

        return ResponseContract::success_ok("Module '{$module->name}' berhasil diperbarui.", $module);
    }

    /**
     * Payload Requirements:
     * - module_id (int)
     */
    public function destroy(): array
    {
        $module = Module::find((int) $this->getPayloadValue('module_id'));

        if (! $module) {
            return ResponseContract::not_found('Module tidak ditemukan.');
        }

        if ($module->permissions()->count() > 0) {
            return ResponseContract::bad_request("Module '{$module->name}' masih digunakan oleh permission aktif.");
        }

        $name = $module->name;
        $module->delete();

        return ResponseContract::success_ok("Module '{$name}' berhasil dihapus.");
    }
}
