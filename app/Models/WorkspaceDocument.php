<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceDocument extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_documents';

    protected $fillable = [
        'project_id',
        'doc_type',
        'doc_code',
        'title',
        'latest_version',
        'status',
        'content_json',
        'author_id',
    ];

    protected $casts = [
        'content_json' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentVersion::class, 'document_id')->orderByDesc('id');
    }
}
