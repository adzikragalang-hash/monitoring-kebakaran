<?php

namespace App\Console\Commands;

use App\Models\Hotspot;
use App\Jobs\ResolveHotspotRegion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RepairHotspotRegions extends Command
{
    protected $signature = 'hotspots:repair-regions {--provinsi=* : Batasi perbaikan ke provinsi yang dipilih}';

    protected $description = 'Antrekan pengayaan kabupaten, kecamatan, dan desa hotspot yang masih kosong';

    public function handle(): int
    {
        $provinces = array_values(array_filter(array_map(
            fn ($province): string => trim((string) $province),
            (array) $this->option('provinsi')
        )));

        if ($provinces !== [] && ! Schema::hasColumn('hotspots', 'provinsi')) {
            $this->error('Kolom provinsi tidak tersedia; jalankan migrasi terlebih dahulu.');
            return self::FAILURE;
        }

        $query = Hotspot::query()->where(function ($q) {
            $q->whereNull('kabupaten')
                ->orWhere('kabupaten', '')
                ->orWhereNull('kecamatan')
                ->orWhere('kecamatan', '')
                ->orWhereNull('desa')
                ->orWhere('desa', '');
        });
        if ($provinces !== []) {
            $query->whereIn('provinsi', $provinces);
        }

        $count = $query->count();

        if ($count === 0) {
            $this->info('Tidak ada hotspot yang membutuhkan perbaikan nama wilayah.');
            return self::SUCCESS;
        }

        $this->info("Mengantrekan pengayaan wilayah untuk {$count} hotspot...");

        $query->select('id')->chunkById(100, function ($hotspots): void {
            foreach ($hotspots as $hotspot) {
                ResolveHotspotRegion::dispatch($hotspot->id)
                    ->onConnection('database')
                    ->onQueue('regions');
            }
        });

        $this->info("✅ {$count} hotspot masuk antrean regions.");

        return self::SUCCESS;
    }
}
