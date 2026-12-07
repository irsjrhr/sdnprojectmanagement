<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionModule extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'permission_module';

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'module_id');
    }
}
