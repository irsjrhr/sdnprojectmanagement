<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDomain;
use App\Models\MonitoringServer;
use App\Models\MonitoringTrafficEndpoint;
use App\Models\WorkspaceProject;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MonitoringDashboardService extends BaseBusinessService
{
    /**
     * Mengambil daftar domain aktif untuk context selector Dashboard Monitoring.
     */
    public function get_filters(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')) {
            return ResponseContract::success_ok('Tabel monitoring_domains belum tersedia.', [
                'domains' => collect(),
            ]);
        }

        return ResponseContract::success_ok('Filter monitoring dimuat.', [
            'domains' => MonitoringDomain::where('is_active', true)
                ->orderBy('fqdn')
                ->get(),
        ]);
    }

    /**
     * Mengagregasi live KPI dan telemetry matrix dari 4 tabel Monitoring (terisolasi tanpa FK ke Workspace).
     */
    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')) {
            return ResponseContract::bad_request('Tabel monitoring_domains belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));

        $domains = MonitoringDomain::withCount(['servers', 'databases', 'trafficEndpoints'])
            ->when($domainSlug !== '' && $domainSlug !== 'all', fn ($q) => $q->where('slug', $domainSlug))
            ->where('is_active', true)
            ->orderBy('fqdn')
            ->get();

        $domainIds = $domains->pluck('id')->all();

        $serversCount = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_servers')
            ? MonitoringServer::whereIn('domain_id', $domainIds)->where('status', 'online')->count()
            : 0;
        $totalTraffic24h = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_traffic_endpoints')
            ? (int) MonitoringTrafficEndpoint::whereIn('domain_id', $domainIds)->sum('requests_24h')
            : (int) $domains->sum('requests_per_day');
        $dbTableCount = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_databases')
            ? MonitoringDatabase::whereIn('domain_id', $domainIds)->count()
            : 0;

        $validSslCount = $domains->where('ssl_status', 'valid')->count();
        $avgLatencyMs = $domains->count() > 0 ? (int) round((float) $domains->avg('latency_ms')) : 0;

        return ResponseContract::success_ok('Data Dashboard Monitoring dimuat.', [
            'domains' => $domains,
            'metrics' => [
                'activeDomains' => $domains->count(),
                'totalTraffic24h' => $totalTraffic24h > 0 ? $totalTraffic24h : (int) $domains->sum('requests_per_day'),
                'validSslCount' => $validSslCount,
                'onlineNodes' => $serversCount,
                'monitoredTables' => $dbTableCount,
                'avgLatencyMs' => $avgLatencyMs,
            ],
        ]);
    }

    /**
     * Dump / sinkronisasi snapshot domain dari workspace_projects ke monitoring_domains tanpa relasi FK.
     */
    public function sync_from_workspace(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')) {
            return ResponseContract::bad_request('Tabel monitoring_domains belum tersedia di database.');
        }

        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_projects')) {
            return ResponseContract::bad_request('Tabel sumber workspace_projects tidak ditemukan.');
        }

        $projects = WorkspaceProject::whereNotNull('domain')
            ->where('domain', '!=', '')
            ->get(['code', 'title', 'domain', 'category']);

        $created = 0;
        $updated = 0;
        $now = now();

        foreach ($projects as $proj) {
            $rawDomain = trim((string) $proj->domain);
            $fqdn = strtolower((string) preg_replace('#^https?://#i', '', $rawDomain));
            $fqdn = rtrim(explode('/', $fqdn)[0], '.');
            if ($fqdn === '') {
                continue;
            }

            $slug = Str::slug($fqdn);
            $existing = MonitoringDomain::where('fqdn', $fqdn)
                ->orWhere('slug', $slug)
                ->first();

            if ($existing) {
                $existing->update([
                    'source_project_code' => $proj->code,
                    'source_project_title' => $proj->title,
                    'app_label' => $existing->app_label ?: ($proj->category ?: $proj->title),
                    'synced_at' => $now,
                    'is_active' => true,
                ]);
                $updated++;
            } else {
                MonitoringDomain::create([
                    'source_project_code' => $proj->code,
                    'source_project_title' => $proj->title,
                    'slug' => $slug,
                    'fqdn' => $fqdn,
                    'app_label' => $proj->category ?: $proj->title,
                    'environment' => 'Production',
                    'gateway_type' => 'Nginx Ingress',
                    'waf_enabled' => true,
                    'tls_version' => 'TLS 1.3',
                    'ssl_issuer' => 'SDN Internal CA',
                    'ssl_expires_at' => $now->copy()->addDays(90)->toDateString(),
                    'ssl_status' => 'valid',
                    'latency_ms' => 24,
                    'requests_per_day' => 0,
                    'node_status' => 'online',
                    'last_ping_at' => $now,
                    'synced_at' => $now,
                    'is_active' => true,
                ]);
                $created++;
            }
        }

        return ResponseContract::success_ok(
            "Sinkronisasi selesai: {$created} domain baru ditambahkan, {$updated} domain diperbarui dari Workspace.",
            ['created' => $created, 'updated' => $updated]
        );
    }
}
