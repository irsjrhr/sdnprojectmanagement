<?php

declare(strict_types=1);

namespace App\Services\Core\Pattern;

use App\Services\Core\Process\ProcessAsync;
use App\Services\Core\Process\ProcessSync;
use Illuminate\Support\Facades\Log;

/**
 * Tier 1: Base Facade Pipeline untuk seluruh domain service.
 */
abstract class InterfaceFaceCade
{
    /**
     * Mengembalikan FQCN Business Class (Tier 3) yang akan dieksekusi oleh Facade ini.
     */
    abstract protected static function getBusinessClass(): string;

    /**
     * Pintu masuk utama eksekusi service (meneruskan array payload ke Tier 2 sync atau async).
     * Set $recordLog = false untuk operasi GET read-only agar tidak menulis ke log_services.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function execute(
        string $method,
        array $payload = [],
        bool $async = false,
        bool $recordLog = true
    ): array {
        $businessClass = static::getBusinessClass();

        if ($recordLog) {
            Log::info('[FACADE_PIPELINE] Memanggil business worker', [
                'facade' => static::class,
                'business_class' => $businessClass,
                'method' => $method,
                'async' => $async,
            ]);
        }

        if ($async) {
            return ProcessAsync::run($businessClass, $method, $payload);
        }

        return ProcessSync::run($businessClass, $method, $payload, recordLog: $recordLog);
    }
}
