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
    Schema::create('hotspots', function (Blueprint $table) {
        $table->id();
        $table->decimal('latitude', 10, 7);
        $table->decimal('longitude', 10, 7);
        $table->dateTime('detected_at');
        $table->string('satellite')->nullable();
        $table->string('instrument')->nullable();
        $table->float('confidence')->nullable();
        $table->float('brightness')->nullable();
        $table->float('frp')->nullable();
        $table->string('status')->default('terdeteksi');
        $table->string('kabupaten')->nullable();
        $table->string('kecamatan')->nullable();
        $table->boolean('is_perhutani')->default(false);
        $table->string('kph')->nullable();
        $table->string('bkph')->nullable();
        $table->string('rph')->nullable();
        $table->string('petak')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotspots');
    }
};
