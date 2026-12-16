<?php

namespace Tests\Feature;

use App\Events\HotspotCreated;
use App\Models\Hotspot;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HotspotControllerTest extends TestCase
{
    public function test_map_keeps_himawari_filter_visible_when_no_himawari_observations_exist(): void
    {
        $this->actingAs(new User(['name' => 'Test User', 'email' => 'test@example.com']));

        Schema::create('hotspots', function (Blueprint $table): void {
            $table->id();
            $table->string('satellite')->nullable();
            $table->string('kabupaten')->nullable();
        });
        DB::table('hotspots')->insert([
            'satellite' => 'Aqua',
            'kabupaten' => 'Bandung',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('value="Himawari-9"', false)
            ->assertSee('value="Aqua"', false);
    }

    public function test_hotspot_broadcast_includes_its_province_for_map_scoping(): void
    {
        $hotspot = new Hotspot();
        $hotspot->provinsi = 'Jawa Tengah';

        $this->assertSame(
            'Jawa Tengah',
            (new HotspotCreated($hotspot))->broadcastWith()['provinsi']
        );
    }
}
