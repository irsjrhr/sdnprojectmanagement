<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceSlaTier extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_sla_tiers';

    protected $fillable = [
        'code',
        'name',
        'color_hex',
        'badge_class',
        'default_target_hours',
        'default_at_risk_hours',
        'default_compliance_pct',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'default_target_hours' => 'integer',
        'default_at_risk_hours' => 'integer',
        'default_compliance_pct' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function policies(): HasMany
    {
        return $this->hasMany(WorkspaceSlaPolicy::class, 'sla_tier_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class, 'sla_tier_id');
    }
}
