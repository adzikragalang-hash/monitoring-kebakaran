<?php

namespace Tests\Unit;

use App\Services\GeocodeService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodeServiceTest extends TestCase
{
    public function test_it_does_not_infer_a_village_from_partial_address_fields(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'state_district' => 'Bandung',
                    'city_district' => 'Cibeunying Kaler',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Bandung',
            'kecamatan' => 'Cibeunying Kaler',
            'desa' => null,
        ], $service->getRegion(-6.9147, 107.6098));

        Http::assertSent(fn (Request $request): bool => $request->hasHeader(
            'User-Agent',
            'MonitoringKebakaran/1.0 (+https://github.com/galangadzikra15/monitoring-kebakaran)'
        ));
        Http::assertSentCount(1);
    }

    public function test_it_prefers_county_over_city_for_regency_names(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'city' => 'Majalaya',
                    'county' => 'Kabupaten Bandung',
                    'village' => 'Padaulun',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Majalaya',
            'desa' => 'Padaulun',
        ], $service->getRegion(-7.04642, 107.74589));
    }

    public function test_it_uses_display_name_when_city_and_village_are_the_same(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Banyuresmi, Kabupaten Bandung Barat, Jawa Barat, Indonesia',
                'address' => [
                    'city' => 'Banyuresmi',
                    'village' => 'Banyuresmi',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Bandung Barat',
            'kecamatan' => 'Banyuresmi',
            'desa' => 'Banyuresmi',
        ], $service->getRegion(-7.04642, 107.74589));
    }

    public function test_it_does_not_mislabel_a_village_as_a_kecamatan_when_nominatim_has_no_district(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Bakung, Kab Serang, Banten, Indonesia',
                'address' => [
                    'county' => 'Kab Serang',
                    'state' => 'Banten',
                    'village' => 'Bakung',
                ],
            ], 200),
        ]);

        $this->assertSame([
            'kabupaten' => 'Kab Serang',
            'kecamatan' => null,
            'desa' => 'Bakung',
        ], (new GeocodeService())->getRegion(-6.18327, 106.35329));
    }

    public function test_it_uses_nominatim_village_and_district_fields_without_a_fallback_request(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'county' => 'Kabupaten Bandung',
                    'district' => 'Baleendah',
                    'village' => 'Baleendah',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Bandung',
            'kecamatan' => 'Baleendah',
            'desa' => 'Baleendah',
        ], $service->getRegion(-7.016, 107.641));
        Http::assertSentCount(1);
    }

    public function test_it_keeps_nominatim_county_when_city_and_district_are_equal(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'state_district' => 'Kabupaten Subang',
                    'city' => 'Kalijati',
                    'district' => 'Kalijati',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Kabupaten Subang',
            'kecamatan' => 'Kalijati',
            'desa' => null,
        ], $service->getRegion(-6.53695, 107.64829));
    }

    public function test_it_uses_nominatim_village_boundary_without_copying_locality(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'county' => 'Pandeglang',
                    'district' => 'Cimanggu',
                    'village' => 'Tangkilsari',
                ],
            ], 200),
        ]);

        $service = new GeocodeService();

        $this->assertSame([
            'kabupaten' => 'Pandeglang',
            'kecamatan' => 'Cimanggu',
            'desa' => 'Tangkilsari',
        ], $service->getRegion(-6.67374, 105.61679));
    }
}
