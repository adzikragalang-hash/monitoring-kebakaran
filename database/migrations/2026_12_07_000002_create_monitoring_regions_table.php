<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('province', 120)->unique();
            $table->boolean('monitoring_enabled')->default(false);
            $table->boolean('telegram_enabled')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('monitoring_regions')->insert([
            [
                'province' => 'Jawa Barat',
                'monitoring_enabled' => true,
                'telegram_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'province' => 'Banten',
                'monitoring_enabled' => true,
                'telegram_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_regions');
    }
};
