<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogLogin extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'log_logins';

    protected $fillable = [
        'user_id',
        'login_identifier',
        'auth_provider',
        'event',
        'status',
        'ip_address',
        'user_agent',
        'message',
        'logged_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'logged_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
