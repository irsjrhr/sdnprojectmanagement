<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogModel extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'log_models';

    protected $fillable = [
        'transaction_id',
        'model_type',
        'model_id',
        'table_name',
        'event',
        'old_values',
        'new_values',
        'user_id',
        'user_login',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'model_id' => 'integer',
        'user_id' => 'integer',
        'old_values' => 'array',
        'new_values' => 'array',
    ];
}
