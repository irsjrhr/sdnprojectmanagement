<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\BusinessClass;

use App\Models\MonitoringDomain;
use App\Models\MonitoringTrafficEndpoint;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Http;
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

    /**
     * Mengirim live HTTP test request ke endpoint target dan memperbarui metrik traffic.
     */
    public function test_request(): array
    {
        $ep = MonitoringTrafficEndpoint::with('domain')->find((int) $this->getPayloadValue('id'));
        if (! $ep || ! $ep->domain) {
            return ResponseContract::not_found('Endpoint trafik atau domain induk tidak ditemukan.');
        }

        $path = '/' . ltrim((string) $ep->endpoint_path, '/');
        $url = 'https://' . $ep->domain->fqdn . $path;
        $method = strtoupper((string) ($ep->method ?: 'GET'));

        $rawHeaders = trim((string) $this->getPayloadValue('headers_json', ''));
        $rawPayload = trim((string) $this->getPayloadValue('payload_json', ''));

        $headers = [];
        if ($rawHeaders !== '') {
            $decodedHeaders = json_decode($rawHeaders, true);
            if (! is_array($decodedHeaders)) {
                return ResponseContract::bad_request('Format JSON Headers tidak valid.');
            }
            $headers = $decodedHeaders;
        }

        $bodyPayload = null;
        if ($method !== 'GET' && $rawPayload !== '') {
            $decodedPayload = json_decode($rawPayload, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decodedPayload)) {
                return ResponseContract::bad_request('Format JSON Payload tidak valid.');
            }
            $bodyPayload = $decodedPayload;
        }

        $options = $bodyPayload !== null ? ['json' => $bodyPayload] : [];

        $start = microtime(true);
        $statusCode = null;
        $responseBody = null;
        $errorMsg = null;

        try {
            $response = Http::timeout(4)->withoutVerifying()->withHeaders($headers)->send($method, $url, $options);
            $statusCode = $response->status();
            $responseBody = $response->body();
        } catch (\Throwable $e) {
            // Fallback ke HTTP jika HTTPS gagal pada port 443
            try {
                $httpUrl = 'http://' . $ep->domain->fqdn . $path;
                $response = Http::timeout(4)->withHeaders($headers)->send($method, $httpUrl, $options);
                $statusCode = $response->status();
                $responseBody = $response->body();
                $url = $httpUrl;
            } catch (\Throwable $e2) {
                $errorMsg = $e2->getMessage();
            }
        }

        $elapsedMs = max(1, (int) round((microtime(true) - $start) * 1000));
        $newRequests = (int) $ep->requests_24h + 1;
        $hasLastCols = Schema::connection('db_sdnprojectmanagement')->hasColumns(
            'monitoring_traffic_endpoints',
            ['last_request_headers', 'last_request_payload', 'last_response_status', 'last_response_body', 'last_tested_at']
        );

        if ($statusCode !== null) {
            $is2xx = $statusCode >= 200 && $statusCode < 300;
            $is4xx = $statusCode >= 400 && $statusCode < 500;
            $is5xx = $statusCode >= 500;

            $updateData = [
                'requests_24h' => $newRequests,
                'avg_latency_ms' => $elapsedMs,
                'status_2xx_pct' => $is2xx ? min(100.0, round(((float) $ep->status_2xx_pct * 9 + 100) / 10, 2)) : round(((float) $ep->status_2xx_pct * 9) / 10, 2),
                'status_4xx_pct' => $is4xx ? min(100.0, round(((float) $ep->status_4xx_pct * 9 + 100) / 10, 2)) : round(((float) $ep->status_4xx_pct * 9) / 10, 2),
                'status_5xx_pct' => $is5xx ? min(100.0, round(((float) $ep->status_5xx_pct * 9 + 100) / 10, 2)) : round(((float) $ep->status_5xx_pct * 9) / 10, 2),
            ];
            if ($hasLastCols) {
                $updateData['last_request_headers'] = $headers;
                $updateData['last_request_payload'] = $bodyPayload ?? [];
                $updateData['last_response_status'] = $statusCode;
                $updateData['last_response_body'] = $responseBody !== null ? mb_substr((string) $responseBody, 0, 16000) : null;
                $updateData['last_tested_at'] = now()->format('Y-m-d H:i:s');
            }
            $ep->update($updateData);

            $resultData = [
                'http_status' => $statusCode,
                'latency_ms' => $elapsedMs,
                'target_url' => $url,
                'response_body' => $responseBody,
                'saved_history' => $hasLastCols,
            ];

            $ddlNote = $hasLastCols ? '' : ' (Riwayat belum tersimpan: jalankan ALTER TABLE last_* di DDL 07_monitoring)';

            if ($is2xx) {
                return ResponseContract::success_ok("Test {$method} {$url} berhasil: HTTP {$statusCode} ({$elapsedMs} ms).{$ddlNote}", $resultData);
            }

            return ResponseContract::bad_request(
                "Test {$method} {$url} mengembalikan HTTP {$statusCode} ({$elapsedMs} ms). Metrik tetap diperbarui.{$ddlNote}",
                'ENDPOINT_HTTP_ERROR'
            );
        }

        $failMsg = "Gagal terhubung ke jaringan {$method} {$url}: {$errorMsg}. Metrik tetap diperbarui.";
        $failUpdate = [
            'requests_24h' => $newRequests,
            'avg_latency_ms' => $elapsedMs,
            'status_5xx_pct' => min(100.0, round(((float) $ep->status_5xx_pct * 9 + 100) / 10, 2)),
        ];
        if ($hasLastCols) {
            $failUpdate['last_request_headers'] = $headers;
            $failUpdate['last_request_payload'] = $bodyPayload ?? [];
            $failUpdate['last_response_status'] = 0;
            $failUpdate['last_response_body'] = $failMsg;
            $failUpdate['last_tested_at'] = now()->format('Y-m-d H:i:s');
        } else {
            $failMsg .= ' (Riwayat belum tersimpan: jalankan ALTER TABLE last_* di DDL 07_monitoring)';
        }
        $ep->update($failUpdate);

        return ResponseContract::bad_request($failMsg, 'NETWORK_UNREACHABLE');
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
