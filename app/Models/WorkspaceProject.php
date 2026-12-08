<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceProject extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_projects';

    protected $fillable = [
        'code',
        'title',
        'domain',
        'description',
        'category',
        'badge_class',
        'icon',
        'status',
        'progress',
        'priority',
        'lead_user_id',
        'start_date',
        'due_date',
    ];

    protected $casts = [
        'progress' => 'integer',
        'start_date' => 'date',
        'due_date' => 'date',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(WorkspaceProjectMember::class, 'project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class, 'project_id');
    }

    public function slaPolicies(): HasMany
    {
        return $this->hasMany(WorkspaceSlaPolicy::class, 'project_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(WorkspaceDocument::class, 'project_id');
    }
}
