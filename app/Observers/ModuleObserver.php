<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Module;
use App\Traits\Auditable;

class ModuleObserver
{
    public function created(Module $module): void
    {
        Auditable::recordModelAudit($module, 'CREATE', null, $module->getAttributes());
    }

    public function updated(Module $module): void
    {
        $changes = $module->getChanges();
        $old = array_intersect_key($module->getOriginal(), $changes);
        Auditable::recordModelAudit($module, 'UPDATE', $old, $changes);
    }

    public function deleted(Module $module): void
    {
        Auditable::recordModelAudit($module, 'DELETE', $module->getOriginal(), null);
    }

    public function restored(Module $module): void
    {
        Auditable::recordModelAudit($module, 'RESTORE', null, $module->getAttributes());
    }

    public function forceDeleted(Module $module): void
    {
        Auditable::recordModelAudit($module, 'FORCE_DELETE', $module->getOriginal(), null);
    }
}
