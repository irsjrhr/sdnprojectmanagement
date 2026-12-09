<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceProjectPermission extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_project_permissions';

    protected $fillable = [
        'project_module_id',
        'slug',
        'name',
        'group_name',
        'description',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProjectModule::class, 'project_module_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            WorkspaceProjectRole::class,
            'workspace_project_role_has_permissions',
            'project_permission_id',
            'project_role_id'
        );
    }
}
