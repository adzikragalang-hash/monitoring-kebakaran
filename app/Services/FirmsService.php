<?php

namespace App\Services;

use App\Models\FirmsFetchLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirmsService
{
    private const REALTIME_BUNDLE_WINDOW_MINUTES = 30;
    private const TELEGRAM_NOTIFICATION_MAX_AGE_HOURS = 12;

    protected string $mapKey;
    protected array  $sources;
    protected ?string $area;
    protected MonitoringRegionService $monitoringRegions;

    public function __construct(?MonitoringRegionService $monitoringRegions = null)
    {
        $this->mapKey  = config('services.firms.map_key');
        $this->sources = config('services.firms.sources');
        $this->monitoringRegions = $monitoringRegions ?? new MonitoringRegionService();
        $this->area = $this->monitoringRegions->firmsArea();
    }

    /**
    * Ambil data baru dari semua satelit yang dikonfigurasi.
     */
    public function getHotspots(int $days = 1): array
    {
        if ($this->area === null) {
            Log::warning('FIRMS tidak dijalankan karena cakupan batas provinsi Indonesia tidak tersedia.');

            return [];
        }

        $allRows = [];

        foreach ($this->sources as $source) {
            $source = trim($source);
            if (empty($source)) continue;

            $rows = $this->fetchFromSource($source, $days);
            $allRows = array_merge($allRows, $rows);

            // Jeda 1 detik antar satelit (biar tidak kena rate limit NASA)
            sleep(1);
        }

        return $allRows;
    }

    /**
     * Ambil data dari satu satelit.
     */
    protected function fetchFromSource(string $source, int $days): array
    {
        if ($this->area === null) {
            return [];
        }

        $startedAt = microtime(true);
        $url = "https://firms.modaps.eosdis.nasa.gov/api/area/csv/"
             . "{$this->mapKey}/{$source}/{$this->area}/{$days}";

        Log::info('FIRMS fetch start', [
            'source' => $source,
            'days' => $days,
        ]);

        try {
            $response = Http::timeout(60)->get($url);

            if (!$response->successful()) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                Log::error('FIRMS fetch failed', [
                    'source' => $source,
                    'days' => $days,
                    'status_code' => $response->status(),
                    'elapsed_ms' => $elapsedMs,
                ]);

                FirmsFetchLog::create([
                    'source' => $source,
                    'days' => $days,
                    'status' => 'failed',
                    'row_count' => 0,
                    'error_message' => 'HTTP ' . $response->status(),
                    'fetched_at' => Carbon::now('Asia/Jakarta'),
                ]);

                return [];
            }

            $rows = $this->parseCsv($response->body());
            $bundleRows = $this->latestRealtimeBundle($rows);
            $payloadHash = $this->payloadHash($bundleRows);
            $previousPayloadHash = FirmsFetchLog::query()
                ->where('source', $source)
                ->where('status', 'success')
                ->whereNotNull('payload_hash')
                ->latest('fetched_at')
                ->value('payload_hash');
            $hasNewData = $bundleRows !== [] && $payloadHash !== $previousPayloadHash;
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

            Log::info('FIRMS fetch success', [
                'source' => $source,
                'days' => $days,
                'row_count' => count($rows),
                'has_new_data' => $hasNewData,
                'elapsed_ms' => $elapsedMs,
            ]);

            Log::info('FIRMS fetch end', [
                'source' => $source,
                'days' => $days,
                'row_count' => count($rows),
                'has_new_data' => $hasNewData,
                'elapsed_ms' => $elapsedMs,
            ]);

            FirmsFetchLog::create([
                'source' => $source,
                'days' => $days,
                'status' => 'success',
                'row_count' => count($rows),
                'error_message' => null,
                'payload_hash' => $payloadHash,
                'fetched_at' => Carbon::now('Asia/Jakarta'),
            ]);

            $realtimeRows = array_fill_keys(array_map('serialize', $bundleRows), true);
            $notificationCutoff = Carbon::now('UTC')->subHours(self::TELEGRAM_NOTIFICATION_MAX_AGE_HOURS);

            return array_map(static function (array $row) use ($realtimeRows, $notificationCutoff, $source): array {
                $result = $row;
                $detectedAt = self::acquisitionTime($row);

                if ($detectedAt === null || $detectedAt->lessThan($notificationCutoff)) {
                    $result['_suppress_notifications'] = true;
                }

                if (isset($realtimeRows[serialize($row)])) {
                    $result['_realtime_provider'] = 'firms:'.$source;
                }

                return $result;
            }, $rows);
        } catch (\Throwable $e) {
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            Log::error('FIRMS fetch exception', [
                'source' => $source,
                'days' => $days,
                'message' => $this->redactMapKey($e->getMessage()),
                'elapsed_ms' => $elapsedMs,
            ]);

            FirmsFetchLog::create([
                'source' => $source,
                'days' => $days,
                'status' => 'exception',
                'row_count' => 0,
                'error_message' => $this->redactMapKey($e->getMessage()),
                'fetched_at' => Carbon::now('Asia/Jakarta'),
            ]);

            return [];
        }
    }

    protected function redactMapKey(string $message): string
    {
        return $this->mapKey === ''
            ? $message
            : str_replace($this->mapKey, '[REDACTED]', $message);
    }

    private function payloadHash(array $rows): string
    {
        $canonicalRows = array_map(static function (array $row): array {
            ksort($row);

            return $row;
        }, $rows);
        usort($canonicalRows, static fn (array $left, array $right): int => strcmp(
            json_encode($left, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            json_encode($right, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        ));

        return hash(
            'sha256',
            json_encode($canonicalRows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function latestRealtimeBundle(array $rows): array
    {
        $datedRows = [];
        foreach ($rows as $row) {
            $detectedAt = self::acquisitionTime($row);
            if ($detectedAt !== null) {
                $datedRows[] = [$row, $detectedAt];
            }
        }

        if ($datedRows === []) {
            return [];
        }

        $latestDetectedAt = collect($datedRows)->max(static fn (array $entry) => $entry[1]);
        $bundleStart = $latestDetectedAt->copy()->subMinutes(self::REALTIME_BUNDLE_WINDOW_MINUTES);

        return array_values(array_map(
            static fn (array $entry): array => $entry[0],
            array_filter($datedRows, static fn (array $entry): bool => $entry[1]->greaterThanOrEqualTo($bundleStart))
        ));
    }

    private static function acquisitionTime(array $row): ?Carbon
    {
        $date = $row['acq_date'] ?? null;
        $time = str_pad((string) ($row['acq_time'] ?? '0000'), 4, '0', STR_PAD_LEFT);
        if (! is_string($date)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1
            || preg_match('/^\d{4}$/D', $time) !== 1) {
            return null;
        }

        try {
            $detectedAt = Carbon::createFromFormat(
                'Y-m-d H:i',
                $date.' '.substr($time, 0, 2).':'.substr($time, 2, 2),
                'UTC'
            );
        } catch (\Throwable) {
            return null;
        }

        return $detectedAt === false ? null : $detectedAt;
    }

    /**
     * Parsing CSV dari NASA FIRMS.
     */
    protected function parseCsv(string $csv): array
    {
        $lines = array_filter(explode("\n", trim($csv)));
        if (count($lines) < 2) return [];

        $headers = str_getcsv(array_shift($lines));
        $headers = array_map('trim', $headers);

        $results = [];
        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $row = str_getcsv($line);
            if (count($row) !== count($headers)) continue;

            $parsed = array_combine($headers, $row);
            $results[] = $parsed;
        }

        return $results;
    }
}