<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDomain;
use App\Models\MonitoringTrafficEndpoint;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Schema;

class MonitoringTrafficService extends BaseBusinessService
{
    public function get_filters(): array
    {
        $domains = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')
            ? MonitoringDomain::where('is_active', true)->orderBy('fqdn')->get(['id', 'slug', 'fqdn', 'app_label'])
            : collect();

        return ResponseContract::success_ok('Filter traffic dimuat.', [
            'domains' => $domains,
        ]);
    }

    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_traffic_endpoints')) {
            return ResponseContract::bad_request('Tabel monitoring_traffic_endpoints belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));

        $endpoints = MonitoringTrafficEndpoint::query()
            ->with('domain:id,slug,fqdn,app_label')
            ->when($domainSlug !== '' && $domainSlug !== 'all', function ($q) use ($domainSlug) {
                $q->whereHas('domain', fn ($d) => $d->where('slug', $domainSlug));
            })
            ->orderByDesc('requests_24h')
            ->get();

        return ResponseContract::success_ok('Data traffic endpoints dimuat.', [
            'endpoints' => $endpoints,
            'metrics' => [
                'avg2xxPct' => $endpoints->count() > 0 ? round((float) $endpoints->avg('status_2xx_pct'), 2) : 100.0,
                'avg4xxPct' => $endpoints->count() > 0 ? round((float) $endpoints->avg('status_4xx_pct'), 2) : 0.0,
                'avg5xxPct' => $endpoints->count() > 0 ? round((float) $endpoints->avg('status_5xx_pct'), 2) : 0.0,
                'bandwidthGb24h' => round((float) $endpoints->sum('bandwidth_gb_24h'), 2),
            ],
        ]);
    }

    public function store(): array
    {
        $ep = MonitoringTrafficEndpoint::create([
            'domain_id' => (int) $this->getPayloadValue('domain_id'),
            'method' => strtoupper(trim((string) $this->getPayloadValue('method', 'GET'))),
            'endpoint_path' => trim((string) $this->getPayloadValue('endpoint_path')),
            'requests_24h' => (int) $this->getPayloadValue('requests_24h', 0),
            'avg_latency_ms' => (int) $this->getPayloadValue('avg_latency_ms', 30),
            'status_2xx_pct' => (float) $this->getPayloadValue('status_2xx_pct', 99.5),
            'status_4xx_pct' => (float) $this->getPayloadValue('status_4xx_pct', 0.4),
            'status_5xx_pct' => (float) $this->getPayloadValue('status_5xx_pct', 0.1),
            'bandwidth_gb_24h' => (float) $this->getPayloadValue('bandwidth_gb_24h', 1.0),
            'is_active' => true,
        ]);

        return ResponseContract::created("Endpoint '{$ep->endpoint_path}' berhasil ditambahkan.", $ep);
    }

    public function update(): array
    {
        $ep = MonitoringTrafficEndpoint::find((int) $this->getPayloadValue('id'));
        if (! $ep) {
            return ResponseContract::not_found('Endpoint trafik tidak ditemukan.');
        }

        $ep->update([
            'domain_id' => (int) $this->getPayloadValue('domain_id', $ep->domain_id),
            'method' => strtoupper(trim((string) $this->getPayloadValue('method', $ep->method))),
            'endpoint_path' => trim((string) $this->getPayloadValue('endpoint_path', $ep->endpoint_path)),
            'requests_24h' => (int) $this->getPayloadValue('requests_24h', $ep->requests_24h),
            'avg_latency_ms' => (int) $this->getPayloadValue('avg_latency_ms', $ep->avg_latency_ms),
            'status_2xx_pct' => (float) $this->getPayloadValue('status_2xx_pct', $ep->status_2xx_pct),
            'status_4xx_pct' => (float) $this->getPayloadValue('status_4xx_pct', $ep->status_4xx_pct),
            'status_5xx_pct' => (float) $this->getPayloadValue('status_5xx_pct', $ep->status_5xx_pct),
            'bandwidth_gb_24h' => (float) $this->getPayloadValue('bandwidth_gb_24h', $ep->bandwidth_gb_24h),
        ]);

        return ResponseContract::success_ok("Endpoint '{$ep->endpoint_path}' berhasil diperbarui.", $ep);
    }

    public function destroy(): array
    {
        $ep = MonitoringTrafficEndpoint::find((int) $this->getPayloadValue('id'));
        if (! $ep) {
            return ResponseContract::not_found('Endpoint trafik tidak ditemukan.');
        }

        $ep->delete();

        return ResponseContract::success_ok("Endpoint '{$ep->endpoint_path}' berhasil dihapus.");
    }

    public function restore(): array
    {
        $ep = MonitoringTrafficEndpoint::onlyTrashed()->find((int) $this->getPayloadValue('id'));
        if (! $ep) {
            return ResponseContract::not_found('Data endpoint terhapus tidak ditemukan.');
        }

        $ep->restore();

        return ResponseContract::success_ok("Endpoint '{$ep->endpoint_path}' berhasil dipulihkan.", $ep);
    }
}
