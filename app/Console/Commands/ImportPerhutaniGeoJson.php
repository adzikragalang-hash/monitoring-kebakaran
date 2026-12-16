<?php

namespace App\Console\Commands;

use App\Models\PerhutaniArea;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportPerhutaniGeoJson extends Command
{
    protected $signature = 'perhutani:import-geojson {path}';

    protected $description = 'Import file GeoJSON kawasan Perhutani ke database';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (!File::exists($path)) {
            $this->error('File GeoJSON tidak ditemukan: ' . $path);
            return self::FAILURE;
        }

        $json = File::get($path);
        $data = json_decode($json, true);

        if (!is_array($data) || ($data['type'] ?? null) !== 'FeatureCollection') {
            $this->error('Format file tidak valid. Harus berupa GeoJSON FeatureCollection.');
            return self::FAILURE;
        }

        $imported = 0;
        foreach ($data['features'] ?? [] as $feature) {
            $properties = $feature['properties'] ?? [];
            $geometry = $feature['geometry'] ?? null;

            if (!$geometry) {
                continue;
            }

            PerhutaniArea::create([
                'kph' => $properties['KPH'] ?? $properties['kph'] ?? null,
                'bkph' => $properties['BKPH'] ?? $properties['bkph'] ?? null,
                'rph' => $properties['RPH'] ?? $properties['rph'] ?? null,
                'petak' => $properties['PETAK'] ?? $properties['petak'] ?? null,
                'geometry' => json_encode($geometry),
            ]);

            $imported++;
        }

        $this->info("✅ Berhasil import {$imported} feature Perhutani.");

        return self::SUCCESS;
    }
}
