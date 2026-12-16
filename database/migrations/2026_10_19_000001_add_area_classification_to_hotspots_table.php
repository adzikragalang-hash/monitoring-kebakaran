<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotspots', function (Blueprint $table) {
            $table->string('area_category')->default('unknown');
            $table->string('area_name')->nullable();
            $table->string('area_source')->nullable();
            $table->json('area_source_data')->nullable();
            $table->string('area_classification_status')->default('pending');
            $table->timestamp('area_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hotspots', function (Blueprint $table) {
            $table->dropColumn([
                'area_category',
                'area_name',
                'area_source',
                'area_source_data',
                'area_classification_status',
                'area_checked_at',
            ]);
        });
    }
};