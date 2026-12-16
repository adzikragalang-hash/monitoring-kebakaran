<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotspot_realtime_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 100);
            $table->foreignId('hotspot_id')->constrained()->cascadeOnDelete();
            $table->unique(['provider', 'hotspot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotspot_realtime_snapshots');
    }
};