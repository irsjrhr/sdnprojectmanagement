<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceSlaPolicy;
use App\Models\WorkspaceTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceSlaTierObserver extends BaseAuditObserver
{
    /**
     * Memastikan Master SLA Tier tidak dapat dihapus apabila masih digunakan
     * oleh SLA Policy proyek aktif atau Task aktif.
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        $tierId = $model->getKey();
        $tierName = (string) $model->getAttribute('name');

        $policyCount = WorkspaceSlaPolicy::where('sla_tier_id', $tierId)->count();
        if ($policyCount > 0) {
            throw ValidationException::withMessages([
                'sla_tier' => "Master SLA Tier '{$tierName}' tidak dapat dihapus karena masih digunakan oleh {$policyCount} SLA Policy proyek aktif.",
            ]);
        }

        $taskCount = WorkspaceTask::where('sla_tier_id', $tierId)->count();
        if ($taskCount > 0) {
            throw ValidationException::withMessages([
                'sla_tier' => "Master SLA Tier '{$tierName}' tidak dapat dihapus karena masih digunakan oleh {$taskCount} task aktif.",
            ]);
        }
    }
}
