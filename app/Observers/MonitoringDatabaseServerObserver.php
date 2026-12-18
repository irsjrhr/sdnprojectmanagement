<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\MonitoringDatabaseServer;
use App\Models\MonitoringDatabaseSource;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringDatabaseServerObserver extends BaseAuditObserver
{
    private function maskSensitive(array $attrs): array
    {
        if (array_key_exists('db_password', $attrs) && $attrs['db_password'] !== null && $attrs['db_password'] !== '') {
            $attrs['db_password'] = '***';
        }

        return $attrs;
    }

    public function creating(Model $model): void
    {
        parent::creating($model);

        $code = strtolower(trim((string) ($model->code ?? '')));
        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Kode server database wajib diisi.']);
        }

        if (MonitoringDatabaseServer::where('code', $code)->exists()) {
            throw ValidationException::withMessages(['code' => "Kode server '{$code}' sudah terdaftar."]);
        }

        $model->code = $code;
    }

    public function created(Model $model): void
    {
        Auditable::recordModelAudit($model, 'CREATE', null, $this->maskSensitive($model->getAttributes()));
    }

    public function updating(Model $model): void
    {
        parent::updating($model);

        if ($model->isDirty('code')) {
            $code = strtolower(trim((string) ($model->code ?? '')));
            $exists = MonitoringDatabaseServer::where('code', $code)
                ->where('id', '!=', $model->getKey())
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['code' => "Kode server '{$code}' sudah terdaftar."]);
            }

            $model->code = $code;
        }
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $old = array_intersect_key($model->getOriginal(), $changes);
        Auditable::recordModelAudit($model, 'UPDATE', $this->maskSensitive($old), $this->maskSensitive($changes));
    }

    public function deleted(Model $model): void
    {
        Auditable::recordModelAudit($model, 'DELETE', $this->maskSensitive($model->getOriginal()), null);
    }

    public function validateDeleteSoft(Model $model): void
    {
        $usedCount = MonitoringDatabaseSource::where('database_server_id', $model->getKey())->count();
        if ($usedCount > 0) {
            throw ValidationException::withMessages([
                'database_server_id' => "Server '{$model->name}' tidak dapat dihapus karena masih memiliki {$usedCount} database terdaftar.",
            ]);
        }
    }
}
