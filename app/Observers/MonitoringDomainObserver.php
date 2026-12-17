<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\MonitoringDatabase;
use App\Models\MonitoringDomain;
use App\Models\MonitoringServer;
use App\Models\MonitoringTrafficEndpoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringDomainObserver extends BaseAuditObserver
{
    public function deleting(Model $model): void
    {
        parent::deleting($model);

        if ($model instanceof MonitoringDomain) {
            // Cascade soft-delete seluruh child aktif (server, database, traffic endpoint) agar tercatat di log_models
            MonitoringServer::where('domain_id', $model->id)->get()->each->delete();
            MonitoringDatabase::where('domain_id', $model->id)->get()->each->delete();
            MonitoringTrafficEndpoint::where('domain_id', $model->id)->get()->each->delete();
        }
    }

    /**
     * Validasi sebelum penghapusan domain (child ikut di-soft-delete secara cascade).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Tidak memblokir hapus domain; seluruh child di-cascade soft delete melalui deleting().
    }
}
