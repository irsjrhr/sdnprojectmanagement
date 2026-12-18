<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringTrafficEndpoint extends Model
{

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_traffic_endpoints';

    protected $fillable = [
        'domain_id',
        'method',
        'endpoint_path',
        'requests_24h',
        'avg_latency_ms',
        'status_2xx_pct',
        'status_4xx_pct',
        'status_5xx_pct',
        'bandwidth_gb_24h',
        'last_request_headers',
        'last_request_payload',
        'last_response_status',
        'last_response_body',
        'last_tested_at',
        'is_active',
    ];

    protected $casts = [
        'domain_id' => 'integer',
        'requests_24h' => 'integer',
        'avg_latency_ms' => 'integer',
        'status_2xx_pct' => 'decimal:2',
        'status_4xx_pct' => 'decimal:2',
        'status_5xx_pct' => 'decimal:2',
        'bandwidth_gb_24h' => 'decimal:2',
        'last_request_headers' => 'array',
        'last_request_payload' => 'array',
        'last_response_status' => 'integer',
        'last_tested_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MonitoringDomain::class, 'domain_id');
    }
}
