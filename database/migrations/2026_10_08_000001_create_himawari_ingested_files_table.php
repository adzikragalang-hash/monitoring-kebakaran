<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('himawari_ingested_files', function (Blueprint $table) {
            $table->id();
            $table->string('remote_path', 255)->unique();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('inserted_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('himawari_ingested_files');
    }
};
