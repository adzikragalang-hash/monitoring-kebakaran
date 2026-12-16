<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdministrativeArea extends Model
{
    use HasFactory;

    protected $table = 'administrative_areas';

    protected $fillable = [
        'provinsi',
        'kabupaten',
        'kecamatan',
        'desa',
        'geometry',
        'osm_id',
        'admin_level',
        'data_source',
        'source_version',
        'min_lng',
        'min_lat',
        'max_lng',
        'max_lat',
    ];
}
