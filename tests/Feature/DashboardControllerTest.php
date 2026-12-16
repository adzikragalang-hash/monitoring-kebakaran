<?php

namespace Tests\Feature;

use App\Models\FirmsFetchLog;
use App\Models\Hotspot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(new User(['name' => 'Test User', 'email' => 'test@example.com']));

        Schema::create('hotspots', function (Blueprint $table) {
            $table->id();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->dateTime('detected_at');
            $table->dateTime('fetched_at')->nullable();
            $table->string('satellite')->nullable();
            $table->string('instrument')->nullable();
            $table->float('confidence')->nullable();
            $table->float('brightness')->nullable();
            $table->float('frp')->nullable();
            $table->string('status')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('desa')->nullable();
            $table->boolean('is_perhutani')->default(false);
            $table->string('area_category')->nullable();
            $table->string('kph')->nullable();
            $table->string('bkph')->nullable();
            $table->string('rph')->nullable();
            $table->string('petak')->nullable();
            $table->timestamps();
        });

        Schema::create('firms_fetch_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source')->nullable();
            $table->unsignedInteger('days')->default(1);
            $table->string('status')->default('success');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->dateTime('fetched_at')->nullable();
            $table->timestamps();
        });
        Schema::create('hotspot_realtime_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 100);
            $table->unsignedBigInteger('hotspot_id');
            $table->unique(['provider', 'hotspot_id']);
        });

        Hotspot::create([
            'latitude' => -6.914700,
            'longitude' => 107.609800,
            'detected_at' => now()->subHour(),
            'fetched_at' => now()->subMinutes(5),
            'satellite' => 'N20',
            'instrument' => 'VIIRS',
            'confidence' => 80,
            'frp' => 20,
            'status' => 'indikasi_kebakaran',
            'kabupaten' => 'Bandung',
            'kph' => 'BANDUNG UTARA',
            'kecamatan' => 'Cibeunying Kaler',
            'desa' => 'Sumur Bandung',
        ]);

        Hotspot::create([
            'latitude' => -7.200000,
            'longitude' => 108.000000,
            'detected_at' => now()->subHours(2),
            'fetched_at' => now()->subMinutes(10),
            'satellite' => 'SNPP',
            'instrument' => 'VIIRS',
            'confidence' => 75,
            'frp' => 14,
            'status' => 'terdeteksi',
            'kabupaten' => 'Cirebon',
            'kph' => 'KPH CIAMIS',
            'kecamatan' => 'Kejaksan',
            'desa' => 'Kesenden',
        ]);

        Hotspot::create([
            'latitude' => -6.200000,
            'longitude' => 106.816000,
            'detected_at' => now()->subMinutes(30),
            'fetched_at' => now()->subMinutes(15),
            'satellite' => 'N20',
            'instrument' => 'VIIRS',
            'confidence' => 85,
            'frp' => 22,
            'status' => 'potensi_tinggi',
            'kabupaten' => 'Jakarta Pusat',
            'kecamatan' => 'Tanah Abang',
            'desa' => 'Kebon Melati',
        ]);

        Hotspot::create([
            'latitude' => -6.300000,
            'longitude' => 105.900000,
            'detected_at' => now()->subMinutes(20),
            'fetched_at' => now()->subMinutes(10),
            'satellite' => 'Himawari-9',
            'instrument' => 'AHI',
            'confidence' => 85,
            'frp' => 22,
            'status' => 'potensi_tinggi',
            'kabupaten' => 'Pandeglang',
            'kph' => 'KPH BANTEN',
            'kecamatan' => 'Cadasari',
            'desa' => 'Cadasari',
        ]);
    }

    public function test_dashboard_includes_hotspots_in_west_java_and_banten_but_excludes_jakarta(): void
    {
        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('MW (megawatt)', false)
            ->assertSee('monitoring-kebakaran:data-changed', false)
            ->assertSee('id="mapNavigationLink"', false)
            ->assertSee('href="/" id="mapNavigationLink"', false)
            ->assertSee('action="/logout"', false)
            ->assertSee('>Keluar</button>', false)
            ->assertDontSee('window.history.back()', false)
            ->assertSee('id="hotspotSearchInput"', false)
            ->assertSee('placeholder="Cari di semua kolom..."', false)
            ->assertSee('id="kabupatenSelect"', false)
            ->assertSee('Semua Kabupaten')
            ->assertDontSee('hotspotSearchColumn', false)
            ->assertSee('filterHotspotTable()', false)
            ->assertSee('Koordinat')
            ->assertSee('Kawasan')
            ->assertDontSee('<th>Desa</th>', false)
            ->assertSee('Waktu deteksi')
            ->assertSee('Masuk sistem')
            ->assertDontSee('Tersedia dari penyedia')
            ->assertSee('sensor AHI (Advanced Himawari Imager)', false)
            ->assertSee('produk L2 WLF JAXA P-Tree', false)
            ->assertSee('Tingkat keyakinan sumber terhadap deteksi panas', false)
            ->assertSee('Unduh PDF')
            ->assertSee('Unduh Excel')
            ->assertSee('data-map-url="'.route('peta', ['hotspot' => Hotspot::query()->firstOrFail()->id]).'"', false)
            ->assertSee('Klik baris hotspot untuk melihat titik tersebut di peta.');
        $response->assertSee('<th>Provinsi</th>', false);
        $this->assertEquals(3, $response->viewData('totalHotspot'));
        $this->assertEquals(3, $response->viewData('hariIni'));
        $this->assertTrue($response->viewData('hotspotTerbaru')->contains('kabupaten', 'Pandeglang'));
        $this->assertCount(35, $response->viewData('kabupatenOptions'));
        $this->assertContains('Kota Tangerang Selatan', $response->viewData('kabupatenOptions')->all());
    }

    public function test_dashboard_filters_table_by_selected_kabupaten(): void
    {
        $response = $this->get('/dashboard?kabupaten=Bandung');

        $response->assertOk()
            ->assertSee('id="kabupatenSelect"', false)
            ->assertSee('value="Bandung" selected', false);

        $this->assertSame('Bandung', $response->viewData('selectedKabupaten'));
        $this->assertCount(1, $response->viewData('hotspotTerbaru'));
        $this->assertSame('Bandung', $response->viewData('hotspotTerbaru')->first()->kabupaten);

        $cityAlias = $this->get('/dashboard?kabupaten='.urlencode('Kota Bandung'));
        $cityAlias->assertOk();
        $this->assertCount(1, $cityAlias->viewData('hotspotTerbaru'));
        $this->assertSame('Bandung', $cityAlias->viewData('hotspotTerbaru')->first()->kabupaten);

        $export = $this->get('/dashboard/export/excel?periode=24&kabupaten=Bandung');
        $export->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'kabupaten-export-');
        try {
            file_put_contents($temporaryFile, $export->streamedContent());
            $values = IOFactory::load($temporaryFile)->getActiveSheet()->toArray();
            $exportedRows = json_encode($values, JSON_THROW_ON_ERROR);

            $this->assertStringContainsString('Bandung', $exportedRows);
            $this->assertStringNotContainsString('Pandeglang', $exportedRows);
            $this->assertStringNotContainsString('Cirebon', $exportedRows);
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_dashboard_filters_table_and_exports_by_selected_kph(): void
    {
        $response = $this->get('/dashboard?kph=BANDUNG%20UTARA');

        $response->assertOk()
            ->assertSee('id="kphSelect"', false)
            ->assertSee('value="BANDUNG UTARA" selected', false);
        $this->assertSame('BANDUNG UTARA', $response->viewData('selectedKph'));
        $this->assertCount(1, $response->viewData('hotspotTerbaru'));
        $this->assertSame('BANDUNG UTARA', $response->viewData('hotspotTerbaru')->first()->kph);

        $export = $this->get('/dashboard/export/excel?periode=24&kph=BANDUNG%20UTARA');
        $export->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'kph-export-');
        try {
            file_put_contents($temporaryFile, $export->streamedContent());
            $exportedRows = json_encode(
                IOFactory::load($temporaryFile)->getActiveSheet()->toArray(),
                JSON_THROW_ON_ERROR
            );

            $this->assertStringContainsString('Bandung', $exportedRows);
            $this->assertStringNotContainsString('Cirebon', $exportedRows);
            $this->assertStringNotContainsString('Pandeglang', $exportedRows);
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_dashboard_province_filter_limits_hotspots_and_kabupaten_options(): void
    {
        $jawaBarat = $this->get('/dashboard?provinsi=jawa_barat');
        $jawaBarat->assertOk()
            ->assertSee('id="provinceSelect"', false)
            ->assertSee('value="jawa_barat" selected', false);
        $this->assertSame('jawa_barat', $jawaBarat->viewData('selectedProvince'));
        $this->assertCount(2, $jawaBarat->viewData('hotspotTerbaru'));
        $this->assertCount(27, $jawaBarat->viewData('kabupatenOptions'));
        $this->assertContains('Bandung', $jawaBarat->viewData('kabupatenOptions')->all());
        $this->assertContains('Cirebon', $jawaBarat->viewData('kabupatenOptions')->all());
        $this->assertNotContains('Pandeglang', $jawaBarat->viewData('kabupatenOptions')->all());

        $banten = $this->get('/dashboard?provinsi=banten');
        $banten->assertOk();
        $this->assertSame('banten', $banten->viewData('selectedProvince'));
        $this->assertCount(1, $banten->viewData('hotspotTerbaru'));
        $this->assertCount(8, $banten->viewData('kabupatenOptions'));
        $this->assertSame('Pandeglang', $banten->viewData('hotspotTerbaru')->first()->kabupaten);
        $this->assertContains('Kota Cilegon', $banten->viewData('kabupatenOptions')->all());

        $dependentKabupaten = $this->get('/dashboard?provinsi=banten&kabupaten=Bandung');
        $dependentKabupaten->assertOk();
        $this->assertCount(0, $dependentKabupaten->viewData('hotspotTerbaru'));

        $export = $this->get('/dashboard/export/excel?periode=24&provinsi=jawa_barat');
        $export->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'province-export-');
        try {
            file_put_contents($temporaryFile, $export->streamedContent());
            $exportedRows = json_encode(
                IOFactory::load($temporaryFile)->getActiveSheet()->toArray(),
                JSON_THROW_ON_ERROR
            );

            $this->assertStringContainsString('Bandung', $exportedRows);
            $this->assertStringContainsString('Cirebon', $exportedRows);
            $this->assertStringNotContainsString('Pandeglang', $exportedRows);
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_dashboard_uses_active_settings_for_new_provinces_without_deleting_disabled_history(): void
    {
        Schema::table('hotspots', function (Blueprint $table): void {
            $table->string('provinsi')->nullable();
        });
        Schema::create('monitoring_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('province', 120)->unique();
            $table->boolean('monitoring_enabled')->default(false);
            $table->boolean('telegram_enabled')->default(false);
            $table->timestamps();
        });
        DB::table('monitoring_regions')->insert([
            'province' => 'Bali',
            'monitoring_enabled' => true,
            'telegram_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Hotspot::create([
            'latitude' => -8.409500,
            'longitude' => 115.188900,
            'detected_at' => now()->subMinutes(20),
            'fetched_at' => now()->subMinutes(10),
            'satellite' => 'N20',
            'instrument' => 'VIIRS',
            'confidence' => 80,
            'frp' => 20,
            'status' => 'terdeteksi',
            'kabupaten' => 'Badung',
            'provinsi' => 'Bali',
        ]);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $this->assertSame(['bali' => 'Bali'], $response->viewData('provinceOptions'));
        $this->assertCount(1, $response->viewData('hotspotTerbaru'));
        $this->assertSame('Bali', $response->viewData('hotspotTerbaru')->first()->provinsi);
        $this->assertSame(5, Hotspot::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('data-value="bali">Bali</div>', false);
        $this->getJson('/api/hotspots?provinsi=bali&limit=1000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.provinsi', 'Bali');

        $export = $this->get('/dashboard/export/excel?periode=24&provinsi=bali');
        $export->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'active-province-export-');
        try {
            file_put_contents($temporaryFile, $export->streamedContent());
            $exportedRows = json_encode(
                IOFactory::load($temporaryFile)->getActiveSheet()->toArray(),
                JSON_THROW_ON_ERROR
            );

            $this->assertStringContainsString('Bali', $exportedRows);
            $this->assertStringNotContainsString('Bandung', $exportedRows);
            $this->assertStringNotContainsString('Pandeglang', $exportedRows);
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_dashboard_filters_by_perhutani_and_non_perhutani_areas(): void
    {
        Hotspot::query()->where('kabupaten', 'Bandung')->update([
            'is_perhutani' => true,
        ]);

        $defaultResponse = $this->get('/dashboard');
        $defaultResponse->assertOk()
            ->assertSee('Semua kawasan')
            ->assertSee('Kawasan Perhutani')
            ->assertSee('Kawasan Non-Perhutani');
        $this->assertSame('', $defaultResponse->viewData('selectedKawasan'));
        $this->assertCount(3, $defaultResponse->viewData('hotspotTerbaru'));

        $perhutaniResponse = $this->get('/dashboard?kawasan=perhutani');
        $perhutaniResponse->assertOk();
        $this->assertSame('perhutani', $perhutaniResponse->viewData('selectedKawasan'));
        $this->assertCount(1, $perhutaniResponse->viewData('hotspotTerbaru'));
        $this->assertTrue($perhutaniResponse->viewData('hotspotTerbaru')->first()->is_perhutani);

        $nonPerhutaniResponse = $this->get('/dashboard?kawasan=non_perhutani');
        $nonPerhutaniResponse->assertOk();
        $this->assertCount(2, $nonPerhutaniResponse->viewData('hotspotTerbaru'));
        $this->assertFalse($nonPerhutaniResponse->viewData('hotspotTerbaru')->first()->is_perhutani);

        $export = $this->get('/dashboard/export/excel?periode=24&kawasan=perhutani');
        $export->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'perhutani-export-');
        try {
            file_put_contents($temporaryFile, $export->streamedContent());
            $exportedRows = json_encode(
                IOFactory::load($temporaryFile)->getActiveSheet()->toArray(),
                JSON_THROW_ON_ERROR
            );

            $this->assertStringContainsString('Bandung', $exportedRows);
            $this->assertStringNotContainsString('Cirebon', $exportedRows);
            $this->assertStringNotContainsString('Pandeglang', $exportedRows);
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_dashboard_kph_filter_includes_areas_without_hotspots(): void
    {
        Schema::create('perhutani_areas', function (Blueprint $table) {
            $table->id();
            $table->string('kph')->nullable();
        });
        $kphNames = [
            'BANDUNG SELATAN',
            'BANDUNG UTARA',
            'BANTEN',
            'BOGOR',
            'CIAMIS',
            'CIANJUR',
            'GARUT',
            'INDRAMAYU',
            'KUNINGAN',
            'MAJALENGKA',
            'PURWAKARTA',
            'SUKABUMI',
            'SUMEDANG',
            'TASIKMALAYA',
        ];
        foreach ($kphNames as $kph) {
            DB::table('perhutani_areas')->insert(['kph' => $kph]);
        }

        $response = $this->get('/dashboard');

        $response->assertOk()
            ->assertSee('BANDUNG SELATAN')
            ->assertSee('TASIKMALAYA')
            ->assertDontSee('data-parcel-count', false);

        $this->assertCount(14, $response->viewData('kphOptions'));
    }

    public function test_dashboard_groups_repeated_himawari_detections_without_removing_observations(): void
    {
        foreach ([58, 49, 38, 4, 0] as $minutesAgo) {
            Hotspot::create([
                'latitude' => -6.340000,
                'longitude' => 107.340000,
                'detected_at' => now()->subMinutes($minutesAgo),
                'fetched_at' => now(),
                'satellite' => 'Himawari-9',
                'instrument' => 'AHI',
                'frp' => 32.5 + $minutesAgo,
                'status' => 'indikasi_kebakaran',
                'kabupaten' => 'Karawang',
                'kecamatan' => 'Karawang Timur',
                'desa' => 'Karawang Timur',
            ]);
        }

        $response = $this->get('/dashboard');

        $response->assertOk();
        $rows = $response->viewData('hotspotTerbaru');
        $group = $rows->first(fn (Hotspot $hotspot): bool => (float) $hotspot->latitude === -6.34
            && (float) $hotspot->longitude === 107.34);

        $this->assertNotNull($group);
        $this->assertSame(5, $group->observation_count);
        $this->assertCount(5, $group->observation_history);
        $this->assertSame(5, Hotspot::where('satellite', 'Himawari-9')
            ->where('latitude', -6.34)
            ->where('longitude', 107.34)
            ->count());
        $response->assertSee('5 deteksi dalam 1 jam');
    }

    public function test_dashboard_groups_same_minute_duplicates_and_uses_created_at_for_missing_fetch_time(): void
    {
        $detectedAt = now()->subMinutes(20)->startOfMinute()->addSeconds(5);
        $systemEnteredAt = now()->subMinutes(3)->startOfMinute()->addSeconds(12);
        $hotspots = collect();

        foreach ([$detectedAt, $detectedAt->copy()->addSeconds(20)] as $observationTime) {
            $hotspot = Hotspot::create([
                'latitude' => -6.340001,
                'longitude' => 107.340001,
                'detected_at' => $observationTime,
                'fetched_at' => null,
                'satellite' => 'N20',
                'instrument' => 'VIIRS',
                'confidence' => 80,
                'frp' => 12,
                'status' => 'indikasi_kebakaran',
                'kabupaten' => 'Karawang',
            ]);
            $hotspot->created_at = $systemEnteredAt;
            $hotspot->save();
            $hotspots->push($hotspot);
        }

        $response = $this->get('/dashboard');
        $rows = $response->viewData('hotspotTerbaru');
        $group = $rows->first(fn (Hotspot $hotspot): bool => (float) $hotspot->latitude === -6.340001
            && (float) $hotspot->longitude === 107.340001);

        $response->assertOk()
            ->assertSee('2 data pada menit yang sama')
            ->assertSee($systemEnteredAt->format('d M Y H:i:s').' WIB');
        $this->assertNotNull($group);
        $this->assertSame(2, $group->observation_count);
        $this->assertCount(2, $group->observation_history);
        $this->assertSame(2, $hotspots->count());
    }

    public function test_dashboard_labels_perhutani_hotspots_as_kawasan_perhutani(): void
    {
        Hotspot::query()->where('kabupaten', 'Bandung')->update([
            'is_perhutani' => true,
            'area_category' => 'forest',
        ]);
        Hotspot::query()->where('kabupaten', 'Cirebon')->update([
            'area_category' => 'industrial',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Kawasan Perhutani')
            ->assertSee('Kawasan Non-Perhutani')
            ->assertSee('refreshDashboardTimestamps()', false)
            ->assertSee('window.setInterval(refreshDashboardTimestamps, 60 * 1000)', false)
            ->assertDontSee('>Hutan Perhutani</span>', false);

        $this->assertSame(
            'Kawasan Non-Perhutani',
            Hotspot::query()->where('kabupaten', 'Cirebon')->first()->areaLabel()
        );
    }

    public function test_dashboard_can_download_a_pdf_report_for_the_selected_period(): void
    {
        $response = $this->get('/dashboard/export/pdf?periode=24');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeaderContains('content-disposition', '.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_dashboard_can_download_an_excel_report_filtered_by_custom_dates(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-16 12:00:00', 'Asia/Jakarta'));
        try {
            Hotspot::query()->where('kabupaten', 'Bandung')->update([
                'detected_at' => '2026-10-14 10:00:00',
            ]);

            $dashboard = $this->get('/dashboard?periode=custom&from=2026-10-15&until=2026-10-16');
            $dashboard->assertOk();
            $this->assertFalse($dashboard->viewData('hotspotTerbaru')->contains('kabupaten', 'Bandung'));

            $response = $this->get('/dashboard/export/excel?periode=custom&from=2026-10-15&until=2026-10-16');
            $response->assertOk()
                ->assertHeader(
                    'content-type',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                )
                ->assertHeaderContains('content-disposition', '.xlsx');

            $temporaryFile = tempnam(sys_get_temp_dir(), 'hotspot-export-');
            try {
                file_put_contents($temporaryFile, $response->streamedContent());
                $headers = IOFactory::load($temporaryFile)->getActiveSheet()->rangeToArray('A1:M1')[0];

                $this->assertSame('Waktu deteksi', $headers[1]);
                $this->assertSame('Masuk sistem', $headers[2]);
                $this->assertSame('Koordinat', $headers[3]);
                $this->assertSame('Provinsi', $headers[7]);
                $this->assertNotContains('Tersedia dari penyedia', $headers);
            } finally {
                if (is_file($temporaryFile)) {
                    unlink($temporaryFile);
                }
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_and_excel_export_exclude_legacy_hotspots_at_sea(): void
    {
        Hotspot::create([
            'latitude' => -6.809540,
            'longitude' => 105.178830,
            'detected_at' => now()->subMinutes(10),
            'satellite' => 'SEA-LEGACY-RECORD',
            'instrument' => 'VIIRS',
            'confidence' => 80,
            'frp' => 20,
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk();
        $this->assertFalse($dashboard->viewData('hotspotTerbaru')
            ->contains('satellite', 'SEA-LEGACY-RECORD'));
        $this->get('/hotspot/'.Hotspot::query()
            ->where('satellite', 'SEA-LEGACY-RECORD')
            ->value('id'))
            ->assertNotFound();

        $response = $this->get('/dashboard/export/excel?periode=24');
        $response->assertOk();

        $temporaryFile = tempnam(sys_get_temp_dir(), 'hotspot-export-');
        try {
            file_put_contents($temporaryFile, $response->streamedContent());
            $workbook = IOFactory::load($temporaryFile);
            $exportedValues = $workbook->getActiveSheet()->toArray();

            $this->assertStringNotContainsString(
                'SEA-LEGACY-RECORD',
                json_encode($exportedValues, JSON_THROW_ON_ERROR)
            );
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_report_rejects_a_custom_date_range_with_end_before_start(): void
    {
        $this->get('/dashboard/export/pdf?periode=custom&from=2026-10-16&until=2026-10-15')
            ->assertRedirect()
            ->assertSessionHasErrors('until');
    }

    public function test_hotspot_detail_explains_technical_terms(): void
    {
        $this->get('/hotspot/'.Hotspot::query()->firstOrFail()->id)
            ->assertOk()
            ->assertSee('Waktu Indonesia Barat (UTC+7)', false)
            ->assertSee('nilai ini bukan pengukuran langsung suhu api', false)
            ->assertSee('Daya radiasi api', false)
            ->assertSee('>FRP (Fire Radiative Power)</span>', false)
            ->assertDontSee('>i</span>', false);
    }

    public function test_hotspot_api_includes_banten_and_excludes_jakarta(): void
    {
        $response = $this->getJson('/api/hotspots?limit=1000');

        $response->assertOk()
            ->assertJsonFragment(['kabupaten' => 'Pandeglang'])
            ->assertJsonMissing(['kabupaten' => 'Jakarta Pusat']);
    }

    public function test_hotspot_snapshot_api_returns_latest_satellite_fetch_and_detection_times(): void
    {
        $fetchTime = now()->subMinutes(3)->startOfSecond();
        FirmsFetchLog::create([
            'source' => 'MODIS_NRT',
            'days' => 2,
            'status' => 'success',
            'row_count' => 12,
            'fetched_at' => $fetchTime,
        ]);
        FirmsFetchLog::create([
            'source' => 'VIIRS_SNPP_NRT',
            'days' => 2,
            'status' => 'failed',
            'row_count' => 0,
            'fetched_at' => now(),
        ]);

        $expectedLatestDetection = Hotspot::query()
            ->whereBetween('latitude', [-7.85, -5.85])
            ->max('detected_at');

        $this->getJson('/api/hotspots/snapshot')
            ->assertOk()
            ->assertJsonPath('fetch_updated_at', $fetchTime->toIso8601String())
            ->assertJsonPath(
                'updated_at',
                Carbon::parse($expectedLatestDetection)->setTimezone(config('app.timezone'))->toIso8601String()
            );
    }

    public function test_hotspot_api_realtime_period_returns_the_latest_snapshot_from_each_provider(): void
    {
        $now = now();
        $recentHotspot = Hotspot::create([
            'latitude' => -6.300000,
            'longitude' => 105.900000,
            'detected_at' => $now->copy()->subHours(8),
            'fetched_at' => $now->copy()->subMinute(),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        $himawariHotspot = Hotspot::create([
            'latitude' => -6.310000,
            'longitude' => 105.910000,
            'detected_at' => $now->copy()->subMinutes(10),
            'fetched_at' => $now->copy()->subMinutes(2),
            'satellite' => 'Himawari-9',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        $staleHotspot = Hotspot::create([
            'latitude' => -6.320000,
            'longitude' => 105.920000,
            'detected_at' => $now->copy()->subMinutes(2),
            'fetched_at' => $now->copy()->subHours(1),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        DB::table('hotspot_realtime_snapshots')->insert([
            ['provider' => 'firms:MODIS_NRT', 'hotspot_id' => $recentHotspot->id],
            ['provider' => 'himawari', 'hotspot_id' => $himawariHotspot->id],
        ]);

        $this->getJson('/api/hotspots?periode=realtime&limit=1000')
            ->assertOk()
            ->assertJsonPath('snapshot.label', 'Pengambilan terbaru')
            ->assertJsonFragment(['id' => $recentHotspot->id])
            ->assertJsonFragment(['id' => $himawariHotspot->id])
            ->assertJsonMissing(['id' => $staleHotspot->id]);
    }

    public function test_hotspot_api_realtime_period_keeps_the_last_snapshot_when_no_new_data_is_available(): void
    {
        $now = now();
        $hotspot = Hotspot::create([
            'latitude' => -6.300000,
            'longitude' => 105.900000,
            'detected_at' => $now->copy()->subHours(1),
            'fetched_at' => $now->copy()->subMinutes(5),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        DB::table('hotspot_realtime_snapshots')->insert([
            'provider' => 'firms:MODIS_NRT',
            'hotspot_id' => $hotspot->id,
        ]);

        $this->getJson('/api/hotspots?periode=realtime&limit=1000')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment(['id' => $hotspot->id]);
    }

    public function test_hotspot_api_realtime_expires_after_12_hours_since_fetch_and_keeps_refreshed_detections(): void
    {
        $now = now();
        $stillAvailableHotspot = Hotspot::create([
            'latitude' => -6.300000,
            'longitude' => 105.900000,
            'detected_at' => $now->copy()->subDays(2),
            'fetched_at' => $now->copy()->subHours(11)->subMinutes(59),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        $expiredHotspot = Hotspot::create([
            'latitude' => -6.310000,
            'longitude' => 105.910000,
            'detected_at' => $now->copy()->subMinutes(2),
            'fetched_at' => $now->copy()->subHours(12)->subMinute(),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        $refreshedHotspot = Hotspot::create([
            'latitude' => -6.320000,
            'longitude' => 105.920000,
            'detected_at' => $now->copy()->subDays(2),
            'fetched_at' => $now,
            'satellite' => 'N20',
            'status' => 'terdeteksi',
            'kabupaten' => 'Pandeglang',
        ]);
        DB::table('hotspot_realtime_snapshots')->insert([
            ['provider' => 'firms:MODIS_NRT', 'hotspot_id' => $stillAvailableHotspot->id],
            ['provider' => 'firms:MODIS_NRT', 'hotspot_id' => $expiredHotspot->id],
            ['provider' => 'firms:MODIS_NRT', 'hotspot_id' => $refreshedHotspot->id],
        ]);

        $this->getJson('/api/hotspots?periode=realtime&limit=1000')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonFragment(['id' => $stillAvailableHotspot->id])
            ->assertJsonFragment(['id' => $refreshedHotspot->id])
            ->assertJsonMissing(['id' => $expiredHotspot->id]);
    }

    public function test_hotspot_api_can_return_only_a_selected_hotspot_ignoring_map_filters(): void
    {
        $selectedHotspot = Hotspot::query()->where('kabupaten', 'Bandung')->firstOrFail();

        $response = $this->getJson('/api/hotspots?hotspot='.$selectedHotspot->id.'&provinsi=banten&periode=12&status[]=potensi_tinggi');

        $response->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $selectedHotspot->id);
    }

    public function test_hotspot_api_hides_existing_hotspots_over_the_sea(): void
    {
        $offshoreHotspot = Hotspot::create([
            'latitude' => -6.809540,
            'longitude' => 105.178830,
            'detected_at' => now(),
            'satellite' => 'N20',
            'status' => 'potensi_tinggi',
            'kabupaten' => 'Pandeglang',
        ]);

        $this->getJson('/api/hotspots?limit=1000')
            ->assertOk()
            ->assertJsonMissing(['id' => $offshoreHotspot->id]);
    }

    public function test_hotspot_api_can_filter_banten_and_west_java_separately(): void
    {
        Schema::table('hotspots', function (Blueprint $table): void {
            $table->string('provinsi')->nullable();
        });
        Hotspot::query()->where('kabupaten', 'Bandung')->update(['provinsi' => 'Banten']);
        Hotspot::query()->where('kabupaten', 'Pandeglang')->update(['provinsi' => 'Jawa Barat']);

        $this->getJson('/api/hotspots?provinsi=banten&limit=1000')
            ->assertOk()
            ->assertJsonFragment(['kabupaten' => 'Pandeglang', 'provinsi' => 'Banten'])
            ->assertJsonMissing(['kabupaten' => 'Bandung']);

        $this->getJson('/api/hotspots?provinsi=jawa_barat&limit=1000')
            ->assertOk()
            ->assertJsonFragment(['kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat'])
            ->assertJsonMissing(['kabupaten' => 'Pandeglang']);

        $this->getJson('/api/hotspots?provinsi%5B%5D=banten&provinsi%5B%5D=jawa_barat&limit=1000')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat'])
            ->assertJsonFragment(['kabupaten' => 'Pandeglang', 'provinsi' => 'Banten']);
    }

    public function test_map_offers_independent_province_filters_for_hotspots_and_perhutani(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="dropdownHotspotProvinsi"', false)
            ->assertSee('id="dropdownPerhutaniProvinsi"', false)
            ->assertSee('Provinsi Hotspot')
            ->assertSee('Provinsi Kawasan')
            ->assertSee('id="dropdownKabupaten"', false)
            ->assertSee('data-value="jawa_barat"', false)
            ->assertSee('data-value="banten"', false)
            ->assertSee('data-provinsi="jawa_barat"', false)
            ->assertSee('data-provinsi="banten"', false);
    }

    public function test_api_snapshot_uses_latest_fetch_time_in_wib(): void
    {
        $latestFetch = Carbon::parse('2026-09-25 14:30:00', 'Asia/Jakarta');
        Hotspot::query()->update(['fetched_at' => $latestFetch]);
        DB::table('firms_fetch_logs')->insert([
            'source' => 'VIIRS',
            'days' => 2,
            'status' => 'success',
            'row_count' => 0,
            'fetched_at' => $latestFetch,
            'created_at' => $latestFetch,
            'updated_at' => $latestFetch,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-09-25 14:34:00', 'Asia/Jakarta'));

        $response = $this->getJson('/api/hotspots?limit=10');

        $response->assertOk();
        $this->assertSame(
            $latestFetch->format('Y-m-d H:i:s'),
            Carbon::parse($response->json('snapshot.fetch_updated_at'))->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s')
        );

        Carbon::setTestNow();
    }
}
