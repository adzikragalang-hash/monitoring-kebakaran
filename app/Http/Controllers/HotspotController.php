<?php

namespace App\Http\Controllers;

use App\Models\AdministrativeArea;
use App\Models\FirmsFetchLog;
use App\Models\Hotspot;
use App\Models\PerhutaniArea;
use App\Services\HotspotService;
use App\Services\AdministrativeAreaService;
use App\Services\MonitoringRegionService;
use App\Services\PerhutaniBoundaryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HotspotController extends Controller
{
    public function index(MonitoringRegionService $regions)
    {
        $kabupatens = collect();
        $kabupatenProvinceMap = [];
        $kphs = collect();
        $kphParcelCounts = collect();
        $kphBounds = [];
        $kphProvinceMap = [];
        $perhutaniCacheVersion = 'empty';
        $satelits = [];
        $provinceOptions = $regions->provinceOptions();

        foreach (HotspotService::PROVINCE_KABUPATEN_OPTIONS as $province => $options) {
            if (! isset($provinceOptions[$province])) {
                continue;
            }

            foreach ($options as $kabupaten) {
                $kabupatens->push($kabupaten);
                $kabupatenProvinceMap[mb_strtolower($kabupaten)] = $province;
            }
        }

        if (Schema::hasTable('perhutani_areas')) {
            $kphStats = PerhutaniArea::query()
                ->whereNotNull('kph')
                ->where('kph', '!=', '')
                ->select('kph')
                ->selectRaw('COUNT(*) as parcel_count')
                ->selectRaw('MIN(min_latitude) as min_latitude')
                ->selectRaw('MIN(min_longitude) as min_longitude')
                ->selectRaw('MAX(max_latitude) as max_latitude')
                ->selectRaw('MAX(max_longitude) as max_longitude')
                ->selectRaw('MAX(updated_at) as updated_at')
                ->selectRaw('MAX(id) as max_id')
                ->groupBy('kph')
                ->orderBy('kph')
                ->get();

            $kphs = $kphStats->pluck('kph');
            $kphParcelCounts = $kphStats->pluck('parcel_count', 'kph');
            $perhutaniCacheVersion = $kphStats->sum('parcel_count').'-'
                .($kphStats->max('updated_at') ?? 'empty').'-'
                .($kphStats->max('max_id') ?? 'empty');
            $kphBounds = $kphStats->mapWithKeys(fn ($stats): array => [
                $stats->kph => [
                    (float) $stats->min_latitude,
                    (float) $stats->min_longitude,
                    (float) $stats->max_latitude,
                    (float) $stats->max_longitude,
                ],
            ])->all();
            foreach ($kphStats as $stats) {
                if ($stats->min_latitude === null || $stats->max_latitude === null
                    || $stats->min_longitude === null || $stats->max_longitude === null) {
                    $kphProvinceMap[$stats->kph] = [];
                    continue;
                }

                $province = $regions->provinceAt(
                    ((float) $stats->min_latitude + (float) $stats->max_latitude) / 2,
                    ((float) $stats->min_longitude + (float) $stats->max_longitude) / 2
                );
                $provinceKey = $province === null ? null : $regions->provinceKey($province);
                $kphProvinceMap[$stats->kph] = $provinceKey === null ? [] : [$provinceKey];
            }
        }

        if (Schema::hasTable('hotspots')) {
            $hotspotOptions = $regions->scopeActive(
                Hotspot::query()->whereNotNull('kabupaten')->where('kabupaten', '!=', '')
            );

            if (Schema::hasColumn('hotspots', 'provinsi')) {
                foreach ($hotspotOptions->select(['kabupaten', 'provinsi'])->distinct()->get() as $option) {
                    $province = $option->provinsi
                        ? $regions->provinceKey($option->provinsi)
                        : HotspotService::provinceForKabupaten($option->kabupaten);
                    if ($province === null || ! isset($provinceOptions[$province])) {
                        continue;
                    }

                    $kabupatens->push($option->kabupaten);
                    $kabupatenProvinceMap[mb_strtolower($option->kabupaten)] = $province;
                }
            } else {
                foreach ($hotspotOptions->distinct()->orderBy('kabupaten')->pluck('kabupaten') as $kabupaten) {
                    $province = HotspotService::provinceForKabupaten($kabupaten);
                    if ($province !== null && isset($provinceOptions[$province])) {
                        $kabupatens->push($kabupaten);
                        $kabupatenProvinceMap[mb_strtolower($kabupaten)] = $province;
                    }
                }
            }
        }

        $kabupatens = $kabupatens->unique()->sort()->values();
        foreach ($kabupatens as $kabupaten) {
            $normalized = preg_replace('/^(kabupaten|kota)\s+/u', '', mb_strtolower($kabupaten)) ?? mb_strtolower($kabupaten);
            if (isset($kabupatenProvinceMap[mb_strtolower($kabupaten)])) {
                $kabupatenProvinceMap[$normalized] = $kabupatenProvinceMap[mb_strtolower($kabupaten)];
            }
        }

        if (Schema::hasTable('hotspots')) {
            $satelits = Hotspot::whereNotNull('satellite')
                ->distinct()
                ->orderBy('satellite')
                ->pluck('satellite')
                ->flatMap(fn (?string $satellite) => Hotspot::satelliteNames($satellite))
                ->unique()
                ->sort()
                ->values();
        }
        $satelits = collect($satelits)->push('Himawari-9')->unique()->sort()->values();
        $provinceSlugByName = collect($regions->provinceOptions(false))
            ->mapWithKeys(fn (string $name, string $key): array => [mb_strtolower($name) => $key])
            ->all();
        $provinceBounds = $regions->mapBoundsByProvince();
        $activeBounds = $regions->activeBounds();
        $monitoredRegionBounds = $activeBounds === null
            ? [-11.2, 94.5, 6.3, 141.1]
            : [$activeBounds[1], $activeBounds[0], $activeBounds[3], $activeBounds[2]];

        return view('peta', compact(
            'kabupatens',
            'kabupatenProvinceMap',
            'provinceOptions',
            'provinceSlugByName',
            'provinceBounds',
            'monitoredRegionBounds',
            'kphs',
            'kphBounds',
            'kphProvinceMap',
            'perhutaniCacheVersion',
            'kphParcelCounts',
            'satelits'
        ));
    }

    /**
     * API: Data hotspot dengan filter.
     */
    public function data(
        Request $request,
        AdministrativeAreaService $landAreas,
        MonitoringRegionService $regions
    )
    {
        if (!Schema::hasTable('hotspots')) {
            return response()->json([
                'total' => 0,
                'data' => [],
                'snapshot' => [
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                    'label' => 'Tidak ada data',
                    'start' => null,
                    'end' => null,
                ],
            ]);
        }

        $provinceKeys = array_keys($regions->provinceOptions(false));
        $provinceRule = \is_array($request->input('provinsi'))
            ? ['sometimes', 'array', 'max:50']
            : ['nullable', 'string', 'in:'.implode(',', $provinceKeys)];
        $filters = $request->validate([
            'hotspot' => ['sometimes', 'integer', 'min:1'],
            'provinsi' => $provinceRule,
            'provinsi.*' => ['required', 'string', 'in:'.implode(',', $provinceKeys)],
        ]);
        $focusedHotspotId = $filters['hotspot'] ?? null;
        $selectedProvinceKeys = $filters['provinsi'] ?? [];
        if (\is_string($selectedProvinceKeys)) {
            $selectedProvinceKeys = $selectedProvinceKeys !== '' ? [$selectedProvinceKeys] : [];
        }
        $selectedProvinceKeys = array_values(array_unique($selectedProvinceKeys));
        $hasProvinceFilter = $focusedHotspotId === null && $selectedProvinceKeys !== [];
        $query = $regions->scopeActive(Hotspot::query());
        $selectedProvinceNames = [];

        if ($focusedHotspotId !== null) {
            $query->whereKey($focusedHotspotId);
        } elseif ($hasProvinceFilter) {
            $enabledProvinceKeys = array_keys($regions->provinceOptions());
            $selectedProvinceKeys = array_values(array_intersect($selectedProvinceKeys, $enabledProvinceKeys));
            $provinceSettings = $regions->settings();
            $selectedProvinceNames = array_values(array_filter(array_map(
                fn (string $key): ?string => $regions->provinceName($key),
                $selectedProvinceKeys
            )));
            $query = Hotspot::query();

            if ($selectedProvinceKeys === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($boundsQuery) use ($provinceSettings, $selectedProvinceKeys): void {
                    foreach ($selectedProvinceKeys as $provinceKey) {
                        [$minLongitude, $minLatitude, $maxLongitude, $maxLatitude] =
                            $provinceSettings[$provinceKey]['bounds'];
                        $boundsQuery->orWhere(function ($provinceBounds) use (
                            $minLongitude,
                            $minLatitude,
                            $maxLongitude,
                            $maxLatitude
                        ): void {
                            $provinceBounds
                                ->whereBetween('longitude', [$minLongitude, $maxLongitude])
                                ->whereBetween('latitude', [$minLatitude, $maxLatitude]);
                        });
                    }
                });
            }
        }

        $rangeLabel = 'Semua data';
        $rangeStart = null;
        $rangeEnd = now();

        // Filter periode preset (snapshot realtime atau 12/24/48 jam)
        if ($focusedHotspotId === null && $request->filled('periode') && $request->periode !== 'custom') {
            $end = now();
            $rangeEnd = $end;

            if ($request->periode === 'realtime') {
                $rangeLabel = 'Pengambilan terbaru';
                if (Schema::hasTable('hotspot_realtime_snapshots')) {
                    $query->inRealtimeSnapshot();
                    $query->where('fetched_at', '>=', $end->copy()->subHours(12));

                    $snapshotAt = (clone $query)->max('fetched_at');
                    if ($snapshotAt !== null) {
                        $rangeStart = Carbon::parse($snapshotAt);
                        $rangeEnd = $rangeStart;
                    }
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                if ((int) $request->periode === 12) {
                    $start = $end->copy()->subHours(12);
                    $rangeLabel = '12 jam terakhir';
                } elseif ((int) $request->periode === 48) {
                    $start = $end->copy()->subDays(2);
                    $rangeLabel = '48 jam terakhir';
                } else {
                    $start = $end->copy()->subDay();
                    $rangeLabel = '24 jam terakhir';
                }

                $rangeStart = $start;

                if (! $request->filled('tanggal_dari') && ! $request->filled('tanggal_sampai')) {
                    $query->whereBetween('detected_at', [$start, $end]);
                }
            }
        }

        // Filter tanggal manual
        if ($focusedHotspotId === null && $request->filled('tanggal_dari')) {
            $rangeStart = $request->input('tanggal_dari');
            $rangeLabel = 'Data custom';
            $query->whereDate('detected_at', '>=', $request->tanggal_dari);
        }
        if ($focusedHotspotId === null && $request->filled('tanggal_sampai')) {
            $rangeEnd = $request->input('tanggal_sampai');
            $rangeLabel = 'Data custom';
            $query->whereDate('detected_at', '<=', $request->tanggal_sampai);
        }

        // Filter kabupaten
        if ($focusedHotspotId === null && $request->filled('kabupaten')) {
            $query->where('kabupaten', $request->kabupaten);
        }

        // Filter kawasan Perhutani
        if ($focusedHotspotId === null && $request->filled('perhutani') && $request->perhutani == '1') {
            $query->where('is_perhutani', true);
        }

        // Filter status (array)
        if ($focusedHotspotId === null && $request->filled('status') && is_array($request->status)) {
            $query->whereIn('status', $request->status);
        }

        // Filter satelit (array)
        if ($focusedHotspotId === null && $request->filled('satelit') && is_array($request->satelit)) {
            $query->where(function ($satelliteQuery) use ($request) {
                foreach ($request->satelit as $satellite) {
                    $satelliteQuery
                        ->orWhere('satellite', $satellite)
                        ->orWhere('satellite', 'like', $satellite.'|%')
                        ->orWhere('satellite', 'like', '%|'.$satellite.'|%')
                        ->orWhere('satellite', 'like', '%|'.$satellite);
                }
            });
        }

        $appTimezone = config('app.timezone', 'Asia/Jakarta');

        $fetchUpdatedAtValue = FirmsFetchLog::query()
            ->where('status', 'success')
            ->max('fetched_at');

        $fetchUpdatedAt = $fetchUpdatedAtValue
            ? Carbon::parse($fetchUpdatedAtValue)->setTimezone($appTimezone)->toIso8601String()
            : now()->setTimezone($appTimezone)->toIso8601String();

        $limit = (int) $request->input('limit', 500);
        $limit = max(50, min($limit, 1000));

        $columns = [
            'id', 'latitude', 'longitude', 'detected_at',
            'satellite', 'instrument', 'confidence', 'frp', 'fire_level', 'reliability', 'status',
            'kabupaten', 'kecamatan', 'desa',
            'is_perhutani', 'kph', 'bkph', 'rph', 'petak',
            'area_category', 'area_name', 'area_source', 'area_classification_status', 'area_checked_at'
        ];
        if (Schema::hasColumn('hotspots', 'provinsi')) {
            $columns[] = 'provinsi';
        }

        if ($hasProvinceFilter) {
            $provinceHotspots = $query->select($columns)->orderByDesc('detected_at')->get()
                ->filter(function (Hotspot $hotspot) use ($regions, $selectedProvinceNames): bool {
                    $province = $regions->provinceAt(
                        (float) $hotspot->latitude,
                        (float) $hotspot->longitude
                    );
                    if (! \in_array($province, $selectedProvinceNames, true)) {
                        return false;
                    }

                    $hotspot->setAttribute('provinsi', $province);

                    return true;
                })
                ->filter(fn (Hotspot $hotspot): bool => $landAreas->isOnLand(
                    (float) $hotspot->latitude,
                    (float) $hotspot->longitude
                ))
                ->values();

            $total = $provinceHotspots->count();
            $latestProvinceHotspot = $provinceHotspots->first();
            $snapshotUpdatedAtValue = $latestProvinceHotspot?->detected_at
                ?? $latestProvinceHotspot?->created_at;
            $hotspots = $provinceHotspots->take($limit)->values();
        } else {
            $total = (clone $query)->count();
            $snapshotUpdatedAtValue = (clone $query)->max('detected_at');
            if ($snapshotUpdatedAtValue === null) {
                $snapshotUpdatedAtValue = (clone $query)->max('created_at');
            }

            $hotspots = $query->select($columns)->orderByDesc('detected_at')->limit($limit)->get()
                ->filter(fn (Hotspot $hotspot): bool => $landAreas->isOnLand(
                    (float) $hotspot->latitude,
                    (float) $hotspot->longitude
                ))
                ->values();
        }

        $snapshotUpdatedAt = $snapshotUpdatedAtValue
            ? Carbon::parse($snapshotUpdatedAtValue)->setTimezone($appTimezone)->toIso8601String()
            : now()->setTimezone($appTimezone)->toIso8601String();

        return response()->json([
            'total' => $total,
            'data'  => $hotspots,
            'snapshot' => [
                'fetch_updated_at' => $fetchUpdatedAt,
                'updated_at' => $snapshotUpdatedAt,
                'label' => $rangeLabel,
                'start' => $rangeStart ? (is_string($rangeStart) ? $rangeStart : $rangeStart->format('Y-m-d H:i:s')) : null,
                'end' => $rangeEnd ? (is_string($rangeEnd) ? $rangeEnd : $rangeEnd->format('Y-m-d H:i:s')) : null,
            ],
        ]);
    }

    public function snapshot(MonitoringRegionService $regions)
    {
        if (! Schema::hasTable('hotspots')) {
            return response()->json([
                'fetch_updated_at' => null,
                'updated_at' => null,
            ]);
        }

        $hotspots = $regions->scopeActive(Hotspot::query());

        $fetchUpdatedAt = Schema::hasTable('firms_fetch_logs')
            ? FirmsFetchLog::query()->where('status', 'success')->max('fetched_at')
            : null;

        return response()->json([
            'fetch_updated_at' => $fetchUpdatedAt
                ? Carbon::parse($fetchUpdatedAt)->setTimezone(config('app.timezone', 'Asia/Jakarta'))->toIso8601String()
                : null,
            'updated_at' => ($latestDetection = $hotspots->max('detected_at'))
                ? Carbon::parse($latestDetection)->setTimezone(config('app.timezone', 'Asia/Jakarta'))->toIso8601String()
                : null,
        ]);
    }

    public function wilayah()
    {
        $path = storage_path('geojson/desa.geojson');

        if (!file_exists($path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'File GeoJSON wilayah tidak ditemukan.',
            ], 404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function perhutani(Request $request, PerhutaniBoundaryService $boundaryService)
    {
        if (!Schema::hasTable('perhutani_areas')) {
            return response()->json([
                'type' => 'FeatureCollection',
                'features' => [],
            ]);
        }

        $validated = $request->validate([
            'kph' => ['nullable', 'string', 'max:120'],
            'kphs' => ['sometimes', 'array', 'max:1000'],
            'kphs.*' => ['required', 'string', 'max:120'],
            'bkph' => ['nullable', 'string', 'max:120'],
            'petak' => ['nullable', 'string', 'max:120'],
            'search' => ['nullable', 'string', 'min:1', 'max:120'],
            'zoom' => ['nullable', 'integer', 'between:1,20'],
            'viewport' => ['nullable', 'boolean'],
            'west' => ['required_if:viewport,1', 'nullable', 'numeric', 'between:-180,180'],
            'south' => ['required_if:viewport,1', 'nullable', 'numeric', 'between:-90,90'],
            'east' => ['required_if:viewport,1', 'nullable', 'numeric', 'between:-180,180'],
            'north' => ['required_if:viewport,1', 'nullable', 'numeric', 'between:-90,90'],
            'identify' => ['nullable', 'boolean'],
            'overview' => ['nullable', 'boolean'],
            'lat' => ['required_if:identify,1', 'numeric', 'between:-90,90'],
            'lng' => ['required_if:identify,1', 'numeric', 'between:-180,180'],
        ]);
        $viewportAttributeKeys = array_flip([
            '_KML_LINE_COLOR',
            '_KML_LINE_OPACITY',
            '_KML_LINE_WIDTH',
        ]);
        $viewportOnly = $request->boolean('viewport')
            && trim((string) ($validated['search'] ?? '')) === '';
        $attributeKeys = array_flip([
            'DESA',
            'KABUPATEN',
            'JENIS_TANA',
            'FUNGSI_HUT',
            'FUNGSI_HUTAN',
            'LUAS_BAKU_',
            'LUAS_BAKU',
            'DAS',
            'SUB_DAS',
            '_KML_LINE_COLOR',
            '_KML_LINE_OPACITY',
            '_KML_LINE_WIDTH',
        ]);
        if ($request->boolean('identify')) {
            $area = $boundaryService->resolveArea((float) $validated['lat'], (float) $validated['lng']);

            return response()->json([
                'feature' => $area['is_perhutani']
                    ? [
                        'type' => 'Feature',
                        'properties' => [
                            'kph' => $area['kph'],
                            'bkph' => $area['bkph'],
                            'rph' => $area['rph'],
                            'petak' => $area['petak'],
                            ...array_intersect_key($area['attributes'] ?? [], $attributeKeys),
                        ],
                    ]
                    : null,
            ]);
        }

        $zoom = (int) ($validated['zoom'] ?? 8);
        $simplificationTolerance = match (true) {
            $zoom <= 9 => 0.003,
            $zoom <= 10 => 0.0006,
            $zoom <= 11 => 0.0002,
            default => 0.0001,
        };

        $query = PerhutaniArea::query()
            ->select($viewportOnly
                ? ['id', 'kph', 'petak', 'geometry', 'attributes']
                : ['id', 'kph', 'bkph', 'rph', 'petak', 'geometry', 'attributes'])
            ->when(
                !empty($validated['kph']),
                fn ($query) => $query->where('kph', $validated['kph'])
            )
            ->when(
                !empty($validated['kphs']),
                fn ($query) => $query->whereIn('kph', $validated['kphs'])
            )
            ->when(
                !empty($validated['bkph']),
                fn ($query) => $query->where('bkph', $validated['bkph'])
            )
            ->when(
                !empty($validated['petak']),
                fn ($query) => $query->where('petak', $validated['petak'])
            )
            ->when(
                isset($validated['west'], $validated['south'], $validated['east'], $validated['north']),
                function ($query) use ($validated): void {
                    $query->where('min_longitude', '<=', $validated['east'])
                        ->where('max_longitude', '>=', $validated['west'])
                        ->where('min_latitude', '<=', $validated['north'])
                        ->where('max_latitude', '>=', $validated['south']);
                }
            )
            ->orderBy('id');

        if ($request->boolean('overview')) {
            $overviewQuery = clone $query;
            $overviewQuery->whereNotNull('kph')->where('kph', '!=', '');
            $overviewLines = (function () use ($overviewQuery, $simplificationTolerance): \Generator {
                foreach ($overviewQuery->select(['id', 'kph', 'geometry', 'attributes'])->lazyById(1000) as $area) {
                    $geometry = json_decode((string) $area->geometry, true);
                    if (!is_array($geometry)) {
                        continue;
                    }

                    $geometry = $this->simplifyPerhutaniGeometry($geometry, $simplificationTolerance);
                    $polygons = match ($geometry['type'] ?? null) {
                        'Polygon' => [$geometry['coordinates'] ?? []],
                        'MultiPolygon' => $geometry['coordinates'] ?? [],
                        default => [],
                    };
                    $attributes = is_array($area->attributes) ? $area->attributes : [];
                    $color = $attributes['_KML_LINE_COLOR'] ?? '';
                    $color = is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color)
                        ? $color
                        : '#0f766e';
                    $weight = is_numeric($attributes['_KML_LINE_WIDTH'] ?? null)
                        ? (float) $attributes['_KML_LINE_WIDTH']
                        : 1.0;
                    $opacity = is_numeric($attributes['_KML_LINE_OPACITY'] ?? null)
                        ? (float) $attributes['_KML_LINE_OPACITY']
                        : 0.8;

                    foreach ($polygons as $rings) {
                        foreach ($rings as $ring) {
                            if (!is_array($ring) || count($ring) < 2) {
                                continue;
                            }

                            yield [
                                'kph' => $area->kph,
                                'color' => $color,
                                'weight' => $weight > 0 ? $weight : 1.0,
                                'opacity' => max(0, min(1, $opacity)),
                                'coordinates' => $ring,
                            ];
                        }
                    }
                }
            })();

            return response()->stream(function () use ($overviewLines): void {
                $sent = 0;
                foreach ($overviewLines as $line) {
                    echo json_encode(
                        $line,
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    )."\n";

                    if (++$sent % 200 === 0) {
                        if (ob_get_level() > 0) {
                            ob_flush();
                        }
                        flush();
                    }
                }

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }, 200, [
                'Content-Type' => 'application/x-ndjson; charset=UTF-8',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        $searchValue = trim((string) ($validated['search'] ?? ''));
        $searchTerm = $searchValue;
        $searchField = null;
        if (preg_match('/^(kph|bkph|rph|petak)\s*[:#-]?\s*(.+)$/iu', $searchValue, $matches)) {
            $searchField = strtolower($matches[1]);
            $searchTerm = trim($matches[2]);
        }

        if ($searchTerm !== '') {
            $pattern = '%'.$searchTerm.'%';
            $query->where(function ($areaQuery) use ($searchField, $pattern): void {
                if ($searchField !== null) {
                    $areaQuery->where($searchField, 'like', $pattern);
                    return;
                }

                foreach (['kph', 'bkph', 'rph', 'petak'] as $field) {
                    $areaQuery->orWhere($field, 'like', $pattern);
                }

                $areaQuery->orWhere('attributes', 'like', $pattern);
            });
        }

        $searchTotal = $searchTerm !== '' ? (clone $query)->count() : null;
        if ($searchTotal !== null) {
            $query->limit(30);
        }

        $features = (function () use (
            $query,
            $attributeKeys,
            $viewportAttributeKeys,
            $viewportOnly,
            $simplificationTolerance,
            $searchTotal
        ): \Generator {
            $areas = $searchTotal !== null ? $query->get() : $query->lazyById(2000);
            foreach ($areas as $area) {
                $geometry = json_decode((string) $area->geometry, true);
                if (!is_array($geometry)) {
                    continue;
                }

                $attributes = $area->attributes ?? [];
                $properties = $viewportOnly
                    ? [
                        'id' => $area->id,
                        'kph' => $area->kph,
                        'petak' => $area->petak,
                        ...array_intersect_key($attributes, $viewportAttributeKeys),
                    ]
                    : [
                        'id' => $area->id,
                        'kph' => $area->kph,
                        'bkph' => $area->bkph,
                        'rph' => $area->rph,
                        'petak' => $area->petak,
                        ...array_intersect_key($attributes, $attributeKeys),
                    ];
                yield [
                    'type' => 'Feature',
                    'properties' => $properties,
                    'geometry' => $this->simplifyPerhutaniGeometry($geometry, $simplificationTolerance),
                ];
            }
        })->call($this);

        if ($request->boolean('stream')) {
            return response()->stream(function () use ($features): void {
                $sent = 0;
                foreach ($features as $feature) {
                    echo json_encode(
                        $feature,
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    )."\n";

                    if (++$sent % 100 === 0) {
                        if (ob_get_level() > 0) {
                            ob_flush();
                        }
                        flush();
                    }
                }

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }, 200, [
                'Content-Type' => 'application/x-ndjson; charset=UTF-8',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        $response = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
        if ($searchTotal !== null) {
            $response['total'] = $searchTotal;
            $response['limited'] = $searchTotal > 30;
        }

        return response()->streamJson($response);
    }

    public function perhutaniOptions(Request $request)
    {
        $validated = $request->validate([
            'kph' => ['required', 'string', 'max:120'],
            'level' => ['required', 'in:bkph,petak'],
            'bkph' => ['required_if:level,petak', 'nullable', 'string', 'max:120'],
        ]);

        if (!Schema::hasTable('perhutani_areas')) {
            return response()->json(['options' => []]);
        }

        $query = PerhutaniArea::query()
            ->where('kph', $validated['kph'])
            ->whereNotNull($validated['level'])
            ->where($validated['level'], '!=', '');

        if ($validated['level'] === 'petak') {
            $query->where('bkph', $validated['bkph']);
        }

        return response()->json([
            'options' => $query
                ->distinct()
                ->orderBy($validated['level'])
                ->pluck($validated['level'])
                ->values(),
        ]);
    }

    private function simplifyPerhutaniGeometry(array $geometry, float $tolerance): array
    {
        $type = $geometry['type'] ?? null;
        if ($type === 'Polygon') {
            $geometry['coordinates'] = array_map(
                fn (array $ring): array => $this->simplifyPerhutaniRing($ring, $tolerance),
                $geometry['coordinates'] ?? []
            );
        } elseif ($type === 'MultiPolygon') {
            $geometry['coordinates'] = array_map(
                fn (array $polygon): array => array_map(
                    fn (array $ring): array => $this->simplifyPerhutaniRing($ring, $tolerance),
                    $polygon
                ),
                $geometry['coordinates'] ?? []
            );
        }

        return $geometry;
    }

    private function simplifyPerhutaniRing(array $ring, float $tolerance): array
    {
        if (count($ring) < 5 || $ring[0] !== $ring[array_key_last($ring)]) {
            return $ring;
        }

        $toleranceSquared = $tolerance ** 2;
        $simplified = [$ring[0]];
        for ($index = 1, $lastIndex = count($ring) - 1; $index < $lastIndex; $index++) {
            $lastKept = $simplified[array_key_last($simplified)];
            $distance = ($ring[$index][0] - $lastKept[0]) ** 2
                + ($ring[$index][1] - $lastKept[1]) ** 2;
            if ($distance > $toleranceSquared) {
                $simplified[] = $ring[$index];
            }
        }
        $simplified[] = $ring[array_key_last($ring)];

        return count($simplified) >= 4 ? $simplified : $ring;
    }
    /**
     * Halaman detail hotspot.
     */
    public function show(
        Hotspot $hotspot,
        AdministrativeAreaService $landAreas,
        MonitoringRegionService $regions
    )
    {
        $province = $hotspot->provinsi
            ?: $landAreas->resolveProvince((float) $hotspot->latitude, (float) $hotspot->longitude);
        abort_unless($regions->isMonitoringEnabled($province), 404);
        abort_unless($landAreas->isOnLand(
            (float) $hotspot->latitude,
            (float) $hotspot->longitude
        ), 404);

        $radiusKm = 20;
        $latDelta = $radiusKm / 111;
        $lngDelta = $radiusKm / (111 * cos(deg2rad($hotspot->latitude)));

        $hotspotSekitar = $regions->scopeActive(Hotspot::where('id', '!=', $hotspot->id))
            ->whereBetween('latitude', [
                $hotspot->latitude - $latDelta,
                $hotspot->latitude + $latDelta,
            ])
            ->whereBetween('longitude', [
                $hotspot->longitude - $lngDelta,
                $hotspot->longitude + $lngDelta,
            ])
            ->orderByDesc('detected_at')
            ->limit(5)
            ->get()
            ->filter(fn (Hotspot $nearby): bool => $landAreas->isOnLand(
                (float) $nearby->latitude,
                (float) $nearby->longitude
            ))
            ->values();

        return view('hotspot-detail', compact('hotspot', 'hotspotSekitar'));
    }
}