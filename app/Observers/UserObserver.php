<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use App\Traits\Auditable;

class UserObserver
{
    public function created(User $user): void
    {
        Auditable::recordModelAudit($user, 'CREATE', null, $user->getAttributes());
    }

    public function updated(User $user): void
    {
        $changes = $user->getChanges();
        $old = array_intersect_key($user->getOriginal(), $changes);
        Auditable::recordModelAudit($user, 'UPDATE', $old, $changes);
    }

    public function deleted(User $user): void
    {
        Auditable::recordModelAudit($user, 'DELETE', $user->getOriginal(), null);
    }

    public function restored(User $user): void
    {
        Auditable::recordModelAudit($user, 'RESTORE', null, $user->getAttributes());
    }

    public function forceDeleted(User $user): void
    {
        Auditable::recordModelAudit($user, 'FORCE_DELETE', $user->getOriginal(), null);
    }
}
