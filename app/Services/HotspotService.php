<?php

namespace App\Services;

use App\Jobs\ClassifyHotspotArea;
use App\Jobs\ResolveHotspotRegion;
use App\Services\AreaClassificationService;
use App\Events\HotspotCreated;
use App\Models\Hotspot;
use App\Models\TelegramNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class HotspotService
{
    /**
     * Legacy bounds used only when the province column is not available.
     */
    private const MONITORED_REGION_BOUNDS = [
        'min_lat' => -7.85,
        'max_lat' => -5.85,
        'min_lng' => 104.80,
        'max_lng' => 108.80,
    ];

    public const MONITORED_REGION_KABUPATEN_KEYWORDS = [
        'bandung', 'bogor', 'bekasi', 'cianjur', 'ciamis', 'cirebon', 'garut',
        'indramayu', 'karawang', 'kuningan', 'majalengka', 'pangandaran',
        'purwakarta', 'subang', 'sukabumi', 'sumedang', 'tasikmalaya',
        'depok', 'cimahi', 'banjar',
        'banten', 'serang', 'cilegon', 'pandeglang', 'lebak', 'tangerang',
    ];

    public const PROVINCE_KABUPATEN_NAMES = [
        'jawa_barat' => [
            'bandung', 'bandung barat', 'banjar', 'bekasi', 'bogor', 'ciamis',
            'cianjur', 'cimahi', 'cirebon', 'depok', 'garut', 'indramayu',
            'karawang', 'kota bandung', 'kota bekasi', 'kota bogor',
            'kota cimahi', 'kota cirebon', 'kota depok', 'kota sukabumi',
            'kota tasikmalaya', 'kuningan', 'majalengka', 'pangandaran',
            'purwakarta', 'subang', 'sukabumi', 'sumedang', 'tasikmalaya',
        ],
        'banten' => [
            'banten', 'cilegon', 'lebak', 'pandeglang', 'serang', 'tangerang',
            'tangerang selatan',
        ],
    ];

    public const PROVINCE_KABUPATEN_OPTIONS = [
        'jawa_barat' => [
            'Bandung', 'Bandung Barat', 'Bekasi', 'Bogor', 'Ciamis', 'Cianjur',
            'Cirebon', 'Garut', 'Indramayu', 'Karawang', 'Kuningan',
            'Majalengka', 'Pangandaran', 'Purwakarta', 'Subang', 'Sukabumi',
            'Sumedang', 'Tasikmalaya', 'Kota Bandung', 'Kota Banjar',
            'Kota Bekasi', 'Kota Bogor', 'Kota Cimahi', 'Kota Cirebon',
            'Kota Depok', 'Kota Sukabumi', 'Kota Tasikmalaya',
        ],
        'banten' => [
            'Lebak', 'Pandeglang', 'Serang', 'Tangerang', 'Kota Cilegon',
            'Kota Serang', 'Kota Tangerang', 'Kota Tangerang Selatan',
        ],
    ];

    /**
     * Simpan data hotspot satelit ke database.
     *
     * @param bool $deferGeocoding Queue remote region lookups after saving the hotspot.
     * @return array{inserted:int, merged:int, skipped:int, new_hotspots:\Illuminate\Support\Collection, snapshot_hotspots:array<string, array<int>>}
     */
    public function saveFromFirms(
        array $rows,
        GeocodeService $geocode,
        TelegramService $telegram,
        ?PerhutaniBoundaryService $perhutani = null,
        ?AdministrativeAreaService $administrative = null,
        ?AreaClassificationService $areaClassification = null,
        ?MonitoringRegionService $monitoringRegions = null,
        bool $deferGeocoding = false
    ): array {
        $inserted = 0;
        $merged = 0;
        $skipped = 0;
        $newHotspots = collect();
        $snapshotHotspots = [];
        $retriedTelegramNotifications = [];
        $landAreas = $administrative ?? new AdministrativeAreaService();
        $regions = $monitoringRegions ?? new MonitoringRegionService();
        $hasProvinceColumn = Schema::hasColumn('hotspots', 'provinsi');
        $fetchedAt = now()->setTimezone('Asia/Jakarta');
        $registerSnapshotHotspot = static function (?string $provider, Hotspot $hotspot) use (&$snapshotHotspots): void {
            if ($provider !== null && $provider !== '') {
                $snapshotHotspots[$provider][$hotspot->id] = $hotspot->id;
            }
        };

        foreach ($rows as $row) {
            try {
                $snapshotProvider = isset($row['_realtime_provider'])
                    ? (string) $row['_realtime_provider']
                    : null;
                if ($snapshotProvider !== null && $snapshotProvider !== '') {
                    $snapshotHotspots[$snapshotProvider] ??= [];
                }
                // NASA FIRMS format: acq_date = "2024-01-15", acq_time = "1234" (HHMM UTC)
                $acqDate = $row['acq_date'] ?? null;
                $acqTime = str_pad($row['acq_time'] ?? '0000', 4, '0', STR_PAD_LEFT);
                if (!$acqDate) continue;

                $detectedAt = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $acqDate . ' ' . substr($acqTime, 0, 2) . ':' . substr($acqTime, 2, 2),
                    'UTC'
                )->setTimezone('Asia/Jakarta')->startOfMinute();

                $lat = round((float) ($row['latitude'] ?? 0), 7);
                $lng = round((float) ($row['longitude'] ?? 0), 7);
                $satellite = trim((string) ($row['satellite'] ?? 'unknown')) ?: 'unknown';
                $detectedAtValue = $detectedAt->format('Y-m-d H:i:s');
                if (! $landAreas->isOnLand($lat, $lng)) {
                    Log::warning('Hotspot satelit dilewati karena koordinat tidak berada di daratan.', [
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'satellite' => $satellite,
                        'detected_at' => $detectedAtValue,
                        'reason' => 'outside_land_polygons',
                    ]);
                    $skipped++;
                    continue;
                }

                $province = $landAreas->resolveProvince($lat, $lng);
                $notificationEnabledForProvince = $regions->isMonitoringEnabled($province)
                    && $regions->isTelegramEnabled($province);
                $shouldNotify = ! ($row['_suppress_notifications'] ?? false)
                    && $notificationEnabledForProvince;

                $detectedMinuteStart = $detectedAt->copy()->startOfMinute();
                $detectedMinuteEnd = $detectedMinuteStart->copy()->addMinute()->subSecond();
                $existingHotspot = Hotspot::query()
                    ->where('latitude', $lat)
                    ->where('longitude', $lng)
                    ->whereBetween('detected_at', [$detectedMinuteStart, $detectedMinuteEnd])
                    ->first();

                if ($existingHotspot && config('services.firms.dedupe', true)) {
                    $satellites = Hotspot::satelliteNames($existingHotspot->satellite);
                    if (in_array($satellite, $satellites, true)) {
                        $existingHotspot->fetched_at = $fetchedAt;
                        if ($hasProvinceColumn) {
                            $existingHotspot->provinsi ??= $province;
                        }
                        $existingHotspot->save();
                        $registerSnapshotHotspot($snapshotProvider, $existingHotspot);
                        Log::info('Hotspot skipped: duplicate row detected.', [
                            'latitude' => $lat,
                            'longitude' => $lng,
                            'detected_at' => $detectedAt->toDateTimeString(),
                            'satellite' => $satellite,
                        ]);
                        $this->retryFailedTelegramNotification(
                            $existingHotspot,
                            $notificationEnabledForProvince,
                            $retriedTelegramNotifications,
                            $telegram,
                            $landAreas,
                            $geocode
                        );
                        $skipped++;
                        continue;
                    }

                    $existingHotspot->satellite = implode('|', [...$satellites, $satellite]);
                    $existingHotspot->fetched_at = $fetchedAt;
                    if ($hasProvinceColumn) {
                        $existingHotspot->provinsi ??= $province;
                    }
                    $existingHotspot->save();
                    $registerSnapshotHotspot($snapshotProvider, $existingHotspot);
                    $merged++;

                    try {
                        HotspotCreated::dispatch($existingHotspot);
                    } catch (\Throwable $e) {
                        Log::warning('Gagal broadcast pembaruan satelit hotspot: '.$e->getMessage(), [
                            'hotspot_id' => $existingHotspot->id,
                        ]);
                    }

                    $this->retryFailedTelegramNotification(
                        $existingHotspot,
                        $notificationEnabledForProvince,
                        $retriedTelegramNotifications,
                        $telegram,
                        $landAreas,
                        $geocode
                    );

                    continue;
                }

                $confidence = $this->parseConfidence($row['confidence'] ?? null);
                $frp = isset($row['frp']) ? (float) $row['frp'] : null;
                $brightness = isset($row['bright_ti4']) ? (float) $row['bright_ti4'] : null;

                $region = $administrative ? $administrative->resolveRegion($lat, $lng) : ['kabupaten' => null, 'kecamatan' => null, 'desa' => null];

                $needsRegionEnrichment = empty($region['kabupaten'])
                    || empty($region['kecamatan'])
                    || empty($region['desa']);
                if ($needsRegionEnrichment && (! $deferGeocoding || $shouldNotify)) {
                    $region = $landAreas->mergeRegion(
                        $region,
                        $geocode->getRegion($lat, $lng)
                    );
                    $needsRegionEnrichment = empty($region['kabupaten'])
                        || empty($region['kecamatan'])
                        || empty($region['desa']);
                }
                if ($needsRegionEnrichment && $shouldNotify && $administrative === null) {
                    $region = $landAreas->mergeRegion(
                        $region,
                        $landAreas->resolveRegion($lat, $lng)
                    );
                    $needsRegionEnrichment = empty($region['kabupaten'])
                        || empty($region['kecamatan'])
                        || empty($region['desa']);
                }

                if (!array_key_exists('desa', $region)) {
                    $region['desa'] = null;
                }

                $perhutaniArea = $perhutani ? $perhutani->resolveArea($lat, $lng) : [
                    'is_perhutani' => false,
                    'kph' => null,
                    'bkph' => null,
                    'rph' => null,
                    'petak' => null,
                ];
                $areaResult = ($areaClassification && ($perhutaniArea['is_perhutani'] ?? false))
                    ? $areaClassification->classify($lat, $lng, $perhutaniArea)
                    : [
                    'area_category' => 'unknown',
                    'area_name' => null,
                    'area_source' => null,
                    'area_source_data' => null,
                    'area_classification_status' => 'pending',
                    'area_checked_at' => null,
                ];

                $hotspotData = [
                    'latitude'    => $lat,
                    'longitude'   => $lng,
                    'detected_at' => $detectedAt,
                    'fetched_at'  => $fetchedAt,
                    'satellite'   => $satellite,
                    'instrument'  => $row['instrument'] ?? null,
                    'confidence'  => $confidence,
                    'brightness'  => $brightness,
                    'frp'         => $frp,
                    'fire_level'  => isset($row['fire_level']) ? (int) $row['fire_level'] : null,
                    'reliability' => isset($row['reliability']) ? (int) $row['reliability'] : null,
                    'status'      => $row['status'] ?? Hotspot::classifyFirmsStatus($confidence, $frp),
                    'kabupaten'   => $region['kabupaten'],
                    'kecamatan'   => $region['kecamatan'],
                    'desa'        => $region['desa'] ?? null,
                    'is_perhutani'=> $perhutaniArea['is_perhutani'],
                    'kph'         => $perhutaniArea['kph'],
                    'bkph'        => $perhutaniArea['bkph'],
                    'rph'         => $perhutaniArea['rph'],
                    'petak'       => $perhutaniArea['petak'],
                    ...$areaResult,
                ];
                if ($hasProvinceColumn) {
                    $hotspotData['provinsi'] = $province;
                }

                $hotspot = Hotspot::create($hotspotData);
                if ($deferGeocoding && $needsRegionEnrichment) {
                    $this->dispatchRegionResolution($hotspot);
                }

                $newHotspots->push($hotspot);
                $registerSnapshotHotspot($snapshotProvider, $hotspot);
                $inserted++;

                if ($areaClassification && ! ($perhutaniArea['is_perhutani'] ?? false)) {
                    try {
                        ClassifyHotspotArea::dispatch($hotspot->id)->onConnection('database');
                    } catch (\Throwable $e) {
                        Log::warning('Gagal mengantrekan klasifikasi kawasan hotspot.', [
                            'hotspot_id' => $hotspot->id,
                            'message' => $e->getMessage(),
                        ]);
                    }
                }

                try {
                    HotspotCreated::dispatch($hotspot);
                } catch (\Throwable $e) {
                    Log::warning('Gagal broadcast hotspot baru: ' . $e->getMessage(), [
                        'hotspot_id' => $hotspot->id,
                    ]);
                }

                if ($shouldNotify) {
                    try {
                        $telegram->notifyNewHotspot($hotspot);
                    } catch (\Throwable $e) {
                        Log::error('Gagal kirim notif Telegram: ' . $e->getMessage(), [
                            'hotspot_id' => $hotspot->id,
                        ]);
                    }
                }

            } catch (\Throwable $e) {
                Log::error('Gagal simpan hotspot: ' . $e->getMessage(), ['row' => $row]);
            }
        }

        return [
            'inserted'      => $inserted,
            'merged'        => $merged,
            'skipped'       => $skipped,
            'new_hotspots'  => $newHotspots,
            'snapshot_hotspots' => collect($snapshotHotspots)
                ->map(static fn (array $ids): array => array_values($ids))
                ->all(),
        ];
    }

    private function retryFailedTelegramNotification(
        Hotspot $hotspot,
        bool $notificationEnabledForProvince,
        array &$retriedNotifications,
        TelegramService $telegram,
        AdministrativeAreaService $landAreas,
        GeocodeService $geocode
    ): void {
        if (
            ! $notificationEnabledForProvince
            || isset($retriedNotifications[$hotspot->id])
            || ! Schema::hasTable('telegram_notifications')
            || ! TelegramNotification::query()
                ->where('hotspot_id', $hotspot->id)
                ->where('status', 'failed')
                ->exists()
        ) {
            return;
        }

        $retriedNotifications[$hotspot->id] = true;
        $this->completeHotspotRegion($hotspot, $landAreas, $geocode);

        try {
            $telegram->notifyNewHotspot($hotspot->refresh());
        } catch (\Throwable $exception) {
            Log::error('Gagal mengulang notifikasi Telegram hotspot.', [
                'hotspot_id' => $hotspot->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function completeHotspotRegion(
        Hotspot $hotspot,
        AdministrativeAreaService $landAreas,
        GeocodeService $geocode
    ): void {
        $region = [
            'kabupaten' => $hotspot->kabupaten,
            'kecamatan' => $hotspot->kecamatan,
            'desa' => $hotspot->desa,
        ];
        if (empty($region['kabupaten']) || empty($region['kecamatan']) || empty($region['desa'])) {
            $region = $landAreas->mergeRegion(
                $region,
                $landAreas->resolveRegion((float) $hotspot->latitude, (float) $hotspot->longitude)
            );
        }
        if (empty($region['kabupaten']) || empty($region['kecamatan']) || empty($region['desa'])) {
            $region = $landAreas->mergeRegion(
                $region,
                $geocode->getRegion((float) $hotspot->latitude, (float) $hotspot->longitude)
            );
        }

        $updates = [];
        foreach (['kabupaten', 'kecamatan', 'desa'] as $field) {
            if (empty($hotspot->{$field}) && ! empty($region[$field])) {
                $updates[$field] = $region[$field];
            }
        }
        if ($updates !== []) {
            $hotspot->fill($updates)->save();
        }
    }

    private function dispatchRegionResolution(Hotspot $hotspot): void
    {
        try {
            ResolveHotspotRegion::dispatch($hotspot->id)
                ->onConnection('database')
                ->onQueue('regions');
        } catch (\Throwable $e) {
            Log::warning('Gagal mengantrekan pengayaan wilayah hotspot.', [
                'hotspot_id' => $hotspot->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function replaceRealtimeSnapshot(string $provider, iterable $hotspots): void
    {
        $hotspotIds = collect($hotspots)
            ->map(static fn ($hotspot) => $hotspot instanceof Hotspot ? $hotspot->id : $hotspot)
            ->filter(static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        DB::transaction(static function () use ($provider, $hotspotIds): void {
            DB::table('hotspot_realtime_snapshots')->where('provider', $provider)->delete();

            if ($hotspotIds->isNotEmpty()) {
                DB::table('hotspot_realtime_snapshots')->insert(
                    $hotspotIds->map(static fn (int $id): array => [
                        'provider' => $provider,
                        'hotspot_id' => $id,
                    ])->all()
                );
            }
        });
    }

    /**
     * Confidence dari VIIRS bisa berupa huruf (l/n/h) atau angka.
     */
    protected function parseConfidence($value): ?float
    {
        if ($value === null) return null;
        if (is_numeric($value)) return (float) $value;

        return match (strtolower(trim($value))) {
            'l', 'low'    => 30,
            'n', 'nominal'=> 60,
            'h', 'high'   => 90,
            default       => null,
        };
    }

    /**
     * Legacy coordinate check retained for integrations that still use the old region.
     */
    public static function isWithinMonitoredRegion(float $lat, float $lng, ?string $kabupaten = null): bool
    {
        $bounds = self::MONITORED_REGION_BOUNDS;

        $insideBounds = $lat >= $bounds['min_lat']
            && $lat <= $bounds['max_lat']
            && $lng >= $bounds['min_lng']
            && $lng <= $bounds['max_lng'];

        if (!$insideBounds) {
            return false;
        }

        return true;
    }

    /**
     * Getter bounding box, berguna kalau command fetch butuh
     * area monitoring yang sama untuk query ke NASA FIRMS.
     */
    public static function getMonitoredRegionBounds(): array
    {
        return self::MONITORED_REGION_BOUNDS;
    }

    public static function provinceForKabupaten(?string $kabupaten): ?string
    {
        $name = mb_strtolower(trim((string) $kabupaten));
        $name = preg_replace('/^(kabupaten|kota)\s+/u', '', $name) ?? $name;

        foreach (self::PROVINCE_KABUPATEN_NAMES as $province => $kabupatens) {
            if (in_array($name, $kabupatens, true)) {
                return $province;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function provinceKabupatenNames(string $province): array
    {
        $names = self::PROVINCE_KABUPATEN_NAMES[$province] ?? [];
        $aliases = [];

        foreach ($names as $name) {
            $aliases[] = $name;
            $aliases[] = 'kabupaten '.$name;
            $aliases[] = 'kota '.$name;
        }

        return array_values(array_unique($aliases));
    }

    /**
     * @return list<string>
     */
    public static function kabupatenNameVariants(string $kabupaten): array
    {
        $name = mb_strtolower(trim($kabupaten));
        $baseName = preg_replace('/^(kabupaten|kota)\s+/u', '', $name) ?? $name;

        return array_values(array_unique([
            $name,
            $baseName,
            'kabupaten '.$baseName,
            'kota '.$baseName,
        ]));
    }
}