<?php

namespace Tests\Unit;

use App\Services\HimawariService;
use Tests\TestCase;

class HimawariServiceTest extends TestCase
{
    public function test_it_parses_himawari_l2_fire_rows_and_converts_frp_to_mw(): void
    {
        $csv = implode("\n", [
            '# 2026 10 8 0 50 UTC 2026 10 8 4 0 UTC',
            '# ID,Year,Month,Day,Time(UTC),Lat,Lon,Area(km^2),Volcano,Level,Reliability,FRP(Wm^-2),QF,Hot(ID)',
            '1,2026,10,8,0051,-6.90,107.60,2.72,0,3,5,4.2,0,4',
            '2,2026,10,8,0051,-6.91,107.61,2.00,0,2,3,1.5,0,4',
            '3,2026,10,8,0051,-6.90,120.00,2.72,0,3,5,4.2,0,4',
            '4,2026,10,8,0051,-6.80954,105.17883,2.72,0,3,5,4.2,0,4',
        ]);

        $rows = (new HimawariService)->parseCsv($csv);

        $this->assertCount(2, $rows);
        $this->assertSame('2026-10-08', $rows[0]['acq_date']);
        $this->assertSame('0051', $rows[0]['acq_time']);
        $this->assertSame('Himawari-9', $rows[0]['satellite']);
        $this->assertSame('AHI', $rows[0]['instrument']);
        $this->assertSame(3, $rows[0]['fire_level']);
        $this->assertSame(5, $rows[0]['reliability']);
        $this->assertEqualsWithDelta(11.424, $rows[0]['frp'], 0.0001);
        $this->assertSame('potensi_tinggi', $rows[0]['status']);
        $this->assertSame('indikasi_kebakaran', $rows[1]['status']);
    }

    public function test_it_returns_no_rows_when_the_product_has_no_detections(): void
    {
        $csv = implode("\n", [
            '# 2026 10 8 0 50 UTC 2026 10 8 4 0 UTC',
            '# ID,Year,Month,Day,Time(UTC),Lat,Lon,Area(km^2),Volcano,Level,Reliability,FRP(Wm^-2),QF,Hot(ID)',
        ]);

        $this->assertSame([], (new HimawariService)->parseCsv($csv));
    }

    public function test_frp_status_thresholds_are_configured_independently_by_source(): void
    {
        config([
            'services.firms.high_frp_threshold_mw' => 10,
            'services.himawari.high_frp_threshold_mw' => 12,
        ]);

        $csv = implode("\n", [
            '# ID,Year,Month,Day,Time(UTC),Lat,Lon,Area(km^2),Volcano,Level,Reliability,FRP(Wm^-2),QF,Hot(ID)',
            '1,2026,10,8,0051,-6.90,107.60,2.72,0,3,5,4.2,0,4',
        ]);

        $rows = (new HimawariService)->parseCsv($csv);

        $this->assertSame('indikasi_kebakaran', $rows[0]['status']);
        $this->assertSame('potensi_tinggi', \App\Models\Hotspot::classifyFirmsStatus(80, 11.424));
    }
}
