<?php

namespace Tests\Unit;

use App\Models\FirmsFetchLog;
use App\Services\FirmsService;
use App\Services\MonitoringRegionService;
use App\Services\ProvinceBoundaryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class FirmsServiceTest extends TestCase
{
    public function test_it_fetches_the_national_area_when_no_provinces_are_enabled(): void
    {
        config([
            'services.firms.map_key' => 'firms-national-test-key',
            'services.firms.sources' => ['VIIRS_SNPP_NRT'],
        ]);
        Schema::create('monitoring_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('province', 120)->unique();
            $table->boolean('monitoring_enabled')->default(false);
            $table->boolean('telegram_enabled')->default(false);
            $table->timestamps();
        });
        Schema::create('firms_fetch_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->nullable();
            $table->unsignedInteger('days')->default(1);
            $table->string('status')->default('success');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->char('payload_hash', 64)->nullable();
            $table->dateTime('fetched_at')->nullable();
            $table->timestamps();
        });

        $regions = app(MonitoringRegionService::class);
        $this->assertSame([], $regions->enabledProvinceNames());

        $provinceBoundaries = app(ProvinceBoundaryService::class);
        $allBounds = $provinceBoundaries->boundsFor(array_column($provinceBoundaries->all(), 'name'));
        $this->assertNotNull($allBounds);
        $nationalArea = implode(',', $allBounds);
        Http::fake(fn () => Http::response(
            "latitude,longitude,acq_date,acq_time,satellite,instrument,confidence,frp\n",
            200
        ));

        (new FirmsService($regions))->getHotspots(1);

        Http::assertSent(fn ($request): bool => str_contains(
            rawurldecode($request->url()),
            '/api/area/csv/firms-national-test-key/VIIRS_SNPP_NRT/'.$nationalArea.'/1'
        ));
    }

    public function test_it_redacts_the_map_key_from_failure_logs_and_database_records(): void
    {
        $mapKey = 'firms-test-secret';
        config([
            'services.firms.map_key' => $mapKey,
            'services.firms.sources' => ['VIIRS_SNPP_NRT'],
            'services.firms.area' => '104.5,-8.8,109.1,-5.0',
        ]);

        Schema::create('firms_fetch_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->nullable();
            $table->unsignedInteger('days')->default(1);
            $table->string('status')->default('success');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->char('payload_hash', 64)->nullable();
            $table->dateTime('fetched_at')->nullable();
            $table->timestamps();
        });

        Log::spy();
        Http::fake(function ($request) use ($mapKey) {
            throw new RuntimeException('Request failed: '.$request->url());
        });

        $service = app(FirmsService::class);
        $method = new \ReflectionMethod($service, 'fetchFromSource');
        $method->setAccessible(true);
        $method->invoke($service, 'VIIRS_SNPP_NRT', 2);

        $this->assertDatabaseHas('firms_fetch_logs', [
            'source' => 'VIIRS_SNPP_NRT',
            'status' => 'exception',
        ]);
        $errorMessage = FirmsFetchLog::query()->value('error_message');
        $this->assertIsString($errorMessage);
        $this->assertStringNotContainsString($mapKey, $errorMessage);

        Log::shouldHaveReceived('error')
            ->once()
            ->with('FIRMS fetch exception', Mockery::on(
                fn (array $context): bool => ! str_contains($context['message'], $mapKey)
                    && ! array_key_exists('url', $context)
            ));

        Schema::dropIfExists('firms_fetch_logs');
    }

    public function test_it_returns_all_history_rows_and_marks_only_the_latest_bundle_for_realtime(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-04 03:00:00', 'UTC'));
        config([
            'services.firms.map_key' => 'firms-test-key',
            'services.firms.sources' => ['VIIRS_SNPP_NRT'],
            'services.firms.area' => '104.5,-8.8,109.1,-5.0',
        ]);
        Log::spy();
        Schema::create('firms_fetch_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->nullable();
            $table->unsignedInteger('days')->default(1);
            $table->string('status')->default('success');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->char('payload_hash', 64)->nullable();
            $table->dateTime('fetched_at')->nullable();
            $table->timestamps();
        });

        $firstPayload = "latitude,longitude,acq_date,acq_time,satellite,instrument,confidence,frp\n-6.9,107.6,2026-11-04,0100,N20,VIIRS,80,10\n-6.7,107.4,2026-11-03,1800,N20,VIIRS,80,9\n-6.6,107.5,2026-11-03,1200,N20,VIIRS,80,8\n";
        $changedPayload = $firstPayload."-6.8,107.7,2026-11-04,0105,N20,VIIRS,90,12\n";
        Http::fakeSequence()
            ->push($firstPayload)
            ->push($firstPayload)
            ->push($changedPayload);

        $service = app(FirmsService::class);
        $fetchSource = new \ReflectionMethod($service, 'fetchFromSource');
        $firstRows = $fetchSource->invoke($service, 'VIIRS_SNPP_NRT', 1);
        $unchangedRows = $fetchSource->invoke($service, 'VIIRS_SNPP_NRT', 1);
        $changedRows = $fetchSource->invoke($service, 'VIIRS_SNPP_NRT', 1);

        $this->assertCount(3, $firstRows);
        $this->assertSame('2026-11-04', $firstRows[0]['acq_date']);
        $this->assertSame('firms:VIIRS_SNPP_NRT', $firstRows[0]['_realtime_provider']);
        $this->assertArrayNotHasKey('_suppress_notifications', $firstRows[1]);
        $this->assertArrayNotHasKey('_realtime_provider', $firstRows[1]);
        $this->assertTrue($firstRows[2]['_suppress_notifications']);

        $this->assertCount(3, $unchangedRows);
        $this->assertSame('firms:VIIRS_SNPP_NRT', $unchangedRows[0]['_realtime_provider']);
        $this->assertArrayNotHasKey('_suppress_notifications', $unchangedRows[0]);
        $this->assertArrayNotHasKey('_realtime_provider', $unchangedRows[1]);
        $this->assertArrayNotHasKey('_suppress_notifications', $unchangedRows[1]);
        $this->assertTrue($unchangedRows[2]['_suppress_notifications']);
        $this->assertCount(4, $changedRows);
        $this->assertSame('firms:VIIRS_SNPP_NRT', $changedRows[0]['_realtime_provider']);
        $this->assertSame('firms:VIIRS_SNPP_NRT', $changedRows[3]['_realtime_provider']);
        $this->assertArrayNotHasKey('_suppress_notifications', $changedRows[1]);
        $this->assertTrue($changedRows[2]['_suppress_notifications']);

        Log::shouldHaveReceived('info')
            ->with('FIRMS fetch success', Mockery::on(
                fn (array $context): bool => ! array_key_exists('url', $context)
                    && ! str_contains(json_encode($context), 'firms-test-key')
            ))
            ->times(3);
        Log::shouldNotHaveReceived('info', ['FIRMS raw row received', Mockery::any()]);

        Schema::dropIfExists('firms_fetch_logs');
    }
}
