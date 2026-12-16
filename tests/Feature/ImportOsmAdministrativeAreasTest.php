<?php

namespace Tests\Feature;

use App\Services\AdministrativeAreaService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

class ImportOsmAdministrativeAreasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('administrative_areas', function (Blueprint $table): void {
            $table->id();
            $table->string('provinsi')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('desa')->nullable();
            $table->json('geometry')->nullable();
            $table->unsignedBigInteger('osm_id')->nullable()->unique();
            $table->unsignedTinyInteger('admin_level')->nullable();
            $table->string('data_source')->nullable();
            $table->string('source_version')->nullable();
            $table->double('min_lng')->nullable();
            $table->double('min_lat')->nullable();
            $table->double('max_lng')->nullable();
            $table->double('max_lat')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_imports_scoped_osm_boundaries_without_removing_other_data(): void
    {
        DB::table('administrative_areas')->insert([
            'provinsi' => 'Jawa Barat',
            'kabupaten' => 'Data OSM lama',
            'osm_id' => 999,
            'admin_level' => 7,
            'data_source' => 'territory-of-indonesia',
            'source_version' => '2026-10-01',
        ]);
        DB::table('administrative_areas')->insert([
            'provinsi' => 'Aceh',
            'kabupaten' => 'Data manual',
            'data_source' => 'manual',
        ]);

        $zipPath = tempnam(sys_get_temp_dir(), 'osm-boundaries-');
        $zip = new ZipArchive();

        try {
            $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $this->assertTrue($opened === true);
            $zip->addFromString('manifest.json', json_encode([
                'source' => [
                    'name' => 'OpenStreetMap',
                    'osm_timestamp' => '2026-11-15T21:22:28Z',
                ],
                'tiers' => ['full' => ['files' => 1]],
            ], JSON_THROW_ON_ERROR));

            $provinces = [
                'Jawa Barat' => 2388361,
                'Banten' => 2388356,
                'Jawa Timur' => 3438227,
                'Jawa Tengah' => 2388357,
            ];
            $regencyIds = [
                'Jawa Barat' => 500,
                'Banten' => 600,
                'Jawa Timur' => 700,
                'Jawa Tengah' => 800,
            ];
            $regencies = [];

            foreach ($provinces as $province => $provinceId) {
                $regencies[$provinceId][] = $this->feature(
                    $regencyIds[$province],
                    'regency',
                    5,
                    [$provinceId],
                    'Kabupaten Uji',
                    'Kabupaten Uji'
                );
            }

            foreach ($regencies as $provinceId => $features) {
                $zip->addFromString("full/regencies/{$provinceId}.geojson", json_encode([
                    'type' => 'FeatureCollection',
                    'features' => $features,
                ], JSON_THROW_ON_ERROR));
            }

            $zip->addFromString('full/districts/500.geojson', json_encode([
                'type' => 'FeatureCollection',
                'features' => [$this->feature(
                501,
                'district',
                6,
                [2388361, 500],
                'Kecamatan Uji'
                )],
            ], JSON_THROW_ON_ERROR));
            $zip->addFromString('full/villages/501.geojson', json_encode([
                'type' => 'FeatureCollection',
                'features' => [$this->feature(
                502,
                'village',
                7,
                [2388361, 500, 501],
                'Desa Uji'
                )],
            ], JSON_THROW_ON_ERROR));
            $zip->close();

            $this->artisan('admin:import-osm-boundaries', ['path' => $zipPath])
                ->assertExitCode(0);

            $this->assertDatabaseMissing('administrative_areas', ['osm_id' => 999]);
            $this->assertDatabaseHas('administrative_areas', [
                'provinsi' => 'Aceh',
                'kabupaten' => 'Data manual',
                'data_source' => 'manual',
            ]);
            $this->assertDatabaseHas('administrative_areas', [
                'osm_id' => 502,
                'provinsi' => 'Jawa Barat',
                'kabupaten' => 'Kabupaten Uji',
                'kecamatan' => 'Kecamatan Uji',
                'desa' => 'Desa Uji',
            ]);

            $this->assertSame([
                'kabupaten' => 'Kabupaten Uji',
                'kecamatan' => 'Kecamatan Uji',
                'desa' => 'Desa Uji',
            ], app(AdministrativeAreaService::class)->resolveRegion(-6.8, 107.5));
        } finally {
            if (is_file($zipPath)) {
                unlink($zipPath);
            }
        }
    }

    private function feature(
        int $osmId,
        string $level,
        int $adminLevel,
        array $ancestors,
        string $name,
        ?string $officialName = null
    ): array {
        $properties = [
            'osm_id' => $osmId,
            'level' => $level,
            'admin_level' => $adminLevel,
            'name' => $name,
            'ancestors' => $ancestors,
        ];
        if ($officialName !== null) {
            $properties['official_name'] = $officialName;
        }

        return [
            'type' => 'Feature',
            'id' => $osmId,
            'bbox' => [107.0, -7.0, 108.0, -6.0],
            'properties' => $properties,
            'geometry' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.0, -7.0],
                    [108.0, -7.0],
                    [108.0, -6.0],
                    [107.0, -6.0],
                    [107.0, -7.0],
                ]],
            ],
        ];
    }
}
