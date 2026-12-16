<?php

namespace App\Http\Controllers;

use App\Models\MonitoringRegion;
use App\Models\PerhutaniArea;
use App\Services\MonitoringRegionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringSettingsController extends Controller
{
    public function edit(MonitoringRegionService $regions)
    {
        abort_unless(Schema::hasTable('monitoring_regions'), 503, 'Migrasi pengaturan monitoring belum dijalankan.');

        $kphOptions = Schema::hasTable('perhutani_areas')
            ? PerhutaniArea::query()
                ->whereNotNull('kph')
                ->where('kph', '!=', '')
                ->distinct()
                ->orderBy('kph')
                ->pluck('kph')
            : collect();

        return view('monitoring-settings', [
            'regions' => $regions->settings(),
            'kphOptions' => $kphOptions,
        ]);
    }

    public function update(Request $request, MonitoringRegionService $regions)
    {
        abort_unless(Schema::hasTable('monitoring_regions'), 503, 'Migrasi pengaturan monitoring belum dijalankan.');

        $availableKeys = array_keys($regions->provinceOptions(false));
        $allowedValues = implode(',', $availableKeys);
        $validated = $request->validate([
            'monitoring' => ['nullable', 'array'],
            'monitoring.*' => ['required', 'string', 'in:'.$allowedValues],
            'telegram' => ['nullable', 'array'],
            'telegram.*' => ['required', 'string', 'in:'.$allowedValues],
        ]);

        $monitored = array_fill_keys($validated['monitoring'] ?? [], true);
        $telegram = array_fill_keys($validated['telegram'] ?? [], true);
        $settings = $regions->settings();

        DB::transaction(function () use ($settings, $monitored, $telegram): void {
            foreach ($settings as $key => $region) {
                MonitoringRegion::query()->updateOrCreate(
                    ['province' => $region['name']],
                    [
                        'monitoring_enabled' => isset($monitored[$key]),
                        'telegram_enabled' => isset($telegram[$key]),
                    ]
                );
            }
        });

        return redirect()
            ->route('monitoring.settings')
            ->with('status', 'Pengaturan wilayah monitoring berhasil disimpan.')
            ->with('monitoring_data_changed', true);
    }
}
