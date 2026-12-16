<?php

namespace Tests\Unit;

use App\Models\PerhutaniArea;
use App\Services\PerhutaniBoundaryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerhutaniBoundaryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('perhutani_areas', function ($table) {
            $table->id();
            $table->string('kph')->nullable();
            $table->string('bkph')->nullable();
            $table->string('rph')->nullable();
            $table->string('petak')->nullable();
            $table->longText('geometry')->nullable();
            $table->json('attributes')->nullable();
            $table->decimal('min_longitude', 12, 8)->nullable();
            $table->decimal('min_latitude', 12, 8)->nullable();
            $table->decimal('max_longitude', 12, 8)->nullable();
            $table->decimal('max_latitude', 12, 8)->nullable();
            $table->timestamps();
        });
    }

    public function test_it_detects_point_inside_polygon(): void
    {
        PerhutaniArea::create([
            'kph' => 'KPH Bandung',
            'bkph' => 'BKPH Cikidang',
            'rph' => 'RPH Cikidang',
            'petak' => 'Petak 1',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.6, -7.1],
                    [107.7, -7.1],
                    [107.7, -6.9],
                    [107.6, -6.9],
                    [107.6, -7.1],
                ]],
            ]),
        ]);

        $service = new PerhutaniBoundaryService();

        $this->assertTrue($service->isInside(-7.0, 107.65));
        $this->assertFalse($service->isInside(-7.2, 107.65));
    }

    public function test_it_skips_polygon_lookup_outside_the_global_bounds(): void
    {
        PerhutaniArea::create([
            'kph' => 'KPH Bandung',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.6, -7.1],
                    [107.7, -7.1],
                    [107.7, -6.9],
                    [107.6, -6.9],
                    [107.6, -7.1],
                ]],
            ]),
            'min_longitude' => 107.6,
            'min_latitude' => -7.1,
            'max_longitude' => 107.7,
            'max_latitude' => -6.9,
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $service = new PerhutaniBoundaryService();

        $this->assertFalse($service->isInside(-7.0, 110.0));

        $areaQueries = array_values(array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains(strtolower($query['query']), 'perhutani_areas')
        ));
        DB::disableQueryLog();

        $this->assertCount(1, $areaQueries);
        $this->assertStringContainsString('min(min_longitude)', strtolower($areaQueries[0]['query']));
    }

    public function test_it_detects_point_inside_multipolygon(): void
    {
        PerhutaniArea::create([
            'kph' => 'KPH Bandung',
            'bkph' => 'BKPH Lembang',
            'rph' => 'RPH Lembang',
            'petak' => 'Petak 2',
            'geometry' => json_encode([
                'type' => 'MultiPolygon',
                'coordinates' => [
                    [[
                        [107.6, -7.1],
                        [107.7, -7.1],
                        [107.7, -6.9],
                        [107.6, -6.9],
                        [107.6, -7.1],
                    ]],
                    [[
                        [108.0, -7.3],
                        [108.1, -7.3],
                        [108.1, -7.2],
                        [108.0, -7.2],
                        [108.0, -7.3],
                    ]],
                ],
            ]),
        ]);

        $service = new PerhutaniBoundaryService();

        $this->assertTrue($service->isInside(-7.0, 107.65));
        $this->assertFalse($service->isInside(-6.5, 108.5));
    }

    public function test_it_excludes_points_inside_polygon_holes(): void
    {
        PerhutaniArea::create([
            'petak' => 'Petak berlubang',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [
                    [
                        [107.6, -7.1],
                        [107.7, -7.1],
                        [107.7, -6.9],
                        [107.6, -6.9],
                        [107.6, -7.1],
                    ],
                    [
                        [107.63, -7.03],
                        [107.67, -7.03],
                        [107.67, -6.97],
                        [107.63, -6.97],
                        [107.63, -7.03],
                    ],
                ],
            ]),
        ]);

        $service = new PerhutaniBoundaryService();

        $this->assertTrue($service->isInside(-7.08, 107.62));
        $this->assertFalse($service->isInside(-7.0, 107.65));
    }
}
