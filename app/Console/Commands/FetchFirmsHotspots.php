<?php

namespace App\Console\Commands;

use App\Events\HotspotSnapshotUpdated;
use App\Services\AdministrativeAreaService;
use App\Services\AreaClassificationService;
use App\Services\FirmsService;
use App\Services\HotspotService;
use App\Services\GeocodeService;
use App\Services\PerhutaniBoundaryService;
use Illuminate\Console\Command;
use App\Services\TelegramService;

class FetchFirmsHotspots extends Command
{
    protected $signature = 'firms:fetch {--days=1}';
    protected $description = 'Ambil data hotspot dari NASA FIRMS';

    public function handle(
        FirmsService $firms,
        HotspotService $hotspots,
        GeocodeService $geocode,
        TelegramService $telegram,
        AdministrativeAreaService $administrative,
        PerhutaniBoundaryService $perhutani,
        AreaClassificationService $areaClassification
    ): int {
        $days = (int) $this->option('days');
        $sources = implode(', ', config('services.firms.sources'));
        $startedAt = microtime(true);

        try {
            $this->writeDedicatedLog('FIRMS fetch triggered', [
                'days' => $days,
                'sources' => config('services.firms.sources', []),
                'started_at' => now()->setTimezone('Asia/Jakarta')->toDateTimeString(),
            ]);

            $this->info("Mengambil data NASA FIRMS ({$days} hari terakhir)...");
            $this->line("Satelit: {$sources}");
            $this->newLine();

            \Illuminate\Support\Facades\Log::info('FIRMS command start', [
                'days' => $days,
                'sources' => config('services.firms.sources', []),
            ]);

            $rows = $firms->getHotspots($days);
            $this->info('Total diterima dari NASA: ' . count($rows));
            $this->newLine();

            if (empty($rows)) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                \Illuminate\Support\Facades\Log::warning('FIRMS command success without rows', [
                    'days' => $days,
                    'row_count' => 0,
                    'elapsed_ms' => $elapsedMs,
                ]);
                \Illuminate\Support\Facades\Log::info('FIRMS command end', [
                    'days' => $days,
                    'row_count' => 0,
                    'status' => 'success_no_rows',
                    'elapsed_ms' => $elapsedMs,
                ]);
                $this->warn('Tidak ada data hotspot.');
                return self::SUCCESS;
            }

            $result = $hotspots->saveFromFirms(
                $rows,
                $geocode,
                $telegram,
                $perhutani,
                $administrative,
                $areaClassification,
                deferGeocoding: true
            );
            $snapshotHotspotCount = 0;
            foreach ($result['snapshot_hotspots'] as $provider => $hotspotIds) {
                $hotspots->replaceRealtimeSnapshot($provider, $hotspotIds);
                $snapshotHotspotCount += count($hotspotIds);
            }
            if ($result['snapshot_hotspots'] !== []) {
                try {
                    HotspotSnapshotUpdated::dispatch('firms', $snapshotHotspotCount);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal mengirim pembaruan snapshot FIRMS.', [
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            $this->info("✅ Tersimpan: {$result['inserted']}");
            $this->info("🛰️  Satelit digabung ke hotspot yang sama: {$result['merged']}");
            $this->info("⏭️  Dilewati: {$result['skipped']}");

            if ($result['new_hotspots']->isNotEmpty()) {
                $this->newLine();
                $this->info('📊 Sebaran per satelit:');
                $perSatelit = $result['new_hotspots']->groupBy('satellite');
                foreach ($perSatelit as $sat => $items) {
                    $this->line("  • {$sat}: " . $items->count());
                }

                $this->newLine();
                $this->info('🔥 Contoh hotspot baru:');
                foreach ($result['new_hotspots']->take(5) as $h) {
                    $kab = $h->kabupaten ?? '-';
                    $kec = $h->kecamatan ?? '-';
                    $this->line("  • {$h->latitude}, {$h->longitude} | {$h->satellite} | {$h->status} | {$kec}, {$kab}");
                }
            }

            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            \Illuminate\Support\Facades\Log::info('FIRMS command success', [
                'days' => $days,
                'row_count' => count($rows),
                'inserted' => $result['inserted'],
                'merged' => $result['merged'],
                'skipped' => $result['skipped'],
                'elapsed_ms' => $elapsedMs,
            ]);
            \Illuminate\Support\Facades\Log::info('FIRMS command end', [
                'days' => $days,
                'row_count' => count($rows),
                'inserted' => $result['inserted'],
                'merged' => $result['merged'],
                'skipped' => $result['skipped'],
                'status' => 'success',
                'elapsed_ms' => $elapsedMs,
            ]);
            $this->writeDedicatedLog('FIRMS fetch completed', [
                'days' => $days,
                'row_count' => count($rows),
                'inserted' => $result['inserted'],
                'merged' => $result['merged'],
                'skipped' => $result['skipped'],
                'elapsed_ms' => $elapsedMs,
                'finished_at' => now()->setTimezone('Asia/Jakarta')->toDateTimeString(),
            ]);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            \Illuminate\Support\Facades\Log::error('FIRMS command fail', [
                'days' => $days,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'elapsed_ms' => $elapsedMs,
            ]);
            \Illuminate\Support\Facades\Log::info('FIRMS command end', [
                'days' => $days,
                'status' => 'fail',
                'elapsed_ms' => $elapsedMs,
            ]);
            $this->writeDedicatedLog('FIRMS fetch failed', [
                'days' => $days,
                'message' => $e->getMessage(),
                'elapsed_ms' => $elapsedMs,
                'finished_at' => now()->setTimezone('Asia/Jakarta')->toDateTimeString(),
            ]);
            $this->error('FIRMS fetch gagal: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    protected function writeDedicatedLog(string $event, array $context = []): void
    {
        $timestamp = now()->setTimezone('Asia/Jakarta')->toDateTimeString();
        $line = '[' . $timestamp . '] ' . $event . ' ' . json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        $path = storage_path('logs/firms-fetch.log');
        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }
}