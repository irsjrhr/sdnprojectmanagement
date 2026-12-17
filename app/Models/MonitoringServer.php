<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringServer extends Model
{

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_servers';

    protected $fillable = [
        'domain_id',
        'node_name',
        'host_ip',
        'region',
        'os_stack',
        'vcpu',
        'ram_gb',
        'storage_tb',
        'cpu_usage_pct',
        'ram_usage_pct',
        'status',
        'is_active',
    ];

    protected $casts = [
        'domain_id' => 'integer',
        'vcpu' => 'integer',
        'ram_gb' => 'integer',
        'storage_tb' => 'decimal:2',
        'cpu_usage_pct' => 'decimal:2',
        'ram_usage_pct' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MonitoringDomain::class, 'domain_id');
    }
}
