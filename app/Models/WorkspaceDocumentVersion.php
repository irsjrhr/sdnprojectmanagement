<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceDocumentVersion extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_document_versions';

    protected $fillable = [
        'document_id',
        'version',
        'changelog',
        'snapshot_json',
        'released_by',
        'released_at',
    ];

    protected $casts = [
        'snapshot_json' => 'array',
        'released_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDocument::class, 'document_id');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
