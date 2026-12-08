<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceSlaPolicy extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_sla_policies';

    protected $fillable = [
        'project_id',
        'priority',
        'target_hours',
        'at_risk_threshold_hours',
        'target_compliance_pct',
    ];

    protected $casts = [
        'target_hours' => 'integer',
        'at_risk_threshold_hours' => 'integer',
        'target_compliance_pct' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }
}
