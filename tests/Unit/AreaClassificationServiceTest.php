<?php

namespace Tests\Unit;

use App\Services\AreaClassificationService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AreaClassificationServiceTest extends TestCase
{
    public function test_it_classifies_hotspots_inside_perhutani_boundaries(): void
    {
        Http::fake();

        $result = (new AreaClassificationService())->classify(-6.9, 107.6, [
            'is_perhutani' => true,
            'kph' => 'BANDUNG UTARA',
            'bkph' => 'PADALARANG',
            'rph' => 'CIMAHI',
            'petak' => '12A',
        ]);

        $this->assertSame('perhutani', $result['area_category']);
        $this->assertSame('Kawasan Perhutani', $result['area_name']);
        $this->assertSame('perhutani_local', $result['area_source']);
        $this->assertSame('matched', $result['area_classification_status']);
        $this->assertSame([
            'kph' => 'BANDUNG UTARA',
            'bkph' => 'PADALARANG',
            'rph' => 'CIMAHI',
            'petak' => '12A',
        ], $result['area_source_data']);
        Http::assertNothingSent();
    }

    public function test_it_classifies_hotspots_outside_perhutani_boundaries_without_external_lookup(): void
    {
        Http::fake();

        $result = (new AreaClassificationService())->classify(-6.9, 107.6, [
            'is_perhutani' => false,
        ]);

        $this->assertSame('non_perhutani', $result['area_category']);
        $this->assertSame('Kawasan Non-Perhutani', $result['area_name']);
        $this->assertSame('perhutani_local', $result['area_source']);
        $this->assertSame('matched', $result['area_classification_status']);
        Http::assertNothingSent();
    }
}
