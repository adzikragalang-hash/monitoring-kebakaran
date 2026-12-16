<?php

namespace App\Console\Commands;

use App\Services\AdministrativeAreaService;
use App\Services\AreaClassificationService;
use App\Services\GeocodeService;
use App\Services\HimawariService;
use App\Services\HotspotService;
use App\Services\PerhutaniBoundaryService;
use App\Services\TelegramService;
use App\Events\HotspotSnapshotUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class FetchHimawariHotspots extends Command
{
    private const TELEGRAM_NOTIFICATION_MAX_AGE_HOURS = 6;

    protected $signature = 'himawari:fetch {--hours= : Number of recent UTC hours to scan} {--dry-run : Download and parse without saving hotspots}';

    protected $description = 'Ambil deteksi hotspot Himawari-9 L2 WLF dari JAXA P-Tree';

    public function handle(
        HimawariService $himawari,
        HotspotService $hotspots,
        GeocodeService $geocode,
        TelegramService $telegram,
        AdministrativeAreaService $administrative,
        PerhutaniBoundaryService $perhutani,
        AreaClassificationService $areaClassification
    ): int {
        $hours = (int) ($this->option('hours') ?: config('services.himawari.lookback_hours', 48));
        if ($hours < 1 || $hours > 48) {
            $this->error('Opsi --hours harus berada di antara 1 dan 48.');

            return self::INVALID;
        }

        $startedAt = microtime(true);
        try {
            $files = $himawari->getRecentFiles($hours);
            sort($files, SORT_STRING);
            $this->info('Berkas H09 L2 WLF ditemukan: '.count($files));

            if ($this->option('dry-run')) {
                $parsedRows = 0;
                foreach ($files as $remotePath) {
                    $rows = $himawari->parseCsv($himawari->downloadFile($remotePath));
                    $parsedRows += count($rows);
                    $this->line(basename($remotePath).': '.count($rows).' hotspot terdeteksi');
                }

                $this->info('Dry-run selesai; tidak ada data yang disimpan atau notifikasi yang dikirim. Total hotspot terdeteksi: '.$parsedRows);

                return self::SUCCESS;
            }

            $completed = 0;
            $inserted = 0;
            $merged = 0;
            $skipped = 0;
            $failures = 0;
            $snapshotHotspots = [];
            $hasSnapshotBundle = false;

            foreach ($files as $remotePath) {
                if (! $this->claimFile($remotePath)) {
                    continue;
                }

                try {
                    $rows = $this->markRowsForIngestion(
                        $himawari->parseCsv($himawari->downloadFile($remotePath))
                    );
                    $result = $hotspots->saveFromFirms(
                        $rows,
                        $geocode,
                        $telegram,
                        $perhutani,
                        $administrative,
                        $areaClassification,
                        deferGeocoding: true
                    );

                    DB::table('himawari_ingested_files')
                        ->where('remote_path', $remotePath)
                        ->update([
                            'status' => 'processed',
                            'row_count' => count($rows),
                            'inserted_count' => $result['inserted'],
                            'skipped_count' => $result['skipped'],
                            'last_error' => null,
                            'processed_at' => now(),
                            'updated_at' => now(),
                        ]);

                    $completed++;
                    $inserted += $result['inserted'];
                    $merged += $result['merged'];
                    $skipped += $result['skipped'];
                    $hasSnapshotBundle = true;
                    $snapshotHotspots = array_merge(
                        $snapshotHotspots,
                        $result['snapshot_hotspots']['himawari'] ?? []
                    );
                } catch (Throwable $exception) {
                    $failures++;
                    DB::table('himawari_ingested_files')
                        ->where('remote_path', $remotePath)
                        ->update([
                            'status' => 'failed',
                            'last_error' => mb_substr($exception->getMessage(), 0, 2000),
                            'updated_at' => now(),
                        ]);

                    Log::error('Himawari file ingestion failed.', [
                        'remote_path' => $remotePath,
                        'exception' => $exception::class,
                        'message' => $exception->getMessage(),
                    ]);
                    $this->error('Gagal mengolah '.basename($remotePath).': '.$exception->getMessage());
                }
            }

            if ($completed > 0 && $hasSnapshotBundle) {
                $snapshotHotspots = array_values(array_unique($snapshotHotspots));
                $hotspots->replaceRealtimeSnapshot('himawari', $snapshotHotspots);
                try {
                    HotspotSnapshotUpdated::dispatch('himawari', count($snapshotHotspots));
                } catch (Throwable $exception) {
                    Log::warning('Gagal mengirim pembaruan snapshot Himawari.', [
                        'message' => $exception->getMessage(),
                    ]);
                }
            }

            $this->info("File diproses: {$completed}; hotspot baru: {$inserted}; satelit digabung: {$merged}; dilewati: {$skipped}; gagal: {$failures}.");
            Log::info('Himawari fetch completed.', [
                'files_found' => count($files),
                'files_processed' => $completed,
                'inserted' => $inserted,
                'merged' => $merged,
                'skipped' => $skipped,
                'failures' => $failures,
                'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return $failures > 0 ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $exception) {
            Log::error('Himawari fetch failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            $this->error('Pengambilan data Himawari gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function claimFile(string $remotePath): bool
    {
        $now = now();
        DB::table('himawari_ingested_files')->insertOrIgnore([
            'remote_path' => $remotePath,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table('himawari_ingested_files')
            ->where('remote_path', $remotePath)
            ->where(function ($query) use ($now): void {
                $query->whereIn('status', ['pending', 'failed'])
                    ->orWhere(function ($stale) use ($now): void {
                        $stale->where('status', 'processing')
                            ->where('updated_at', '<', $now->copy()->subMinutes(30));
                    });
            })
            ->update([
                'status' => 'processing',
                'last_error' => null,
                'updated_at' => $now,
            ]) === 1;
    }

    private function markRowsForIngestion(array $rows): array
    {
            $notificationCutoff = CarbonImmutable::now('UTC')
                ->subHours(self::TELEGRAM_NOTIFICATION_MAX_AGE_HOURS);

            return array_map(static function (array $row) use ($notificationCutoff): array {
                $acqTime = str_pad((string) ($row['acq_time'] ?? '0000'), 4, '0', STR_PAD_LEFT);
                $detectedAt = CarbonImmutable::createFromFormat(
                    '!Y-m-d Hi',
                    $row['acq_date'].' '.$acqTime,
                    'UTC'
                );
                if (! $detectedAt instanceof CarbonImmutable) {
                    throw new \RuntimeException('Unable to parse Himawari detection time for Telegram filtering.');
                }

                $row['_realtime_provider'] = 'himawari';
                if ($detectedAt->lessThan($notificationCutoff)) {
                    $row['_suppress_notifications'] = true;
                }

                return $row;
            }, $rows);
    }
}
