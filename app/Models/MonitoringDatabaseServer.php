<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringDatabaseServer extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_database_servers';

    protected $fillable = [
        'code',
        'name',
        'driver',
        'db_host',
        'db_port',
        'db_username',
        'db_password',
        'connection_name',
        'is_active',
    ];

    protected $hidden = [
        'db_password',
    ];

    protected $casts = [
        'db_port' => 'integer',
        'db_password' => 'encrypted',
        'is_active' => 'boolean',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(MonitoringDatabaseSource::class, 'database_server_id');
    }
}
