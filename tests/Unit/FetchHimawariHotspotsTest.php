<?php

namespace Tests\Unit;

use App\Console\Commands\FetchHimawariHotspots;
use Carbon\CarbonImmutable;
use ReflectionMethod;
use Tests\TestCase;

class FetchHimawariHotspotsTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_it_suppresses_telegram_for_historical_backfill_but_keeps_recent_rows_realtime(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-09 10:00:00', 'UTC'));

        $command = new FetchHimawariHotspots();
        $method = new ReflectionMethod($command, 'markRowsForIngestion');
        $method->setAccessible(true);

        $rows = $method->invoke($command, [
            [
                'acq_date' => '2026-11-09',
                'acq_time' => '0359',
                'satellite' => 'Himawari-9',
            ],
            [
                'acq_date' => '2026-11-09',
                'acq_time' => '0400',
                'satellite' => 'Himawari-9',
            ],
        ]);

        $this->assertSame('himawari', $rows[0]['_realtime_provider']);
        $this->assertTrue($rows[0]['_suppress_notifications']);
        $this->assertSame('himawari', $rows[1]['_realtime_provider']);
        $this->assertArrayNotHasKey('_suppress_notifications', $rows[1]);
    }
}
