<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Permission;
use App\Traits\Auditable;

class PermissionObserver
{
    public function created(Permission $permission): void
    {
        Auditable::recordModelAudit($permission, 'CREATE', null, $permission->getAttributes());
    }

    public function updated(Permission $permission): void
    {
        $changes = $permission->getChanges();
        $old = array_intersect_key($permission->getOriginal(), $changes);
        Auditable::recordModelAudit($permission, 'UPDATE', $old, $changes);
    }

    public function deleted(Permission $permission): void
    {
        Auditable::recordModelAudit($permission, 'DELETE', $permission->getOriginal(), null);
    }

    public function restored(Permission $permission): void
    {
        Auditable::recordModelAudit($permission, 'RESTORE', null, $permission->getAttributes());
    }

    public function forceDeleted(Permission $permission): void
    {
        Auditable::recordModelAudit($permission, 'FORCE_DELETE', $permission->getOriginal(), null);
    }
}
