<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Role;
use App\Traits\Auditable;

class RoleObserver
{
    public function created(Role $role): void
    {
        Auditable::recordModelAudit($role, 'CREATE', null, $role->getAttributes());
    }

    public function updated(Role $role): void
    {
        $changes = $role->getChanges();
        $old = array_intersect_key($role->getOriginal(), $changes);
        Auditable::recordModelAudit($role, 'UPDATE', $old, $changes);
    }

    public function deleted(Role $role): void
    {
        Auditable::recordModelAudit($role, 'DELETE', $role->getOriginal(), null);
    }

    public function restored(Role $role): void
    {
        Auditable::recordModelAudit($role, 'RESTORE', null, $role->getAttributes());
    }

    public function forceDeleted(Role $role): void
    {
        Auditable::recordModelAudit($role, 'FORCE_DELETE', $role->getOriginal(), null);
    }
}
