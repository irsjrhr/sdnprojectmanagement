<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\MonitoringDatabaseSource;
use App\Models\MonitoringDatabaseSpTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MonitoringDatabaseSpTemplateObserver extends BaseAuditObserver
{
    public function creating(Model $model): void
    {
        parent::creating($model);

        $code = strtolower(trim((string) ($model->code ?? '')));
        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Kode SP template wajib diisi.']);
        }

        if (MonitoringDatabaseSpTemplate::where('code', $code)->exists()) {
            throw ValidationException::withMessages(['code' => "Kode SP template '{$code}' sudah terdaftar."]);
        }

        $spName = trim((string) ($model->sp_name ?? ''));
        if (! preg_match('/^[a-zA-Z0-9_.]+$/', $spName)) {
            throw ValidationException::withMessages(['sp_name' => 'Nama Stored Procedure hanya boleh berisi huruf, angka, titik, dan underscore.']);
        }

        $spParams = trim((string) ($model->sp_params ?? ''));
        if ($spParams !== '' && ! preg_match('/^[@a-zA-Z0-9_,\s]+$/', $spParams)) {
            throw ValidationException::withMessages(['sp_params' => 'Format parameter SP tidak valid.']);
        }

        $model->code = $code;
        $model->sp_name = $spName;
        $model->sp_params = $spParams !== '' ? $spParams : null;
    }

    public function updating(Model $model): void
    {
        parent::updating($model);

        if ($model->isDirty('code')) {
            $code = strtolower(trim((string) ($model->code ?? '')));
            $exists = MonitoringDatabaseSpTemplate::where('code', $code)
                ->where('id', '!=', $model->getKey())
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['code' => "Kode SP template '{$code}' sudah terdaftar."]);
            }

            $model->code = $code;
        }

        if ($model->isDirty('sp_name')) {
            $spName = trim((string) ($model->sp_name ?? ''));
            if (! preg_match('/^[a-zA-Z0-9_.]+$/', $spName)) {
                throw ValidationException::withMessages(['sp_name' => 'Nama Stored Procedure hanya boleh berisi huruf, angka, titik, dan underscore.']);
            }
            $model->sp_name = $spName;
        }
    }

    public function validateDeleteSoft(Model $model): void
    {
        $usedCount = MonitoringDatabaseSource::where('sp_template_id', $model->getKey())->count();
        if ($usedCount > 0) {
            throw ValidationException::withMessages([
                'sp_template_id' => "SP Template '{$model->name}' tidak dapat dihapus karena masih digunakan oleh {$usedCount} database terdaftar.",
            ]);
        }
    }
}
