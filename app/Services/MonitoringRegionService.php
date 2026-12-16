<?php

namespace App\Services;

use App\Models\Hotspot;
use App\Models\MonitoringRegion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MonitoringRegionService
{
    private const DEFAULT_PROVINCES = ['Jawa Barat', 'Banten'];

    private ProvinceBoundaryService $boundaries;

    private ?array $settingsCache = null;

    public function __construct(?ProvinceBoundaryService $boundaries = null)
    {
        $this->boundaries = $boundaries ?? new ProvinceBoundaryService();
    }

    /**
     * @return array<string, array{name: string, monitoring_enabled: bool, telegram_enabled: bool, bounds: array}>
     */
    public function settings(): array
    {
        if ($this->settingsCache !== null) {
            return $this->settingsCache;
        }

        $rows = Schema::hasTable('monitoring_regions')
            ? MonitoringRegion::query()->get()->keyBy('province')
            : collect();

        $settings = [];
        foreach ($this->boundaries->all() as $province) {
            $row = $rows->get($province['name']);
            $isDefault = in_array($province['name'], self::DEFAULT_PROVINCES, true);
            $settings[$province['key']] = [
                'name' => $province['name'],
                'monitoring_enabled' => $row ? (bool) $row->monitoring_enabled : (! Schema::hasTable('monitoring_regions') && $isDefault),
                'telegram_enabled' => $row ? (bool) $row->telegram_enabled : (! Schema::hasTable('monitoring_regions') && $isDefault),
                'bounds' => $province['bounds'],
            ];
        }

        $this->settingsCache = $settings;

        return $this->settingsCache;
    }

    /**
     * @return array<string, string>
     */
    public function provinceOptions(bool $enabledOnly = true): array
    {
        return collect($this->settings())
            ->filter(fn (array $province): bool => ! $enabledOnly || $province['monitoring_enabled'])
            ->mapWithKeys(fn (array $province, string $key): array => [$key => $province['name']])
            ->all();
    }

    /**
     * @return list<string>
     */
    public function enabledProvinceNames(): array
    {
        return array_values($this->provinceOptions());
    }

    public function provinceName(string $key): ?string
    {
        return $this->provinceOptions(false)[$key] ?? null;
    }

    public function provinceKey(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        foreach ($this->provinceOptions(false) as $key => $provinceName) {
            if (mb_strtolower($provinceName) === mb_strtolower($name)) {
                return $key;
            }
        }

        $legacyKey = HotspotService::provinceForKabupaten($name);

        return $legacyKey ?? Str::slug($name, '_');
    }

    public function isMonitoringEnabled(?string $province): bool
    {
        return $province !== null && in_array($province, $this->enabledProvinceNames(), true);
    }

    public function isTelegramEnabled(?string $province): bool
    {
        if ($province === null) {
            return false;
        }

        $settings = $this->settings();
        $key = $this->provinceKey($province);

        return $key !== null && (bool) ($settings[$key]['telegram_enabled'] ?? false);
    }

    public function provinceAt(float $lat, float $lng): ?string
    {
        return $this->boundaries->provinceAt($lat, $lng);
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: float, 3: float}>
     */
    public function mapBoundsByProvince(): array
    {
        return collect($this->settings())
            ->filter(fn (array $province): bool => $province['monitoring_enabled'])
            ->mapWithKeys(fn (array $province, string $key): array => [
                $key => [$province['bounds'][1], $province['bounds'][0], $province['bounds'][3], $province['bounds'][2]],
            ])
            ->all();
    }

    /**
     * Bounds are returned as min longitude, min latitude, max longitude, max latitude.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public function activeBounds(): ?array
    {
        return $this->boundaries->boundsFor($this->enabledProvinceNames());
    }

    /**
     * Return a FIRMS request area covering all Indonesian provinces.
     */
    public function firmsArea(): ?string
    {
        $bounds = $this->boundaries->boundsFor(array_values($this->provinceOptions(false)));
        if ($bounds === null) {
            return null;
        }

        return implode(',', [$bounds[0], $bounds[1], $bounds[2], $bounds[3]]);
    }

    public function scopeActive(Builder $query): Builder
    {
        if (! Schema::hasColumn('hotspots', 'provinsi')) {
            return $this->scopeLegacyRegions($query);
        }

        $enabled = $this->enabledProvinceNames();
        if ($enabled === []) {
            return $query->whereRaw('1 = 0');
        }

        $legacyKeys = array_values(array_intersect(['jawa_barat', 'banten'], array_map(
            fn (string $name): ?string => $this->provinceKey($name),
            $enabled
        )));

        return $query->where(function (Builder $scope) use ($enabled, $legacyKeys): void {
            $scope->whereIn('provinsi', $enabled);

            if ($legacyKeys !== []) {
                $legacyNames = collect($legacyKeys)
                    ->flatMap(fn (string $key): array => HotspotService::provinceKabupatenNames($key))
                    ->unique()
                    ->values()
                    ->all();

                $scope->orWhere(function (Builder $legacy) use ($legacyNames): void {
                    $legacy->whereNull('provinsi')
                        ->whereIn(DB::raw('LOWER(kabupaten)'), $legacyNames);
                });
            }
        });
    }

    public function scopeProvince(Builder $query, string $key): Builder
    {
        $province = $this->provinceName($key);
        if ($province === null) {
            return $query->whereRaw('1 = 0');
        }

        if (! Schema::hasColumn('hotspots', 'provinsi')) {
            return $this->scopeLegacyProvince($query, $key);
        }

        $query->where(function (Builder $scope) use ($province, $key): void {
            $scope->where('provinsi', $province);

            if (in_array($key, ['jawa_barat', 'banten'], true)) {
                $scope->orWhere(function (Builder $legacy) use ($key): void {
                    $legacy->whereNull('provinsi')
                        ->whereIn(
                            DB::raw('LOWER(kabupaten)'),
                            HotspotService::provinceKabupatenNames($key)
                        );
                });
            }
        });

        return $query;
    }

    private function scopeLegacyRegions(Builder $query): Builder
    {
        $bounds = HotspotService::getMonitoredRegionBounds();

        return $query->whereBetween('latitude', [$bounds['min_lat'], $bounds['max_lat']])
            ->whereBetween('longitude', [$bounds['min_lng'], $bounds['max_lng']])
            ->where(function (Builder $scope): void {
                $scope->whereNull('kabupaten')
                    ->orWhere('kabupaten', '')
                    ->orWhere(function (Builder $keywords): void {
                        foreach (HotspotService::MONITORED_REGION_KABUPATEN_KEYWORDS as $keyword) {
                            $keywords->orWhereRaw('LOWER(kabupaten) LIKE ?', ['%'.strtolower($keyword).'%']);
                        }
                    });
            });
    }

    private function scopeLegacyProvince(Builder $query, string $key): Builder
    {
        if (! in_array($key, ['jawa_barat', 'banten'], true)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn(
            DB::raw('LOWER(kabupaten)'),
            HotspotService::provinceKabupatenNames($key)
        );
    }
}
