<?php

namespace App\Services;

class GeoJsonGeometryService
{
    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public function bounds(array $geometry): ?array
    {
        $bounds = [INF, INF, -INF, -INF];
        $this->extendBounds($geometry['coordinates'] ?? [], $bounds);

        return is_finite($bounds[0]) && is_finite($bounds[1]) && is_finite($bounds[2]) && is_finite($bounds[3])
            ? $bounds
            : null;
    }

    public function containsPoint(float $lat, float $lng, array $geometry): bool
    {
        return match ($geometry['type'] ?? null) {
            'Polygon' => $this->pointInPolygonRings($lat, $lng, $geometry['coordinates'] ?? []),
            'MultiPolygon' => $this->pointInMultiPolygon($lat, $lng, $geometry['coordinates'] ?? []),
            default => false,
        };
    }

    private function pointInMultiPolygon(float $lat, float $lng, array $polygons): bool
    {
        foreach ($polygons as $polygon) {
            if ($this->pointInPolygonRings($lat, $lng, $polygon)) {
                return true;
            }
        }

        return false;
    }

    private function pointInPolygonRings(float $lat, float $lng, array $rings): bool
    {
        if (! isset($rings[0]) || ! $this->pointInRing($lat, $lng, $rings[0])) {
            return false;
        }

        foreach (array_slice($rings, 1) as $hole) {
            if ($this->pointInRing($lat, $lng, $hole)) {
                return false;
            }
        }

        return true;
    }

    private function pointInRing(float $lat, float $lng, array $ring): bool
    {
        if ($ring === []) {
            return false;
        }

        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $intersects = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi + 1e-12) + $xi);

            if ($intersects) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private function extendBounds(array $coordinates, array &$bounds): void
    {
        if (
            isset($coordinates[0], $coordinates[1])
            && is_numeric($coordinates[0])
            && is_numeric($coordinates[1])
        ) {
            $longitude = (float) $coordinates[0];
            $latitude = (float) $coordinates[1];
            $bounds[0] = min($bounds[0], $longitude);
            $bounds[1] = min($bounds[1], $latitude);
            $bounds[2] = max($bounds[2], $longitude);
            $bounds[3] = max($bounds[3], $latitude);

            return;
        }

        foreach ($coordinates as $nestedCoordinates) {
            if (is_array($nestedCoordinates)) {
                $this->extendBounds($nestedCoordinates, $bounds);
            }
        }
    }
}
