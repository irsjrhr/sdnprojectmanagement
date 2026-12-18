<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringDatabase extends Model
{

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_databases';

    protected $fillable = [
        'domain_id',
        'database_source_id',
        'database_name',
        'schema_name',
        'table_name',
        'engine',
        'row_count',
        'data_size_mb',
        'index_size_mb',
        'total_space_mb',
        'used_space_mb',
        'unused_space_mb',
        'iops',
        'status',
        'is_active',
    ];

    protected $casts = [
        'domain_id' => 'integer',
        'database_source_id' => 'integer',
        'row_count' => 'integer',
        'data_size_mb' => 'decimal:2',
        'index_size_mb' => 'decimal:2',
        'total_space_mb' => 'decimal:2',
        'used_space_mb' => 'decimal:2',
        'unused_space_mb' => 'decimal:2',
        'iops' => 'integer',
        'is_active' => 'boolean',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MonitoringDomain::class, 'domain_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MonitoringDatabaseSource::class, 'database_source_id');
    }
}
