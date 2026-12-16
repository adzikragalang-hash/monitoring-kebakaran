<?php

namespace App\Console\Commands;

use App\Services\GeoJsonGeometryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;
use ZipArchive;

class ImportOsmAdministrativeAreas extends Command
{
    private const DATA_SOURCE = 'territory-of-indonesia';

    private const PROVINCES = [
        2388361 => 'Jawa Barat',
        2388356 => 'Banten',
        3438227 => 'Jawa Timur',
        2388357 => 'Jawa Tengah',
    ];

    protected $signature = 'admin:import-osm-boundaries {path : Path to the full-tier GeoJSON ZIP}';

    protected $description = 'Import batas administratif OSM untuk Jawa Barat, Banten, Jawa Timur, dan Jawa Tengah';

    public function handle(GeoJsonGeometryService $geometryService): int
    {
        ini_set('memory_limit', '2048M');

        if (!class_exists(ZipArchive::class)) {
            $this->error('Ekstensi PHP zip harus diaktifkan untuk membaca arsip batas wilayah.');

            return self::FAILURE;
        }

        $path = $this->argument('path');
        if (!is_file($path)) {
            $this->error('File ZIP tidak ditemukan: ' . $path);

            return self::FAILURE;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            $this->error('Arsip ZIP tidak dapat dibuka.');

            return self::FAILURE;
        }

        try {
            $manifestContent = $zip->getFromName('manifest.json');
            if ($manifestContent === false) {
                $this->error('manifest.json tidak ditemukan di dalam arsip.');

                return self::FAILURE;
            }

            try {
                $manifest = json_decode($manifestContent, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $this->error('manifest.json tidak valid: ' . $exception->getMessage());

                return self::FAILURE;
            }

            if (
                ($manifest['source']['name'] ?? null) !== 'OpenStreetMap'
                || !isset($manifest['tiers']['full'])
            ) {
                $this->error('Arsip harus berisi batas OSM pada tier full.');

                return self::FAILURE;
            }

            $sourceVersion = substr((string) ($manifest['source']['osm_timestamp'] ?? ''), 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sourceVersion)) {
                $this->error('Tanggal snapshot OSM tidak tersedia di manifest.');

                return self::FAILURE;
            }

            $featuresById = [];
            $regenciesByProvince = [];
            foreach (self::PROVINCES as $provinceId => $province) {
                $entryName = "full/regencies/{$provinceId}.geojson";
                $features = $this->readFeatureCollection($zip, $entryName);
                if ($features === null) {
                    $this->error("Batas kabupaten/kota {$province} tidak ditemukan di arsip.");

                    return self::FAILURE;
                }

                $regenciesByProvince[$provinceId] = $this->appendTargetFeatures(
                    $features,
                    'regency',
                    $provinceId,
                    $featuresById,
                    $entryName
                );
                if ($regenciesByProvince[$provinceId] === []) {
                    $this->error("Batas kabupaten/kota {$province} tidak ditemukan di arsip.");

                    return self::FAILURE;
                }
            }

            $districtIds = [];
            foreach ($regenciesByProvince as $provinceId => $regencyIds) {
                foreach ($regencyIds as $regencyId) {
                    $districtEntry = "full/districts/{$regencyId}.geojson";
                    $districtFeatures = $this->readFeatureCollection($zip, $districtEntry);
                    if ($districtFeatures !== null) {
                        $districtIds = array_merge(
                            $districtIds,
                            $this->appendTargetFeatures(
                                $districtFeatures,
                                'district',
                                $provinceId,
                                $featuresById,
                                $districtEntry
                            )
                        );
                    }

                    $villageEntry = "full/villages/{$regencyId}.geojson";
                    $villageFeatures = $this->readFeatureCollection($zip, $villageEntry);
                    if ($villageFeatures !== null) {
                        $this->appendTargetFeatures(
                            $villageFeatures,
                            'village',
                            $provinceId,
                            $featuresById,
                            $villageEntry
                        );
                    }
                }
            }

            foreach (array_unique($districtIds) as $districtId) {
                $villageEntry = "full/villages/{$districtId}.geojson";
                $villageFeatures = $this->readFeatureCollection($zip, $villageEntry);
                if ($villageFeatures === null) {
                    continue;
                }

                $provinceId = $this->provinceIdForAncestors($villageFeatures);
                if ($provinceId !== null) {
                    $this->appendTargetFeatures(
                        $villageFeatures,
                        'village',
                        $provinceId,
                        $featuresById,
                        $villageEntry
                    );
                }
            }
        } catch (JsonException|\RuntimeException $exception) {
            $this->error('Gagal membaca batas administratif: ' . $exception->getMessage());

            return self::FAILURE;
        } finally {
            $zip->close();
        }

        $rows = [];
        $counts = [];
        $regenciesByProvince = array_fill_keys(array_keys(self::PROVINCES), 0);

        foreach ($featuresById as $osmId => $item) {
            $feature = $item['feature'];
            $properties = $item['properties'];
            $level = $properties['level'];
            $region = [
                'kabupaten' => null,
                'kecamatan' => null,
                'desa' => null,
            ];

            foreach ($properties['ancestors'] as $ancestorId) {
                $ancestorId = (int) $ancestorId;
                if (array_key_exists($ancestorId, self::PROVINCES)) {
                    continue;
                }

                $ancestor = $featuresById[$ancestorId] ?? null;
                if ($ancestor === null) {
                    $this->error("Leluhur OSM {$ancestorId} tidak ditemukan untuk fitur {$osmId}.");

                    return self::FAILURE;
                }

                $ancestorProperties = $ancestor['properties'];
                if (($ancestorProperties['level'] ?? null) === 'regency') {
                    $region['kabupaten'] = $this->regionName($ancestorProperties, true);
                } elseif (($ancestorProperties['level'] ?? null) === 'district') {
                    $region['kecamatan'] = $this->regionName($ancestorProperties);
                }
            }

            if ($level === 'regency') {
                $region['kabupaten'] = $this->regionName($properties, true);
                $regenciesByProvince[$item['province_id']]++;
            } elseif ($level === 'district') {
                $region['kecamatan'] = $this->regionName($properties);
            } else {
                $region['desa'] = $this->regionName($properties);
            }

            if ($region['kabupaten'] === null) {
                $this->error("Kabupaten/kota untuk fitur OSM {$osmId} tidak ditemukan.");

                return self::FAILURE;
            }

            $geometry = $feature['geometry'];
            $bounds = $feature['bbox'] ?? $geometryService->bounds($geometry);
            if (!is_array($bounds) || count($bounds) !== 4 || count(array_filter($bounds, 'is_numeric')) !== 4) {
                $bounds = $geometryService->bounds($geometry);
            }

            if ($bounds === null) {
                $this->error("Batas geometri untuk fitur OSM {$osmId} tidak dapat dihitung.");

                return self::FAILURE;
            }

            $rows[] = [
                'provinsi' => self::PROVINCES[$item['province_id']],
                'kabupaten' => $region['kabupaten'],
                'kecamatan' => $region['kecamatan'],
                'desa' => $region['desa'],
                'osm_id' => $osmId,
                'admin_level' => (int) $properties['admin_level'],
                'data_source' => self::DATA_SOURCE,
                'source_version' => $sourceVersion,
                'min_lng' => (float) $bounds[0],
                'min_lat' => (float) $bounds[1],
                'max_lng' => (float) $bounds[2],
                'max_lat' => (float) $bounds[3],
                'geometry' => json_encode($geometry, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $counts[self::PROVINCES[$item['province_id']]][$level] =
                ($counts[self::PROVINCES[$item['province_id']]][$level] ?? 0) + 1;
        }

        foreach (self::PROVINCES as $provinceId => $province) {
            if ($regenciesByProvince[$provinceId] === 0) {
                $this->error("Arsip tidak memiliki batas kabupaten/kota untuk {$province}.");

                return self::FAILURE;
            }
        }

        if ($rows === []) {
            $this->error('Tidak ada batas untuk empat provinsi yang diminta di dalam arsip.');

            return self::FAILURE;
        }

        if (DB::getDefaultConnection() === 'mysql') {
            DB::purge();
        }

        DB::transaction(function () use ($rows): void {
            DB::table('administrative_areas')
                ->where('data_source', self::DATA_SOURCE)
                ->whereIn('provinsi', array_values(self::PROVINCES))
                ->delete();

            $batch = [];
            $batchBytes = 0;
            $maxBatchBytes = 700 * 1024;
            foreach ($rows as $row) {
                $rowBytes = strlen($row['geometry']) + 1024;
                if ($batch !== [] && $batchBytes + $rowBytes > $maxBatchBytes) {
                    DB::table('administrative_areas')->insert($batch);
                    $batch = [];
                    $batchBytes = 0;
                }

                $batch[] = $row;
                $batchBytes += $rowBytes;

                if ($batchBytes >= $maxBatchBytes) {
                    DB::table('administrative_areas')->insert($batch);
                    $batch = [];
                    $batchBytes = 0;
                }
            }

            if ($batch !== []) {
                DB::table('administrative_areas')->insert($batch);
            }
        });

        $this->info('Sumber: © OpenStreetMap contributors, ODbL 1.0; snapshot ' . $sourceVersion . '.');
        $this->table(
            ['Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Desa'],
            array_map(
                fn (string $province): array => [
                    $province,
                    $counts[$province]['regency'] ?? 0,
                    $counts[$province]['district'] ?? 0,
                    $counts[$province]['village'] ?? 0,
                ],
                array_values(self::PROVINCES)
            )
        );
        $this->info('Total batas administratif diimpor: ' . count($rows) . '.');

        return self::SUCCESS;
    }

    private function regionName(array $properties, bool $preferOfficialName = false): ?string
    {
        $name = $preferOfficialName
            ? ($properties['official_name'] ?? $properties['name'] ?? null)
            : ($properties['name'] ?? $properties['official_name'] ?? null);

        if (!is_string($name)) {
            return null;
        }

        $name = trim($name);

        return $name === '' ? null : $name;
    }

    private function readFeatureCollection(ZipArchive $zip, string $entryName): ?array
    {
        $content = $zip->getFromName($entryName);
        if ($content === false) {
            return null;
        }

        $collection = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        if (
            ($collection['type'] ?? null) !== 'FeatureCollection'
            || !is_array($collection['features'] ?? null)
        ) {
            throw new \RuntimeException('GeoJSON bukan FeatureCollection: ' . $entryName);
        }

        return $collection['features'];
    }

    private function appendTargetFeatures(
        array $features,
        string $expectedLevel,
        int $provinceId,
        array &$featuresById,
        string $entryName
    ): array {
        $ids = [];

        foreach ($features as $feature) {
            $properties = $feature['properties'] ?? [];
            if (($properties['level'] ?? null) !== $expectedLevel) {
                continue;
            }

            $ancestors = $properties['ancestors'] ?? null;
            if (!is_array($ancestors)) {
                throw new \RuntimeException('Daftar leluhur tidak valid pada ' . $entryName);
            }

            if (!in_array($provinceId, array_map('intval', $ancestors), true)) {
                continue;
            }

            $osmId = (int) ($properties['osm_id'] ?? $feature['id'] ?? 0);
            $geometry = $feature['geometry'] ?? null;
            if (
                $osmId <= 0
                || isset($featuresById[$osmId])
                || !is_array($geometry)
                || !in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)
                || !is_numeric($properties['admin_level'] ?? null)
                || !is_string($properties['name'] ?? null)
            ) {
                throw new \RuntimeException('Fitur wilayah tidak valid atau ID OSM ganda: ' . $osmId);
            }

            $featuresById[$osmId] = [
                'feature' => $feature,
                'properties' => $properties,
                'province_id' => $provinceId,
            ];
            $ids[] = $osmId;
        }

        return $ids;
    }

    private function provinceIdForAncestors(array $features): ?int
    {
        foreach ($features as $feature) {
            $ancestors = $feature['properties']['ancestors'] ?? [];
            if (!is_array($ancestors)) {
                continue;
            }

            foreach ($ancestors as $ancestorId) {
                $ancestorId = (int) $ancestorId;
                if (array_key_exists($ancestorId, self::PROVINCES)) {
                    return $ancestorId;
                }
            }
        }

        return null;
    }
}
