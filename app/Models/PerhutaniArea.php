<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerhutaniArea extends Model
{
    use HasFactory;

    protected $table = 'perhutani_areas';

    protected $fillable = [
        'kph',
        'bkph',
        'rph',
        'petak',
        'geometry',
        'source_key',
        'attributes',
        'min_longitude',
        'min_latitude',
        'max_longitude',
        'max_latitude',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'min_longitude' => 'float',
            'min_latitude' => 'float',
            'max_longitude' => 'float',
            'max_latitude' => 'float',
        ];
    }
}
