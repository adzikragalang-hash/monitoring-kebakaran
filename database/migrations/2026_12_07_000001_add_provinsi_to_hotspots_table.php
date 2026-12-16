<?php

use App\Services\HotspotService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hotspots', 'provinsi')) {
            Schema::table('hotspots', function (Blueprint $table): void {
                $table->string('provinsi', 120)->nullable()->index();
            });
        }

        DB::table('hotspots')
            ->select(['id', 'kabupaten'])
            ->whereNull('provinsi')
            ->orderBy('id')
            ->chunkById(1000, function ($hotspots): void {
                foreach ($hotspots as $hotspot) {
                    $province = HotspotService::provinceForKabupaten($hotspot->kabupaten);
                    $provinceName = match ($province) {
                        'jawa_barat' => 'Jawa Barat',
                        'banten' => 'Banten',
                        default => null,
                    };

                    if ($provinceName !== null) {
                        DB::table('hotspots')
                            ->where('id', $hotspot->id)
                            ->update(['provinsi' => $provinceName]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('hotspots', 'provinsi')) {
            Schema::table('hotspots', function (Blueprint $table): void {
                $table->dropColumn('provinsi');
            });
        }
    }
};
