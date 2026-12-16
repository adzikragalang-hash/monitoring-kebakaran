<?php

namespace Tests\Unit;

use App\Models\AdministrativeArea;
use App\Services\AdministrativeAreaService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdministrativeAreaServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('administrative_areas', function ($table) {
            $table->id();
            $table->string('provinsi')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('desa')->nullable();
            $table->longText('geometry')->nullable();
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

    public function test_it_detects_region_from_polygon_boundary(): void
    {
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Majalaya',
            'desa' => 'Mekarwangi',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.7, -7.1],
                    [107.8, -7.1],
                    [107.8, -6.9],
                    [107.7, -6.9],
                    [107.7, -7.1],
                ]],
            ]),
        ]);

        $service = new AdministrativeAreaService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Majalaya',
            'desa' => 'Mekarwangi',
        ], $service->resolveRegion(-7.0, 107.75));

        $this->assertSame([
            'kabupaten' => null,
            'kecamatan' => null,
            'desa' => null,
        ], $service->resolveRegion(-7.5, 107.2));
    }

    public function test_it_prefers_the_most_specific_matching_boundary(): void
    {
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Uji',
            'admin_level' => 5,
            'min_lng' => 107.0,
            'min_lat' => -7.0,
            'max_lng' => 108.0,
            'max_lat' => -6.0,
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.0, -7.0],
                    [108.0, -7.0],
                    [108.0, -6.0],
                    [107.0, -6.0],
                    [107.0, -7.0],
                ]],
            ]),
        ]);
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Uji',
            'kecamatan' => 'Kecamatan Uji',
            'desa' => 'Desa Uji',
            'admin_level' => 7,
            'min_lng' => 107.4,
            'min_lat' => -6.9,
            'max_lng' => 107.6,
            'max_lat' => -6.7,
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.4, -6.9],
                    [107.6, -6.9],
                    [107.6, -6.7],
                    [107.4, -6.7],
                    [107.4, -6.9],
                ]],
            ]),
        ]);

        $this->assertSame([
            'kabupaten' => 'Kabupaten Uji',
            'kecamatan' => 'Kecamatan Uji',
            'desa' => 'Desa Uji',
        ], (new AdministrativeAreaService())->resolveRegion(-6.8, 107.5));
    }

    public function test_it_checks_all_administrative_areas_even_when_more_than_500_rows_exist(): void
    {
        for ($i = 0; $i < 500; $i++) {
            AdministrativeArea::create([
                'kabupaten' => 'Kabupaten Lain',
                'kecamatan' => 'Kecamatan Lain',
                'desa' => 'Desa Lain',
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [106.0, -7.0],
                        [106.1, -7.0],
                        [106.1, -6.9],
                        [106.0, -6.9],
                        [106.0, -7.0],
                    ]],
                ]),
            ]);
        }

        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Majalaya',
            'desa' => 'Mekarwangi',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.7, -7.1],
                    [107.8, -7.1],
                    [107.8, -6.9],
                    [107.7, -6.9],
                    [107.7, -7.1],
                ]],
            ]),
        ]);

        $service = new AdministrativeAreaService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Majalaya',
            'desa' => 'Mekarwangi',
        ], $service->resolveRegion(-7.0, 107.75));
    }

    public function test_it_checks_land_polygons_and_excludes_polygon_holes(): void
    {
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Uji',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [
                    [
                        [105.0, -7.0],
                        [106.0, -7.0],
                        [106.0, -6.0],
                        [105.0, -6.0],
                        [105.0, -7.0],
                    ],
                    [
                        [105.4, -6.6],
                        [105.6, -6.6],
                        [105.6, -6.4],
                        [105.4, -6.4],
                        [105.4, -6.6],
                    ],
                ],
            ]),
        ]);

        $service = new AdministrativeAreaService();

        $this->assertTrue($service->isOnLand(-6.8, 105.2));
        $this->assertFalse($service->isOnLand(-6.5, 105.5));
        $this->assertFalse($service->isOnLand(0.0, 0.0));
    }

    public function test_it_uses_geojson_fallback_when_administrative_area_data_is_partial(): void
    {
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Uji',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [105.0, -7.0],
                    [105.1, -7.0],
                    [105.1, -6.9],
                    [105.0, -6.9],
                    [105.0, -7.0],
                ]],
            ]),
        ]);

        $service = new AdministrativeAreaService();

        $this->assertTrue($service->isOnLand(-6.9147, 107.6098));
    }

    public function test_it_falls_back_to_bundled_kabupaten_boundaries_when_database_has_partial_coverage(): void
    {
        AdministrativeArea::create([
            'kabupaten' => 'Kabupaten Uji',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [105.0, -7.0],
                    [105.1, -7.0],
                    [105.1, -6.9],
                    [105.0, -6.9],
                    [105.0, -7.0],
                ]],
            ]),
        ]);

        $service = new AdministrativeAreaService();

        $this->assertSame([
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => null,
            'desa' => null,
        ], $service->resolveRegion(-6.9147, 107.6098));
        $this->assertSame([
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ], $service->mergeRegion(
            $service->resolveRegion(-6.9147, 107.6098),
            ['kabupaten' => 'Kabupaten Bandung', 'kecamatan' => 'Coblong', 'desa' => 'Dago']
        ));
    }

    public function test_it_excludes_the_offshore_hotspot_seen_in_the_map(): void
    {
        $service = new AdministrativeAreaService();

        $this->assertTrue($service->isOnLand(-6.9147, 107.6098));
        $this->assertFalse($service->isOnLand(-6.80954, 105.17883));
    }
}
