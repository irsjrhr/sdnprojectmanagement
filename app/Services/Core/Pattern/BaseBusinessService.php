<?php

declare(strict_types=1);

namespace App\Services\Core\Pattern;

use App\Models\LogService;
use App\Services\Core\Logging\PipelineContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Base class untuk seluruh Business Class (Tier 3) pada 3-Tier Services Pipeline.
 * Menangani akses DTO_payload dan pencatatan eksekusi ke tabel log_services.
 */
abstract class BaseBusinessService
{
    /**
     * Payload DTO yang diinjeksikan oleh ProcessSync / ProcessAsync.
     *
     * @var array<string, mixed>
     */
    public array $DTO_payload = [];

    /**
     * Mengambil seluruh payload DTO.
     *
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return $this->DTO_payload;
    }

    /**
     * Mengambil satu nilai dari payload DTO berdasarkan key.
     */
    protected function getPayloadValue(string $key, mixed $default = null): mixed
    {
        return $this->DTO_payload[$key] ?? $default;
    }

    /**
     * Mencatat hasil eksekusi method Business Class ke tabel log_services.
     * Kegagalan penulisan log tidak akan mematahkan alur bisnis utama.
     */
    public function recordServiceLog(
        string $method,
        string $executionType,
        array $response,
        float $durationSeconds,
        ?string $dtoClass = null,
        ?string $queueJobId = null,
        ?string $errorTrace = null
    ): void {
        try {
            $request = app()->bound('request') ? request() : null;
            $user = Auth::user();

            $sanitizedPayload = $this->sanitizeSensitiveKeys($this->DTO_payload);

            LogService::create([
                'transaction_id' => PipelineContext::getTransactionId(),
                'status' => ($response['success'] ?? false) ? 'SUCCESS' : 'FAILED',
                'http_status' => $response['http_status'] ?? (($response['success'] ?? false) ? 200 : 500),
                'execution_time_seconds' => round($durationSeconds, 4),
                'execution_type_algorithme' => $executionType,
                'pipeline_stage' => 'BUSINESS_PIPELINE',
                'service_name' => static::class,
                'method_active' => $method,
                'dto_class' => $dtoClass,
                'queue_job_id' => $queueJobId,
                'endpoint_url' => $request?->fullUrl(),
                'http_method' => $request?->method(),
                'ip_address' => $request?->ip(),
                'user_login' => $user?->email ?? $user?->username ?? $this->getPayloadValue('id_user') ?? 'system',
                'user_login_payload' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => method_exists($user, 'getRoleNames') ? $user->getRoleNames()->toArray() : [],
                ] : null,
                'request_headers' => $request ? $this->sanitizeSensitiveKeys($request->headers->all()) : null,
                'request_payload' => $sanitizedPayload,
                'response_message' => $response['message'] ?? null,
                'response_payload' => $response,
                'error_code' => $response['error_code'] ?? null,
                'error_trace' => $errorTrace,
                'received_at' => now(),
                'responded_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menulis log ke log_services: '.$e->getMessage(), [
                'service' => static::class,
                'method' => $method,
            ]);
        }
    }

    /**
     * Menyamarkan nilai field sensitif sebelum disimpan ke log_services.
     */
    private function sanitizeSensitiveKeys(array $data): array
    {
        $sensitive = ['password', 'password_confirmation', 'current_password', 'token', 'authorization', 'cookie'];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $sensitive, true)) {
                $data[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitizeSensitiveKeys($value);
            }
        }

        return $data;
    }
}
