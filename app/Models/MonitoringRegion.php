<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringRegion extends Model
{
    protected $fillable = [
        'province',
        'monitoring_enabled',
        'telegram_enabled',
    ];

    protected $casts = [
        'monitoring_enabled' => 'boolean',
        'telegram_enabled' => 'boolean',
    ];
}
