<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDomain;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Schema;

class MonitoringDatabaseService extends BaseBusinessService
{
    public function get_filters(): array
    {
        $domains = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')
            ? MonitoringDomain::where('is_active', true)->orderBy('fqdn')->get(['id', 'slug', 'fqdn', 'app_label'])
            : collect();

        return ResponseContract::success_ok('Filter database dimuat.', [
            'domains' => $domains,
        ]);
    }

    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_databases')) {
            return ResponseContract::bad_request('Tabel monitoring_databases belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));

        $databases = MonitoringDatabase::query()
            ->with('domain:id,slug,fqdn,app_label')
            ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
            })
            ->orderBy('table_name')
            ->get();

        $totalMb = (float) $databases->sum('data_size_mb') + (float) $databases->sum('index_size_mb');

        return ResponseContract::success_ok('Data inventory database dimuat.', [
            'databases' => $databases,
            'metrics' => [
                'schemaCount' => $databases->pluck('domain_id')->unique()->count(),
                'tableCount' => $databases->count(),
                'totalSizeGb' => round($totalMb / 1024, 2),
                'totalIops' => (int) $databases->sum('iops'),
            ],
        ]);
    }

    public function store(): array
    {
        $db = MonitoringDatabase::create([
            'domain_id' => (int) $this->getPayloadValue('domain_id'),
            'schema_name' => trim((string) $this->getPayloadValue('schema_name', 'dbo')),
            'table_name' => trim((string) $this->getPayloadValue('table_name')),
            'engine' => trim((string) $this->getPayloadValue('engine', 'SQL Server')),
            'row_count' => (int) $this->getPayloadValue('row_count', 0),
            'data_size_mb' => (float) $this->getPayloadValue('data_size_mb', 10.0),
            'index_size_mb' => (float) $this->getPayloadValue('index_size_mb', 2.0),
            'iops' => (int) $this->getPayloadValue('iops', 100),
            'status' => trim((string) $this->getPayloadValue('status', 'healthy')),
            'is_active' => true,
        ]);

        return ResponseContract::created("Tabel '{$db->table_name}' berhasil ditambahkan.", $db);
    }

    public function update(): array
    {
        $db = MonitoringDatabase::find((int) $this->getPayloadValue('id'));
        if (! $db) {
            return ResponseContract::not_found('Inventory tabel tidak ditemukan.');
        }

        $db->update([
            'domain_id' => (int) $this->getPayloadValue('domain_id', $db->domain_id),
            'schema_name' => trim((string) $this->getPayloadValue('schema_name', $db->schema_name)),
            'table_name' => trim((string) $this->getPayloadValue('table_name', $db->table_name)),
            'engine' => trim((string) $this->getPayloadValue('engine', $db->engine)),
            'row_count' => (int) $this->getPayloadValue('row_count', $db->row_count),
            'data_size_mb' => (float) $this->getPayloadValue('data_size_mb', $db->data_size_mb),
            'index_size_mb' => (float) $this->getPayloadValue('index_size_mb', $db->index_size_mb),
            'iops' => (int) $this->getPayloadValue('iops', $db->iops),
            'status' => trim((string) $this->getPayloadValue('status', $db->status)),
        ]);

        return ResponseContract::success_ok("Tabel '{$db->table_name}' berhasil diperbarui.", $db);
    }

    public function destroy(): array
    {
        $db = MonitoringDatabase::find((int) $this->getPayloadValue('id'));
        if (! $db) {
            return ResponseContract::not_found('Inventory tabel tidak ditemukan.');
        }

        $db->delete();

        return ResponseContract::success_ok("Tabel '{$db->table_name}' berhasil dihapus.");
    }

    public function restore(): array
    {
        $db = MonitoringDatabase::onlyTrashed()->find((int) $this->getPayloadValue('id'));
        if (! $db) {
            return ResponseContract::not_found('Data inventory terhapus tidak ditemukan.');
        }

        $db->restore();

        return ResponseContract::success_ok("Tabel '{$db->table_name}' berhasil dipulihkan.", $db);
    }
}
