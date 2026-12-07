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
    public static function run(string $businessClass, string $method, array $payload = [], ?string $transactionId = null): array
    {
        $txId = PipelineContext::start($transactionId);
        $startedAt = microtime(true);

        Log::info('[PROCESSING_PIPELINE][SYNC] Memulai eksekusi', [
            'transaction_id' => $txId,
            'business_class' => $businessClass,
            'method' => $method,
        ]);

        try {
            if (! class_exists($businessClass)) {
                throw new InvalidArgumentException("Business class {$businessClass} tidak ditemukan.");
            }

            $worker = app($businessClass);

            if (! method_exists($worker, $method)) {
                throw new InvalidArgumentException("Method {$method} tidak ditemukan pada {$businessClass}.");
            }

            if ($worker instanceof BaseBusinessService) {
                $worker->DTO_payload = $payload;
            }

            $result = $worker->{$method}();
            $response = is_array($result) ? $result : ResponseContract::success_ok('Eksekusi selesai.', $result);
            $duration = microtime(true) - $startedAt;

            if ($worker instanceof BaseBusinessService) {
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

            if (isset($worker) && $worker instanceof BaseBusinessService) {
                $worker->recordServiceLog($method, 'SYNC', $response, $duration, errorTrace: $e->getTraceAsString());
            }

            return $response;
        } finally {
            PipelineContext::clear();
        }
    }
}
