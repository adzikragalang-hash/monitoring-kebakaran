<?php

namespace Tests\Unit;

use App\Models\AdministrativeArea;
use App\Models\Hotspot;
use App\Models\TelegramNotification;
use App\Services\AdministrativeAreaService;
use App\Services\MonitoringRegionService;
use App\Services\TelegramService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class TelegramServiceTest extends TestCase
{
    public function test_it_uses_reliable_location_fallbacks_for_missing_region_data(): void
    {
        $hotspot = new Hotspot([
            'latitude' => -7.11821,
            'longitude' => 107.66902,
            'detected_at' => now(),
            'satellite' => 'NOAA-20',
            'confidence' => 60,
            'frp' => 2.22,
            'status' => 'indikasi_kebakaran',
            'kabupaten' => null,
            'kecamatan' => 'Pasaleman',
            'desa' => null,
        ]);

        $service = app(TelegramService::class);
        $method = new ReflectionMethod($service, 'formatHotspotMessage');
        $method->setAccessible(true);

        $message = $method->invoke($service, $hotspot);

        $this->assertStringContainsString('Pasaleman', $message);
        $this->assertStringNotContainsString('Lokasi\n-\n', $message);
        $this->assertStringNotContainsString('-,', $message);
    }

    public function test_it_completes_location_fields_and_places_the_monitoring_link_at_the_bottom(): void
    {
        $hotspot = new Hotspot([
            'latitude' => -7.1,
            'longitude' => 107.1,
            'detected_at' => now(),
            'satellite' => 'NOAA-20',
            'status' => 'indikasi_kebakaran',
        ]);
        $regions = Mockery::mock(MonitoringRegionService::class);
        $regions->shouldReceive('provinceAt')
            ->once()
            ->with(-7.1, 107.1)
            ->andReturn('Jawa Barat');
        $administrativeAreas = Mockery::mock(AdministrativeAreaService::class);
        $administrativeAreas->shouldReceive('resolveRegion')
            ->once()
            ->with(-7.1, 107.1)
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Dayeuhkolot',
                'desa' => 'Mekarwangi',
            ]);
        $administrativeAreas->shouldReceive('mergeRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Dayeuhkolot',
                'desa' => 'Mekarwangi',
            ]);

        $service = new TelegramService($regions, $administrativeAreas);
        $method = new ReflectionMethod($service, 'formatHotspotMessage');
        $method->setAccessible(true);
        $message = $method->invoke($service, $hotspot);

        $this->assertStringContainsString('• <b>Desa:</b> Mekarwangi', $message);
        $this->assertStringContainsString('• <b>Kecamatan:</b> Dayeuhkolot', $message);
        $this->assertStringContainsString('• <b>Kabupaten/Kota:</b> Bandung', $message);
        $this->assertStringContainsString('• <b>Provinsi:</b> Jawa Barat', $message);
        $this->assertStringEndsWith(
            '<a href="http://pakawan.divrejanten.my.id/">🔗 Buka Monitoring Kebakaran</a>',
            $message
        );
    }

    public function test_it_formats_himawari_notifications_with_system_status_and_area_details(): void
    {
        $hotspot = new Hotspot([
            'latitude' => -6.4,
            'longitude' => 106.3,
            'detected_at' => now(),
            'satellite' => 'Himawari-9',
            'instrument' => 'AHI',
            'fire_level' => 3,
            'reliability' => 5,
            'frp' => 12.345,
            'status' => 'potensi_tinggi',
            'kabupaten' => 'Banten & Serang',
            'kecamatan' => 'Cimarga',
            'desa' => 'Cimarga',
            'is_perhutani' => true,
            'area_category' => 'forest',
            'area_name' => 'Hutan <Banten>',
            'area_classification_status' => 'matched',
            'kph' => 'BANTEN',
            'bkph' => 'RANGKASBITUNG',
            'rph' => 'CIMARGA',
            'petak' => '5G',
        ]);
        $hotspot->id = 2031;

        $service = app(TelegramService::class);
        $method = new ReflectionMethod($service, 'formatHotspotMessage');
        $method->setAccessible(true);
        $message = $method->invoke($service, $hotspot);

        $this->assertStringContainsString('HOTSPOT BARU · POTENSI TINGGI', $message);
        $this->assertStringContainsString(
            'HOTSPOT BARU · POTENSI TINGGI · terdeteksi di kawasan KPH BANTEN',
            $message
        );
        $this->assertStringNotContainsString(
            'Deteksi satelit adalah indikasi awal',
            $message
        );
        $this->assertStringContainsString('JAXA P-Tree (Himawari L2 WLF)', $message);
        $this->assertStringContainsString('• <b>Level api:</b> 3', $message);
        $this->assertStringContainsString('• <b>Keandalan data:</b> 5', $message);
        $this->assertStringContainsString('• <b>Intensitas panas (FRP):</b> 12.35 MW', $message);
        $this->assertStringContainsString('Banten &amp; Serang', $message);
        $this->assertStringContainsString('• <b>Kategori:</b> Kawasan Perhutani', $message);
        $this->assertStringContainsString('• <b>KPH:</b> BANTEN', $message);
        $this->assertStringNotContainsString('Status pemeriksaan kawasan:', $message);
        $this->assertStringContainsString(
            'https://www.google.com/maps?q=-6.40000%2C%20106.30000',
            $message
        );
        $this->assertStringNotContainsString('Confidence:', $message);
    }

    public function test_it_formats_firms_notifications_using_confidence_and_brightness(): void
    {
        $hotspot = new Hotspot([
            'latitude' => -6.53695,
            'longitude' => 107.64829,
            'detected_at' => now(),
            'satellite' => 'VIIRS_SNPP_NRT',
            'instrument' => 'VIIRS',
            'confidence' => 80,
            'brightness' => 321.56,
            'frp' => 10,
            'status' => 'indikasi_kebakaran',
            'kabupaten' => 'Subang',
        ]);

        $service = app(TelegramService::class);
        $method = new ReflectionMethod($service, 'formatHotspotMessage');
        $method->setAccessible(true);
        $message = $method->invoke($service, $hotspot);

        $this->assertStringContainsString('HOTSPOT BARU · INDIKASI KEBAKARAN', $message);
        $this->assertStringContainsString('<b>Sumber:</b> NASA FIRMS', $message);
        $this->assertStringContainsString('• <b>Tingkat keyakinan:</b> 80%', $message);
        $this->assertStringContainsString('• <b>Intensitas panas (FRP):</b> 10.00 MW', $message);
        $this->assertStringContainsString('• <b>Suhu kecerahan (T4):</b> 321.56 K', $message);
    }

    public function test_hotspotbaru_replies_with_hotspots_from_the_last_12_hours(): void
    {
        config([
            'services.telegram.bot_token' => 'telegram-test-token',
            'services.telegram.chat_id' => '12345',
        ]);

        if (! Schema::hasTable('hotspots')) {
            Schema::create('hotspots', function (Blueprint $table): void {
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
                $table->unsignedTinyInteger('fire_level')->nullable();
                $table->unsignedTinyInteger('reliability')->nullable();
                $table->string('status')->nullable();
                $table->string('kabupaten')->nullable();
                $table->string('kecamatan')->nullable();
                $table->string('desa')->nullable();
                $table->boolean('is_perhutani')->default(false);
                $table->string('kph')->nullable();
                $table->string('bkph')->nullable();
                $table->string('rph')->nullable();
                $table->string('petak')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('hotspot_realtime_snapshots')) {
            Schema::create('hotspot_realtime_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->string('provider', 100);
                $table->unsignedBigInteger('hotspot_id');
                $table->unique(['provider', 'hotspot_id']);
            });
        }

        $activeHotspot = Hotspot::create([
            'latitude' => -6.5,
            'longitude' => 107.6,
            'detected_at' => now(),
            'satellite' => 'N20',
            'instrument' => 'VIIRS',
            'confidence' => 80,
            'frp' => 12,
            'brightness' => 310.5,
            'status' => 'indikasi_kebakaran',
            'kabupaten' => 'Subang',
            'kecamatan' => 'Kalijati',
            'desa' => 'Kalijati',
            'is_perhutani' => true,
            'kph' => 'BANDUNG UTARA',
        ]);
        Hotspot::create([
            'latitude' => -6.4,
            'longitude' => 107.7,
            'detected_at' => now()->subHours(13),
            'satellite' => 'Aqua',
            'status' => 'indikasi_kebakaran',
            'kabupaten' => 'Subang',
        ]);
        \Illuminate\Support\Facades\Cache::shouldReceive('get')
            ->once()
            ->with('telegram.updates.offset.'.sha1('12345'), 0)
            ->andReturn(0);
        \Illuminate\Support\Facades\Cache::shouldReceive('put')
            ->twice()
            ->with(
                'telegram.updates.offset.'.sha1('12345'),
                Mockery::any(),
                Mockery::type(\DateTimeInterface::class)
            );

        Http::fake([
            'https://api.telegram.org/bottelegram-test-token/getUpdates*' => Http::response([
                'ok' => true,
                'result' => [
                    [
                        'update_id' => 900,
                        'message' => [
                            'text' => '/hotspotbaru',
                            'chat' => ['id' => 67890],
                        ],
                    ],
                    [
                        'update_id' => 901,
                        'message' => [
                            'text' => '/hotspotbaru@monitorbot',
                            'chat' => ['id' => 12345],
                        ],
                    ],
                ],
            ]),
            'https://api.telegram.org/bottelegram-test-token/sendMessage*' => Http::response(['ok' => true]),
        ]);

        app(TelegramService::class)->pollCommandUpdates();
        Http::assertSentCount(3);

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return str_ends_with($request->url(), '/sendMessage')
                && in_array($data['chat_id'] ?? null, ['12345', '67890'], true)
                && str_contains($data['text'] ?? '', 'Hotspot 12 Jam (1)')
                && str_contains($data['text'] ?? '', 'HOTSPOT 12 JAM #1 · INDIKASI KEBAKARAN')
                && str_contains($data['text'] ?? '', 'Subang')
                && str_contains($data['text'] ?? '', '107.60000')
                && str_contains($data['text'] ?? '', '• <b>Tingkat keyakinan:</b> 80%')
                && str_contains($data['text'] ?? '', '• <b>Intensitas panas (FRP):</b> 12.00 MW')
                && str_contains($data['text'] ?? '', '• <b>Suhu kecerahan (T4):</b> 310.50 K')
                && str_contains($data['text'] ?? '', '• <b>KPH:</b> BANDUNG UTARA')
                && str_contains($data['text'] ?? '', 'http://pakawan.divrejanten.my.id/')
                && str_ends_with(
                    trim($data['text'] ?? ''),
                    '<a href="http://pakawan.divrejanten.my.id/">🔗 Buka Monitoring Kebakaran</a>'
                )
                && ($data['disable_web_page_preview'] ?? false) === true
                && substr_count($data['text'] ?? '', "\n") > 10
                && ! str_contains($data['text'] ?? '', 'Aqua');
        });

        Http::assertSent(fn ($request): bool =>
            str_ends_with($request->url(), '/sendMessage')
            && ($request->data()['chat_id'] ?? null) === '67890'
        );
        Http::assertSent(fn ($request): bool =>
            str_ends_with($request->url(), '/sendMessage')
            && ($request->data()['chat_id'] ?? null) === '12345'
        );
    }

    public function test_it_returns_desa_in_the_resolved_region(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('administrative_areas')) {
            DB::statement('CREATE TABLE administrative_areas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                provinsi TEXT NULL,
                kabupaten TEXT NULL,
                kecamatan TEXT NULL,
                desa TEXT NULL,
                geometry TEXT NULL,
                osm_id INTEGER NULL UNIQUE,
                admin_level INTEGER NULL,
                data_source TEXT NULL,
                source_version TEXT NULL,
                min_lng REAL NULL,
                min_lat REAL NULL,
                max_lng REAL NULL,
                max_lat REAL NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )');
        }

        AdministrativeArea::query()->delete();

        AdministrativeArea::create([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Dayeuhkolot',
            'desa' => 'Mekarwangi',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [107.5, -7.5],
                    [107.5, -7.0],
                    [108.0, -7.0],
                    [108.0, -7.5],
                    [107.5, -7.5],
                ]],
            ]),
        ]);

        $resolved = app(AdministrativeAreaService::class)->resolveRegion(-7.2, 107.6);

        $this->assertSame('Bandung', $resolved['kabupaten']);
        $this->assertSame('Dayeuhkolot', $resolved['kecamatan']);
        $this->assertSame('Mekarwangi', $resolved['desa']);
    }

    public function test_it_sends_telegram_for_high_risk_hotspot_status(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('telegram_notifications')) {
            DB::statement('CREATE TABLE telegram_notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hotspot_id INTEGER NULL,
                chat_id TEXT NULL,
                message TEXT NULL,
                status TEXT NULL,
                sent_at TEXT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )');
        }

        TelegramNotification::query()->delete();

        $hotspot = Hotspot::make([
            'latitude' => -6.53695,
            'longitude' => 107.64829,
            'detected_at' => now(),
            'satellite' => 'VIIRS_SNPP_NRT',
            'confidence' => 60,
            'frp' => 5,
            'status' => 'indikasi_kebakaran',
            'kabupaten' => 'Subang',
            'kecamatan' => 'Kalijati',
            'desa' => 'Kalijati',
        ]);
        $hotspot->id = 999;

        $service = app(TelegramService::class);
        Http::fake([
            'https://api.telegram.org/bot*/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $this->assertTrue($service->notifyNewHotspot($hotspot));
    }

    public function test_it_sends_telegram_for_basic_detected_hotspot_status(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('telegram_notifications')) {
            DB::statement('CREATE TABLE telegram_notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hotspot_id INTEGER NULL,
                chat_id TEXT NULL,
                message TEXT NULL,
                status TEXT NULL,
                sent_at TEXT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )');
        }

        TelegramNotification::query()->delete();

        $hotspot = Hotspot::make([
            'latitude' => -6.53695,
            'longitude' => 107.64829,
            'detected_at' => now(),
            'satellite' => 'MODIS_NRT',
            'confidence' => 30,
            'frp' => 2,
            'status' => 'terdeteksi',
            'kabupaten' => 'Subang',
            'kecamatan' => 'Kalijati',
            'desa' => 'Kalijati',
        ]);
        $hotspot->id = 998;

        config([
            'services.telegram.bot_token' => 'telegram-test-token',
            'services.telegram.chat_id' => '12345',
        ]);
        $service = app(TelegramService::class);
        Http::fake([
            'https://api.telegram.org/bottelegram-test-token/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $this->assertTrue($service->notifyNewHotspot($hotspot));
        $this->assertDatabaseHas('telegram_notifications', [
            'hotspot_id' => 998,
            'status' => 'sent',
        ]);
    }

    public function test_failed_telegram_send_updates_its_record_when_a_retry_succeeds(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('telegram_notifications')) {
            DB::statement('CREATE TABLE telegram_notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hotspot_id INTEGER NULL,
                chat_id TEXT NULL,
                message TEXT NULL,
                status TEXT NULL,
                sent_at TEXT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )');
        }

        config([
            'services.telegram.bot_token' => 'telegram-test-token',
            'services.telegram.chat_id' => '12345',
        ]);
        $hotspot = Hotspot::make([
            'latitude' => -6.53695,
            'longitude' => 107.64829,
            'detected_at' => now(),
            'satellite' => 'MODIS_NRT',
            'status' => 'terdeteksi',
            'kabupaten' => 'Subang',
            'kecamatan' => 'Kalijati',
            'desa' => 'Kalijati',
        ]);
        $hotspot->id = 997;

        Http::fakeSequence()
            ->push(['ok' => false, 'description' => 'temporary failure'], 200)
            ->push(['ok' => true], 200);
        $service = app(TelegramService::class);

        $this->assertFalse($service->notifyNewHotspot($hotspot));
        $this->assertDatabaseHas('telegram_notifications', [
            'hotspot_id' => 997,
            'status' => 'failed',
        ]);
        $this->assertTrue($service->notifyNewHotspot($hotspot));
        $this->assertSame(1, TelegramNotification::query()->where('hotspot_id', 997)->count());
        $this->assertDatabaseHas('telegram_notifications', [
            'hotspot_id' => 997,
            'status' => 'sent',
        ]);
    }

    public function test_it_respects_the_telegram_toggle_for_an_active_province(): void
    {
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
            'telegram_enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::fake();
        $hotspot = new Hotspot([
            'latitude' => -8.4095,
            'longitude' => 115.1889,
            'provinsi' => 'Bali',
            'detected_at' => now(),
            'status' => 'potensi_tinggi',
        ]);

        $this->assertFalse(app(TelegramService::class)->notifyNewHotspot($hotspot));
        Http::assertNothingSent();
    }
}
