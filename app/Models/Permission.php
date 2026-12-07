<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'permissions';

    protected $fillable = [
        'name',
        'guard_name',
        'module_id',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(PermissionModule::class, 'module_id');
    }
}
