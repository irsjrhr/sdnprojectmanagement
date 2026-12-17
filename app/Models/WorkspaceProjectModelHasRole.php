<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceProjectModelHasRole extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_model_has_role';

    protected $fillable = [
        'project_role_id',
        'project_id',
        'model_type',
        'model_id',
        'availability_status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProjectRole::class, 'project_role_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'model_id');
    }

    public function getUserIdAttribute(): int
    {
        return (int) $this->model_id;
    }

    public function getProjectRoleAttribute(): string
    {
        return (string) ($this->role?->name ?? '');
    }
}
