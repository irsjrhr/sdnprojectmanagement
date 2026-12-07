<?php

declare(strict_types=1);

namespace App\Services\Core\Process;

use App\Jobs\RunPipelineServiceJob;
use App\Services\Core\Logging\PipelineContext;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\Log;

/**
 * Tier 2 (Async): Mengirim eksekusi Business Class ke queue background.
 */
class ProcessAsync
{
    /**
     * Menjadwalkan eksekusi Business Class ke background queue melalui RunPipelineServiceJob
     * dan langsung mengembalikan HTTP 202 beserta transaction_id pelacakan.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function run(string $businessClass, string $method, array $payload = []): array
    {
        $txId = PipelineContext::start();

        Log::info('[PROCESSING_PIPELINE][ASYNC] Dispatch ke queue', [
            'transaction_id' => $txId,
            'business_class' => $businessClass,
            'method' => $method,
        ]);

        // Job queue nantinya memanggil ProcessSync::run(), sehingga mekanisme inheritance & static::class log_services tetap berjalan sama
        RunPipelineServiceJob::dispatch($businessClass, $method, $payload, $txId);

        PipelineContext::clear();

        return ResponseContract::success_ok('Proses telah dijadwalkan di background queue.', [
            'transaction_id' => $txId,
            'async' => true,
        ], 202);
    }
}
