<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administrative_areas', function (Blueprint $table): void {
            $table->string('provinsi', 120)->nullable();
            $table->unsignedBigInteger('osm_id')->nullable()->unique();
            $table->unsignedTinyInteger('admin_level')->nullable();
            $table->string('data_source', 100)->nullable();
            $table->string('source_version', 40)->nullable();
            $table->double('min_lng')->nullable();
            $table->double('min_lat')->nullable();
            $table->double('max_lng')->nullable();
            $table->double('max_lat')->nullable();

            $table->index(['provinsi', 'admin_level'], 'admin_areas_prov_level_idx');
            $table->index(['min_lng', 'max_lng'], 'admin_areas_lng_bounds_idx');
            $table->index(['min_lat', 'max_lat'], 'admin_areas_lat_bounds_idx');
        });
    }

    public function down(): void
    {
        Schema::table('administrative_areas', function (Blueprint $table): void {
            $table->dropUnique('administrative_areas_osm_id_unique');
            $table->dropIndex('admin_areas_prov_level_idx');
            $table->dropIndex('admin_areas_lng_bounds_idx');
            $table->dropIndex('admin_areas_lat_bounds_idx');
            $table->dropColumn([
                'provinsi',
                'osm_id',
                'admin_level',
                'data_source',
                'source_version',
                'min_lng',
                'min_lat',
                'max_lng',
                'max_lat',
            ]);
        });
    }
};
