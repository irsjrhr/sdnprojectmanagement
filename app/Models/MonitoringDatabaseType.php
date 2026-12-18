<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringDatabaseType extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_database_types';

    protected $fillable = [
        'code',
        'name',
        'driver',
        'default_port',
        'db_host',
        'db_port',
        'db_username',
        'db_password',
        'connection_name',
        'sp_name',
        'exec_template',
        'is_active',
    ];

    protected $hidden = [
        'db_password',
    ];

    protected $casts = [
        'default_port' => 'integer',
        'db_port' => 'integer',
        'db_password' => 'encrypted',
        'is_active' => 'boolean',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(MonitoringDatabaseSource::class, 'database_type_id');
    }
}
