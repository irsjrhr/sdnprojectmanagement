<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\LogModel;
use App\Services\Core\Logging\PipelineContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Trait / helper terpusat untuk mencatat setiap operasi CRUD Model ke tabel log_models.
 */
trait Auditable
{
    /**
     * Mencatat perubahan atribut Model ke tabel log_models.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function recordModelAudit(
        Model $model,
        string $event,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        // Hindari infinite recursion jika model log mencoba mencatat dirinya sendiri
        if ($model instanceof LogModel) {
            return;
        }

        try {
            $request = app()->bound('request') ? request() : null;
            $user = Auth::user();

            LogModel::create([
                'transaction_id' => PipelineContext::getTransactionId(),
                'model_type' => $model::class,
                'model_id' => is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                'table_name' => $model->getTable(),
                'event' => strtoupper($event),
                'old_values' => $oldValues ? self::maskSensitiveAttributes($oldValues) : null,
                'new_values' => $newValues ? self::maskSensitiveAttributes($newValues) : null,
                'user_id' => $user?->id,
                'user_login' => $user?->email ?? $user?->username ?? 'system',
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menulis audit ke log_models: '.$e->getMessage(), [
                'model' => $model::class,
                'event' => $event,
            ]);
        }
    }

    /**
     * Menyamarkan kolom sensitif sebelum disimpan ke log_models.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function maskSensitiveAttributes(array $attributes): array
    {
        $hidden = ['password', 'remember_token'];

        foreach ($hidden as $key) {
            if (array_key_exists($key, $attributes)) {
                $attributes[$key] = '***REDACTED***';
            }
        }

        return $attributes;
    }
}
