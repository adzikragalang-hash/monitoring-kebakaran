<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('firms_fetch_logs', function (Blueprint $table): void {
            $table->char('payload_hash', 64)->nullable()->after('error_message');
        });
    }

    public function down(): void
    {
        Schema::table('firms_fetch_logs', function (Blueprint $table): void {
            $table->dropColumn('payload_hash');
        });
    }
};