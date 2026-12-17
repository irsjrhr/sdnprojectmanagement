<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkspaceSlaTier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class WorkspaceTaskObserver extends BaseAuditObserver
{
    public function creating(Model $model): void
    {
        parent::creating($model);
        $this->syncSlaTier($model);
    }

    public function updating(Model $model): void
    {
        parent::updating($model);
        $this->syncSlaTier($model);
    }

    /**
     * Menjaga sinkronisasi antara sla_tier_id (normalized FK) dan priority (display string).
     */
    private function syncSlaTier(Model $model): void
    {
        if (! Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_sla_tiers')) {
            return;
        }

        $tierId = $model->getAttribute('sla_tier_id');
        $priority = trim((string) ($model->getAttribute('priority') ?? ''));

        if ($tierId && $model->isDirty('sla_tier_id')) {
            $tier = WorkspaceSlaTier::find((int) $tierId);
            if ($tier) {
                $model->setAttribute('priority', $tier->name);
            }

            return;
        }

        if ($priority !== '' && (! $tierId || $model->isDirty('priority'))) {
            $tier = WorkspaceSlaTier::whereRaw('LOWER(LTRIM(RTRIM(name))) = ?', [strtolower($priority)])->first();
            if ($tier) {
                $model->setAttribute('sla_tier_id', $tier->id);
                $model->setAttribute('priority', $tier->name);
            }
        }
    }
}
