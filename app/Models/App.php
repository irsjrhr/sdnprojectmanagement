<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class App extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'app';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'app_id');
    }
}
