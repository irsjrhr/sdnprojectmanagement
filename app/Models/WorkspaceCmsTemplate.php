<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceCmsTemplate extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_cms_templates';

    protected $fillable = [
        'template_code',
        'title',
        'description',
        'content_body',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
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

    public function documentTypeLinks(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentTypeHasTemplate::class, 'cms_template_id');
    }

    public function documentTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            WorkspaceDocumentType::class,
            'workspace_documenttype_has_template',
            'cms_template_id',
            'document_type_id'
        )->withPivot(['is_default', 'sort_order'])->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentComment::class, 'target_id')
            ->where('target_type', WorkspaceDocumentComment::TARGET_TEMPLATE);
    }
}
