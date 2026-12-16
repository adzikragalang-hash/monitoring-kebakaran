<?php

namespace App\Http\Controllers;

use App\Models\FirmsFetchLog;
use App\Models\Hotspot;
use App\Models\PerhutaniArea;
use App\Services\AdministrativeAreaService;
use App\Services\HotspotService;
use App\Services\MonitoringRegionService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DashboardController extends Controller
{
    private function monitoredRegionQuery(MonitoringRegionService $regions)
    {
        return $regions->scopeActive(Hotspot::query());
    }

    public function index(
        Request $request,
        AdministrativeAreaService $landAreas,
        MonitoringRegionService $regions
    )
    {
        if (! Schema::hasTable('hotspots')) {
            return view('dashboard', [
                'totalHotspot' => 0,
                'hariIni' => 0,
                'mingguIni' => 0,
                'bulanIni' => 0,
                'jumlahTerdeteksi' => 0,
                'jumlahIndikasi' => 0,
                'jumlahPotensiTinggi' => 0,
                'topKabupaten' => collect(),
                'chartTanggal' => [],
                'chartTotal' => [],
                'updateTerakhir' => null,
                'updateTerakhirFormatted' => 'Belum ada data',
                'hotspotTerbaru' => collect(),
                'selectedPeriode' => '24',
                'selectedProvince' => '',
                'provinceOptions' => $regions->provinceOptions(),
                'selectedKabupaten' => '',
                'kabupatenOptions' => collect(),
                'selectedKawasan' => '',
                'selectedKph' => '',
                'kphOptions' => collect(),
                'selectedFrom' => null,
                'selectedUntil' => null,
                'periodeLabel' => '24 Jam Terakhir',
            ]);
        }

        $period = $this->resolvePeriod($request);
        $selectedPeriode = $period['selectedPeriode'];
        $selectedFrom = $period['selectedFrom'];
        $selectedUntil = $period['selectedUntil'];
        $periodeStart = $period['start'];
        $periodeEnd = $period['end'];
        $periodeLabel = $period['label'];
        $provinceOptions = $regions->provinceOptions();
        $kabupatenFilter = $request->validate([
            'provinsi' => ['nullable', 'in:'.implode(',', array_keys($provinceOptions))],
            'kabupaten' => ['nullable', 'string', 'max:120'],
            'kawasan' => ['nullable', 'in:perhutani,non_perhutani'],
            'kph' => ['nullable', 'string', 'max:120'],
        ]);
        $selectedProvince = trim($kabupatenFilter['provinsi'] ?? '');
        $selectedKabupaten = trim($kabupatenFilter['kabupaten'] ?? '');
        $selectedKawasan = trim($kabupatenFilter['kawasan'] ?? '');
        $selectedKph = trim($kabupatenFilter['kph'] ?? '');

        $periodeMulai = now()->subHours(12);
        $periode24Jam = now()->subHours(24);
        $baseQuery = $this->monitoredRegionQuery($regions);
        $provinceKeys = $selectedProvince !== '' ? [$selectedProvince] : array_keys($provinceOptions);
        $kabupatenOptions = collect(HotspotService::PROVINCE_KABUPATEN_OPTIONS)
            ->only($provinceKeys)
            ->flatten();
        $kabupatenQuery = (clone $baseQuery)->whereNotNull('kabupaten')->where('kabupaten', '!=', '');
        if ($selectedProvince !== '') {
            $kabupatenQuery = $regions->scopeProvince($kabupatenQuery, $selectedProvince);
        }
        $kabupatenOptions = $kabupatenOptions
            ->merge($kabupatenQuery->distinct()->orderBy('kabupaten')->pluck('kabupaten'))
            ->unique()
            ->sort()
            ->values();
        $kphOptions = Schema::hasTable('perhutani_areas')
            ? PerhutaniArea::query()
                ->whereNotNull('kph')
                ->where('kph', '!=', '')
                ->distinct()
                ->orderBy('kph')
                ->pluck('kph')
            : (clone $baseQuery)
                ->whereNotNull('kph')
                ->where('kph', '!=', '')
                ->distinct()
                ->orderBy('kph')
                ->pluck('kph');
        // ============ STATISTIK UTAMA ==========
        // Total hotspot utama mengikuti 24 jam terakhir.
        $totalHotspot = (clone $baseQuery)
            ->whereBetween('detected_at', [$periode24Jam, now()])
            ->count();

        $hariIni = (clone $baseQuery)
            ->whereBetween('detected_at', [$periodeMulai, now()])
            ->count();
        $mingguIni = (clone $baseQuery)
            ->whereBetween('detected_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ])
            ->count();
        $bulanIni = (clone $baseQuery)
            ->whereMonth('detected_at', now()->month)
            ->whereYear('detected_at', now()->year)
            ->count();

        // ============ STATISTIK PER STATUS ============
        $statusStats = (clone $baseQuery)
            ->whereBetween('detected_at', [$periodeMulai, now()])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $jumlahTerdeteksi = $statusStats['terdeteksi'] ?? 0;
        $jumlahIndikasi = $statusStats['indikasi_kebakaran'] ?? 0;
        $jumlahPotensiTinggi = $statusStats['potensi_tinggi'] ?? 0;

        // ============ TOP 10 KABUPATEN ============
        $topKabupaten = (clone $baseQuery)
            ->select('kabupaten', DB::raw('count(*) as total'))
            ->whereNotNull('kabupaten')
            ->groupBy('kabupaten')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // ============ TREN 7 HARI TERAKHIR ============
        $tren7Hari = (clone $baseQuery)
            ->select(
                DB::raw('DATE(detected_at) as tanggal'),
                DB::raw('count(*) as total')
            )
            ->where('detected_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        // Lengkapi tanggal yang kosong
        $chartTanggal = [];
        $chartTotal = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = now()->subDays($i)->format('Y-m-d');
            $chartTanggal[] = now()->subDays($i)->format('d M');
            $chartTotal[] = $tren7Hari[$tgl]->total ?? 0;
        }

        // ============ WAKTU PENGAMBILAN DATA SATELIT ============
        $updateTerakhirValue = FirmsFetchLog::query()
            ->where('status', 'success')
            ->max('fetched_at');

        if ($updateTerakhirValue === null) {
            $updateTerakhirValue = (clone $baseQuery)->max('fetched_at');
        }

        if ($updateTerakhirValue === null) {
            $updateTerakhirValue = (clone $baseQuery)->max('created_at');
        }

        $updateTerakhir = $updateTerakhirValue ? Carbon::parse($updateTerakhirValue)->setTimezone('Asia/Jakarta') : now()->setTimezone('Asia/Jakarta');
        $updateTerakhirFormatted = $updateTerakhir->format('d M Y, H:i');

        // ============ HOTSPOT TERBARU YANG MASUK KE DATABASE ============
        $hotspotTerbaruValue = (clone $baseQuery)->max('detected_at');
        $hotspotTerbaruSavedAt = $hotspotTerbaruValue ? Carbon::parse($hotspotTerbaruValue)->setTimezone('Asia/Jakarta') : null;

        // ============ HOTSPOT BERDASARKAN PERIODE TERPILIH ============
        $hotspotTerbaru = (clone $baseQuery)
            ->whereBetween('detected_at', [$periodeStart, $periodeEnd])
            ->when(
                $selectedProvince !== '',
                fn ($query) => $regions->scopeProvince($query, $selectedProvince)
            )
            ->when(
                $selectedKabupaten !== '',
                fn ($query) => $query->whereIn(
                    DB::raw('LOWER(kabupaten)'),
                    HotspotService::kabupatenNameVariants($selectedKabupaten)
                )
            )
            ->when($selectedKawasan !== '', fn ($query) => $query->where('is_perhutani', $selectedKawasan === 'perhutani'))
            ->when($selectedKph !== '', fn ($query) => $query->where('kph', $selectedKph))
            ->orderByDesc('detected_at')
            ->get();
        $hotspotTerbaru = $this->filterLandHotspots($hotspotTerbaru, $landAreas);
        $hotspotTerbaru = $this->groupObservationsForDashboard($hotspotTerbaru);

        return view('dashboard', compact(
            'totalHotspot',
            'hariIni',
            'mingguIni',
            'bulanIni',
            'jumlahTerdeteksi',
            'jumlahIndikasi',
            'jumlahPotensiTinggi',
            'topKabupaten',
            'chartTanggal',
            'chartTotal',
            'updateTerakhir',
            'updateTerakhirFormatted',
            'hotspotTerbaruSavedAt',
            'hotspotTerbaru',
            'selectedPeriode',
            'selectedProvince',
            'provinceOptions',
            'selectedKabupaten',
            'kabupatenOptions',
            'selectedKawasan',
            'selectedKph',
            'kphOptions',
            'selectedFrom',
            'selectedUntil',
            'periodeLabel'
        ));
    }

    private function groupObservationsForDashboard($hotspots)
    {
        $byCoordinate = [];
        $byDuplicateMinute = [];
        $displayGroups = [];

        foreach ($hotspots as $hotspot) {
            $isHimawari = in_array('Himawari-9', Hotspot::satelliteNames($hotspot->satellite), true);
            $coordinateKey = number_format((float) $hotspot->latitude, 7, '.', '').':'
                .number_format((float) $hotspot->longitude, 7, '.', '');
            if ($isHimawari) {
                $byCoordinate[$coordinateKey][] = $hotspot;

                continue;
            }

            $satelliteNames = array_map('strtoupper', Hotspot::satelliteNames($hotspot->satellite));
            sort($satelliteNames);
            $duplicateKey = implode(':', [
                $coordinateKey,
                $hotspot->detected_at->format('Y-m-d H:i'),
                implode('|', $satelliteNames),
                strtoupper((string) $hotspot->instrument),
            ]);
            $byDuplicateMinute[$duplicateKey][] = $hotspot;
        }

        foreach ($byDuplicateMinute as $observations) {
            $displayGroups[] = collect($observations)->sortBy('detected_at')->values();
        }

        foreach ($byCoordinate as $observations) {
            $observations = collect($observations)->sortBy('detected_at')->values();
            $window = collect();

            foreach ($observations as $observation) {
                if ($window->isNotEmpty()) {
                    $windowStart = $window->first()->detected_at->getTimestamp();
                    if ($observation->detected_at->getTimestamp() - $windowStart > 3600) {
                        $displayGroups[] = $window;
                        $window = collect();
                    }
                }

                $window->push($observation);
            }

            if ($window->isNotEmpty()) {
                $displayGroups[] = $window;
            }
        }

        return collect($displayGroups)
            ->map(function ($observations) {
                $latest = $observations->last();
                if ($observations->count() > 1) {
                    $latest->setAttribute('observation_count', $observations->count());
                    $latest->setAttribute('observation_history', $observations->values());
                    $sameMinute = $observations->pluck('detected_at')
                        ->map(fn ($detectedAt) => $detectedAt->format('Y-m-d H:i'))
                        ->unique()
                        ->count() === 1;
                    $latest->setAttribute(
                        'observation_period_label',
                        $sameMinute ? 'data pada menit yang sama' : 'deteksi dalam 1 jam'
                    );
                }

                return $latest;
            })
            ->sortByDesc('detected_at')
            ->values();
    }

    public function export(
        Request $request,
        string $format,
        AdministrativeAreaService $landAreas,
        MonitoringRegionService $regions
    )
    {
        abort_unless(Schema::hasTable('hotspots'), 503, 'Data hotspot belum tersedia.');

        $period = $this->resolvePeriod($request);
        $provinceOptions = $regions->provinceOptions();
        $filters = $request->validate([
            'provinsi' => ['nullable', 'in:'.implode(',', array_keys($provinceOptions))],
            'kabupaten' => ['nullable', 'string', 'max:120'],
            'kawasan' => ['nullable', 'in:perhutani,non_perhutani'],
            'kph' => ['nullable', 'string', 'max:120'],
        ]);
        $selectedProvince = trim($filters['provinsi'] ?? '');
        $selectedKabupaten = trim($filters['kabupaten'] ?? '');
        $selectedKawasan = trim($filters['kawasan'] ?? '');
        $selectedKph = trim($filters['kph'] ?? '');
        $hotspots = $this->monitoredRegionQuery($regions)
            ->whereBetween('detected_at', [$period['start'], $period['end']])
            ->when(
                $selectedProvince !== '',
                fn ($query) => $regions->scopeProvince($query, $selectedProvince)
            )
            ->when(
                $selectedKabupaten !== '',
                fn ($query) => $query->whereIn(
                    DB::raw('LOWER(kabupaten)'),
                    HotspotService::kabupatenNameVariants($selectedKabupaten)
                )
            )
            ->when($selectedKawasan !== '', fn ($query) => $query->where('is_perhutani', $selectedKawasan === 'perhutani'))
            ->when($selectedKph !== '', fn ($query) => $query->where('kph', $selectedKph))
            ->orderByDesc('detected_at')
            ->get();
        $hotspots = $this->filterLandHotspots($hotspots, $landAreas);

        $headers = [
            'No',
            'Waktu deteksi',
            'Masuk sistem',
            'Koordinat',
            'Desa',
            'Kecamatan',
            'Kabupaten',
            'Provinsi',
            'Kawasan',
            'KPH',
            'Satelit',
            'Confidence',
            'FRP',
            'Status',
        ];

        $rows = $hotspots->values()->map(function (Hotspot $hotspot, int $index): array {
            $detectedAt = $hotspot->detected_at
                ->copy()
                ->setTimezone('Asia/Jakarta')
                ->format('d M Y H:i');
            $systemEnteredAt = $hotspot->fetched_at ?? $hotspot->created_at;
            $fetchedAt = $systemEnteredAt
                ? $systemEnteredAt->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i:s').' WIB'
                : 'Tidak tercatat';
            $province = $hotspot->provinsi ?: HotspotService::provinceForKabupaten($hotspot->kabupaten);

            return [
                (string) ($index + 1),
                $detectedAt.' WIB',
                $fetchedAt,
                number_format((float) $hotspot->latitude, 4).', '.number_format((float) $hotspot->longitude, 4),
                $hotspot->desa ?? '-',
                $hotspot->kecamatan ?? '-',
                $hotspot->kabupaten ?? '-',
                $province
                    ? (in_array($province, ['jawa_barat', 'banten'], true)
                        ? \Illuminate\Support\Str::headline($province)
                        : $province)
                    : '-',
                $hotspot->areaLabel(),
                $hotspot->is_perhutani ? ($hotspot->kph ?: '-') : '-',
                $hotspot->satelliteLabel(),
                $hotspot->confidence !== null ? $hotspot->confidence.'%' : '-%',
                $hotspot->frp !== null ? $hotspot->frp.' MW' : '-',
                str_replace('_', ' ', $hotspot->status ?? 'terdeteksi'),
            ];
        })->all();

        $filename = 'laporan-hotspot-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $options = new Options;
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', false);
            $pdf = new Dompdf($options);
            $pdf->loadHtml(view('reports.hotspots-pdf', [
                'headers' => $headers,
                'rows' => $rows,
                'periodeLabel' => $period['label'],
                'generatedAt' => now()->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB',
            ])->render(), 'UTF-8');
            $pdf->setPaper('a4', 'landscape');
            $pdf->render();

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            ]);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Hotspot');
        $sheet->fromArray($headers, null, 'A1');

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $sheet->setCellValueExplicit(
                    [$columnIndex + 1, $rowIndex + 2],
                    (string) $value,
                    DataType::TYPE_STRING
                );
            }
        }

        $lastRow = max(1, count($rows) + 1);
        $sheet->getStyle('A1:N1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:N1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1F3B4D');
        $sheet->getStyle("A1:N{$lastRow}")->getAlignment()->setVertical('top');
        $sheet->getStyle("A1:N{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->setAutoFilter("A1:N{$lastRow}");
        $sheet->freezePane('A2');

        foreach (range('A', 'N') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            static function () use ($writer): void {
                $writer->save('php://output');
            },
            $filename.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function filterLandHotspots($hotspots, AdministrativeAreaService $landAreas)
    {
        return $hotspots->filter(fn (Hotspot $hotspot): bool => $landAreas->isOnLand(
            (float) $hotspot->latitude,
            (float) $hotspot->longitude
        ))->values();
    }

    private function resolvePeriod(Request $request): array
    {
        $filters = $request->validate([
            'periode' => ['sometimes', 'in:12,24,48,week,month,custom'],
            'from' => ['exclude_unless:periode,custom', 'nullable', 'date_format:Y-m-d'],
            'until' => ['exclude_unless:periode,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'until.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $selectedPeriode = $filters['periode'] ?? '24';
        $selectedFrom = $filters['from'] ?? null;
        $selectedUntil = $filters['until'] ?? null;
        $now = now();

        if ($selectedPeriode === 'custom') {
            $start = $selectedFrom ? Carbon::parse($selectedFrom)->startOfDay() : $now->copy()->subHours(24);
            $end = $selectedUntil ? Carbon::parse($selectedUntil)->endOfDay() : $now;
            $label = 'Rentang Tanggal';
        } elseif ($selectedPeriode === 'week') {
            $start = $now->copy()->startOfWeek();
            $end = $now;
            $label = 'Minggu Ini';
        } elseif ($selectedPeriode === 'month') {
            $start = $now->copy()->startOfMonth();
            $end = $now;
            $label = 'Bulan Ini';
        } else {
            $hours = (int) $selectedPeriode;
            $start = $now->copy()->subHours($hours);
            $end = $now;
            $label = $hours.' Jam Terakhir';
        }

        return compact('selectedPeriode', 'selectedFrom', 'selectedUntil', 'start', 'end', 'label');
    }
}
