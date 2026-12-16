<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Hotspot extends Model
{
    use HasFactory;

    protected $fillable = [
        'latitude', 'longitude', 'detected_at', 'fetched_at',
        'satellite', 'instrument', 'confidence',
        'brightness', 'frp', 'fire_level', 'reliability', 'status',
        'provinsi', 'kabupaten', 'kecamatan',  'desa',
        'is_perhutani', 'kph', 'bkph', 'rph', 'petak',
        'area_category', 'area_name', 'area_source', 'area_source_data',
        'area_classification_status', 'area_checked_at',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
        'fetched_at' => 'datetime',
        'is_perhutani' => 'boolean',
        'area_source_data' => 'array',
        'area_checked_at' => 'datetime',
        'confidence' => 'float',
        'brightness' => 'float',
        'frp' => 'float',
        'fire_level' => 'integer',
        'reliability' => 'integer',
    ];

    public function scopeInRealtimeSnapshot(Builder $query): Builder
    {
        return $query->whereIn(
            $query->getModel()->getQualifiedKeyName(),
            DB::table('hotspot_realtime_snapshots')->select('hotspot_id')
        );
    }

    /**
     * Cek apakah hotspot dengan kombinasi ini sudah ada.
     */
    public static function isDuplicate(float $lat, float $lng, string $detectedAt, string $satellite): bool
    {
        return self::where('latitude', $lat)
            ->where('longitude', $lng)
            ->where('detected_at', $detectedAt)
            ->pluck('satellite')
            ->contains(fn (?string $storedSatellites): bool => in_array(
                $satellite,
                self::satelliteNames($storedSatellites),
                true
            ));
    }

    /**
     * @return list<string>
     */
    public static function satelliteNames(?string $satellites): array
    {
        return array_values(array_unique(array_filter(
            array_map('trim', explode('|', (string) $satellites)),
            static fn (string $satellite): bool => $satellite !== ''
        )));
    }

    public function satelliteLabel(): string
    {
        $satelliteMap = [
            'AQUA' => 'Aqua',
            'TERRA' => 'Terra',
            'N' => 'Suomi NPP',
            'NPP' => 'Suomi NPP',
            'SNPP' => 'Suomi NPP',
            'N20' => 'NOAA-20',
            'NOAA20' => 'NOAA-20',
            'NOAA-20' => 'NOAA-20',
            'N21' => 'NOAA-21',
            'NOAA21' => 'NOAA-21',
            'NOAA-21' => 'NOAA-21',
            'MODIS_NRT' => 'MODIS',
            'VIIRS_SNPP_NRT' => 'VIIRS Suomi NPP',
            'VIIRS_NOAA20_NRT' => 'VIIRS NOAA-20',
            'VIIRS_NOAA21_NRT' => 'VIIRS NOAA-21',
            'HIMAWARI-9' => 'Himawari-9',
        ];

        return collect(self::satelliteNames($this->satellite))
            ->map(fn (string $satellite): string => $satelliteMap[strtoupper($satellite)] ?? $satellite)
            ->implode(', ') ?: '-';
    }

    public function areaLabel(): string
    {
        return $this->is_perhutani ? 'Kawasan Perhutani' : 'Kawasan Non-Perhutani';
    }

    /**
     * Tentukan status FIRMS berdasarkan confidence dan FRP.
     */
    public static function classifyStatus(?float $confidence, ?float $frp): string
    {
        return self::classifyFirmsStatus($confidence, $frp);
    }

    public static function classifyFirmsStatus(?float $confidence, ?float $frp): string
    {
        $highFrpThreshold = (float) config('services.firms.high_frp_threshold_mw', 10);

        if (($confidence ?? 0) >= 80 && ($frp ?? 0) >= $highFrpThreshold) {
            return 'potensi_tinggi';
        }
        if (($confidence ?? 0) >= 60) {
            return 'indikasi_kebakaran';
        }

        return 'terdeteksi';
    }

    public static function classifyHimawariStatus(int $fireLevel, int $reliability, ?float $frp): string
    {
        $highFrpThreshold = (float) config('services.himawari.high_frp_threshold_mw', 10);

        return match (true) {
            $reliability >= 5 && $fireLevel === 3 && ($frp ?? 0) >= $highFrpThreshold => 'potensi_tinggi',
            $reliability >= 3 && $fireLevel >= 2 => 'indikasi_kebakaran',
            default => 'terdeteksi',
        };
    }
}
