<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceDocumentComment extends Model
{
    public const TARGET_DOCUMENT = 'document';

    public const TARGET_TEMPLATE = 'template';

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_document_comments';

    protected $fillable = [
        'target_type',
        'target_id',
        'parent_id',
        'user_id',
        'version_label',
        'body',
        'is_resolved',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'target_id' => 'integer',
        'parent_id' => 'integer',
        'user_id' => 'integer',
        'is_resolved' => 'boolean',
        'resolved_by' => 'integer',
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDocument::class, 'target_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDocumentTemplate::class, 'target_id');
    }
}
