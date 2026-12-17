<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceBoardLink extends Model
{
    public $timestamps = false;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_boards';

    protected $fillable = [
        'board_id',
        'project_id',
        'task_id',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(WorkspaceBoard::class, 'board_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(WorkspaceTask::class, 'task_id');
    }
}
