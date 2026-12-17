<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringServerObserver extends BaseAuditObserver
{
    /**
     * Validasi sebelum penghapusan node server (Soft Delete).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Hook standar ARXINO DMS; node server dapat di-soft-delete kapan saja.
    }
}
