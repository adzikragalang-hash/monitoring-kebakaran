<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

class ProvinceBoundaryService
{
    private static ?array $provincesCache = null;

    private GeoJsonGeometryService $geometry;

    public function __construct(?GeoJsonGeometryService $geometry = null)
    {
        $this->geometry = $geometry ?? new GeoJsonGeometryService();
    }

    /**
     * @return list<array{key: string, name: string, geometry: array, bounds: array{0: float, 1: float, 2: float, 3: float}}>
     */
    public function all(): array
    {
        if (self::$provincesCache !== null) {
            return self::$provincesCache;
        }

        $path = public_path('geojson/indonesia-provinces.geojson');
        if (! File::exists($path)) {
            throw new RuntimeException('Berkas batas provinsi Indonesia tidak ditemukan: '.$path);
        }

        try {
            $document = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Berkas batas provinsi Indonesia tidak dapat dibaca.', previous: $exception);
        }

        if (($document['type'] ?? null) !== 'FeatureCollection' || ! is_array($document['features'] ?? null)) {
            throw new RuntimeException('Format berkas batas provinsi Indonesia bukan GeoJSON FeatureCollection.');
        }

        $provinces = [];
        foreach ($document['features'] as $feature) {
            $name = trim((string) ($feature['properties']['PROVINSI'] ?? ''));
            $geometry = $feature['geometry'] ?? null;
            $bounds = is_array($geometry) ? $this->geometry->bounds($geometry) : null;
            $key = Str::slug($name, '_');

            if ($name === '' || $key === '' || ! is_array($geometry) || $bounds === null) {
                throw new RuntimeException('GeoJSON batas provinsi memuat fitur tanpa nama atau geometri valid.');
            }

            if (isset($provinces[$key])) {
                throw new RuntimeException('Nama provinsi tidak unik pada GeoJSON batas: '.$name);
            }

            $provinces[$key] = [
                'key' => $key,
                'name' => $name,
                'geometry' => $geometry,
                'bounds' => $bounds,
            ];
        }

        if ($provinces === []) {
            throw new RuntimeException('GeoJSON batas provinsi tidak memiliki fitur.');
        }

        self::$provincesCache = array_values($provinces);

        return self::$provincesCache;
    }

    public function provinceAt(float $lat, float $lng): ?string
    {
        foreach ($this->all() as $province) {
            [$minLng, $minLat, $maxLng, $maxLat] = $province['bounds'];
            if ($lng < $minLng || $lng > $maxLng || $lat < $minLat || $lat > $maxLat) {
                continue;
            }

            if ($this->geometry->containsPoint($lat, $lng, $province['geometry'])) {
                return $province['name'];
            }
        }

        return null;
    }

    /**
     * @param list<string> $provinceNames
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public function boundsFor(array $provinceNames): ?array
    {
        $names = array_fill_keys($provinceNames, true);
        $bounds = [INF, INF, -INF, -INF];
        $matched = false;

        foreach ($this->all() as $province) {
            if (! isset($names[$province['name']])) {
                continue;
            }

            $matched = true;
            $bounds[0] = min($bounds[0], $province['bounds'][0]);
            $bounds[1] = min($bounds[1], $province['bounds'][1]);
            $bounds[2] = max($bounds[2], $province['bounds'][2]);
            $bounds[3] = max($bounds[3], $province['bounds'][3]);
        }

        return $matched ? $bounds : null;
    }
}
