<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceSlaPolicy extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_sla_tier';

    protected $fillable = [
        'project_id',
        'sla_tier_id',
        'priority',
        'target_hours',
        'at_risk_threshold_hours',
        'target_compliance_pct',
        'is_active',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'sla_tier_id' => 'integer',
        'target_hours' => 'integer',
        'at_risk_threshold_hours' => 'integer',
        'target_compliance_pct' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function slaTier(): BelongsTo
    {
        return $this->belongsTo(WorkspaceSlaTier::class, 'sla_tier_id');
    }
}
