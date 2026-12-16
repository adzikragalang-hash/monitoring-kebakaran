<?php

namespace App\Services;

use App\Models\AdministrativeArea;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdministrativeAreaService
{
    protected static ?array $geoJsonFeaturesCache = null;

    protected ?array $landGeometries = null;

    private GeoJsonGeometryService $geometryService;

    private ProvinceBoundaryService $provinceBoundaries;

    public function __construct(
        ?GeoJsonGeometryService $geometryService = null,
        ?ProvinceBoundaryService $provinceBoundaries = null
    ) {
        $this->geometryService = $geometryService ?? new GeoJsonGeometryService();
        $this->provinceBoundaries = $provinceBoundaries ?? new ProvinceBoundaryService($this->geometryService);
    }

    public function isOnLand(float $lat, float $lng): bool
    {
        $geometries = $this->landGeometries ??= $this->loadLandGeometries();
        foreach ($geometries as $entry) {
            [$minLng, $minLat, $maxLng, $maxLat] = $entry['bounds'];
            if ($lng < $minLng || $lng > $maxLng || $lat < $minLat || $lat > $maxLat) {
                continue;
            }

            if ($this->geometryService->containsPoint($lat, $lng, $entry['geometry'])) {
                return true;
            }
        }

        return $this->provinceBoundaries->provinceAt($lat, $lng) !== null;
    }

    public function resolveProvince(float $lat, float $lng): ?string
    {
        return $this->provinceBoundaries->provinceAt($lat, $lng);
    }

    public function resolveRegion(float $lat, float $lng): array
    {
        $areaQuery = Schema::hasTable('administrative_areas')
            ? AdministrativeArea::query()
                ->select(['kabupaten', 'kecamatan', 'desa', 'geometry'])
                ->where(function ($query) use ($lat, $lng): void {
                    $query->where(function ($bounds) use ($lat, $lng): void {
                        $bounds->whereNotNull('min_lng')
                            ->whereNotNull('max_lng')
                            ->whereNotNull('min_lat')
                            ->whereNotNull('max_lat')
                            ->where('min_lng', '<=', $lng)
                            ->where('max_lng', '>=', $lng)
                            ->where('min_lat', '<=', $lat)
                            ->where('max_lat', '>=', $lat);
                    })->orWhereNull('min_lng');
                })
                ->orderByDesc('admin_level')
            : null;

        $areas = $areaQuery?->get() ?? collect();
        foreach ($areas as $area) {
            $geometry = json_decode((string) $area->geometry, true);
            if (!is_array($geometry)) {
                continue;
            }

            if ($this->geometryService->containsPoint($lat, $lng, $geometry)) {
                $region = [
                    'kabupaten' => $this->normalizeRegionValue($area->kabupaten),
                    'kecamatan' => $this->normalizeRegionValue($area->kecamatan),
                    'desa' => $this->normalizeRegionValue($area->desa ?? null),
                ];
                return $this->mergeRegion(
                    $region,
                    $this->shouldUseGeoJsonFallback()
                        ? $this->resolveRegionFromGeoJson($lat, $lng)
                        : ['kabupaten' => null, 'kecamatan' => null, 'desa' => null]
                );
            }
        }

        $region = ['kabupaten' => null, 'kecamatan' => null, 'desa' => null];
        if (!$this->shouldUseGeoJsonFallback()) {
            return $region;
        }

        return $this->mergeRegion(
            $region,
            $this->resolveRegionFromGeoJson($lat, $lng)
        );
    }

    public function mergeRegion(array $primary, array $fallback): array
    {
        $region = [];
        foreach (['kabupaten', 'kecamatan', 'desa'] as $field) {
            $region[$field] = $this->normalizeRegionValue($primary[$field] ?? null)
                ?? $this->normalizeRegionValue($fallback[$field] ?? null);
        }

        return $region;
    }

    protected function resolveRegionFromGeoJson(float $lat, float $lng): array
    {
        $features = self::$geoJsonFeaturesCache ?? $this->loadGeoJsonFeatures();
        self::$geoJsonFeaturesCache = $features;

        $region = ['kabupaten' => null, 'kecamatan' => null, 'desa' => null];
        foreach ($features as $feature) {
            $geometry = $feature['geometry'] ?? null;
            if (!is_array($geometry)) {
                continue;
            }

            if (!$this->geometryService->containsPoint($lat, $lng, $geometry)) {
                continue;
            }

            $properties = $feature['properties'] ?? [];
            $kabupaten = $this->normalizeRegionValue(
                $properties['kabupaten']
                ?? $properties['Kabupaten']
                ?? $properties['KAB_KOTA']
                ?? $properties['kab_kota']
                ?? null
            );
            $kecamatan = $this->normalizeRegionValue(
                $properties['kecamatan']
                ?? $properties['Kecamatan']
                ?? $properties['KECAMATAN']
                ?? $properties['kecamatan_name']
                ?? null
            );

            $desa = $this->normalizeRegionValue(
                $properties['desa']
                ?? $properties['DESA']
                ?? $properties['KEL_DESA']
                ?? $properties['kel_desa']
                ?? null
            );

            foreach ([
                'kabupaten' => $kabupaten,
                'kecamatan' => $kecamatan,
                'desa' => $desa,
            ] as $field => $value) {
                $region[$field] ??= $value;
            }

            if ($region['kabupaten'] && $region['kecamatan'] && $region['desa']) {
                break;
            }
        }

        return $region;
    }

    protected function shouldUseGeoJsonFallback(): bool
    {
        foreach ($this->regionGeoJsonPaths() as $geoJsonPath) {
            if (!File::exists($geoJsonPath)) {
                continue;
            }

            $sizeBytes = File::size($geoJsonPath);
            if ($sizeBytes <= 20 * 1024 * 1024) {
                return true;
            }

            Log::warning('Melewati fallback GeoJSON besar untuk menghindari memory exhaustion.', [
                'path' => $geoJsonPath,
                'size_bytes' => $sizeBytes,
            ]);
        }

        return false;
    }

    protected function loadGeoJsonFeatures(): array
    {
        $features = [];

        foreach ($this->regionGeoJsonPaths() as $geoJsonPath) {
            if (!File::exists($geoJsonPath) || File::size($geoJsonPath) > 20 * 1024 * 1024) {
                continue;
            }

            try {
                $content = File::get($geoJsonPath);
                $json = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
                $features = array_merge($features, $json['features'] ?? []);
            } catch (\Throwable $e) {
                Log::warning('Gagal membaca GeoJSON wilayah administratif: ' . $e->getMessage(), [
                    'path' => $geoJsonPath,
                ]);
            }
        }

        return $features;
    }

    private function regionGeoJsonPaths(): array
    {
        return [
            storage_path('geojson/desa.geojson'),
            public_path('geojson/kabupaten-areas.geojson'),
        ];
    }

    protected function normalizeRegionValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);
        if ($normalized === '' || strtolower($normalized) === 'null' || strtolower($normalized) === '-') {
            return null;
        }

        return $normalized;
    }

    protected function loadLandGeometries(): array
    {
        $geometries = [];

        if (Schema::hasTable('administrative_areas')) {
            $query = AdministrativeArea::query()->whereNotNull('geometry');
            if (Schema::hasColumn('administrative_areas', 'admin_level')) {
                $query->where(function ($areas): void {
                    $areas->whereNull('admin_level')->orWhere('admin_level', 5);
                });
            }

            $geometries = $query->pluck('geometry')
                ->map(fn ($geometry): ?array => json_decode((string) $geometry, true))
                ->filter(fn ($geometry): bool => is_array($geometry))
                ->values()
                ->all();
        }

        foreach ([
            storage_path('geojson/desa.geojson'),
            public_path('geojson/kabupaten-areas.geojson'),
        ] as $path) {
            if (!File::exists($path)) {
                continue;
            }

            if ($path === storage_path('geojson/desa.geojson') && !$this->shouldUseGeoJsonFallback()) {
                continue;
            }

            try {
                $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
                $fallbackGeometries = collect($data['features'] ?? [])
                    ->pluck('geometry')
                    ->filter(fn ($geometry): bool => is_array($geometry))
                    ->values()
                    ->all();

                if ($fallbackGeometries !== []) {
                    $geometries = array_merge($geometries, $fallbackGeometries);
                    break;
                }
            } catch (\JsonException $exception) {
                Log::warning('Gagal membaca batas daratan GeoJSON.', [
                    'path' => $path,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($geometries !== []) {
            return $this->prepareLandGeometries($geometries);
        }

        Log::error('Batas daratan tidak tersedia; hotspot akan ditolak demi mencegah titik laut masuk.');

        return [];
    }

    private function prepareLandGeometries(array $geometries): array
    {
        $prepared = [];
        foreach ($geometries as $geometry) {
            $bounds = $this->geometryService->bounds($geometry);
            if ($bounds !== null) {
                $prepared[] = ['geometry' => $geometry, 'bounds' => $bounds];
            }
        }

        return $prepared;
    }
}
