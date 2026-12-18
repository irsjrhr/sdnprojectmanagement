<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringDatabaseSource extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_database_sources';

    protected $fillable = [
        'domain_id',
        'database_type_id',
        'database_name',
        'label',
        'db_host',
        'db_port',
        'db_username',
        'db_password',
        'last_synced_at',
        'last_sync_status',
        'last_sync_message',
        'is_active',
    ];

    protected $hidden = [
        'db_password',
    ];

    protected $casts = [
        'domain_id' => 'integer',
        'database_type_id' => 'integer',
        'db_port' => 'integer',
        'db_password' => 'encrypted',
        'last_synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MonitoringDomain::class, 'domain_id');
    }

    public function databaseType(): BelongsTo
    {
        return $this->belongsTo(MonitoringDatabaseType::class, 'database_type_id');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(MonitoringDatabase::class, 'database_source_id');
    }
}
