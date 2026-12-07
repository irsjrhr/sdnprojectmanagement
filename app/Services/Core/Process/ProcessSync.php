<?php

declare(strict_types=1);

namespace App\Services\Core\Process;

use App\Services\Core\Logging\PipelineContext;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Tier 2 (Sync): Menjalankan Business Class secara real-time melalui IoC container.
 */
class ProcessSync
{
    /**
     * Me-resolve worker Business Class via IoC, menyuntikkan array payload, mengeksekusi method 0-parameter,
     * dan memastikan hasil eksekusi tercatat ke log_services (bila $recordLog = true) serta laravel.log.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function run(
        string $businessClass,
        string $method,
        array $payload = [],
        ?string $transactionId = null,
        bool $recordLog = true
    ): array {
        $txId = PipelineContext::start($transactionId);
        $startedAt = microtime(true);

        if ($recordLog) {
            Log::info('[PROCESSING_PIPELINE][SYNC] Memulai eksekusi', [
                'transaction_id' => $txId,
                'business_class' => $businessClass,
                'method' => $method,
            ]);
        }

        try {
            if (! class_exists($businessClass)) {
                throw new InvalidArgumentException("Business class {$businessClass} tidak ditemukan.");
            }

            // Resolve instance child Business Class via IoC container (mewarisi BaseBusinessService)
            $worker = app($businessClass);

            if (! method_exists($worker, $method)) {
                throw new InvalidArgumentException("Method {$method} tidak ditemukan pada {$businessClass}.");
            }

            if ($worker instanceof BaseBusinessService) {
                $worker->payloadData = $payload;
            }

            $result = $worker->{$method}();
            $response = is_array($result) ? $result : ResponseContract::success_ok('Eksekusi selesai.', $result);
            $duration = microtime(true) - $startedAt;

            // Karena $worker adalah object child class (extends BaseBusinessService),
            // pemanggilan recordServiceLog() membuat static::class di BaseBusinessService merujuk ke $businessClass
            if ($recordLog && $worker instanceof BaseBusinessService) {
                $worker->recordServiceLog($method, 'SYNC', $response, $duration);
            }

            return $response;
        } catch (Throwable $e) {
            $duration = microtime(true) - $startedAt;
            $response = ResponseContract::server_error($e->getMessage());

            Log::error('[PROCESSING_PIPELINE][SYNC] Eksekusi gagal', [
                'transaction_id' => $txId,
                'business_class' => $businessClass,
                'method' => $method,
                'error' => $e->getMessage(),
            ]);

            if ($recordLog && isset($worker) && $worker instanceof BaseBusinessService) {
                $worker->recordServiceLog($method, 'SYNC', $response, $duration, errorTrace: $e->getTraceAsString());
            }

            return $response;
        } finally {
            PipelineContext::clear();
        }
    }
}
