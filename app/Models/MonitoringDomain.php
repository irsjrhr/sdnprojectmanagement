<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringDomain extends Model
{

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'monitoring_domains';

    protected $fillable = [
        'source_project_code',
        'source_project_title',
        'slug',
        'fqdn',
        'app_label',
        'environment',
        'gateway_type',
        'waf_enabled',
        'tls_version',
        'ssl_issuer',
        'ssl_expires_at',
        'ssl_status',
        'latency_ms',
        'requests_per_day',
        'node_status',
        'last_ping_at',
        'synced_at',
        'is_active',
    ];

    protected $casts = [
        'waf_enabled' => 'boolean',
        'ssl_expires_at' => 'date',
        'latency_ms' => 'integer',
        'requests_per_day' => 'integer',
        'last_ping_at' => 'datetime',
        'synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function servers(): HasMany
    {
        return $this->hasMany(MonitoringServer::class, 'domain_id');
    }

    public function databases(): HasMany
    {
        return $this->hasMany(MonitoringDatabase::class, 'domain_id');
    }

    public function trafficEndpoints(): HasMany
    {
        return $this->hasMany(MonitoringTrafficEndpoint::class, 'domain_id');
    }
}
