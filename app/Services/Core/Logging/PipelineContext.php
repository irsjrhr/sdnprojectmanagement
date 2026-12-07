<?php

declare(strict_types=1);

namespace App\Services\Core\Logging;

use Illuminate\Support\Str;

/**
 * Menyimpan transaction_id (UUID) aktif selama satu siklus eksekusi pipeline
 * agar log_services dan log_models saling terhubung.
 */
class PipelineContext
{
    private static ?string $transactionId = null;

    /**
     * Memulai konteks transaksi baru dengan UUID yang diberikan atau men-generate UUID baru.
     */
    public static function start(?string $transactionId = null): string
    {
        self::$transactionId = $transactionId ?: (string) Str::uuid();

        return self::$transactionId;
    }

    /**
     * Mengambil transaction_id aktif saat ini (otomatis membuat UUID baru jika belum diinisialisasi).
     */
    public static function getTransactionId(): string
    {
        if (self::$transactionId === null) {
            self::$transactionId = (string) Str::uuid();
        }

        return self::$transactionId;
    }

    /**
     * Membersihkan transaction_id setelah siklus eksekusi pipeline selesai.
     */
    public static function clear(): void
    {
        self::$transactionId = null;
    }
}
