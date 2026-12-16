<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('administrative_areas', function (Blueprint $table) {
            $table->string('desa')->nullable()->after('kecamatan');
        });
    }

    public function down()
    {
        Schema::table('administrative_areas', function (Blueprint $table) {
            $table->dropColumn('desa');
        });
    }
};