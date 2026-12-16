<?php

namespace App\Console\Commands;

use App\Models\Hotspot;
use Illuminate\Console\Command;

class FixHotspotRegions extends Command
{
    protected $signature = 'hotspot:fix-regions';
    protected $description = 'Fix kabupaten, kecamatan, desa berdasarkan GeoJSON Jawa Barat';

    public function handle()
    {
        $path = storage_path('geojson/desa.geojson');
        ini_set('memory_limit', '2048M');

        if (!file_exists($path)) {
            $this->error("File tidak ada: {$path}");
            return 1;
        }

        $this->info("Load GeoJSON...");
        $json = json_decode(file_get_contents($path), true);

        if (!$json || !isset($json['features'])) {
            $this->error("Format GeoJSON tidak valid.");
            return 1;
        }

        $polygons = [];
        foreach ($json['features'] as $f) {
            $polygons[] = [
                'kabupaten' => $f['properties']['KAB_KOTA'] ?? null,
                'kecamatan' => $f['properties']['KECAMATAN'] ?? null,
                'desa'      => $f['properties']['KEL_DESA'] ?? null,
                'geometry'  => $f['geometry'],
            ];
        }

        $this->info("  -> " . count($polygons) . " desa dimuat");

        $hotspots = Hotspot::all();
        $bar = $this->output->createProgressBar($hotspots->count());
        $fixed = 0;
        $skipped = 0;

        foreach ($hotspots as $h) {
            $lat = (float) $h->latitude;
            $lng = (float) $h->longitude;

            $found = false;
            foreach ($polygons as $p) {
                if ($this->pointInPolygon($lat, $lng, $p['geometry'])) {
                    $h->update([
                        'kabupaten' => $p['kabupaten'],
                        'kecamatan' => $p['kecamatan'],
                        'desa'      => $p['desa'],
                    ]);
                    $found = true;
                    $fixed++;
                    break;
                }
            }

            if (!$found) {
                $skipped++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Selesai. Fixed: {$fixed}, Skipped: {$skipped}");
    }

    private function pointInPolygon(float $lat, float $lng, array $geometry): bool
    {
        $type = $geometry['type'];
        $coords = $geometry['coordinates'];

        if ($type === 'Polygon') {
            return $this->checkPolygon($lat, $lng, $coords);
        }

        if ($type === 'MultiPolygon') {
            foreach ($coords as $polygon) {
                if ($this->checkPolygon($lat, $lng, $polygon)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function checkPolygon(float $lat, float $lng, array $rings): bool
    {
        if (empty($rings)) return false;

        $outer = $rings[0];
        if (!$this->pointInRing($lat, $lng, $outer)) return false;

        for ($i = 1; $i < count($rings); $i++) {
            if ($this->pointInRing($lat, $lng, $rings[$i])) return false;
        }

        return true;
    }

    private function pointInRing(float $lat, float $lng, array $ring): bool
    {
        $inside = false;
        $n = count($ring);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $ring[$i][0]; $yi = $ring[$i][1];
            $xj = $ring[$j][0]; $yj = $ring[$j][1];

            $intersect = (($yi > $lat) != ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi);

            if ($intersect) $inside = !$inside;
        }
        return $inside;
    }
}