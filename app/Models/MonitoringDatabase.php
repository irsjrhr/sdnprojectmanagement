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
        'schema_name',
        'table_name',
        'engine',
        'row_count',
        'data_size_mb',
        'index_size_mb',
        'iops',
        'status',
        'is_active',
    ];

    protected $casts = [
        'domain_id' => 'integer',
        'row_count' => 'integer',
        'data_size_mb' => 'decimal:2',
        'index_size_mb' => 'decimal:2',
        'iops' => 'integer',
        'is_active' => 'boolean',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MonitoringDomain::class, 'domain_id');
    }
}
