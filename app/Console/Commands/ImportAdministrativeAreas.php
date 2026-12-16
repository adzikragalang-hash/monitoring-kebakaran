<?php

namespace App\Console\Commands;

use App\Models\AdministrativeArea;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportAdministrativeAreas extends Command
{
    protected $signature = 'admin:import-geojson {path}';
    protected $description = 'Import GeoJSON wilayah administratif kabupaten/kecamatan/desa';

    public function handle(): int
    {
        ini_set('memory_limit', '2048M');

        $path = $this->argument('path');

        if (!File::exists($path)) {
            $this->error('File GeoJSON tidak ditemukan: ' . $path);
            return self::FAILURE;
        }

        $this->info('Membaca file...');
        $json = json_decode(File::get($path), true);

        if (!is_array($json) || ($json['type'] ?? null) !== 'FeatureCollection') {
            $this->error('Format file harus FeatureCollection GeoJSON.');
            return self::FAILURE;
        }

        $features = $json['features'] ?? [];
        $this->info('Ditemukan ' . count($features) . ' fitur. Mengosongkan tabel...');

        // Kosongkan tabel dulu biar tidak duplikat
        AdministrativeArea::truncate();

        $this->info('Import ke database...');
        $bar = $this->output->createProgressBar(count($features));
        $bar->start();

        $total = 0;

        foreach (array_chunk($features, 500) as $chunk) {
            $rows = [];

            foreach ($chunk as $feature) {
                $properties = $feature['properties'] ?? [];
                $geometry = $feature['geometry'] ?? null;

                if (!$geometry) {
                    $bar->advance();
                    continue;
                }

                $rows[] = [
                    'kabupaten' => $properties['kabupaten']
                        ?? $properties['Kabupaten']
                        ?? $properties['KAB_KOTA']
                        ?? $properties['kab_kota']
                        ?? null,
                    'kecamatan' => $properties['kecamatan']
                        ?? $properties['Kecamatan']
                        ?? $properties['KECAMATAN']
                        ?? $properties['kecamatan_name']
                        ?? null,
                    'desa' => $properties['desa']
                        ?? $properties['DESA']
                        ?? $properties['KEL_DESA']
                        ?? $properties['kel_desa']
                        ?? null,
                    'geometry' => json_encode($geometry),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $bar->advance();
            }

            if (!empty($rows)) {
                AdministrativeArea::insert($rows);
                $total += count($rows);
            }
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ Berhasil import {$total} fitur wilayah administratif.");

        return self::SUCCESS;
    }
}