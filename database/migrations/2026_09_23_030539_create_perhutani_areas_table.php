<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('perhutani_areas', function (Blueprint $table) {
        $table->id();
        $table->string('kph')->nullable();
        $table->string('bkph')->nullable();
        $table->string('rph')->nullable();
        $table->string('petak')->nullable();
        $table->longText('geometry')->nullable(); // GeoJSON / WKT
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perhutani_areas');
    }
};
