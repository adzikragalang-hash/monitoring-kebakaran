<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perhutani_areas', function (Blueprint $table) {
            $table->string('source_key')->nullable()->unique();
            $table->json('attributes')->nullable();
            $table->decimal('min_longitude', 12, 8)->nullable();
            $table->decimal('min_latitude', 12, 8)->nullable();
            $table->decimal('max_longitude', 12, 8)->nullable();
            $table->decimal('max_latitude', 12, 8)->nullable();
            $table->index(['min_longitude', 'max_longitude', 'min_latitude', 'max_latitude'], 'perhutani_areas_bounds_index');
        });
    }

    public function down(): void
    {
        Schema::table('perhutani_areas', function (Blueprint $table) {
            $table->dropIndex('perhutani_areas_bounds_index');
            $table->dropUnique(['source_key']);
            $table->dropColumn([
                'source_key',
                'attributes',
                'min_longitude',
                'min_latitude',
                'max_longitude',
                'max_latitude',
            ]);
        });
    }
};
