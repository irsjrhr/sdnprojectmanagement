<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\WorkspaceSlaTier;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Traits\Auditable;
use Illuminate\Support\Facades\Schema;

class SlaTierService extends BaseBusinessService
{
    use Auditable;

    /**
     * Mengambil daftar Master SLA Tier beserta data terhapus (withTrashed).
     */
    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_sla_tiers')) {
            return ResponseContract::bad_request('Tabel workspace_sla_tiers belum tersedia di database.');
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $status = trim((string) $this->getPayloadValue('status', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $tiers = WorkspaceSlaTier::withTrashed()
            ->withCount(['policies', 'tasks'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->whereNull('deleted_at')->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->whereNull('deleted_at')->where('is_active', false))
            ->when($status === 'deleted', fn ($q) => $q->onlyTrashed())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return ResponseContract::success_ok('Data Master SLA Tier dimuat.', [
            'tiers' => $tiers,
        ]);
    }

    /**
     * Menambahkan Master SLA Tier baru.
     */
    public function store(): array
    {
        $code = strtoupper(trim((string) $this->getPayloadValue('code', '')));
        $name = trim((string) $this->getPayloadValue('name', ''));

        if ($code === '' || $name === '') {
            return ResponseContract::bad_request('Kode dan Nama SLA Tier wajib diisi.');
        }

        $duplicate = WorkspaceSlaTier::where(function ($q) use ($code, $name) {
            $q->where('code', $code)
                ->orWhereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($name)]);
        })->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Kode atau Nama SLA Tier sudah terdaftar.');
        }

        $tier = WorkspaceSlaTier::create([
            'code' => $code,
            'name' => $name,
            'color_hex' => trim((string) $this->getPayloadValue('color_hex', '#64748b')) ?: '#64748b',
            'badge_class' => trim((string) $this->getPayloadValue('badge_class', 'bg-secondary-subtle text-secondary border border-secondary-subtle')),
            'default_target_hours' => (int) $this->getPayloadValue('default_target_hours', 24),
            'default_at_risk_hours' => (int) $this->getPayloadValue('default_at_risk_hours', 6),
            'default_compliance_pct' => (float) $this->getPayloadValue('default_compliance_pct', 95.0),
            'sort_order' => (int) $this->getPayloadValue('sort_order', 0),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::created("Master SLA Tier '{$tier->name}' berhasil ditambahkan.", $tier);
    }

    /**
     * Memperbarui Master SLA Tier.
     */
    public function update(): array
    {
        $tier = WorkspaceSlaTier::find((int) $this->getPayloadValue('id'));
        if (! $tier) {
            return ResponseContract::not_found('Master SLA Tier tidak ditemukan.');
        }

        $code = strtoupper(trim((string) $this->getPayloadValue('code', $tier->code)));
        $name = trim((string) $this->getPayloadValue('name', $tier->name));

        $duplicate = WorkspaceSlaTier::where('id', '!=', $tier->id)
            ->where(function ($q) use ($code, $name) {
                $q->where('code', $code)
                    ->orWhereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($name)]);
            })->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Kode atau Nama SLA Tier sudah digunakan oleh data lain.');
        }

        $tier->update([
            'code' => $code,
            'name' => $name,
            'color_hex' => trim((string) $this->getPayloadValue('color_hex', $tier->color_hex ?: '#64748b')) ?: '#64748b',
            'badge_class' => trim((string) $this->getPayloadValue('badge_class', $tier->badge_class)),
            'default_target_hours' => (int) $this->getPayloadValue('default_target_hours', $tier->default_target_hours),
            'default_at_risk_hours' => (int) $this->getPayloadValue('default_at_risk_hours', $tier->default_at_risk_hours),
            'default_compliance_pct' => (float) $this->getPayloadValue('default_compliance_pct', $tier->default_compliance_pct),
            'sort_order' => (int) $this->getPayloadValue('sort_order', $tier->sort_order),
            'is_active' => (bool) $this->getPayloadValue('is_active', $tier->is_active),
        ]);

        return ResponseContract::success_ok("Master SLA Tier '{$tier->name}' berhasil diperbarui.", $tier);
    }

    /**
     * Menghapus Master SLA Tier (Soft Delete, divalidasi oleh WorkspaceSlaTierObserver::validateDeleteSoft).
     */
    public function destroy(): array
    {
        $tier = WorkspaceSlaTier::find((int) $this->getPayloadValue('id'));
        if (! $tier) {
            return ResponseContract::not_found('Master SLA Tier tidak ditemukan.');
        }

        $tier->delete();

        return ResponseContract::success_ok("Master SLA Tier '{$tier->name}' berhasil dihapus.");
    }

    /**
     * Memulihkan Master SLA Tier yang terkena Soft Delete.
     */
    public function restore(): array
    {
        $tier = WorkspaceSlaTier::onlyTrashed()->find((int) $this->getPayloadValue('id'));
        if (! $tier) {
            return ResponseContract::not_found('Data Master SLA Tier terhapus tidak ditemukan.');
        }

        $duplicate = WorkspaceSlaTier::where('code', $tier->code)->exists();
        if ($duplicate) {
            return ResponseContract::bad_request("Kode '{$tier->code}' sudah digunakan oleh tier aktif lain.");
        }

        $tier->restore();

        return ResponseContract::success_ok("Master SLA Tier '{$tier->name}' berhasil dipulihkan.", $tier);
    }
}
