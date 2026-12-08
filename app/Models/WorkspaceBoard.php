<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceBoard extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_boards';

    protected $fillable = [
        'code',
        'name',
        'description',
        'bg_pattern',
        'sticky_notes_json',
        'drawings_json',
        'created_by',
    ];

    protected $casts = [
        'sticky_notes_json' => 'array',
        'drawings_json' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function links(): HasMany
    {
        return $this->hasMany(WorkspaceBoardLink::class, 'board_id');
    }
}
