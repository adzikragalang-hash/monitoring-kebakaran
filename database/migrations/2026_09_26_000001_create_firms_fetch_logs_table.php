<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('firms_fetch_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source')->nullable();
            $table->unsignedInteger('days')->default(1);
            $table->string('status')->default('success');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->dateTime('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firms_fetch_logs');
    }
};
