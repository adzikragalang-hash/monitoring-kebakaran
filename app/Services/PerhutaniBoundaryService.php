<?php

namespace App\Services;

use App\Models\PerhutaniArea;

class PerhutaniBoundaryService
{
    private bool $overallBoundsLoaded = false;

    private ?array $overallBounds = null;

    public function isInside(float $lat, float $lng): bool
    {
        return $this->resolveArea($lat, $lng)['is_perhutani'];
    }

    public function resolveArea(float $lat, float $lng): array
    {
        if ($this->isOutsideOverallBounds($lat, $lng)) {
            return [
                'is_perhutani' => false,
                'kph' => null,
                'bkph' => null,
                'rph' => null,
                'petak' => null,
            ];
        }

        $areas = PerhutaniArea::query()
            ->where(function ($query) use ($lng): void {
                $query->whereNull('min_longitude')->orWhere('min_longitude', '<=', $lng);
            })
            ->where(function ($query) use ($lng): void {
                $query->whereNull('max_longitude')->orWhere('max_longitude', '>=', $lng);
            })
            ->where(function ($query) use ($lat): void {
                $query->whereNull('min_latitude')->orWhere('min_latitude', '<=', $lat);
            })
            ->where(function ($query) use ($lat): void {
                $query->whereNull('max_latitude')->orWhere('max_latitude', '>=', $lat);
            })
            ->get();

        foreach ($areas as $area) {
            $geometry = json_decode($area->geometry, true);
            if (!is_array($geometry)) {
                continue;
            }

            if ($this->pointInPolygon($lat, $lng, $geometry)) {
                return [
                    'is_perhutani' => true,
                    'kph' => $area->kph,
                    'bkph' => $area->bkph,
                    'rph' => $area->rph,
                    'petak' => $area->petak,
                    'attributes' => $area->attributes ?? [],
                ];
            }
        }

        return [
            'is_perhutani' => false,
            'kph' => null,
            'bkph' => null,
            'rph' => null,
            'petak' => null,
        ];
    }

    private function isOutsideOverallBounds(float $lat, float $lng): bool
    {
        if (! $this->overallBoundsLoaded) {
            $this->overallBoundsLoaded = true;
            $bounds = PerhutaniArea::query()
                ->selectRaw(
                    'MIN(min_longitude) AS min_longitude, MAX(max_longitude) AS max_longitude, ' .
                    'MIN(min_latitude) AS min_latitude, MAX(max_latitude) AS max_latitude, ' .
                    'COUNT(*) AS area_count, COUNT(min_longitude) AS min_longitude_count, ' .
                    'COUNT(max_longitude) AS max_longitude_count, COUNT(min_latitude) AS min_latitude_count, ' .
                    'COUNT(max_latitude) AS max_latitude_count'
                )
                ->first();

            if (
                $bounds
                && (int) $bounds->area_count > 0
                && (int) $bounds->min_longitude_count === (int) $bounds->area_count
                && (int) $bounds->max_longitude_count === (int) $bounds->area_count
                && (int) $bounds->min_latitude_count === (int) $bounds->area_count
                && (int) $bounds->max_latitude_count === (int) $bounds->area_count
            ) {
                $this->overallBounds = [
                    (float) $bounds->min_longitude,
                    (float) $bounds->min_latitude,
                    (float) $bounds->max_longitude,
                    (float) $bounds->max_latitude,
                ];
            }
        }

        if ($this->overallBounds === null) {
            return false;
        }

        [$minLng, $minLat, $maxLng, $maxLat] = $this->overallBounds;

        return $lng < $minLng || $lng > $maxLng || $lat < $minLat || $lat > $maxLat;
    }

    protected function pointInPolygon(float $lat, float $lng, array $geometry): bool
    {
        $type = $geometry['type'] ?? null;

        if ($type === 'Polygon') {
            return $this->pointInPolygonRings($lat, $lng, $geometry['coordinates'] ?? []);
        }

        if ($type === 'MultiPolygon') {
            foreach ($geometry['coordinates'] ?? [] as $polygon) {
                if ($this->pointInPolygonRings($lat, $lng, $polygon)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function pointInPolygonRings(float $lat, float $lng, array $rings): bool
    {
        if (!isset($rings[0]) || !$this->pointInRing($lat, $lng, $rings[0])) {
            return false;
        }

        foreach (array_slice($rings, 1) as $hole) {
            if ($this->pointInRing($lat, $lng, $hole)) {
                return false;
            }
        }

        return true;
    }

    protected function pointInRing(float $lat, float $lng, array $ring): bool
    {
        if (empty($ring)) {
            return false;
        }

        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $intersect = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi + 1e-12) + $xi);

            if ($intersect) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
