<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringDatabaseSpTemplate extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_database_sp_templates';

    protected $fillable = [
        'database_server_id',
        'database_source_id',
        'code',
        'name',
        'driver',
        'sp_database',
        'sp_name',
        'sp_params',
        'exec_template',
        'description',
        'is_active',
    ];

    protected $casts = [
        'database_server_id' => 'integer',
        'database_source_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(MonitoringDatabaseServer::class, 'database_server_id');
    }

    public function databaseSource(): BelongsTo
    {
        return $this->belongsTo(MonitoringDatabaseSource::class, 'database_source_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(MonitoringDatabaseSource::class, 'sp_template_id');
    }
}
