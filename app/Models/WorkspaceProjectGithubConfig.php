<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceProjectGithubConfig extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_github_configs';

    protected $fillable = [
        'project_id',
        'repo_owner',
        'repo_name',
        'default_branch',
        'access_token_encrypted',
        'is_active',
        'last_synced_at',
        'updated_by',
    ];

    protected $hidden = [
        'access_token_encrypted',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'access_token_encrypted' => 'encrypted',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
        'updated_by' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function fullRepo(): string
    {
        return "{$this->repo_owner}/{$this->repo_name}";
    }
}
