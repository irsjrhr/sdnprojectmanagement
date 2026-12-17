<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceDocumentTypeHasTemplate extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_documenttype_has_template';

    protected $fillable = [
        'document_type_id',
        'cms_template_id',
        'is_default',
        'sort_order',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDocumentType::class, 'document_type_id');
    }

    public function cmsTemplate(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCmsTemplate::class, 'cms_template_id');
    }
}
