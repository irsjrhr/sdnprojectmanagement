<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceSetting extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_settings';

    protected $fillable = [
        'setting_group',
        'setting_key',
        'setting_value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
