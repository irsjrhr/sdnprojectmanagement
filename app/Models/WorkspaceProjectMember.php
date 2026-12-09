<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceProjectMember extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_members';

    protected $fillable = [
        'project_id',
        'user_id',
        'project_role_id',
        'project_role',
        'availability_status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProjectRole::class, 'project_role_id');
    }
}
