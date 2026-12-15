<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceProjectModule extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_module';

    protected $fillable = [
        'slug',
        'name',
        'icon',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function permissions(): HasMany
    {
        return $this->hasMany(WorkspaceProjectPermission::class, 'project_module_id')->orderBy('name');
    }
}
