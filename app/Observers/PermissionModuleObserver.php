<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\PermissionModule;
use App\Traits\Auditable;

class PermissionModuleObserver
{
    public function created(PermissionModule $permissionModule): void
    {
        Auditable::recordModelAudit($permissionModule, 'CREATE', null, $permissionModule->getAttributes());
    }

    public function updated(PermissionModule $permissionModule): void
    {
        $changes = $permissionModule->getChanges();
        $old = array_intersect_key($permissionModule->getOriginal(), $changes);
        Auditable::recordModelAudit($permissionModule, 'UPDATE', $old, $changes);
    }

    public function deleted(PermissionModule $permissionModule): void
    {
        Auditable::recordModelAudit($permissionModule, 'DELETE', $permissionModule->getOriginal(), null);
    }

    public function restored(PermissionModule $permissionModule): void
    {
        Auditable::recordModelAudit($permissionModule, 'RESTORE', null, $permissionModule->getAttributes());
    }

    public function forceDeleted(PermissionModule $permissionModule): void
    {
        Auditable::recordModelAudit($permissionModule, 'FORCE_DELETE', $permissionModule->getOriginal(), null);
    }
}
