<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDomain;
use App\Models\MonitoringServer;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Schema;

class MonitoringServerService extends BaseBusinessService
{
    public function get_filters(): array
    {
        $domains = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')
            ? MonitoringDomain::where('is_active', true)->orderBy('fqdn')->get(['id', 'slug', 'fqdn', 'app_label'])
            : collect();

        return ResponseContract::success_ok('Filter server dimuat.', [
            'domains' => $domains,
        ]);
    }

    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_servers')) {
            return ResponseContract::bad_request('Tabel monitoring_servers belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));

        $servers = MonitoringServer::query()
            ->with('domain:id,slug,fqdn,app_label')
            ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
            })
            ->orderBy('node_name')
            ->get();

        return ResponseContract::success_ok('Data server monitoring dimuat.', [
            'servers' => $servers,
            'metrics' => [
                'totalNodes' => $servers->count(),
                'totalVcpu' => (int) $servers->sum('vcpu'),
                'totalRamGb' => (int) $servers->sum('ram_gb'),
                'totalStorageTb' => round((float) $servers->sum('storage_tb'), 2),
            ],
        ]);
    }

    public function store(): array
    {
        $server = MonitoringServer::create([
            'domain_id' => (int) $this->getPayloadValue('domain_id'),
            'node_name' => trim((string) $this->getPayloadValue('node_name')),
            'host_ip' => trim((string) $this->getPayloadValue('host_ip', '')),
            'region' => trim((string) $this->getPayloadValue('region', 'JKT-DC1')),
            'os_stack' => trim((string) $this->getPayloadValue('os_stack', 'Ubuntu 24.04')),
            'vcpu' => (int) $this->getPayloadValue('vcpu', 4),
            'ram_gb' => (int) $this->getPayloadValue('ram_gb', 16),
            'storage_tb' => (float) $this->getPayloadValue('storage_tb', 0.5),
            'cpu_usage_pct' => (float) $this->getPayloadValue('cpu_usage_pct', 25.0),
            'ram_usage_pct' => (float) $this->getPayloadValue('ram_usage_pct', 40.0),
            'status' => trim((string) $this->getPayloadValue('status', 'online')),
            'is_active' => true,
        ]);

        return ResponseContract::created("Server '{$server->node_name}' berhasil ditambahkan.", $server);
    }

    public function update(): array
    {
        $server = MonitoringServer::find((int) $this->getPayloadValue('id'));
        if (! $server) {
            return ResponseContract::not_found('Node server tidak ditemukan.');
        }

        $server->update([
            'domain_id' => (int) $this->getPayloadValue('domain_id', $server->domain_id),
            'node_name' => trim((string) $this->getPayloadValue('node_name', $server->node_name)),
            'host_ip' => trim((string) $this->getPayloadValue('host_ip', (string) $server->host_ip)),
            'region' => trim((string) $this->getPayloadValue('region', (string) $server->region)),
            'os_stack' => trim((string) $this->getPayloadValue('os_stack', (string) $server->os_stack)),
            'vcpu' => (int) $this->getPayloadValue('vcpu', $server->vcpu),
            'ram_gb' => (int) $this->getPayloadValue('ram_gb', $server->ram_gb),
            'storage_tb' => (float) $this->getPayloadValue('storage_tb', $server->storage_tb),
            'cpu_usage_pct' => (float) $this->getPayloadValue('cpu_usage_pct', $server->cpu_usage_pct),
            'ram_usage_pct' => (float) $this->getPayloadValue('ram_usage_pct', $server->ram_usage_pct),
            'status' => trim((string) $this->getPayloadValue('status', $server->status)),
        ]);

        return ResponseContract::success_ok("Server '{$server->node_name}' berhasil diperbarui.", $server);
    }

    public function destroy(): array
    {
        $server = MonitoringServer::find((int) $this->getPayloadValue('id'));
        if (! $server) {
            return ResponseContract::not_found('Node server tidak ditemukan.');
        }

        $server->delete();

        return ResponseContract::success_ok("Server '{$server->node_name}' berhasil dihapus.");
    }

    public function restore(): array
    {
        $server = MonitoringServer::onlyTrashed()->find((int) $this->getPayloadValue('id'));
        if (! $server) {
            return ResponseContract::not_found('Data server terhapus tidak ditemukan.');
        }

        $server->restore();

        return ResponseContract::success_ok("Server '{$server->node_name}' berhasil dipulihkan.", $server);
    }
}
