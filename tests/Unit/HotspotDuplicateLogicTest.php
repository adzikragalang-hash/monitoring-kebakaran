<?php

namespace Tests\Unit;

use App\Models\Hotspot;
use App\Services\GeocodeService;
use App\Services\HotspotService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class HotspotDuplicateLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_check_is_enabled_by_default_for_new_hotspot_tracking(): void
    {
        $this->assertTrue(config('services.firms.dedupe'));
    }

    public function test_same_hotspot_row_is_skipped_when_dedupe_is_enabled(): void
    {
        config()->set('services.firms.dedupe', true);

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);

        $geocode->shouldReceive('getRegion')
            ->once()
            ->with(-6.900000, 107.600000)
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Bandung',
                'desa' => 'Sukajadi',
            ]);

        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $service = new HotspotService();

        $payload = [
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.900000',
                'longitude' => '107.600000',
                'satellite' => 'MODIS_NRT',
                'instrument' => 'MODIS',
                'confidence' => '80',
                'frp' => '12',
            ],
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.900000',
                'longitude' => '107.600000',
                'satellite' => 'MODIS_NRT',
                'instrument' => 'MODIS',
                'confidence' => '80',
                'frp' => '12',
            ],
        ];

        $result = $service->saveFromFirms($payload, $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseCount('hotspots', 1);
        $this->assertSame(1, Hotspot::where('latitude', -6.9)->where('longitude', 107.6)->where('satellite', 'MODIS_NRT')->count());
        $this->assertSame('00', Hotspot::firstOrFail()->detected_at->format('s'));
    }

    public function test_repeated_hotspot_refreshes_its_fetch_time(): void
    {
        config()->set('services.firms.dedupe', true);
        $detectedAt = '2026-09-25 08:00:39';
        $oldFetchedAt = now()->subDay();
        $hotspot = Hotspot::create([
            'latitude' => -6.9000000,
            'longitude' => 107.6000000,
            'detected_at' => $detectedAt,
            'fetched_at' => $oldFetchedAt,
            'satellite' => 'MODIS_NRT',
            'status' => 'terdeteksi',
            'kabupaten' => 'Bandung',
        ]);

        $result = (new HotspotService())->saveFromFirms([
            [
                'acq_date' => '2026-09-25',
                'acq_time' => '0100',
                'latitude' => '-6.900000',
                'longitude' => '107.600000',
                'satellite' => 'MODIS_NRT',
            ],
        ], Mockery::mock(GeocodeService::class), Mockery::mock(TelegramService::class));

        $this->assertSame(1, $result['skipped']);
        $this->assertTrue($hotspot->fresh()->fetched_at->greaterThan($oldFetchedAt));
    }

    public function test_same_coordinates_and_time_merge_different_satellites_into_one_hotspot(): void
    {
        config()->set('services.firms.dedupe', true);

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')
            ->once()
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Bandung',
                'desa' => 'Sukajadi',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')->once()->andReturn(true);

        $service = new HotspotService();
        $baseRow = [
            'acq_date' => '2026-09-25',
            'acq_time' => '0100',
            'latitude' => '-6.9000000',
            'longitude' => '107.6000000',
            'instrument' => 'VIIRS',
            'confidence' => '80',
            'frp' => '12',
        ];

        $result = $service->saveFromFirms([
            $baseRow + ['satellite' => 'MODIS_NRT'],
            $baseRow + ['satellite' => 'Himawari-9'],
        ], $geocode, $telegram);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(1, $result['merged']);
        $this->assertSame(0, $result['skipped']);
        $this->assertDatabaseCount('hotspots', 1);
        $this->assertSame('MODIS_NRT|Himawari-9', Hotspot::first()->satellite);
    }

    public function test_hotspots_with_different_coordinates_or_detection_times_are_not_merged(): void
    {
        config()->set('services.firms.dedupe', true);

        $geocode = Mockery::mock(GeocodeService::class);
        $telegram = Mockery::mock(TelegramService::class);
        $geocode->shouldReceive('getRegion')
            ->times(3)
            ->andReturn([
                'kabupaten' => 'Bandung',
                'kecamatan' => 'Bandung',
                'desa' => 'Sukajadi',
            ]);
        $telegram->shouldReceive('notifyNewHotspot')->times(3)->andReturn(true);

        $baseRow = [
            'acq_date' => '2026-09-25',
            'acq_time' => '0100',
            'latitude' => '-6.9000000',
            'longitude' => '107.6000000',
        ];

        $result = (new HotspotService())->saveFromFirms([
            $baseRow + ['satellite' => 'MODIS_NRT'],
            array_merge($baseRow, ['satellite' => 'Himawari-9', 'longitude' => '107.6000001']),
            array_merge($baseRow, ['satellite' => 'VIIRS_SNPP_NRT', 'acq_time' => '0101']),
        ], $geocode, $telegram);

        $this->assertSame(3, $result['inserted']);
        $this->assertSame(0, $result['merged']);
        $this->assertDatabaseCount('hotspots', 3);
    }
}
