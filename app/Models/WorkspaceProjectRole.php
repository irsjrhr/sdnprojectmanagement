<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceProjectRole extends Model
{
    use SoftDeletes;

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
            'workspace_project_role_has_permissions',
            'project_role_id',
            'project_permission_id'
        );
    }
}
