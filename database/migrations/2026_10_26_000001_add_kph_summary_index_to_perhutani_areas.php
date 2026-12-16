<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perhutani_areas', function (Blueprint $table) {
            $table->index(
                ['kph', 'min_latitude', 'min_longitude', 'max_latitude', 'max_longitude', 'updated_at'],
                'perhutani_kph_summary_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('perhutani_areas', function (Blueprint $table) {
            $table->dropIndex('perhutani_kph_summary_index');
        });
    }
};
