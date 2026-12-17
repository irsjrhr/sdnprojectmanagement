<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceProjectRole extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_roles';

    protected $fillable = [
        'code',
        'name',
        'description',
        'badge_class',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            WorkspaceProjectPermission::class,
            'workspace_project_role_has_permission',
            'project_role_id',
            'project_permission_id'
        );
    }

    public function modelRoles(): HasMany
    {
        return $this->hasMany(WorkspaceProjectModelHasRole::class, 'project_role_id');
    }
}
