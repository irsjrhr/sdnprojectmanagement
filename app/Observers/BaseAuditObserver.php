<?php

declare(strict_types=1);

namespace App\Observers;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Base Observer terstandar untuk pencatatan CRUD otomatis ke log_models
 * dan penyediaan lifecycle hook standar pada seluruh Observer aplikasi.
 */
abstract class BaseAuditObserver
{
    public function creating(Model $model): void
    {
        //
    }

    public function created(Model $model): void
    {
        Auditable::recordModelAudit($model, 'CREATE', null, $model->getAttributes());
    }

    public function updating(Model $model): void
    {
        //
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $old = array_intersect_key($model->getOriginal(), $changes);
        Auditable::recordModelAudit($model, 'UPDATE', $old, $changes);
    }

    public function deleting(Model $model): void
    {
        $this->validateDeleteSoft($model);
    }

    public function deleted(Model $model): void
    {
        Auditable::recordModelAudit($model, 'DELETE', $model->getOriginal(), null);
    }

    public function restoring(Model $model): void
    {
        //
    }

    public function restored(Model $model): void
    {
        Auditable::recordModelAudit($model, 'RESTORE', null, $model->getAttributes());
    }

    public function forceDeleting(Model $model): void
    {
        //
    }

    public function forceDeleted(Model $model): void
    {
        Auditable::recordModelAudit($model, 'FORCE_DELETE', $model->getOriginal(), null);
    }

    /**
     * Hook validasi relasi sebelum penghapusan data (Soft Delete / Delete).
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Override pada child observer bila diperlukan validasi relasi.
    }
}
