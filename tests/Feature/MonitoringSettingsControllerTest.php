<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonitoringSettingsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $user = new User(['name' => 'Test User', 'email' => 'test@example.com']);
        $user->role = User::ROLE_SUPER_ADMIN;
        $this->actingAs($user);
        Schema::create('monitoring_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('province', 120)->unique();
            $table->boolean('monitoring_enabled')->default(false);
            $table->boolean('telegram_enabled')->default(false);
            $table->timestamps();
        });
        DB::table('monitoring_regions')->insert([
            [
                'province' => 'Jawa Barat',
                'monitoring_enabled' => true,
                'telegram_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'province' => 'Banten',
                'monitoring_enabled' => true,
                'telegram_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_it_saves_monitoring_and_telegram_toggles_per_province(): void
    {
        $this->get('/pengaturan/monitoring')
            ->assertOk()
            ->assertSee('Jawa Barat')
            ->assertSee('Banten')
            ->assertSee('Bali');

        $this->put('/pengaturan/monitoring', [
            'monitoring' => ['bali'],
            'telegram' => ['banten'],
        ])
            ->assertRedirect('/pengaturan/monitoring')
            ->assertSessionHas('monitoring_data_changed', true);

        $this->assertDatabaseHas('monitoring_regions', [
            'province' => 'Bali',
            'monitoring_enabled' => true,
            'telegram_enabled' => false,
        ]);
        $this->assertDatabaseHas('monitoring_regions', [
            'province' => 'Banten',
            'monitoring_enabled' => false,
            'telegram_enabled' => true,
        ]);
        $this->assertDatabaseHas('monitoring_regions', [
            'province' => 'Jawa Barat',
            'monitoring_enabled' => false,
            'telegram_enabled' => false,
        ]);
    }

    public function test_it_lists_provinces_alphabetically_in_both_pickers(): void
    {
        $this->get('/pengaturan/monitoring')
            ->assertOk()
            ->assertSeeInOrder([
                'Aceh',
                'Bali',
                'Banten',
                'Bengkulu',
                'Aceh',
                'Bali',
                'Banten',
                'Bengkulu',
            ]);
    }

    public function test_settings_page_combines_monitoring_and_kph_management_tabs(): void
    {
        $this->get('/pengaturan/monitoring')
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('aria-controls="monitoringSettingsPanel"', false)
            ->assertSee('aria-controls="kphSettingsPanel"', false)
            ->assertSee('id="headerTimesVisibilityToggle"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('id="perhutaniUploadDialog"', false)
            ->assertSee('data-open-perhutani-upload', false)
            ->assertSee('Kelola Data KPH')
            ->assertSee('monitoring-kebakaran:data-changed', false)
            ->assertSee("new Event('monitoring-data-changed')", false);
    }
}
