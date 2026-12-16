<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FirmsFetchLog extends Model
{
    use HasFactory;

    protected $table = 'firms_fetch_logs';

    protected $fillable = [
        'source',
        'days',
        'status',
        'row_count',
        'error_message',
        'payload_hash',
        'fetched_at',
    ];

    protected $casts = [
        'fetched_at' => 'datetime',
        'days' => 'integer',
        'row_count' => 'integer',
    ];
}
