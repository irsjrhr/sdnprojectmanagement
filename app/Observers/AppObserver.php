<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\App;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class AppObserver
{
    public function creating(App $app): void
    {
        //
    }

    public function created(App $app): void
    {
        Auditable::recordModelAudit($app, 'CREATE', null, $app->getAttributes());
    }

    public function updating(App $app): void
    {
        //
    }

    public function updated(App $app): void
    {
        $changes = $app->getChanges();
        $old = array_intersect_key($app->getOriginal(), $changes);
        Auditable::recordModelAudit($app, 'UPDATE', $old, $changes);
    }

    public function deleting(App $app): void
    {
        $this->validateDeleteSoft($app);
    }

    public function deleted(App $app): void
    {
        Auditable::recordModelAudit($app, 'DELETE', $app->getOriginal(), null);
    }

    public function restoring(App $app): void
    {
        //
    }

    public function restored(App $app): void
    {
        Auditable::recordModelAudit($app, 'RESTORE', null, $app->getAttributes());
    }

    public function forceDeleting(App $app): void
    {
        //
    }

    public function forceDeleted(App $app): void
    {
        Auditable::recordModelAudit($app, 'FORCE_DELETE', $app->getOriginal(), null);
    }

    /**
     * Memvalidasi bahwa data app tidak lagi digunakan oleh module aktif sebelum dihapus.
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(App $app): void
    {
        if ($app->modules()->exists()) {
            throw ValidationException::withMessages([
                'app' => ["App '{$app->name}' tidak dapat dihapus karena masih digunakan oleh module aktif."],
            ]);
        }
    }
}
