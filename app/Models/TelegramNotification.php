<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramNotification extends Model
{
    protected $fillable = [
        'hotspot_id',
        'chat_id',
        'message',
        'status',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function hotspot()
    {
        return $this->belongsTo(Hotspot::class);
    }
}