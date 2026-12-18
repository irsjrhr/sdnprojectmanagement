<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\MonitoringDatabaseSource;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringDatabaseSourceObserver extends BaseAuditObserver
{
    private function maskSensitive(array $attrs): array
    {
        if (array_key_exists('db_password', $attrs) && $attrs['db_password'] !== null && $attrs['db_password'] !== '') {
            $attrs['db_password'] = '***';
        }

        return $attrs;
    }

    public function created(Model $model): void
    {
        Auditable::recordModelAudit($model, 'CREATE', null, $this->maskSensitive($model->getAttributes()));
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
    public function creating(Model $model): void
    {
        parent::creating($model);

        $dbName = trim((string) ($model->database_name ?? ''));
        if ($dbName === '') {
            throw ValidationException::withMessages([
                'database_name' => 'Nama database wajib diisi.',
            ]);
        }

        $existsQuery = MonitoringDatabaseSource::where('database_name', $dbName);
        if (! empty($model->database_server_id)) {
            $existsQuery->where('database_server_id', (int) $model->database_server_id);
        }

        if ($existsQuery->exists()) {
            throw ValidationException::withMessages([
                'database_name' => "Database '{$dbName}' sudah terdaftar pada server ini.",
            ]);
        }

        $model->database_name = $dbName;
    }

    public function updating(Model $model): void
    {
        parent::updating($model);

        if ($model->isDirty('database_name') || $model->isDirty('database_server_id')) {
            $dbName = trim((string) ($model->database_name ?? ''));
            $existsQuery = MonitoringDatabaseSource::where('database_name', $dbName)
                ->where('id', '!=', $model->getKey());
            if (! empty($model->database_server_id)) {
                $existsQuery->where('database_server_id', (int) $model->database_server_id);
            }

            if ($existsQuery->exists()) {
                throw ValidationException::withMessages([
                    'database_name' => "Database '{$dbName}' sudah terdaftar pada server ini.",
                ]);
            }

            $model->database_name = $dbName;
        }
    }

    /**
     * Validasi sebelum penghapusan sumber database.
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Sumber database dapat dihapus kapan saja; statistik tabel terkait ikut terhapus.
    }
}
