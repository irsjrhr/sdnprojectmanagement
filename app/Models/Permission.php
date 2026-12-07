<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $connection = 'db_sdnprojectmanagement';
    protected $table = 'permissions';
}
