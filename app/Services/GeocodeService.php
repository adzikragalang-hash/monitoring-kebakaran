<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GeocodeService
{
    /**
     * Reverse geocode: dari lat/lng → kabupaten & kecamatan.
     * Pakai Nominatim dengan cache dan jeda untuk mematuhi batas penggunaan.
     */
    public function getRegion(float $lat, float $lng): array
    {
        $cacheKey = "geo:v3:" . round($lat, 4) . "," . round($lng, 4);

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if ($this->isValidRegion($cached)) {
                return $cached;
            }
            Cache::forget($cacheKey);
        }

        $result = $this->tryNominatim($lat, $lng);
        $result = [
            'kabupaten' => $result['kabupaten'] ?? null,
            'kecamatan' => $result['kecamatan'] ?? null,
            'desa' => $result['desa'] ?? null,
        ];

        if ($this->isValidRegion($result)) {
            Cache::put($cacheKey, $result, now()->addDays(30));
            return $result;
        }

        Log::info('Nominatim tidak menemukan wilayah administratif.', [
            'lat' => $lat,
            'lng' => $lng,
        ]);

        Cache::forget($cacheKey);

        return [
            'kabupaten' => null,
            'kecamatan' => null,
            'desa' => null,
        ];
    }

    protected function isValidRegion(?array $result): bool
    {
        if (!is_array($result)) {
            return false;
        }

        $kabupaten = trim((string) ($result['kabupaten'] ?? ''));
        $kecamatan = trim((string) ($result['kecamatan'] ?? ''));
        $desa = trim((string) ($result['desa'] ?? ''));

        if ($kabupaten === '' && $kecamatan === '' && $desa === '') {
            return false;
        }

        if ($kabupaten !== '' && $kecamatan !== '' && strtolower($kabupaten) === strtolower($kecamatan)) {
            return false;
        }

        return true;
    }

    /**
     * Nominatim (OpenStreetMap).
     */
    protected function tryNominatim(float $lat, float $lng): array
    {
        try {
            usleep(1500000);

            $response = Http::withHeaders([
                'User-Agent' => 'MonitoringKebakaran/1.0 (+https://github.com/galangadzikra15/monitoring-kebakaran)',
                'Accept'     => 'application/json',
            ])->timeout(20)->get('https://nominatim.openstreetmap.org/reverse', [
                'lat'            => $lat,
                'lon'            => $lng,
                'format'         => 'json',
                'zoom'           => 14,
                'addressdetails' => 1,
            ]);

            if ($response->status() === 429) {
                Log::warning("Nominatim 429 (rate limit)", ['lat' => $lat, 'lng' => $lng]);
                return ['kabupaten' => null, 'kecamatan' => null];
            }

            if (!$response->successful()) {
                Log::warning("Nominatim HTTP error: " . $response->status(), [
                    'lat' => $lat, 'lng' => $lng,
                ]);
                return ['kabupaten' => null, 'kecamatan' => null];
            }

            $data = $response->json();
            $addr = $data['address'] ?? [];

            // Prioritas yang benar: Kabupaten biasanya ada di `county` atau `state_district`.
            // `city` dan `village` sering berisi nama kecamatan/desa, bukan kabupaten.
            $displayName = $data['display_name'] ?? '';

            $kabupaten = $addr['county']
                ?? $addr['state_district']
                ?? $this->extractKabupatenFromDisplayName($displayName)
                ?? $addr['city']
                ?? $addr['municipality']
                ?? null;

            $desa = $addr['village']
                ?? $addr['hamlet']
                ?? null;

            $kecamatan = $addr['district']
                ?? $addr['city_district']
                ?? $addr['suburb']
                ?? $addr['town']
                ?? $addr['municipality']
                ?? $addr['city']
                ?? $this->extractKecamatanFromDisplayName($displayName)
                ?? null;

            // Prioritas tertinggi: jika display_name jelas menandakan struktur "kecamatan, kabupaten, provinsi",
            // maka ambil bagian kiri sebagai kecamatan dan bagian yang memuat "Kabupaten/Kota" sebagai kabupaten.
            $displayRegion = $this->parseDisplayNameAsRegion($displayName);
            if (
                $displayRegion['kabupaten']
                && $displayRegion['kecamatan']
                && strtolower(trim($displayRegion['kecamatan'])) !== strtolower(trim((string) $desa))
            ) {
                $kabupaten = $displayRegion['kabupaten'];
                $kecamatan = $displayRegion['kecamatan'];
            }

            $hasExplicitKecamatan = !empty($addr['district'])
                || !empty($addr['city_district'])
                || !empty($addr['suburb'])
                || !empty($addr['town'])
                || !empty($addr['municipality'])
                || !empty($addr['city']);
            if (
                !$hasExplicitKecamatan
                && $desa
                && $kecamatan
                && strtolower(trim($kecamatan)) === strtolower(trim($desa))
            ) {
                $kecamatan = null;
            }

            // Jika kabupaten masih sama dengan kecamatan, itu data yang tidak valid.
            if ($kabupaten && $kecamatan && strtolower(trim($kabupaten)) === strtolower(trim($kecamatan))) {
                $fallbackKabupaten = $this->inferKabupatenFromAddress($addr, $displayName);
                $fallbackKecamatan = $this->inferKecamatanFromAddress($addr, $displayName);

                if ($fallbackKabupaten && $fallbackKecamatan) {
                    $kabupaten = $fallbackKabupaten;
                    $kecamatan = $fallbackKecamatan;
                } else {
                    $kabupaten = null;
                }
            }

            return [
                'kabupaten' => $kabupaten,
                'kecamatan' => $kecamatan,
                'desa' => $desa,
            ];
        } catch (\Throwable $e) {
            Log::error("Nominatim exception: " . $e->getMessage());
            return ['kabupaten' => null, 'kecamatan' => null, 'desa' => null];
        }
    }

    protected function parseDisplayNameAsRegion(string $displayName): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $displayName)), fn ($part) => $part !== ''));
        if (count($parts) < 2) {
            return ['kabupaten' => null, 'kecamatan' => null];
        }

        $kecamatan = $parts[0] ?? null;
        $kabupaten = null;

        foreach ($parts as $part) {
            if (preg_match('/^(kabupaten|kota)\s+/i', $part)) {
                $kabupaten = $part;
                break;
            }
        }

        $kecamatan = $kecamatan && !preg_match('/^(kabupaten|kota|provinsi|jawa barat|jawa timur|jawa tengah)\b/i', $kecamatan)
            ? $kecamatan
            : null;

        return [
            'kabupaten' => $kabupaten,
            'kecamatan' => $kecamatan,
        ];
    }

    protected function extractKecamatanFromDisplayName(string $displayName): ?string
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $displayName)), fn ($part) => $part !== ''));
        if (empty($parts)) {
            return null;
        }

        $first = $parts[0];
        return preg_match('/^(kabupaten|kota|provinsi)\b/i', $first) ? null : $first;
    }

    protected function extractKabupatenFromDisplayName(string $displayName): ?string
    {
        if (trim($displayName) === '') {
            return null;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $displayName)), fn ($part) => $part !== ''));
        foreach ($parts as $part) {
            if (preg_match('/^(kabupaten|kota)\s+/i', $part)) {
                return $part;
            }
        }

        return null;
    }

    protected function inferKabupatenFromAddress(array $addr, string $displayName): ?string
    {
        $fallbacks = [
            $addr['county'] ?? null,
            $addr['state_district'] ?? null,
            $addr['state'] ?? null,
            $this->extractKabupatenFromDisplayName($displayName),
        ];

        foreach ($fallbacks as $value) {
            if (empty($value)) continue;
            $valueTrim = strtolower(trim((string) $value));
            $compareKey = strtolower(trim((string) ($addr['district'] ?? $addr['city'] ?? $addr['village'] ?? '')));
            if ($valueTrim !== $compareKey) {
                return $value;
            }
        }

        return null;
    }

    protected function inferKecamatanFromAddress(array $addr, string $displayName): ?string
    {
        $fallbacks = [
            $addr['district'] ?? null,
            $addr['suburb'] ?? null,
            $addr['city_district'] ?? null,
            $addr['town'] ?? null,
            $this->extractKecamatanFromDisplayName($displayName),
        ];

        foreach ($fallbacks as $value) {
            if (empty($value)) continue;
            $valueTrim = strtolower(trim((string) $value));
            $compareKey = strtolower(trim((string) ($addr['county'] ?? $addr['state_district'] ?? $addr['city'] ?? '')));
            if ($valueTrim !== $compareKey) {
                return $value;
            }
        }

        return null;
    }

}