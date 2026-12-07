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
    abstract protected static function getBusinessClass(): string;

    /**
     * Pintu masuk utama eksekusi service (sync atau async).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function execute(string $method, array $payload = [], bool $async = false): array
    {
        $businessClass = static::getBusinessClass();

        Log::info('[FACADE_PIPELINE] Memanggil business worker', [
            'facade' => static::class,
            'business_class' => $businessClass,
            'method' => $method,
            'async' => $async,
        ]);

        if ($async) {
            return ProcessAsync::run($businessClass, $method, $payload);
        }

        return ProcessSync::run($businessClass, $method, $payload);
    }
}
