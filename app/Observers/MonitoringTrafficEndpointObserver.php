<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringTrafficEndpointObserver extends BaseAuditObserver
{
    /**
     * Validasi sebelum penghapusan endpoint trafik (Soft Delete).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Hook standar ARXINO DMS; endpoint trafik dapat di-soft-delete kapan saja.
    }
}
