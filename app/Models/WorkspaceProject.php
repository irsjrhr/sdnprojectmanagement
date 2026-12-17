<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceProject extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_projects';

    protected $fillable = [
        'code',
        'title',
        'domain',
        'description',
        'overview_body',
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
        return $this->hasMany(WorkspaceProjectModelHasRole::class, 'project_id')
            ->where('model_type', User::class);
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

    /**
     * Mengembalikan konten HTML Overview proyek (CMS), atau fallback aman dari deskripsi singkat.
     */
    public function resolveOverviewBody(): string
    {
        $body = trim((string) ($this->overview_body ?? ''));
        if ($body !== '') {
            return $body;
        }

        $desc = trim((string) ($this->description ?? ''));
        if ($desc !== '') {
            return '<p>' . nl2br(e($desc)) . '</p>';
        }

        return '';
    }
}
