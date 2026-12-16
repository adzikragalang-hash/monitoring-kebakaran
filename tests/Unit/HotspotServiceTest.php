<?php

namespace Tests\Unit;

use App\Events\HotspotCreated;
use App\Jobs\ClassifyHotspotArea;
use App\Jobs\ResolveHotspotRegion;
use App\Models\Hotspot;
use App\Services\AdministrativeAreaService;
use App\Services\AreaClassificationService;
use App\Services\GeocodeService;
use App\Services\HotspotService;
use App\Services\TelegramService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class HotspotServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('area_category')->default('unknown');
            $table->string('area_name')->nullable();
            $table->string('area_source')->nullable();
            $table->json('area_source_data')->nullable();
            $table->string('area_classification_status')->default('pending');
            $table->timestamp('area_checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('hotspot_realtime_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 100);
            $table->unsignedBigInteger('hotspot_id');
            $table->unique(['provider', 'hotspot_id']);
        });

        config()->set('services.area_classification.cache_store', 'array');
        Queue::fake();
    }

    public function test_replacing_a_provider_snapshot_keeps_history_and_other_providers(): void
    {
        $firstHotspot = Hotspot::create([
            'latitude' => -6.9,
            'longitude' => 107.6,
            'detected_at' => now()->subMinutes(20),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
        ]);
        $secondHotspot = Hotspot::create([
            'latitude' => -6.8,
            'longitude' => 107.7,
            'detected_at' => now()->subMinutes(10),
            'satellite' => 'N20',
            'status' => 'terdeteksi',
        ]);
        $service = new HotspotService();

        $service->replaceRealtimeSnapshot('firms:MODIS_NRT', [$firstHotspot, $secondHotspot]);
        $service->replaceRealtimeSnapshot('himawari', [$firstHotspot->id]);
        $service->replaceRealtimeSnapshot('firms:MODIS_NRT', [$secondHotspot->id]);

        $this->assertDatabaseHas('hotspot_realtime_snapshots', [
            'provider' => 'firms:MODIS_NRT',
            'hotspot_id' => $secondHotspot->id,
        ]);
        $this->assertDatabaseMissing('hotspot_realtime_snapshots', [
            'provider' => 'firms:MODIS_NRT',
            'hotspot_id' => $firstHotspot->id,
        ]);
        $this->assertDatabaseHas('hotspot_realtime_snapshots', [
            'provider' => 'himawari',
            'hotspot_id' => $firstHotspot->id,
        ]);
        $this->assertDatabaseHas('hotspots', ['id' => $firstHotspot->id]);
    }

    public function test_saved_hotspots_are_grouped_by_realtime_provider(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')->once()->andReturn([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-11-04',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                '_realtime_provider' => 'firms:VIIRS_SNPP_NRT',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(
            [$result['new_hotspots']->first()->id],
            $result['snapshot_hotspots']['firms:VIIRS_SNPP_NRT']
        );
    }

    public function test_historical_firms_rows_do_not_send_telegram_notifications(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')->once()->andReturn([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        $telegram->shouldNotReceive('notifyNewHotspot');

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-11-04',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                '_suppress_notifications' => true,
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame([], $result['snapshot_hotspots']);
    }

    public function test_deferred_geocoding_saves_the_hotspot_before_queueing_region_enrichment(): void
    {
        Schema::table('hotspots', function (Blueprint $table): void {
            $table->string('provinsi')->nullable();
        });

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $administrative = Mockery::mock(AdministrativeAreaService::class);

        $geocode->shouldNotReceive('getRegion');
        $telegram->shouldNotReceive('notifyNewHotspot');
        $administrative->shouldReceive('isOnLand')
            ->once()
            ->with(-7.4, 138.3)
            ->andReturn(true);
        $administrative->shouldReceive('resolveProvince')
            ->once()
            ->with(-7.4, 138.3)
            ->andReturn('Papua Selatan');
        $administrative->shouldReceive('resolveRegion')
            ->once()
            ->with(-7.4, 138.3)
            ->andReturn([
                'kabupaten' => 'Kabupaten Merauke',
                'kecamatan' => 'Merauke',
                'desa' => null,
            ]);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-12-07',
                'acq_time' => '0100',
                'latitude' => '-7.400000',
                'longitude' => '138.300000',
                'satellite' => 'N20',
            ],
        ], $geocode, $telegram, null, $administrative, null, null, true);

        $hotspot = $result['new_hotspots']->first();
        $this->assertSame(1, $result['inserted']);
        $this->assertDatabaseHas('hotspots', [
            'id' => $hotspot->id,
            'provinsi' => 'Papua Selatan',
            'kabupaten' => 'Kabupaten Merauke',
            'kecamatan' => 'Merauke',
        ]);
        Queue::assertPushed(ResolveHotspotRegion::class, fn (ResolveHotspotRegion $job): bool => $job->hotspotId === $hotspot->id);
    }

    public function test_deferred_geocoding_completes_region_before_immediate_telegram_notification(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $administrative = Mockery::mock(AdministrativeAreaService::class);

        $administrative->shouldReceive('isOnLand')->once()->with(-6.9147, 107.6098)->andReturn(true);
        $administrative->shouldReceive('resolveProvince')->once()->with(-6.9147, 107.6098)->andReturn('Jawa Barat');
        $administrative->shouldReceive('resolveRegion')->once()->with(-6.9147, 107.6098)->andReturn([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Coblong',
            'desa' => null,
        ]);
        $geocode->shouldReceive('getRegion')->once()->with(-6.9147, 107.6098)->andReturn([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        $administrative->shouldReceive('mergeRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Kabupaten Bandung',
                'kecamatan' => 'Coblong',
                'desa' => 'Dago',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')
            ->once()
            ->with(Mockery::on(fn (Hotspot $hotspot): bool => $hotspot->kabupaten === 'Kabupaten Bandung'
                && $hotspot->kecamatan === 'Coblong'
                && $hotspot->desa === 'Dago'))
            ->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-12-07',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
            ],
        ], $geocode, $telegram, null, $administrative, null, null, true);

        $this->assertSame(1, $result['inserted']);
        $this->assertDatabaseHas('hotspots', [
            'id' => $result['new_hotspots']->first()->id,
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        Queue::assertNotPushed(ResolveHotspotRegion::class);
    }

    public function test_region_enrichment_job_updates_a_saved_hotspot_and_broadcasts_it(): void
    {
        Event::fake([HotspotCreated::class]);
        $hotspot = Hotspot::create([
            'latitude' => -7.4,
            'longitude' => 138.3,
            'detected_at' => now(),
            'satellite' => 'N20',
        ]);

        $administrative = Mockery::mock(AdministrativeAreaService::class);
        $geocode = Mockery::mock(GeocodeService::class);
        $administrative->shouldReceive('resolveRegion')
            ->once()
            ->with(-7.4, 138.3)
            ->andReturn(['kabupaten' => 'Kabupaten Merauke', 'kecamatan' => 'Merauke', 'desa' => null]);
        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-7.4, 138.3)
            ->andReturn([
                'kabupaten' => 'Kabupaten Merauke',
                'kecamatan' => 'Merauke',
                'desa' => 'Kampung Baru',
            ]);
        $administrative->shouldReceive('mergeRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Kabupaten Merauke',
                'kecamatan' => 'Merauke',
                'desa' => 'Kampung Baru',
            ]);

        (new ResolveHotspotRegion($hotspot->id))->handle($administrative, $geocode);

        $this->assertDatabaseHas('hotspots', [
            'id' => $hotspot->id,
            'kabupaten' => 'Kabupaten Merauke',
            'kecamatan' => 'Merauke',
            'desa' => 'Kampung Baru',
        ]);
        Event::assertDispatched(HotspotCreated::class);
    }

    public function test_region_enrichment_completes_a_missing_village_even_when_districts_exist(): void
    {
        Event::fake([HotspotCreated::class]);
        $hotspot = Hotspot::create([
            'latitude' => -7.4,
            'longitude' => 138.3,
            'detected_at' => now(),
            'satellite' => 'N20',
            'kabupaten' => 'Kabupaten Merauke',
            'kecamatan' => 'Merauke',
        ]);

        $administrative = Mockery::mock(AdministrativeAreaService::class);
        $geocode = Mockery::mock(GeocodeService::class);
        $administrative->shouldReceive('resolveRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Kabupaten Merauke',
                'kecamatan' => 'Merauke',
                'desa' => null,
            ]);
        $geocode->shouldReceive('getRegion')
            ->once()
            ->andReturn([
                'kabupaten' => null,
                'kecamatan' => null,
                'desa' => 'Kampung Baru',
            ]);
        $administrative->shouldReceive('mergeRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Kabupaten Merauke',
                'kecamatan' => 'Merauke',
                'desa' => 'Kampung Baru',
            ]);

        (new ResolveHotspotRegion($hotspot->id))->handle($administrative, $geocode);

        $this->assertDatabaseHas('hotspots', [
            'id' => $hotspot->id,
            'kabupaten' => 'Kabupaten Merauke',
            'kecamatan' => 'Merauke',
            'desa' => 'Kampung Baru',
        ]);
        Event::assertDispatched(HotspotCreated::class);
    }

    public function test_it_stores_hotspots_from_a_disabled_province_without_notifying_telegram(): void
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
            'province' => 'Jawa Tengah',
            'monitoring_enabled' => false,
            'telegram_enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $administrative = Mockery::mock(AdministrativeAreaService::class);

        $geocode->shouldReceive('getRegion')->never();
        $telegram->shouldReceive('notifyNewHotspot')->never();
        $administrative->shouldReceive('isOnLand')
            ->once()
            ->with(-7.25, 110.0)
            ->andReturn(true);
        $administrative->shouldReceive('resolveProvince')
            ->once()
            ->with(-7.25, 110.0)
            ->andReturn('Jawa Tengah');
        $administrative->shouldReceive('resolveRegion')
            ->once()
            ->with(-7.25, 110.0)
            ->andReturn([
                'kabupaten' => 'Kabupaten Semarang',
                'kecamatan' => 'Ungaran',
                'desa' => 'Sukorejo',
            ]);

        $service = new HotspotService();

        $result = $service->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-7.250000',
                'longitude' => '110.000000',
                'satellite' => 'N20',
                'instrument' => 'VIIRS',
                'confidence' => '80',
                'frp' => '20',
            ],
        ], $geocode, $telegram, null, $administrative);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['skipped']);
        $this->assertDatabaseHas('hotspots', [
            'provinsi' => 'Jawa Tengah',
            'kabupaten' => 'Kabupaten Semarang',
        ]);
    }

    public function test_it_broadcasts_a_hotspot_after_saving_it(): void
    {
        Event::fake([HotspotCreated::class]);

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.9147, 107.6098)
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Coblong',
                'desa' => 'Dago',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(false);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                'confidence' => '30',
                'frp' => '2',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        Event::assertDispatched(HotspotCreated::class);
    }

    public function test_it_accepts_a_hotspot_on_banten_land(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.3000, 105.9000)
            ->andReturn([
                'kabupaten' => 'Pandeglang',
                'kecamatan' => 'Cadasari',
                'desa' => 'Cadasari',
            ]);

        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $service = new HotspotService();

        $result = $service->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.300000',
                'longitude' => '105.900000',
                'satellite' => 'N20',
                'instrument' => 'VIIRS',
                'confidence' => '80',
                'frp' => '20',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame('Pandeglang', $result['new_hotspots']->first()->kabupaten);
    }

    public function test_it_accepts_hotspots_inside_the_monitored_region_even_when_kabupaten_is_unrecognized(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.9147, 107.6098)
            ->andReturn([
                'kabupaten' => 'Wilayah Lain',
                'kecamatan' => 'Cibeunying Kaler',
                'desa' => 'Sumur Bandung',
            ]);

        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $service = new HotspotService();

        $result = $service->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                'instrument' => 'VIIRS',
                'confidence' => '80',
                'frp' => '20',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame('Wilayah Lain', $result['new_hotspots']->first()->kabupaten);
    }

    public function test_it_accepts_hotspots_inside_west_java(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.9147, 107.6098)
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Cibeunying Kaler',
                'desa' => 'Sumur Bandung',
            ]);

        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $service = new HotspotService();

        $result = $service->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                'instrument' => 'VIIRS',
                'confidence' => '80',
                'frp' => '20',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame('Bandung', $result['new_hotspots']->first()->kabupaten);
    }

    public function test_it_accepts_hotspots_in_banten(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.300000, 105.900000)
            ->andReturn([
                'kabupaten' => 'Pandeglang',
                'kecamatan' => 'Cadasari',
                'desa' => 'Cadasari',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.300000',
                'longitude' => '105.900000',
                'satellite' => 'Himawari-9',
                'instrument' => 'AHI',
                'confidence' => '80',
                'frp' => '20',
            ],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame('Pandeglang', $result['new_hotspots']->first()->kabupaten);
    }

    public function test_it_ingests_hotspots_from_an_enabled_new_province(): void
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

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')->once()->andReturn([
            'kabupaten' => 'Badung',
            'kecamatan' => 'Kuta',
            'desa' => 'Kuta',
        ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([[
            'acq_date' => '2026-11-04',
            'acq_time' => '0100',
            'latitude' => '-8.409500',
            'longitude' => '115.188900',
            'satellite' => 'N20',
            'status' => 'potensi_tinggi',
        ]], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame('Bali', $result['new_hotspots']->first()->provinsi);
    }

    public function test_it_persists_himawari_fire_level_and_reliability_for_the_popup(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Indramayu',
                'kecamatan' => 'Balongan',
                'desa' => 'Balongan',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-10-14',
                'acq_time' => '0304',
                'latitude' => '-6.380000',
                'longitude' => '108.400000',
                'satellite' => 'Himawari-9',
                'instrument' => 'AHI',
                'confidence' => null,
                'frp' => 14.8393,
                'fire_level' => 3,
                'reliability' => 5,
                'status' => 'potensi_tinggi',
            ],
        ], $geocode, $telegram);

        $hotspot = $result['new_hotspots']->first();

        $this->assertSame(3, $hotspot->fire_level);
        $this->assertSame(5, $hotspot->reliability);
    }

    public function test_it_persists_area_classification_from_overpass(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')->once()->andReturn([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-10-19',
                'acq_time' => '0100',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                'confidence' => '80',
                'frp' => '12',
            ],
        ], $geocode, $telegram, null, null, new AreaClassificationService());

        $hotspot = $result['new_hotspots']->first();

        $perhutani = Mockery::mock(\App\Services\PerhutaniBoundaryService::class);
        $perhutani->shouldReceive('resolveArea')->once()->andReturn([
            'is_perhutani' => false,
            'kph' => null,
            'bkph' => null,
            'rph' => null,
            'petak' => null,
        ]);
        (new ClassifyHotspotArea($hotspot->id))->handle(new AreaClassificationService(), $perhutani);
        $hotspot->refresh();

        $this->assertSame('non_perhutani', $hotspot->area_category);
        $this->assertSame('Kawasan Non-Perhutani', $hotspot->area_name);
        $this->assertSame('perhutani_local', $hotspot->area_source);
        $this->assertSame('matched', $hotspot->area_classification_status);
        $this->assertSame([], $hotspot->area_source_data);
    }

    public function test_hotspot_storage_does_not_depend_on_external_area_lookup(): void
    {
        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')->once()->andReturn([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
        ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-10-19',
                'acq_time' => '0200',
                'latitude' => '-6.914700',
                'longitude' => '107.609800',
                'satellite' => 'N20',
                'confidence' => '80',
                'frp' => '12',
            ],
        ], $geocode, $telegram, null, null, new AreaClassificationService());

        $hotspot = $result['new_hotspots']->first();

        $this->assertSame(1, $result['inserted']);
        $this->assertSame('unknown', $hotspot->area_category);
        $this->assertSame('pending', $hotspot->area_classification_status);
        Queue::assertPushed(ClassifyHotspotArea::class);
    }
}
