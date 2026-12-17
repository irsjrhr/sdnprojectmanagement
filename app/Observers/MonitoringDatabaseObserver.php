<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringDatabaseObserver extends BaseAuditObserver
{
    /**
     * Validasi sebelum penghapusan inventory tabel database (Soft Delete).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Hook standar ARXINO DMS; inventory database dapat di-soft-delete kapan saja.
    }
}
