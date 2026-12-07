<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogService extends Model
{
    use SoftDeletes;

    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'log_services';

    protected $fillable = [
        'transaction_id',
        'status',
        'http_status',
        'execution_time_seconds',
        'execution_type_algorithme',
        'pipeline_stage',
        'service_name',
        'method_active',
        'payload',
        'queue_job_id',
        'endpoint_url',
        'http_method',
        'ip_address',
        'user_login',
        'user_login_payload',
        'request_headers',
        'request_payload',
        'response_message',
        'response_payload',
        'error_code',
        'error_trace',
        'received_at',
        'responded_at',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'execution_time_seconds' => 'decimal:4',
        'payload' => 'array',
        'user_login_payload' => 'array',
        'request_headers' => 'array',
        'request_payload' => 'array',
        'response_payload' => 'array',
        'received_at' => 'datetime',
        'responded_at' => 'datetime',
    ];
}
