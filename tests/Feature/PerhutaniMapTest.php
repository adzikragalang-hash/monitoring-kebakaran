<?php

namespace Tests\Feature;

use App\Models\PerhutaniArea;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class PerhutaniMapTest extends TestCase
{
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(new User(['name' => 'Test User', 'email' => 'test@example.com']));

        Schema::create('perhutani_areas', function (Blueprint $table) {
            $table->id();
            $table->string('kph')->nullable();
            $table->string('bkph')->nullable();
            $table->string('rph')->nullable();
            $table->string('petak')->nullable();
            $table->longText('geometry')->nullable();
            $table->string('source_key')->nullable()->unique();
            $table->json('attributes')->nullable();
            $table->decimal('min_longitude', 12, 8)->nullable();
            $table->decimal('min_latitude', 12, 8)->nullable();
            $table->decimal('max_longitude', 12, 8)->nullable();
            $table->decimal('max_latitude', 12, 8)->nullable();
            $table->timestamps();
            $table->index(
                ['min_longitude', 'max_longitude', 'min_latitude', 'max_latitude'],
                'perhutani_areas_bounds_index'
            );
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_perhutani_filter_options_and_boundary_data_are_scoped_to_the_selected_parent(): void
    {
        $geometry = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [107.60, -7.00],
                [107.61, -7.00],
                [107.61, -7.01],
                [107.60, -7.00],
            ]],
        ], JSON_THROW_ON_ERROR);

        foreach ([
            ['BANDUNG UTARA', 'CILEUNYI', '38A'],
            ['BANDUNG UTARA', 'CILEUNYI', '38B'],
            ['BANDUNG UTARA', 'PADALARANG', '12A'],
            ['BANDUNG SELATAN', 'CIWIDEY', '5A'],
        ] as [$kph, $bkph, $petak]) {
            PerhutaniArea::create(compact('kph', 'bkph', 'petak') + ['geometry' => $geometry]);
        }

        $this->getJson('/api/perhutani/options?kph=BANDUNG%20UTARA&level=bkph')
            ->assertOk()
            ->assertExactJson(['options' => ['CILEUNYI', 'PADALARANG']]);
        $this->getJson('/api/perhutani/options?kph=BANDUNG%20UTARA&level=petak&bkph=CILEUNYI')
            ->assertOk()
            ->assertExactJson(['options' => ['38A', '38B']]);

        $this->getJson('/api/perhutani?kph=BANDUNG%20UTARA&bkph=CILEUNYI&petak=38A')
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.kph', 'BANDUNG UTARA')
            ->assertJsonPath('features.0.properties.bkph', 'CILEUNYI')
            ->assertJsonPath('features.0.properties.petak', '38A');

        $this->get('/')
            ->assertOk()
            ->assertSee('Cari nama KPH...')
            ->assertSee('Cari nama BKPH...')
            ->assertSee('Cari nomor/nama petak...')
            ->assertSee('Cari provinsi...')
            ->assertSee('Cari nama kabupaten/kota...')
            ->assertSee('dropdown-search-wrap', false)
            ->assertSee('Tidak ada provinsi yang cocok.')
            ->assertSee('Tidak ada kabupaten/kota yang cocok.')
            ->assertSee('id="bkphFilterCard" hidden', false)
            ->assertSee('id="petakFilterCard" hidden', false);
    }

    public function test_kmz_import_exports_geojson_and_serves_full_petakat_attributes(): void
    {
        $kmzPath = $this->temporaryPath();
        $geoJsonPath = $this->temporaryPath();
        $this->writeSampleKmz($kmzPath);

        $this->artisan('perhutani:import-kmz', [
            'path' => $kmzPath,
            '--export' => $geoJsonPath,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('perhutani_areas', 2);
        $area = PerhutaniArea::query()->firstOrFail();
        $this->assertSame('38A', $area->petak);
        $this->assertSame('RIMBA CAMPUR', $area->attributes['JENIS_TANA']);
        $this->assertSame('#00FF00', $area->attributes['_KML_LINE_COLOR']);
        $this->assertSame(107.6, (float) $area->min_longitude);
        $this->assertSame(107.7, (float) $area->max_longitude);

        $export = json_decode(File::get($geoJsonPath), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('FeatureCollection', $export['type']);
        $this->assertCount(2, $export['features']);
        $this->assertSame('Polygon', $export['features'][0]['geometry']['type']);
        $this->assertSame('#00FF00', $export['features'][0]['properties']['attributes']['_KML_LINE_COLOR']);
        $this->assertSame('#FF0000', $export['features'][1]['properties']['attributes']['_KML_LINE_COLOR']);

        $this->getJson('/api/perhutani')
            ->assertOk()
            ->assertJsonPath('features.0.properties.petak', '38A')
            ->assertJsonPath('features.0.properties.JENIS_TANA', 'RIMBA CAMPUR')
            ->assertJsonPath('features.0.properties._KML_LINE_COLOR', '#00FF00')
            ->assertJsonPath('features.1.properties._KML_LINE_COLOR', '#FF0000')
            ->assertJsonPath('features.0.geometry.type', 'Polygon');

        $this->getJson('/api/perhutani?kph=BANDUNG%20UTARA')
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.kph', 'BANDUNG UTARA');
        $this->getJson('/api/perhutani?kph=BANDUNG%20UTARA&zoom=12')
            ->assertOk()
            ->assertJsonPath('features.0.properties.petak', '38A');
        $this->getJson('/api/perhutani?search=Petak%2038A')
          ->assertOk()
          ->assertJsonPath('total', 1)
          ->assertJsonPath('features.0.properties.petak', '38A')
          ->assertJsonPath('features.0.properties.kph', 'BANDUNG UTARA');
        $this->getJson('/api/perhutani?search=RIMBA%20CAMPUR')
          ->assertOk()
          ->assertJsonPath('total', 1)
          ->assertJsonPath('features.0.properties.JENIS_TANA', 'RIMBA CAMPUR');
        $this->getJson('/api/perhutani?west=107.61&south=-7.05&east=107.69&north=-6.95')
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.petak', '38A');
        $this->getJson('/api/perhutani?identify=1&lat=-7.0&lng=107.65')
            ->assertOk()
            ->assertJsonPath('feature.properties.petak', '38A')
            ->assertJsonPath('feature.properties.kph', 'BANDUNG UTARA');
        $this->getJson('/api/perhutani?identify=1&lat=-7.2&lng=107.65')
            ->assertOk()
            ->assertExactJson(['feature' => null]);

        $streamResponse = $this->get('/api/perhutani?stream=1');
        $streamResponse
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');
        $streamLines = array_values(array_filter(explode("\n", $streamResponse->streamedContent())));
        $streamFeature = json_decode($streamLines[0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Feature', $streamFeature['type']);
        $this->assertSame('38A', $streamFeature['properties']['petak']);

        $this->artisan('perhutani:import-kmz', ['path' => $kmzPath])->assertExitCode(0);
        $this->assertDatabaseCount('perhutani_areas', 2);
    }

    public function test_overview_streams_simplified_lines_grouped_by_kph(): void
    {
        $ring = [
            [107.60, -7.00],
            [107.601, -7.00],
            [107.61, -7.00],
            [107.61, -7.01],
            [107.60, -7.01],
            [107.60, -7.00],
        ];
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [$ring],
            ], JSON_THROW_ON_ERROR),
            'min_longitude' => 107.60,
            'min_latitude' => -7.01,
            'max_longitude' => 107.61,
            'max_latitude' => -7.00,
            'attributes' => [
                '_KML_LINE_COLOR' => '#123456',
                '_KML_LINE_WIDTH' => 2.5,
                '_KML_LINE_OPACITY' => 0.6,
            ],
        ]);
        PerhutaniArea::create([
            'kph' => '',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [$ring],
            ], JSON_THROW_ON_ERROR),
        ]);

        $response = $this->get('/api/perhutani?overview=1&stream=1&zoom=9');
        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');

        $lines = array_values(array_filter(explode("\n", $response->streamedContent())));
        $this->assertCount(1, $lines);
        $overviewLine = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('BANDUNG UTARA', $overviewLine['kph']);
        $this->assertSame('#0f766e', $overviewLine['color']);
        $this->assertEquals(1.0, $overviewLine['weight']);
        $this->assertEquals(0.8, $overviewLine['opacity']);
        $this->assertEquals([
            [107.60, -7.01],
            [107.61, -7.01],
            [107.61, -7.00],
            [107.60, -7.00],
            [107.60, -7.01],
        ], $overviewLine['coordinates']);
    }

    public function test_viewport_stream_contains_only_properties_needed_to_draw_parcels(): void
    {
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'bkph' => 'CILEUNYI',
            'rph' => 'CIBIRU',
            'petak' => '38A',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.60, -7.00],
                    [107.61, -7.00],
                    [107.61, -7.01],
                    [107.60, -7.01],
                    [107.60, -7.00],
                ]],
            ], JSON_THROW_ON_ERROR),
            'attributes' => [
                '_KML_LINE_COLOR' => '#123456',
                '_KML_LINE_WIDTH' => 2.5,
                '_KML_LINE_OPACITY' => 0.6,
                'JENIS_TANA' => 'RIMBA CAMPUR',
            ],
            'min_longitude' => 107.60,
            'min_latitude' => -7.01,
            'max_longitude' => 107.61,
            'max_latitude' => -7.00,
        ]);

        $response = $this->get(
            '/api/perhutani?viewport=1&stream=1&zoom=12&west=107.59&south=-7.02&east=107.62&north=-6.99'
        );
        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');

        $lines = array_values(array_filter(explode("\n", $response->streamedContent())));
        $this->assertCount(1, $lines);
        $feature = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, $feature['properties']['id']);
        $this->assertSame('BANDUNG UTARA', $feature['properties']['kph']);
        $this->assertSame('#123456', $feature['properties']['_KML_LINE_COLOR']);
        $this->assertSame(2.5, $feature['properties']['_KML_LINE_WIDTH']);
        $this->assertSame(0.6, $feature['properties']['_KML_LINE_OPACITY']);
        $this->assertSame('38A', $feature['properties']['petak']);
        $this->assertArrayNotHasKey('JENIS_TANA', $feature['properties']);
    }

    public function test_importing_another_kph_does_not_replace_existing_data(): void
    {
        $firstKmzPath = $this->temporaryPath();
        $secondKmzPath = $this->temporaryPath();
        $this->writeSampleKmz($firstKmzPath);
        File::copy($firstKmzPath, $secondKmzPath);

        $this->artisan('perhutani:import-kmz', ['path' => $firstKmzPath])->assertExitCode(0);
        $this->artisan('perhutani:import-kmz', ['path' => $secondKmzPath])->assertExitCode(0);

        $this->assertDatabaseCount('perhutani_areas', 4);

        $this->artisan('perhutani:import-kmz', ['path' => $firstKmzPath])->assertExitCode(0);
        $this->assertDatabaseCount('perhutani_areas', 4);
    }

    public function test_authenticated_users_can_upload_kmz_and_replace_only_matching_kph(): void
    {
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => 'OLD-38A',
            'source_key' => 'OLD_DATASET:0',
        ]);
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => 'OLD-38B',
            'source_key' => 'OLD_DATASET:1',
        ]);
        PerhutaniArea::create([
            'kph' => 'BANDUNG SELATAN',
            'petak' => 'KEEP-1',
            'source_key' => 'OTHER_DATASET:0',
        ]);
        $oldCacheVersion = $this->get('/')->viewData('perhutaniCacheVersion');
        $kmzPath = $this->temporaryPath();
        $this->writeSampleKmz($kmzPath, true);
        $upload = UploadedFile::fake()->createWithContent('update.kmz', File::get($kmzPath));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('settings-nav-link', false)
            ->assertDontSee('data-open-perhutani-upload', false)
            ->assertDontSee('id="perhutaniUploadDialog"', false)
            ->assertSee('BANDUNG UTARA');

        $this->postJson('/perhutani/upload', [
            'mode' => 'update',
            'kph' => 'BANDUNG UTARA',
            'file' => $upload,
        ])
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Berhasil mengimpor 2 petak dari update_BANDUNG_UTARA. Data KPH BANDUNG UTARA yang lama telah diganti.'
            );

        $this->assertDatabaseMissing('perhutani_areas', ['petak' => 'OLD-38A']);
        $this->assertDatabaseMissing('perhutani_areas', ['petak' => 'OLD-38B']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'BANDUNG SELATAN', 'petak' => 'KEEP-1']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'BANDUNG UTARA', 'petak' => '38A']);
        $this->assertDatabaseCount('perhutani_areas', 3);
        $this->assertNotSame($oldCacheVersion, $this->get('/')->viewData('perhutaniCacheVersion'));
    }

    public function test_perhutani_upload_rejects_non_kmz_files(): void
    {
        $this->postJson('/perhutani/upload', [
            'mode' => 'add',
            'kph' => 'BANDUNG UTARA',
            'file' => UploadedFile::fake()->createWithContent('boundaries.txt', 'not a KMZ'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }

    public function test_perhutani_upload_reports_invalid_kmz_contents_without_replacing_data(): void
    {
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => 'KEEP-38A',
            'source_key' => 'KEEP_DATASET:0',
        ]);

        $this->postJson('/perhutani/upload', [
            'mode' => 'update',
            'kph' => 'BANDUNG UTARA',
            'file' => UploadedFile::fake()->createWithContent('broken.kmz', 'not a zip archive'),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', fn ($message): bool => str_contains($message, 'kode ZIP'));

        $this->assertDatabaseHas('perhutani_areas', ['petak' => 'KEEP-38A']);
    }

    public function test_upload_uses_the_entered_kph_name_and_replaces_existing_parcels(): void
    {
        PerhutaniArea::create([
            'kph' => 'nama pilihan',
            'petak' => 'OLD-38A',
            'source_key' => 'OLD_DATASET:0',
        ]);
        PerhutaniArea::create([
            'kph' => 'BANTEN',
            'petak' => 'KEEP-BANTEN',
            'source_key' => 'KEEP_DATASET:1',
        ]);
        $kmzPath = $this->temporaryPath();
        $this->writeSampleKmz($kmzPath, true, 'BANDUNG UTARA');

        $this->postJson('/perhutani/upload', [
            'mode' => 'update',
            'kph' => 'NAMA PILIHAN',
            'file' => UploadedFile::fake()->createWithContent('mismatch.kmz', File::get($kmzPath)),
        ])
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Berhasil mengimpor 2 petak dari mismatch_NAMA_PILIHAN. Data KPH NAMA PILIHAN yang lama telah diganti.'
            );

        $this->assertDatabaseMissing('perhutani_areas', ['petak' => 'OLD-38A']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'NAMA PILIHAN', 'petak' => '38A']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'NAMA PILIHAN', 'petak' => '38B']);
        $this->assertDatabaseMissing('perhutani_areas', ['kph' => 'BANDUNG UTARA']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'BANTEN', 'petak' => 'KEEP-BANTEN']);
        $this->assertDatabaseCount('perhutani_areas', 3);
    }

    public function test_upload_requires_a_kph_name(): void
    {
        $this->postJson('/perhutani/upload', [
            'mode' => 'add',
            'file' => UploadedFile::fake()->createWithContent('boundaries.kmz', 'not a KMZ archive'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kph');
    }

    public function test_add_kph_requires_a_new_unique_name(): void
    {
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => 'KEEP-38A',
            'source_key' => 'KEEP_DATASET:0',
        ]);

        $this->postJson('/perhutani/upload', [
            'mode' => 'add',
            'kph' => ' bandung utara ',
            'file' => UploadedFile::fake()->createWithContent('boundaries.kmz', 'not a KMZ archive'),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nama KPH tersebut sudah ada. Gunakan fitur Update KPH.');

        $this->assertDatabaseHas('perhutani_areas', ['petak' => 'KEEP-38A']);
    }

    public function test_add_kph_from_kmz_uses_the_entered_name(): void
    {
        $kmzPath = $this->temporaryPath();
        $this->writeSampleKmz($kmzPath, true, 'NAMA DI FILE');

        $this->postJson('/perhutani/upload', [
            'mode' => 'add',
            'kph' => 'KPH BARU PILIHAN',
            'file' => UploadedFile::fake()->createWithContent('kph-baru.kmz', File::get($kmzPath)),
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil mengimpor 2 petak dari kph-baru_KPH_BARU_PILIHAN. Data KPH KPH BARU PILIHAN berhasil ditambahkan.');

        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'KPH BARU PILIHAN', 'petak' => '38A']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'KPH BARU PILIHAN', 'petak' => '38B']);
        $this->assertDatabaseMissing('perhutani_areas', ['kph' => 'NAMA DI FILE']);
    }

    public function test_authenticated_users_can_delete_selected_kph_and_its_parcels(): void
    {
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => '38A',
            'source_key' => 'BANDUNG:0',
        ]);
        PerhutaniArea::create([
            'kph' => 'BANDUNG UTARA',
            'petak' => '38B',
            'source_key' => 'BANDUNG:1',
        ]);
        PerhutaniArea::create([
            'kph' => 'BANTEN',
            'petak' => 'KEEP-1',
            'source_key' => 'BANTEN:0',
        ]);

        $this->deleteJson('/perhutani', ['kph' => 'BANDUNG UTARA'])
            ->assertOk()
            ->assertJsonPath('message', 'KPH BANDUNG UTARA berhasil dihapus beserta 2 petak.');

        $this->assertDatabaseMissing('perhutani_areas', ['kph' => 'BANDUNG UTARA']);
        $this->assertDatabaseHas('perhutani_areas', ['kph' => 'BANTEN', 'petak' => 'KEEP-1']);
    }

    public function test_delete_kph_requires_a_valid_existing_selection(): void
    {
        $this->deleteJson('/perhutani')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kph');

        $this->deleteJson('/perhutani', ['kph' => 'TIDAK ADA'])
            ->assertNotFound()
            ->assertJsonPath('message', 'KPH tidak ditemukan atau datanya sudah dihapus.');
    }

      public function test_perhutani_search_limits_large_result_sets_and_reports_total(): void
      {
        $geometry = json_encode([
          'type' => 'Polygon',
          'coordinates' => [[
            [107.6, -7.0],
            [107.61, -7.0],
            [107.61, -6.99],
            [107.6, -6.99],
            [107.6, -7.0],
          ]],
        ], JSON_THROW_ON_ERROR);

        for ($index = 1; $index <= 31; $index++) {
          PerhutaniArea::create([
            'kph' => 'KPH PENCARIAN',
            'petak' => 'PETAK-'.$index,
            'geometry' => $geometry,
          ]);
        }

        $this->getJson('/api/perhutani?search=KPH%20PENCARIAN')
          ->assertOk()
          ->assertJsonCount(30, 'features')
          ->assertJsonPath('total', 31)
          ->assertJsonPath('limited', true);
      }

    public function test_selected_kph_stream_returns_all_parcels_without_viewport_bounds(): void
    {
        foreach ([
            ['kph' => 'BANDUNG SELATAN', 'petak' => 'AREA-DEKAT', 'longitude' => 107.6, 'latitude' => -7.0],
            ['kph' => 'BANDUNG SELATAN', 'petak' => 'AREA-JAUH', 'longitude' => 110.0, 'latitude' => -8.0],
            ['kph' => 'BANDUNG UTARA', 'petak' => 'AREA-LAIN', 'longitude' => 107.7, 'latitude' => -7.1],
        ] as $area) {
            $longitude = $area['longitude'];
            $latitude = $area['latitude'];
            PerhutaniArea::create([
                'kph' => $area['kph'],
                'petak' => $area['petak'],
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [$longitude, $latitude],
                        [$longitude + 0.01, $latitude],
                        [$longitude + 0.01, $latitude + 0.01],
                        [$longitude, $latitude + 0.01],
                        [$longitude, $latitude],
                    ]],
                ], JSON_THROW_ON_ERROR),
                'min_longitude' => $longitude,
                'min_latitude' => $latitude,
                'max_longitude' => $longitude + 0.01,
                'max_latitude' => $latitude + 0.01,
            ]);
        }

        $response = $this->get('/api/perhutani?kph=BANDUNG%20SELATAN&stream=1&zoom=12');
        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');

        $features = array_map(
            fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            array_values(array_filter(explode("\n", $response->streamedContent())))
        );

        $this->assertSame(
            ['AREA-DEKAT', 'AREA-JAUH'],
            array_column(array_column($features, 'properties'), 'petak')
        );
    }

    public function test_viewport_can_be_filtered_to_multiple_kphs_from_selected_provinces(): void
    {
        foreach ([
            ['kph' => 'KPH JAWA TIMUR', 'petak' => 'JATIM-1', 'longitude' => 112.6, 'latitude' => -8.0],
            ['kph' => 'KPH JAWA TENGAH', 'petak' => 'JATENG-1', 'longitude' => 110.4, 'latitude' => -7.0],
            ['kph' => 'KPH LAIN', 'petak' => 'LAIN-1', 'longitude' => 108.0, 'latitude' => -7.0],
        ] as $area) {
            $longitude = $area['longitude'];
            $latitude = $area['latitude'];
            PerhutaniArea::create([
                'kph' => $area['kph'],
                'petak' => $area['petak'],
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [$longitude, $latitude],
                        [$longitude + 0.01, $latitude],
                        [$longitude + 0.01, $latitude + 0.01],
                        [$longitude, $latitude + 0.01],
                        [$longitude, $latitude],
                    ]],
                ], JSON_THROW_ON_ERROR),
                'min_longitude' => $longitude,
                'min_latitude' => $latitude,
                'max_longitude' => $longitude + 0.01,
                'max_latitude' => $latitude + 0.01,
            ]);
        }

        $response = $this->get('/api/perhutani?kphs%5B%5D=KPH%20JAWA%20TIMUR&kphs%5B%5D=KPH%20JAWA%20TENGAH&stream=1&zoom=12');
        $response->assertOk();
        $features = array_map(
            fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            array_values(array_filter(explode("\n", $response->streamedContent())))
        );

        $this->assertSame(
            ['JATIM-1', 'JATENG-1'],
            array_column(array_column($features, 'properties'), 'petak')
        );
    }

    public function test_map_filters_perhutani_by_multiple_selected_provinces(): void
    {
        PerhutaniArea::create([
            'kph' => 'KPH JAWA TIMUR',
            'min_longitude' => 112.626,
            'min_latitude' => -7.982,
            'max_longitude' => 112.634,
            'max_latitude' => -7.978,
        ]);
        PerhutaniArea::create([
            'kph' => 'KPH JAWA TENGAH',
            'min_longitude' => 110.412,
            'min_latitude' => -6.969,
            'max_longitude' => 110.420,
            'max_latitude' => -6.965,
        ]);

        $response = $this->get('/')->assertOk();
        $html = str_replace("\r\n", "\n", $response->getContent());
        $kphProvinceMap = $response->viewData('kphProvinceMap');

        $this->assertSame(['jawa_timur'], $kphProvinceMap['KPH JAWA TIMUR']);
        $this->assertSame(['jawa_tengah'], $kphProvinceMap['KPH JAWA TENGAH']);
        $this->assertStringContainsString('function getSelectedHotspotProvinceKeys()', $html);
        $this->assertStringContainsString('function getSelectedPerhutaniProvinceKeys()', $html);
        $this->assertStringContainsString('function getSelectedProvinceKeys(wrapperId)', $html);
        $this->assertStringContainsString("const value = document.getElementById(wrapperId)?.dataset.value;", $html);
        $this->assertStringContainsString(
            "initDropdown('dropdownProvinsi', 'toggleProvinsi', 'labelProvinsi'",
            $html
        );
        $this->assertStringContainsString("return getSelectedProvinceKeys('dropdownProvinsi');", $html);
        $this->assertStringContainsString('updateKabupatenOptions(provinces);', $html);
        $this->assertStringContainsString('updateKphOptions(provinces);', $html);
        $this->assertStringContainsString('const provinces = getSelectedHotspotProvinceKeys()', $html);
        $this->assertStringContainsString('const selectedProvinces = getSelectedPerhutaniProvinceKeys()', $html);
        $this->assertStringContainsString('focusedHotspotId ? [] : getSelectedHotspotProvinceKeys()', $html);
        $this->assertStringContainsString("params.set('periode', requestPeriod)", $html);
        $this->assertStringContainsString("selectedPeriod === '24'", $html);
        $this->assertStringContainsString('function applyCachedHotspotsImmediately()', $html);
        $this->assertStringContainsString('hotspotDatasetCache.get(cacheKey)', $html);
        $this->assertStringContainsString('return getKabupatenProvince(hotspot.kabupaten)', $html);
        $this->assertStringContainsString(
            "document.getElementById('filterTanggalDari')?.addEventListener('change', () => {",
            $html
        );
        $this->assertStringContainsString("params.append('provinsi[]', province)", $html);
        $this->assertStringContainsString('`${selectedNames.length} provinsi dipilih`', $html);
        $this->assertStringContainsString("params.append('kphs[]', kph)", $html);
        $this->assertStringContainsString(
            'Filter ini memengaruhi hotspot dan kawasan Perhutani.',
            $html
        );
        $this->assertStringNotContainsString('id="dropdownHotspotProvinsi"', $html);
        $this->assertStringNotContainsString('id="dropdownPerhutaniProvinsi"', $html);
        $this->assertLessThan(
            strpos($html, 'id="dropdownKph"'),
            strpos($html, 'id="dropdownProvinsi"')
        );
        $this->assertLessThan(
            strpos($html, 'id="dropdownBkph"'),
            strpos($html, 'id="dropdownKph"')
        );
        $this->assertLessThan(
            strpos($html, 'id="dropdownPetak"'),
            strpos($html, 'id="dropdownBkph"')
        );
    }

    public function test_selected_kph_map_keeps_its_full_layer_when_the_map_moves(): void
    {
        $html = str_replace("\r\n", "\n", $this->get('/')->assertOk()->getContent());

        $this->assertStringContainsString('monitoring-kebakaran:data-changed', $html);
        $this->assertStringContainsString('function loadSelectedPerhutaniKph(kph, bkph, petak, selectionKey)', $html);
        $this->assertStringContainsString("stream: '1',\n                kph,\n                zoom: '12',", $html);
        $this->assertStringContainsString("if (bkph) params.set('bkph', bkph);", $html);
        $this->assertStringContainsString("if (petak) params.set('petak', petak);", $html);
        $this->assertStringContainsString('const showDetails = Boolean(activePerhutaniKph) || map.getZoom() >= 10;', $html);
        $this->assertStringContainsString('const showOverview = !activePerhutaniBkph;', $html);
        $this->assertStringContainsString('&& (index === 0 ? showOverview : showDetails);', $html);
        $this->assertStringContainsString('perhutaniLoadedFullSelection === selectionKey', $html);
        $this->assertStringContainsString('fitPerhutaniSelection(layer, bkph, petak);', $html);
        $this->assertStringContainsString(
            'void loadSelectedPerhutaniKph(activePerhutaniKph, activePerhutaniBkph, activePerhutaniPetak, selectionKey);',
            $html
        );
        $this->assertStringContainsString('|| nextBkph !== activePerhutaniBkph', $html);
        $this->assertStringContainsString('|| nextPetak !== activePerhutaniPetak;', $html);
    }

    public function test_perhutani_overview_is_rendered_in_faded_batches_while_streaming(): void
    {
        $html = str_replace("\r\n", "\n", $this->get('/')->assertOk()->getContent());

        $this->assertStringContainsString('function createPerhutaniOverviewLineLayer(style, lines, animate = false)', $html);
        $this->assertStringContainsString('requestAnimationFrame(updateOpacity)', $html);
        $this->assertStringContainsString('replacePerhutaniOverviewLayers(new Map(cachedEntries), true);', $html);
        $this->assertStringContainsString('const pendingByKph = new Map(kphNames.map(kph => [kph, new Map()]));', $html);
        $this->assertStringContainsString('if (pendingLineCount >= 250) flushOverviewBatch();', $html);
        $this->assertStringContainsString('createPerhutaniOverviewLineLayer(style, style.lines, true)', $html);
        $this->assertStringContainsString('Menampilkan kawasan bertahap:', $html);
    }

    public function test_main_map_exposes_the_perhutani_parcel_overlay(): void
    {
        foreach (['38A', '38B'] as $petak) {
            PerhutaniArea::create([
                'kph' => 'BANDUNG UTARA',
                'petak' => $petak,
                'geometry' => json_encode(['type' => 'Polygon', 'coordinates' => []]),
                'min_longitude' => 107.6,
                'min_latitude' => -7.1,
                'max_longitude' => 107.7,
                'max_latitude' => -6.9,
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('layersControl.addOverlay(perhutaniLayer', false)
            ->assertSee('Kawasan Perhutani', false)
            ->assertSee('Informasi penting &amp; detail', false)
            ->assertSee('bukan konfirmasi kebakaran aktif', false)
            ->assertSee('bukan hasil pengecekan petugas di lapangan', false)
            ->assertDontSee('Pemetaan otomatis gagal', false)
            ->assertSee('Kawasan Non-Perhutani', false)
            ->assertSee('L.layerGroup().addTo(map)', false)
            ->assertSee('loadPerhutaniLayer();', false)
            ->assertSee('dropdownKph', false)
            ->assertSee('Semua KPH', false)
            ->assertSee('BANDUNG UTARA', false)
            ->assertSee('2 petak', false)
            ->assertSee('const PerhutaniCanvasRenderer = L.Canvas.extend', false)
            ->assertSee("this._ctx.fillText(String(label), point.x, point.y)", false)
            ->assertSee('window.WebSocket = new Proxy(NativeWebSocket', false)
            ->assertSee('window.closeMapWebSockets = () => sockets.forEach', false)
            ->assertSee("map.on('click', event => {", false)
            ->assertSee('function identifyPerhutaniLocally(latlng)', false)
            ->assertSee('schedulePerhutaniIdentifyIndex()', false)
            ->assertSee('if (map.getZoom() < 10 || perhutaniIndexBuilding', false)
            ->assertSee('perhutaniIdentifyIndex.push({ feature, bounds })', false)
            ->assertSee('interactive: false', false)
            ->assertSee('perhutaniDataLoaded || perhutaniLoadPromise', false)
            ->assertSee("kph: currentKph", false)
            ->assertSee("stream: '1'", false)
            ->assertSee('zoom: String(map.getZoom())', false)
            ->assertSee('offset += renderBatchSize', false)
            ->assertSee('kphNames.map(async kphName => [kphName, await readPerhutaniCache(kphName)])', false)
            ->assertSee('await renderBatch(kphName, features, 5000)', false)
            ->assertSee("Math.min(batchSize, 600)", false)
            ->assertSee("prefers-reduced-motion: reduce", false)
            ->assertSee('await restorePerhutaniSnapshot()', false)
            ->assertSee('L.imageOverlay(perhutaniSnapshotObjectUrl, snapshot.bounds', false)
            ->assertSee('void writePerhutaniSnapshot()', false)
            ->assertSee('perhutaniSnapshotLayer', false)
            ->assertSee('perhutaniLayersByKph.forEach', false)
            ->assertSee("indexedDB.open('monitoring-kebakaran-cache', 1)", false)
            ->assertSee('await writePerhutaniCache(currentKph, features)', false)
            ->assertSee('perhutani-v2-', false)
            ->assertSee("window.addEventListener('pagehide'", false)
            ->assertSee("window.addEventListener('pageshow'", false)
            ->assertSee("dashboardNavigationLink?.addEventListener('click', () => {", false)
            ->assertSee('`${perhutaniCacheKey}:${encodeURIComponent(kphName)}`', false)
            ->assertSee('missingKphNames.push(kphName)', false)
            ->assertDontSee('perhutaniLayer.clearLayers()', false)
            ->assertDontSee("map.on('zoomend moveend'", false)
            ->assertSee("map.createPane('perhutaniPane')", false)
            ->assertSee("map.createPane('kabupatenClickPane')", false)
            ->assertSee("pane: 'kabupatenClickPane'", false)
            ->assertSee('Boolean(activePerhutaniKph) || map.getZoom() >= 10', false)
            ->assertSee("style.zIndex = perhutaniAboveDistricts ? '470' : '450'", false)
            ->assertSee('suppressPerhutaniMapClick = true', false)
            ->assertSee('suppressPerhutaniMapClick || event.layer', false)
            ->assertSee('const feature = identifyPerhutaniLocally(event.latlng)', false)
            ->assertSee("pane: 'perhutaniPane'", false)
            ->assertSee('function focusKph(kph)', false)
            ->assertSee('Memuat KPH ${currentKph}:', false)
            ->assertSee('L.popup()', false)
            ->assertSee('function perhutaniPopupContent(props)', false)
            ->assertSee('function makeSearchResultPinIcon()', false)
            ->assertSee('L.marker(bounds.getCenter()', false)
            ->assertSee('Hasil pencarian: ${resultName}', false)
            ->assertSee('id="coordinateSearchToggle"', false)
            ->assertSee('id="coordinateSearchForm" role="search" hidden', false)
            ->assertSee('coordinateSearchClose', false)
            ->assertSee('function setSearchOpen(isOpen)', false)
            ->assertSee('if (!map.hasLayer(perhutaniLayer) || suppressPerhutaniMapClick || event.layer) return;', false)
            ->assertSee('this._map.getZoom() < 10', false)
            ->assertSee('Perbesar peta hingga level 10', false)
            ->assertDontSee('!activePerhutaniKph || this._map.getZoom() < 10', false)
            ->assertSee('Klik bagian dalam batas petak.', false)
            ->assertSee('props._KML_LINE_COLOR', false)
            ->assertSee('Kesatuan Pemangkuan Hutan: wilayah pengelolaan hutan Perhutani.', false)
            ->assertSee('Visible Infrared Imaging Radiometer Suite', false)
            ->assertSee('Level api 3 (level tertinggi)', false)
            ->assertSee('FRP minimal', false)
            ->assertSee('h.fire_level', false)
            ->assertSee('h.reliability', false)
            ->assertSee('const metricCards = (isHimawari', false)
            ->assertSee("infoTerm('FRP', 'Fire Radiative Power atau daya radiasi api.')", false)
            ->assertSee('hotspot-popup-grid', false)
            ->assertSee('Status indikasi</span>', false)
            ->assertSee('class="hotspot-popup-status-value"', false)
            ->assertSee('width: 300px !important', false)
            ->assertSee('max-height: min(64vh, 480px)', false)
            ->assertSee('overflow-y: auto', false)
            ->assertSee('overflow: hidden', false)
            ->assertSee('hotspot-popup-status-dot', false)
            ->assertSee('hotspot-popup-location-row', false)
            ->assertSee('Koordinat ${escapeHtml(h.latitude)}, ${escapeHtml(h.longitude)}', false)
            ->assertSee('<details class="hotspot-popup-details hotspot-popup-disclosure">', false)
            ->assertSee('<summary>Informasi penting &amp; detail</summary>', false)
            ->assertSee('<summary>Dasar penentuan status</summary>', false)
            ->assertSee('const locationRowsHtml =', false)
            ->assertSee("['KPH', h.kph]", false)
            ->assertSee("['BKPH', h.bkph]", false)
            ->assertSee("['RPH', h.rph]", false)
            ->assertSee("['Petak', h.petak]", false)
            ->assertSee("label: 'Sensor satelit'", false)
            ->assertSee("['Kawasan', kawasanText]", false)
            ->assertSee('/api/hotspots/snapshot', false)
            ->assertSee('window.setInterval(refreshHeaderTimes, 60 * 1000)', false)
            ->assertSee("['Lokasi', formatLocationLabel(h)]", false)
            ->assertDontSee("['ID hotspot', `#\${h.id}`]", false)
            ->assertDontSee("['Satelit', formatSatelliteName(h.satellite)", false)
            ->assertSee('const criteriaDisclosureHtml =', false)
            ->assertSee('${detailsHtml}', false)
            ->assertSee('${criteriaDisclosureHtml}', false)
            ->assertSee('new URLSearchParams(window.location.search).get(\'hotspot\')', false)
            ->assertSee('hotspot=${encodeURIComponent(focusedHotspotId)}&limit=1', false)
            ->assertSee('Tampilkan semua hotspot', false)
            ->assertSee('const targetZoom = 12', false)
            ->assertSee("map.once('moveend', () => selectedMarker.openPopup())", false)
            ->assertSee('map.flyTo(targetCenter, targetZoom', false)
            ->assertSee('selectedMarker.openPopup()', false)
            ->assertSee('data-value="realtime">Realtime</div>', false)
            ->assertSee('periode === \'realtime\'', false)
            ->assertSee('class="status-legend-icon"', false)
            ->assertSee('viewBox="0 0 24 30"', false)
            ->assertSee('stroke="#15803d"', false)
            ->assertSee('Kawasan Perhutani', false)
            ->assertSee('Garis pinggir hijau menandakan hotspot berada di dalam kawasan Perhutani.', false)
            ->assertSee('class="loading-fire"', false)
            ->assertSee('id="loadingText"', false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee('const isForest = !!h.is_perhutani', false)
            ->assertSee("const kawasanText = isForest", false)
            ->assertSee("? 'Kawasan Perhutani'", false)
            ->assertSee(": 'Kawasan Non-Perhutani'", false)
            ->assertDontSee('areaClassificationLabels', false)
            ->assertDontSee('industrial:', false)
            ->assertSee('Dasar penentuan status', false)
            ->assertSee('Reliability (keandalan deteksi) minimal 5', false)
            ->assertSee('Confidence minimal 80%', false)
            ->assertSee('Confidence di bawah 60%', false)
            ->assertSee('sensor AHI (Advanced Himawari Imager)', false)
            ->assertSee('produk L2 WLF JAXA P-Tree', false)
            ->assertDontSee('statusBasis', false)
            ->assertDontSee('>i</span>', false);

    }

    public function test_map_period_filter_defaults_to_24_hours_without_realtime_option(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="dropdownPeriode" data-value="24"', false)
            ->assertSee('id="labelPeriode">24 Jam Terakhir</span>', false)
            ->assertDontSee('data-value="realtime"', false)
            ->assertSee('else if (detectedAt < periodStart)', false)
            ->assertSee("if (!focusedHotspotId) hotspotsById.clear();", false)
            ->assertSee('const hotspotDatasetCache = new Map();', false)
            ->assertSee('map.removeLayer(markerLayer);', false)
            ->assertSee('nextMarkerLayer.addTo(map);', false)
            ->assertSee("if (requestId !== hotspotLoadRequestId) return;", false)
            ->assertSee("hotspotDatasetCache.has(datasetKey)", false)
            ->assertSee('loadInitialHotspots();', false)
            ->assertSee(".listen('.hotspot.created'", false)
            ->assertDontSee(".listen('.hotspot.snapshot.updated'", false)
            ->assertDontSee('periode=realtime&limit=1000', false);
    }

    private function temporaryPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'perhutani-');
        $this->temporaryFiles[] = $path;

        return $path;
    }

    private function writeSampleKmz(
        string $path,
        bool $includeKphOnEveryPlacemark = false,
        string $kphName = 'BANDUNG UTARA'
    ): void
    {
        $kml = <<<'KML'
<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <Style id="area1">
      <LineStyle><color>FF00FF00</color><width>1</width></LineStyle>
    </Style>
    <Style id="area2">
      <LineStyle><color>FF0000FF</color><width>1</width></LineStyle>
    </Style>
    <Placemark>
      <name>38A</name>
      <styleUrl>#area1</styleUrl>
      <description><![CDATA[<B>KPH</B> = BANDUNG UTARA<BR><B>BKPH</B> = MANGLAYANG BARAT<BR><B>RPH</B> = UJUNG BERUNG<BR><B>DESA</B> = CILENGKRANG<BR><B>JENIS_TANA</B> = RIMBA CAMPUR]]></description>
      <MultiGeometry>
        <Point><coordinates>107.65,-7.0,0</coordinates></Point>
        <Polygon>
          <outerBoundaryIs><LinearRing><coordinates>
            107.6,-7.1,0 107.7,-7.1,0 107.7,-6.9,0 107.6,-6.9,0 107.6,-7.1,0
          </coordinates></LinearRing></outerBoundaryIs>
        </Polygon>
      </MultiGeometry>
    </Placemark>
    <Placemark>
      <name>38B</name>
      <styleUrl>#area2</styleUrl>
      <Polygon>
        <outerBoundaryIs><LinearRing><coordinates>
          107.7,-7.1,0 107.8,-7.1,0 107.8,-6.9,0 107.7,-6.9,0 107.7,-7.1,0
        </coordinates></LinearRing></outerBoundaryIs>
      </Polygon>
    </Placemark>
  </Document>
</kml>
KML;

        if ($includeKphOnEveryPlacemark) {
            $kml = str_replace(
                '<name>38B</name>',
                "<name>38B</name>\n      <description><![CDATA[<B>KPH</B> = BANDUNG UTARA]]></description>",
                $kml
            );
        }
        $kml = str_replace('BANDUNG UTARA', $kphName, $kml);

        $archive = new ZipArchive();
        $this->assertSame(true, $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $archive->addFromString('doc.kml', $kml);
        $archive->close();
    }
}
