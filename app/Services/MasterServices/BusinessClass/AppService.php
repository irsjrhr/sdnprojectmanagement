<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\App;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Str;

class AppService extends BaseBusinessService
{
    /**
     * Mengambil daftar app terpaginasi dengan filter pencarian dan status aktif.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = App::withCount('modules')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status === '1' || $status === '0') {
            $query->where('is_active', $status === '1');
        }

        return ResponseContract::success_ok('Data app dimuat.', [
            'apps' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * Payload Requirements:
     * - name (string)
     * - slug (?string)
     * - description (?string)
     * - is_active (?bool)
     */
    public function store(): array
    {
        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $app = App::create([
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::created("App '{$app->name}' berhasil ditambahkan.", $app);
    }

    /**
     * Payload Requirements:
     * - app_id (int)
     * - name (string)
     * - slug (?string)
     * - description (?string)
     * - is_active (?bool)
     */
    public function update(): array
    {
        $app = App::find((int) $this->getPayloadValue('app_id'));

        if (! $app) {
            return ResponseContract::not_found('Data app tidak ditemukan.');
        }

        $name = trim((string) $this->getPayloadValue('name'));
        $rawSlug = $this->getPayloadValue('slug');
        $slug = ! empty($rawSlug) ? Str::slug((string) $rawSlug) : Str::slug($name);

        $app->update([
            'name' => $name,
            'slug' => $slug,
            'description' => $this->getPayloadValue('description'),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::success_ok("App '{$app->name}' berhasil diperbarui.", $app);
    }

    /**
     * Payload Requirements:
     * - app_id (int)
     */
    public function destroy(): array
    {
        $app = App::find((int) $this->getPayloadValue('app_id'));

        if (! $app) {
            return ResponseContract::not_found('Data app tidak ditemukan.');
        }

        if ($app->modules()->count() > 0) {
            return ResponseContract::bad_request("App '{$app->name}' masih digunakan oleh module aktif.");
        }

        $name = $app->name;
        $app->delete();

        return ResponseContract::success_ok("App '{$name}' berhasil dihapus.");
    }
}
