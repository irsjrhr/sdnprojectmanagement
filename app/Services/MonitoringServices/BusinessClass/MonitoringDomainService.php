<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDomain;
use App\Models\MonitoringServer;
use App\Models\MonitoringTrafficEndpoint;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MonitoringDomainService extends BaseBusinessService
{
    /**
     * Mengambil daftar domain aktif untuk context selector.
     */
    public function get_filters(): array
    {
        $domains = Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')
            ? MonitoringDomain::where('is_active', true)->orderBy('fqdn')->get()
            : collect();

        return ResponseContract::success_ok('Filter domain monitoring dimuat.', [
            'domains' => $domains,
        ]);
    }

    /**
     * Mengambil daftar domain (withTrashed) beserta metrik SSL & status node.
     */
    public function get_data(): array
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('monitoring_domains')) {
            return ResponseContract::bad_request('Tabel monitoring_domains belum tersedia di database. Jalankan SQL DDL 07_monitoring terlebih dahulu.');
        }

        $domainSlug = trim((string) $this->getPayloadValue('domain_slug', 'all'));
        $search = trim((string) $this->getPayloadValue('search', ''));

        $domains = MonitoringDomain::query()
            ->withCount(['servers', 'databases', 'trafficEndpoints'])
            ->when($domainSlug !== '' && $domainSlug !== 'all', fn ($q) => $q->where('slug', $domainSlug))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('fqdn', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('app_label', 'like', "%{$search}%")
                        ->orWhere('source_project_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('fqdn')
            ->get();

        $validSsl = $domains->where('ssl_status', 'valid')->count();
        $minDaysLeft = $domains->filter(fn (MonitoringDomain $d) => $d->ssl_expires_at !== null)
            ->map(fn (MonitoringDomain $d) => max(0, (int) now()->diffInDays($d->ssl_expires_at, false)))
            ->min() ?? 0;

        return ResponseContract::success_ok('Data domain monitoring dimuat.', [
            'domains' => $domains,
            'metrics' => [
                'totalDomains' => $domains->count(),
                'validSslCount' => $validSsl,
                'minSslDaysLeft' => $minDaysLeft,
                'onlineCount' => $domains->where('node_status', 'online')->count(),
            ],
        ]);
    }

    /**
     * Menambahkan domain monitoring baru.
     */
    public function store(): array
    {
        $fqdn = strtolower(trim((string) $this->getPayloadValue('fqdn', '')));
        $slug = Str::slug((string) ($this->getPayloadValue('slug') ?: $fqdn));

        if ($fqdn === '' || $slug === '') {
            return ResponseContract::bad_request('FQDN dan Slug domain wajib diisi.');
        }

        if (MonitoringDomain::where('slug', $slug)->orWhere('fqdn', $fqdn)->exists()) {
            return ResponseContract::bad_request("Domain '{$fqdn}' atau slug '{$slug}' sudah terdaftar.");
        }

        $expiresAt = $this->getPayloadValue('ssl_expires_at')
            ? Carbon::parse((string) $this->getPayloadValue('ssl_expires_at'))
            : now()->addDays(90);

        $domain = MonitoringDomain::create([
            'source_project_code' => trim((string) $this->getPayloadValue('source_project_code', '')) ?: null,
            'source_project_title' => trim((string) $this->getPayloadValue('source_project_title', '')) ?: null,
            'slug' => $slug,
            'fqdn' => $fqdn,
            'app_label' => trim((string) $this->getPayloadValue('app_label', '')),
            'environment' => trim((string) $this->getPayloadValue('environment', 'Production')),
            'gateway_type' => trim((string) $this->getPayloadValue('gateway_type', 'Nginx Ingress')),
            'waf_enabled' => (bool) $this->getPayloadValue('waf_enabled', true),
            'tls_version' => trim((string) $this->getPayloadValue('tls_version', 'TLS 1.3')),
            'ssl_issuer' => trim((string) $this->getPayloadValue('ssl_issuer', "Let's Encrypt R3")),
            'ssl_expires_at' => $expiresAt->toDateString(),
            'ssl_status' => $this->computeSslStatus($expiresAt),
            'latency_ms' => (int) $this->getPayloadValue('latency_ms', 25),
            'requests_per_day' => (int) $this->getPayloadValue('requests_per_day', 0),
            'node_status' => trim((string) $this->getPayloadValue('node_status', 'online')),
            'last_ping_at' => now(),
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
        ]);

        return ResponseContract::created("Domain '{$domain->fqdn}' berhasil ditambahkan.", $domain);
    }

    /**
     * Memperbarui konfigurasi domain monitoring.
     */
    public function update(): array
    {
        $domain = MonitoringDomain::find((int) $this->getPayloadValue('id'));
        if (! $domain) {
            return ResponseContract::not_found('Domain monitoring tidak ditemukan.');
        }

        $fqdn = strtolower(trim((string) $this->getPayloadValue('fqdn', $domain->fqdn)));
        $expiresAt = $this->getPayloadValue('ssl_expires_at')
            ? Carbon::parse((string) $this->getPayloadValue('ssl_expires_at'))
            : $domain->ssl_expires_at;

        $domain->update([
            'source_project_code' => trim((string) $this->getPayloadValue('source_project_code', (string) $domain->source_project_code)) ?: null,
            'fqdn' => $fqdn,
            'app_label' => trim((string) $this->getPayloadValue('app_label', (string) $domain->app_label)),
            'environment' => trim((string) $this->getPayloadValue('environment', $domain->environment)),
            'gateway_type' => trim((string) $this->getPayloadValue('gateway_type', (string) $domain->gateway_type)),
            'waf_enabled' => (bool) $this->getPayloadValue('waf_enabled', $domain->waf_enabled),
            'tls_version' => trim((string) $this->getPayloadValue('tls_version', $domain->tls_version)),
            'ssl_issuer' => trim((string) $this->getPayloadValue('ssl_issuer', (string) $domain->ssl_issuer)),
            'ssl_expires_at' => $expiresAt?->toDateString(),
            'ssl_status' => $expiresAt ? $this->computeSslStatus($expiresAt) : $domain->ssl_status,
            'node_status' => trim((string) $this->getPayloadValue('node_status', $domain->node_status)),
            'is_active' => (bool) $this->getPayloadValue('is_active', $domain->is_active),
        ]);

        return ResponseContract::success_ok("Domain '{$domain->fqdn}' berhasil diperbarui.", $domain);
    }

    /**
     * Mengambil ringkasan dampak / resiko penghapusan domain terhadap child resource aktif.
     */
    public function get_delete_impact(): array
    {
        $domainId = (int) $this->getPayloadValue('id');
        $domain = MonitoringDomain::find($domainId);

        if (! $domain) {
            return ResponseContract::not_found('Domain monitoring tidak ditemukan.');
        }

        return ResponseContract::success_ok('Analisis dampak hapus domain dimuat.', [
            'domain' => [
                'id' => $domain->id,
                'fqdn' => $domain->fqdn,
                'app_label' => $domain->app_label,
                'source_project_code' => $domain->source_project_code,
            ],
            'impact' => [
                'servers' => MonitoringServer::where('domain_id', $domainId)->count(),
                'databases' => MonitoringDatabase::where('domain_id', $domainId)->count(),
                'traffic_endpoints' => MonitoringTrafficEndpoint::where('domain_id', $domainId)->count(),
            ],
        ]);
    }

    /**
     * Menghapus domain monitoring (Soft Delete + Cascade ke child resource).
     */
    public function destroy(): array
    {
        $domain = MonitoringDomain::find((int) $this->getPayloadValue('id'));
        if (! $domain) {
            return ResponseContract::not_found('Domain monitoring tidak ditemukan.');
        }

        $domain->delete();

        return ResponseContract::success_ok("Domain '{$domain->fqdn}' berhasil dihapus.");
    }

    /**
     * Memulihkan domain monitoring yang terkena Soft Delete.
     */
    public function restore(): array
    {
        $domain = MonitoringDomain::onlyTrashed()->find((int) $this->getPayloadValue('id'));
        if (! $domain) {
            return ResponseContract::not_found('Data domain terhapus tidak ditemukan.');
        }

        $domain->restore();

        return ResponseContract::success_ok("Domain '{$domain->fqdn}' berhasil dipulihkan.", $domain);
    }

    /**
     * Menjalankan live ping check pada domain dan memperbarui latency + last_ping_at.
     */
    public function ping(): array
    {
        $domain = MonitoringDomain::find((int) $this->getPayloadValue('id'));
        if (! $domain) {
            return ResponseContract::not_found('Domain monitoring tidak ditemukan.');
        }

        $start = microtime(true);
        $reachable = false;
        $errno = 0;
        $errstr = '';

        $conn = @fsockopen($domain->fqdn, 443, $errno, $errstr, 1.5);
        if (! $conn) {
            $conn = @fsockopen($domain->fqdn, 80, $errno, $errstr, 1.5);
        }

        if ($conn) {
            fclose($conn);
            $reachable = true;
        }

        $elapsedMs = max(1, (int) round((microtime(true) - $start) * 1000));
        $now = now();

        $domain->update([
            'latency_ms' => $elapsedMs,
            'node_status' => $reachable ? 'online' : 'offline',
            'last_ping_at' => $now,
        ]);

        if ($reachable) {
            return ResponseContract::success_ok("Ping {$domain->fqdn} berhasil ({$elapsedMs} ms).", $domain);
        }

        $netErr = trim($errstr) !== '' ? "{$errstr} (code {$errno})" : 'Host tidak terjangkau / DNS timeout';

        return ResponseContract::bad_request(
            "Gagal terhubung ke jaringan {$domain->fqdn}: {$netErr}. Status diperbarui ke offline.",
            'NETWORK_UNREACHABLE'
        );
    }

    /**
     * Memindai ulang status SSL seluruh domain aktif berdasarkan tanggal kedaluwarsa.
     */
    public function scan_ssl(): array
    {
        $domains = MonitoringDomain::where('is_active', true)->get();
        $updated = 0;

        foreach ($domains as $domain) {
            if ($domain->ssl_expires_at) {
                $status = $this->computeSslStatus($domain->ssl_expires_at);
                $domain->update(['ssl_status' => $status]);
                $updated++;
            }
        }

        return ResponseContract::success_ok("Pemindaian SSL selesai untuk {$updated} domain aktif.");
    }

    private function computeSslStatus(Carbon $expiresAt): string
    {
        $days = (int) now()->diffInDays($expiresAt, false);
        if ($days < 0) {
            return 'expired';
        }
        if ($days <= 30) {
            return 'expiring';
        }

        return 'valid';
    }
}
