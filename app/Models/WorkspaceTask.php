<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceTask extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_tasks';

    protected $fillable = [
        'project_id',
        'task_code',
        'title',
        'description',
        'status',
        'priority',
        'sla_tier_id',
        'assignee_id',
        'estimate_hours',
        'start_date',
        'due_date',
        'tags',
        'subtasks_json',
        'progress',
        'sort_order',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'sla_tier_id' => 'integer',
        'assignee_id' => 'integer',
        'estimate_hours' => 'decimal:2',
        'start_date' => 'date',
        'due_date' => 'date',
        'subtasks_json' => 'array',
        'progress' => 'integer',
        'sort_order' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function slaTier(): BelongsTo
    {
        return $this->belongsTo(WorkspaceSlaTier::class, 'sla_tier_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
