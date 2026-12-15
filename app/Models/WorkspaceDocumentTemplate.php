<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceDocumentTemplate extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_documents_template';

    protected $fillable = [
        'doc_type',
        'template_code',
        'title',
        'description',
        'content_body',
        'is_default',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentComment::class, 'target_id')
            ->where('target_type', WorkspaceDocumentComment::TARGET_TEMPLATE);
    }
}
