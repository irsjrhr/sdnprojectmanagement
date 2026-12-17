<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceDocumentType extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_document_type';

    protected $fillable = [
        'slug',
        'name',
        'short_code',
        'description',
        'icon',
        'badge_class',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(WorkspaceDocument::class, 'document_type_id');
    }

    public function templateLinks(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentTypeHasTemplate::class, 'document_type_id');
    }

    public function cmsTemplates(): BelongsToMany
    {
        return $this->belongsToMany(
            WorkspaceCmsTemplate::class,
            'workspace_documenttype_has_template',
            'document_type_id',
            'cms_template_id'
        )->withPivot(['is_default', 'sort_order'])->withTimestamps();
    }
}
